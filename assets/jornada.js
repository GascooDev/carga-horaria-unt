/* Jornada: diálogo de actividades no lectivas. */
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
})();
