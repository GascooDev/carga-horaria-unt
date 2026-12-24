<?php
declare(strict_types=1);
// Declaración de la carga académica docente: formato F01-CAD del Reglamento N.º 005-2024-APER-ACAD/URH.
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';
require_once __DIR__ . '/lib/jornada.php';

if (migraciones_pendientes($conexion)) redireccion('jornada.php');
$periodos = $conexion->query('SELECT * FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos); $p = null;
foreach ($periodos as $x) if ((int)$x['id_periodo'] === $per) $p = $x;
$codigo = is_string($_GET['docente'] ?? null) ? $_GET['docente'] : mi_codigo();
if (!es_personal() && !puede_ver_docente($codigo)) negar();
$j = $p && $codigo !== '' ? jornadas_periodo($conexion, $per, $codigo)[$codigo] ?? null : null;
if (!$j) { flash('error', 'Elige un docente para ver su declaración.'); redireccion('jornada.php'); }
$cursos = cursos_docente($conexion, $per, $codigo);
$fecha = static fn(string $f): string => date('d/m/Y', strtotime($f));
$h = static fn(float $v): string => $v > 0 ? num_horas($v) : '';
$grado = ['NOM' => 'Ordinario', 'CON' => 'Contratado'][$j['condicion'] ?? ''] ?? '';

pagina_inicio('Declaración de ' . $j['docente'], 'jornada');
banda('Declaración de carga', e($j['docente']) . ', ' . e(nombre_periodo($p)) . '. Formato F01-CAD.',
    '<a class="btn" href="jornada.php?periodo=' . $per . '&amp;docente=' . e(rawurlencode($codigo)) . '">'  . (es_personal() ? 'Volver a su jornada' : 'Volver') . '</a><a class="btn" href="horario_semanal.php?periodo=' . $per . '&amp;docente=' . e(rawurlencode($codigo)) . '">Horario F03-CAD</a><button class="btn principal" type="button" data-imprimir>' . icono('imprimir') . 'Imprimir</button>');
$fila = static function (int|string $n, string $rubro, float $horas, array $textos) use ($h): string {
    return '<tr><td>' . ($n !== '' ? $n . '. ' : '') . e($rubro) . '</td><td>' . implode('<br>', array_map('e', $textos)) . '</td><td class="der num">' . $h($horas) . '</td></tr>';
};
$detalle = static function (string $k) use ($j): array {
    $a = array_filter($j['actividades'], static fn($x) => $x['rubro'] === $k);
    return [(float)array_sum(array_column($a, 'horas')), array_map(static fn($x) => texto_actividad($x) . ($x['documento'] !== '' ? ' (' . $x['documento'] . ')' : ''), array_values($a))];
};
?>
<style>@media print{@page{size:A4 portrait;margin:12mm}.banda{display:none!important}}</style>
<?php if ($j['jornada'] === null || abs($j['total'] - $j['jornada']) > 0.01): ?><div class="aviso info no-imprimir"><?=$j['jornada'] === null ? 'Falta definir la jornada de este docente, así que el total no se pudo comprobar.' : 'La declaración suma ' . num_horas($j['total']) . ' h y su jornada es de ' . num_horas($j['jornada']) . ' h.'?></div><?php endif; ?>
<section class="hoja formato">
<h2>Declaración de la carga académica docente <span>(F01-CAD)</span></h2>
<table><tbody>
<tr><td colspan="3"><small>Facultad o filial</small><?=e($j['facultad'] ? nombre_departamento($j['facultad']) : '')?></td><td colspan="2"><small>Departamento académico</small><?=e($j['departamento'] ? nombre_departamento($j['departamento']) : '')?></td></tr>
<tr><td><small>DNI</small><?=e($j['dni'])?></td><td><small>Nombre completo</small><?=e($j['docente'])?></td><td><small>Condición</small><?=e($grado)?></td><td><small>Categoría</small><?=e($j['categoria'] ?? ($j['codigo_tipo_contrato'] ? 'Contrato ' . $j['codigo_tipo_contrato'] : ''))?></td><td><small>Modalidad</small><?=e($j['codigo_jornada'] ?? '')?><?=$j['jornada'] !== null ? ', ' . num_horas($j['jornada']) . ' h' : ''?></td></tr>
<tr><td><small>Año académico</small><?=e($p['anio'])?></td><td><small>Semestre</small><?=e(['', 'I', 'II', 'Verano'][(int)$p['ciclo']] ?? $p['ciclo'])?></td><td colspan="2"><small>Fecha de inicio</small><?=$fecha($p['fecha_inicio'])?></td><td><small>Fecha de término</small><?=$fecha($p['fecha_fin'])?></td></tr>
</tbody></table>
<div class="tabla-formato"><table><thead><tr><th colspan="10">I. Carga horaria lectiva</th></tr>
<tr><th>Código</th><th>Curso o asignatura</th><th>Tipo</th><th>Programa o escuela</th><th>Ciclo</th><th>Sección</th><th>N.º de alumnos</th><th class="der">Teoría</th><th class="der">Práctica</th><th class="der">Total</th></tr></thead><tbody>
<?php foreach ($cursos as $c): ?><tr><td class="num"><?=e($c['codigo'])?></td><td><?=e($c['asignatura'])?></td><td><?=e($c['tipo_curso'])?></td><td><?=e($c['escuela'])?></td><td><?=$c['ciclo'] ? romano((int)$c['ciclo']) : ''?></td><td><?=e($c['etiqueta'])?></td><td class="num"><?=e($c['alumnos'])?></td><td class="der num"><?=$h((float)$c['t'])?></td><td class="der num"><?=$h((float)$c['p'])?></td><td class="der num"><?=num_horas((float)$c['total'])?></td></tr><?php endforeach; ?>
<?php if (!$cursos): ?><tr><td colspan="10">Sin carga lectiva aprobada.</td></tr><?php endif; ?>
<?php if ($cursos): ?><tr><td colspan="10"><small>Tipo de curso: <?=e(implode(', ', array_map(static fn($k, $v) => $k . ' ' . mb_strtolower($v), array_keys(TIPOS_CURSO), TIPOS_CURSO)))?>.</small></td></tr><?php endif; ?>
<tr class="suma"><td colspan="9">Total de carga lectiva</td><td class="der num"><?=num_horas($j['clases'])?></td></tr></tbody></table></div>
<table class="no-lectiva"><thead><tr><th colspan="3">II. Carga horaria no lectiva</th></tr></thead><tbody>
<tr class="sub-titulo"><td colspan="3">Complementaria</td></tr>
<?php echo $fila(1, 'Preparación y evaluación', $j['preparacion'], []); $n = 1;
foreach (RUBROS as $k => $r) {
    [$horas, $textos] = $detalle($k);
    if ($k === 'COMISION') echo '<tr class="sub-titulo"><td colspan="3">Administrativa</td></tr>';
    // El formato oficial no numera la acreditación: se agrega solo cuando el docente la tiene.
    if ($k === 'ACREDITACION') { if ($horas > 0) echo $fila('', $r['nombre'], $horas, $textos); continue; }
    echo $fila(++$n, $r['nombre'], $horas, $textos);
} ?>
<tr class="suma"><td colspan="2">Total de horas de carga académica</td><td class="der num"><?=num_horas($j['total'])?></td></tr></tbody></table>
<div class="firmas"><span>Firma del docente</span><span>Firma y sello del director de departamento</span><span>V.º B.º del decano</span></div>
</section>
<?php $incompletos = count(array_filter($cursos, static fn($c) => $c['tipo_curso'] === null || $c['alumnos'] === null));
if ($incompletos): ?><p class="nota no-imprimir"><?=$incompletos === 1 ? 'A un curso le falta' : 'A ' . $incompletos . ' cursos les falta'?> el tipo o el número de alumnos. <?php if (es_personal()): ?><a href="carga.php?periodo=<?=$per?>#secciones">Complétalo en Carga</a>.<?php else: ?>Pide a Dirección que lo complete.<?php endif; ?></p><?php endif; ?>
<?php pagina_fin();
