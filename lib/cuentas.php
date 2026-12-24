<?php
declare(strict_types=1);
/* Reglas de las cuentas del sistema. */
const CLAVE_MIN = 12;

function revisar_cuenta(string $usuario, string $nombre): void {
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) throw new RuntimeException('Escribe tu nombre, de 3 a 120 caracteres.');
    if (!preg_match('/^[a-zA-Z0-9._-]{4,40}$/', $usuario)) throw new RuntimeException('El usuario lleva de 4 a 40 letras, números, puntos o guiones.');
}

function revisar_clave(string $clave, string $repetida): void {
    // password_hash ignora lo que pasa de 72 bytes.
    if (strlen($clave) < CLAVE_MIN || strlen($clave) > 72) throw new RuntimeException('La contraseña lleva de ' . CLAVE_MIN . ' a 72 caracteres.');
    if ($clave !== $repetida) throw new RuntimeException('Las dos contraseñas no coinciden.');
}
