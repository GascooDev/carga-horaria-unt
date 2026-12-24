/* Disponibilidad de un docente: se pinta arrastrando. La usan la ficha de Docentes y la jornada del propio docente. */
(() => {
  'use strict';
  const { el, api, mensaje, confirmar } = UNT;
  const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
  const ESTADOS = [['', 'Disponible', '·'], ['PREFERIDA', 'Preferida', '+'], ['NO_DISPONIBLE', 'No disponible', '×']];
  const intentar = async f => { try { await f(); } catch (e) { mensaje(e.message, { error: true }); } };
  window.UNTDisponibilidad = (codigo, periodos) => {
    let pincel = 'NO_DISPONIBLE', sucio = false, periodo = periodos[0].id, otras = [];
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
    } }, ...periodos.map(p => new Option(p.nombre, p.id)));
    intentar(cargar);
    return el('section', { className: 'pila' }, el('div', {}, el('h3', {}, 'Disponibilidad'), el('p', { className: 'nota' }, 'Marca las horas arrastrando sobre ellas. La propuesta automática evita las no disponibles y busca las preferidas.')),
      el('div', { className: 'acciones' }, seg, periodos.length > 1 ? sel : null), dispo, guardar);
  };
})();
