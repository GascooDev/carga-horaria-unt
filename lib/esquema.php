<?php
declare(strict_types=1);
/* Comprobación y actualización del esquema de la base de datos (v5 a v9). */

function esquema_v5_listo(PDO $db): bool {
    $q = $db->query("SELECT
        (SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('vista_programacion_carga','vista_cruces_horario'))
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detalle_importacion_horario' AND COLUMN_NAME IN ('tipo_actividad_archivo','nivel'))
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'importacion_horario' AND COLUMN_NAME IN ('id_periodo','opciones'))");
    return (int)$q->fetchColumn() === 6;
}

function esquema_v6_listo(PDO $db): bool {
    $q = $db->query("SELECT
        (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('malla_curricular','disponibilidad_docente','historial_horario','intento_acceso'))
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aula' AND COLUMN_NAME IN ('tipo','activa'))");
    return (int)$q->fetchColumn() === 6;
}

function esquema_v7_listo(PDO $db): bool {
    $q = $db->query("SELECT
        (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'carga_no_lectiva')
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario_sistema' AND COLUMN_NAME = 'activo')");
    return (int)$q->fetchColumn() === 2;
}

function esquema_v8_listo(PDO $db): bool {
    $q = $db->query("SELECT
        (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'horario_no_lectivo')
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'seccion' AND COLUMN_NAME IN ('tipo_curso','alumnos'))
      + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario_sistema' AND (COLUMN_NAME = 'codigo_docente' OR (COLUMN_NAME = 'rol' AND COLUMN_TYPE LIKE '%DOCENTE%')))");
    return (int)$q->fetchColumn() === 5;
}

function esquema_v9_listo(PDO $db): bool {
    return (bool)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sesion_acceso'")->fetchColumn();
}

/** @return list<string> archivos de migración que faltan aplicar, en orden */
function migraciones_pendientes(PDO $db): array {
    $faltan = [];
    if (!esquema_v5_listo($db)) $faltan[] = 'migracion_v5_horarios.sql';
    if (!esquema_v6_listo($db)) $faltan[] = 'migracion_v6_mejoras.sql';
    if (!esquema_v7_listo($db)) $faltan[] = 'migracion_v7_jornada.sql';
    if (!esquema_v8_listo($db)) $faltan[] = 'migracion_v8_permisos.sql';
    if (!esquema_v9_listo($db)) $faltan[] = 'migracion_v9_sesiones.sql';
    return $faltan;
}

/** Ejecuta un archivo SQL propio del sistema, sentencia por sentencia. */
function aplicar_migracion(PDO $db, string $archivo): void {
    $sql = file_get_contents(dirname(__DIR__) . '/sql/' . basename($archivo));
    if ($sql === false) throw new RuntimeException('No se encontró el archivo ' . $archivo . '.');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', (string)$sql) as $sentencia) {
        $sentencia = trim($sentencia);
        // USE se omite: la conexión ya apunta a la base definida en config.php.
        if ($sentencia === '' || preg_match('/^USE\s/i', $sentencia)) continue;
        $st = $db->query($sentencia);
        if ($st instanceof PDOStatement) $st->closeCursor();
    }
}

/** Si falta una migración, muestra cómo aplicarla y termina la página. */
function exigir_esquema(PDO $db): void {
    if (!migraciones_pendientes($db)) return;
    if (!es_admin()) {
        echo '<section class="hoja estrecha"><h2>Falta actualizar la base de datos</h2><p>Pide a un administrador que entre al sistema y la actualice.</p></section>';
        pagina_fin();
        exit;
    }
    echo '<section class="hoja estrecha"><h2>Falta actualizar la base de datos</h2>'
       . '<p>Esta versión del sistema necesita tablas y columnas nuevas. La actualización solo agrega: no borra ni modifica tus docentes, cargas ni horarios.</p>'
       . '<p class="nota">Si puedes, exporta antes una copia desde phpMyAdmin.</p>'
       . '<form method="post" action="actualizar.php"><input type="hidden" name="csrf" value="' . e(token_csrf()) . '">'
       . '<button class="btn principal" type="submit">Actualizar base de datos</button></form></section>';
    pagina_fin();
    exit;
}
