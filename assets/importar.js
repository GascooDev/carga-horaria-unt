/* Importar: vista previa en la grilla y selección de filas. */
(() => {
  'use strict';
  const { $, confirmar, plural } = UNT, eventos = window.UNT_IMPORT, filtro = $('fDocenteImp');
  const checks = [...document.querySelectorAll('.chk-fila:not(:disabled)')], boton = $('btnAsignarImp'), todas = $('marcarTodas');

  function dibujar() {
    const doc = filtro.value, marcadas = new Set([...document.querySelectorAll('.chk-fila:checked')].map(c => c.closest('tr').dataset.fila));
    // Con un docente elegido se ve su semana completa; si no, solo las filas del archivo.
    const lista = eventos.filter(e => doc ? String(e.codigo_docente).toUpperCase() === doc : e.fila).filter(e => !e.fila || !boton || e.marca === 'cruce' || marcadas.has(String(e.fila)));
    $('leyTenue').hidden = !lista.some(e => !e.fila);
    UNTGrilla.render($('grillaImport'), lista, { ver: doc ? 'docente' : 'todo', onClase: ev => {
      const tr = ev.fila && document.querySelector(`tr[data-fila="${ev.fila}"]`);
      if (!tr) return;
      tr.scrollIntoView({ block: 'center' }); tr.classList.add('fila-destello'); setTimeout(() => tr.classList.remove('fila-destello'), 1800);
    } });
  }
  const contar = () => {
    if (!boton) return;
    const n = checks.filter(c => c.checked).length;
    boton.disabled = !n; boton.textContent = n ? `Asignar ${plural(n, 'fila', 'filas')}` : 'Elige alguna fila';
    if (todas) { todas.checked = n === checks.length; todas.indeterminate = n > 0 && n < checks.length; }
  };
  const cambio = () => { contar(); dibujar(); };
  checks.forEach(c => c.addEventListener('change', cambio));
  todas?.addEventListener('change', () => { checks.forEach(c => { c.checked = todas.checked; }); cambio(); });
  filtro.addEventListener('change', dibujar);
  $('formAsignar').addEventListener('submit', async e => {
    e.preventDefault();
    const n = checks.filter(c => c.checked).length;
    if (n && await confirmar('Asignar al horario', `${plural(n, 'fila entrará', 'filas entrarán')} al horario del período. Cada una se valida otra vez antes de guardarse.`, 'Asignar')) { boton.disabled = true; boton.textContent = 'Asignando…'; e.target.submit(); }
  });
  cambio();
})();
