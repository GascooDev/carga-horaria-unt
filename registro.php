<?php
declare(strict_types=1);
// Registro. La primera cuenta entra directo; las siguientes esperan la aprobación de un administrador.
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/lib/cuentas.php';
require_once __DIR__ . '/lib/esquema.php';
if (conectado()) redireccion('dashboard.php');

const PENDIENTES_MAX = 20;
$hay = static fn(): bool => (bool)$conexion->query('SELECT COUNT(*) FROM usuario_sistema')->fetchColumn();
$primera = !$hay();
// La primera cuenta manda sobre el sistema: solo se crea desde esta computadora, no a través de un túnel o proxy.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && !isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !isset($_SERVER['HTTP_CF_CONNECTING_IP']);
$cerrado = '';
if ($primera && !$local) $cerrado = 'La primera cuenta se crea desde la computadora donde está instalado el sistema.';
elseif (!$primera && migraciones_pendientes($conexion)) $cerrado = 'El registro se habilita cuando un administrador actualiza la base de datos desde Inicio.';

$error = ''; $usuario = ''; $nombre = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$cerrado) {
    $usuario = post_str('usuario'); $nombre = post_str('nombre');
    try {
        validar_csrf(post_str('csrf'));
        $clave = (string)($_POST['password'] ?? '');
        revisar_cuenta($usuario, $nombre); revisar_clave($clave, (string)($_POST['password2'] ?? ''));
        if ($primera) {
            // Sin filas todavía: si dos personas envían a la vez, solo entra una.
            $q = $conexion->prepare('INSERT INTO usuario_sistema (usuario, nombre, password_hash, rol) SELECT ?,?,?,"ADMIN" FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM usuario_sistema)');
            $q->execute([$usuario, $nombre, password_hash($clave, PASSWORD_DEFAULT)]);
            if (!$q->rowCount()) throw new RuntimeException('Alguien acaba de crear la primera cuenta. Vuelve a enviar tu registro.');
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$conexion->lastInsertId(); $_SESSION['user_name'] = $nombre;
            flash('ok', 'Cuenta creada. Ya puedes usar el sistema.'); redireccion('dashboard.php');
        }
        if ((int)$conexion->query('SELECT COUNT(*) FROM usuario_sistema WHERE activo = 0')->fetchColumn() >= PENDIENTES_MAX) throw new RuntimeException('Hay demasiadas cuentas por aprobar. Avisa a un administrador.');
        $conexion->prepare('INSERT INTO usuario_sistema (usuario, nombre, password_hash, activo, rol) VALUES (?,?,?,0,"DOCENTE")')->execute([$usuario, $nombre, password_hash($clave, PASSWORD_DEFAULT)]);
        flash('ok', 'Registro recibido. Podrás entrar cuando un administrador apruebe tu cuenta.'); redireccion('login.php');
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) !== 1062) error_log('UNT registro: ' . $e->getMessage());
        $error = ($e->errorInfo[1] ?? 0) === 1062 ? 'Ese usuario ya existe. Elige otro.' : 'No se pudo crear la cuenta. Intenta de nuevo.';
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
ob_start(); ?>
<div><h2><?=$primera ? 'Crea la primera cuenta' : 'Crear cuenta'?></h2>
<?php if (!$cerrado): ?><p class="nota" style="margin-top:.5rem"><?=$primera ? 'Con ella entrarás al sistema y podrás aprobar a los demás usuarios.' : 'Un administrador debe aprobarla antes de que puedas entrar.'?></p><?php endif; ?></div>
<?php if ($cerrado): ?><div class="aviso info"><?=e($cerrado)?></div><?php else: ?>
<?php if ($error): ?><div class="aviso error" role="alert"><?=e($error)?></div><?php endif; ?>
<form method="post" class="pila"><input type="hidden" name="csrf" value="<?=e(token_csrf())?>">
  <label>Nombre<input name="nombre" value="<?=e($nombre)?>" required minlength="3" maxlength="120" autocomplete="name" autofocus></label>
  <label>Usuario<input name="usuario" value="<?=e($usuario)?>" required minlength="4" maxlength="40" pattern="[a-zA-Z0-9._\-]+" title="Letras, números, punto, guion y guion bajo" autocomplete="username"></label>
  <label>Contraseña (<?=CLAVE_MIN?> caracteres o más)<input type="password" name="password" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
  <label>Repite la contraseña<input type="password" name="password2" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
  <button class="btn principal" type="submit"><?=$primera ? 'Crear cuenta y entrar' : 'Registrarme'?></button>
</form><?php endif; ?>
<?php if (!$primera): ?><p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p><?php endif; ?>
<?php pagina_acceso('Crear cuenta', (string)ob_get_clean());
