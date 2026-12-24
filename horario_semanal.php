<?php
declare(strict_types=1);
// Horario semanal de la carga académica docente: formato F03-CAD de la RCU 157-2024/UNT (art. 17.1).
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';

if (migraciones_pendientes($conexion)) redireccion('jornada.php');
$periodos = $conexion->query('SELECT * FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos); $p = null;
foreach ($periodos as $x) if ((int)$x['id_periodo'] === $per) $p = $x;
$codigo = is_string($_GET['docente'] ?? null) ? $_GET['docente'] : mi_codigo();
if (!es_personal() && !puede_ver_docente($codigo)) negar();
$j = $p && $codigo !== '' ? jornadas_periodo($conexion, $per, $codigo)[$codigo] ?? null : null;
if (!$j) { flash('error', 'Elige un docente para ver su horario.'); redireccion('jornada.php'); }
$cursos = cursos_docente($conexion, $per, $codigo);
$q = $conexion->prepare('SELECT id_seccion, tipo_actividad, dia_semana, hora_inicio, hora_fin, aula, horas_bloque FROM vista_horarios WHERE id_periodo = ? AND codigo_docente = ? AND estado_carga = "APROBADA" ORDER BY dia_semana, hora_inicio');
$q->execute([$per, $codigo]);
$clases = [];
foreach ($q as $h) $clases[$h['id_seccion']][$h['tipo_actividad'] === 'TEORIA' ? 'T' : 'P'][] = $h; // El laboratorio cuenta como práctica (art. 10.2).

$fecha = static fn(string $f): string => date('d/m/Y', strtotime($f));
$cuando = static fn(int $d, string $i, string $f): string => DIAS_F03[$d] . ' ' . hora_corta($i) . '-' . hora_corta($f);
$unicos = static fn(array $l): string => implode(', ', array_unique(array_filter($l, static fn($x) => (string)$x !== '')));
$nLectiva = array_merge([['id' => 0, 'rubro' => 'PREPARACION', 'horas' => $j['preparacion']]], $j['actividades']);
$sinHora = $j['clases'] + $j['preparacion'] + $j['no_lectiva'] - array_sum(array_column($j['bloques'], 'horas'))
    - array_sum(array_map(static fn($s) => array_sum(array_map(static fn($t) => array_sum(array_column($t, 'horas_bloque')), $s)), $clases));

pagina_inicio('Horario de ' . $j['docente'], 'jornada');
banda('Horario semanal', e($j['docente']) . ', ' . e(nombre_periodo($p)) . '. Formato F03-CAD.',
    '<a class="btn" href="jornada.php?periodo=' . $per . '&amp;docente=' . e(rawurlencode($codigo)) . '#semana">' . (es_personal() ? 'Volver a su jornada' : 'Volver') . '</a><button class="btn principal" type="button" data-imprimir>' . icono('imprimir') . 'Imprimir</button>');
?>
<style>@media print{@page{size:A4 portrait;margin:12mm}.banda{display:none!important}}</style>
<?php if ($sinHora > 0.01): ?><div class="aviso info no-imprimir"><?=$sinHora == 1 ? 'Falta 1 h' : 'Faltan ' . num_horas($sinHora) . ' h'?> por ubicar en la semana.</div><?php endif; ?>
<?php foreach ($j['cruces'] as $c): ?><div class="aviso error no-imprimir"><?=e($c['nombre'] . ' se cruza con ' . $c['asignatura'] . ' el ' . mb_strtolower(DIAS_SEMANA[(int)$c['dia_semana']]) . '.')?></div><?php endforeach; ?>
<section class="hoja formato semanal">
<h2>Horario semanal de la carga académica docente <span>(F03-CAD)</span></h2>
<table><tbody>
<tr><td colspan="2"><small>Facultad</small><?=e($j['facultad'] ? nombre_departamento($j['facultad']) : '')?></td><td colspan="2"><small>Departamento académico</small><?=e($j['departamento'] ? nombre_departamento($j['departamento']) : '')?></td></tr>
<tr><td><small>DNI</small><?=e($j['dni'])?></td><td><small>Docente</small><?=e($j['docente'])?></td><td colspan="2"><small>Categoría y modalidad</small><?=e(implode(', ', array_filter([condicion_docente($j), $j['codigo_jornada'], $j['jornada'] !== null ? num_horas($j['jornada']) . ' h' : ''])))?></td></tr>
<tr><td><small>Año académico</small><?=e($p['anio'])?></td><td><small>Semestre</small><?=e(['', 'I', 'II', 'Verano'][(int)$p['ciclo']] ?? $p['ciclo'])?></td><td><small>Fecha de inicio</small><?=$fecha($p['fecha_inicio'])?></td><td><small>Fecha de término</small><?=$fecha($p['fecha_fin'])?></td></tr>
</tbody></table>
<div class="tabla-formato"><table><thead><tr><th>Horario</th><th>Carga horaria lectiva (CHL)</th><th>Lugar</th><th>Aula</th><th class="der">Total</th></tr></thead><tbody>
<?php foreach ($cursos as $c): $s = $clases[$c['id_seccion']] ?? []; ?><tr><td class="num"><?php foreach (['T' => (float)$c['t'], 'P' => (float)$c['p']] as $k => $h): if ($h > 0 || !empty($s[$k])): ?><div><?=$k?>: <?=e(implode(', ', array_map(static fn($b) => $cuando((int)$b['dia_semana'], $b['hora_inicio'], $b['hora_fin']), $s[$k] ?? [])))?></div><?php endif; endforeach; ?></td>
<td><?=e($c['asignatura'])?>, sección <?=e($c['etiqueta'])?></td><td><?=e(lugar_facultad($c['facultad']))?></td><td><?=e($unicos(array_column(array_merge($s['T'] ?? [], $s['P'] ?? []), 'aula')))?></td><td class="der num"><?=num_horas((float)$c['total'])?></td></tr>
<?php endforeach; if (!$cursos): ?><tr><td colspan="5">Sin carga lectiva aprobada.</td></tr><?php endif; ?></tbody>
<thead><tr><th>Horario</th><th>Carga horaria no lectiva (CHNL)</th><th>Lugar</th><th>Aula</th><th class="der">Total</th></tr></thead><tbody>
<?php foreach (['PREPARACION' => NOMBRE_PREPARACION] + array_column(array_map(static fn($k, $r) => [$k, $r['nombre']], array_keys(RUBROS), RUBROS), 1, 0) as $k => $nombre):
    $h = (float)array_sum(array_column(array_filter($nLectiva, static fn($a) => $a['rubro'] === $k), 'horas'));
    if ($k === 'ACREDITACION' && $h <= 0) continue; // El formato oficial no la incluye.
    $b = array_filter($j['bloques'], static fn($x) => $x['rubro'] === $k); ?>
<tr><td class="num"><?=e(implode(', ', array_map(static fn($x) => $cuando($x['dia'], $x['inicio'], $x['fin']), $b)))?></td><td><?=e($nombre)?></td><td><?=e($unicos(array_column($b, 'lugar')))?></td><td><?=e($unicos(array_column($b, 'ambiente')))?></td><td class="der num"><?=$h > 0 ? num_horas($h) : ''?></td></tr>
<?php endforeach; ?>
<tr class="suma"><td colspan="4">Total de horas de carga académica</td><td class="der num"><?=num_horas($j['total'])?></td></tr></tbody></table></div>
<small>T: teoría. P: práctica. LU, MA, MI, JU, VI: lunes a viernes. SA: sábado, solo para carga lectiva y de forma excepcional.<br>Lugar: <?=e(implode(', ', array_map(static fn($k, $n) => $k . ' ' . $n, array_keys(LUGARES), LUGARES)))?>.</small>
<div class="firmas"><span>Firma del docente</span><span>Firma y sello del director de departamento</span><span>V.º B.º del decano</span></div>
</section>
<?php pagina_fin();
