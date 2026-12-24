<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_personal();
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Aulas', 'aulas'); banda('Aulas'); exigir_esquema($conexion); }

$periodos = $conexion->query('SELECT id_periodo, anio, ciclo FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validar_csrf(post_str('csrf'));
        $id = (int)post_str('id_aula'); $codigo = mb_strtoupper(preg_replace('/\s+/u', ' ', post_str('codigo_aula')) ?? '');
        $tipo = post_str('tipo'); $desc = post_str('descripcion'); $cap = post_str('capacidad');
        if ($codigo === '' || mb_strlen($codigo) > 30) throw new RuntimeException('Escribe un código de hasta 30 caracteres.');
        if (!in_array($tipo, ['AULA', 'LABORATORIO'], true)) throw new RuntimeException('Elige el tipo de ambiente.');
        if (mb_strlen($desc) > 160) throw new RuntimeException('La descripción admite hasta 160 caracteres.');
        if ($cap !== '' && (!ctype_digit($cap) || (int)$cap < 1 || (int)$cap > 1000)) throw new RuntimeException('La capacidad debe estar entre 1 y 1000.');
        $datos = [$codigo, $desc ?: null, $cap === '' ? null : (int)$cap, $tipo, isset($_POST['activa']) ? 1 : 0];
        if ($id) {
            $conexion->prepare('UPDATE aula SET codigo_aula=?, descripcion=?, capacidad=?, tipo=?, activa=? WHERE id_aula=?')->execute([...$datos, $id]);
            $q = $conexion->prepare('SELECT COUNT(*) FROM horario h JOIN carga_horaria c ON c.id_carga=h.id_carga JOIN seccion s ON s.id_seccion=c.id_seccion WHERE h.id_aula=? AND s.id_periodo=? AND c.estado<>"ANULADA"');
            $q->execute([$id, $per]); $n = (int)$q->fetchColumn();
            if (!$datos[4] && $n) flash('info', "$codigo quedó fuera de uso y todavía tiene clases en este período ($n). Muévelas a otra aula desde Horarios.");
            else flash('ok', "$codigo actualizada.");
        } else {
            $conexion->prepare('INSERT INTO aula (codigo_aula, descripcion, capacidad, tipo, activa) VALUES (?,?,?,?,?)')->execute($datos);
            flash('ok', "$codigo registrada.");
        }
    } catch (Throwable $e) {
        if ($e instanceof PDOException) error_log('UNT aulas: ' . $e->getMessage());
        flash('error', $e instanceof PDOException ? ($e->getCode() === '23000' ? 'Ya existe un aula con ese código.' : 'No se pudo guardar el aula.') : $e->getMessage());
    }
    redireccion('aulas.php?periodo=' . $per);
}

$aulas = $conexion->query('SELECT * FROM aula ORDER BY activa DESC, tipo, codigo_aula')->fetchAll();
$uso = [];
foreach (eventos_periodo($conexion, $per) as $ev) if ($ev['id_aula'] !== null) $uso[$ev['id_aula']][] = $ev;
$activas = count(array_filter($aulas, static fn($a) => (int)$a['activa']));
$labs = count(array_filter($aulas, static fn($a) => (int)$a['activa'] && $a['tipo'] === 'LABORATORIO'));
$ini = 7; $fin = 20; // franja del mosaico
foreach ($uso as $l) foreach ($l as $ev) { $ini = min($ini, intdiv(minutos_de($ev['inicio']), 60)); $fin = max($fin, (int)ceil(minutos_de($ev['fin']) / 60)); }

pagina_inicio('Aulas', 'aulas');
banda('Aulas', $aulas ? '<strong>' . $activas . ' ambientes</strong> en uso, ' . $labs . ' de ellos laboratorios.' : 'Registra los ambientes donde se dictan las clases.',
    selector_periodo($periodos, $per) . '<button class="btn principal" type="button" id="nuevaAula">' . icono('mas') . 'Agregar aula</button>');
