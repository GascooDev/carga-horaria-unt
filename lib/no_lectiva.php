<?php
declare(strict_types=1);
/*
 * Día, hora y lugar de la carga no lectiva: lo que pide el formato F03-CAD (art. 17.1 de la RCU 157-2024/UNT).
 * Una actividad puede repartirse en varios bloques. Las que aún no tienen hora siguen contando en la jornada.
 */

/** Códigos de LUGAR del formato F03-CAD. */
const LUGARES = [
    'F01' => 'Ciencias Agropecuarias', 'F02' => 'Ciencias Biológicas', 'F03' => 'Ciencias Económicas', 'F04' => 'Ciencias Físicas y Matemáticas',
    'F05' => 'Ciencias Sociales', 'F06' => 'Derecho y Ciencias Políticas', 'F07' => 'Educación y Ciencias de la Comunicación', 'F08' => 'Enfermería',
    'F09' => 'Estomatología', 'F10' => 'Farmacia y Bioquímica', 'F11' => 'Ingeniería', 'F12' => 'Ingeniería Química', 'F13' => 'Medicina',
    'F14' => 'Filial Valle Jequetepeque', 'F15' => 'Filial Huamachuco', 'OA' => 'Oficina administrativa', 'SC' => 'Salida de campo',
];
const DIAS_F03 = [1 => 'LU', 2 => 'MA', 3 => 'MI', 4 => 'JU', 5 => 'VI', 6 => 'SA', 7 => 'DO'];
const NOMBRE_PREPARACION = 'Preparación y evaluación';
/** La jornada es de ocho horas diarias, de lunes a viernes (art. 9 y glosario). */
const HORAS_POR_DIA = 8.0;

/** "FACULTAD DE CIENCIAS FISICAS Y MATEMATICAS" -> "F04"; vacío si no está en la lista del formato. */
function lugar_facultad(?string $facultad): string {
    $k = normalizar_clave(preg_replace('/^\s*facultad de\s+/iu', '', (string)$facultad));
    foreach (LUGARES as $c => $n) if (normalizar_clave($n) === $k) return $c;
    return '';
}

