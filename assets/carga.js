/* Carga: filtros de la tabla y cambio de horas. */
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
})();
