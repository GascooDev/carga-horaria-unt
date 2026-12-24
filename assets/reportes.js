/* Reportes y Jornada: filtros de la tabla. */
(() => {
  'use strict';
  const { $, normal } = UNT, filas = [...document.querySelectorAll('#tReporte tr[data-situacion]')], grupos = [...document.querySelectorAll('#tReporte tr[data-grupo]')];
  const filtrar = () => {
    const q = normal($('rTexto').value).split(/\s+/), d = $('rDepto').value, s = $('rSituacion').value, vivos = new Set();
    for (const f of filas) {
      const x = f.dataset, t = normal(x.texto);
      f.hidden = !(q.every(p => t.includes(p)) && (!d || x.depto === d) && (!s || (s === 'con' ? x.situacion !== 'sin-carga' : x.situacion.split(' ').includes(s))));
      if (!f.hidden) vivos.add(x.depto);
    }
    grupos.forEach(g => { g.hidden = !vivos.has(g.dataset.grupo); });
    $('rSin').hidden = vivos.size > 0 || !filas.length;
  };
  $('rTexto').addEventListener('input', filtrar); $('rDepto').addEventListener('change', filtrar); $('rSituacion').addEventListener('change', filtrar);
  filtrar();
})();
