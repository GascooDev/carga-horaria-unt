<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
try {
    $conexion = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('UNT PDO: ' . $e->getMessage());
    http_response_code(503);
    exit('No se pudo conectar a la base de datos. Verifica XAMPP, MySQL y config.php.');
}
// Una cuenta quitada o desactivada pierde el acceso al instante, aunque tenga la sesión abierta.
if (function_exists('conectado') && conectado()) {
    $q = $conexion->prepare('SELECT * FROM usuario_sistema WHERE id_usuario = ?');
    $q->execute([(int)$_SESSION['user_id']]);
    $cuenta = $q->fetch();
    if (!$cuenta || !($cuenta['activo'] ?? 1)) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/api/')) autenticar_api();
        autenticar();
    }
    unset($q, $cuenta);
}
