<?php
declare(strict_types=1);
/* JSON Web Token (RFC 7519) firmado con HMAC-SHA256. Equivale a sign() y verify() de jsonwebtoken. */

function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64url_leer(string $s): string|false {
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $s)) return false;
    return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
}

function jwt_firmar(array $datos, string $clave): string {
    $cuerpo = b64url('{"alg":"HS256","typ":"JWT"}') . '.' . b64url(json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    return $cuerpo . '.' . b64url(hash_hmac('sha256', $cuerpo, $clave, true));
}

/** Datos del token, o null si la firma no corresponde, ya venció o lo emitió otro sistema. */
function jwt_leer(string $token, string $clave, string $emisor): ?array {
    if (strlen($token) > 1024 || substr_count($token, '.') !== 2) return null;
    [$cabecera, $datos, $firma] = explode('.', $token);
    // El algoritmo es fijo: nunca se usa el que diga el token (así "none" no sirve de nada).
    if (!hash_equals(b64url(hash_hmac('sha256', "$cabecera.$datos", $clave, true)), $firma)) return null;
    $c = json_decode((string)b64url_leer($cabecera), true); $d = json_decode((string)b64url_leer($datos), true);
    if (!is_array($c) || ($c['alg'] ?? '') !== 'HS256' || !is_array($d)) return null;
    if (($d['iss'] ?? '') !== $emisor || !is_int($d['exp'] ?? null) || $d['exp'] <= time()) return null;
    return $d;
}
