<?php
declare(strict_types=1);
/*
 * Jornada completa del docente: clases + preparación y evaluación + carga no lectiva.
 *
 * Los parámetros salen del Reglamento N.º 005-2024-APER-ACAD/URH, aprobado con la RCU 157-2024/UNT (9 de abril de 2024).
 * Si la UNT los cambia, basta con corregir las constantes de este archivo.
 * El sistema avisa lo que no cuadra, pero no impide guardar: los casos especiales los resuelve el Decano (art. 13.7).
 */

/** Rubros en el orden del formato F01-CAD. Los tres últimos son carga administrativa (art. 11.3). */
const RUBROS = [
    'TUTORIA'       => ['nombre' => 'Tutoría y consejería', 'ejemplo' => 'Grupo o alumnos que atiende'],
    'INVESTIGACION' => ['nombre' => 'Investigación', 'ejemplo' => 'Título del proyecto'],
    'RSU'           => ['nombre' => 'Responsabilidad social universitaria', 'ejemplo' => 'Proyecto de responsabilidad social'],
    'TESIS'         => ['nombre' => 'Asesoría de tesis y exámenes profesionales', 'ejemplo' => 'Tesis que asesora o jurado que integra'],
    'CAPACITACION'  => ['nombre' => 'Formación académica y capacitación', 'ejemplo' => 'Programa o curso que sigue'],
    'ACREDITACION'  => ['nombre' => 'Autoevaluación y acreditación', 'ejemplo' => 'Proceso en el que participa'],
    'COMISION'      => ['nombre' => 'Comités o comisiones', 'ejemplo' => 'Comité o comisión'],
    'GOBIERNO'      => ['nombre' => 'Actividades de gobierno o autoridad', 'ejemplo' => 'Facultad u órgano'],
    'GESTION'       => ['nombre' => 'Actividades de gestión institucional', 'ejemplo' => 'Escuela, departamento u oficina'],
];
const RUBROS_ADMINISTRATIVOS = ['COMISION', 'GOBIERNO', 'GESTION'];