/** Bloques no lectivos de un período. actividad 0 = preparación y evaluación. @return list<array> */
function bloques_no_lectivos(PDO $db, int $periodo, ?string $codigo = null): array {
    $q = $db->prepare('SELECT b.*, n.rubro, n.cargo, n.descripcion FROM horario_no_lectivo b LEFT JOIN carga_no_lectiva n ON n.id_no_lectiva = b.id_no_lectiva
        WHERE b.id_periodo = ?' . ($codigo !== null ? ' AND b.codigo_docente = ?' : '') . ' ORDER BY b.dia_semana, b.hora_inicio');
    $q->execute($codigo !== null ? [$periodo, $codigo] : [$periodo]);
    return array_map(static fn($b) => [
        'id' => (int)$b['id_bloque'], 'codigo_docente' => $b['codigo_docente'], 'actividad' => (int)$b['id_no_lectiva'],
        'rubro' => $b['rubro'] ?? 'PREPARACION', 'nombre' => RUBROS[$b['rubro'] ?? '']['nombre'] ?? NOMBRE_PREPARACION, 'detalle' => $b['rubro'] !== null ? texto_actividad($b) : '',
        'dia' => (int)$b['dia_semana'], 'inicio' => hora_corta($b['hora_inicio']), 'fin' => hora_corta($b['hora_fin']), 'horas' => horas_entre($b['hora_inicio'], $b['hora_fin']),
        'lugar' => $b['lugar'], 'ambiente' => $b['ambiente'],
    ], $q->fetchAll());
}

/** Clases que ocupan la misma hora que una actividad no lectiva del mismo docente. @return list<array> */
function cruces_no_lectivos(PDO $db, int $periodo, ?string $codigo = null): array {
    $q = $db->prepare('SELECT b.codigo_docente, b.dia_semana, GREATEST(b.hora_inicio, v.hora_inicio) AS desde, LEAST(b.hora_fin, v.hora_fin) AS hasta, n.rubro, v.docente, v.asignatura, v.seccion
        FROM horario_no_lectivo b JOIN vista_horarios v ON v.id_periodo = b.id_periodo AND v.codigo_docente = b.codigo_docente AND v.dia_semana = b.dia_semana
            AND v.hora_inicio < b.hora_fin AND v.hora_fin > b.hora_inicio AND v.estado_carga <> "ANULADA"
        LEFT JOIN carga_no_lectiva n ON n.id_no_lectiva = b.id_no_lectiva
        WHERE b.id_periodo = ?' . ($codigo !== null ? ' AND b.codigo_docente = ?' : '') . ' ORDER BY v.docente, b.dia_semana, desde');
    $q->execute($codigo !== null ? [$periodo, $codigo] : [$periodo]);
    return array_map(static fn($c) => ['nombre' => RUBROS[$c['rubro'] ?? '']['nombre'] ?? NOMBRE_PREPARACION] + $c, $q->fetchAll());
}

/** Actividades no lectivas del docente a esa hora. @return list<string> */
function no_lectiva_a_esa_hora(PDO $db, string $codigo, int $periodo, int $dia, string $ini, string $fin, int $excluir = 0): array {
    return array_values(array_map(static fn($b) => $b['nombre'] . ' de ' . $b['inicio'] . ' a ' . $b['fin'], array_filter(bloques_no_lectivos($db, $periodo, $codigo),
        static fn($b) => $b['id'] !== $excluir && $b['dia'] === $dia && $b['inicio'] < hora_corta($fin) && $b['fin'] > hora_corta($ini))));
}

/**
 * Crea o cambia un bloque no lectivo. Aquí sí se impide el cruce: es la persona quien elige la hora.
 * @param array $p actividad, dia, inicio, fin, lugar, ambiente y, para cambiarlo, id
 */
function guardar_no_lectiva(PDO $db, int $periodo, string $codigo, array $p): int {
    $texto = static fn(string $k): string => is_scalar($p[$k] ?? '') ? trim((string)($p[$k] ?? '')) : '';
    $id = (int)$texto('id'); $act = (int)$texto('actividad'); $dia = (int)$texto('dia');
    $ini = parse_hora($texto('inicio')); $fin = parse_hora($texto('fin')); $lugar = $texto('lugar'); $amb = $texto('ambiente');
    if ($dia < 1 || $dia > 5) throw new RuntimeException('La carga no lectiva va de lunes a viernes. El sábado solo se admite para clases.');
    if ($ini === null || $fin === null || $ini < '07:00:00' || $fin > '23:00:00' || minutos_de($ini) % 30 || minutos_de($fin) % 30) throw new RuntimeException('Elige horas entre las 07:00 y las 23:00, cada media hora.');
    if ($fin <= $ini) throw new RuntimeException('La hora de fin debe ser posterior a la de inicio.');
    if ($lugar !== '' && !isset(LUGARES[$lugar])) throw new RuntimeException('Elige un lugar de la lista.');
    if (mb_strlen($amb) > 40) throw new RuntimeException('El ambiente admite hasta 40 caracteres.');
    $db->beginTransaction();
    try {
        bloquear_periodo($db, $periodo);
        $j = jornadas_periodo($db, $periodo, $codigo)[$codigo] ?? throw new RuntimeException('No se encontró el docente o el período.');
        $a = $act === 0 ? ['horas' => $j['preparacion'], 'nombre' => NOMBRE_PREPARACION] : null;
        foreach ($j['actividades'] as $x) if ($x['id'] === $act) $a = $x + ['nombre' => RUBROS[$x['rubro']]['nombre']];
        if (!$a) throw new RuntimeException('Esa actividad ya no existe. Recarga la página.');
        if ($id && !array_filter($j['bloques'], static fn($b) => $b['id'] === $id)) throw new RuntimeException('Ese bloque ya no existe. Recarga la página.');
        $otras = array_sum(array_column(array_filter($j['bloques'], static fn($b) => $b['actividad'] === $act && $b['id'] !== $id), 'horas'));
        if ($otras + horas_entre($ini, $fin) > $a['horas'] + 0.01) throw new RuntimeException($a['nombre'] . ' tiene ' . num_horas((float)$a['horas']) . ' h por semana y quedaría con ' . num_horas($otras + horas_entre($ini, $fin)) . ' h en el horario.');
        $q = $db->prepare('SELECT asignatura, seccion, hora_inicio, hora_fin FROM vista_horarios WHERE id_periodo = ? AND codigo_docente = ? AND dia_semana = ? AND hora_inicio < ? AND hora_fin > ? AND estado_carga <> "ANULADA" ORDER BY hora_inicio LIMIT 1');
        $q->execute([$periodo, $codigo, $dia, $fin, $ini]);
        if ($c = $q->fetch()) throw new RuntimeException('A esa hora tiene clase de ' . $c['asignatura'] . ' ' . $c['seccion'] . ', de ' . hora_corta($c['hora_inicio']) . ' a ' . hora_corta($c['hora_fin']) . '.');
        if ($o = no_lectiva_a_esa_hora($db, $codigo, $periodo, $dia, $ini, $fin, $id)) throw new RuntimeException('A esa hora ya está ' . $o[0] . '.');
        $datos = [$act ?: null, $dia, $ini, $fin, $lugar, $amb];
        if ($id) $db->prepare('UPDATE horario_no_lectivo SET id_no_lectiva=?, dia_semana=?, hora_inicio=?, hora_fin=?, lugar=?, ambiente=? WHERE id_bloque=? AND codigo_docente=? AND id_periodo=?')->execute([...$datos, $id, $codigo, $periodo]);
        else {
            $db->prepare('INSERT INTO horario_no_lectivo (id_no_lectiva, dia_semana, hora_inicio, hora_fin, lugar, ambiente, codigo_docente, id_periodo) VALUES (?,?,?,?,?,?,?,?)')->execute([...$datos, $codigo, $periodo]);
            $id = (int)$db->lastInsertId();
        }
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