?>
<section class="hoja">
  <div class="hoja-cab"><div><h2>Ocupación semanal</h2><p class="nota">Cada columna es un día, de <?=sprintf('%02d:00 a %02d:00', $ini, $fin)?>. Lo vacío está libre.</p></div>
  <div class="leyenda"><span><i></i>Teoría</span><span><i class="practica"></i>Práctica</span><span><i class="laboratorio"></i>Laboratorio</span></div></div>
  <div class="tabla-caja"><table class="t-aulas"><thead><tr><th>Ambiente</th><th>Tipo</th><th class="der">Capacidad</th><th>Lun a sáb</th><th class="der">Horas</th><th></th></tr></thead><tbody>
  <?php if (!$aulas): ?><tr><td colspan="6" class="vacio-tabla">Todavía no hay aulas registradas.</td></tr><?php endif; ?>
  <?php foreach ($aulas as $a): $l = $uso[(int)$a['id_aula']] ?? []; $h = array_sum(array_column($l, 'horas')); ?>
  <tr<?=(int)$a['activa'] ? '' : ' class="fila-archivada"'?>>
    <td><strong><?=e($a['codigo_aula'])?></strong><span class="sub"><?=e($a['descripcion'] ?? '')?></span></td>
    <td><?=(int)$a['activa'] ? ($a['tipo'] === 'LABORATORIO' ? 'Laboratorio' : 'Aula') : '<span class="estado vacio">Fuera de uso</span>'?></td>
    <td class="der num"><?=$a['capacidad'] !== null ? e($a['capacidad']) : '<span class="nota">Sin dato</span>'?></td>
    <td><div class="mini" role="img" aria-label="<?=e(count($l) . ' clases, ' . formato_horas($h) . ' a la semana')?>"><?php for ($d = 1; $d <= 6; $d++): ?><span><?php foreach ($l as $ev) if ($ev['dia'] === $d) printf('<i class="%s" style="top:%.2f%%;height:%.2f%%" data-punta="%s"></i>', strtolower($ev['tipo']),
        100 * (minutos_de($ev['inicio']) / 60 - $ini) / ($fin - $ini), 100 * $ev['horas'] / ($fin - $ini), e(clase_evento($ev) . "\n" . DIAS_SEMANA[$d] . ' ' . $ev['inicio'] . ' a ' . $ev['fin'])); ?></span><?php endfor; ?></div></td>
    <td class="der num"><?=e(formato_horas($h))?></td>
    <td class="der"><div class="acciones" style="justify-content:flex-end"><a class="enlace" href="horarios.php?periodo=<?=$per?>&amp;ver=aula&amp;id=<?=e($a['id_aula'])?>">Horario</a>
      <button class="enlace" type="button" data-aula="<?=e(json_encode(['id_aula' => $a['id_aula'], 'codigo_aula' => $a['codigo_aula'], 'descripcion' => $a['descripcion'], 'capacidad' => $a['capacidad'], 'tipo' => $a['tipo'], 'activa' => (int)$a['activa']], JSON_UNESCAPED_UNICODE))?>">Editar</button></div></td>
  </tr><?php endforeach; ?></tbody></table></div>
</section>
<dialog id="dlgAula" class="angosto" aria-labelledby="tAula">
  <div class="dialogo-cab"><h2 id="tAula">Agregar aula</h2><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
  <form class="dialogo-cuerpo" method="post" action="aulas.php?periodo=<?=$per?>"><input type="hidden" name="csrf" value="<?=e(token_csrf())?>"><input type="hidden" name="id_aula">
    <div class="campos"><label>Código<input name="codigo_aula" maxlength="30" required placeholder="LAB D"></label>
      <label>Tipo<select name="tipo"><option value="AULA">Aula</option><option value="LABORATORIO">Laboratorio</option></select></label>
      <label class="todo">Descripción<input name="descripcion" maxlength="160" placeholder="Pabellón, piso o equipamiento"></label>
      <label>Capacidad<input name="capacidad" type="number" min="1" max="1000" inputmode="numeric" placeholder="Opcional"></label>
      <label class="marcar"><input type="checkbox" name="activa" value="1" checked>En uso</label></div>
    <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal">Guardar aula</button></div></form>
</dialog>
<?php pagina_fin('aulas.js');