/** Cargos (art. 12.3): nombre, rubro, clases mínimas y horas administrativas máximas. */
const CARGOS = [
    'RECTOR'           => ['Rector', 'GOBIERNO', 0.0, 40.0],
    'VICERRECTOR'      => ['Vicerrector', 'GOBIERNO', 0.0, 40.0],
    'DIR_POSGRADO'     => ['Director de la Escuela de Posgrado', 'GOBIERNO', 6.0, 20.0],
    'DECANO'           => ['Decano', 'GOBIERNO', 6.0, 20.0],
    'ASAMBLEA'         => ['Integrante de la Asamblea Universitaria', 'GOBIERNO', 14.0, 2.0],
    'CONSEJO_FACULTAD' => ['Integrante del Consejo de Facultad', 'GOBIERNO', 14.0, 3.0],
    'DIR_ESCUELA'      => ['Director de escuela profesional', 'GESTION', 10.0, 10.0],
    'DIR_DEPARTAMENTO' => ['Director de departamento académico', 'GESTION', 10.0, 10.0],
    'DIR_UNIDAD'       => ['Director de unidad de posgrado o segunda especialidad', 'GESTION', 10.0, 10.0],
    'DIR_FILIAL'       => ['Director de filial', 'GESTION', 8.0, 15.0],
    'CALIDAD'          => ['Jefe de la Oficina de Gestión de la Calidad', 'GESTION', 10.0, 10.0],
    'DIR_RSU'          => ['Director de Responsabilidad Social Universitaria', 'GESTION', 10.0, 10.0],
    'DIR_EXTENSION'    => ['Director de Servicios Educativos de Extensión', 'GESTION', 10.0, 10.0],
    'RELACIONES'       => ['Jefe de Relaciones Nacionales e Internacionales', 'GESTION', 10.0, 10.0],
    'ARBITRAJE'        => ['Centro de Arbitraje y Junta de Resolución de Disputas', 'GESTION', 10.0, 10.0],
    'DIR_ADMISION'     => ['Director de Admisión', 'GESTION', 10.0, 10.0],
    'DIR_PROCESOS'     => ['Director de Procesos Académicos', 'GESTION', 10.0, 10.0],
    'DIR_BIENESTAR'    => ['Director de Bienestar Universitario', 'GESTION', 10.0, 10.0],
    'DIR_INVESTIGACION' => ['Director de Investigación y Ética', 'GESTION', 10.0, 10.0],
    'DIR_INNOVACION'   => ['Director de Innovación y Transferencia Tecnológica', 'GESTION', 10.0, 10.0],
    'DIR_INSTITUTOS'   => ['Director de Institutos de Investigación y Desarrollo', 'GESTION', 10.0, 10.0],
    'DIR_PRODUCCION'   => ['Director de Producción de Bienes y Servicios', 'GESTION', 10.0, 10.0],
    'CEPUNT'           => ['Directivo de CEPUNT', 'GESTION', 8.0, 15.0],
    'CIDUNT'           => ['Directivo del CIDUNT', 'GESTION', 8.0, 15.0],
    'COLEGIO_RNC'      => ['Directivo del C. E. Experimental Rafael Narváez Cadenillas', 'GESTION', 8.0, 15.0],
    'FISCALIZACION'    => ['Miembro de la Comisión Permanente de Fiscalización', 'GESTION', 12.0, 10.0],
    'DEFENSOR'         => ['Defensor universitario', 'GESTION', 12.0, 10.0],
    'TRIBUNAL_HONOR'   => ['Miembro del Tribunal de Honor', 'GESTION', 12.0, 10.0],
    'COMITE_ELECTORAL' => ['Miembro del Comité Electoral Universitario', 'GESTION', 12.0, 10.0],
    'COMITE_CALIDAD'   => ['Presidente de comité de calidad y currículo', 'COMISION', 12.0, 10.0],
    'COMISION_ESPECIAL' => ['Integrante de comisión especial con reducción de carga', 'COMISION', 12.0, 6.0],
];
/** Reconocimiento del docente en el rubro Investigación. Cambia sus horas máximas (art. 12.4). */
const INVESTIGADORES = ['RENACYT' => 'Reconocido en RENACYT', 'INVESTIGADOR' => 'Docente investigador UNT'];

/** Horas de clase mínimas según condición y jornada (art. 10.4, 12.2 y 12.6). */
const CLASES_MINIMAS = ['NOM' => [40 => 16.0, 20 => 12.0, 10 => 8.0, 8 => 8.0], 'CON' => [32 => 20.0, 16 => 12.0, 8 => 8.0]];
/** Máximo de clases de un ordinario a DE o TC (art. 10.4). */
const CLASES_MAXIMAS = 22.0;
/** Preparación y evaluación máxima. Para DE y TC de 40 h rige el 50 % de las clases (art. 12.1). */
const PREPARACION_MAXIMA = ['NOM' => [20 => 4.0, 10 => 2.0, 8 => 0.0], 'CON' => [32 => 6.0, 16 => 2.0, 8 => 0.0]];
/** Carga complementaria máxima por rubro (art. 12.4 y 12.6). Lo que no figura no corresponde a esa modalidad. */
const COMPLEMENTARIA_MAXIMA = [
    'NOM' => [
        40 => ['TUTORIA' => 2.0, 'INVESTIGACION' => 6.0, 'RSU' => 2.0, 'TESIS' => 2.0, 'CAPACITACION' => 2.0, 'ACREDITACION' => 2.0],
        20 => ['TUTORIA' => 2.0, 'RSU' => 2.0], 10 => ['TUTORIA' => 1.0], 8 => ['TUTORIA' => 1.0],
    ],
    'CON' => [32 => ['TUTORIA' => 3.0, 'RSU' => 2.0, 'TESIS' => 1.0], 16 => ['TUTORIA' => 1.0, 'RSU' => 1.0], 8 => []],
];
const INVESTIGACION_MAXIMA = ['RENACYT' => 8.0, 'INVESTIGADOR' => 23.0];
const INVESTIGACION_MINIMA_RENACYT = 8.0;

