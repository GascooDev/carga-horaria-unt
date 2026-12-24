<?php
declare(strict_types=1);
/*
 * API de horarios.
 *  preview          valida un bloque sin guardar
 *  guardar          crea o mueve un bloque
 *  eliminar         quita un bloque
 *  proponer         calcula una propuesta para las horas pendientes (no guarda)
 *  asignar_lote     guarda los bloques aceptados de una propuesta
 */
require_once dirname(__DIR__) . '/funciones.php';
require_once dirname(__DIR__) . '/conexion.php';
require_once dirname(__DIR__) . '/lib/horarios.php';
require_once dirname(__DIR__) . '/lib/propuesta.php';
autenticar_api(); solo_personal();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder_json(['ok' => false, 'error' => 'Método no permitido.'], 405);

$entero = static fn(array $p, string $k): ?int => isset($p[$k]) && $p[$k] !== '' ? (int)$p[$k] : null;
try {
    $p = leer_json(200000);
    switch ($p['accion'] ?? '') {
        case 'preview':
            $r = previsualizar_bloque($conexion, (int)($p['id_carga'] ?? 0), $p['dia_semana'] ?? '', $p['hora_inicio'] ?? '', $p['hora_fin'] ?? '',
                $entero($p, 'id_aula'), $entero($p, 'id_horario'));
            $c = $r['carga'];
            responder_json(['ok' => true, 'valido' => $r['ok'], 'errores' => $r['errores'], 'avisos' => $r['avisos'], 'cruces' => $r['cruces'],
                'carga' => $c ? ['horas' => (float)$c['horas_semanales'], 'programadas' => round((float)$c['horas_programadas'], 2),
                                 'despues' => $c['horas_programadas_despues'] ?? null] : null,
                'bloque' => $r['bloque'] ? ['dia' => $r['bloque']['dia'], 'inicio' => hora_corta($r['bloque']['inicio']), 'fin' => hora_corta($r['bloque']['fin']),
                                            'horas' => $r['bloque']['horas']] : null]);

        case 'guardar':
            $idCarga = (int)($p['id_carga'] ?? 0); $idHorario = $entero($p, 'id_horario');
            $carga = info_carga($conexion, $idCarga);
            if (!$carga) throw new RuntimeException('Selecciona una carga asignada.');
            $periodo = (int)$carga['id_periodo'];
            $conexion->beginTransaction();
            $antes = $idHorario ? (eventos_periodo($conexion, $periodo, true, $idHorario)[0] ?? null) : null;
            $id = guardar_bloque($conexion, $idCarga, $p['dia_semana'] ?? '', $p['hora_inicio'] ?? '', $p['hora_fin'] ?? '', $entero($p, 'id_aula'), $idHorario);
            $ev = eventos_periodo($conexion, $periodo, true, $id)[0];
            registrar_historial($conexion, $periodo, $antes ? 'MOVER' : 'CREAR',
                clase_evento($ev) . ': ' . ($antes ? lugar_evento($antes) . ' → ' : '') . lugar_evento($ev));
            $conexion->commit();
            $ids = array_unique([$idCarga, $antes['id_carga'] ?? $idCarga]);
            responder_json(['ok' => true, 'evento' => $ev, 'cargas' => array_merge(...array_map(static fn($i) => cargas_periodo($conexion, $periodo, $i), $ids))]);

        case 'eliminar':
            $q = $conexion->prepare('SELECT s.id_periodo, h.id_carga FROM horario h JOIN carga_horaria c ON c.id_carga = h.id_carga JOIN seccion s ON s.id_seccion = c.id_seccion WHERE h.id_horario = ?');
            $q->execute([(int)($p['id_horario'] ?? 0)]); $h = $q->fetch();
            if (!$h) throw new RuntimeException('El bloque ya no existe.');
            $periodo = (int)$h['id_periodo'];
            $conexion->beginTransaction();
            $ev = eventos_periodo($conexion, $periodo, true, (int)$p['id_horario'])[0];
            $conexion->prepare('DELETE FROM horario WHERE id_horario = ?')->execute([$ev['id']]);
            registrar_historial($conexion, $periodo, 'ELIMINAR', clase_evento($ev) . ': ' . lugar_evento($ev));
            $conexion->commit();
            responder_json(['ok' => true, 'cargas' => cargas_periodo($conexion, $periodo, (int)$h['id_carga'])]);

        case 'proponer':
            $periodo = (int)($p['periodo'] ?? 0);
            responder_json(['ok' => true] + proponer_horario($conexion, $periodo, [
                'cargas' => isset($p['cargas']) && is_array($p['cargas']) ? $p['cargas'] : null,
                'sabado' => !empty($p['sabado']), 'desde' => (string)($p['desde'] ?? '07:00'), 'hasta' => (string)($p['hasta'] ?? '20:00'),
                'max_bloque' => (float)($p['max_bloque'] ?? 2), 'semilla' => (int)($p['semilla'] ?? 1)]));

        case 'asignar_lote':
            $periodo = (int)($p['periodo'] ?? 0);
            $bloques = is_array($p['bloques'] ?? null) ? $p['bloques'] : [];
            if (!$bloques || count($bloques) > 500) throw new InvalidArgumentException('Selecciona entre 1 y 500 bloques.');
            $conexion->beginTransaction();
            bloquear_periodo($conexion, $periodo);
            $rechazados = []; $guardados = 0;
            foreach ($bloques as $b) {
                try {
                    $c = info_carga($conexion, (int)($b['id_carga'] ?? 0));
                    if (!$c || (int)$c['id_periodo'] !== $periodo) throw new RuntimeException('La carga no pertenece al período.');
                    guardar_bloque($conexion, (int)$b['id_carga'], $b['dia'] ?? '', $b['inicio'] ?? '', $b['fin'] ?? '', $entero($b, 'id_aula'));
                    $guardados++;
                } catch (RuntimeException $e) {
                    if ($e instanceof PDOException) throw $e;
                    $rechazados[] = $e->getMessage();
                }
            }
            if ($guardados) registrar_historial($conexion, $periodo, 'PROPUESTA', $guardados . ($guardados === 1 ? ' clase ubicada' : ' clases ubicadas') . ' desde la propuesta automática');
            $conexion->commit();
            responder_json(['ok' => true, 'guardados' => $guardados, 'rechazados' => $rechazados,
                'eventos' => eventos_periodo($conexion, $periodo), 'cargas' => cargas_periodo($conexion, $periodo)]);
    }
    throw new InvalidArgumentException('Acción inválida.');
} catch (PDOException $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    error_log('UNT API horarios: ' . $e->getMessage());
    responder_json(['ok' => false, 'error' => ($e->errorInfo[1] ?? 0) === 1062 ? 'Ese bloque ya está registrado.' : 'No se pudo completar la operación.'], 409);
} catch (Throwable $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    responder_json(['ok' => false, 'error' => ($e instanceof InvalidArgumentException || $e instanceof RuntimeException) ? $e->getMessage() : 'Solicitud inválida.'], 422);
}
