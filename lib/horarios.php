<?php
declare(strict_types=1);
/*
 * Lógica compartida del manejo de horarios.
 * - Lectura de valores (día, hora, tipo de actividad, códigos)
 * - Detección de cruces de docente, sección y aula
 * - Previsualización y guardado de bloques (PREVIEW -> ASIGNACIÓN)
 * - Lectura de archivos CSV / XLSX y análisis de filas importadas
 */

require_once __DIR__ . '/jornada.php';
require_once __DIR__ . '/no_lectiva.php';

const DIAS_SEMANA = [1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];
const DIAS_CORTOS = [1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'];
const TIPOS_ACTIVIDAD = ['TEORIA'=>'Teoría','PRACTICA'=>'Práctica','LABORATORIO'=>'Laboratorio'];
/** Tipos de curso del formato F01-CAD. */
const TIPOS_CURSO = ['O'=>'Obligatorio','E'=>'Electivo','R'=>'Repetición','ES'=>'Específico','EP'=>'Especialidad'];
/** Alumnos por grupo (segunda disposición complementaria de la RCU 157-2024/UNT). */
const ALUMNOS_MIN = 8;
const ALUMNOS_MAX = 60;
const IMPORT_MAX_FILAS = 1000;
const IMPORT_MAX_BYTES = 2097152; // 2 MB

/* --------------------------------------------------------------------
 * Normalización de valores
 * ------------------------------------------------------------------ */

function sin_tildes(string $s): string {
    return strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
        'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ü'=>'U','Ñ'=>'N']);
}

/** Clave para comparar encabezados y textos: minúsculas, sin tildes ni separadores. */
function normalizar_clave(mixed $s): string {
    $s = mb_strtolower(sin_tildes(trim((string)($s ?? ''))), 'UTF-8');
    return preg_replace('/[^a-z0-9]/', '', $s) ?? '';
}

/** Convierte 1001.0 (número de Excel) en "1001" y recorta textos. */
function normalizar_codigo(mixed $v): string {
    if (is_float($v) && floor($v) === $v) return (string)(int)$v;
    if (is_int($v)) return (string)$v;
    $s = trim((string)($v ?? ''));
    if (preg_match('/^\d+\.0+$/', $s)) $s = substr($s, 0, (int)strpos($s, '.'));
    return $s;
}

function parse_dia(mixed $v): ?int {
    if (is_int($v) || is_float($v) || (is_string($v) && preg_match('/^\s*\d+(\.0+)?\s*$/', $v))) {
        $n = (int)$v;
        return ($n >= 1 && $n <= 7) ? $n : null;
    }
    $k = normalizar_clave($v);
    $mapa = ['lunes'=>1,'lun'=>1,'lu'=>1,'l'=>1,
             'martes'=>2,'mar'=>2,'ma'=>2,
             'miercoles'=>3,'mie'=>3,'mi'=>3,'x'=>3,
             'jueves'=>4,'jue'=>4,'ju'=>4,'j'=>4,
             'viernes'=>5,'vie'=>5,'vi'=>5,'v'=>5,
             'sabado'=>6,'sab'=>6,'sa'=>6,'s'=>6,
             'domingo'=>7,'dom'=>7,'do'=>7,'d'=>7];
    return $mapa[$k] ?? null;
}

/** Devuelve 'HH:MM:00' o null. Acepta 8, 8:00, 08:00:00, 8.30, 8h30, 2:00 pm y fracciones de día de Excel. */
function parse_hora(mixed $v): ?string {
    if ($v === null || $v === '') return null;
    $h = null; $m = 0;
    if (is_float($v) || is_int($v) || (is_string($v) && preg_match('/^\s*0?\.\d+\s*$/', $v))) {
        $n = (float)$v;
        if ($n > 0 && $n < 1) {               // fracción de día (formato hora de Excel)
            $total = (int)round($n * 1440);
            $h = intdiv($total, 60); $m = $total % 60;
        } elseif ($n >= 0 && $n < 24 && floor($n) === $n) {
            $h = (int)$n;
        } else {
            return null;
        }
    } else {
        $s = mb_strtolower(trim((string)$v), 'UTF-8');
        $s = str_replace(['a. m.','p. m.','a.m.','p.m.'], ['am','pm','am','pm'], $s);
        if (!preg_match('/^(\d{1,2})(?:\s*[:.h]\s*(\d{2}))?(?:\s*:\s*(\d{2}))?\s*(am|pm)?$/', $s, $mm)) return null;
        $h = (int)$mm[1]; $m = isset($mm[2]) && $mm[2] !== '' ? (int)$mm[2] : 0;
        $sufijo = $mm[4] ?? '';
        if ($sufijo !== '') {
            if ($h < 1 || $h > 12) return null;
            if ($sufijo === 'pm' && $h !== 12) $h += 12;
            if ($sufijo === 'am' && $h === 12) $h = 0;
        }
    }
    if ($h < 0 || $h > 23 || $m < 0 || $m > 59) return null;
    return sprintf('%02d:%02d:00', $h, $m);
}

function parse_tipo(mixed $v): ?string {
    $k = normalizar_clave($v);
    return match (true) {
        in_array($k, ['t','teo','teoria','teorico','teorica'], true) => 'TEORIA',
        in_array($k, ['p','pra','prac','practica','practico'], true) => 'PRACTICA',
        in_array($k, ['l','lab','laboratorio'], true) => 'LABORATORIO',
        default => null,
    };
}

function minutos_de(string $hora): int {
    return (int)substr($hora, 0, 2) * 60 + (int)substr($hora, 3, 2);
}

function horas_entre(string $ini, string $fin): float {
    return round((minutos_de($fin) - minutos_de($ini)) / 60, 2);
}

function hora_corta(?string $h): string { return $h ? substr($h, 0, 5) : ''; }

function formato_horas(float $h): string {
    return rtrim(rtrim(number_format($h, 2, '.', ''), '0'), '.') . ' h';
}

/* --------------------------------------------------------------------
 * Cruces y bloques
 * ------------------------------------------------------------------ */

/**
 * Busca bloques ya guardados que se crucen con el indicado.
 * Considera solo cargas no anuladas del mismo período.
 * @return list<array{id_horario:int,motivos:list<string>,texto:string}>
 */