/** 13.5 -> "13.5", 40.0 -> "40" */
function num_horas(float $h): string { return rtrim(rtrim(number_format($h, 1, '.', ''), '0'), '.'); }

/** Horas máximas por rubro para este docente, o null si el reglamento no trata su modalidad. */
function maximos_rubro(array $j): ?array {
    if ($j['jornada'] === null) return null;
    $max = COMPLEMENTARIA_MAXIMA[$j['condicion'] ?? ''][(int)$j['jornada']] ?? null;
    if ($max === null || $j['condicion'] !== 'NOM' || (int)$j['jornada'] !== 40) return $max;
    if ($j['investigador']) $max = ['INVESTIGACION' => INVESTIGACION_MAXIMA[$j['investigador']], 'TUTORIA' => 3.0, 'RSU' => 3.0] + $max;
    // Quien no participa en acreditación tiene hasta 3 h de tutoría y 3 h de responsabilidad social.
    elseif (!in_array('ACREDITACION', array_column($j['actividades'], 'rubro'), true)) $max = ['TUTORIA' => 3.0, 'RSU' => 3.0] + $max;
    return $max;
}

/** Preparación y evaluación que corresponde: la mitad de las clases, dentro del tope de su jornada. */
function preparacion_maxima(?string $condicion, ?float $jornada, float $clases): float {
    $h = floor($clases) / 2;
    if ($jornada === null) return $h;
    return max(0.0, min($h, PREPARACION_MAXIMA[$condicion ?? ''][(int)$jornada] ?? $h, $jornada - $clases));
}

/** Clases mínimas: el cargo las reduce y una regla CONFIRMADA en la base de datos reemplaza a la del reglamento. */
function clases_minimas(array $j): ?float {
    if ($j['investigador'] === 'INVESTIGADOR') return null; // Solo dicta un curso al año (art. 10.5).
    $porCargo = array_filter(array_map(static fn($a) => CARGOS[$a['cargo'] ?? ''][2] ?? null, $j['actividades']), static fn($v) => $v !== null);
    if ($porCargo) return min($porCargo);
    if ($j['estado_regla'] === 'CONFIRMADA' && $j['horas_minimas'] !== null) return (float)$j['horas_minimas'];
    return $j['jornada'] !== null ? CLASES_MINIMAS[$j['condicion'] ?? ''][(int)$j['jornada']] ?? null : null;
}

/** Situación de la jornada: [texto, clase del estado, grupo del filtro]. */
function situacion_jornada(array $j): array {
    if (!$j['clases'] && !$j['actividades']) return ['Sin carga', 'vacio', 'sin-carga'];
    if ($j['jornada'] === null) return ['Sin jornada definida', 'vacio', 'sin-jornada'];
    $dif = $j['total'] - $j['jornada'];
    if (abs($dif) < 0.01) return ['Jornada completa', 'bien', 'completa'];
    return $dif < 0 ? [(-$dif == 1 ? 'Falta ' : 'Faltan ') . num_horas(-$dif) . ' h', 'medio', 'falta'] : ['Excede en ' . num_horas($dif) . ' h', 'mal', 'excede'];
}

