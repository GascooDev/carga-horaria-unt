<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';
require_once __DIR__ . '/lib/jornada.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Jornada', 'jornada'); banda('Jornada'); exigir_esquema($conexion); }

$periodos = $conexion->query('SELECT * FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = post_str('codigo_docente'); $destino = (int)post_str('periodo_vista');
    if (!puede_ver_docente($codigo)) negar();
    try {
        validar_csrf(post_str('csrf')); $id = (int)post_str('id');
        if (!in_array($destino, array_map(static fn($p) => (int)$p['id_periodo'], $periodos), true) || !jornadas_periodo($conexion, $destino, $codigo)) throw new RuntimeException('No se encontró el docente o el período.');
        /** Horas semanales en medias horas. */
        $horas = static function (float $min) : float {
            $h = str_replace(',', '.', post_str('horas'));
            if (!is_numeric($h) || $h < $min || $h > 40 || fmod($h * 2, 1.0) !== 0.0) throw new RuntimeException('Las horas van de ' . num_horas($min) . ' a 40, en medias horas.');
            return (float)$h;
        };
        $usuario = (int)$_SESSION['user_id'];
        switch (post_str('accion')) {
            case 'guardar':
                $rubro = post_str('rubro'); $cargo = post_str('cargo') ?: null; $desc = post_str('descripcion'); $doc = post_str('documento');
                if (!isset(RUBROS[$rubro])) throw new RuntimeException('Elige el tipo de actividad.');
                if ($cargo !== null && !(isset(CARGOS[$cargo]) && CARGOS[$cargo][1] === $rubro) && !($rubro === 'INVESTIGACION' && isset(INVESTIGADORES[$cargo]))) throw new RuntimeException('Ese cargo no corresponde a la actividad elegida.');
                if ($desc === '' && !isset(CARGOS[$cargo ?? ''])) throw new RuntimeException('Describe la actividad.');
                if (mb_strlen($desc) > 300 || mb_strlen($doc) > 120) throw new RuntimeException('La descripción admite 300 caracteres y el documento, 120.');
                $datos = [$rubro, $cargo, $horas(0.5), $desc, $doc, $usuario];
                if ($id) $conexion->prepare('UPDATE carga_no_lectiva SET rubro=?, cargo=?, horas_semanales=?, descripcion=?, documento=?, id_usuario=? WHERE id_no_lectiva=? AND codigo_docente=? AND id_periodo=? AND rubro<>"PREPARACION"')->execute([...$datos, $id, $codigo, $destino]);
                else $conexion->prepare('INSERT INTO carga_no_lectiva (rubro, cargo, horas_semanales, descripcion, documento, id_usuario, codigo_docente, id_periodo) VALUES (?,?,?,?,?,?,?,?)')->execute([...$datos, $codigo, $destino]);
                flash('ok', $id ? 'Actividad actualizada.' : 'Actividad agregada.'); break;
            case 'quitar':
                $conexion->prepare('DELETE FROM carga_no_lectiva WHERE id_no_lectiva=? AND codigo_docente=? AND id_periodo=?')->execute([$id, $codigo, $destino]);
                flash('ok', 'Actividad quitada.'); break;
            case 'preparacion':
                $manual = post_str('horas') === '' ? null : $horas(0.0);
                $conexion->beginTransaction();
                $conexion->prepare('DELETE FROM carga_no_lectiva WHERE codigo_docente=? AND id_periodo=? AND rubro="PREPARACION"')->execute([$codigo, $destino]);
                if ($manual !== null) $conexion->prepare('INSERT INTO carga_no_lectiva (rubro, horas_semanales, id_usuario, codigo_docente, id_periodo) VALUES ("PREPARACION",?,?,?,?)')->execute([$manual, $usuario, $codigo, $destino]);
                $conexion->commit();
                flash('ok', $manual === null ? 'La preparación se calcula otra vez según las clases.' : 'Horas de preparación actualizadas.'); break;
            default: throw new RuntimeException('Acción desconocida.');
        }
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        if ($e instanceof PDOException) error_log('UNT jornada: ' . $e->getMessage());
        flash('error', $e instanceof PDOException ? 'No se pudo guardar. Revisa los datos.' : $e->getMessage());
    }
    redireccion('jornada.php?' . http_build_query(['periodo' => $destino, 'docente' => $codigo]));
}

