/* Horarios: vistas por ciclo, docente y aula; ubicar, mover y quitar clases; propuesta automática. */
(() => {
  'use strict';
  const { $, el, api, mensaje, normal, horas, plural, grupo, TIPOS, ROMANOS } = UNT;
  const { DIAS, min, hhmm } = UNTGrilla;
  const cfg = window.UNT_HORARIOS, API = 'api/horarios.php';
  const cargas = new Map(cfg.cargas.map(c => [c.id, c]));
  let eventos = cfg.eventos;
  const aulas = new Map(cfg.aulas.map(a => [a.id, a]));

  const vista = { ver: 'ciclo', id: '' };
  let editor = null;            // {id_horario, id_carga, dia, inicio, fin, id_aula, estado}
  let elegido = null;           // id del bloque abierto en el panel
  let propuesta = null;         // {bloques, sin_lugar, opciones}
  const disponibilidad = new Map();

  const orden = (a, b) => String(a).localeCompare(String(b), 'es', { numeric: true });
  const pendiente = c => Math.max(0, Math.round((c.horas - c.programadas) * 100) / 100);
  const clave = o => `${o.ciclo || 0}-${o.seccion}`;
  const nombreCiclo = c => Number(c) ? `Ciclo ${ROMANOS[c] ?? c}` : 'Sin ciclo';

  // ---------- Vistas ----------
  const grupos = () => {
    const g = new Map();
    for (const o of [...cargas.values(), ...eventos]) { const c = String(o.ciclo || 0); if (!g.has(c)) g.set(c, new Set()); g.get(c).add(o.seccion); }
    return new Map([...g].sort((a, b) => (Number(a[0]) || 99) - (Number(b[0]) || 99)).map(([c, s]) => [c, [...s].sort(orden)]));
  };
  const docentes = () => {
    const d = new Map();
    for (const o of [...cargas.values(), ...eventos]) if (!d.has(o.codigo_docente)) d.set(o.codigo_docente, o.docente);
    if (cfg.mi && !d.has(cfg.mi.codigo)) d.set(cfg.mi.codigo, cfg.mi.nombre);
    return [...d].sort((a, b) => orden(a[1], b[1]));
  };
  const enVista = o => {
    if (vista.ver === 'todo') return true;
    if (vista.ver === 'docente') return o.codigo_docente === vista.id;
    if (vista.ver === 'aula') return String(o.id_aula ?? 0) === vista.id;
    const [c, ...s] = vista.id.split('-'); const sec = s.join('-');
    return String(o.ciclo || 0) === c && (sec === '*' || o.seccion === sec);
  };
  function idValido(ver, id) {
    if (ver === 'todo') return '';
    if (ver === 'docente') { const d = docentes(); return d.some(x => x[0] === id) ? id : d[0]?.[0] ?? ''; }
    if (ver === 'aula') return id === '0' || aulas.has(Number(id)) ? id : String(cfg.aulas[0]?.id ?? 0);
    const g = grupos(), [c, ...s] = String(id).split('-'), sec = s.join('-');
    if (g.has(c) && (sec === '*' || g.get(c).includes(sec))) return `${c}-${sec}`;
    if (g.has(c)) return `${c}-${g.get(c)[0]}`;
    const [c0, s0] = [...g][0] ?? ['0', ['*']];
    return `${c0}-${s0[0]}`;
  }
  function ir(ver, id = '') {
    vista.ver = ver; vista.id = idValido(ver, id);
    const u = new URL(location.href);
    u.searchParams.set('periodo', cfg.periodo); u.searchParams.set('ver', ver);
    vista.id ? u.searchParams.set('id', vista.id) : u.searchParams.delete('id');
    u.searchParams.delete('carga'); u.searchParams.delete('proponer');
    history.replaceState(null, '', u);
    pintar();
  }
  const irAEvento = ev => { if (!enVista(ev)) ir('ciclo', clave(ev)); };

  // ---------- Pintado ----------
  const boton = (texto, activo, hacer, extra) => el('button', { type: 'button', 'aria-pressed': String(activo), onclick: hacer }, texto, extra ? el('small', {}, extra) : null);
  const faltaEn = f => { const h = [...cargas.values()].filter(f).reduce((t, c) => t + pendiente(c), 0); return h ? `faltan ${horas(h)}` : ''; };

  function pintarOpciones() {
    document.querySelectorAll('#segmento button').forEach(b => b.setAttribute('aria-pressed', b.dataset.ver === vista.ver));
    const a = $('opciones'), b = $('opciones2');
    a.hidden = vista.ver === 'docente' || vista.ver === 'todo'; b.hidden = true; $('elegirDocente').hidden = vista.ver !== 'docente';
    if (vista.ver === 'docente') {
      $('docente').replaceChildren(...docentes().map(([c, n]) => new Option(n, c, false, c === vista.id)));
    } else if (vista.ver === 'aula') {
      a.setAttribute('aria-label', 'Aula');
      const lista = cfg.aulas.filter(x => x.activa || eventos.some(e => e.id_aula === x.id)).map(x => boton(x.codigo, vista.id === String(x.id), () => ir('aula', String(x.id))));
      if (eventos.some(e => !e.id_aula)) lista.push(boton('Sin aula', vista.id === '0', () => ir('aula', '0')));
      a.replaceChildren(...lista);
    } else if (vista.ver === 'ciclo') {
      const g = grupos(), [c, ...s] = vista.id.split('-'), sec = s.join('-');
      a.setAttribute('aria-label', 'Ciclo'); b.setAttribute('aria-label', 'Sección');
      a.replaceChildren(...[...g.keys()].map(k => boton(nombreCiclo(k), k === c, () => ir('ciclo', `${k}-${g.get(k).includes(sec) ? sec : g.get(k)[0]}`), faltaEn(x => String(x.ciclo || 0) === k))));
      const ss = g.get(c) ?? []; b.hidden = ss.length < 2;
      b.replaceChildren(...ss.map(x => boton(`Sección ${x}`, x === sec, () => ir('ciclo', `${c}-${x}`))), boton('Todas', sec === '*', () => ir('ciclo', `${c}-*`)));
    }
  }
  function tituloVista() {
    if (vista.ver === 'todo') return 'Toda la semana';
    if (vista.ver === 'docente') return docentes().find(d => d[0] === vista.id)?.[1] ?? 'Sin docentes';
    if (vista.ver === 'aula') return vista.id === '0' ? 'Clases sin aula' : aulas.get(Number(vista.id))?.codigo ?? 'Sin aulas';
    const [c, ...s] = vista.id.split('-'); const sec = s.join('-');
    return `${nombreCiclo(c)}${sec === '*' ? ', todas las secciones' : `, sección ${sec}`}`;
  }

  // Horas en las que el docente o el grupo de la carga elegida ya están ocupados.
  function sombras(carga, idHorario) {
    if (!carga) return [];
    const r = eventos.filter(e => e.id !== idHorario && !enVista(e) && (e.codigo_docente === carga.codigo_docente || e.id_seccion === carga.id_seccion))
      .map(e => ({ dia: e.dia, inicio: e.inicio, fin: e.fin }));
    if (vista.ver !== 'docente') for (const b of cfg.noLectiva) if (b.codigo_docente === carga.codigo_docente) r.push({ dia: b.dia, inicio: b.inicio, fin: b.fin });
    for (const d of disponibilidad.get(carga.codigo_docente) ?? []) r.push({ dia: Number(d.dia), inicio: hhmm(d.hora * 60), fin: hhmm(d.hora * 60 + 60), clase: d.estado === 'PREFERIDA' ? 'preferida' : '' });
    return r;
  }
  const comoEvento = (id, b, marca) => { const c = cargas.get(b.id_carga); return { ...c, id, id_carga: c.id, dia: b.dia, inicio: b.inicio, fin: b.fin, id_aula: b.id_aula, aula: b.aula ?? aulas.get(b.id_aula)?.codigo ?? null, marca }; };

  function pintarGrilla() {
    const mural = vista.ver === 'todo';
    const lista = eventos.filter(e => enVista(e) && e.id !== editor?.id_horario).map(e => ({ ...e, movible: !propuesta && !cfg.lectura, marca: e.id === elegido ? 'elegida' : '' }));
    const otras = vista.ver === 'docente' ? cfg.noLectiva.filter(b => b.codigo_docente === vista.id).map(b => ({ ...UNTGrilla.noLectiva(b), marca: `n${b.id}` === elegido ? 'elegida' : '' })) : [];
    lista.push(...otras);
    if (propuesta) propuesta.bloques.forEach((b, i) => { const v = comoEvento(`p${i}`, b, 'previa'); if (enVista(v)) lista.push(v); });
    if (editor?.id_carga && editor.dia && editor.fin > editor.inicio) lista.push(comoEvento('editor', editor, editor.estado === 'error' ? 'cruce' : 'previa'));
    const s = editor ? sombras(cargas.get(editor.id_carga), editor.id_horario) : [];
    UNTGrilla.render($('grilla'), lista, {
      mural, ver: vista.ver, sombras: s,
      onClase: abrirClase, onHueco: mural || propuesta || cfg.lectura ? null : (dia, inicio) => abrirEditor({ dia, inicio }), onMover: moverClase,
    });
    document.querySelectorAll('.ley-nolec').forEach(l => { l.hidden = !otras.length; });
    $('leyOcupado').hidden = !s.length; $('leyPropuesta').hidden = !propuesta && !editor;
  }
  function pintarResumen() {
    if (cfg.lectura) return $('resumen').replaceChildren(el('strong', {}, plural(eventos.length, 'clase', 'clases')), ' en la semana.');
    let a = 0, p = 0; for (const c of cargas.values()) { a += c.horas; p += Math.min(c.horas, c.programadas); }
    const f = Math.round((a - p) * 100) / 100;
    $('resumen').replaceChildren(el('strong', {}, plural(eventos.length, 'clase', 'clases')), ` en la semana. ${f ? `Faltan ubicar ${horas(f)} de ${horas(a)}.` : a ? `Las ${horas(a)} asignadas tienen día y hora.` : 'Aún no hay cargas asignadas en este período.'}`);
    $('abrirPropuesta').hidden = !f || Boolean(propuesta);
    $('nuevaClase').disabled = !cargas.size;
  }
  function pintar() {
    pintarOpciones(); $('tituloVista').textContent = tituloVista(); pintarGrilla(); pintarResumen(); pintarBarra();
    if (!editor && !elegido) pintarPanel();
  }

  // ---------- Panel ----------
  const panel = $('panel');
  const poner = (...n) => { panel.replaceChildren(...n); panel.scrollTop = 0; };
  const mostrarPanel = () => { if (matchMedia('(max-width:1100px)').matches) panel.scrollIntoView({ behavior: 'smooth', block: 'start' }); };

  function pintarPanel() {
    if (propuesta) return panelPropuesta();
    if (cfg.lectura) return poner(el('h2', {}, 'Detalle'), el('p', { className: 'nota' }, 'Haz clic en una clase para ver su docente, grupo y aula.'));
    const lista = [...cargas.values()].filter(c => pendiente(c) > 0).sort((a, b) => enVista(b) - enVista(a) || orden(a.asignatura, b.asignatura));
    if (!lista.length) {
      poner(el('h2', {}, 'Todo ubicado'), el('p', { className: 'nota' }, cargas.size
        ? 'Cada carga tiene sus horas completas. Haz clic en una clase para ver su detalle, o arrástrala para moverla.'
        : 'Asigna primero docentes a las secciones en Carga; aquí les darás día, hora y aula.'),
      cargas.size ? '' : el('a', { className: 'btn principal', href: `carga.php?periodo=${cfg.periodo}`, style: { 'margin-top': '1.1rem' } }, 'Ir a Carga'));
      return;
    }
    const total = lista.reduce((t, c) => t + pendiente(c), 0);
    const ul = el('ul', { className: 'pendientes' });
    const filtrar = q => ul.replaceChildren(...lista.filter(c => !q || normal(`${c.asignatura} ${c.docente} ${grupo(c)}`).includes(q)).map(c => el('li', {}, el('button', { type: 'button', onclick: () => { if (!enVista(c) || vista.ver === 'aula') ir('ciclo', clave(c)); abrirEditor({ id_carga: c.id }); } },
      el('b', {}, c.asignatura), el('span', { className: 'num' }, horas(pendiente(c))),
      el('span', { className: 'sub' }, el('span', { className: `tipo ${c.tipo.toLowerCase()}` }, TIPOS[c.tipo]), `, ${grupo(c)}, ${c.docente_corto}`)))));
    filtrar('');
    poner(el('h2', {}, `Por ubicar: ${horas(total)}`),
      lista.length > 6 ? el('input', { type: 'search', placeholder: 'Asignatura o docente', 'aria-label': 'Buscar carga pendiente', oninput: e => filtrar(normal(e.target.value)), style: { 'margin-bottom': '.8rem' } }) : '', ul);
  }

  function abrirClase(ev) {
    if (ev.id === 'editor') return;
    if (String(ev.id).startsWith('p')) return panelBloquePropuesto(Number(String(ev.id).slice(1)));
    if (propuesta) return mensaje('Guarda o descarta la propuesta antes de editar otras clases.');
    editor = null; elegido = ev.id; pintarGrilla();
    if (ev.bloque) {
      const b = ev.bloque;
      poner(el('h2', {}, b.nombre), el('dl', { className: 'ficha' }, ...[['Horario', `${DIAS[b.dia]}, ${b.inicio} a ${b.fin}`], ['Detalle', b.detalle], ['Lugar', [b.lugar, b.ambiente].filter(Boolean).join(', ')]].filter(x => x[1]).flatMap(([k, v]) => [el('dt', {}, k), el('dd', {}, v)])),
        el('div', { className: 'acciones', style: { 'margin-top': '1.4rem' } }, el('a', { className: 'btn', href: `jornada.php?periodo=${cfg.periodo}&docente=${encodeURIComponent(b.codigo_docente)}#semana` }, 'Cambiar en Jornada'), el('button', { type: 'button', className: 'enlace tenue', onclick: cerrar }, 'Cerrar')));
      return mostrarPanel();
    }
    ev = eventos.find(e => e.id === ev.id);
    const c = cargas.get(ev.id_carga);
    const enlace = (texto, ver, id) => el('button', { type: 'button', className: 'enlace', style: { padding: 0, 'text-align': 'left' }, onclick: () => { ir(ver, id); } }, texto);
    const ficha = [['Actividad', el('span', { className: `tipo ${ev.tipo.toLowerCase()}` }, TIPOS[ev.tipo])], ['Horario', `${DIAS[ev.dia]}, ${ev.inicio} a ${ev.fin}`],
      ['Docente', enlace(ev.docente, 'docente', ev.codigo_docente)], ['Grupo', enlace(ev.ciclo ? `${nombreCiclo(ev.ciclo)}, sección ${ev.seccion}` : `Sección ${ev.seccion}`, 'ciclo', clave(ev))],
      ['Aula', ev.id_aula ? enlace(ev.aula, 'aula', String(ev.id_aula)) : 'Sin aula']];
    if (c) ficha.push(['Carga', `${horas(c.programadas)} ubicadas de ${horas(c.horas)}`]);
    poner(el('h2', { tabIndex: -1 }, ev.asignatura), el('dl', { className: 'ficha' }, ...ficha.flatMap(([k, v]) => [el('dt', {}, k), el('dd', {}, v)])),
      el('div', { className: 'acciones', style: { 'margin-top': '1.4rem' } },
        cfg.lectura ? null : el('button', { type: 'button', className: 'btn principal', onclick: () => abrirEditor({ ...ev, id_horario: ev.id }) }, 'Cambiar'),
        cfg.lectura ? null : el('button', { type: 'button', className: 'btn peligro', onclick: () => quitar(ev) }, 'Quitar'),
        el('button', { type: 'button', className: 'enlace tenue', onclick: cerrar }, 'Cerrar')));
    mostrarPanel();
  }
  function cerrar() { editor = null; elegido = null; pintar(); }

  // ---------- Editor ----------
  let turno = 0, espera;
  function abrirEditor(d) {
    if (propuesta) return mensaje('Guarda o descarta la propuesta antes de ubicar otras clases.');
    const previo = editor && !editor.id_horario && !d.id_carga ? editor : null; // clic en otro hueco: conserva la carga elegida
    elegido = null;
    const c = cargas.get(d.id_carga ?? previo?.id_carga);
    const dur = d.fin ? min(d.fin) - min(d.inicio) : previo ? min(previo.fin) - min(previo.inicio) : 60 * Math.min(2, (c && pendiente(c)) || 2);
    const inicio = d.inicio ?? previo?.inicio ?? '07:00';
    editor = { id_horario: d.id_horario ?? null, id_carga: d.id_carga ?? previo?.id_carga ?? null, dia: d.dia ?? previo?.dia ?? 0, inicio, fin: d.fin ?? hhmm(Math.min(1380, min(inicio) + dur)),
      id_aula: d.id_aula ?? previo?.id_aula ?? (vista.ver === 'aula' && vista.id !== '0' ? Number(vista.id) : null), estado: '' };
    panelEditor(); revisar(); mostrarPanel();
  }
  const opcionesHora = (desde, hasta, valor) => {
    const l = []; for (let m = desde; m <= hasta; m += 30) l.push(hhmm(m));
    if (valor && !l.includes(valor)) { l.push(valor); l.sort(); }
    return l.map(h => new Option(h, h, false, h === valor));
  };
  function opcionesCarga() {
    const g = { 'En esta vista': [], 'Con horas pendientes': [], 'Con horario completo': [] };
    for (const c of [...cargas.values()].sort((a, b) => orden(a.asignatura, b.asignatura) || orden(clave(a), clave(b)))) {
      const t = pendiente(c) ? 'Con horas pendientes' : 'Con horario completo';
      g[vista.ver !== 'todo' && vista.ver !== 'aula' && enVista(c) ? 'En esta vista' : t].push(new Option(`${c.asignatura}, ${grupo(c)}, ${TIPOS[c.tipo]} (${c.docente_corto})${pendiente(c) ? `, faltan ${horas(pendiente(c))}` : ''}`, c.id, false, c.id === editor.id_carga));
    }
    return [new Option('Elige una carga', '', false, !editor.id_carga), ...Object.entries(g).filter(x => x[1].length).map(([n, o]) => el('optgroup', { label: n }, ...o))];
  }
  function panelEditor() {
    const mover = Boolean(editor.id_horario), c = cargas.get(editor.id_carga);
    const lab = (t, campo, clase = '') => el('label', { className: clase }, t, campo);
    const f = el('form', { className: 'pila', id: 'editor' },
      mover ? el('p', {}, el('strong', {}, c.asignatura), el('span', { className: 'nota', style: { display: 'block' } }, `${grupo(c)}, ${TIPOS[c.tipo]}, ${c.docente_corto}`))
        : lab('Carga', el('select', { name: 'id_carga', required: true }, ...opcionesCarga())),
      lab('Día', el('select', { name: 'dia' }, new Option('Elige un día', '0', false, !editor.dia), ...DIAS.slice(1).map((d, i) => new Option(d, i + 1, false, i + 1 === editor.dia)))),
      el('div', { className: 'campos', style: { 'grid-template-columns': '1fr 1fr' } }, lab('Inicio', el('select', { name: 'inicio' }, ...opcionesHora(420, 1350, editor.inicio))), lab('Fin', el('select', { name: 'fin' }, ...opcionesHora(450, 1380, editor.fin)))),
      lab('Aula', el('select', { name: 'id_aula' }, new Option('Sin aula', '', false, !editor.id_aula), ...cfg.aulas.filter(a => a.activa || a.id === editor.id_aula).map(a => new Option(a.tipo === 'LABORATORIO' ? `${a.codigo} (laboratorio)` : a.codigo, a.id, false, a.id === editor.id_aula)))),
      el('div', { className: 'resultado', id: 'resultado', 'aria-live': 'polite' }),
      el('div', { className: 'acciones' }, el('button', { className: 'btn principal', id: 'guardarClase', disabled: true }, mover ? 'Guardar cambio' : 'Guardar clase'), el('button', { type: 'button', className: 'btn', onclick: cerrar }, 'Cancelar')));
    f.addEventListener('change', e => {
      const v = f.elements, n = e.target.name;
      if (n === 'inicio') { // mantiene la duración
        const dur = min(editor.fin) - min(editor.inicio); editor.inicio = v.inicio.value; editor.fin = hhmm(Math.min(1380, min(editor.inicio) + Math.max(30, dur)));
        v.fin.replaceChildren(...opcionesHora(450, 1380, editor.fin));
      } else if (n === 'fin') editor.fin = v.fin.value;
      else if (n === 'dia') editor.dia = Number(v.dia.value);
      else if (n === 'id_aula') editor.id_aula = Number(v.id_aula.value) || null;
      else if (n === 'id_carga') { editor.id_carga = Number(v.id_carga.value) || null; const x = cargas.get(editor.id_carga); if (x && !enVista(x) && vista.ver !== 'aula') ir('ciclo', clave(x)); }
      revisar();
    });
    f.addEventListener('submit', e => { e.preventDefault(); guardarEditor(); });
    poner(el('h2', {}, mover ? 'Cambiar clase' : 'Ubicar clase'), f);
  }
  const cuerpo = b => ({ id_carga: b.id_carga, dia_semana: b.dia, hora_inicio: b.inicio, hora_fin: b.fin, id_aula: b.id_aula ?? '', id_horario: b.id_horario ?? '' });
  function resultado(clase, texto, items = []) {
    const r = $('resultado'); if (!r) return;
    r.className = `resultado ${clase}`;
    r.replaceChildren(el('strong', {}, texto), items.length ? el('ul', {}, ...items.map(([t, k]) => el('li', { className: k }, t))) : '');
  }
  function revisar() {
    clearTimeout(espera); const mio = ++turno;
    editor.estado = ''; pintarGrilla();
    const b = $('guardarClase'), c = cargas.get(editor.id_carga);
    if (b) b.disabled = true;
    if (c && !disponibilidad.has(c.codigo_docente)) {
      disponibilidad.set(c.codigo_docente, []);
      api(`api/disponibilidad.php?codigo=${encodeURIComponent(c.codigo_docente)}&periodo=${cfg.periodo}`).then(r => { disponibilidad.set(c.codigo_docente, r.celdas); if (editor && r.celdas.length) pintarGrilla(); }).catch(() => disponibilidad.delete(c.codigo_docente));
    }
    if (!c) return resultado('', 'Elige la carga que vas a ubicar.');
    if (!editor.dia) return resultado('', 'Elige un día, o haz clic en una hora libre del horario.');
    resultado('', 'Revisando cruces…');
    espera = setTimeout(async () => {
      try {
        const r = await api(API, { accion: 'preview', ...cuerpo(editor) });
        if (mio !== turno || !editor) return;
        editor.estado = r.valido ? 'ok' : 'error'; pintarGrilla();
        const items = [...problemas(r).map(x => [x, 'err']), ...r.avisos.map(x => [x, 'av'])];
        const h = r.carga?.despues != null ? ` Quedará con ${horas(r.carga.despues)} de ${horas(r.carga.horas)}.` : '';
        resultado(r.valido ? (r.avisos.length ? '' : 'ok') : 'error', r.valido ? (r.avisos.length ? 'Se puede guardar, con avisos:' : `Sin cruces.${h}`) : 'No se puede ubicar aquí:', items);
        if ($('guardarClase')) $('guardarClase').disabled = !r.valido;
      } catch (e) { if (mio === turno) resultado('error', e.message); }
    }, 180);
  }

  const problemas = r => [...r.errores, ...r.cruces.map(c => c.texto)];
  function aplicar(r, quitarId = null) {
    if (quitarId) eventos = eventos.filter(e => e.id !== quitarId);
    if (r.evento) { eventos = eventos.filter(e => e.id !== r.evento.id); eventos.push(r.evento); }
    for (const c of r.cargas ?? []) cargas.set(c.id, c);
  }
  const deEvento = e => ({ id_carga: e.id_carga, dia: e.dia, inicio: e.inicio, fin: e.fin, id_aula: e.id_aula });
  const lugar = e => `${DIAS[e.dia]} ${e.inicio}`;

  async function guardarEditor() {
    const antes = editor.id_horario ? eventos.find(e => e.id === editor.id_horario) : null;
    const b = $('guardarClase'); b.disabled = true;
    try {
      const r = await api(API, { accion: 'guardar', ...cuerpo(editor) });
      aplicar(r);
      const c = cargas.get(r.evento.id_carga); editor = null; elegido = null;
      irAEventoSiHaceFalta(r.evento); pintar();
      // Si a la carga le quedan horas, el editor sigue abierto con ella.
      if (!antes && c && pendiente(c)) { abrirEditor({ id_carga: c.id }); }
      mensaje(antes ? `Clase movida a ${lugar(r.evento)}.` : `Clase ubicada el ${lugar(r.evento)}.`, { accion: { texto: 'Deshacer', hacer: () => antes ? reponer({ ...deEvento(antes), id_horario: antes.id }) : borrar(r.evento.id) } });
    } catch (e) { resultado('error', e.message); b.disabled = false; }
  }
  const irAEventoSiHaceFalta = ev => { if (vista.ver !== 'aula' && !enVista(ev)) irAEvento(ev); };

  async function reponer(b, texto = 'Cambio deshecho.') {
    try { aplicar(await api(API, { accion: 'guardar', ...cuerpo(b) })); editor = null; elegido = null; pintar(); mensaje(texto); } catch (e) { mensaje(e.message, { error: true }); }
  }
  async function borrar(id) {
    try { aplicar(await api(API, { accion: 'eliminar', id_horario: id }), id); editor = null; elegido = null; pintar(); mensaje('Cambio deshecho.'); } catch (e) { mensaje(e.message, { error: true }); }
  }
  async function quitar(ev) {
    try {
      aplicar(await api(API, { accion: 'eliminar', id_horario: ev.id }), ev.id); cerrar();
      mensaje(`Clase retirada: ${ev.asignatura}.`, { accion: { texto: 'Deshacer', hacer: () => reponer(deEvento(ev)) } });
    } catch (e) { mensaje(e.message, { error: true }); }
  }
  async function moverClase(ev, dia, inicio) {
    const antes = eventos.find(e => e.id === ev.id), destino = { ...deEvento(antes), id_horario: antes.id, dia, inicio, fin: hhmm(min(inicio) + min(antes.fin) - min(antes.inicio)) };
    try {
      const p = await api(API, { accion: 'preview', ...cuerpo(destino) });
      if (!p.valido) return mensaje(`No se movió. ${problemas(p)[0]}`, { error: true });
      const r = await api(API, { accion: 'guardar', ...cuerpo(destino) });
      aplicar(r); editor = null; elegido = null; pintar();
      mensaje(`Clase movida a ${lugar(r.evento)}.${p.avisos.length ? ` ${p.avisos[0]}` : ''}`, { accion: { texto: 'Deshacer', hacer: () => reponer({ ...deEvento(antes), id_horario: antes.id }) } });
    } catch (e) { mensaje(e.message, { error: true }); }
  }

  // ---------- Propuesta automática ----------
  const dlg = $('dlgPropuesta'), fp = $('formPropuesta');
  function abrirPropuesta() {
    const l = [...cargas.values()].filter(c => pendiente(c) > 0);
    if (!l.length) return mensaje('No hay horas por ubicar.');
    $('cuantasPropuesta').textContent = `${horas(l.reduce((t, c) => t + pendiente(c), 0))} pendientes en ${plural(l.length, 'carga', 'cargas')}`;
    dlg.showModal();
  }
  async function proponer(op) {
    const b = [$('calcularPropuesta'), $('otraPropuesta')]; b.forEach(x => { x.disabled = true; });
    const texto = b[0].textContent; b[0].textContent = 'Buscando…';
    try {
      const r = await api(API, { accion: 'proponer', periodo: cfg.periodo, ...op });
      propuesta = { bloques: r.bloques, sin_lugar: r.sin_lugar, op }; editor = null; elegido = null;
      if (dlg.open) dlg.close();
      const p = propuesta.bloques[0] && comoEvento('p0', propuesta.bloques[0], 'previa');
      if (p && !propuesta.bloques.some(x => enVista(comoEvento('x', x)))) irAEvento(p); else pintar();
      panelPropuesta(); mostrarPanel();
    } catch (e) { mensaje(e.message, { error: true }); }
    finally { b.forEach(x => { x.disabled = false; }); b[0].textContent = texto; }
  }
  fp.addEventListener('submit', e => { e.preventDefault(); const d = fp.elements; proponer({ desde: d.desde.value, hasta: d.hasta.value, max_bloque: Number(d.max_bloque.value), sabado: d.sabado.checked, semilla: 1 }); });
  $('otraPropuesta').addEventListener('click', () => proponer({ ...propuesta.op, semilla: propuesta.op.semilla + 1 }));
  $('descartarPropuesta').addEventListener('click', () => { propuesta = null; pintar(); });
  $('aceptarPropuesta').addEventListener('click', async e => {
    e.target.disabled = true;
    try {
      const r = await api(API, { accion: 'asignar_lote', periodo: cfg.periodo, bloques: propuesta.bloques });
      eventos = r.eventos; cargas.clear(); r.cargas.forEach(c => cargas.set(c.id, c)); propuesta = null; pintar();
      mensaje(`${plural(r.guardados, 'clase guardada', 'clases guardadas')}.${r.rechazados.length ? ` ${plural(r.rechazados.length, 'no se pudo guardar', 'no se pudieron guardar')} porque el horario cambió.` : ''}`, { error: !r.guardados });
    } catch (x) { mensaje(x.message, { error: true }); } finally { e.target.disabled = false; }
  });
  function pintarBarra() {
    $('barraPropuesta').hidden = !propuesta;
    if (!propuesta) return;
    const n = propuesta.bloques.length;
    $('textoPropuesta').textContent = `${plural(n, 'clase propuesta', 'clases propuestas')}, sin cruces`;
    $('aceptarPropuesta').disabled = !n;
  }
  function panelPropuesta() {
    const porGrupo = new Map();
    propuesta.bloques.forEach((b, i) => { const v = comoEvento(`p${i}`, b); const k = clave(v); if (!porGrupo.has(k)) porGrupo.set(k, []); porGrupo.get(k).push(v); });
    const fila = v => el('li', {}, el('button', { type: 'button', onclick: () => { if (!enVista(v)) ir('ciclo', clave(v)); panelBloquePropuesto(Number(v.id.slice(1))); } },
      el('b', {}, v.asignatura), el('span', { className: 'num' }, `${DIAS[v.dia].slice(0, 3)} ${v.inicio}`), el('span', { className: 'sub' }, `${TIPOS[v.tipo]}, ${v.aula ?? 'sin aula'}, ${v.docente_corto}`)));
    poner(el('h2', {}, 'Propuesta'), el('p', { className: 'nota' }, 'Recorre los ciclos para revisarla. Al guardar, cada clase se valida otra vez.'),
      propuesta.sin_lugar.length ? el('div', { className: 'resultado', style: { 'margin-top': '1rem' } }, el('strong', {}, `${plural(propuesta.sin_lugar.length, 'clase quedó', 'clases quedaron')} sin lugar`),
        el('ul', {}, ...propuesta.sin_lugar.map(s => { const c = cargas.get(s.id_carga); return el('li', { className: 'av' }, `${c.asignatura} ${grupo(c)}, ${horas(s.horas)}: ${s.motivo}`); }))) : '',
      ...[...porGrupo].sort((a, b) => orden(a[0], b[0])).flatMap(([, l]) => [el('h3', { style: { margin: '1.3rem 0 .4rem' } }, grupo(l[0])), el('ul', { className: 'pendientes' }, ...l.map(fila))]));
  }
  function panelBloquePropuesto(i) {
    const v = comoEvento(`p${i}`, propuesta.bloques[i]);
    poner(el('h2', {}, v.asignatura), el('dl', { className: 'ficha' }, ...[['Actividad', TIPOS[v.tipo]], ['Horario', `${DIAS[v.dia]}, ${v.inicio} a ${v.fin}`], ['Docente', v.docente], ['Grupo', grupo(v)], ['Aula', v.aula ?? 'Sin aula']].flatMap(([k, x]) => [el('dt', {}, k), el('dd', {}, x)])),
      el('div', { className: 'acciones', style: { 'margin-top': '1.4rem' } }, el('button', { type: 'button', className: 'btn', onclick: () => { propuesta.bloques.splice(i, 1); if (!propuesta.bloques.length) propuesta = null; pintar(); } }, 'Sacar de la propuesta'),
        el('button', { type: 'button', className: 'enlace tenue', onclick: panelPropuesta }, 'Volver a la lista')));
    mostrarPanel();
  }

  // ---------- Arranque ----------
  document.querySelectorAll('#segmento button').forEach(b => b.addEventListener('click', () => {
    const ref = eventos.find(e => e.id === elegido) ?? cargas.get(editor?.id_carga) ?? eventos.find(enVista);
    ir(b.dataset.ver, ref ? { ciclo: clave(ref), docente: ref.codigo_docente, aula: String(ref.id_aula ?? '') }[b.dataset.ver] : '');
  }));
  $('docente').addEventListener('change', e => ir('docente', e.target.value));
  const paso = n => { const l = docentes(), i = l.findIndex(d => d[0] === vista.id); if (l.length) ir('docente', l[(i + n + l.length) % l.length][0]); };
  $('docAnterior').addEventListener('click', () => paso(-1)); $('docSiguiente').addEventListener('click', () => paso(1));
  $('nuevaClase')?.addEventListener('click', () => abrirEditor({})); $('abrirPropuesta')?.addEventListener('click', abrirPropuesta);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && (editor || elegido) && !document.querySelector('dialog[open]')) cerrar(); });
  addEventListener('beforeunload', e => { if (propuesta) e.preventDefault(); });

  const q = new URLSearchParams(location.search), inicial = cargas.get(cfg.carga);
  if (inicial) {
    ir('ciclo', clave(inicial));
    if (pendiente(inicial)) abrirEditor({ id_carga: inicial.id });
    else { const ev = eventos.find(e => e.id_carga === inicial.id); if (ev) abrirClase(ev); }
  } else ir(['ciclo', 'docente', 'aula', 'todo'].includes(q.get('ver')) ? q.get('ver') : cfg.mi ? 'docente' : 'ciclo', q.get('id') ?? cfg.mi?.codigo ?? '');
  if (cfg.proponer) abrirPropuesta();
})();
