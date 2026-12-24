<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
function e(mixed $s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function token_csrf(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function validar_csrf(?string $token): void {
    if (!is_string($token) || !hash_equals(token_csrf(), $token)) {
        throw new RuntimeException('Sesión de formulario vencida. Actualiza la página.');
    }
}
function conectado(): bool { return isset($_SESSION['user_id']); }
function autenticar(): void {
    if (!conectado()) { header('Location: login.php'); exit; }
}
function autenticar_api(): void {
    if (!conectado()) { responder_json(['ok'=>false,'error'=>'Inicia sesión para continuar.'],401); }
}
function responder_json(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function post_str(string $key): string { return trim((string)($_POST[$key] ?? '')); }
function flash(string $tipo, string $mensaje): void { $_SESSION['flash'] = ['tipo'=>$tipo,'texto'=>$mensaje]; }
function leer_flash(): ?array { $v = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $v; }
function redireccion(string $ruta): never { header('Location: ' . $ruta, true, 303); exit; }
/** Cuerpo JSON de una solicitud de la API, con token y tamaño verificados. */
function leer_json(int $maximo): array {
    validar_csrf((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $maximo) throw new RuntimeException('Solicitud demasiado grande.');
    try { $p = json_decode((string)file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR); }
    catch (JsonException) { $p = null; }
    if (!is_array($p)) throw new InvalidArgumentException('Datos inválidos.');
    return $p;
}
/** Datos de PHP para un <script>, sin riesgo de cerrar la etiqueta. */
function json_script(mixed $v): string {
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
}