function buscar_cruces(PDO $db, int $periodo, int $dia, string $ini, string $fin,
                       string $docente, ?int $seccion, ?int $aula, ?int $excluirHorario = null): array {
    $sql = 'SELECT h.id_horario, h.hora_inicio, h.hora_fin, h.id_aula, ch.codigo_docente, ch.id_seccion, ch.tipo_actividad,
                   a.nombre AS asignatura, s.etiqueta,
                   CONCAT_WS(" ", d.apellido_paterno, d.apellido_materno, d.nombres) AS docente, au.codigo_aula
            FROM horario h
            JOIN carga_horaria ch ON ch.id_carga = h.id_carga AND ch.estado <> "ANULADA"
            JOIN seccion s ON s.id_seccion = ch.id_seccion
            JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura
            JOIN docente d ON d.codigo_docente = ch.codigo_docente
            LEFT JOIN aula au ON au.id_aula = h.id_aula
            WHERE s.id_periodo = ? AND h.dia_semana = ? AND h.hora_inicio < ? AND h.hora_fin > ?
              AND (ch.codigo_docente = ? OR ch.id_seccion = ? OR h.id_aula = ?)
              AND h.id_horario <> ?
            ORDER BY h.hora_inicio';
    $q = $db->prepare($sql);
    $q->execute([$periodo, $dia, $fin, $ini, $docente, $seccion ?? 0, $aula ?? 0, $excluirHorario ?? 0]);
    $res = [];
    foreach ($q->fetchAll() as $r) {
        $motivos = [];
        if ($r['codigo_docente'] === $docente) $motivos[] = 'docente';
        if ($seccion !== null && (int)$r['id_seccion'] === $seccion) $motivos[] = 'sección';
        if ($aula !== null && $r['id_aula'] !== null && (int)$r['id_aula'] === $aula) $motivos[] = 'aula';
        $res[] = [
            'id_horario' => (int)$r['id_horario'],
            'motivos' => $motivos,
            'texto' => 'Cruce de ' . implode(', ', $motivos) . ' con ' . $r['asignatura'] . ' ' . $r['etiqueta']
                . ' (' . $r['docente'] . ', ' . hora_corta($r['hora_inicio']) . '–' . hora_corta($r['hora_fin'])
                . ($r['codigo_aula'] ? ', aula ' . $r['codigo_aula'] : '') . ')',
        ];
    }
    return $res;
}

/**
 * Clases de otras asignaturas del mismo ciclo y sección a la misma hora.
 * No es un cruce (no bloquea), pero un mismo grupo de estudiantes no podría asistir a ambas.
 * Dos laboratorios simultáneos se permiten: suelen ser subgrupos (L1, L2).
 * @return list<string>
 */