// Un docente solo ve su propia jornada.
if (!es_personal()) {
    if (mi_codigo() === '') {
        pagina_inicio('Mi jornada', 'jornada'); banda('Mi jornada');
        echo '<section class="hoja estrecha"><h2>Tu cuenta no tiene una ficha vinculada</h2><p>Pide a un administrador que la vincule con tu ficha de docente en Cuentas.</p></section>';
        pagina_fin(); exit;
    }
    if (($_GET['docente'] ?? mi_codigo()) !== mi_codigo()) negar();
    $_GET['docente'] = mi_codigo();
}

$per = periodo_elegido($periodos);
$perNombre = ''; foreach ($periodos as $p) if ((int)$p['id_periodo'] === $per) $perNombre = nombre_periodo($p);
$leyenda = '<div class="leyenda"><span><i></i>Teoría</span><span><i class="practica"></i>Práctica</span><span><i class="laboratorio"></i>Laboratorio</span><span><i class="prep"></i>Preparación y evaluación</span><span><i class="nolec"></i>No lectiva</span><span><i class="libre"></i>Sin declarar</span></div>';
$url = static fn(string $c): string => 'jornada.php?periodo=' . $per . '&docente=' . rawurlencode($c);

/* ---------- Detalle de un docente ---------- */
if (is_string($_GET['docente'] ?? null) && ($j = jornadas_periodo($conexion, $per, $_GET['docente'])[$_GET['docente']] ?? null)) {
    $codigo = (string)$j['codigo_docente']; $cursos = cursos_docente($conexion, $per, $codigo);
    $falta = $j['jornada'] !== null ? $j['jornada'] - $j['total'] : 0.0; $margenes = margenes($j);
    $csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '"><input type="hidden" name="periodo_vista" value="' . $per . '"><input type="hidden" name="codigo_docente" value="' . e($codigo) . '">';
    $sel = '<form method="get"><input type="hidden" name="docente" value="' . e($codigo) . '"><label><span class="solo-lector">Período académico</span><select name="periodo" data-enviar>';
    foreach ($periodos as $p) $sel .= '<option value="' . (int)$p['id_periodo'] . '"' . ((int)$p['id_periodo'] === $per ? ' selected' : '') . '>Período ' . e(nombre_periodo($p)) . '</option>';
    $sel .= '</select></label></form>';
    pagina_inicio('Jornada de ' . $j['docente'], 'jornada');
    banda(e($j['docente']), '<strong>' . num_horas($j['total']) . ($j['jornada'] !== null ? ' de ' . num_horas($j['jornada']) : '') . ' horas</strong> declaradas en ' . e($perNombre) . '. ' . e(condicion_docente($j)) . ', ' . e(nombre_departamento($j['departamento'])) . '.',
        (es_personal() ? '<a class="btn" href="jornada.php?periodo=' . $per . '">Todos los docentes</a>' : '') . $sel . '<a class="btn principal" href="declaracion.php?periodo=' . $per . '&amp;docente=' . e(rawurlencode($codigo)) . '">' . icono('imprimir') . 'Declaración</a>');
    [$texto, $clase] = $j['situacion'];
?>
<section class="hoja"><div class="hoja-cab"><div><h2>Su semana en horas</h2><p class="nota">Cada cuadro es una hora de su jornada.</p></div><span class="estado <?=$clase?>"><?=e($texto)?></span></div>
<?=mosaico_jornada($j)?><?=$leyenda?></section>

<div class="lateral">
<section class="hoja"><div class="hoja-cab"><div><h2>Carga académica</h2><?php if ($j['borrador'] > 0): ?><p class="nota">Tiene <?=e(formato_horas($j['borrador']))?> más en borrador. Cuentan cuando se aprueban<?php if (es_personal()): ?> en <a href="carga.php?periodo=<?=$per?>">Carga</a><?php endif; ?>.</p><?php endif; ?></div><button class="btn principal" type="button" data-actividad><?=icono('mas')?>Agregar actividad</button></div>
<div class="tabla-caja"><table><thead><tr><th>Actividad</th><th class="der">Horas</th><th></th></tr></thead><tbody>
<tr class="fila-grupo"><td colspan="3">Clases</td></tr>
<?php if (!$cursos): ?><tr><td colspan="3" class="nota">No tiene clases aprobadas en este período.</td></tr><?php endif; ?>
<?php foreach ($cursos as $c): ?><tr><td><strong><?=e($c['asignatura'])?></strong><span class="sub"><?=e(($c['ciclo'] ? 'Ciclo ' . romano((int)$c['ciclo']) . ', sección ' : 'Sección ') . $c['etiqueta'])?></span></td><td class="der num"><?=e(formato_horas((float)$c['total']))?></td><td></td></tr><?php endforeach; ?>
<tr class="fila-grupo"><td colspan="3">Carga no lectiva</td></tr>
<tr><td><strong>Preparación y evaluación</strong><span class="sub"><?=$j['manual'] === null ? 'Calculada a partir de las clases' : 'Escrita a mano. Según sus clases le corresponden hasta ' . num_horas($j['preparacion_max']) . ' h'?></span></td><td class="der num"><?=e(formato_horas($j['preparacion']))?></td>
  <td class="der"><button class="enlace" type="button" data-preparacion="<?=$j['manual'] ?? ''?>">Cambiar</button></td></tr>
<?php foreach (RUBROS as $k => $r) foreach ($j['actividades'] as $a) if ($a['rubro'] === $k): ?>
<tr><td><strong><?=e($r['nombre'])?></strong><span class="sub"><?=e(texto_actividad($a))?></span><span class="sub"><?=$a['documento'] !== '' ? e($a['documento']) : 'Sin documento de respaldo'?></span></td><td class="der num"><?=e(formato_horas($a['horas']))?></td>
  <td class="der"><div class="acciones" style="justify-content:flex-end"><button class="enlace" type="button" data-actividad="<?=e(json_encode($a, JSON_UNESCAPED_UNICODE))?>" aria-label="Editar <?=e($r['nombre'])?>">Editar</button>
  <form method="post" data-confirmar="Quitar actividad" data-detalle="<?=e($r['nombre'] . ', ' . formato_horas($a['horas']) . '. Dejará de contar en la jornada.')?>" data-boton="Quitar" data-peligro><?=$csrf?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="id" value="<?=$a['id']?>"><button class="enlace tenue" aria-label="Quitar <?=e($r['nombre'])?>">Quitar</button></form></div></td></tr>
<?php endif; ?>
</tbody><tfoot><tr><td><strong>Total</strong></td><td class="der num"><strong><?=e(formato_horas($j['total']))?></strong></td><td></td></tr></tfoot></table></div></section>

<aside class="hoja"><h2>Según el reglamento</h2>
<?php if ($falta < 0.01): ?><p class="nota" id="sinAvisos" style="margin-top:.8rem"<?=$j['avisos'] ? ' hidden' : ''?>>Todo cuadra con los límites de horas.</p><?php endif; ?>
<ul class="lista" id="avisos" style="margin-top:1rem"<?=$j['avisos'] ? '' : ' hidden'?>><?php foreach ($j['avisos'] as [$t, $grave]): ?><li><span class="<?=$grave ? 'grave' : ''?>"><?=e($t)?></span></li><?php endforeach; ?></ul>
<?php if ($j['jornada'] === null && es_personal()): ?><a class="btn" style="margin-top:1rem" href="index.php?ficha=<?=e(rawurlencode($codigo))?>">Completar su ficha</a>
<?php elseif ($falta >= 0.01): ?><h3 style="margin-top:1.6rem"><?=$falta == 1 ? 'Falta 1 h' : 'Faltan ' . num_horas($falta) . ' h'?> para completar</h3>
<?php if ($margenes): ?><p class="nota" style="margin:.3rem 0 .8rem">Puede sumar horas en:</p><ul class="sumar"><?php foreach ($margenes as $k => $h): ?><li><button type="button" class="enlace" data-nueva="<?=$k?>" data-horas="<?=$h?>"><?=e(RUBROS[$k]['nombre'])?></button><span class="nota num">hasta <?=e(formato_horas($h))?></span></li><?php endforeach; ?></ul>
<?php elseif ($j['maximos'] !== null): ?><p class="nota" style="margin-top:.3rem">Ya llegó al máximo de cada actividad no lectiva. Le corresponde más carga de clases.</p><?php else: ?><p class="nota" style="margin-top:.3rem">El reglamento no fija límites por actividad para su condición y jornada.</p><?php endif; ?><?php endif; ?>
<p class="nota" style="margin-top:1.6rem">Límites de la RCU 157-2024/UNT.</p></aside>
</div>

<section class="hoja" id="semana"><div class="hoja-cab"><div><h2>Horario semanal</h2><p class="nota">Haz clic en una hora libre para ubicar la preparación o una actividad. Las horas cuentan en la jornada aunque todavía no tengan día.</p></div>
<div class="acciones"><a class="btn" href="horario_semanal.php?periodo=<?=$per?>&amp;docente=<?=e(rawurlencode($codigo))?>"><?=icono('imprimir')?>Formato F03-CAD</a><button class="btn principal" type="button" id="ubicar"><?=icono('mas')?>Ubicar actividad</button></div></div>
<ul class="por-ubicar" id="porUbicar" aria-label="Horas ubicadas por actividad"></ul><div id="grilla"></div></section>
<?php if (!es_personal()): ?><section class="hoja" id="disponibilidad"></section><?php endif; ?>

<dialog id="dlgActividad" aria-labelledby="tActividad"><div class="dialogo-cab"><div><h2 id="tActividad">Agregar actividad</h2><p><?=e($j['docente'])?></p></div><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
<form class="dialogo-cuerpo" method="post"><?=$csrf?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id">
  <div class="campos"><label>Actividad<select name="rubro" required><option value="">Elige una actividad</option><?php foreach (RUBROS as $k => $r): ?><option value="<?=$k?>"><?=e($r['nombre'])?></option><?php endforeach; ?></select></label>
  <label>Horas por semana<input type="number" name="horas" min="0.5" max="40" step="0.5" required></label></div>
  <label id="lCargo" hidden><span></span><select name="cargo"></select></label>
  <label>Descripción<input name="descripcion" maxlength="300"></label>
  <label>Resolución o proyecto que la respalda<input name="documento" maxlength="120" placeholder="Por ejemplo, RCF 120-2026"></label>
  <p class="nota" id="nLimite" aria-live="polite"></p>
  <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal">Guardar</button></div></form></dialog>
<dialog id="dlgPreparacion" class="angosto" aria-labelledby="tPreparacion"><div class="dialogo-cab"><h2 id="tPreparacion">Preparación y evaluación</h2><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
<form class="dialogo-cuerpo" method="post"><?=$csrf?><input type="hidden" name="accion" value="preparacion">
  <label>Horas por semana<input type="number" name="horas" min="0" max="40" step="0.5" placeholder="<?=num_horas($j['preparacion_max'])?>, automático"></label><p class="nota">Déjalo vacío para que se calcule según las clases.</p>
  <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal">Guardar</button></div></form></dialog>
<dialog id="dlgBloque" class="angosto" aria-labelledby="tBloque"><div class="dialogo-cab"><h2 id="tBloque">Ubicar actividad</h2><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
<form class="dialogo-cuerpo"><input type="hidden" name="id">
  <label>Actividad<select name="actividad" required></select></label>
  <label>Día<select name="dia" required><option value="">Elige un día</option><?php for ($d = 1; $d <= 5; $d++): ?><option value="<?=$d?>"><?=DIAS_SEMANA[$d]?></option><?php endfor; ?></select></label>
  <div class="campos" style="grid-template-columns:1fr 1fr"><label>Inicio<select name="inicio"></select></label><label>Fin<select name="fin"></select></label></div>
  <label>Lugar<select name="lugar"><option value="">Sin indicar</option><?php foreach (LUGARES as $k => $n): ?><option value="<?=$k?>"><?=$k?>, <?=e($n)?></option><?php endforeach; ?></select></label>
  <label>Aula u oficina<input name="ambiente" maxlength="40" placeholder="Por ejemplo, Oficina 203"></label>
  <p class="resultado error" id="errorBloque" role="alert" hidden></p>
  <div class="dialogo-pie"><button class="btn peligro" type="button" id="quitarBloque">Quitar</button><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal">Guardar</button></div></form></dialog>
<script>window.UNT_JORNADA = <?=json_script(['periodo' => $per, 'codigo' => $codigo, 'personal' => es_personal(), 'lugar' => lugar_facultad($j['facultad']), 'periodoNombre' => $perNombre,
    'clases' => array_values(array_filter(eventos_periodo($conexion, $per), static fn($x) => (string)$x['codigo_docente'] === $codigo)), 'bloques' => $j['bloques'],
    'actividades' => array_merge([['id' => 0, 'nombre' => NOMBRE_PREPARACION, 'detalle' => '', 'horas' => $j['preparacion']]], array_map(static fn($a) => ['id' => $a['id'], 'nombre' => RUBROS[$a['rubro']]['nombre'], 'detalle' => texto_actividad($a), 'horas' => $a['horas']], $j['actividades'])),
    'cargos' => array_map(static fn($c) => ['nombre' => $c[0], 'rubro' => $c[1], 'min' => $c[2], 'max' => $c[3]], CARGOS), 'investigadores' => INVESTIGADORES, 'maximos' => $j['maximos'] ?: null, 'topes' => INVESTIGACION_MAXIMA, 'ejemplos' => array_map(static fn($r) => $r['ejemplo'], RUBROS)])?>;</script>
<?php pagina_fin(...array_merge(['grilla.js'], es_personal() ? [] : ['disponibilidad.js'], ['jornada.js'])); exit; }

