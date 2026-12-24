/* Inicio: mosaico de la semana. */
(() => {
  'use strict';
  const caja = document.getElementById('mural');
  if (caja) UNTGrilla.render(caja, window.UNT_MURAL, { mural: true });
})();
