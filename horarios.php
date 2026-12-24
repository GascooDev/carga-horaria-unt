<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php'; autenticar();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plantilla.php';
require_once __DIR__ . '/lib/esquema.php';
require_once __DIR__ . '/lib/horarios.php';

if (migraciones_pendientes($conexion)) { pagina_inicio('Horarios', 'horarios'); banda('Horarios'); exigir_esquema($conexion); }

$periodos = $conexion->query('SELECT id_periodo, anio, ciclo FROM periodo_academico ORDER BY anio DESC, ciclo DESC')->fetchAll();
// Un enlace a una carga abre el período de esa carga.
$idCarga = (int)($_GET['carga'] ?? 0);
if ($idCarga && ($c = info_carga($conexion, $idCarga))) $_GET['periodo'] = (string)$c['id_periodo'];
$per = periodo_elegido($periodos);
$perNombre = ''; foreach ($periodos as $p) if ((int)$p['id_periodo'] === $per) $perNombre = nombre_periodo($p);
$aulas = array_map(static fn($a) => ['id' => (int)$a['id_aula'], 'codigo' => $a['codigo_aula'], 'tipo' => $a['tipo'], 'activa' => (bool)$a['activa']],
    $conexion->query('SELECT id_aula, codigo_aula, tipo, activa FROM aula ORDER BY codigo_aula')->fetchAll());

// El docente consulta: no recibe las cargas ni la carga no lectiva de los demás.
$lectura = !es_personal(); $mi = null;
if ($lectura && mi_codigo() !== '') {
    $q = $conexion->prepare('SELECT CONCAT(CONCAT_WS(" ", apellido_paterno, apellido_materno), ", ", nombres) FROM docente WHERE codigo_docente = ?'); $q->execute([mi_codigo()]);
    $mi = ['codigo' => mi_codigo(), 'nombre' => $q->fetchColumn()];
}
pagina_inicio('Horarios', 'horarios');
banda('Horarios <span class="solo-impresion">' . e($perNombre) . '</span>', '<span id="resumen"></span>', selector_periodo($periodos, $per) . ($lectura ? '' : ''
    . '<button class="btn" type="button" id="abrirPropuesta" hidden>' . icono('propuesta') . 'Proponer horario</button>'
    . '<button class="btn principal" type="button" id="nuevaClase">' . icono('mas') . 'Ubicar clase</button>'));
?>
<div class="lateral">
  <section class="hoja" aria-label="Horario semanal">
    <div class="vistas">
      <div class="segmento" id="segmento" role="group" aria-label="Ver el horario por">
        <button type="button" data-ver="ciclo">Ciclo</button><button type="button" data-ver="docente">Docente</button><button type="button" data-ver="aula">Aula</button><button type="button" data-ver="todo">Toda la semana</button>
      </div>
      <div class="elegir-docente" id="elegirDocente" hidden>
        <button class="btn" type="button" id="docAnterior" aria-label="Docente anterior"><?=icono('izq')?></button>
        <select id="docente" aria-label="Docente"></select>
        <button class="btn" type="button" id="docSiguiente" aria-label="Docente siguiente"><?=icono('der')?></button>
      </div>
      <div class="acciones" style="margin-left:auto">
        <?php if (!$lectura): ?><a class="btn chico" href="exportar.php?periodo=<?=$per?>"><?=icono('bajar')?>Exportar</a><?php endif; ?>
        <button class="btn chico" type="button" data-imprimir><?=icono('imprimir')?>Imprimir</button>
      </div>
    </div>
    <div class="opciones" id="opciones" role="group"></div>
    <div class="opciones" id="opciones2" role="group" hidden></div>
    <h2 id="tituloVista" style="margin-bottom:1rem" aria-live="polite"></h2>
    <div id="grilla"></div>
    <div class="leyenda" style="margin-top:1.2rem"><span><i></i>Teoría</span><span><i class="practica"></i>Práctica</span><span><i class="laboratorio"></i>Laboratorio</span><span class="ley-nolec" hidden><i class="prep"></i>Preparación y evaluación</span><span class="ley-nolec" hidden><i class="nolec"></i>No lectiva</span><span id="leyOcupado" hidden><i class="ocupado"></i>Docente o sección ocupados</span><span id="leyPropuesta" hidden><i class="prev"></i>Propuesta sin guardar</span></div>
    <div class="barra-propuesta" id="barraPropuesta" hidden><strong id="textoPropuesta"></strong>
      <div class="acciones"><button class="btn" type="button" id="descartarPropuesta">Descartar</button><button class="btn" type="button" id="otraPropuesta">Otra propuesta</button><button class="btn principal" type="button" id="aceptarPropuesta">Guardar propuesta</button></div></div>
  </section>
  <aside class="hoja panel-lado" id="panel" aria-label="Detalle"></aside>
</div>

<dialog id="dlgPropuesta" class="angosto" aria-labelledby="tPropuesta">
  <div class="dialogo-cab"><div><h2 id="tPropuesta">Proponer horario</h2><p id="cuantasPropuesta"></p></div><button class="boton-barra" type="button" data-cerrar aria-label="Cerrar"><?=icono('cerrar')?></button></div>
  <form class="dialogo-cuerpo" id="formPropuesta">
    <p class="nota">Busca día, hora y aula para las horas pendientes. Evita cruces y respeta la disponibilidad de cada docente. Lo ya ubicado no se mueve y nada se guarda hasta que lo aceptes.</p>
    <div class="campos">
      <label>Desde<select name="desde"><?php for ($h = 7; $h <= 18; $h++) printf('<option>%02d:00</option>', $h); ?></select></label>
      <label>Hasta<select name="hasta"><?php for ($h = 12; $h <= 22; $h++) printf('<option%s>%02d:00</option>', $h === 20 ? ' selected' : '', $h); ?></select></label>
      <label class="todo">Clases de hasta<select name="max_bloque"><option value="2" selected>2 horas seguidas</option><option value="3">3 horas seguidas</option><option value="4">4 horas seguidas</option></select></label>
      <label class="marcar todo"><input type="checkbox" name="sabado">Usar también el sábado</label>
    </div>
    <div class="dialogo-pie"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn principal" id="calcularPropuesta">Buscar propuesta</button></div>
  </form>
</dialog>
<script>window.UNT_HORARIOS = <?=json_script(['periodo' => $per, 'eventos' => $per ? eventos_periodo($conexion, $per) : [], 'cargas' => $per && !$lectura ? cargas_periodo($conexion, $per) : [],
    'noLectiva' => $per && (!$lectura || $mi) ? bloques_no_lectivos($conexion, $per, $lectura ? mi_codigo() : null) : [], 'lectura' => $lectura, 'mi' => $mi,
    'aulas' => $aulas, 'carga' => $idCarga, 'proponer' => !$lectura && isset($_GET['proponer'])])?>;</script>
<?php pagina_fin('grilla.js', 'horarios.js');
