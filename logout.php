<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit('Método no permitido'); }
if (!conectado()) redireccion('login.php');
try { validar_csrf(post_str('csrf')); } catch (Throwable $e) { http_response_code(403); exit('Solicitud inválida'); }
require_once __DIR__ . '/conexion.php';
cerrar_sesion($conexion);
$_SESSION=[];
if(ini_get('session.use_cookies')){
    $p=session_get_cookie_params();
    setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
}
session_destroy(); redireccion('login.php');
