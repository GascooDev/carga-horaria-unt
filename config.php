<?php
declare(strict_types=1);
// En XAMPP normalmente se usa root sin contraseña solo para desarrollo local.
// Si configuraste credenciales diferentes, modifica únicamente este archivo.
// Las variables de entorno UNT_DB_* tienen prioridad (útil en pruebas o en un servidor).
define('DB_HOST', getenv('UNT_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('UNT_DB_PORT') ?: 3306));
define('DB_NAME', getenv('UNT_DB_NAME') ?: 'sistema_carga_horaria_unt_v4');
define('DB_USER', getenv('UNT_DB_USER') ?: 'root');
define('DB_PASS', getenv('UNT_DB_PASS') ?: '');
