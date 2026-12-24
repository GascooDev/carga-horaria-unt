/* Jornada: actividades no lectivas y su horario semanal. */
(() => {
  'use strict';
  const { $, el } = UNT, cfg = window.UNT_JORNADA, dlg = $('dlgActividad'), form = dlg.querySelector('form'), campo = n => form.elements.namedItem(n);
  const caja = $('lCargo'), limite = $('nLimite');
  const n = h => `${Number(h)} h`;

  // El cargo depende de la actividad y, a su vez, fija el límite de horas.
  function rubro(cargo = '') {
    const r = campo('rubro').value, inv = r === 'INVESTIGACION';
    const lista = inv ? Object.entries(cfg.investigadores) : Object.entries(cfg.cargos).filter(([, c]) => c.rubro === r).map(([k, c]) => [k, c.nombre]);
    caja.hidden = !lista.length;
    caja.firstElementChild.textContent = inv ? 'Reconocimiento como investigador' : 'Cargo';
    campo('cargo').replaceChildren(el('option', { value: '' }, inv ? 'Ninguno' : 'Otro, lo describo abajo'), ...lista.map(([k, t]) => el('option', { value: k }, t)));
    campo('cargo').value = cargo;
    campo('descripcion').placeholder = cfg.ejemplos[r] ?? '';
    aviso();
  }
  function aviso() {
    const r = campo('rubro').value, k = campo('cargo').value, c = cfg.cargos[k];
    campo('descripcion').required = !c;
    const max = c ? c.max : cfg.topes[k] ?? cfg.maximos?.[r];
    limite.textContent = c ? `Máximo ${n(c.max)}. Con este cargo, sus clases mínimas son ${n(c.min)}.` : max ? `Máximo ${n(max)} por semana.` : '';
    return max;
  }
  campo('rubro').addEventListener('change', () => rubro());
  campo('cargo').addEventListener('change', () => { const m = aviso(); if (campo('cargo').value && m) campo('horas').value = m; });

  function abrir(a = {}) {
    form.reset();
    $('tActividad').textContent = a.id ? 'Editar actividad' : 'Agregar actividad';
    for (const k of ['id', 'rubro', 'horas', 'descripcion', 'documento']) campo(k).value = a[k] ?? '';
    rubro(a.cargo ?? '');
    dlg.showModal();
    (a.rubro ? campo('descripcion') : campo('rubro')).focus();
  }
  document.querySelectorAll('[data-actividad]').forEach(b => b.addEventListener('click', () => abrir(b.dataset.actividad ? JSON.parse(b.dataset.actividad) : {})));
  document.querySelectorAll('[data-nueva]').forEach(b => b.addEventListener('click', () => abrir({ rubro: b.dataset.nueva, horas: b.dataset.horas })));

  document.querySelector('[data-preparacion]').addEventListener('click', e => {
    const d = $('dlgPreparacion'); d.querySelector('[name=horas]').value = e.target.dataset.preparacion; d.showModal();
  });

  // ---------- Horario semanal ----------
  const { min, hhmm } = UNTGrilla, dlgB = $('dlgBloque'), fb = dlgB.querySelector('form'), c = k => fb.elements.namedItem(k), error = $('errorBloque');
  let bloques = cfg.bloques;
  const total = l => l.reduce((t, b) => t + b.horas, 0);
  const libres = (a, salvo = 0) => a.horas - total(bloques.filter(b => b.actividad === a.id && b.id !== salvo));
  const nombre = a => a.detalle ? `${a.nombre}: ${a.detalle}` : a.nombre;
  const llamar = async datos => {
    const r = await UNT.api('api/no_lectiva.php', { codigo_docente: cfg.codigo, periodo: cfg.periodo, ...datos });
    bloques = r.bloques; pintar(r.avisos); return r;
  };

  function pintar(avisos) {
    UNTGrilla.render($('grilla'), [...cfg.clases, ...bloques.map(b => ({ ...UNTGrilla.noLectiva(b), movible: true }))], {
      ver: 'docente', onHueco: (dia, inicio) => abrirBloque({ dia, inicio }), onClase: ev => ev.bloque ? abrirBloque(ev.bloque) : verClase(ev), onMover: mover,
    });
    $('porUbicar').replaceChildren(...cfg.actividades.filter(a => a.horas > 0).map(a => {
      const h = a.horas - libres(a);
      return el('li', {}, el('button', { type: 'button', className: h >= a.horas ? 'lista' : '', onclick: () => abrirBloque({ actividad: a.id }) }, el('b', {}, nombre(a)), el('span', { className: 'num' }, `${h} de ${n(a.horas)}`)));
    }));
    $('ubicar').disabled = !cfg.actividades.some(a => libres(a) > 0);
    if (!avisos) return;
    const l = $('avisos'); l.hidden = !avisos.length; if ($('sinAvisos')) $('sinAvisos').hidden = avisos.length > 0;
    l.replaceChildren(...avisos.map(([t, grave]) => el('li', {}, el('span', { className: grave ? 'grave' : '' }, t))));
  }
  const verClase = ev => {
    if (cfg.personal) location.href = `horarios.php?${new URLSearchParams({ periodo: cfg.periodo, ver: 'docente', id: cfg.codigo })}`;
    else UNT.mensaje(`${ev.asignatura}: Dirección ubica las clases en Horarios.`);
  };
  const horasDe = (desde, hasta, valor) => { const l = []; for (let m = desde; m <= hasta; m += 30) l.push(new Option(hhmm(m), hhmm(m), false, hhmm(m) === valor)); return l; };

  function abrirBloque(b) {
    const lista = cfg.actividades.filter(a => libres(a, b.id) > 0 || a.id === b.actividad);
    if (!lista.length) return UNT.mensaje(cfg.actividades.some(a => a.horas > 0) ? 'Todas las horas no lectivas ya tienen día y hora.' : 'Agrega primero una actividad con horas.');
    const a = lista.find(x => x.id === b.actividad) ?? lista[0];
    $('tBloque').textContent = b.id ? 'Cambiar actividad' : 'Ubicar actividad'; $('quitarBloque').hidden = !b.id; error.hidden = true;
    c('actividad').replaceChildren(...lista.map(x => new Option(`${nombre(x)} (${n(Math.max(0, libres(x, b.id)))} por ubicar)`, x.id, false, x === a)));
    const inicio = b.inicio ?? '08:00', fin = b.fin ?? hhmm(Math.min(1380, min(inicio) + 60 * Math.max(.5, Math.min(2, libres(a)))));
    c('id').value = b.id ?? ''; c('dia').value = b.dia ?? '';
    c('inicio').replaceChildren(...horasDe(420, 1350, inicio)); c('fin').replaceChildren(...horasDe(450, 1380, fin));
    // Se propone el lugar de la última vez: casi siempre es la misma oficina.
    const previo = b.id ? b : bloques.at(-1) ?? { lugar: cfg.lugar, ambiente: '' };
    c('lugar').value = previo.lugar; c('ambiente').value = previo.ambiente;
    dlgB.showModal();
  }
  c('inicio').addEventListener('focus', e => { e.target.dataset.antes = e.target.value; });
  c('inicio').addEventListener('change', e => {
    const dur = Math.max(30, min(c('fin').value) - min(e.target.dataset.antes ?? e.target.value)); e.target.dataset.antes = e.target.value;
    c('fin').value = hhmm(Math.min(1380, min(e.target.value) + dur));
  });
  fb.addEventListener('submit', async e => {
    e.preventDefault(); const b = fb.querySelector('.principal'); b.disabled = true; error.hidden = true;
    try { const r = await llamar({ accion: 'guardar', ...Object.fromEntries(new FormData(fb)) }); dlgB.close(); UNT.mensaje(r.mensaje); }
    catch (x) { error.textContent = x.message; error.hidden = false; } finally { b.disabled = false; }
  });
  const datos = b => ({ actividad: b.actividad, dia: b.dia, inicio: b.inicio, fin: b.fin, lugar: b.lugar, ambiente: b.ambiente });
  const deshacer = d => ({ accion: { texto: 'Deshacer', hacer: () => llamar({ accion: 'guardar', ...d }).then(() => UNT.mensaje('Cambio deshecho.')).catch(x => UNT.mensaje(x.message, { error: true })) } });
  $('quitarBloque').addEventListener('click', async () => {
    const b = bloques.find(x => x.id === Number(c('id').value));
    try { const r = await llamar({ accion: 'quitar', id: b.id }); dlgB.close(); UNT.mensaje(r.mensaje, deshacer(datos(b))); }
    catch (x) { error.textContent = x.message; error.hidden = false; }
  });
  async function mover(ev, dia, inicio) {
    const b = ev.bloque;
    try { await llamar({ accion: 'guardar', ...datos(b), id: b.id, dia, inicio, fin: hhmm(min(inicio) + min(b.fin) - min(b.inicio)) }); UNT.mensaje('Actividad cambiada de hora.', deshacer({ ...datos(b), id: b.id })); }
    catch (x) { UNT.mensaje(`No se movió. ${x.message}`, { error: true }); }
  }
  $('ubicar').addEventListener('click', () => abrirBloque({}));
  pintar();
  if ($('disponibilidad')) $('disponibilidad').append(UNTDisponibilidad(cfg.codigo, [{ id: cfg.periodo, nombre: cfg.periodoNombre }]));
})();
