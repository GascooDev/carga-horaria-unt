/* Aulas: un mismo diálogo para agregar y editar. */
(() => {
  'use strict';
  const { $ } = UNT, dlg = $('dlgAula'), f = dlg.querySelector('form');
  const abrir = (titulo, a) => {
    f.reset(); f.elements.id_aula.value = '';
    if (a) for (const k of ['id_aula', 'codigo_aula', 'descripcion', 'capacidad', 'tipo']) f.elements[k].value = a[k] ?? '';
    if (a) f.elements.activa.checked = Boolean(a.activa);
    $('tAula').textContent = titulo; dlg.showModal();
  };
  $('nuevaAula').addEventListener('click', () => abrir('Agregar aula'));
  document.querySelectorAll('[data-aula]').forEach(b => b.addEventListener('click', () => { const a = JSON.parse(b.dataset.aula); abrir(`Editar ${a.codigo_aula}`, a); }));
})();
