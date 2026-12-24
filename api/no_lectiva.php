<?php
declare(strict_types=1);
// Horario de la carga no lectiva de un docente: guardar o quitar un bloque.
require_once dirname(__DIR__) . '/funciones.php';
require_once dirname(__DIR__) . '/conexion.php';
require_once dirname(__DIR__) . '/lib/horarios.php';
autenticar_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder_json(['ok' => false, 'error' => 'Método no permitido.'], 405);
try {
    $p = leer_json(5000);
    $codigo = is_string($p['codigo_docente'] ?? null) ? $p['codigo_docente'] : ''; $periodo = (int)($p['periodo'] ?? 0);
    if (!puede_ver_docente($codigo)) negar();
    switch ($p['accion'] ?? '') {
        case 'guardar':
            $mensaje = empty($p['id']) ? 'Actividad ubicada.' : 'Actividad cambiada.';
            guardar_no_lectiva($conexion, $periodo, $codigo, $p); break;
        case 'quitar':
            $q = $conexion->prepare('DELETE FROM horario_no_lectivo WHERE id_bloque = ? AND codigo_docente = ? AND id_periodo = ?');
            $q->execute([(int)($p['id'] ?? 0), $codigo, $periodo]);
            if (!$q->rowCount()) throw new RuntimeException('Ese bloque ya no existe. Recarga la página.');
            $mensaje = 'Actividad retirada del horario. Sus horas siguen contando.'; break;
        default: throw new InvalidArgumentException('Acción inválida.');
    }
    $j = jornadas_periodo($conexion, $periodo, $codigo)[$codigo];
    responder_json(['ok' => true, 'mensaje' => $mensaje, 'bloques' => $j['bloques'], 'avisos' => $j['avisos']]);
} catch (PDOException $e) {
    error_log('UNT API no lectiva: ' . $e->getMessage());
    responder_json(['ok' => false, 'error' => 'No se pudo guardar el horario.'], 409);
} catch (Throwable $e) {
    responder_json(['ok' => false, 'error' => ($e instanceof InvalidArgumentException || $e instanceof RuntimeException) ? $e->getMessage() : 'Solicitud inválida.'], 422);
}