/* ---------- Todos los docentes ---------- */
$todos = $per ? jornadas_periodo($conexion, $per) : [];
$cuenta = array_count_values(array_map(static fn($j) => $j['situacion'][2], $todos));
$conCarga = count($todos) - ($cuenta['sin-carga'] ?? 0);
$deptos = array_values(array_unique(array_map(static fn($j) => nombre_departamento($j['departamento']), $todos)));
pagina_inicio('Jornada', 'jornada');
banda('Jornada docente', $conCarga ? '<strong>' . ($cuenta['completa'] ?? 0) . ' de ' . $conCarga . ' docentes</strong> con carga en ' . e($perNombre) . ' tienen la jornada completa.' : 'Suma las clases, la preparación y la carga no lectiva de cada docente.', selector_periodo($periodos, $per));
?>
<section class="hoja">
  <div class="filtros">
    <label class="busca">Buscar<input type="search" id="rTexto" placeholder="Docente o código" autocomplete="off"></label>
    <label>Departamento<select id="rDepto"><option value="">Todos</option><?php foreach ($deptos as $d): ?><option><?=e($d)?></option><?php endforeach; ?></select></label>
    <label>Situación<select id="rSituacion"><option value="">Todas</option><option value="con" selected>Con carga</option><option value="completa">Jornada completa</option><option value="falta">Le faltan horas</option><option value="excede">Excede su jornada</option><option value="sin-jornada">Sin jornada definida</option><option value="sin-carga">Sin carga</option></select></label>
  </div><?=$leyenda?>
  <div class="tabla-caja" style="margin-top:1rem"><table id="tReporte"><thead><tr><th>Docente</th><th>Horas</th><th class="der">Total</th><th>Situación</th></tr></thead><tbody>
  <?php if (!$todos): ?><tr><td colspan="4" class="vacio-tabla">No hay docentes activos para mostrar.</td></tr><?php endif; ?>
  <?php $grupo = null; foreach ($todos as $j): $d = nombre_departamento($j['departamento']); [$texto, $clase, $filtro] = $j['situacion'];
    if ($grupo !== $d): $grupo = $d; ?><tr class="fila-grupo" data-grupo="<?=e($d)?>"><td colspan="4"><?=e($d)?></td></tr><?php endif; ?>
  <tr data-depto="<?=e($d)?>" data-situacion="<?=$filtro?>" data-texto="<?=e($j['docente'] . ' ' . $j['codigo_docente'])?>"><td><a class="nombre" href="<?=e($url((string)$j['codigo_docente']))?>"><?=e($j['docente'])?></a><span class="sub"><?=e(condicion_docente($j))?></span></td>
    <td class="celda-horas"><?=mosaico_jornada($j)?></td><td class="der num"><strong><?=num_horas($j['total'])?></strong><?=$j['jornada'] !== null ? ' de ' . num_horas($j['jornada']) : ''?> h</td>
    <td><span class="estado <?=$clase?>"><?=e($texto)?></span><?php $n = count(array_filter($j['avisos'], static fn($a) => !$a[1])); if ($n): ?><span class="sub"><?=$n?> <?=$n === 1 ? 'observación' : 'observaciones'?></span><?php endif; ?></td></tr>
  <?php endforeach; ?><tr id="rSin" hidden><td colspan="4" class="vacio-tabla">Ningún docente coincide con estos filtros.</td></tr></tbody></table></div>
  <p class="nota" style="margin-top:1.2rem">Solo cuentan las clases aprobadas. La preparación se calcula sola: la mitad de las clases, dentro del máximo de cada jornada.</p>
</section>
<?php pagina_fin('reportes.js');
