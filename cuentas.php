<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/cuentas.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Cuentas', 'cuentas'); banda('Cuentas'); exigir_esquema($conexion); }

/** Permiso elegido en el formulario y, si es docente, su ficha. @return array{0:string,1:?string} */
function leer_permiso(PDO $db): array {
    $rol = post_str('rol'); $codigo = post_str('codigo_docente');
    if (!isset(ROLES[$rol])) throw new RuntimeException('Elige el tipo de cuenta.');
    if ($rol !== 'DOCENTE') return [$rol, null];
    $q = $db->prepare('SELECT codigo_docente FROM docente WHERE codigo_docente = ?'); $q->execute([$codigo]);
    return [$rol, $q->fetchColumn() ?: throw new RuntimeException('Elige la ficha del docente que usará esta cuenta.')];
}
$yo = mi_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        validar_csrf(post_str('csrf')); $id = (int)post_str('id_usuario'); $accion = post_str('accion');
        if ($accion !== 'clave') {
            solo_admin();
            // Nadie se quita el acceso ni cambia su propio permiso: siempre queda al menos un administrador.
            if ($id === $yo) throw new RuntimeException('No puedes cambiar tu propio acceso. Pídeselo a otro administrador.');
            // Con el bloqueo, dos administradores no pueden quitarse el permiso el uno al otro a la vez.
            $conexion->beginTransaction();
            $admins = $conexion->query('SELECT id_usuario FROM usuario_sistema WHERE activo = 1 AND rol = "ADMIN" FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array($yo, array_map('intval', $admins), true)) throw new RuntimeException('Tu cuenta ya no es de administrador.');
        }
        switch ($accion) {
            case 'aprobar': case 'permiso':
                [$rol, $codigo] = leer_permiso($conexion);
                $conexion->prepare('UPDATE usuario_sistema SET rol = ?, codigo_docente = ?' . ($accion === 'aprobar' ? ', activo = 1' : '') . ' WHERE id_usuario = ?')->execute([$rol, $codigo, $id]);
                flash('ok', $accion === 'aprobar' ? 'Cuenta aprobada. Ya puede entrar.' : 'Permiso cambiado.'); break;
            case 'desactivar':
                $conexion->prepare('UPDATE usuario_sistema SET activo = 0 WHERE id_usuario = ?')->execute([$id]);
                anular_sesiones($conexion, $id);
                flash('ok', 'Cuenta desactivada.'); break;
            case 'quitar':
                $conexion->prepare('DELETE FROM usuario_sistema WHERE id_usuario = ? AND activo = 0')->execute([$id]);
                flash('ok', 'Cuenta quitada.'); break;
            case 'clave':
                $q = $conexion->prepare('SELECT password_hash FROM usuario_sistema WHERE id_usuario = ?'); $q->execute([$yo]);
                if (!password_verify((string)($_POST['actual'] ?? ''), (string)$q->fetchColumn())) throw new RuntimeException('La contraseña actual no es correcta.');
                revisar_clave((string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
                $conexion->beginTransaction();
                $conexion->prepare('UPDATE usuario_sistema SET password_hash = ? WHERE id_usuario = ?')->execute([password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $yo]);
                // Cierra la cuenta en los demás navegadores y deja abierto este.
                anular_sesiones($conexion, $yo); abrir_sesion($conexion, $yo);
                flash('ok', 'Contraseña cambiada. Se cerró tu cuenta en los demás dispositivos.'); break;
            default: throw new RuntimeException('Acción desconocida.');
        }
        if ($conexion->inTransaction()) $conexion->commit();
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        $repetida = $e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062;
        if ($e instanceof PDOException && !$repetida) error_log('UNT cuentas: ' . $e->getMessage());
        flash('error', $repetida ? 'Ese docente ya tiene una cuenta.' : ($e instanceof PDOException ? 'No se pudo guardar el cambio.' : $e->getMessage()));
    }
    redireccion('cuentas.php');
}

$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
$cuentas = []; $docentes = [];
if (es_admin()) {
    $cuentas = $conexion->query('SELECT u.id_usuario, u.usuario, u.nombre, u.activo, u.creado_en, u.rol, u.codigo_docente, CONCAT_WS(" ", d.apellido_paterno, d.apellido_materno, d.nombres) AS docente
        FROM usuario_sistema u LEFT JOIN docente d ON d.codigo_docente = u.codigo_docente ORDER BY u.activo, u.nombre')->fetchAll();
    $docentes = $conexion->query('SELECT codigo_docente, CONCAT_WS(" ", apellido_paterno, apellido_materno, nombres) AS nombre FROM docente WHERE activo = 1 ORDER BY nombre')->fetchAll();
}
$espera = count(array_filter($cuentas, static fn($c) => !$c['activo']));
$boton = static fn(array $c, string $accion, string $texto, string $extra) => '<form method="post"' . $extra . '>' . $csrf . '<input type="hidden" name="accion" value="' . $accion . '"><input type="hidden" name="id_usuario" value="' . (int)$c['id_usuario'] . '"><button class="enlace tenue" aria-label="' . e($texto . ', ' . $c['nombre']) . '">' . e($texto) . '</button></form>';
$abrir = static fn(array $c, string $accion, string $texto, string $clase) => '<button type="button" class="' . $clase . '" data-permiso="' . e(json_encode(['accion' => $accion, 'id' => (int)$c['id_usuario'], 'nombre' => $c['nombre'], 'usuario' => $c['usuario'], 'rol' => $c['rol'], 'docente' => $c['codigo_docente'] ?? ''], JSON_UNESCAPED_UNICODE)) . '" aria-label="' . e($texto . ', ' . $c['nombre']) . '">' . e($texto) . '</button>';
$titulo = es_admin() ? 'Cuentas' : 'Mi cuenta';
pagina_inicio($titulo, 'cuentas');
banda($titulo, !es_admin() ? 'Tipo de cuenta: ' . e(mb_strtolower(ROLES[rol()])) . '.' : ($espera ? '<strong>' . $espera . ($espera === 1 ? ' cuenta espera' : ' cuentas esperan') . '</strong> tu aprobación.' : 'Quién puede entrar al sistema y qué puede hacer.'));
?>
<div class="<?=es_admin() ? 'lateral' : 'dos'?>">
<?php if (es_admin()): ?><section class="hoja"><h2>Usuarios</h2><div class="tabla-caja" style="margin-top:1rem"><table><thead><tr><th>Nombre</th><th>Tipo de cuenta</th><th>Registro</th><th>Acceso</th><th></th></tr></thead><tbody>
<?php foreach ($cuentas as $c): $mia = (int)$c['id_usuario'] === $yo; ?><tr><td><strong><?=e($c['nombre'])?></strong><span class="sub"><?=e($c['usuario'])?></span></td>
<td><?=$c['activo'] ? e(ROLES[$c['rol']]) : '<span class="nota">Por elegir</span>'?><?php if ($c['activo'] && $c['rol'] === 'DOCENTE'): ?><span class="sub"><?=e($c['docente'] ?: 'Sin ficha vinculada')?></span><?php endif; ?></td><td class="num"><?=e(date('d/m/Y', strtotime($c['creado_en'])))?></td>
<td><span class="estado <?=$c['activo'] ? 'bien' : 'vacio'?>"><?=$c['activo'] ? 'Activo' : 'Sin acceso'?></span></td>
<td class="der"><div class="acciones" style="justify-content:flex-end"><?php if ($mia): ?><span class="nota">Tu cuenta</span><?php elseif ($c['activo']): ?><?=$abrir($c, 'permiso', 'Cambiar', 'enlace')?><?=$boton($c, 'desactivar', 'Desactivar', ' data-confirmar="Desactivar cuenta" data-detalle="' . e($c['nombre']) . ' dejará de entrar al sistema. Puedes volver a aprobarla." data-boton="Desactivar"')?><?php else: ?><?=$abrir($c, 'aprobar', 'Aprobar', 'btn chico principal')?><?=$boton($c, 'quitar', 'Quitar', ' data-confirmar="Quitar cuenta" data-detalle="Se borrará la cuenta de ' . e($c['nombre']) . '. Tendrá que registrarse otra vez." data-boton="Quitar" data-peligro')?><?php endif; ?></div></td></tr><?php endforeach; ?>
</tbody></table></div><p class="nota" style="margin-top:1rem">Para dar acceso a alguien, pídele que se registre desde la pantalla de inicio de sesión.</p></section><?php endif; ?>
<section class="hoja"><h2>Cambiar mi contraseña</h2><form method="post" class="pila" style="margin-top:1rem"><?=$csrf?><input type="hidden" name="accion" value="clave">
<label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
<label>Nueva contraseña<input type="password" name="password" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
<label>Repite la nueva<input type="password" name="password2" minlength="<?=CLAVE_MIN?>" maxlength="72" required autocomplete="new-password"></label>
<button class="btn">Cambiar contraseña</button></form></section></div>
<?php if (es_admin()): ?><dialog id="dlgPermiso" class="angosto" aria-labelledby="tPermiso"><div class="dialogo-cab"><div><h2 id="tPermiso">Tipo de cuenta</h2><p id="nPermiso"></p></div><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
<form class="dialogo-cuerpo" method="post"><?=$csrf?><input type="hidden" name="accion"><input type="hidden" name="id_usuario">
  <fieldset class="permisos"><legend class="solo-lector">Tipo de cuenta</legend>
  <label><input type="radio" name="rol" value="DOCENTE" required><span><strong>Docente</strong>Consulta los horarios. Registra su disponibilidad y su carga no lectiva, e imprime sus formatos.</span></label>
  <label><input type="radio" name="rol" value="DIRECCION"><span><strong>Dirección</strong>Maneja horarios, carga, docentes, aulas y reportes. No ve las cuentas.</span></label>
  <label><input type="radio" name="rol" value="ADMIN"><span><strong>Administrador</strong>Puede hacer todo, incluso aprobar cuentas.</span></label></fieldset>
  <label id="lFicha">Ficha del docente<select name="codigo_docente"><option value="">Elige un docente</option><?php foreach ($docentes as $d): ?><option value="<?=e($d['codigo_docente'])?>"><?=e($d['nombre'])?></option><?php endforeach; ?></select></label>
  <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal"></button></div></form></dialog>
<?php endif; pagina_fin(...(es_admin() ? ['cuentas.js'] : []));
