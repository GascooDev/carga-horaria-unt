<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/sesion.php';
// La sesión de PHP solo guarda avisos y el token de los formularios previos al ingreso. El acceso lo da el JWT.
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
    // Con sesión iniciada depende del JWT: dura lo mismo que él y no sirve en otra sesión.
    if (conectado()) return hash_hmac('sha256', 'csrf|' . sesion()['jti'], clave_jwt());
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function validar_csrf(?string $token): void {
    if (!is_string($token) || !hash_equals(token_csrf(), $token)) {
        throw new RuntimeException('Sesión de formulario vencida. Actualiza la página.');
    }
}
function conectado(): bool { return sesion() !== null; }
function autenticar(): void {
    if (!conectado()) { header('Location: login.php'); exit; }
}
function autenticar_api(): void {
    if (!conectado()) { responder_json(['ok'=>false,'error'=>'Inicia sesión para continuar.'],401); }
}

/* ---------- Permisos ----------
 * conexion.php lee la cuenta en cada solicitud, así que un cambio de permiso rige al instante.
 * ADMIN: todo. DIRECCION: todo menos las cuentas. DOCENTE: consulta horarios y edita solo lo suyo. */
const ROLES = ['ADMIN' => 'Administrador', 'DIRECCION' => 'Dirección', 'DOCENTE' => 'Docente'];
function rol(): string { return $GLOBALS['cuentaActual']['rol'] ?? 'DOCENTE'; }
function es_admin(): bool { return rol() === 'ADMIN'; }
function es_personal(): bool { return in_array(rol(), ['ADMIN', 'DIRECCION'], true); }
/** Código de la ficha vinculada a la cuenta de un docente. */
function mi_codigo(): string { return rol() === 'DOCENTE' ? (string)($GLOBALS['cuentaActual']['codigo_docente'] ?? '') : ''; }
function puede_ver_docente(string $codigo): bool { return es_personal() || ($codigo !== '' && $codigo === mi_codigo()); }
function en_api(): bool { return str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/api/'); }
function negar(string $mensaje = 'Tu cuenta no tiene permiso para esto.'): never {
    if (en_api()) responder_json(['ok' => false, 'error' => $mensaje], 403);
    flash('error', $mensaje);
    redireccion(es_personal() ? 'dashboard.php' : 'jornada.php');
}
function solo_personal(): void { if (!es_personal()) negar(); }
function solo_admin(): void { if (!es_admin()) negar(); }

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
