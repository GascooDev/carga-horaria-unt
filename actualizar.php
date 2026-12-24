<?php
declare(strict_types=1);
// Aplica las migraciones pendientes. Solo con sesión iniciada y mediante formulario.
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_admin();
require_once __DIR__ . '/lib/esquema.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redireccion('dashboard.php');
try {
    validar_csrf(post_str('csrf'));
    foreach (migraciones_pendientes($conexion) as $archivo) aplicar_migracion($conexion, $archivo);
    // Si la tabla de sesiones es nueva, el token actual todavía no figura en ella.
    if (!sesion_abierta($conexion)) abrir_sesion($conexion, mi_id());
    flash('ok', 'Base de datos actualizada.');
} catch (PDOException $e) {
    error_log('UNT actualizar: ' . $e->getMessage());
    flash('error', 'No se pudo completar la actualización. Importa los archivos de la carpeta sql desde phpMyAdmin.');
} catch (Throwable $e) {
    flash('error', $e->getMessage());
}
redireccion('dashboard.php');
