<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
if (!es_personal()) redireccion('jornada.php'); // El docente empieza en lo suyo.
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';
require_once __DIR__ . '/lib/jornada.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Inicio', 'dashboard'); banda('Una actualización pendiente'); exigir_esquema($conexion); }

$periodos = $conexion->query('SELECT id_periodo, anio, ciclo FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos);
$perActual = null; foreach ($periodos as $p) if ((int)$p['id_periodo'] === $per) $perActual = $p;

$cargas = cargas_periodo($conexion, $per);
$eventos = eventos_periodo($conexion, $per);
$q = $conexion->prepare('SELECT c.*, a.asignatura AS asig_a, a.seccion AS sec_a, a.docente AS doc_a, a.aula AS aula_a, b.asignatura AS asig_b, b.seccion AS sec_b, b.docente AS doc_b
    FROM vista_cruces_horario c JOIN vista_horarios a ON a.id_horario = c.id_horario_a JOIN vista_horarios b ON b.id_horario = c.id_horario_b
    WHERE c.id_periodo = ? ORDER BY c.dia_semana, c.desde LIMIT 50');
$q->execute([$per]); $cruces = $q->fetchAll();
$coincidencias = coincidencias_periodo($conexion, $per);
$q = $conexion->prepare('SELECT h.accion, h.detalle, h.fecha, u.nombre FROM historial_horario h LEFT JOIN usuario_sistema u ON u.id_usuario = h.id_usuario WHERE h.id_periodo = ? ORDER BY h.id_historial DESC LIMIT 6');
$q->execute([$per]); $historial = $q->fetchAll();
$importaciones = $conexion->query('SELECT id_importacion, nombre_archivo, fecha_importacion, estado, filas_total, filas_aceptadas FROM importacion_horario ORDER BY id_importacion DESC LIMIT 4')->fetchAll();
$incompletos = (int)$conexion->query('SELECT COUNT(*) FROM docente WHERE activo = 1 AND (codigo_condicion IS NULL OR codigo_jornada IS NULL OR codigo_pension IS NULL OR fecha_ingreso IS NULL OR id_departamento IS NULL)')->fetchColumn();
$aulasActivas = (int)$conexion->query('SELECT COUNT(*) FROM aula WHERE activa = 1')->fetchColumn();

$situaciones = array_count_values(array_map(static fn($j) => $j['situacion'][2], $per ? jornadas_periodo($conexion, $per) : []));
$conJornada = array_sum($situaciones) - ($situaciones['sin-carga'] ?? 0);

$asignadas = 0.0; $cubiertas = 0.0; $aprobadas = 0; $porEstado = array_fill_keys(array_keys(ESTADOS_PROGRAMACION), 0); $porDepto = [];
foreach ($cargas as $c) {
    $asignadas += $c['horas']; $cubiertas += min($c['horas'], $c['programadas']);
    $porEstado[$c['avance']]++; if ($c['estado'] === 'APROBADA') $aprobadas++;
    $d = nombre_departamento($c['departamento']); $porDepto[$d] = ($porDepto[$d] ?? 0) + $c['horas'];
}
arsort($porDepto);
$faltan = round($asignadas - $cubiertas, 2);
$porDia = []; $porAula = []; $aulasUso = [];
foreach ($eventos as $ev) {
    $porDia[$ev['dia']][$ev['tipo']] = ($porDia[$ev['dia']][$ev['tipo']] ?? 0) + $ev['horas'];
    $k = $ev['aula'] ?? 'Sin aula'; $porAula[$k] = ($porAula[$k] ?? 0) + $ev['horas'];
    if ($ev['id_aula'] !== null) $aulasUso[$ev['id_aula']] = true;
}
arsort($porAula);
$pendientes = array_values(array_filter($cargas, static fn($c) => $c['avance'] !== 'COMPLETA'));
usort($pendientes, static fn($a, $b) => ($b['horas'] - $b['programadas']) <=> ($a['horas'] - $a['programadas']));
$num = static fn(float $h) => rtrim(rtrim(number_format($h, 1), '0'), '.');
$url = 'horarios.php?periodo=' . $per;

// El titular dice lo más importante que ocurre ahora.
if (!$perActual) { $h1 = 'Aún no hay un período'; $bajada = 'Registra el período académico en <a href="carga.php#catalogos">Carga</a> para empezar a asignar horas.'; }
elseif (!$cargas) { $h1 = 'La semana está en blanco'; $bajada = 'Todavía no hay docentes asignados en ' . e(nombre_periodo($perActual)) . '. <a href="carga.php?periodo=' . $per . '">Asigna la carga</a> o <a href="importar.php?periodo=' . $per . '">importa un archivo</a>.'; }
elseif ($cruces) { $h1 = 'Hay <em>' . count($cruces) . '</em> ' . (count($cruces) === 1 ? 'cruce' : 'cruces') . ' por resolver'; $bajada = 'Dos clases usan a la vez al mismo docente, sección o aula. <a href="#revisar">Ver cuáles</a>.'; }
elseif ($faltan > 0) { $h1 = 'Faltan <em>' . e($num($faltan)) . ' horas</em> por ubicar'; $bajada = '<strong>' . e($num($cubiertas)) . ' de ' . e($num($asignadas)) . ' horas</strong> de clase ya tienen día y hora en ' . e(nombre_periodo($perActual)) . '.'; }
else { $h1 = 'La semana está <em>completa</em>'; $bajada = 'Las <strong>' . e($num($asignadas)) . ' horas</strong> de clase asignadas en ' . e(nombre_periodo($perActual)) . ' tienen día y hora, sin cruces de docente ni de aula.'
    . ($coincidencias ? ' Pero <a href="#revisar">' . (count($coincidencias) === 1 ? 'un grupo tiene' : count($coincidencias) . ' grupos tienen') . ' dos clases a la vez</a>.' : ''); }

$leyenda = '<div class="leyenda" style="margin-top:1rem"><span><i></i>Teoría</span><span><i class="practica"></i>Práctica</span><span><i class="laboratorio"></i>Laboratorio</span></div>';
pagina_inicio('Inicio', 'dashboard');
banda($h1, $bajada,
    selector_periodo($periodos, $per) . ($perActual ? '<a class="btn principal" href="' . e($url) . '">' . ($faltan > 0 ? 'Ubicar horas' : 'Abrir horario') . '</a>' : ''),
    $eventos ? '<div class="mural-caja" id="mural" role="img" aria-label="' . e('Mosaico de la semana con ' . count($eventos) . ' clases. El detalle por día está en la tabla de horas por día.') . '" style="min-height:22rem"></div>' . $leyenda : '');
?>
<?php if ($pendientes): ?>
<section class="hoja"><div class="hoja-cab"><div><h2><?=$faltan > 0 ? 'Por ubicar' : 'Con horas de más'?></h2><p class="nota"><?=e(implode(', ', array_filter([$porEstado['SIN_HORARIO'] ? $porEstado['SIN_HORARIO'] . ' sin horario' : '', $porEstado['PARCIAL'] ? $porEstado['PARCIAL'] . ' a medias' : '', $porEstado['EXCEDIDA'] ? $porEstado['EXCEDIDA'] . ' con más horas de las asignadas' : ''])))?>.</p></div>
<?php if ($faltan > 0): ?><a class="btn" href="<?=e($url)?>&amp;proponer=1"><?=icono('propuesta')?>Proponer horario</a><?php endif; ?></div>
<div class="tabla-caja"><table><thead><tr><th>Asignatura</th><th>Docente</th><th>Tipo</th><th class="der">Diferencia</th><th>Avance</th><th></th></tr></thead><tbody>
<?php foreach (array_slice($pendientes, 0, 8) as $c): $f = $c['horas'] - $c['programadas']; ?>
<tr><td><strong><?=e($c['asignatura'])?></strong><span class="sub"><?=e(($c['ciclo'] ? 'Ciclo ' . romano($c['ciclo']) . ', sección ' : 'Sección ') . $c['seccion'])?></span></td><td><?=e($c['docente'])?></td>
<td><span class="tipo <?=strtolower($c['tipo'])?>"><?=e(TIPOS_ACTIVIDAD[$c['tipo']])?></span></td><td class="der num"><?=$f > 0 ? 'Faltan ' . e(formato_horas($f)) : 'Sobran ' . e(formato_horas(-$f))?></td>
<td><span class="estado <?=['SIN_HORARIO' => 'vacio', 'PARCIAL' => 'medio', 'EXCEDIDA' => 'mal'][$c['avance']]?>"><?=e(ESTADOS_PROGRAMACION[$c['avance']])?></span></td>
<td class="der"><a href="<?=e($url)?>&amp;carga=<?=$c['id']?>"><?=$f > 0 ? 'Ubicar' : 'Revisar'?></a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if (count($pendientes) > 8): ?><p class="nota" style="margin-top:1rem">Hay <?=count($pendientes) - 8?> más en <a href="<?=e($url)?>">Horarios</a>.</p><?php endif; ?></section>
<?php endif; ?>

<div class="dos">
  <section class="hoja" id="revisar"><h2>Por revisar</h2>
  <?php if (!$cruces && !$coincidencias && !$incompletos): ?><p class="nota" style="margin-top:.8rem">Nada pendiente: no hay cruces y todas las fichas docentes están completas.</p>
  <?php else: ?><ul class="lista" style="margin-top:1rem">
    <?php foreach ($cruces as $c): ?><li><div class="cuerpo"><span class="estado mal">Cruce de <?=['DOCENTE' => 'docente', 'SECCION' => 'sección', 'AULA' => 'aula'][$c['tipo_cruce']]?></span>
      <span class="sub"><?=e($c['asig_a'] . ' ' . $c['sec_a'] . ' (' . $c['doc_a'] . ') y ' . $c['asig_b'] . ' ' . $c['sec_b'] . ' (' . $c['doc_b'] . ')')?></span></div><span class="dato"><?=e(DIAS_SEMANA[(int)$c['dia_semana']] . ' ' . hora_corta($c['desde']) . ' a ' . hora_corta($c['hasta']))?></span></li><?php endforeach; ?>
    <?php foreach ($coincidencias as $c): ?><li><div class="cuerpo"><span class="estado medio">El grupo <a href="<?=e($url . '&ver=ciclo&id=' . $c['ciclo_malla'] . '-' . rawurlencode($c['etiqueta']))?>"><?=e(romano((int)$c['ciclo_malla']) . '-' . $c['etiqueta'])?></a> tiene dos clases a la vez</span>
      <span class="sub"><?=e($c['asig_a'] . ' (' . TIPOS_ACTIVIDAD[$c['tipo_a']] . ') y ' . $c['asig_b'] . ' (' . TIPOS_ACTIVIDAD[$c['tipo_b']] . ')')?></span></div><span class="dato"><?=e(DIAS_SEMANA[(int)$c['dia_semana']] . ' ' . hora_corta($c['desde']) . ' a ' . hora_corta($c['hasta']))?></span></li><?php endforeach; ?>
    <?php if ($incompletos): ?><li><div class="cuerpo"><span class="estado vacio"><?=$incompletos?> fichas docentes incompletas</span><span class="sub">Les falta condición, jornada, pensión, departamento o fecha de ingreso.</span></div><a href="index.php?incompletos=1">Completar</a></li><?php endif; ?>
  </ul><?php endif; ?></section>

  <section class="hoja"><h2>El período en cifras</h2><dl class="cifras" style="margin-top:1rem">
    <dt>Horas programadas</dt><dd><?=e($num($cubiertas))?> de <?=e($num($asignadas))?></dd>
    <dt>Clases en la semana</dt><dd><?=count($eventos)?></dd>
    <dt>Cargas aprobadas</dt><dd><?=$aprobadas?> de <?=count($cargas)?></dd>
    <dt>Docentes con carga</dt><dd><?=count(array_unique(array_column($cargas, 'codigo_docente')))?></dd>
    <dt>Jornadas completas</dt><dd><a href="jornada.php?periodo=<?=$per?>"><?=$situaciones['completa'] ?? 0?> de <?=$conJornada?></a></dd>
    <dt>Aulas en uso</dt><dd><?=count($aulasUso)?> de <?=$aulasActivas?></dd>
  </dl></section>
</div>

<?php if ($cargas): $maxDia = max(1, ...array_map('array_sum', $porDia ?: [[0]])); $maxAula = max(1, ...array_values($porAula ?: [0])); $maxDep = max(1, ...array_values($porDepto)); ?>
<section class="hoja"><div class="tres">
  <div><h2>Horas por día</h2>
    <div class="columnas"><?php foreach (range(1, max(6, ...array_keys($porDia ?: [6 => 1]))) as $d): $t = array_sum($porDia[$d] ?? []); ?>
      <div class="col" tabindex="0" data-punta="<?=e(DIAS_SEMANA[$d] . ': ' . formato_horas($t) . implode('', array_map(static fn($k) => "\n" . TIPOS_ACTIVIDAD[$k] . ': ' . formato_horas($porDia[$d][$k] ?? 0), array_keys(TIPOS_ACTIVIDAD))))?>">
        <div class="pila-col"><b><?=e($num($t))?></b><?php foreach (TIPOS_ACTIVIDAD as $k => $_) if (!empty($porDia[$d][$k])) echo '<i class="' . strtolower($k) . '" style="height:' . round(82 * $porDia[$d][$k] / $maxDia, 1) . '%"></i>'; ?></div>
        <span class="eje"><?=DIAS_CORTOS[$d]?></span></div><?php endforeach; ?></div>
    <div class="leyenda" style="margin-top:.9rem"><span><i></i>Teoría</span><span><i class="practica"></i>Práctica</span><span><i class="laboratorio"></i>Laboratorio</span></div></div>
  <div><h2>Horas por aula</h2><ul class="barras"><?php foreach (array_slice($porAula, 0, 7, true) as $k => $h): ?><li><span><?=e($k)?></span><b><?=e($num($h))?></b><span class="pista"><span style="width:<?=round(100 * $h / $maxAula, 1)?>%"></span></span></li><?php endforeach; ?></ul>
    <?php if (count($porAula) > 7): ?><p class="nota" style="margin-top:1rem"><a href="aulas.php?periodo=<?=$per?>">Ver todas las aulas</a></p><?php endif; ?></div>
  <div><h2>Horas por departamento</h2><ul class="barras"><?php foreach (array_slice($porDepto, 0, 7, true) as $k => $h): ?><li><span><?=e($k)?></span><b><?=e($num($h))?></b><span class="pista"><span style="width:<?=round(100 * $h / $maxDep, 1)?>%"></span></span></li><?php endforeach; ?></ul></div>
</div></section>
<?php endif; ?>

<div class="dos">
  <section class="hoja"><h2>Últimos cambios</h2>
  <?php if (!$historial): ?><p class="nota" style="margin-top:.8rem">Aquí aparecerá quién ubica, mueve o quita cada clase.</p><?php else: ?>
  <ul class="lista" style="margin-top:1rem"><?php foreach ($historial as $h): ?><li><div class="cuerpo"><strong><?=['CREAR' => 'Clase ubicada', 'MOVER' => 'Clase movida', 'ELIMINAR' => 'Clase retirada', 'PROPUESTA' => 'Propuesta asignada', 'IMPORTAR' => 'Importación'][$h['accion']]?></strong><span class="sub"><?=e($h['detalle'])?></span></div><time><?=e(date('d/m H:i', strtotime($h['fecha'])) . ($h['nombre'] ? ', ' . $h['nombre'] : ''))?></time></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="hoja"><div class="hoja-cab" style="margin:0"><h2>Importaciones</h2><a href="importar.php">Importar archivo</a></div>
  <?php if (!$importaciones): ?><p class="nota" style="margin-top:.8rem">Todavía no se importó ningún archivo de horarios.</p><?php else: ?>
  <ul class="lista" style="margin-top:1rem"><?php foreach ($importaciones as $i): ?><li><div class="cuerpo"><a href="importar.php?id=<?=e($i['id_importacion'])?>"><?=e($i['nombre_archivo'])?></a><span class="sub"><?=$i['estado'] === 'PROCESADA' ? e($i['filas_aceptadas'] . ' de ' . $i['filas_total'] . ' filas asignadas') : 'Pendiente de asignar'?></span></div><time><?=e(date('d/m H:i', strtotime($i['fecha_importacion'])))?></time></li><?php endforeach; ?></ul><?php endif; ?></section>
</div>
<script>window.UNT_MURAL = <?=json_script($eventos)?>;</script>
<?php pagina_fin('grilla.js', 'dashboard.js');
