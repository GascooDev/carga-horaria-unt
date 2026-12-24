<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php'; solo_personal();
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Docentes', 'docentes'); banda('Docentes'); exigir_esquema($conexion); }

$depts = $conexion->query('SELECT d.id_departamento, d.nombre, f.nombre AS facultad FROM departamento d JOIN facultad f ON f.id_facultad = d.id_facultad ORDER BY f.nombre, d.nombre')->fetchAll();
$cats = $conexion->query('SELECT codigo_categoria, nombre FROM categoria_docente ORDER BY nombre')->fetchAll();
$jornadas = $conexion->query('SELECT codigo_jornada, descripcion FROM jornada_dedicacion ORDER BY codigo_jornada')->fetchAll();
$niveles = $conexion->query('SELECT codigo_nivel, nombre FROM nivel_formacion ORDER BY codigo_nivel')->fetchAll();
$pensiones = $conexion->query('SELECT codigo_pension, nombre FROM regimen_pensionario')->fetchAll();
$periodos = array_map(static fn($p) => ['id' => (int)$p['id_periodo'], 'nombre' => nombre_periodo($p)], $conexion->query('SELECT id_periodo, anio, ciclo FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll());
// Horas lectivas y clases por docente en el período más reciente, para el directorio y la ficha.
$per = $periodos[0]['id'] ?? 0;
$horas = [];
foreach (cargas_periodo($conexion, $per) as $c) $horas[$c['codigo_docente']] = ($horas[$c['codigo_docente']] ?? 0) + $c['horas'];
$opciones = static function (array $filas, string $valor, callable $texto): void {
    foreach ($filas as $v) echo '<option value="' . e($v[$valor]) . '">' . e($texto($v)) . '</option>';
};

pagina_inicio('Docentes', 'docentes');
banda('Docentes', '<span id="resumen">Cargando el directorio…</span>', '<button id="abrirAgregar" class="btn principal" type="button">' . icono('mas') . 'Agregar docente</button>');
?>
<section class="hoja">
  <div class="filtros">
    <label class="busca">Buscar<input id="buscar" type="search" placeholder="Nombre, apellidos, código o DNI" autocomplete="off"></label>
    <label>Departamento<select id="filtroDept"><option value="">Todos</option><?php $opciones($depts, 'id_departamento', static fn($v) => nombre_departamento($v['nombre'])); ?></select></label>
    <label>Condición<select id="filtroCond"><option value="">Todas</option><option value="NOM">Nombrado</option><option value="CON">Contratado</option></select></label>
    <label class="marcar"><input type="checkbox" id="soloIncompletos">Fichas incompletas</label>
    <label class="marcar"><input type="checkbox" id="verArchivados">Ver archivados</label>
  </div>
  <div class="tabla-caja"><table><thead><tr><th>Docente</th><th>Condición</th><th>Jornada</th><th>Departamento</th><th class="der">Carga <?=e($periodos[0]['nombre'] ?? '')?></th><th></th></tr></thead>
  <tbody id="tablaDocentes"><tr><td colspan="6" class="vacio-tabla">Cargando docentes…</td></tr></tbody></table></div>
  <div class="pagina"><span id="paginaTexto" class="nota" aria-live="polite"></span><div class="acciones"><button class="btn chico" id="prevPage" type="button">Anterior</button><button class="btn chico" id="nextPage" type="button">Siguiente</button></div></div>
</section>

<dialog id="dlgDocente" aria-labelledby="tDocente">
  <div class="dialogo-cab"><h2 id="tDocente">Agregar docente</h2><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
  <form id="formDocente" class="dialogo-cuerpo"><input type="hidden" name="accion" value="crear">
    <div class="campos">
      <label>Código institucional<input name="codigo_docente" required maxlength="20" pattern="[A-Za-z0-9_\-]{2,20}" placeholder="7401"></label>
      <label>DNI<input name="dni" inputmode="numeric" maxlength="8" pattern="[0-9]{8}" title="8 dígitos" required></label>
      <label class="todo">Nombres<input name="nombres" maxlength="120" required></label>
      <label>Apellido paterno<input name="apellido_paterno" maxlength="90" required></label>
      <label>Apellido materno<input name="apellido_materno" maxlength="100" required></label>
      <label>Condición<select name="codigo_condicion" required><option value="NOM">Nombrado</option><option value="CON">Contratado</option></select></label>
      <label id="bloqueCategoria">Categoría académica<select name="codigo_categoria"><?php $opciones($cats, 'codigo_categoria', static fn($v) => $v['nombre']); ?></select></label>
      <label id="bloqueContrato" hidden>Tipo de contrato<select name="codigo_tipo_contrato"><option value="B1">B1</option><option value="B2">B2</option></select></label>
      <label class="todo">Jornada<select name="codigo_jornada" required><?php $opciones($jornadas, 'codigo_jornada', static fn($v) => $v['codigo_jornada'] . ': ' . $v['descripcion']); ?></select></label>
      <label class="todo">Departamento<select name="id_departamento" required><option value="">Elige un departamento</option><?php $opciones($depts, 'id_departamento', static fn($v) => nombre_departamento($v['nombre'])); ?></select></label>
      <label>Régimen pensionario<select name="codigo_pension" required><?php $opciones($pensiones, 'codigo_pension', static fn($v) => $v['codigo_pension'] . ': ' . $v['nombre']); ?></select></label>
      <label>Fecha de ingreso<input type="date" name="fecha_ingreso" required></label>
      <label class="todo">Correo electrónico (opcional)<input type="email" name="correo_ficha" maxlength="180" placeholder="docente@unitru.edu.pe"></label>
    </div>
    <div id="formError" class="aviso error" role="alert" hidden></div>
    <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal" id="guardarDocente">Guardar docente</button></div>
  </form>
</dialog>

<dialog id="dlgFicha" class="ficha-dialogo" aria-labelledby="tFicha">
  <div class="dialogo-cab"><div><h2 id="tFicha"></h2><p id="bFicha"></p></div><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
  <div class="dialogo-cuerpo" id="cuerpoFicha"></div>
</dialog>
<script>window.UNT_DOCENTES = <?=json_script(['niveles' => $niveles, 'periodos' => $periodos, 'horas' => (object)$horas,
    'deptos' => (object)array_map('nombre_departamento', array_column($depts, 'nombre', 'id_departamento')),
    'facultades' => (object)array_map('nombre_departamento', array_column($depts, 'facultad', 'id_departamento'))])?>;</script>
<?php pagina_fin('disponibilidad.js', 'docentes.js');