/** Lo que no cuadra con el reglamento. @return list<array{0:string,1:bool}> texto y si es grave */
function avisos_jornada(array $j): array {
    $av = [];
    if ($j['jornada'] === null) $av[] = ['Falta definir su jornada, así que no se puede comprobar el total.', true];
    elseif ($j['total'] - $j['jornada'] > 0.01) $av[] = ['Suma ' . num_horas($j['total']) . ' h y su jornada es de ' . num_horas($j['jornada']) . ' h.', true];
    if (!$j['clases'] && !$j['actividades']) return $av;
    if ($j['minimo'] !== null && $j['clases'] < $j['minimo']) $av[] = ['Dicta ' . num_horas($j['clases']) . ' h de clase y el mínimo es ' . num_horas($j['minimo']) . ' h.', false];
    $completo = $j['condicion'] === 'NOM' && (int)$j['jornada'] === 40;
    if ($completo && $j['clases'] > CLASES_MAXIMAS) $av[] = ['Dicta ' . num_horas($j['clases']) . ' h de clase y el máximo es ' . num_horas(CLASES_MAXIMAS) . ' h.', false];
    if ($j['preparacion'] - $j['preparacion_max'] > 0.01) $av[] = ['Preparación y evaluación: el máximo es ' . num_horas($j['preparacion_max']) . ' h.', false];

    $suma = []; $sinDoc = 0; $sinCargo = 0;
    foreach ($j['actividades'] as $a) {
        $suma[$a['rubro']] = ($suma[$a['rubro']] ?? 0) + $a['horas'];
        if ($a['documento'] === '') $sinDoc++;
        if (isset(CARGOS[$a['cargo'] ?? ''])) { if ($a['horas'] > CARGOS[$a['cargo']][3]) $av[] = [CARGOS[$a['cargo']][0] . ': el máximo es ' . num_horas(CARGOS[$a['cargo']][3]) . ' h.', false]; }
        elseif (in_array($a['rubro'], ['GOBIERNO', 'GESTION'], true)) $sinCargo++;
    }
    if ($j['maximos'] !== null) foreach ($suma as $r => $h) {
        if (in_array($r, RUBROS_ADMINISTRATIVOS, true)) { if (!$completo) $av[] = [RUBROS[$r]['nombre'] . ': solo corresponde a ordinarios a dedicación exclusiva o tiempo completo.', false]; }
        elseif (!isset($j['maximos'][$r])) $av[] = [RUBROS[$r]['nombre'] . ': no corresponde a su condición y jornada.', false];
        elseif ($h > $j['maximos'][$r]) $av[] = [RUBROS[$r]['nombre'] . ': suma ' . num_horas($h) . ' h y el máximo es ' . num_horas($j['maximos'][$r]) . ' h.', false];
    }
    if ($completo && $j['clases'] > 0 && !isset($suma['INVESTIGACION'])) $av[] = ['Falta declarar investigación, que es obligatoria para los ordinarios.', false];
    if ($j['investigador'] === 'RENACYT' && $suma['INVESTIGACION'] < INVESTIGACION_MINIMA_RENACYT) $av[] = ['Por estar en RENACYT le corresponden ' . num_horas(INVESTIGACION_MINIMA_RENACYT) . ' h de investigación.', false];
    foreach ($j['cruces'] as $c) $av[] = [$c['nombre'] . ' se cruza con ' . $c['asignatura'] . ' ' . $c['seccion'] . ' el ' . mb_strtolower(DIAS_SEMANA[(int)$c['dia_semana']]) . ' de ' . hora_corta($c['desde']) . ' a ' . hora_corta($c['hasta']) . '. Cambia una de las dos.', false];
    $ubicadas = [];
    foreach ($j['bloques'] as $b) $ubicadas[$b['actividad']] = ($ubicadas[$b['actividad']] ?? 0) + $b['horas'];
    foreach (array_merge([['id' => 0, 'horas' => $j['preparacion'], 'rubro' => '']], $j['actividades']) as $a)
        if (($ubicadas[$a['id']] ?? 0) > $a['horas'] + 0.01) $av[] = [(RUBROS[$a['rubro']]['nombre'] ?? NOMBRE_PREPARACION) . ': tiene ' . num_horas((float)$ubicadas[$a['id']]) . ' h en el horario y ' . num_horas((float)$a['horas']) . ' h declaradas.', false];
    ksort($j['por_dia']);
    foreach ($j['por_dia'] as $d => $h) if ($h > HORAS_POR_DIA) $av[] = ['El ' . mb_strtolower(DIAS_SEMANA[$d]) . ' suma ' . num_horas((float)$h) . ' h y la jornada es de ' . num_horas(HORAS_POR_DIA) . ' h diarias.', false];
    if ($sinCargo) $av[] = [$sinCargo === 1 ? 'Una actividad administrativa no indica el cargo.' : $sinCargo . ' actividades administrativas no indican el cargo.', false];
    if ($sinDoc) $av[] = [$sinDoc === 1 ? 'Una actividad no indica la resolución o el proyecto que la respalda.' : $sinDoc . ' actividades no indican la resolución o el proyecto que las respalda.', false];
    return $av;
}

