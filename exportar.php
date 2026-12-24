<?php
declare(strict_types=1);
// Horario del período en CSV, con las mismas columnas que acepta Importar.
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_personal();
require_once __DIR__ . '/lib/horarios.php';

$per = (int)($_GET['periodo'] ?? 0);
$q = $conexion->prepare('SELECT * FROM periodo_academico WHERE id_periodo = ?'); $q->execute([$per]);
$periodo = $q->fetch();
if (!$periodo) { flash('error', 'Elige un período para exportar.'); redireccion('horarios.php'); }
$q = $conexion->prepare('SELECT codigo_docente, codigo_asignatura, seccion, tipo_actividad, dia_semana, hora_inicio, hora_fin, aula, asignatura, docente
    FROM vista_horarios WHERE id_periodo = ? AND estado_carga <> "ANULADA" ORDER BY dia_semana, hora_inicio, asignatura, seccion');
$q->execute([$per]);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="horarios_' . preg_replace('/[^A-Za-z0-9-]/', '', nombre_periodo($periodo)) . '.csv"');
header('Cache-Control: no-store');
$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
fputcsv($o, ['codigo_docente', 'codigo_asignatura', 'seccion', 'tipo_actividad', 'dia', 'hora_inicio', 'hora_fin', 'aula', 'asignatura', 'docente'], ';', '"', '');
foreach ($q as $h) {
    $fila = [$h['codigo_docente'], $h['codigo_asignatura'], $h['seccion'], $h['tipo_actividad'], DIAS_SEMANA[(int)$h['dia_semana']], hora_corta($h['hora_inicio']), hora_corta($h['hora_fin']), $h['aula'], $h['asignatura'], $h['docente']];
    // Un texto que empieza como fórmula se entrega como texto literal.
    fputcsv($o, array_map(static fn($v) => is_string($v) && preg_match('/^\s*[=+\-@]/u', $v) ? "'" . $v : $v, $fila), ';', '"', '');
}
fclose($o);
