/* Docentes: directorio, ficha con disponibilidad y estudios, alta y edición. */
(() => {
  'use strict';
  const { $, el, api, mensaje, confirmar, normal, horas, plural } = UNT;
  const cfg = window.UNT_DOCENTES, API = 'api/docentes.php', POR_PAGINA = 15;
  const dlg = $('dlgDocente'), form = $('formDocente'), ficha = $('dlgFicha'), campo = n => form.elements.namedItem(n);
  let todos = [], pagina = 1;

  const nombre = d => `${d.apellidos ?? ''}, ${d.nombres ?? ''}`.trim();
  const depto = d => cfg.deptos[d.id_departamento] ?? '';
  const activo = d => Number(d.activo) === 1;
  const incompleto = d => !d.codigo_condicion || !d.id_departamento || !d.codigo_jornada || !d.codigo_pension || !d.fecha_ingreso;
  const enlace = (t, hacer, clase = '') => el('button', { type: 'button', className: `enlace ${clase}`, onclick: hacer }, t);

  // ---------- Directorio ----------
  function filtrados() {
    const q = normal($('buscar').value).split(/\s+/), dep = $('filtroDept').value, con = $('filtroCond').value, arch = $('verArchivados').checked, inc = $('soloIncompletos').checked;
    return todos.filter(d => (arch || activo(d)) && (!inc || incompleto(d)) && (!dep || String(d.id_departamento) === dep) && (!con || d.codigo_condicion === con)
      && q.every(x => normal(`${d.id_codigo} ${d.apellidos} ${d.nombres} ${d.dni}`).includes(x)));
  }
  function pintar() {
    const l = filtrados(), paginas = Math.max(1, Math.ceil(l.length / POR_PAGINA)); pagina = Math.min(pagina, paginas);
    const ini = (pagina - 1) * POR_PAGINA, vista = l.slice(ini, ini + POR_PAGINA);
    $('paginaTexto').textContent = l.length ? `${ini + 1} a ${ini + vista.length} de ${plural(l.length, 'docente', 'docentes')}` : '';
    $('prevPage').disabled = pagina === 1; $('nextPage').disabled = pagina === paginas;
    $('prevPage').parentElement.hidden = paginas === 1;
    $('tablaDocentes').replaceChildren(...(vista.length ? vista.map(fila) : [el('tr', {}, el('td', { colSpan: 6, className: 'vacio-tabla' }, 'Ningún docente coincide con estos filtros.'))]));
  }
  function fila(d) {
    const pend = t => el('span', { className: 'estado vacio' }, t), h = cfg.horas[d.id_codigo];
    const dni = /^\d{8}$/.test(String(d.dni ?? '')) ? `, DNI ${d.dni.slice(0, 2)}••••${d.dni.slice(-2)}` : '';
    return el('tr', { className: activo(d) ? '' : 'fila-archivada' },
      el('td', {}, el('button', { type: 'button', className: 'enlace nombre', style: { padding: 0, 'text-align': 'left' }, onclick: () => abrirFicha(d.id_codigo) }, nombre(d)), el('span', { className: 'sub num' }, `Código ${d.id_codigo}${dni}${activo(d) ? '' : ', archivado'}`)),
      el('td', {}, d.codigo_condicion ? (d.codigo_condicion === 'NOM' ? 'Nombrado' : 'Contratado') : pend('Por completar'), el('span', { className: 'sub' }, d.codigo_condicion === 'CON' ? d.codigo_tipo_contrato ?? '' : d.categoria ?? '')),
      el('td', {}, d.codigo_jornada || pend('Por completar'), d.horas ? el('span', { className: 'sub' }, `${d.horas} h por semana`) : ''),
      el('td', {}, depto(d) || pend('Por completar')),
      el('td', { className: 'der num' }, h ? horas(h) : el('span', { className: 'nota' }, 'Sin carga')),
      el('td', { className: 'der' }, el('div', { className: 'acciones', style: { 'justify-content': 'flex-end' } }, enlace('Editar', () => abrirEditar(d.id_codigo)), enlace(activo(d) ? 'Archivar' : 'Restaurar', () => cambiarEstado(d), 'tenue'))));
  }
  async function refrescar() {
    todos = (await api(API)).docentes; pintar();
    const a = todos.filter(activo), n = a.filter(d => d.codigo_condicion === 'NOM').length, i = a.filter(incompleto).length;
    $('resumen').replaceChildren(el('strong', {}, plural(a.length, 'docente activo', 'docentes activos')), `, ${plural(n, 'nombrado', 'nombrados')}. ${i ? `${plural(i, 'ficha está incompleta', 'fichas están incompletas')}.` : 'Todas las fichas están completas.'}`);
  }

  // ---------- Alta y edición ----------
  const condicion = () => { const c = campo('codigo_condicion').value === 'CON'; $('bloqueCategoria').hidden = c; $('bloqueContrato').hidden = !c; };
  campo('codigo_condicion').addEventListener('change', condicion);
  function abrirForm(d) {
    form.reset(); $('formError').hidden = true;
    campo('accion').value = d ? 'editar' : 'crear'; campo('codigo_docente').readOnly = Boolean(d);
    if (d) {
      for (const k of ['dni', 'nombres', 'apellido_paterno', 'apellido_materno', 'codigo_condicion', 'codigo_jornada', 'codigo_pension', 'id_departamento', 'fecha_ingreso', 'correo_ficha']) campo(k).value = d[k] ?? '';
      campo('codigo_docente').value = d.id_codigo;
      if (d.codigo_categoria) campo('codigo_categoria').value = d.codigo_categoria;
      if (d.codigo_tipo_contrato) campo('codigo_tipo_contrato').value = d.codigo_tipo_contrato;
    }
    $('tDocente').textContent = d ? 'Editar docente' : 'Agregar docente'; $('guardarDocente').textContent = d ? 'Guardar cambios' : 'Guardar docente';
    condicion(); if (ficha.open) ficha.close(); dlg.showModal();
  }
  const intentar = async f => { try { await f(); } catch (e) { mensaje(e.message, { error: true }); } };
  const abrirEditar = codigo => intentar(async () => abrirForm((await api(`${API}?codigo=${encodeURIComponent(codigo)}`)).docente));
  $('abrirAgregar').addEventListener('click', () => abrirForm());
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(form)), b = $('guardarDocente');
    if (d.codigo_condicion === 'NOM') d.codigo_tipo_contrato = ''; else d.codigo_categoria = '';
    b.disabled = true; $('formError').hidden = true;
    try { const r = await api(API, d); dlg.close(); await refrescar(); mensaje(r.mensaje); }
    catch (x) { $('formError').textContent = x.message; $('formError').hidden = false; } finally { b.disabled = false; }
  });
  const cambiarEstado = d => intentar(async () => {
    if (activo(d) && !await confirmar('Archivar docente', `${nombre(d)} dejará de aparecer para nuevas cargas. Su historial se conserva y puedes restaurarlo cuando quieras.`, 'Archivar')) return;
    const r = await api(API, { accion: activo(d) ? 'archivar' : 'restaurar', codigo_docente: d.id_codigo });
    await refrescar(); mensaje(r.mensaje);
  });

  // ---------- Ficha ----------
  const abrirFicha = codigo => intentar(async () => {
    const { docente: d, estudios } = await api(`${API}?codigo=${encodeURIComponent(codigo)}`), h = cfg.horas[codigo];
    $('tFicha').textContent = nombre(d); $('bFicha').textContent = [`Código ${d.id_codigo}`, d.condicion, depto(d)].filter(Boolean).join(', ');
    const datos = [['DNI', d.dni], ['Categoría o contrato', d.codigo_condicion === 'CON' ? d.codigo_tipo_contrato : d.categoria], ['Jornada', d.codigo_jornada ? `${d.codigo_jornada}${d.horas != null ? `, ${d.horas} h por semana` : ''}` : d.modalidad], ['Facultad', cfg.facultades[d.id_departamento]],
      ['Correo', d.correo_ficha], ['Ingreso', d.fecha_ingreso?.split('-').reverse().join('/')], ['Régimen pensionario', d.codigo_pension], [`Carga ${cfg.periodos[0]?.nombre ?? ''}`, h ? horas(h) : 'Sin carga']];
    const c = $('cuerpoFicha');
    c.replaceChildren(
      el('dl', { className: 'ficha' }, ...datos.flatMap(([k, v]) => [el('dt', {}, k), el('dd', {}, v || 'Por completar')])),
      el('div', { className: 'acciones' }, h ? el('a', { className: 'btn', href: `horarios.php?periodo=${cfg.periodos[0].id}&ver=docente&id=${encodeURIComponent(codigo)}` }, 'Ver horario') : '', cfg.periodos[0] && el('a', { className: 'btn', href: `jornada.php?periodo=${cfg.periodos[0].id}&docente=${encodeURIComponent(codigo)}` }, 'Ver jornada'), el('button', { type: 'button', className: 'btn', onclick: () => abrirForm(d) }, 'Editar datos')),
      cfg.periodos.length ? UNTDisponibilidad(codigo, cfg.periodos) : '', seccionEstudios(codigo, estudios));
    if (!ficha.open) ficha.showModal();
    ficha.scrollTop = 0;
  });

  function seccionEstudios(codigo, estudios) {
    const lista = estudios.length ? el('ul', { className: 'lista' }, ...estudios.map(e => el('li', {}, el('div', { className: 'cuerpo' }, el('strong', {}, e.nivel_formacion), el('span', { className: 'sub' }, `${e.nombre_grado}. ${e.institucion}`)), el('time', {}, e.fecha_obtencion?.slice(0, 4) ?? 'Sin fecha'))))
      : el('p', { className: 'nota' }, 'Todavía no hay estudios registrados.');
    const lab = (t, n) => el('label', {}, t, n), b = el('button', { className: 'btn' }, 'Agregar estudio');
    const f = el('form', { className: 'pila' }, el('div', { className: 'campos' }, lab('Nivel', el('select', { name: 'codigo_nivel' }, ...cfg.niveles.map(n => new Option(n.nombre, n.codigo_nivel)))), lab('Fecha (opcional)', el('input', { type: 'date', name: 'fecha_obtencion' }))),
      lab('Título o grado', el('input', { name: 'nombre_grado', required: true, minLength: 3, maxLength: 450 })), lab('Institución', el('input', { name: 'institucion', required: true, minLength: 3, maxLength: 220 })), b);
    f.addEventListener('submit', e => { e.preventDefault(); intentar(async () => {
      b.disabled = true;
      try { const r = await api('api/estudios.php', { ...Object.fromEntries(new FormData(f)), codigo_docente: codigo }); const nueva = seccionEstudios(codigo, (await api(`${API}?codigo=${encodeURIComponent(codigo)}`)).estudios); s.replaceWith(nueva); mensaje(r.mensaje); } finally { b.disabled = false; }
    }); });
    const s = el('section', { className: 'pila' }, el('h3', {}, 'Estudios'), lista, el('details', {}, el('summary', {}, 'Agregar un estudio'), f));
    return s;
  }

  // ---------- Arranque ----------
  for (const id of ['buscar', 'filtroDept', 'filtroCond', 'verArchivados', 'soloIncompletos']) $(id).addEventListener(id === 'buscar' ? 'input' : 'change', () => { pagina = 1; pintar(); });
  $('prevPage').addEventListener('click', () => { pagina--; pintar(); }); $('nextPage').addEventListener('click', () => { pagina++; pintar(); });
  const q = new URLSearchParams(location.search);
  if (q.get('buscar')) $('buscar').value = q.get('buscar');
  if (q.get('incompletos')) $('soloIncompletos').checked = true;
  refrescar().then(() => { if (q.get('ficha')) abrirFicha(q.get('ficha')); })
    .catch(e => { $('resumen').textContent = 'No se pudo cargar el directorio.'; $('tablaDocentes').replaceChildren(el('tr', {}, el('td', { colSpan: 6, className: 'vacio-tabla' }, e.message))); });
})();
