/* Cuentas: elegir el tipo de cuenta al aprobar o cambiar un acceso. */
(() => {
  'use strict';
  const { $ } = UNT, dlg = $('dlgPermiso'), f = dlg.querySelector('form').elements, ficha = $('lFicha');
  const ver = () => { const d = f.rol.value === 'DOCENTE'; ficha.hidden = !d; f.codigo_docente.required = d; };
  dlg.addEventListener('change', ver);
  document.querySelectorAll('[data-permiso]').forEach(b => b.addEventListener('click', () => {
    const c = JSON.parse(b.dataset.permiso);
    f.accion.value = c.accion; f.id_usuario.value = c.id; f.rol.value = c.accion === 'aprobar' && c.rol === 'ADMIN' ? 'DOCENTE' : c.rol; f.codigo_docente.value = c.docente;
    $('tPermiso').textContent = c.accion === 'aprobar' ? 'Aprobar cuenta' : 'Cambiar tipo de cuenta';
    $('nPermiso').textContent = `${c.nombre}, usuario ${c.usuario}`;
    dlg.querySelector('.principal').textContent = c.accion === 'aprobar' ? 'Aprobar' : 'Guardar';
    ver(); dlg.showModal();
  }));
})();
