<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_personal();
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';
require_once __DIR__ . '/lib/jornada.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Reportes', 'reportes'); banda('Reportes'); exigir_esquema($conexion); }

$periodos = $conexion->query('SELECT * FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos);
$perNombre = ''; foreach ($periodos as $p) if ((int)$p['id_periodo'] === $per) $perNombre = nombre_periodo($p);
$reporte = $per ? jornadas_periodo($conexion, $per) : [];

if (isset($_GET['csv']) && $per) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="carga_academica_' . preg_replace('/[^A-Za-z0-9-]/', '', $perNombre) . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Codigo', 'Docente', 'Departamento', 'Condicion', 'Jornada', 'Horas de jornada', 'Clases', 'Clases minimas', 'Preparacion y evaluacion', 'No lectiva', 'Total', 'Situacion', 'Observaciones'], ';', '"', '');
    foreach ($reporte as $r) {
        $datos = [$r['codigo_docente'], $r['docente'], nombre_departamento($r['departamento']), condicion_docente($r), $r['codigo_jornada'], $r['jornada'], $r['clases'], $r['minimo'], $r['preparacion'], $r['no_lectiva'], $r['total'], $r['situacion'][0], implode(' ', array_column($r['avisos'], 0))];
        // Un texto que empieza como fórmula se entrega como texto literal.
        fputcsv($out, array_map(static fn($v) => is_string($v) && preg_match('/^\s*[=+\-@]/u', $v) ? "'" . $v : $v, $datos), ';', '"', '');
    }
    fclose($out); exit;
}

$total = array_sum(array_column($reporte, 'clases'));
$conCarga = count(array_filter($reporte, static fn($r) => $r['clases'] > 0));
$bajo = static fn(array $r): bool => $r['clases'] > 0 && $r['minimo'] !== null && $r['clases'] < $r['minimo'];
$cuenta = ['completa' => 0, 'falta' => 0, 'excede' => 0, 'sin-jornada' => 0, 'sin-carga' => 0]; $porDepto = [];
foreach ($reporte as $r) { $cuenta[$r['situacion'][2]]++; $d = nombre_departamento($r['departamento']); $porDepto[$d] = ($porDepto[$d] ?? 0) + $r['clases']; }
$deptos = array_keys($porDepto); arsort($porDepto);
$max = max(1, ...array_values($porDepto ?: [0]));
$num = static fn(float $h) => rtrim(rtrim(number_format($h, 1), '0'), '.');

pagina_inicio('Reportes', 'reportes');
banda('Carga académica', $per ? '<strong>' . $num($total) . ' horas de clase aprobadas</strong> en ' . e($perNombre) . ', repartidas entre ' . $conCarga . ' de ' . count($reporte) . ' docentes activos.' : 'Registra un período para ver el reporte.',
    selector_periodo($periodos, $per) . '<button class="btn" type="button" data-imprimir>' . icono('imprimir') . 'Imprimir</button><a class="btn principal" href="?periodo=' . $per . '&amp;csv=1">' . icono('bajar') . 'Exportar CSV</a>');
?>
<section class="hoja">
    <div class="filtros">
      <label class="busca">Buscar<input type="search" id="rTexto" placeholder="Docente o código" autocomplete="off"></label>
      <label>Departamento<select id="rDepto"><option value="">Todos</option><?php foreach ($deptos as $d): ?><option><?=e($d)?></option><?php endforeach; ?></select></label>
      <label>Situación<select id="rSituacion"><option value="">Todas</option><option value="con">Con carga</option><option value="completa">Jornada completa</option><option value="falta">Le faltan horas</option><option value="excede">Excede su jornada</option><option value="bajo">Bajo el mínimo de clases</option><option value="sin-jornada">Sin jornada definida</option><option value="sin-carga">Sin carga</option></select></label>
    </div>
    <div class="tabla-caja"><table id="tReporte"><thead><tr><th>Docente</th><th>Jornada</th><th class="der">Clases</th><th class="der">Preparación</th><th class="der">No lectiva</th><th class="der">Total</th><th>Situación</th></tr></thead><tbody>
    <?php if (!$reporte): ?><tr><td colspan="7" class="vacio-tabla">No hay docentes activos para mostrar.</td></tr><?php endif; ?>
    <?php $grupo = null; foreach ($reporte as $r): $d = nombre_departamento($r['departamento']); [$texto, $clase, $filtro] = $r['situacion'];
      if ($grupo !== $d): $grupo = $d; ?><tr class="fila-grupo" data-grupo="<?=e($d)?>"><td colspan="7"><?=e($d)?></td></tr><?php endif; ?>
      <tr data-depto="<?=e($d)?>" data-situacion="<?=$filtro?><?=$bajo($r) ? ' bajo' : ''?>" data-texto="<?=e($r['docente'] . ' ' . $r['codigo_docente'])?>">
        <td><a class="nombre" href="jornada.php?periodo=<?=$per?>&amp;docente=<?=e(rawurlencode((string)$r['codigo_docente']))?>"><?=e($r['docente'])?></a><span class="sub"><?=e(condicion_docente($r))?></span></td>
        <td class="num"><?=$r['jornada'] !== null ? num_horas($r['jornada']) . ' h' : '<span class="nota">Por completar</span>'?></td>
        <td class="der num"><?=num_horas($r['clases'])?><?php if ($bajo($r)): ?><span class="sub">mínimo <?=num_horas($r['minimo'])?></span><?php endif; ?></td>
        <td class="der num"><?=num_horas($r['preparacion'])?></td><td class="der num"><?=num_horas($r['no_lectiva'])?></td>
        <td class="der num"><strong><?=num_horas($r['total'])?></strong></td>
        <td><span class="estado <?=$clase?>"><?=e($texto)?></span></td></tr>
    <?php endforeach; ?><tr id="rSin" hidden><td colspan="7" class="vacio-tabla">Ningún docente coincide con estos filtros.</td></tr></tbody></table></div>
    <p class="nota" style="margin-top:1.2rem">Solo cuentan las clases aprobadas. Los límites salen de la RCU 157-2024/UNT.</p>
  </section>
<section class="hoja"><div class="dos"><div><h2>Clases por departamento</h2><ul class="barras"><?php foreach ($porDepto as $d => $h): ?><li><span><?=e($d)?></span><b><?=e($num($h))?></b><span class="pista"><span style="width:<?=round(100 * $h / $max, 1)?>%"></span></span></li><?php endforeach; ?></ul></div>
    <div><h2>Docentes por situación</h2><dl class="cifras" style="margin-top:1.1rem"><dt>Jornada completa</dt><dd><?=$cuenta['completa']?></dd><dt>Le faltan horas</dt><dd><?=$cuenta['falta']?></dd><dt>Exceden su jornada</dt><dd><?=$cuenta['excede']?></dd><dt>Bajo el mínimo de clases</dt><dd><?=count(array_filter($reporte, $bajo))?></dd><dt>Sin jornada definida</dt><dd><?=$cuenta['sin-jornada']?></dd><dt>Sin carga</dt><dd><?=$cuenta['sin-carga']?></dd></dl></div></div></section>
<?php pagina_fin('reportes.js');