function buscar_coincidencias_grupo(PDO $db, array $carga, int $dia, string $ini, string $fin, ?int $excluirHorario = null): array {
    if (empty($carga['ciclo_malla'])) return [];
    $q = $db->prepare('SELECT a.nombre, h.hora_inicio, h.hora_fin FROM horario h
        JOIN carga_horaria ch ON ch.id_carga = h.id_carga AND ch.estado <> "ANULADA"
        JOIN seccion s ON s.id_seccion = ch.id_seccion
        JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura
        JOIN malla_curricular m ON m.id_escuela = s.id_escuela AND m.codigo_asignatura = s.codigo_asignatura
        WHERE s.id_periodo = ? AND s.id_escuela = ? AND m.ciclo_malla = ? AND s.etiqueta = ? AND s.id_seccion <> ?
          AND h.dia_semana = ? AND h.hora_inicio < ? AND h.hora_fin > ? AND h.id_horario <> ?
          AND NOT (ch.tipo_actividad = "LABORATORIO" AND ? = "LABORATORIO")
        ORDER BY h.hora_inicio');
    $q->execute([(int)$carga['id_periodo'], (int)$carga['id_escuela'], (int)$carga['ciclo_malla'], $carga['etiqueta'], (int)$carga['id_seccion'],
        $dia, $fin, $ini, $excluirHorario ?? 0, $carga['tipo_actividad']]);
    return array_map(static fn($r) => 'El grupo ' . romano((int)$carga['ciclo_malla']) . '-' . $carga['etiqueta'] . ' ya tiene ' . $r['nombre']
        . ' de ' . hora_corta($r['hora_inicio']) . ' a ' . hora_corta($r['hora_fin']) . '.', $q->fetchAll());
}

/** Todas las coincidencias de ciclo ya guardadas en un período. */
function coincidencias_periodo(PDO $db, int $periodo): array {
    $q = $db->prepare('SELECT m1.ciclo_malla, s1.etiqueta, h1.dia_semana, GREATEST(h1.hora_inicio, h2.hora_inicio) AS desde, LEAST(h1.hora_fin, h2.hora_fin) AS hasta,
               a1.nombre AS asig_a, c1.tipo_actividad AS tipo_a, a2.nombre AS asig_b, c2.tipo_actividad AS tipo_b
        FROM horario h1
        JOIN carga_horaria c1 ON c1.id_carga = h1.id_carga AND c1.estado <> "ANULADA"
        JOIN seccion s1 ON s1.id_seccion = c1.id_seccion
        JOIN malla_curricular m1 ON m1.id_escuela = s1.id_escuela AND m1.codigo_asignatura = s1.codigo_asignatura
        JOIN horario h2 ON h2.id_horario > h1.id_horario AND h2.dia_semana = h1.dia_semana AND h2.hora_inicio < h1.hora_fin AND h2.hora_fin > h1.hora_inicio
        JOIN carga_horaria c2 ON c2.id_carga = h2.id_carga AND c2.estado <> "ANULADA"
        JOIN seccion s2 ON s2.id_seccion = c2.id_seccion AND s2.id_periodo = s1.id_periodo AND s2.id_escuela = s1.id_escuela AND s2.etiqueta = s1.etiqueta AND s2.id_seccion <> s1.id_seccion
        JOIN malla_curricular m2 ON m2.id_escuela = s2.id_escuela AND m2.codigo_asignatura = s2.codigo_asignatura AND m2.ciclo_malla = m1.ciclo_malla
        JOIN asignatura a1 ON a1.codigo_asignatura = s1.codigo_asignatura
        JOIN asignatura a2 ON a2.codigo_asignatura = s2.codigo_asignatura
        WHERE s1.id_periodo = ? AND NOT (c1.tipo_actividad = "LABORATORIO" AND c2.tipo_actividad = "LABORATORIO")
        ORDER BY h1.dia_semana, desde LIMIT 50');
    $q->execute([$periodo]);
    return $q->fetchAll();
}

/** Horas del bloque que el docente marcó como no disponibles. @return list<string> */
function horas_no_disponibles(PDO $db, string $docente, int $periodo, int $dia, string $ini, string $fin): array {
    $q = $db->prepare('SELECT hora FROM disponibilidad_docente WHERE codigo_docente = ? AND id_periodo = ? AND dia_semana = ? AND estado = "NO_DISPONIBLE"
                       AND hora * 60 < ? AND (hora + 1) * 60 > ? ORDER BY hora');
    $q->execute([$docente, $periodo, $dia, minutos_de($fin), minutos_de($ini)]);
    return array_map(static fn($h) => sprintf('%02d:00', $h), $q->fetchAll(PDO::FETCH_COLUMN));
}

/** Deja constancia de un cambio en el horario. */
function registrar_historial(PDO $db, int $periodo, string $accion, string $detalle): void {
    $db->prepare('INSERT INTO historial_horario (id_periodo, id_usuario, accion, detalle) VALUES (?, (SELECT id_usuario FROM usuario_sistema WHERE id_usuario = ?), ?, ?)')
       ->execute([$periodo, isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null, $accion, mb_substr($detalle, 0, 400)]);
}

/** "Lunes 08:00–10:00, LAB A" a partir de un evento de la grilla. */
function lugar_evento(array $ev): string {
    return DIAS_SEMANA[$ev['dia']] . ' ' . $ev['inicio'] . '–' . $ev['fin'] . ', ' . ($ev['aula'] ?: 'sin aula');
}
function clase_evento(array $ev): string {
    return $ev['asignatura'] . ' ' . $ev['seccion'] . ' (' . TIPOS_ACTIVIDAD[$ev['tipo']] . ', ' . $ev['docente_corto'] . ')';
}

function romano(int $n): string {
    return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV'][$n] ?? (string)$n;
}

/**
 * Bloques de un período en el formato que usa la grilla.
 * @return list<array>
 */
function eventos_periodo(PDO $db, int $periodo, bool $conAnuladas = false, ?int $idHorario = null): array {
    $q = $db->prepare('SELECT v.*, m.ciclo_malla, d.apellido_paterno, d.apellido_materno, d.nombres
        FROM vista_horarios v JOIN docente d ON d.codigo_docente = v.codigo_docente
        LEFT JOIN malla_curricular m ON m.id_escuela = v.id_escuela AND m.codigo_asignatura = v.codigo_asignatura
        WHERE v.id_periodo = ?' . ($conAnuladas ? '' : ' AND v.estado_carga <> "ANULADA"') . ($idHorario ? ' AND v.id_horario = ' . $idHorario : '') . '
        ORDER BY v.dia_semana, v.hora_inicio, v.id_horario LIMIT 3000');
    $q->execute([$periodo]);
    return array_map(static fn($h) => [
        'id' => (int)$h['id_horario'], 'dia' => (int)$h['dia_semana'],
        'inicio' => hora_corta($h['hora_inicio']), 'fin' => hora_corta($h['hora_fin']),
        'asignatura' => $h['asignatura'], 'seccion' => $h['seccion'], 'tipo' => $h['tipo_actividad'],
        'docente' => trim($h['apellido_paterno'] . ' ' . $h['apellido_materno'] . ', ' . $h['nombres']),
        'docente_corto' => trim($h['apellido_paterno'] . ' ' . mb_substr($h['nombres'], 0, 1) . '.'),
        'codigo_docente' => $h['codigo_docente'], 'aula' => $h['aula'], 'id_aula' => $h['id_aula'] !== null ? (int)$h['id_aula'] : null,
        'id_carga' => (int)$h['id_carga'], 'id_seccion' => (int)$h['id_seccion'],
        'ciclo' => $h['ciclo_malla'] !== null ? (int)$h['ciclo_malla'] : 0,
        'importado' => $h['id_importacion'] !== null, 'horas' => (float)$h['horas_bloque'],
    ], $q->fetchAll());
}

/** Cargas de un período con su avance de programación. */
function cargas_periodo(PDO $db, int $periodo, ?int $idCarga = null): array {
    $q = $db->prepare('SELECT v.*, m.ciclo_malla, dep.nombre AS departamento, d.apellido_paterno, d.nombres
        FROM vista_programacion_carga v JOIN docente d ON d.codigo_docente = v.codigo_docente
        LEFT JOIN departamento dep ON dep.id_departamento = v.id_departamento
        LEFT JOIN malla_curricular m ON m.id_escuela = v.id_escuela AND m.codigo_asignatura = v.codigo_asignatura
        WHERE v.id_periodo = ?' . ($idCarga ? ' AND v.id_carga = ' . $idCarga : '') . ' ORDER BY m.ciclo_malla IS NULL, m.ciclo_malla, v.asignatura, v.seccion, v.tipo_actividad');
    $q->execute([$periodo]);
    return array_map(static fn($c) => [
        'id' => (int)$c['id_carga'], 'codigo_docente' => $c['codigo_docente'], 'docente' => $c['docente'],
        'docente_corto' => trim($c['apellido_paterno'] . ' ' . mb_substr($c['nombres'], 0, 1) . '.'),
        'asignatura' => $c['asignatura'], 'seccion' => $c['seccion'], 'id_seccion' => (int)$c['id_seccion'], 'tipo' => $c['tipo_actividad'],
        'ciclo' => $c['ciclo_malla'] !== null ? (int)$c['ciclo_malla'] : 0, 'id_escuela' => (int)$c['id_escuela'],
        'estado' => $c['estado'], 'horas' => (float)$c['horas_carga'], 'programadas' => (float)$c['horas_programadas'],
        'bloques' => (int)$c['bloques'], 'avance' => $c['estado_programacion'], 'departamento' => $c['departamento'],
    ], $q->fetchAll());
}

/** Bloquea el período para que dos asignaciones simultáneas no creen cruces. */
function bloquear_periodo(PDO $db, int $periodo): void {
    $db->prepare('SELECT id_periodo FROM periodo_academico WHERE id_periodo = ? FOR UPDATE')->execute([$periodo]);
}

function info_carga(PDO $db, int $idCarga): ?array {
    $q = $db->prepare('SELECT ch.id_carga, ch.codigo_docente, ch.id_seccion, ch.tipo_actividad, ch.estado, ch.horas_semanales,
                              s.id_periodo, s.etiqueta, s.id_escuela, s.alumnos, m.ciclo_malla, a.nombre AS asignatura,
                              CONCAT_WS(" ", d.apellido_paterno, d.apellido_materno, d.nombres) AS docente,
                              COALESCE((SELECT SUM(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio))) FROM horario h WHERE h.id_carga = ch.id_carga), 0) / 3600 AS horas_programadas
                       FROM carga_horaria ch
                       JOIN seccion s ON s.id_seccion = ch.id_seccion
                       JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura
                       JOIN docente d ON d.codigo_docente = ch.codigo_docente
                       LEFT JOIN malla_curricular m ON m.id_escuela = s.id_escuela AND m.codigo_asignatura = s.codigo_asignatura
                       WHERE ch.id_carga = ?');
    $q->execute([$idCarga]);
    $r = $q->fetch();
    return $r ?: null;
}

/**
 * PREVIEW de un bloque: valida sin guardar.
 * @return array{ok:bool,errores:list<string>,avisos:list<string>,cruces:list<array>,carga:?array,bloque:?array}
 */
function previsualizar_bloque(PDO $db, int $idCarga, mixed $diaIn, mixed $iniIn, mixed $finIn, ?int $aula, ?int $idHorario = null): array {
    $errores = []; $avisos = []; $cruces = [];
    $carga = $idCarga > 0 ? info_carga($db, $idCarga) : null;
    if (!$carga) $errores[] = 'Selecciona una carga asignada.';
    elseif ($carga['estado'] === 'ANULADA') $errores[] = 'La carga está anulada.';
    $dia = parse_dia($diaIn);
    $ini = parse_hora($iniIn);
    $fin = parse_hora($finIn);
    if ($dia === null) $errores[] = 'Día inválido.';
    if ($ini === null || $fin === null) $errores[] = 'Hora de inicio o fin inválida.';
    elseif ($fin <= $ini) $errores[] = 'La hora de fin debe ser posterior a la de inicio.';
    if ($aula !== null) {
        $q = $db->prepare('SELECT codigo_aula, tipo, activa, capacidad FROM aula WHERE id_aula = ?'); $q->execute([$aula]); $au = $q->fetch();
        if (!$au) $errores[] = 'El aula seleccionada no existe.';
        elseif (!(int)$au['activa']) $errores[] = 'El aula seleccionada está fuera de uso.';
        elseif ($carga && $carga['tipo_actividad'] === 'LABORATORIO' && $au['tipo'] !== 'LABORATORIO') $avisos[] = 'Es una clase de laboratorio y el ambiente elegido no es un laboratorio.';
        // Un laboratorio puede dividir la sección en subgrupos, así que ahí no se compara.
        if ($au && $carga && $carga['tipo_actividad'] !== 'LABORATORIO' && $au['capacidad'] !== null && (int)$carga['alumnos'] > (int)$au['capacidad'])
            $avisos[] = 'La sección tiene ' . $carga['alumnos'] . ' alumnos y ' . $au['codigo_aula'] . ' admite ' . $au['capacidad'] . '.';
    } else {
        $avisos[] = 'El bloque quedará sin aula asignada.';
    }
    $anterior = 0.0;
    if ($idHorario) {
        $q = $db->prepare('SELECT id_carga, TIME_TO_SEC(TIMEDIFF(hora_fin, hora_inicio)) / 3600 AS horas FROM horario WHERE id_horario = ?');
        $q->execute([$idHorario]); $h = $q->fetch();
        if (!$h) $errores[] = 'El bloque que intentas mover ya no existe.';
        elseif ($carga && (int)$h['id_carga'] === (int)$carga['id_carga']) $anterior = (float)$h['horas'];
    }
    $bloque = null;
    if (!$errores && $carga) {
        $cruces = buscar_cruces($db, (int)$carga['id_periodo'], $dia, $ini, $fin, $carga['codigo_docente'], (int)$carga['id_seccion'], $aula, $idHorario);
        foreach (buscar_coincidencias_grupo($db, $carga, $dia, $ini, $fin, $idHorario) as $t) $avisos[] = $t;
        $sinDisp = horas_no_disponibles($db, $carga['codigo_docente'], (int)$carga['id_periodo'], $dia, $ini, $fin);
        if ($sinDisp) $avisos[] = 'El docente marcó como no disponible: ' . implode(', ', $sinDisp) . '.';
        foreach (no_lectiva_a_esa_hora($db, $carga['codigo_docente'], (int)$carga['id_periodo'], $dia, $ini, $fin) as $t) $avisos[] = 'El docente tiene ' . $t . ' en su carga no lectiva. Habrá que cambiarla de hora.';
        $duracion = horas_entre($ini, $fin);
        $despues = round((float)$carga['horas_programadas'] - $anterior + $duracion, 2);
        $asignadas = (float)$carga['horas_semanales'];
        if ($despues > $asignadas) $avisos[] = 'Se programarán ' . formato_horas($despues) . ' y la carga tiene ' . formato_horas($asignadas) . ' asignadas.';
        if ($carga['estado'] === 'BORRADOR') $avisos[] = 'La carga está en borrador; recuerda aprobarla en Carga horaria.';
        $carga['horas_programadas_despues'] = $despues;
        $bloque = ['dia'=>$dia,'inicio'=>$ini,'fin'=>$fin,'horas'=>$duracion];
    }
    return ['ok' => !$errores && !$cruces, 'errores'=>$errores, 'avisos'=>$avisos, 'cruces'=>$cruces, 'carga'=>$carga, 'bloque'=>$bloque];
}

/**
 * ASIGNACIÓN de un bloque (crear o mover). Vuelve a validar dentro de una transacción.
 * @throws RuntimeException con el detalle si hay errores o cruces.
 */
function guardar_bloque(PDO $db, int $idCarga, mixed $dia, mixed $ini, mixed $fin, ?int $aula, ?int $idHorario = null): int {
    $carga = info_carga($db, $idCarga);
    if (!$carga) throw new RuntimeException('Selecciona una carga asignada.');
    $propia = !$db->inTransaction();
    if ($propia) $db->beginTransaction();
    try {
        bloquear_periodo($db, (int)$carga['id_periodo']);
        $p = previsualizar_bloque($db, $idCarga, $dia, $ini, $fin, $aula, $idHorario);
        if ($p['errores']) throw new RuntimeException(implode(' ', $p['errores']));
        if ($p['cruces']) throw new RuntimeException(implode(' · ', array_column($p['cruces'], 'texto')));
        $b = $p['bloque'];
        if ($idHorario) {
            $q = $db->prepare('UPDATE horario SET id_carga = ?, dia_semana = ?, hora_inicio = ?, hora_fin = ?, id_aula = ? WHERE id_horario = ?');
            $q->execute([$idCarga, $b['dia'], $b['inicio'], $b['fin'], $aula, $idHorario]);
            $id = $idHorario;
        } else {
            $q = $db->prepare('INSERT INTO horario (id_carga, dia_semana, hora_inicio, hora_fin, id_aula) VALUES (?,?,?,?,?)');
            $q->execute([$idCarga, $b['dia'], $b['inicio'], $b['fin'], $aula]);
            $id = (int)$db->lastInsertId();
        }
        if ($propia) $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($propia && $db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/* --------------------------------------------------------------------
 * Lectura de archivos
 * ------------------------------------------------------------------ */

/** @return list<list<mixed>> filas del archivo, incluida la de encabezados */
function leer_tabla_archivo(string $ruta, string $ext): array {
    return match (strtolower($ext)) {
        'csv', 'txt' => leer_csv($ruta),
        'xlsx' => leer_xlsx($ruta),
        'xls' => throw new RuntimeException('El formato .xls antiguo no es compatible. En Excel usa “Guardar como” → Libro de Excel (.xlsx) o CSV.'),
        default => throw new RuntimeException('Formato no admitido. Usa .xlsx o .csv.'),
    };
}

function leer_csv(string $ruta): array {
    $contenido = (string)file_get_contents($ruta);
    if (str_starts_with($contenido, "\xEF\xBB\xBF")) $contenido = substr($contenido, 3);
    if (!mb_check_encoding($contenido, 'UTF-8')) $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
    $primera = strtok($contenido, "\r\n") ?: '';
    $delims = [';' => substr_count($primera, ';'), ',' => substr_count($primera, ','), "\t" => substr_count($primera, "\t")];
    arsort($delims);
    $delim = (string)array_key_first($delims);
    $f = fopen('php://temp', 'r+');
    fwrite($f, $contenido); rewind($f);
    $filas = [];
    while (($r = fgetcsv($f, 0, $delim, '"', '')) !== false) {
        if ($r === [null]) continue;
        $filas[] = $r;
        if (count($filas) > IMPORT_MAX_FILAS + 1) break;
    }
    fclose($f);
    return $filas;
}

function leer_xlsx(string $ruta): array {
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP no tiene activada la extensión zip para leer .xlsx. Actívala en php.ini (extension=zip) o sube el archivo como CSV.');
    }
    $zip = new ZipArchive();
    if ($zip->open($ruta) !== true) throw new RuntimeException('No se pudo abrir el archivo .xlsx (¿está dañado?).');
    try {
        $leer = static function (string $nombre) use ($zip): ?string {
            $st = $zip->statName($nombre);
            if ($st === false) return null;
            if ($st['size'] > 25 * 1024 * 1024) throw new RuntimeException('El archivo es demasiado grande.');
            $x = $zip->getFromName($nombre);
            return $x === false ? null : $x;
        };
        $xml = static function (?string $s): ?SimpleXMLElement {
            if ($s === null) return null;
            $r = simplexml_load_string($s, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            return $r === false ? null : $r;
        };
        // Hoja: la primera del libro.
        $rutaHoja = 'xl/worksheets/sheet1.xml';
        $wb = $xml($leer('xl/workbook.xml'));
        $rels = $xml($leer('xl/_rels/workbook.xml.rels'));
        if ($wb && $rels && isset($wb->sheets->sheet[0])) {
            $rid = (string)$wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($rels->Relationship as $rel) {
                if ((string)$rel['Id'] === $rid) {
                    $t = ltrim((string)$rel['Target'], '/');
                    $rutaHoja = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t;
                }
            }
        }
        $compartidos = [];
        if ($ss = $xml($leer('xl/sharedStrings.xml'))) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) { $compartidos[] = (string)$si->t; continue; }
                $txt = ''; foreach ($si->r as $run) $txt .= (string)$run->t;
                $compartidos[] = $txt;
            }
        }
        $hoja = $xml($leer($rutaHoja));
        if (!$hoja) throw new RuntimeException('No se encontró la primera hoja del libro.');
        $filas = [];
        foreach ($hoja->sheetData->row as $row) {
            $fila = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $col = 0;
                if (preg_match('/^([A-Z]+)/', $ref, $m)) {
                    foreach (str_split($m[1]) as $ch) $col = $col * 26 + (ord($ch) - 64);
                    $col--;
                } else {
                    $col = count($fila);
                }
                $t = (string)$c['t'];
                $v = isset($c->v) ? (string)$c->v : null;
                $valor = match ($t) {
                    's' => $compartidos[(int)$v] ?? '',
                    'inlineStr' => texto_inline($c),
                    'str', 'e' => (string)$v,
                    'b' => $v === '1' ? 'VERDADERO' : 'FALSO',
                    default => ($v === null || $v === '') ? '' : (is_numeric($v) ? (float)$v : $v),
                };
                $fila[$col] = $valor;
            }
            if ($fila) {
                $max = max(array_keys($fila));
                $completa = [];
                for ($i = 0; $i <= $max; $i++) $completa[] = $fila[$i] ?? '';
                $filas[] = $completa;
            } else {
                $filas[] = [];
            }
            if (count($filas) > IMPORT_MAX_FILAS + 1) break;
        }
        return $filas;
    } finally {
        $zip->close();
    }
}

function texto_inline(SimpleXMLElement $c): string {
    if (isset($c->is->t)) return (string)$c->is->t;
    $txt = '';
    if (isset($c->is->r)) foreach ($c->is->r as $run) $txt .= (string)$run->t;
    return $txt;
}

/** Ubica las columnas por su encabezado. @return array<string,int> */
function mapear_encabezados(array $encabezado): array {
    $alias = [
        'docente'    => ['docente','codigodocente','coddocente','codigo','codigoprofesor','profesor','iddocente'],
        'asignatura' => ['asignatura','codigoasignatura','codasignatura','curso','codigocurso'],
        'seccion'    => ['seccion','grupo','secc','etiqueta'],
        'tipo'       => ['tipo','tipoactividad','actividad'],
        'dia'        => ['dia','diasemana'],
        'inicio'     => ['inicio','horainicio','desde','hinicio','horaini'],
        'fin'        => ['fin','horafin','hasta','hfin'],
        'aula'       => ['aula','ambiente','codigoaula','salon'],
    ];
    $mapa = [];
    foreach ($encabezado as $i => $nombre) {
        $k = normalizar_clave($nombre);
        foreach ($alias as $campo => $opciones) {
            if (!isset($mapa[$campo]) && in_array($k, $opciones, true)) { $mapa[$campo] = (int)$i; break; }
        }
    }
    $faltan = array_diff(['docente','asignatura','seccion','tipo','dia','inicio','fin'], array_keys($mapa));
    if ($faltan) {
        throw new RuntimeException('Faltan columnas en el archivo: ' . implode(', ', $faltan)
            . '. Descarga la plantilla para ver el formato esperado.');
    }
    return $mapa;
}

/** Convierte las filas leídas en registros con nombre de campo. */
function filas_desde_tabla(array $tabla): array {
    while ($tabla && !array_filter($tabla[0], static fn($v) => trim((string)$v) !== '')) array_shift($tabla);
    if (!$tabla) throw new RuntimeException('El archivo está vacío.');
    $mapa = mapear_encabezados(array_shift($tabla));
    $res = [];
    foreach ($tabla as $i => $fila) {
        if (!array_filter($fila, static fn($v) => trim((string)$v) !== '')) continue;
        $r = ['numero_fila' => $i + 2];
        foreach (['docente','asignatura','seccion','tipo','dia','inicio','fin','aula'] as $campo) {
            $r[$campo] = isset($mapa[$campo]) ? ($fila[$mapa[$campo]] ?? '') : '';
        }
        $res[] = $r;
        if (count($res) > IMPORT_MAX_FILAS) throw new RuntimeException('El archivo supera el máximo de ' . IMPORT_MAX_FILAS . ' filas.');
    }
    if (!$res) throw new RuntimeException('El archivo no tiene filas con datos debajo del encabezado.');
    return $res;
}

/** Texto para guardar en detalle_importacion_horario (columnas *_archivo). */
function valor_archivo(mixed $v, bool $esHora = false, int $max = 30): string {
    if ($esHora && (is_float($v) || is_int($v))) {
        $h = parse_hora($v);
        if ($h !== null) return hora_corta($h);
    }
    return mb_substr(normalizar_codigo($v), 0, $max);
}

/* --------------------------------------------------------------------
 * Análisis de filas importadas (PREVIEW)
 * ------------------------------------------------------------------ */

/**
 * Valida cada fila contra la base y contra las demás filas del archivo.
 * $opc: crear_secciones, crear_cargas, crear_aulas (bool)
 * @return list<array> filas con: nivel, mensajes, y datos resueltos
 */
function analizar_filas(PDO $db, int $periodo, int $escuela, array $filas, array $opc): array {
    // Catálogos en memoria
    $docentes = [];
    foreach ($db->query('SELECT codigo_docente, activo, CONCAT_WS(" ", apellido_paterno, apellido_materno, nombres) AS nombre FROM docente') as $d) {
        $docentes[mb_strtoupper($d['codigo_docente'])] = $d;
    }
    $asignaturas = []; $asignaturasFlex = [];
    foreach ($db->query('SELECT codigo_asignatura, nombre FROM asignatura') as $a) {
        $asignaturas[mb_strtoupper($a['codigo_asignatura'])] = $a;
        $asignaturasFlex[rtrim(mb_strtoupper($a['codigo_asignatura']), '.')] ??= $a;
    }
    $secciones = [];
    $q = $db->prepare('SELECT id_seccion, codigo_asignatura, etiqueta FROM seccion WHERE id_periodo = ? AND id_escuela = ?');
    $q->execute([$periodo, $escuela]);
    foreach ($q as $s) $secciones[mb_strtoupper($s['codigo_asignatura']) . '|' . mb_strtoupper($s['etiqueta'])] = (int)$s['id_seccion'];
    $cargas = [];
    $q = $db->prepare('SELECT ch.id_carga, ch.codigo_docente, ch.id_seccion, ch.tipo_actividad, ch.estado, ch.horas_semanales,
                              COALESCE((SELECT SUM(TIME_TO_SEC(TIMEDIFF(h.hora_fin, h.hora_inicio))) FROM horario h WHERE h.id_carga = ch.id_carga), 0) / 3600 AS programadas
                       FROM carga_horaria ch JOIN seccion s ON s.id_seccion = ch.id_seccion WHERE s.id_periodo = ?');
    $q->execute([$periodo]);
    foreach ($q as $c) $cargas[mb_strtoupper($c['codigo_docente']) . '|' . $c['id_seccion'] . '|' . $c['tipo_actividad']] = $c;
    $aulas = []; $fueraDeUso = [];
    foreach ($db->query('SELECT id_aula, codigo_aula, activa FROM aula') as $a) { $aulas[mb_strtoupper($a['codigo_aula'])] = (int)$a['id_aula']; if (!(int)$a['activa']) $fueraDeUso[(int)$a['id_aula']] = true; }

    // Primera pasada: interpretar y resolver referencias
    $res = [];
    foreach ($filas as $f) {
        $err = []; $avi = [];
        $codDoc = normalizar_codigo($f['docente']);
        $codAsig = normalizar_codigo($f['asignatura']);
        $etiqueta = mb_strtoupper(normalizar_codigo($f['seccion']));
        $codAula = normalizar_codigo($f['aula'] ?? '');
        $tipo = parse_tipo($f['tipo']);
        $dia = parse_dia($f['dia']);
        $ini = parse_hora($f['inicio']);
        $fin = parse_hora($f['fin']);

        $doc = $docentes[mb_strtoupper($codDoc)] ?? null;
        if ($codDoc === '') $err[] = 'Falta el código de docente.';
        elseif (!$doc) $err[] = "No existe el docente $codDoc.";
        elseif ((int)$doc['activo'] !== 1) $err[] = "El docente $codDoc está archivado.";

        $asig = $asignaturas[mb_strtoupper($codAsig)] ?? $asignaturasFlex[rtrim(mb_strtoupper($codAsig), '.')] ?? null;
        if ($codAsig === '') $err[] = 'Falta el código de asignatura.';
        elseif (!$asig) $err[] = "No existe la asignatura $codAsig.";

        if ($etiqueta === '') $err[] = 'Falta la sección.';
        elseif (mb_strlen($etiqueta) > 15) $err[] = 'La sección tiene más de 15 caracteres.';
        if ($tipo === null) $err[] = 'Tipo de actividad inválido (usa Teoría, Práctica o Laboratorio).';
        if ($dia === null) $err[] = 'Día inválido.';
        if ($ini === null || $fin === null) $err[] = 'Hora de inicio o fin inválida.';
        elseif ($fin <= $ini) $err[] = 'La hora de fin debe ser posterior a la de inicio.';

        $idSeccion = null; $crearSeccion = false;
        if ($asig && $etiqueta !== '' && mb_strlen($etiqueta) <= 15) {
            $idSeccion = $secciones[mb_strtoupper($asig['codigo_asignatura']) . '|' . $etiqueta] ?? null;
            if ($idSeccion === null) {
                if (!empty($opc['crear_secciones'])) { $crearSeccion = true; $avi[] = "Se creará la sección $etiqueta."; }
                else $err[] = "No existe la sección $etiqueta de esta asignatura en el período y escuela elegidos.";
            }
        }
        $carga = null; $crearCarga = false;
        if ($doc && $tipo) {
            if ($idSeccion !== null) $carga = $cargas[mb_strtoupper($doc['codigo_docente']) . '|' . $idSeccion . '|' . $tipo] ?? null;
            if ($carga && $carga['estado'] === 'ANULADA') { $err[] = 'La carga de este docente para la sección está anulada.'; $carga = null; }
            elseif (!$carga && ($idSeccion !== null || $crearSeccion)) {
                if (!empty($opc['crear_cargas'])) $crearCarga = true;
                else $err[] = 'El docente no tiene carga asignada para esta sección y actividad.';
            }
        }
        $idAula = null; $crearAula = false;
        if ($codAula === '') $avi[] = 'Sin aula asignada.';
        elseif (mb_strlen($codAula) > 30) $err[] = 'El código de aula supera 30 caracteres.';
        else {
            $idAula = $aulas[mb_strtoupper($codAula)] ?? null;
            if ($idAula === null) {
                if (!empty($opc['crear_aulas'])) { $crearAula = true; $avi[] = "Se registrará el aula $codAula."; }
                else $err[] = "No existe el aula $codAula.";
            } elseif (isset($fueraDeUso[$idAula])) $err[] = "El aula $codAula está fuera de uso.";
        }
        $res[] = $f + [
            'errores' => $err, 'avisos' => $avi,
            'codigo_docente' => $doc['codigo_docente'] ?? $codDoc, 'docente_nombre' => $doc['nombre'] ?? null,
            'codigo_asignatura' => $asig['codigo_asignatura'] ?? $codAsig, 'asignatura_nombre' => $asig['nombre'] ?? null,
            'etiqueta' => $etiqueta, 'tipo_actividad' => $tipo, 'codigo_aula' => $codAula,
            'dia_resuelto' => $dia, 'hora_inicio' => $ini, 'hora_fin' => $fin,
            'id_seccion' => $idSeccion, 'crear_seccion' => $crearSeccion,
            'id_carga' => $carga ? (int)$carga['id_carga'] : null, 'crear_carga' => $crearCarga,
            'carga' => $carga,
            'id_aula' => $idAula, 'crear_aula' => $crearAula,
            'clave_carga' => mb_strtoupper(($doc['codigo_docente'] ?? $codDoc) . '|' . ($asig['codigo_asignatura'] ?? $codAsig) . '|' . $etiqueta . '|' . $tipo),
        ];
    }

    // Segunda pasada: cruces con la base y entre filas del archivo; horas por carga
    $aceptadas = [];
    $horasArchivo = [];
    foreach ($res as &$r) {
        if ($r['errores']) continue;
        // Duplicados y cruces dentro del archivo
        foreach ($aceptadas as $o) {
            if ($o['dia_resuelto'] !== $r['dia_resuelto'] || !($o['hora_inicio'] < $r['hora_fin'] && $o['hora_fin'] > $r['hora_inicio'])) continue;
            $motivos = [];
            if (mb_strtoupper($o['codigo_docente']) === mb_strtoupper($r['codigo_docente'])) $motivos[] = 'docente';
            if (mb_strtoupper($o['codigo_asignatura'] . '|' . $o['etiqueta']) === mb_strtoupper($r['codigo_asignatura'] . '|' . $r['etiqueta'])) $motivos[] = 'sección';
            if ($r['codigo_aula'] !== '' && mb_strtoupper($o['codigo_aula']) === mb_strtoupper($r['codigo_aula'])) $motivos[] = 'aula';
            if ($motivos) {
                $r['errores'][] = ($o['clave_carga'] === $r['clave_carga'] && $o['hora_inicio'] === $r['hora_inicio'] && $o['hora_fin'] === $r['hora_fin'])
                    ? 'Fila repetida (igual a la fila ' . $o['numero_fila'] . ').'
                    : 'Cruce de ' . implode(', ', $motivos) . ' con la fila ' . $o['numero_fila'] . ' del archivo.';
                break;
            }
        }
        if ($r['errores']) continue;
        // Cruces con horarios ya guardados
        foreach (buscar_cruces($db, $periodo, $r['dia_resuelto'], $r['hora_inicio'], $r['hora_fin'], $r['codigo_docente'], $r['id_seccion'], $r['id_aula']) as $c) {
            $r['errores'][] = $c['texto'] . '.';
        }
        if ($r['errores']) continue;
        $aceptadas[] = $r;
        $horasArchivo[$r['clave_carga']] = ($horasArchivo[$r['clave_carga']] ?? 0) + horas_entre($r['hora_inicio'], $r['hora_fin']);
    }
    unset($r);

    foreach ($res as &$r) {
        if (!$r['errores']) {
            $total = round($horasArchivo[$r['clave_carga']] ?? 0, 2);
            if ($r['crear_carga']) {
                $r['horas_carga_nueva'] = $total;
                $r['avisos'][] = 'Se creará la carga en borrador con ' . formato_horas($total) . ' semanales.';
            } elseif ($r['carga']) {
                $despues = round((float)$r['carga']['programadas'] + $total, 2);
                if ($despues > (float)$r['carga']['horas_semanales']) {
                    $r['avisos'][] = 'La carga quedará con ' . formato_horas($despues) . ' programadas de ' . formato_horas((float)$r['carga']['horas_semanales']) . ' asignadas.';
                }
            }
        }
        $r['nivel'] = $r['errores'] ? 'ERROR' : ($r['avisos'] ? 'ADVERTENCIA' : 'OK');
        $r['mensajes'] = $r['errores'] ? implode(' ', $r['errores']) : (implode(' ', $r['avisos']) ?: 'Lista para asignar.');
        unset($r['carga']);
    }
    unset($r);
    return $res;
}

/**
 * ASIGNACIÓN de una importación: vuelve a analizar las filas elegidas con el estado
 * actual de la base y guarda las válidas. Las demás quedan RECHAZADAS con su motivo.
 * @return array{aceptadas:int,rechazadas:int}
 */
function asignar_importacion(PDO $db, int $idImportacion, array $idsElegidos): array {
    $q = $db->prepare('SELECT * FROM importacion_horario WHERE id_importacion = ?');
    $q->execute([$idImportacion]);
    $imp = $q->fetch();
    if (!$imp) throw new RuntimeException('La importación no existe.');
    if ($imp['estado'] === 'PROCESADA') throw new RuntimeException('Esta importación ya fue asignada.');
    $opc = json_decode((string)($imp['opciones'] ?? ''), true) ?: [];
    $periodo = (int)$imp['id_periodo']; $escuela = (int)$imp['id_escuela'];
    $elegidos = array_flip(array_map('intval', $idsElegidos));

    $db->beginTransaction();
    try {
        bloquear_periodo($db, $periodo);
        $q = $db->prepare('SELECT * FROM detalle_importacion_horario WHERE id_importacion = ? ORDER BY numero_fila FOR UPDATE');
        $q->execute([$idImportacion]);
        $detalle = $q->fetchAll();
        $filas = []; $porFila = [];
        foreach ($detalle as $d) {
            if (!isset($elegidos[(int)$d['id_detalle']])) continue;
            $filas[] = ['numero_fila'=>(int)$d['numero_fila'], 'docente'=>$d['codigo_docente_archivo'], 'asignatura'=>$d['codigo_asignatura_archivo'],
                        'seccion'=>$d['seccion_archivo'], 'tipo'=>$d['tipo_actividad_archivo'], 'dia'=>$d['dia_archivo'],
                        'inicio'=>$d['inicio_archivo'], 'fin'=>$d['fin_archivo'], 'aula'=>$d['aula_archivo']];
            $porFila[(int)$d['numero_fila']] = (int)$d['id_detalle'];
        }
        $analisis = analizar_filas($db, $periodo, $escuela, $filas, $opc);

        $insSeccion = $db->prepare('INSERT INTO seccion (codigo_asignatura, id_escuela, id_periodo, etiqueta) VALUES (?,?,?,?)');
        $insCarga = $db->prepare('INSERT INTO carga_horaria (codigo_docente, id_seccion, tipo_actividad, horas_semanales) VALUES (?,?,?,?)');
        $insAula = $db->prepare('INSERT INTO aula (codigo_aula) VALUES (?)');
        $insHorario = $db->prepare('INSERT INTO horario (id_carga, dia_semana, hora_inicio, hora_fin, id_aula, id_importacion) VALUES (?,?,?,?,?,?)');
        $upd = $db->prepare('UPDATE detalle_importacion_horario SET estado = ?, nivel = ?, mensaje_validacion = ?, id_seccion_resuelta = ?, id_carga_resuelta = ?,
                             id_aula_resuelta = ?, dia_resuelto = ?, hora_inicio_resuelta = ?, hora_fin_resuelta = ?, id_horario_creado = ? WHERE id_detalle = ?');
        $seccionesCreadas = []; $cargasCreadas = []; $aulasCreadas = [];
        $aceptadas = 0; $rechazadas = 0;
        foreach ($analisis as $r) {
            $idDet = $porFila[$r['numero_fila']];
            if ($r['errores']) {
                $upd->execute(['RECHAZADA', 'ERROR', mb_substr($r['mensajes'], 0, 600), $r['id_seccion'], $r['id_carga'], $r['id_aula'],
                               $r['dia_resuelto'], $r['hora_inicio'], $r['hora_fin'], null, $idDet]);
                $rechazadas++; continue;
            }
            $claveSec = mb_strtoupper($r['codigo_asignatura'] . '|' . $r['etiqueta']);
            $idSeccion = $r['id_seccion'] ?? $seccionesCreadas[$claveSec] ?? null;
            if ($idSeccion === null) {
                $insSeccion->execute([$r['codigo_asignatura'], $escuela, $periodo, $r['etiqueta']]);
                $idSeccion = $seccionesCreadas[$claveSec] = (int)$db->lastInsertId();
            }
            $idCarga = $r['id_carga'] ?? $cargasCreadas[$r['clave_carga']] ?? null;
            if ($idCarga === null) {
                $horas = min(99.9, max(0.5, round((float)($r['horas_carga_nueva'] ?? 0), 1)));
                $insCarga->execute([$r['codigo_docente'], $idSeccion, $r['tipo_actividad'], $horas]);
                $idCarga = $cargasCreadas[$r['clave_carga']] = (int)$db->lastInsertId();
            }
            $idAula = $r['id_aula'];
            if ($idAula === null && $r['codigo_aula'] !== '') {
                $k = mb_strtoupper($r['codigo_aula']);
                if (!isset($aulasCreadas[$k])) { $insAula->execute([$r['codigo_aula']]); $aulasCreadas[$k] = (int)$db->lastInsertId(); }
                $idAula = $aulasCreadas[$k];
            }
            $insHorario->execute([$idCarga, $r['dia_resuelto'], $r['hora_inicio'], $r['hora_fin'], $idAula, $idImportacion]);
            $idHorario = (int)$db->lastInsertId();
            $upd->execute(['ACEPTADA', $r['nivel'], mb_substr(trim('Asignada. ' . str_replace(['Se creará', 'Se registrará', 'quedará'], ['Se creó', 'Se registró', 'quedó'], implode(' ', $r['avisos']))), 0, 600), $idSeccion, $idCarga, $idAula,
                           $r['dia_resuelto'], $r['hora_inicio'], $r['hora_fin'], $idHorario, $idDet]);
            $aceptadas++;
        }
        // Las filas no elegidas en el preview quedan rechazadas
        $noElegidas = $db->prepare('UPDATE detalle_importacion_horario SET estado = "RECHAZADA",
              mensaje_validacion = CONCAT(IF(nivel = "ERROR", "", "No seleccionada en la vista previa. "), COALESCE(mensaje_validacion, "")) WHERE id_importacion = ? AND estado = "PENDIENTE"');
        $noElegidas->execute([$idImportacion]);
        $rechazadas += $noElegidas->rowCount();
        $db->prepare('UPDATE importacion_horario SET estado = "PROCESADA", filas_aceptadas = ?, fecha_proceso = NOW() WHERE id_importacion = ?')
           ->execute([$aceptadas, $idImportacion]);
        if ($aceptadas) registrar_historial($db, $periodo, 'IMPORTAR', $aceptadas . ($aceptadas === 1 ? ' clase' : ' clases') . ' desde ' . $imp['nombre_archivo']);
        $db->commit();
        return ['aceptadas' => $aceptadas, 'rechazadas' => $rechazadas];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/** Período elegido por GET o el más reciente. */
function periodo_elegido(array $periodos): int {
    $ids = array_map(static fn($p) => (int)$p['id_periodo'], $periodos);
    $pedido = (int)($_GET['periodo'] ?? 0);
    return in_array($pedido, $ids, true) ? $pedido : ($ids[0] ?? 0);
}

/** Etiqueta legible de un período: 2026-II */
function nombre_periodo(array $p): string {
    $ciclos = [1 => 'I', 2 => 'II', 3 => 'Verano'];
    return $p['anio'] . '-' . ($ciclos[(int)$p['ciclo']] ?? $p['ciclo']);
}

const ESTADOS_PROGRAMACION = [
    'SIN_HORARIO' => 'Sin horario', 'PARCIAL' => 'Parcial', 'COMPLETA' => 'Completa', 'EXCEDIDA' => 'Excedida',
];

/** "DEPARTAMENTO ACADEMICO DE CIENCIAS DE LA EDUCACION" -> "Ciencias de la Educación" (el catálogo está en mayúsculas y sin tildes) */
function nombre_departamento(?string $n): string {
    static $tildes = ['informatica' => 'informática', 'matematica' => 'matemática', 'matematicas' => 'matemáticas', 'fisica' => 'física', 'fisicas' => 'físicas', 'quimica' => 'química', 'estadistica' => 'estadística',
        'educacion' => 'educación', 'filosofia' => 'filosofía', 'comunicacion' => 'comunicación', 'ingenieria' => 'ingeniería', 'biologia' => 'biología', 'economia' => 'economía', 'mecanica' => 'mecánica', 'electronica' => 'electrónica'];
    if (!$n) return 'Sin departamento';
    $n = preg_replace('/^DEPARTAMENTO\s+(ACAD[EÉ]MICO\s+)?(DE\s+)?/iu', '', $n) ?? $n;
    $palabras = preg_split('/\s+/u', mb_strtolower(trim($n))) ?: [];
    foreach ($palabras as $i => &$w) { $w = $tildes[$w] ?? $w; if ($i === 0 || !in_array($w, ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e'], true)) $w = mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1); }
    return implode(' ', $palabras);
}
