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
      cfg.periodos.length ? seccionDisponibilidad(codigo) : '', seccionEstudios(codigo, estudios));
    if (!ficha.open) ficha.showModal();
    ficha.scrollTop = 0;
  });

  const ESTADOS = [['', 'Disponible', '·'], ['PREFERIDA', 'Preferida', '+'], ['NO_DISPONIBLE', 'No disponible', '×']];
  const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
  function seccionDisponibilidad(codigo) {
    let pincel = 'NO_DISPONIBLE', sucio = false, periodo = cfg.periodos[0].id, otras = [];
    const celdas = new Map(), dispo = el('div', { className: 'dispo' }), guardar = el('button', { type: 'button', className: 'btn principal', disabled: true }, 'Guardar disponibilidad');
    const describir = b => b.setAttribute('aria-label', `${DIAS[b.dataset.dia]} ${b.dataset.hora}:00, ${ESTADOS.find(e => e[0] === (b.dataset.e ?? ''))[1].toLowerCase()}`);
    const poner = (b, e, inicial = false) => { e ? b.dataset.e = e : delete b.dataset.e; describir(b); if (!inicial) { sucio = true; guardar.disabled = false; } };
    const varias = bs => { const e = bs.every(b => (b.dataset.e ?? '') === pincel) ? '' : pincel; bs.forEach(b => poner(b, e)); };
    dispo.append(el('span'));
    for (let d = 1; d <= 6; d++) dispo.append(el('button', { type: 'button', className: 'cab', 'aria-label': `Marcar todo el ${DIAS[d]}`, onclick: () => varias([...celdas.values()].filter(b => Number(b.dataset.dia) === d)) }, DIAS[d].slice(0, 3)));
    for (let h = 7; h < 22; h++) {
      dispo.append(el('span', { className: 'h' }, `${String(h).padStart(2, '0')}:00`));
      for (let d = 1; d <= 6; d++) { const b = el('button', { type: 'button', className: 'celda', dataset: { dia: d, hora: h } }); describir(b); celdas.set(`${d}-${h}`, b); dispo.append(b); }
    }
    // Se pinta arrastrando; la primera celda decide si se marca o se borra.
    let trazo = null, ultimo = null;
    dispo.addEventListener('pointerdown', e => { const b = e.target.closest('.celda'); if (!b) return; e.preventDefault(); b.focus({ preventScroll: true }); trazo = (b.dataset.e ?? '') === pincel ? '' : pincel; poner(b, trazo); ultimo = [e.clientX, e.clientY]; });
    dispo.addEventListener('pointermove', e => { if (trazo === null) return; if (!e.buttons) { trazo = null; return; } 
      // Con un movimiento rápido el puntero salta celdas: se recorre el tramo completo.
      const [x0, y0] = ultimo, n = Math.max(1, Math.ceil(Math.hypot(e.clientX - x0, e.clientY - y0) / 12)); ultimo = [e.clientX, e.clientY];
      for (let i = 1; i <= n; i++) { const b = document.elementFromPoint(x0 + (e.clientX - x0) * i / n, y0 + (e.clientY - y0) * i / n)?.closest('.celda'); if (b && dispo.contains(b) && (b.dataset.e ?? '') !== trazo) poner(b, trazo); }
    });
    dispo.addEventListener('pointerup', () => { trazo = null; }); dispo.addEventListener('pointercancel', () => { trazo = null; });
    dispo.addEventListener('keydown', e => {
      const b = e.target.closest('.celda'); if (!b) return;
      const paso = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] }[e.key];
      if (paso) { e.preventDefault(); celdas.get(`${Number(b.dataset.dia) + paso[0]}-${Number(b.dataset.hora) + paso[1]}`)?.focus(); }
      else if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); poner(b, (b.dataset.e ?? '') === pincel ? '' : pincel); }
    });
    const cargar = async () => {
      const r = await api(`api/disponibilidad.php?codigo=${encodeURIComponent(codigo)}&periodo=${periodo}`);
      celdas.forEach(b => poner(b, '', true)); otras = [];
      for (const x of r.celdas) { const b = celdas.get(`${x.dia}-${x.hora}`); if (b) poner(b, x.estado, true); else otras.push(x); }
      sucio = false; guardar.disabled = true;
    };
    guardar.addEventListener('click', () => intentar(async () => {
      guardar.disabled = true;
      const lista = [...celdas.values()].filter(b => b.dataset.e).map(b => ({ dia: Number(b.dataset.dia), hora: Number(b.dataset.hora), estado: b.dataset.e }));
      try { const r = await api('api/disponibilidad.php', { codigo_docente: codigo, periodo, celdas: [...lista, ...otras] }); sucio = false; mensaje(r.mensaje); } catch (e) { guardar.disabled = false; throw e; }
    }));
    const seg = el('div', { className: 'segmento', role: 'group', 'aria-label': 'Marcar como' }, ...ESTADOS.filter(e => e[0]).reverse().map(([v, t]) => el('button', { type: 'button', 'aria-pressed': String(v === pincel), onclick: ev => { pincel = v; seg.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b === ev.target))); } }, t)));
    const sel = el('select', { 'aria-label': 'Período', style: { width: 'auto' }, onchange: async e => {
      if (sucio && !await confirmar('Cambios sin guardar', 'Si cambias de período, se pierde lo que marcaste.', 'Cambiar período')) { sel.value = periodo; return; }
      periodo = Number(e.target.value); intentar(cargar);
    } }, ...cfg.periodos.map(p => new Option(p.nombre, p.id)));
    intentar(cargar);
    return el('section', { className: 'pila' }, el('div', {}, el('h3', {}, 'Disponibilidad'), el('p', { className: 'nota' }, 'Marca las horas arrastrando sobre ellas. La propuesta automática evita las no disponibles y busca las preferidas.')),
      el('div', { className: 'acciones' }, seg, sel), dispo, guardar);
  }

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
