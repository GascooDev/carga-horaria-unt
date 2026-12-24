<?php
declare(strict_types=1);
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/lib/esquema.php';
if (conectado()) redireccion('dashboard.php');
if (!(int)$conexion->query('SELECT COUNT(*) FROM usuario_sistema')->fetchColumn()) redireccion('registro.php');

const INTENTOS_MAX = 8;
const INTENTOS_MINUTOS = 15;
$error = ''; $usuario = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validar_csrf(post_str('csrf'));
        $usuario = mb_substr(post_str('usuario'), 0, 60);
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        // El límite vive en la base de datos: borrar las cookies no lo reinicia.
        $limitar = esquema_v6_listo($conexion);
        if ($limitar) {
            $conexion->exec('DELETE FROM intento_acceso WHERE fecha < NOW() - INTERVAL 1 DAY');
            $q = $conexion->prepare('SELECT COUNT(*) FROM intento_acceso WHERE ip = ? AND usuario = ? AND fecha > NOW() - INTERVAL ' . INTENTOS_MINUTOS . ' MINUTE');
            $q->execute([$ip, $usuario]);
            if ((int)$q->fetchColumn() >= INTENTOS_MAX) throw new RuntimeException('Demasiados intentos. Espera ' . INTENTOS_MINUTOS . ' minutos y vuelve a probar.');
        }
        $q = $conexion->prepare('SELECT * FROM usuario_sistema WHERE usuario = ? LIMIT 1');
        $q->execute([$usuario]); $u = $q->fetch();
        if (!$u || !password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            if ($limitar) $conexion->prepare('INSERT INTO intento_acceso (usuario, ip) VALUES (?,?)')->execute([$usuario, $ip]);
            throw new RuntimeException('Usuario o contraseña incorrectos.');
        }
        if (!($u['activo'] ?? 1)) throw new RuntimeException('Tu cuenta todavía no está aprobada. Pide a alguien con acceso que la apruebe en Cuentas.');
        if ($limitar) $conexion->prepare('DELETE FROM intento_acceso WHERE ip = ? AND usuario = ?')->execute([$ip, $usuario]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id_usuario']; $_SESSION['user_name'] = $u['nombre'];
        redireccion('dashboard.php');
    } catch (PDOException $e) {
        error_log('UNT login: ' . $e->getMessage()); $error = 'No se pudo comprobar el acceso. Intenta de nuevo.';
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
ob_start(); ?>
<h2>Iniciar sesión</h2>
<?php mostrar_flash(); if ($error): ?><div class="aviso error" role="alert"><?=e($error)?></div><?php endif; ?>
<form method="post" class="pila"><input type="hidden" name="csrf" value="<?=e(token_csrf())?>">
  <label>Usuario<input name="usuario" value="<?=e($usuario)?>" required autocomplete="username" autofocus></label>
  <label>Contraseña<input name="password" type="password" required autocomplete="current-password"></label>
  <button class="btn principal" type="submit">Ingresar</button>
</form>
<p>¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
<?php pagina_acceso('Iniciar sesión', (string)ob_get_clean());