/** Rubros donde todavía caben horas, para completar lo que falta. @return array<string,float> */
function margenes(array $j): array {
    if ($j['maximos'] === null || $j['jornada'] === null || $j['jornada'] - $j['total'] < 0.01) return [];
    $res = [];
    foreach ($j['maximos'] as $r => $max) {
        $libre = $max - array_sum(array_column(array_filter($j['actividades'], static fn($a) => $a['rubro'] === $r), 'horas'));
        if ($libre > 0) $res[$r] = min($libre, $j['jornada'] - $j['total']);
    }
    return array_replace(array_intersect_key(array_flip(array_keys(RUBROS)), $res), $res);
}

/** Jornada de cada docente activo en un período. Solo cuentan las cargas aprobadas. @return array<string,array> por código */
function jornadas_periodo(PDO $db, int $periodo, ?string $codigo = null): array {
    // La ficha no expresa horas para dedicación exclusiva; el reglamento (art. 9) fija 40.
    $q = $db->prepare('SELECT d.codigo_docente, CONCAT(CONCAT_WS(" ", d.apellido_paterno, d.apellido_materno), ", ", d.nombres) AS docente, d.dni, d.codigo_condicion AS condicion, d.codigo_jornada,
            COALESCE(jd.horas_semanales, IF(jd.codigo_regimen = "DE", 40, NULL)) AS jornada, cat.nombre AS categoria, d.codigo_tipo_contrato, dep.nombre AS departamento, f.nombre AS facultad, r.horas_minimas, r.estado_regla
        FROM docente d LEFT JOIN jornada_dedicacion jd ON jd.codigo_jornada = d.codigo_jornada LEFT JOIN regla_minimo_lectivo r ON r.codigo_jornada = d.codigo_jornada
        LEFT JOIN categoria_docente cat ON cat.codigo_categoria = d.codigo_categoria LEFT JOIN departamento dep ON dep.id_departamento = d.id_departamento LEFT JOIN facultad f ON f.id_facultad = dep.id_facultad
        WHERE ' . ($codigo !== null ? 'd.codigo_docente = ?' : 'd.activo = 1') . ' ORDER BY dep.nombre IS NULL, dep.nombre, d.apellido_paterno, d.apellido_materno');
    $q->execute($codigo !== null ? [$codigo] : []);
    $res = [];
    foreach ($q as $d) $res[$d['codigo_docente']] = ['jornada' => $d['jornada'] !== null ? (float)$d['jornada'] : null, 'tipos' => ['TEORIA' => 0.0, 'PRACTICA' => 0.0, 'LABORATORIO' => 0.0], 'borrador' => 0.0, 'actividades' => [], 'manual' => null, 'bloques' => [], 'cruces' => [], 'por_dia' => []] + $d;

    $q = $db->prepare('SELECT c.codigo_docente, c.tipo_actividad, c.estado, SUM(c.horas_semanales) AS h FROM carga_horaria c JOIN seccion s ON s.id_seccion = c.id_seccion
        WHERE s.id_periodo = ? AND c.estado <> "ANULADA"' . ($codigo !== null ? ' AND c.codigo_docente = ?' : '') . ' GROUP BY c.codigo_docente, c.tipo_actividad, c.estado');
    $q->execute($codigo !== null ? [$periodo, $codigo] : [$periodo]);
    foreach ($q as $c) if (isset($res[$c['codigo_docente']])) {
        if ($c['estado'] === 'APROBADA') $res[$c['codigo_docente']]['tipos'][$c['tipo_actividad']] += (float)$c['h'];
        else $res[$c['codigo_docente']]['borrador'] += (float)$c['h'];
    }
    $q = $db->prepare('SELECT * FROM carga_no_lectiva WHERE id_periodo = ?' . ($codigo !== null ? ' AND codigo_docente = ?' : '') . ' ORDER BY rubro, id_no_lectiva');
    $q->execute($codigo !== null ? [$periodo, $codigo] : [$periodo]);
    foreach ($q as $a) if (isset($res[$a['codigo_docente']])) {
        if ($a['rubro'] === 'PREPARACION') $res[$a['codigo_docente']]['manual'] = (float)$a['horas_semanales'];
        else $res[$a['codigo_docente']]['actividades'][] = ['id' => (int)$a['id_no_lectiva'], 'rubro' => $a['rubro'], 'cargo' => $a['cargo'], 'horas' => (float)$a['horas_semanales'], 'descripcion' => $a['descripcion'], 'documento' => $a['documento']];
    }
    foreach (bloques_no_lectivos($db, $periodo, $codigo) as $b) if (isset($res[$b['codigo_docente']])) {
        $res[$b['codigo_docente']]['bloques'][] = $b;
        $res[$b['codigo_docente']]['por_dia'][$b['dia']] = ($res[$b['codigo_docente']]['por_dia'][$b['dia']] ?? 0) + $b['horas'];
    }
    foreach (cruces_no_lectivos($db, $periodo, $codigo) as $c) if (isset($res[$c['codigo_docente']])) $res[$c['codigo_docente']]['cruces'][] = $c;
    $q = $db->prepare('SELECT codigo_docente, dia_semana, SUM(horas_bloque) AS h FROM vista_horarios WHERE id_periodo = ? AND estado_carga <> "ANULADA"' . ($codigo !== null ? ' AND codigo_docente = ?' : '') . ' GROUP BY codigo_docente, dia_semana');
    $q->execute($codigo !== null ? [$periodo, $codigo] : [$periodo]);
    foreach ($q as $h) if (isset($res[$h['codigo_docente']])) $res[$h['codigo_docente']]['por_dia'][(int)$h['dia_semana']] = ($res[$h['codigo_docente']]['por_dia'][(int)$h['dia_semana']] ?? 0) + (float)$h['h'];
    foreach ($res as &$j) {
        $j['clases'] = array_sum($j['tipos']);
        $j['investigador'] = null;
        foreach ($j['actividades'] as $a) if ($a['rubro'] === 'INVESTIGACION' && isset(INVESTIGADORES[$a['cargo'] ?? ''])) $j['investigador'] = $a['cargo'];
        $j['maximos'] = maximos_rubro($j);
        $j['preparacion_max'] = preparacion_maxima($j['condicion'], $j['jornada'], $j['clases']);
        $j['preparacion'] = $j['manual'] ?? $j['preparacion_max'];
        $j['no_lectiva'] = (float)array_sum(array_column($j['actividades'], 'horas'));
        $j['total'] = $j['clases'] + $j['preparacion'] + $j['no_lectiva'];
        $j['minimo'] = clases_minimas($j);
        $j['situacion'] = situacion_jornada($j);
        $j['avisos'] = avisos_jornada($j);
    }
    return $res;
}

/** Cursos aprobados de un docente, como en el formato F01-CAD: el laboratorio cuenta como práctica (art. 10.2). */
function cursos_docente(PDO $db, int $periodo, string $codigo): array {
    $q = $db->prepare('SELECT s.id_seccion, f.nombre AS facultad, a.codigo_asignatura AS codigo, a.nombre AS asignatura, s.etiqueta, s.tipo_curso, s.alumnos, e.nombre AS escuela, m.ciclo_malla AS ciclo, SUM(IF(c.tipo_actividad = "TEORIA", c.horas_semanales, 0)) AS t, SUM(IF(c.tipo_actividad <> "TEORIA", c.horas_semanales, 0)) AS p,
            SUM(c.horas_semanales) AS total
        FROM carga_horaria c JOIN seccion s ON s.id_seccion = c.id_seccion JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura JOIN escuela e ON e.id_escuela = s.id_escuela JOIN facultad f ON f.id_facultad = e.id_facultad
        LEFT JOIN malla_curricular m ON m.id_escuela = s.id_escuela AND m.codigo_asignatura = s.codigo_asignatura
        WHERE s.id_periodo = ? AND c.codigo_docente = ? AND c.estado = "APROBADA" GROUP BY s.id_seccion, a.codigo_asignatura, a.nombre, s.etiqueta, s.tipo_curso, s.alumnos, e.nombre, f.nombre, m.ciclo_malla ORDER BY m.ciclo_malla, a.nombre, s.etiqueta');
    $q->execute([$periodo, $codigo]);
    return $q->fetchAll();
}

/** Texto de una actividad: el cargo, si tiene, y su descripción. */
function texto_actividad(array $a): string {
    return implode(': ', array_filter([CARGOS[$a['cargo'] ?? ''][0] ?? INVESTIGADORES[$a['cargo'] ?? ''] ?? '', $a['descripcion']], static fn($t) => $t !== '')) ?: 'Sin descripción';
}

/** Nombre legible de la condición y categoría o contrato. */
function condicion_docente(array $j): string {
    return match ($j['condicion']) { 'NOM' => trim('Nombrado ' . mb_strtolower((string)$j['categoria'])), 'CON' => trim('Contratado ' . $j['codigo_tipo_contrato']), default => 'Condición por completar' };
}

/** La jornada como mosaico: una tesela por hora. */
function mosaico_jornada(array $j): string {
    $partes = [['teoria', $j['tipos']['TEORIA'], 'Teoría'], ['practica', $j['tipos']['PRACTICA'], 'Práctica'], ['laboratorio', $j['tipos']['LABORATORIO'], 'Laboratorio'], ['prep', $j['preparacion'], 'Preparación y evaluación']];
    foreach (RUBROS as $k => $r) { $h = array_sum(array_column(array_filter($j['actividades'], static fn($a) => $a['rubro'] === $k), 'horas')); if ($h) $partes[] = ['nolec', $h, $r['nombre']]; }
    if ($j['jornada'] !== null && $j['jornada'] > $j['total']) $partes[] = ['libre', $j['jornada'] - $j['total'], 'Sin declarar'];
    $h = ''; $ac = 0.0; $texto = [];
    foreach ($partes as [$clase, $horas, $nombre]) {
        if ($horas <= 0) continue;
        $texto[] = $nombre . ' ' . num_horas((float)$horas) . ' h';
        for ($r = $horas; $r > 0.01; $r -= 1) {
            $h .= '<i class="' . $clase . ($r < 1 ? ' media' : '') . ($j['jornada'] !== null && $ac >= $j['jornada'] - 0.01 ? ' exceso' : '') . '" data-punta="' . e($nombre . ', ' . num_horas((float)$horas) . ' h') . '"></i>';
            $ac += min(1.0, $r);
        }
    }
    return '<div class="horas" role="img" aria-label="' . e(implode(', ', $texto)) . '">' . $h . '</div>';
}
