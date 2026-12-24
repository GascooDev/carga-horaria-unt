<?php
declare(strict_types=1);
/*
 * Sesión con JWT. El token viaja en una cookie que JavaScript no puede leer.
 * La tabla sesion_acceso guarda qué tokens siguen abiertos, para poder anularlos antes de que venzan
 * al salir, al cambiar la contraseña o al desactivar la cuenta.
 */
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/jwt.php';

const SESION_COOKIE = 'unt_acceso';
const SESION_EMISOR = 'carga-horaria-unt';
const SESION_HORAS = 8;

/** Clave de la firma: la variable UNT_JWT_SECRET o, si no existe, una generada al azar en esta instalación. */
function clave_jwt(): string {
    static $clave = null;
    if ($clave !== null) return $clave;
    $clave = (string)(getenv('UNT_JWT_SECRET') ?: '');
    if ($clave === '') {
        $archivo = dirname(__DIR__) . '/clave_jwt.php';
        if (!is_file($archivo)) {
            // Se escribe aparte y se renombra: otra solicitud nunca lee el archivo a medias.
            $nuevo = $archivo . '.' . bin2hex(random_bytes(4)) . '.php';
            if (@file_put_contents($nuevo, "<?php\n// Firma de las sesiones. No la compartas ni la publiques.\nreturn '" . bin2hex(random_bytes(32)) . "';\n") !== false && !is_file($archivo)) @rename($nuevo, $archivo);
            if (is_file($nuevo)) @unlink($nuevo);
        }
        $clave = is_file($archivo) ? (string)(include $archivo) : '';
    }
    if (strlen($clave) < 32) {
        error_log('UNT sesion: falta la clave JWT o tiene menos de 32 caracteres.');
        http_response_code(503);
        exit('No se pudo preparar la clave de las sesiones. Da permiso de escritura a la carpeta del sistema o define UNT_JWT_SECRET con 32 caracteres o más.');
    }
    return $clave;
}

/** Datos del token de esta solicitud, o null si no hay uno válido. */
function sesion(): ?array {
    if (!array_key_exists('sesionActual', $GLOBALS)) {
        $token = $_COOKIE[SESION_COOKIE] ?? null;
        $d = is_string($token) && $token !== '' ? jwt_leer($token, clave_jwt(), SESION_EMISOR) : null;
        $GLOBALS['sesionActual'] = $d && ctype_digit((string)($d['sub'] ?? '')) && is_string($d['jti'] ?? null) ? $d : null;
    }
    return $GLOBALS['sesionActual'];
}
function mi_id(): int { return (int)(sesion()['sub'] ?? 0); }

function cookie_sesion(string $valor, int $vence): void {
    setcookie(SESION_COOKIE, $valor, ['expires' => $vence, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}

/** La tabla llega con la migración v9. Hasta entonces se puede entrar, para que un administrador actualice. */
function sin_tabla_sesion(PDOException $e): bool { return ($e->errorInfo[1] ?? 0) === 1146; }

/** Inicia la sesión de una cuenta: anota el token y lo envía en la cookie. */
function abrir_sesion(PDO $db, int $usuario): void {
    $ahora = time();
    $d = ['iss' => SESION_EMISOR, 'sub' => (string)$usuario, 'jti' => bin2hex(random_bytes(32)), 'iat' => $ahora, 'exp' => $ahora + SESION_HORAS * 3600];
    try {
        $db->exec('DELETE FROM sesion_acceso WHERE vence < NOW()');
        // Solo se guarda el hash: con una copia de la base no se puede reconstruir un token.
        $db->prepare('INSERT INTO sesion_acceso (token_hash, id_usuario, vence) VALUES (?,?,FROM_UNIXTIME(?))')->execute([hash('sha256', $d['jti']), $usuario, $d['exp']]);
    } catch (PDOException $e) { if (!sin_tabla_sesion($e)) throw $e; }
    cookie_sesion(jwt_firmar($d, clave_jwt()), 0);
    $GLOBALS['sesionActual'] = $d;
}

function sesion_abierta(PDO $db): bool {
    try {
        $q = $db->prepare('SELECT 1 FROM sesion_acceso WHERE token_hash = ? AND id_usuario = ? AND vence > NOW()');
        $q->execute([hash('sha256', sesion()['jti'] ?? ''), mi_id()]);
        return (bool)$q->fetchColumn();
    } catch (PDOException $e) { if (!sin_tabla_sesion($e)) throw $e; return true; }
}

/** Olvida el token en este navegador. */
function soltar_sesion(): void { cookie_sesion('', 1); $GLOBALS['sesionActual'] = null; }

/** Cierra la sesión de este navegador y anula su token. */
function cerrar_sesion(PDO $db): void {
    try { $db->prepare('DELETE FROM sesion_acceso WHERE token_hash = ?')->execute([hash('sha256', sesion()['jti'] ?? '')]); }
    catch (PDOException $e) { if (!sin_tabla_sesion($e)) throw $e; }
    soltar_sesion();
}

/** Anula todos los tokens de una cuenta. */
function anular_sesiones(PDO $db, int $usuario): void {
    $db->prepare('DELETE FROM sesion_acceso WHERE id_usuario = ?')->execute([$usuario]);
}
