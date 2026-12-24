<?php
declare(strict_types=1);
require_once __DIR__.'/funciones.php'; autenticar();
require_once __DIR__.'/conexion.php'; solo_personal();
require_once __DIR__.'/plantilla.php';
require_once __DIR__.'/lib/esquema.php';
require_once __DIR__.'/lib/horarios.php';

// Plantilla de ejemplo (CSV separado por punto y coma, abre directo en Excel)
if (isset($_GET['plantilla'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="plantilla_horarios_unt.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['codigo_docente','codigo_asignatura','seccion','tipo_actividad','dia','hora_inicio','hora_fin','aula'], ';', '"', '');
    fputcsv($o, ['1001','14070.','A','LABORATORIO','Lunes','08:00','10:00','LAB A'], ';', '"', '');
    fclose($o); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destino = 'importar.php';
    try {
        validar_csrf(post_str('csrf'));
        $accion = post_str('accion');
        if ($accion === 'subir') {
            $periodo = (int)post_str('id_periodo'); $escuela = (int)post_str('id_escuela');
            $q = $conexion->prepare('SELECT (SELECT COUNT(*) FROM periodo_academico WHERE id_periodo=?) + (SELECT COUNT(*) FROM escuela WHERE id_escuela=?)');
            $q->execute([$periodo, $escuela]);
            if ((int)$q->fetchColumn() !== 2) throw new RuntimeException('Elige un período y una escuela válidos.');
            $f = $_FILES['archivo'] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE ? 'El archivo supera 2 MB.' : 'Selecciona un archivo.');
            }
            if ($f['size'] > IMPORT_MAX_BYTES) throw new RuntimeException('El archivo supera 2 MB.');
            $nombre = mb_substr(basename((string)$f['name']), 0, 255);
            $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            $filas = filas_desde_tabla(leer_tabla_archivo((string)$f['tmp_name'], $ext));
            $opc = ['crear_secciones' => isset($_POST['crear_secciones']), 'crear_cargas' => isset($_POST['crear_cargas']), 'crear_aulas' => isset($_POST['crear_aulas'])];
            $analisis = analizar_filas($conexion, $periodo, $escuela, $filas, $opc);
            $errores = count(array_filter($analisis, static fn($r) => $r['nivel'] === 'ERROR'));

            $conexion->beginTransaction();
            $q = $conexion->prepare('INSERT INTO importacion_horario (id_escuela, id_periodo, nombre_archivo, extension_archivo, id_usuario, estado, filas_total, opciones, observaciones) VALUES (?,?,?,?,(SELECT id_usuario FROM usuario_sistema WHERE id_usuario = ?),?,?,?,?)');
            $q->execute([$escuela, $periodo, $nombre, $ext === 'xlsx' ? 'XLSX' : 'CSV', (int)$_SESSION['user_id'],
                $errores ? 'CON_ERRORES' : 'VALIDADA', count($analisis), json_encode($opc),
                $errores ? $errores . ($errores === 1 ? ' fila con errores' : ' filas con errores') . ' en la validación inicial.' : 'Todas las filas pasaron la validación inicial.']);
            $id = (int)$conexion->lastInsertId();
            $ins = $conexion->prepare('INSERT INTO detalle_importacion_horario (id_importacion, numero_fila, codigo_docente_archivo, codigo_asignatura_archivo, seccion_archivo, tipo_actividad_archivo,
                dia_archivo, inicio_archivo, fin_archivo, aula_archivo, estado, nivel, mensaje_validacion, id_seccion_resuelta, id_carga_resuelta, id_aula_resuelta, dia_resuelto, hora_inicio_resuelta, hora_fin_resuelta)
                VALUES (?,?,?,?,?,?,?,?,?,?,"PENDIENTE",?,?,?,?,?,?,?,?)');
            foreach ($analisis as $r) {
                $ins->execute([$id, $r['numero_fila'], valor_archivo($r['docente']), valor_archivo($r['asignatura']), valor_archivo($r['seccion'], false, 20),
                    valor_archivo($r['tipo'], false, 20), valor_archivo($r['dia'], false, 20), valor_archivo($r['inicio'], true, 20), valor_archivo($r['fin'], true, 20),
                    valor_archivo($r['aula']), $r['nivel'], mb_substr($r['mensajes'], 0, 600), $r['id_seccion'], $r['id_carga'], $r['id_aula'],
                    $r['dia_resuelto'], $r['hora_inicio'], $r['hora_fin']]);
            }
            $conexion->commit();
            $destino = 'importar.php?id=' . $id;
        } elseif ($accion === 'asignar') {
            $id = (int)post_str('id_importacion');
            $elegidas = array_map('intval', (array)($_POST['filas'] ?? []));
            if (!$elegidas) throw new RuntimeException('Selecciona al menos una fila para asignar.');
            asignar_importacion($conexion, $id, $elegidas);
            $destino = 'importar.php?id=' . $id;
        } elseif ($accion === 'descartar') {
            $id = (int)post_str('id_importacion');
            $conexion->beginTransaction();
            $q = $conexion->prepare('UPDATE importacion_horario SET estado = "PROCESADA", filas_aceptadas = 0, fecha_proceso = NOW(), observaciones = "Descartada sin asignar." WHERE id_importacion = ? AND estado <> "PROCESADA"');
            $q->execute([$id]);
            if (!$q->rowCount()) throw new RuntimeException('La importación ya estaba procesada.');
            $conexion->prepare('UPDATE detalle_importacion_horario SET estado = "RECHAZADA" WHERE id_importacion = ? AND estado = "PENDIENTE"')->execute([$id]);
            $conexion->commit();
            flash('ok', 'Importación descartada. No se guardó ningún horario.');
            $destino = 'importar.php';
        } else {
            throw new RuntimeException('Acción inválida.');
        }
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        if ($e instanceof PDOException) error_log('UNT importar: ' . $e->getMessage());
        flash('error', $e instanceof PDOException ? 'No se pudo guardar la importación. Inténtalo otra vez.' : $e->getMessage());
        if (isset($id) && ($accion ?? '') !== 'subir') $destino = 'importar.php?id=' . (int)$id;
    }
    redireccion($destino);
}

