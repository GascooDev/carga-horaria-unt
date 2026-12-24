<?php
declare(strict_types=1);
// Disponibilidad de un docente en un período: GET la lee, POST la reemplaza.
require_once dirname(__DIR__) . '/funciones.php';
require_once dirname(__DIR__) . '/conexion.php';
autenticar_api();
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!puede_ver_docente((string)($_GET['codigo'] ?? ''))) negar();
        $q = $conexion->prepare('SELECT dia_semana AS dia, hora, estado FROM disponibilidad_docente WHERE codigo_docente = ? AND id_periodo = ?');
        $q->execute([(string)($_GET['codigo'] ?? ''), (int)($_GET['periodo'] ?? 0)]);
        responder_json(['ok' => true, 'celdas' => $q->fetchAll()]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder_json(['ok' => false, 'error' => 'Método no permitido.'], 405);
    $p = leer_json(30000);
    $codigo = (string)($p['codigo_docente'] ?? ''); $periodo = (int)($p['periodo'] ?? 0);
    if (!puede_ver_docente($codigo)) negar();
    $q = $conexion->prepare('SELECT (SELECT COUNT(*) FROM docente WHERE codigo_docente = ?) + (SELECT COUNT(*) FROM periodo_academico WHERE id_periodo = ?)');
    $q->execute([$codigo, $periodo]);
    if ((int)$q->fetchColumn() !== 2) throw new InvalidArgumentException('Docente o período inválido.');
    $conexion->beginTransaction();
    $conexion->prepare('DELETE FROM disponibilidad_docente WHERE codigo_docente = ? AND id_periodo = ?')->execute([$codigo, $periodo]);
    $ins = $conexion->prepare('INSERT INTO disponibilidad_docente (codigo_docente, id_periodo, dia_semana, hora, estado) VALUES (?,?,?,?,?)');
    foreach (is_array($p['celdas'] ?? null) ? $p['celdas'] : [] as $c) {
        $dia = (int)($c['dia'] ?? 0); $hora = (int)($c['hora'] ?? -1); $estado = (string)($c['estado'] ?? '');
        if ($dia < 1 || $dia > 7 || $hora < 0 || $hora > 23 || !in_array($estado, ['PREFERIDA', 'NO_DISPONIBLE'], true)) throw new InvalidArgumentException('Hay una hora inválida.');
        $ins->execute([$codigo, $periodo, $dia, $hora, $estado]);
    }
    $conexion->commit();
    responder_json(['ok' => true, 'mensaje' => 'Disponibilidad guardada.']);
} catch (Throwable $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    if ($e instanceof PDOException) error_log('UNT API disponibilidad: ' . $e->getMessage());
    responder_json(['ok' => false, 'error' => $e instanceof PDOException ? 'No se pudo guardar la disponibilidad.' : $e->getMessage()], 422);
}
