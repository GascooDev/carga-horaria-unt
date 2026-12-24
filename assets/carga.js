/* Carga: filtros de la tabla, cambio de horas y datos de las secciones. */
(() => {
  'use strict';
  const { $, normal, plural } = UNT, filas = [...document.querySelectorAll('#tCargas tr[data-texto]')];
  filas.forEach(f => { f.buscable = normal(f.dataset.texto); });
  const filtrar = () => {
    const t = normal($('fTexto').value).split(/\s+/), e = $('fEstado').value, a = $('fAvance').value;
    let n = 0;
    for (const f of filas) { f.hidden = !(t.every(x => f.buscable.includes(x)) && (!e || f.dataset.estado === e) && (!a || f.dataset.avance === a)); n += !f.hidden; }
    $('cuenta').textContent = n === filas.length ? plural(n, 'carga', 'cargas') : `${n} de ${plural(filas.length, 'carga', 'cargas')}`;
    $('sinFilas').hidden = n > 0 || !filas.length;
  };
  $('fTexto').addEventListener('input', filtrar); $('fEstado').addEventListener('change', filtrar); $('fAvance').addEventListener('change', filtrar);
  filtrar();
  const dlg = $('dlgHoras');
  document.querySelectorAll('[data-horas]').forEach(b => b.addEventListener('click', () => {
    const f = dlg.querySelector('form').elements;
    f.id_carga.value = b.dataset.horas; f.horas_semanales.value = b.dataset.valor; $('nHoras').textContent = b.dataset.nombre;
    dlg.showModal(); f.horas_semanales.select();
  }));

  // ---------- Secciones ----------
  const form = $('formSecciones'); if (!form) return;
  const secciones = [...form.querySelectorAll('tr[data-de]')], cabezas = [...form.querySelectorAll('tr[data-grupo]')], campos = [...form.querySelectorAll('tbody select, tbody input')];
  secciones.forEach(f => { f.buscable = normal(f.dataset.texto); });
  const inicial = c => c.tagName === 'SELECT' ? ([...c.options].find(o => o.defaultSelected)?.value ?? '') : c.defaultValue;
  const cambiados = () => campos.filter(c => c.value !== inicial(c) || !c.validity.valid);
  const ver = () => {
    const t = normal($('sTexto').value).split(/\s+/), vivos = new Set();
    for (const f of secciones) { f.hidden = !(t.every(x => f.buscable.includes(x)) && (!$('sFaltan')?.checked || 'falta' in f.dataset)); if (!f.hidden) vivos.add(f.dataset.de); }
    cabezas.forEach(c => { c.hidden = !vivos.has(c.dataset.grupo); }); $('sSin').hidden = vivos.size > 0;
  };
  const contar = () => { const n = new Set(cambiados().map(c => c.closest('tr'))).size; $('sCambios').textContent = n ? `${plural(n, 'sección', 'secciones')} sin guardar` : ''; };
  $('sTexto').addEventListener('input', ver); $('sFaltan')?.addEventListener('change', ver);
  $('sTexto').addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
  $('sObligatorio')?.addEventListener('click', () => { for (const f of secciones) if (!f.hidden) { const s = f.querySelector('select'); if (!s.value) s.value = f.cells[1].textContent.trim() === 'R' ? 'R' : 'O'; } contar(); });
  form.addEventListener('input', contar);
  let enviado = false;
  form.addEventListener('submit', () => { const c = new Set(cambiados()); campos.forEach(x => { x.disabled = !c.has(x); }); enviado = true; });
  addEventListener('pageshow', () => { campos.forEach(x => { x.disabled = false; }); enviado = false; contar(); });
  addEventListener('beforeunload', e => { if (!enviado && cambiados().length) e.preventDefault(); });
})();
