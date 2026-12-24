<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/cuentas.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Cuentas', 'cuentas'); banda('Cuentas'); exigir_esquema($conexion); }
$yo = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validar_csrf(post_str('csrf')); $id = (int)post_str('id_usuario'); $accion = post_str('accion');
        // Nadie puede quitarse el acceso a sí mismo: siempre queda al menos una cuenta activa.
        if (in_array($accion, ['desactivar', 'quitar'], true) && $id === $yo) throw new RuntimeException('No puedes quitarte tu propio acceso.');
        switch ($accion) {
            case 'aprobar': case 'desactivar':
                $conexion->prepare('UPDATE usuario_sistema SET activo = ? WHERE id_usuario = ?')->execute([(int)($accion === 'aprobar'), $id]);
                flash('ok', $accion === 'aprobar' ? 'Cuenta aprobada. Ya puede entrar.' : 'Cuenta desactivada.'); break;
            case 'quitar':
                $conexion->prepare('DELETE FROM usuario_sistema WHERE id_usuario = ? AND activo = 0')->execute([$id]);
                flash('ok', 'Cuenta quitada.'); break;
            case 'clave':
                $q = $conexion->prepare('SELECT password_hash FROM usuario_sistema WHERE id_usuario = ?'); $q->execute([$yo]);
                if (!password_verify((string)($_POST['actual'] ?? ''), (string)$q->fetchColumn())) throw new RuntimeException('La contraseña actual no es correcta.');
                revisar_clave((string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
                $conexion->prepare('UPDATE usuario_sistema SET password_hash = ? WHERE id_usuario = ?')->execute([password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $yo]);
                session_regenerate_id(true); flash('ok', 'Contraseña cambiada.'); break;
            default: throw new RuntimeException('Acción desconocida.');
        }
    } catch (PDOException $e) { error_log('UNT cuentas: ' . $e->getMessage()); flash('error', 'No se pudo guardar el cambio.'); }
    catch (Throwable $e) { flash('error', $e->getMessage()); }
    redireccion('cuentas.php');
}

$cuentas = $conexion->query('SELECT id_usuario, usuario, nombre, activo, creado_en FROM usuario_sistema ORDER BY activo, nombre')->fetchAll();
$espera = count(array_filter($cuentas, static fn($c) => !$c['activo']));
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
$boton = static fn(array $c, string $accion, string $texto, string $extra = '', string $clase = 'enlace') => '<form method="post"' . $extra . '>' . $csrf . '<input type="hidden" name="accion" value="' . $accion . '"><input type="hidden" name="id_usuario" value="' . (int)$c['id_usuario'] . '"><button class="' . $clase . '" aria-label="' . e($texto . ', ' . $c['nombre']) . '">' . e($texto) . '</button></form>';
pagina_inicio('Cuentas', 'cuentas');
banda('Cuentas', $espera ? '<strong>' . $espera . ($espera === 1 ? ' cuenta espera' : ' cuentas esperan') . '</strong> tu aprobación.' : 'Quién puede entrar al sistema. Todas las cuentas aprobadas tienen los mismos permisos.');
?>
<div class="lateral">
<section class="hoja"><h2>Usuarios</h2><div class="tabla-caja" style="margin-top:1rem"><table><thead><tr><th>Nombre</th><th>Registro</th><th>Acceso</th><th></th></tr></thead><tbody>
<?php foreach ($cuentas as $c): $mia = (int)$c['id_usuario'] === $yo; ?><tr><td><strong><?=e($c['nombre'])?></strong><span class="sub"><?=e($c['usuario'])?></span></td><td class="num"><?=e(date('d/m/Y', strtotime($c['creado_en'])))?></td>
<td><span class="estado <?=$c['activo'] ? 'bien' : 'vacio'?>"><?=$c['activo'] ? 'Activo' : 'Sin acceso'?></span></td>
<td class="der"><div class="acciones" style="justify-content:flex-end"><?php if ($mia): ?><span class="nota">Tu cuenta</span><?php elseif ($c['activo']): ?><?=$boton($c, 'desactivar', 'Desactivar', ' data-confirmar="Desactivar cuenta" data-detalle="' . e($c['nombre']) . ' dejará de entrar al sistema. Puedes volver a aprobarla." data-boton="Desactivar"', 'enlace tenue')?><?php else: ?><?=$boton($c, 'aprobar', 'Aprobar', '', 'btn chico principal')?><?=$boton($c, 'quitar', 'Quitar', ' data-confirmar="Quitar cuenta" data-detalle="Se borrará la cuenta de ' . e($c['nombre']) . '. Tendrá que registrarse otra vez." data-boton="Quitar" data-peligro', 'enlace tenue')?><?php endif; ?></div></td></tr><?php endforeach; ?>
</tbody></table></div><p class="nota" style="margin-top:1rem">Para dar acceso a alguien, pídele que se registre desde la pantalla de inicio de sesión.</p></section>
<section class="hoja"><h2>Cambiar mi contraseña</h2><form method="post" class="pila" style="margin-top:1rem"><?=$csrf?><input type="hidden" name="accion" value="clave">
<label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
<label>Nueva contraseña<input type="password" name="password" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
<label>Repite la nueva<input type="password" name="password2" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
<button class="btn">Cambiar contraseña</button></form></section></div>
<?php pagina_fin();
