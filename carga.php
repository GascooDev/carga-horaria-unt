<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_personal();
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Carga', 'carga'); banda('Carga horaria'); exigir_esquema($conexion); }

const ESTADOS_CARGA = ['BORRADOR' => 'Borrador', 'APROBADA' => 'Aprobada', 'ANULADA' => 'Anulada'];

/** Horas semanales escritas por el usuario: de 0.5 a 99, en medias horas. */
function leer_horas(string $v): float {
    $h = (float)str_replace(',', '.', $v);
    if ($h < 0.5 || $h > 99 || fmod($h * 2, 1.0) !== 0.0) throw new RuntimeException('Las horas van de 0.5 a 99, en medias horas.');
    return $h;
}

/** Número de alumnos escrito por el usuario; vacío = sin registrar. */
function leer_alumnos(string $v): ?int {
    if ($v === '') return null;
    if (!ctype_digit($v) || (int)$v > 999) throw new RuntimeException('El número de alumnos va de 0 a 999.');
    return (int)$v;
}
function leer_tipo_curso(string $v): ?string {
    if ($v === '') return null;
    return isset(TIPOS_CURSO[$v]) ? $v : throw new RuntimeException('Elige un tipo de curso de la lista.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $perDestino = (int)post_str('periodo_vista'); $ancla = '';
    try {
        validar_csrf(post_str('csrf')); $accion = post_str('accion');
        switch ($accion) {
            case 'periodo':
                $ancla = '#catalogos';
                $anio = (int)post_str('anio'); $ciclo = (int)post_str('ciclo'); $ini = post_str('fecha_inicio'); $fin = post_str('fecha_fin');
                if ($anio < 2020 || $anio > 2100 || !in_array($ciclo, [1, 2, 3], true) || !$ini || !$fin || $fin < $ini) throw new RuntimeException('Revisa las fechas y el ciclo del período.');
                $conexion->prepare('INSERT INTO periodo_academico (anio, ciclo, fecha_inicio, fecha_fin) VALUES (?,?,?,?)')->execute([$anio, $ciclo, $ini, $fin]);
                $perDestino = (int)$conexion->lastInsertId();
                flash('ok', 'Período ' . nombre_periodo(['anio' => $anio, 'ciclo' => $ciclo]) . ' registrado.'); break;
            case 'escuela':
                $ancla = '#catalogos';
                $nombre = post_str('nombre'); $fac = (int)post_str('id_facultad');
                if (mb_strlen($nombre) < 4 || !$fac) throw new RuntimeException('Indica una escuela y su facultad.');
                $conexion->prepare('INSERT INTO escuela (nombre, id_facultad) VALUES (?,?)')->execute([$nombre, $fac]);
                flash('ok', 'Escuela registrada.'); break;
            case 'asignatura':
                $ancla = '#catalogos';
                $codigo = post_str('codigo_asignatura'); $nombre = post_str('nombre'); $depto = (int)post_str('id_departamento');
                $ciclo = (int)post_str('ciclo_malla'); $esc = (int)post_str('id_escuela');
                if (!preg_match('/^[A-Za-z0-9._-]{2,20}$/', $codigo) || mb_strlen($nombre) < 3 || !$depto) throw new RuntimeException('Código, nombre o departamento inválidos.');
                if ($ciclo && ($ciclo < 1 || $ciclo > 14 || !$esc)) throw new RuntimeException('Para ubicarla en un ciclo, elige también la escuela.');
                $conexion->beginTransaction();
                $conexion->prepare('INSERT INTO asignatura (codigo_asignatura, nombre, id_departamento) VALUES (?,?,?)')->execute([$codigo, $nombre, $depto]);
                if ($ciclo) $conexion->prepare('INSERT INTO malla_curricular (id_escuela, codigo_asignatura, ciclo_malla, orden_ciclo, creditos)
                    SELECT ?, ?, ?, COALESCE(MAX(orden_ciclo), 0) + 1, 0 FROM malla_curricular WHERE id_escuela = ? AND ciclo_malla = ?')->execute([$esc, $codigo, $ciclo, $esc, $ciclo]);
                $conexion->commit();
                flash('ok', 'Asignatura registrada.'); break;
            case 'seccion':
                $ancla = '#catalogos';
                $asig = post_str('codigo_asignatura'); $esc = (int)post_str('id_escuela'); $p = (int)post_str('id_periodo'); $et = mb_strtoupper(post_str('etiqueta'));
                if (!$asig || !$esc || !$p || $et === '' || mb_strlen($et) > 15) throw new RuntimeException('Completa los datos de la sección.');
                $conexion->prepare('INSERT INTO seccion (codigo_asignatura, id_escuela, id_periodo, etiqueta, tipo_curso, alumnos) VALUES (?,?,?,?,?,?)')->execute([$asig, $esc, $p, $et, leer_tipo_curso(post_str('tipo_curso')), leer_alumnos(post_str('alumnos'))]);
                $perDestino = $p;
                flash('ok', 'Sección registrada. Ya puedes asignarle un docente.'); break;
            case 'secciones':
                // Llegan solo los campos que cambiaron: así dos personas pueden completar la lista a la vez.
                $ancla = '#secciones'; $cambios = [];
                foreach (['tipo_curso' => 'leer_tipo_curso', 'alumnos' => 'leer_alumnos'] as $campo => $leer)
                    foreach (is_array($_POST[$campo] ?? null) ? $_POST[$campo] : [] as $id => $v) $cambios[] = [$campo, (int)$id, $leer(is_string($v) ? trim($v) : '')];
                $conexion->beginTransaction(); $tocadas = [];
                foreach ($cambios as [$campo, $id, $v]) {
                    $q = $conexion->prepare("UPDATE seccion SET $campo = ? WHERE id_seccion = ? AND id_periodo = ?"); $q->execute([$v, $id, $perDestino]);
                    if ($q->rowCount()) $tocadas[$id] = true;
                }
                $conexion->commit(); $n = count($tocadas);
                flash($n ? 'ok' : 'info', $n ? ($n === 1 ? '1 sección actualizada.' : $n . ' secciones actualizadas.') : 'No había cambios que guardar.'); break;
            case 'carga':
                $doc = post_str('codigo_docente'); $sec = (int)post_str('id_seccion'); $act = post_str('tipo_actividad'); $horas = leer_horas(post_str('horas_semanales'));
                if (!$doc || !$sec || !isset(TIPOS_ACTIVIDAD[$act])) throw new RuntimeException('Elige docente, sección y actividad.');
                $q = $conexion->prepare('INSERT INTO carga_horaria (codigo_docente, id_seccion, tipo_actividad, horas_semanales) SELECT ?,?,?,? FROM docente WHERE codigo_docente = ? AND activo = 1');
                $q->execute([$doc, $sec, $act, $horas, $doc]);
                if (!$q->rowCount()) throw new RuntimeException('Selecciona un docente activo.');
                flash('ok', 'Carga registrada como borrador.'); break;
            case 'horas':
                $q = $conexion->prepare('UPDATE carga_horaria SET horas_semanales = ? WHERE id_carga = ?');
                $q->execute([leer_horas(post_str('horas_semanales')), (int)post_str('id_carga')]);
                flash('ok', 'Horas actualizadas.'); break;
            case 'estado':
                $id = (int)post_str('id_carga'); $estado = post_str('estado');
                $c = info_carga($conexion, $id);
                if (!$c || !isset(ESTADOS_CARGA[$estado])) throw new RuntimeException('Estado inválido.');
                $conexion->beginTransaction();
                bloquear_periodo($conexion, (int)$c['id_periodo']);
                // Una carga anulada deja libres sus horas. Antes de reactivarla, se comprueba que nadie las ocupó.
                if ($c['estado'] === 'ANULADA' && $estado !== 'ANULADA') {
                    $q = $conexion->prepare('SELECT * FROM horario WHERE id_carga = ?'); $q->execute([$id]);
                    foreach ($q->fetchAll() as $h) {
                        $cr = buscar_cruces($conexion, (int)$c['id_periodo'], (int)$h['dia_semana'], $h['hora_inicio'], $h['hora_fin'], $c['codigo_docente'], (int)$c['id_seccion'], $h['id_aula'] !== null ? (int)$h['id_aula'] : null, (int)$h['id_horario']);
                        if ($cr) throw new RuntimeException('No se puede reactivar: sus horas ya están ocupadas. ' . DIAS_SEMANA[(int)$h['dia_semana']] . ': ' . $cr[0]['texto'] . '.');
                    }
                }
                $conexion->prepare('UPDATE carga_horaria SET estado = ? WHERE id_carga = ?')->execute([$estado, $id]);
                $conexion->commit();
                flash('ok', $c['asignatura'] . ' ' . $c['etiqueta'] . ': carga ' . mb_strtolower(ESTADOS_CARGA[$estado]) . '.'); break;
            case 'aprobar_todas':
                $q = $conexion->prepare('UPDATE carga_horaria c JOIN seccion s ON s.id_seccion = c.id_seccion SET c.estado = "APROBADA" WHERE s.id_periodo = ? AND c.estado = "BORRADOR"');
                $q->execute([$perDestino]);
                $n = $q->rowCount(); flash('ok', $n === 1 ? '1 carga aprobada.' : $n . ' cargas aprobadas.'); break;
            default: throw new RuntimeException('Acción desconocida.');
        }
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        if ($e instanceof PDOException) error_log('UNT carga: ' . $e->getMessage());
        flash('error', $e instanceof PDOException ? ($e->getCode() === '23000' ? 'Ya existe ese registro o hay una referencia inválida.' : 'No se pudo guardar. Revisa la información.') : $e->getMessage());
    }
    redireccion('carga.php' . ($perDestino ? '?periodo=' . $perDestino : '') . $ancla);
}

$periodos = $conexion->query('SELECT * FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$per = periodo_elegido($periodos);
$facultades = $conexion->query('SELECT * FROM facultad ORDER BY nombre')->fetchAll();
$escuelas = $conexion->query('SELECT * FROM escuela ORDER BY nombre')->fetchAll();
$depts = $conexion->query('SELECT * FROM departamento ORDER BY nombre')->fetchAll();
$asigs = $conexion->query('SELECT * FROM asignatura ORDER BY nombre')->fetchAll();
$q = $conexion->prepare('SELECT s.id_seccion, s.etiqueta, s.tipo_curso, s.alumnos, a.nombre AS asignatura, m.ciclo_malla FROM seccion s JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura
    LEFT JOIN malla_curricular m ON m.id_escuela = s.id_escuela AND m.codigo_asignatura = s.codigo_asignatura WHERE s.id_periodo = ? ORDER BY m.ciclo_malla IS NULL, m.ciclo_malla, a.nombre, s.etiqueta');
$q->execute([$per]); $secciones = [];
foreach ($q as $s) $secciones[$s['ciclo_malla'] ? 'Ciclo ' . romano((int)$s['ciclo_malla']) : 'Sin ciclo'][] = $s;
$sinDatos = count(array_filter(array_merge(...array_values($secciones ?: [[]])), static fn($s) => $s['tipo_curso'] === null || $s['alumnos'] === null));
$sinTipo = in_array(null, array_column(array_merge(...array_values($secciones ?: [[]])), 'tipo_curso'), true);
$docs = $conexion->query('SELECT codigo_docente, CONCAT_WS(" ", apellido_paterno, apellido_materno, nombres) AS nombre FROM docente WHERE activo = 1 ORDER BY nombre')->fetchAll();
$cargas = cargas_periodo($conexion, $per);
$q = $conexion->prepare('SELECT ch.id_carga AS id, CONCAT_WS(" ", d.apellido_paterno, d.apellido_materno, d.nombres) AS docente, d.codigo_docente, a.nombre AS asignatura, s.etiqueta AS seccion, ch.tipo_actividad AS tipo,
    ch.horas_semanales AS horas, m.ciclo_malla AS ciclo, ch.estado FROM carga_horaria ch JOIN docente d ON d.codigo_docente = ch.codigo_docente JOIN seccion s ON s.id_seccion = ch.id_seccion
    JOIN asignatura a ON a.codigo_asignatura = s.codigo_asignatura LEFT JOIN malla_curricular m ON m.id_escuela = s.id_escuela AND m.codigo_asignatura = s.codigo_asignatura WHERE s.id_periodo = ? AND ch.estado = "ANULADA" ORDER BY a.nombre');
$q->execute([$per]);
$vistas = array_column($cargas, 'id', 'id');
foreach ($q as $a) if (!isset($vistas[(int)$a['id']])) $cargas[] = ['horas' => (float)$a['horas'], 'ciclo' => (int)$a['ciclo'], 'programadas' => 0.0, 'avance' => 'ANULADA'] + $a;
$vivas = array_filter($cargas, static fn($c) => $c['estado'] !== 'ANULADA');
$borradores = count(array_filter($vivas, static fn($c) => $c['estado'] === 'BORRADOR'));
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '"><input type="hidden" name="periodo_vista" value="' . $per . '">';
$num = static fn(float $h) => rtrim(rtrim(number_format($h, 1), '0'), '.');

pagina_inicio('Carga', 'carga');
banda('Carga horaria', $vivas ? '<strong>' . $num(array_sum(array_column($vivas, 'horas'))) . ' horas</strong> repartidas entre ' . count(array_unique(array_column($vivas, 'codigo_docente'))) . ' docentes. '
    . ($borradores ? $borradores . ($borradores === 1 ? ' carga sigue' : ' cargas siguen') . ' en borrador.' : 'Todas las cargas están aprobadas.') : 'Asigna qué docente dicta cada sección y cuántas horas.',
    selector_periodo($periodos, $per) . '<a class="btn" href="#catalogos">Períodos, asignaturas y secciones</a>');
?>
<section class="hoja"><div class="hoja-cab"><div><h2>Asignar docente</h2><p class="nota">Se guarda como borrador hasta que la apruebes.</p></div></div>
<?php if (!$secciones): ?><p>Este período aún no tiene secciones. <a href="#catalogos">Crea la primera sección</a> para poder asignarle un docente.</p><?php else: ?>
<form method="post" class="campos campos-carga"><?=$csrf?><input type="hidden" name="accion" value="carga">
  <label>Docente<select name="codigo_docente" required><option value="">Elige un docente</option><?php foreach ($docs as $v): ?><option value="<?=e($v['codigo_docente'])?>"><?=e($v['nombre'])?></option><?php endforeach; ?></select></label>
  <label>Sección<select name="id_seccion" required><option value="">Elige una sección</option><?php foreach ($secciones as $g => $l): ?><optgroup label="<?=e($g)?>"><?php foreach ($l as $v): ?><option value="<?=e($v['id_seccion'])?>"><?=e($v['asignatura'] . ', ' . $v['etiqueta'])?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
  <label>Actividad<select name="tipo_actividad"><?php foreach (TIPOS_ACTIVIDAD as $k => $n): ?><option value="<?=$k?>"><?=$n?></option><?php endforeach; ?></select></label>
  <label>Horas por semana<input type="number" name="horas_semanales" min="0.5" max="99" step="0.5" value="2" required></label>
  <button class="btn principal">Asignar carga</button></form><?php endif; ?></section>

<section class="hoja"><div class="hoja-cab"><div><h2>Cargas del período</h2><p class="nota" id="cuenta" aria-live="polite"></p></div>
<?php if ($borradores): ?><form method="post" data-confirmar="Aprobar borradores" data-detalle="Se aprobarán <?=$borradores?> cargas de este período. Las aprobadas cuentan en los reportes." data-boton="Aprobar <?=$borradores?>"><?=$csrf?><input type="hidden" name="accion" value="aprobar_todas"><button class="btn">Aprobar borradores</button></form><?php endif; ?></div>
<div class="filtros">
  <label class="busca">Buscar<input type="search" id="fTexto" placeholder="Asignatura, docente o sección" autocomplete="off"></label>
  <label>Estado<select id="fEstado"><option value="">Todos</option><?php foreach (ESTADOS_CARGA as $k => $n): ?><option value="<?=$k?>"><?=$n?></option><?php endforeach; ?></select></label>
  <label>Horario<select id="fAvance"><option value="">Todos</option><?php foreach (ESTADOS_PROGRAMACION as $k => $n): ?><option value="<?=$k?>"><?=$n?></option><?php endforeach; ?></select></label>
</div>
<div class="tabla-caja"><table id="tCargas"><thead><tr><th>Asignatura</th><th>Docente</th><th>Actividad</th><th class="der">Horas</th><th>Horario</th><th>Estado</th></tr></thead><tbody>
<?php if (!$cargas): ?><tr><td colspan="6" class="vacio-tabla">Todavía no hay cargas en este período.</td></tr><?php endif; ?>
<?php foreach ($cargas as $c): $anulada = $c['estado'] === 'ANULADA'; $grupo = ($c['ciclo'] ? 'Ciclo ' . romano($c['ciclo']) . ', sección ' : 'Sección ') . $c['seccion']; ?>
<tr data-texto="<?=e($c['asignatura'] . ' ' . $c['docente'] . ' ' . $grupo . ' ' . $c['codigo_docente'])?>" data-estado="<?=$c['estado']?>" data-avance="<?=$c['avance']?>"<?=$anulada ? ' class="fila-archivada"' : ''?>>
  <td><strong><?=e($c['asignatura'])?></strong><span class="sub"><?=e($grupo)?></span></td><td><?=e($c['docente'])?></td>
  <td><span class="tipo <?=strtolower($c['tipo'])?>"><?=e(TIPOS_ACTIVIDAD[$c['tipo']])?></span></td>
  <td class="der"><button class="enlace num" type="button" data-horas="<?=$c['id']?>" data-valor="<?=$c['horas']?>" data-nombre="<?=e($c['asignatura'] . ' ' . $c['seccion'])?>" aria-label="Cambiar horas, <?=e($c['asignatura'])?>, <?=e(formato_horas((float)$c['horas']))?>"><?=e(formato_horas((float)$c['horas']))?></button></td>
  <td><?php if ($anulada): ?><span class="nota">No cuenta</span><?php else: ?><a class="estado <?=['SIN_HORARIO' => 'vacio', 'PARCIAL' => 'medio', 'COMPLETA' => 'bien', 'EXCEDIDA' => 'mal'][$c['avance']]?>" href="horarios.php?carga=<?=$c['id']?>"><?=e($c['avance'] === 'COMPLETA' || $c['avance'] === 'SIN_HORARIO' ? ESTADOS_PROGRAMACION[$c['avance']] : formato_horas($c['programadas']) . ' de ' . formato_horas($c['horas']))?></a><?php endif; ?></td>
  <td><form method="post"><?=$csrf?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id_carga" value="<?=$c['id']?>">
    <select class="corto" name="estado" data-enviar aria-label="Estado de <?=e($c['asignatura'] . ' ' . $c['seccion'])?>"><?php foreach (ESTADOS_CARGA as $k => $n): ?><option value="<?=$k?>"<?=$c['estado'] === $k ? ' selected' : ''?>><?=$n?></option><?php endforeach; ?></select><noscript><button class="btn chico">Guardar</button></noscript></form></td></tr>
<?php endforeach; ?><tr id="sinFilas" hidden><td colspan="6" class="vacio-tabla">Ninguna carga coincide con estos filtros.</td></tr></tbody></table></div></section>

<?php if ($secciones): ?><section class="hoja" id="secciones"><div class="hoja-cab"><div><h2>Secciones del período</h2><p class="nota">El tipo de curso y los alumnos salen en la declaración de cada docente. <?=$sinDatos ? 'Falta completar ' . ($sinDatos === 1 ? '1 sección.' : $sinDatos . ' secciones.') : 'Todas están completas.'?></p></div></div>
<div class="filtros"><label class="busca">Buscar<input type="search" id="sTexto" placeholder="Asignatura o sección" autocomplete="off"></label><?php if ($sinDatos): ?><label class="marcar"><input type="checkbox" id="sFaltan">Solo las que faltan</label><?php endif; if ($sinTipo): ?><button class="btn" type="button" id="sObligatorio" title="Pone Obligatorio, o Repetición en la sección R. Nada se guarda hasta que lo confirmes.">Completar los tipos que faltan</button><?php endif; ?></div>
<form method="post" id="formSecciones"><?=$csrf?><input type="hidden" name="accion" value="secciones">
<div class="tabla-caja"><table id="tSecciones"><thead><tr><th>Asignatura</th><th>Sección</th><th>Tipo de curso</th><th>Alumnos</th></tr></thead><tbody>
<?php foreach ($secciones as $g => $l): ?><tr class="fila-grupo" data-grupo="<?=e($g)?>"><td colspan="4"><?=e($g)?></td></tr>
<?php foreach ($l as $s): $id = (int)$s['id_seccion']; $quien = $s['asignatura'] . ', sección ' . $s['etiqueta']; $al = $s['alumnos']; ?>
<tr data-de="<?=e($g)?>" data-texto="<?=e($s['asignatura'] . ' ' . $s['etiqueta'] . ' ' . $g)?>"<?=$s['tipo_curso'] === null || $al === null ? ' data-falta' : ''?>><td><strong><?=e($s['asignatura'])?></strong></td><td><?=e($s['etiqueta'])?></td>
<td><select class="corto" name="tipo_curso[<?=$id?>]" aria-label="Tipo de curso, <?=e($quien)?>"><option value="">Sin definir</option><?php foreach (TIPOS_CURSO as $k => $n): ?><option value="<?=$k?>"<?=$s['tipo_curso'] === $k ? ' selected' : ''?>><?=$n?></option><?php endforeach; ?></select></td>
<td><input class="corto" type="number" name="alumnos[<?=$id?>]" min="0" max="999" value="<?=e($al)?>" aria-label="Alumnos, <?=e($quien)?>"><?php if ($al !== null && ((int)$al < ALUMNOS_MIN || (int)$al > ALUMNOS_MAX)): ?><span class="sub"><?=(int)$al < ALUMNOS_MIN ? 'El mínimo es ' . ALUMNOS_MIN : 'El máximo es ' . ALUMNOS_MAX?></span><?php endif; ?></td></tr>
<?php endforeach; endforeach; ?><tr id="sSin" hidden><td colspan="4" class="vacio-tabla">Ninguna sección coincide.</td></tr></tbody></table></div>
<div class="fija acciones"><button class="btn principal">Guardar secciones</button><span class="nota" id="sCambios" aria-live="polite"></span></div></form></section><?php endif; ?>

<section class="hoja" id="catalogos"><div class="hoja-cab"><div><h2>Períodos, asignaturas y secciones</h2><p class="nota">Lo que necesitas registrar antes de asignar docentes.</p></div></div>
<div class="dos catalogos">
  <form method="post" class="pila"><?=$csrf?><input type="hidden" name="accion" value="seccion"><h3>Nueva sección</h3>
    <label>Asignatura<select name="codigo_asignatura" required><option value="">Elige una asignatura</option><?php foreach ($asigs as $v): ?><option value="<?=e($v['codigo_asignatura'])?>"><?=e($v['nombre'])?></option><?php endforeach; ?></select></label>
    <label>Escuela<select name="id_escuela" required><?php foreach ($escuelas as $v): ?><option value="<?=e($v['id_escuela'])?>"><?=e($v['nombre'])?></option><?php endforeach; ?></select></label>
    <div class="campos"><label>Período<select name="id_periodo" required><?php foreach ($periodos as $v): ?><option value="<?=e($v['id_periodo'])?>"<?=$per === (int)$v['id_periodo'] ? ' selected' : ''?>><?=e(nombre_periodo($v))?></option><?php endforeach; ?></select></label><label>Sección<input name="etiqueta" placeholder="A, B, L1" maxlength="15" required></label>
    <label>Tipo de curso<select name="tipo_curso"><option value="">Sin definir</option><?php foreach (TIPOS_CURSO as $k => $n): ?><option value="<?=$k?>"><?=$n?></option><?php endforeach; ?></select></label><label>Alumnos<input type="number" name="alumnos" min="0" max="999"></label></div>
    <button class="btn">Agregar sección</button></form>
  <form method="post" class="pila"><?=$csrf?><input type="hidden" name="accion" value="asignatura"><h3>Nueva asignatura</h3>
    <div class="campos"><label>Código<input name="codigo_asignatura" maxlength="20" required></label><label>Nombre<input name="nombre" maxlength="160" required></label></div>
    <label>Departamento responsable<select name="id_departamento" required><option value="">Elige un departamento</option><?php foreach ($depts as $v): ?><option value="<?=e($v['id_departamento'])?>"><?=e(nombre_departamento($v['nombre']))?></option><?php endforeach; ?></select></label>
    <div class="campos"><label>Ciclo de la malla<select name="ciclo_malla"><option value="">Sin ciclo</option><?php for ($i = 1; $i <= 10; $i++): ?><option value="<?=$i?>"><?=romano($i)?></option><?php endfor; ?></select></label><label>Escuela<select name="id_escuela"><?php foreach ($escuelas as $v): ?><option value="<?=e($v['id_escuela'])?>"><?=e($v['nombre'])?></option><?php endforeach; ?></select></label></div>
    <button class="btn">Agregar asignatura</button></form>
  <form method="post" class="pila"><?=$csrf?><input type="hidden" name="accion" value="periodo"><h3>Nuevo período</h3>
    <div class="campos"><label>Año<input name="anio" type="number" min="2020" max="2100" value="<?=date('Y')?>" required></label><label>Ciclo<select name="ciclo"><option value="1">I</option><option value="2">II</option><option value="3">Verano</option></select></label>
    <label>Inicio<input type="date" name="fecha_inicio" required></label><label>Fin<input type="date" name="fecha_fin" required></label></div><button class="btn">Agregar período</button></form>
  <form method="post" class="pila"><?=$csrf?><input type="hidden" name="accion" value="escuela"><h3>Nueva escuela</h3>
    <label>Nombre<input name="nombre" maxlength="160" required></label>
    <label>Facultad<select name="id_facultad" required><option value="">Elige una facultad</option><?php foreach ($facultades as $v): ?><option value="<?=e($v['id_facultad'])?>"><?=e($v['nombre'])?></option><?php endforeach; ?></select></label><button class="btn">Agregar escuela</button></form>
</div></section>
<dialog id="dlgHoras" class="angosto" aria-labelledby="tHoras"><div class="dialogo-cab"><div><h2 id="tHoras">Cambiar horas</h2><p id="nHoras"></p></div><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
  <form class="dialogo-cuerpo" method="post"><?=$csrf?><input type="hidden" name="accion" value="horas"><input type="hidden" name="id_carga"><label>Horas por semana<input type="number" name="horas_semanales" min="0.5" max="99" step="0.5" required></label>
  <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal">Guardar horas</button></div></form></dialog>
<?php pagina_fin('carga.js');