$xlsx = class_exists('ZipArchive');
if (migraciones_pendientes($conexion)) { pagina_inicio('Importar', 'importar'); banda('Importar horarios'); exigir_esquema($conexion); }
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
$periodos = $conexion->query('SELECT id_periodo, anio, ciclo FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
$escuelas = $conexion->query('SELECT id_escuela, nombre FROM escuela ORDER BY nombre')->fetchAll();
$idImp = (int)($_GET['id'] ?? 0);
$imp = null;
if ($idImp) {
    $q = $conexion->prepare('SELECT i.*, e.nombre AS escuela, p.anio, p.ciclo, u.nombre AS usuario FROM importacion_horario i JOIN escuela e ON e.id_escuela = i.id_escuela
                             LEFT JOIN periodo_academico p ON p.id_periodo = i.id_periodo LEFT JOIN usuario_sistema u ON u.id_usuario = i.id_usuario WHERE i.id_importacion = ?');
    $q->execute([$idImp]); $imp = $q->fetch() ?: null;
}
$pasos = static function (int $actual): string {
    $h = '<ol class="pasos" aria-label="Pasos de la importación">';
    foreach (['Subir archivo', 'Revisar', 'Asignar'] as $i => $t) $h .= '<li' . ($i + 1 === $actual ? ' aria-current="step"' : '') . '>' . $t . '</li>';
    return $h . '</ol>';
};
pagina_inicio('Importar', 'importar');

if (!$imp): /* ------------------------- SUBIR ARCHIVO ------------------------- */
$recientes = $conexion->query('SELECT i.id_importacion, i.nombre_archivo, i.fecha_importacion, i.estado, i.filas_total, i.filas_aceptadas, p.anio, p.ciclo
                               FROM importacion_horario i LEFT JOIN periodo_academico p ON p.id_periodo = i.id_periodo ORDER BY i.id_importacion DESC LIMIT 15')->fetchAll();
$perGet = periodo_elegido($periodos);
banda('Importar horarios', 'Sube el archivo, revisa los cruces en la grilla y asigna solo las filas que elijas.', '<a class="btn" href="importar.php?plantilla=1">' . icono('bajar') . 'Descargar plantilla</a>', $pasos(1));
?>
<div class="dos">
  <section class="hoja"><h2 style="margin-bottom:1.1rem">Archivo</h2>
  <?php if (!$periodos || !$escuelas): ?><p>Antes de importar, registra el período y la escuela en <a href="carga.php#catalogos">Carga</a>.</p><?php else: ?>
    <form method="post" enctype="multipart/form-data" class="pila"><?=$csrf?><input type="hidden" name="accion" value="subir"><input type="hidden" name="MAX_FILE_SIZE" value="<?=IMPORT_MAX_BYTES?>">
      <label>Archivo <?=$xlsx ? 'Excel o CSV' : 'CSV'?><input type="file" name="archivo" accept="<?=$xlsx ? '.xlsx,.csv' : '.csv'?>" required></label>
      <p class="nota" style="margin-top:-.5rem">Hasta 2 MB y <?=IMPORT_MAX_FILAS?> filas.<?php if (!$xlsx): ?> Este servidor no lee .xlsx porque PHP tiene desactivada la extensión zip. En Excel, guarda el archivo como “CSV UTF-8”.<?php endif; ?></p>
      <div class="campos"><label>Período<select name="id_periodo" required><?php foreach ($periodos as $p): ?><option value="<?=e($p['id_periodo'])?>"<?=$perGet === (int)$p['id_periodo'] ? ' selected' : ''?>><?=e(nombre_periodo($p))?></option><?php endforeach; ?></select></label>
      <label>Escuela<select name="id_escuela" required><?php foreach ($escuelas as $es): ?><option value="<?=e($es['id_escuela'])?>"><?=e($es['nombre'])?></option><?php endforeach; ?></select></label></div>
      <fieldset><legend>Si falta algo en el sistema</legend>
        <label class="marcar"><input type="checkbox" name="crear_secciones" checked>Crear las secciones que no existan</label>
        <label class="marcar"><input type="checkbox" name="crear_cargas" checked>Crear la carga del docente, como borrador</label>
        <label class="marcar"><input type="checkbox" name="crear_aulas">Registrar las aulas nuevas</label></fieldset>
      <button class="btn principal"><?=icono('subir')?>Revisar archivo</button>
      <p class="nota">Nada entra al horario hasta que confirmes la asignación.</p></form><?php endif; ?></section>
  <section class="hoja"><h2>Columnas del archivo</h2><p class="nota" style="margin:.4rem 0 1rem">La primera fila lleva los encabezados. El archivo que exporta Horarios ya tiene este formato.</p>
    <div class="tabla-caja"><table><thead><tr><th>Columna</th><th>Ejemplo</th></tr></thead><tbody>
      <?php foreach ([['codigo_docente', '1001'], ['codigo_asignatura', '14070.'], ['seccion', 'A'], ['tipo_actividad', 'Teoría, Práctica o Laboratorio'], ['dia', 'Lunes, o un número del 1 al 7'], ['hora_inicio', '08:00, o 8:00 am'], ['hora_fin', '10:00'], ['aula', 'LAB A (opcional)']] as [$k, $v]): ?><tr><td><strong><?=$k?></strong></td><td><?=$v?></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
</div>
<section class="hoja"><h2 style="margin-bottom:1.1rem">Importaciones recientes</h2><div class="tabla-caja"><table><thead><tr><th>Archivo</th><th>Período</th><th>Fecha</th><th class="der">Asignadas</th><th>Estado</th><th></th></tr></thead><tbody>
<?php if (!$recientes): ?><tr><td colspan="6" class="vacio-tabla">Todavía no hay importaciones.</td></tr><?php endif; ?>
<?php foreach ($recientes as $r): $lista = $r['estado'] === 'PROCESADA'; ?><tr><td><strong><?=e($r['nombre_archivo'])?></strong></td><td><?=e($r['anio'] ? nombre_periodo($r) : 'Sin período')?></td><td class="num"><?=e(date('d/m/Y H:i', strtotime($r['fecha_importacion'])))?></td><td class="der num"><?=$lista ? e($r['filas_aceptadas'] . ' de ' . $r['filas_total']) : e($r['filas_total'] . ' filas')?></td>
<td><span class="estado <?=$lista ? 'bien' : 'medio'?>"><?=$lista ? 'Procesada' : ($r['estado'] === 'CON_ERRORES' ? 'Por asignar, con errores' : 'Por asignar')?></span></td><td class="der"><a href="importar.php?id=<?=e($r['id_importacion'])?>"><?=$lista ? 'Ver resultado' : 'Continuar'?></a></td></tr><?php endforeach; ?>
</tbody></table></div></section>

<?php else: /* ------------------------- REVISAR Y ASIGNAR ------------------------- */
$procesada = $imp['estado'] === 'PROCESADA';
$q = $conexion->prepare('SELECT * FROM detalle_importacion_horario WHERE id_importacion = ? ORDER BY numero_fila'); $q->execute([$idImp]);
$detalle = $q->fetchAll();
$porFila = [];
foreach ($detalle as $d) $porFila[(int)$d['numero_fila']] = $d;
if ($procesada) {
    // Resultado final guardado
    $nomDoc = $conexion->query('SELECT codigo_docente, CONCAT_WS(" ", apellido_paterno, apellido_materno, nombres) FROM docente')->fetchAll(PDO::FETCH_KEY_PAIR);
    $nomAsig = $conexion->query('SELECT codigo_asignatura, nombre FROM asignatura')->fetchAll(PDO::FETCH_KEY_PAIR);
    $nomDoc = array_change_key_case($nomDoc, CASE_UPPER); $nomAsig = array_change_key_case($nomAsig, CASE_UPPER);
    $filasVista = array_map(static fn($d) => [
        'id_detalle' => (int)$d['id_detalle'], 'numero_fila' => (int)$d['numero_fila'], 'codigo_docente' => $d['codigo_docente_archivo'],
        'docente_nombre' => $nomDoc[strtoupper((string)$d['codigo_docente_archivo'])] ?? null, 'codigo_asignatura' => $d['codigo_asignatura_archivo'], 'asignatura_nombre' => $nomAsig[strtoupper((string)$d['codigo_asignatura_archivo'])] ?? null, 'etiqueta' => $d['seccion_archivo'],
        'tipo_actividad' => parse_tipo($d['tipo_actividad_archivo']), 'dia_resuelto' => $d['dia_resuelto'] !== null ? (int)$d['dia_resuelto'] : parse_dia($d['dia_archivo']),
        'hora_inicio' => $d['hora_inicio_resuelta'] ?? parse_hora($d['inicio_archivo']), 'hora_fin' => $d['hora_fin_resuelta'] ?? parse_hora($d['fin_archivo']),
        'codigo_aula' => $d['aula_archivo'], 'nivel' => $d['estado'] === 'ACEPTADA' ? 'OK' : 'ERROR', 'estado' => $d['estado'], 'mensajes' => $d['mensaje_validacion'],
    ], $detalle);
    unset($nomDoc, $nomAsig);
} else {
    // Vista previa viva: se vuelve a validar con el estado actual de la base
    $filas = array_map(static fn($d) => ['numero_fila'=>(int)$d['numero_fila'], 'docente'=>$d['codigo_docente_archivo'], 'asignatura'=>$d['codigo_asignatura_archivo'],
        'seccion'=>$d['seccion_archivo'], 'tipo'=>$d['tipo_actividad_archivo'], 'dia'=>$d['dia_archivo'], 'inicio'=>$d['inicio_archivo'], 'fin'=>$d['fin_archivo'], 'aula'=>$d['aula_archivo']], $detalle);
    $filasVista = analizar_filas($conexion, (int)$imp['id_periodo'], (int)$imp['id_escuela'], $filas, json_decode((string)$imp['opciones'], true) ?: []);
    foreach ($filasVista as &$fv) { $fv['id_detalle'] = (int)$porFila[$fv['numero_fila']]['id_detalle']; $fv['estado'] = 'PENDIENTE'; }
    unset($fv);
}
$cuenta = ['OK' => 0, 'ADVERTENCIA' => 0, 'ERROR' => 0];
foreach ($filasVista as $fv) $cuenta[$fv['nivel']]++;
$validas = $cuenta['OK'] + $cuenta['ADVERTENCIA'];

// Clases que ya existen en el período (atenuadas) y filas del archivo, en el formato de la grilla.
$eventos = [];
foreach (eventos_periodo($conexion, (int)$imp['id_periodo']) as $ev) {
    $eventos[] = ['id' => 'h' . $ev['id'], 'marca' => 'tenue'] + $ev;
}
if ($procesada) { // las clases de esta misma importación se muestran como filas, no dos veces
    $q = $conexion->prepare('SELECT id_horario FROM horario WHERE id_importacion = ?'); $q->execute([$idImp]);
    $propias = array_flip(array_map(static fn($i) => 'h' . $i, $q->fetchAll(PDO::FETCH_COLUMN)));
    $eventos = array_values(array_filter($eventos, static fn($ev) => !isset($propias[$ev['id']])));
}
$docentesFiltro = [];
foreach ($filasVista as $fv) {
    $clave = mb_strtoupper((string)$fv['codigo_docente']);
    $docentesFiltro[$clave] = $fv['docente_nombre'] ?? $fv['codigo_docente'];
    if (!$fv['dia_resuelto'] || !$fv['hora_inicio'] || !$fv['hora_fin'] || $fv['hora_fin'] <= $fv['hora_inicio']) continue;
    $doc = (string)($fv['docente_nombre'] ?? $fv['codigo_docente']);
    $eventos[] = ['id' => 'f' . $fv['numero_fila'], 'fila' => $fv['numero_fila'], 'dia' => $fv['dia_resuelto'], 'inicio' => hora_corta($fv['hora_inicio']), 'fin' => hora_corta($fv['hora_fin']),
        'asignatura' => $fv['asignatura_nombre'] ?? $fv['codigo_asignatura'], 'seccion' => $fv['etiqueta'], 'ciclo' => 0, 'tipo' => $fv['tipo_actividad'], 'docente' => $doc,
        'docente_corto' => explode(' ', $doc)[0], 'codigo_docente' => $clave, 'aula' => $fv['codigo_aula'] ?: null, 'marca' => $fv['nivel'] === 'ERROR' ? 'cruce' : ($procesada ? '' : 'previa')];
}
asort($docentesFiltro);
$errores = $cuenta['ERROR']; $n = count($filasVista);
if ($procesada) {
    $ok = (int)$imp['filas_aceptadas'];
    $h1 = $ok ? '<em>' . $ok . '</em> ' . ($ok === 1 ? 'clase asignada' : 'clases asignadas') : 'No se asignó ninguna clase';
    $bajada = e($imp['nombre_archivo']) . ', ' . ($n - $ok ? ($n - $ok) . ' de ' . $n . ' filas rechazadas.' : 'todas las filas entraron al horario.');
} else {
    $h1 = $validas ? '<em>' . $validas . '</em> ' . ($validas === 1 ? 'fila lista' : 'filas listas') . ' para asignar' : 'Ninguna fila se puede asignar';
    $bajada = e($imp['nombre_archivo']) . '. ' . ($errores ? $errores . ($errores === 1 ? ' fila tiene un error' : ' filas tienen errores') . ' y no se asignará' . ($errores === 1 ? '. ' : 'n. ') : 'Ninguna tiene errores. ')
        . ($cuenta['ADVERTENCIA'] ? $cuenta['ADVERTENCIA'] . ' con avisos.' : '');
}
banda($h1, $bajada, '<a class="btn" href="importar.php">Otra importación</a><a class="btn' . ($procesada ? ' principal' : '') . '" href="horarios.php?periodo=' . e($imp['id_periodo']) . '">Ir a Horarios</a>', $pasos($procesada ? 3 : 2));
?>
<section class="hoja">
  <div class="hoja-cab"><div><h2><?=$procesada ? 'Cómo quedó la semana' : 'Cómo quedaría la semana'?></h2><p class="nota">Haz clic en una clase del archivo para ver su fila.</p></div>
  <label>Docente<select id="fDocenteImp"><option value="">Todos los del archivo</option><?php foreach ($docentesFiltro as $k => $nom): ?><option value="<?=e($k)?>"><?=e($nom)?></option><?php endforeach; ?></select></label></div>
  <div id="grillaImport"></div>
  <div class="leyenda" style="margin-top:1rem"><?php if (!$procesada): ?><span><i class="prev"></i>Del archivo</span><?php else: ?><span><i></i>Asignada desde el archivo</span><?php endif; ?><span><i class="cruce"></i>Con error o cruce</span><span id="leyTenue"><i class="tenue"></i>Ya en el horario</span></div>
</section>
<form method="post" class="hoja" id="formAsignar"><?=$csrf?><input type="hidden" name="accion" value="asignar"><input type="hidden" name="id_importacion" value="<?=$idImp?>">
  <div class="hoja-cab"><div><h2>Filas del archivo</h2><p class="nota"><?=$procesada ? 'Resultado de cada fila.' : 'Desmarca las que no quieras asignar.'?></p></div>
  <?php if (!$procesada && $validas): ?><label class="marcar"><input type="checkbox" id="marcarTodas" checked>Todas las válidas</label><?php endif; ?></div>
  <div class="tabla-caja"><table><thead><tr><?php if (!$procesada): ?><th><span class="solo-lector">Asignar</span></th><?php endif; ?><th class="der">Fila</th><th>Asignatura</th><th>Docente</th><th>Día y hora</th><th>Aula</th><th>Resultado</th></tr></thead><tbody>
  <?php foreach ($filasVista as $fv): $niv = $procesada ? ($fv['estado'] === 'ACEPTADA' ? ['Asignada', 'bien'] : ['Rechazada', 'mal']) : ['OK' => ['Lista', 'bien'], 'ADVERTENCIA' => ['Con aviso', 'medio'], 'ERROR' => ['Error', 'mal']][$fv['nivel']]; ?>
  <tr data-fila="<?=e($fv['numero_fila'])?>"<?=$fv['nivel'] === 'ERROR' ? ' class="fila-error"' : ''?>>
    <?php if (!$procesada): ?><td><input type="checkbox" class="chk-fila" name="filas[]" value="<?=e($fv['id_detalle'])?>" aria-label="Asignar fila <?=e($fv['numero_fila'])?>" <?=$fv['nivel'] === 'ERROR' ? 'disabled' : 'checked'?>></td><?php endif; ?>
    <td class="der num"><?=e($fv['numero_fila'])?></td>
    <td><strong><?=e($fv['asignatura_nombre'] ?? $fv['codigo_asignatura'])?></strong><span class="sub">Sección <?=e($fv['etiqueta'])?>, <?=e($fv['tipo_actividad'] ? mb_strtolower(TIPOS_ACTIVIDAD[$fv['tipo_actividad']]) : 'actividad sin definir')?></span></td>
    <td><?=e($fv['docente_nombre'] ?? 'Código desconocido')?><span class="sub num"><?=e($fv['codigo_docente'])?></span></td>
    <td class="num"><?=e($fv['dia_resuelto'] ? DIAS_SEMANA[$fv['dia_resuelto']] : 'Día inválido')?><span class="sub"><?=e(($fv['hora_inicio'] ? hora_corta($fv['hora_inicio']) : '?') . ' a ' . ($fv['hora_fin'] ? hora_corta($fv['hora_fin']) : '?'))?></span></td>
    <td><?=e($fv['codigo_aula'] ?: 'Sin aula')?></td>
    <td><span class="estado <?=$niv[1]?>"><?=$niv[0]?></span><?php if ($fv['mensajes'] !== 'Lista para asignar.'): ?><span class="sub"><?=e($fv['mensajes'])?></span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php if (!$procesada): ?><div class="dialogo-pie fija"><button class="btn peligro" form="formDescartar">Descartar</button><button class="btn principal" id="btnAsignarImp"<?=$validas ? '' : ' disabled'?>>Asignar <?=$validas?> filas</button></div><?php endif; ?>
</form>
<?php if (!$procesada): ?><form method="post" id="formDescartar" data-confirmar="Descartar importación" data-detalle="No se guardará ninguna clase de este archivo." data-boton="Descartar" data-peligro><?=$csrf?><input type="hidden" name="accion" value="descartar"><input type="hidden" name="id_importacion" value="<?=$idImp?>"></form><?php endif; ?>
<script>window.UNT_IMPORT = <?=json_script($eventos)?>;</script>
<?php endif; pagina_fin(...($imp ? ['grilla.js', 'importar.js'] : []));
