/* Base compartida: menú, tema, solicitudes, mensajes, confirmaciones y etiquetas flotantes. */
window.UNT = (() => {
  'use strict';
  const raiz = document.documentElement;
  const $ = id => document.getElementById(id);

  // Crea un elemento: el('li', {className:'x', onclick:f}, 'texto', otroNodo)
  const el = (etiqueta, props = {}, ...hijos) => {
    const n = document.createElement(etiqueta);
    for (const [k, v] of Object.entries(props)) {
      if (k === 'dataset') Object.assign(n.dataset, v);
      else if (k === 'style') for (const [p, x] of Object.entries(v)) n.style.setProperty(p, x);
      else if (k in n) n[k] = v;
      else n.setAttribute(k, v);
    }
    n.append(...hijos.filter(h => h !== null && h !== undefined && h !== false));
    return n;
  };

  // --- Tema
  $('cambiarTema')?.addEventListener('click', () => {
    const t = raiz.dataset.theme === 'dark' ? 'light' : 'dark';
    raiz.dataset.theme = t;
    try { localStorage.setItem('unt-tema', t); } catch { /* sin almacenamiento, el cambio dura esta página */ }
  });

  // --- Menú en pantallas angostas
  const nav = $('nav'), abrir = $('abrirMenu');
  const menu = v => { nav.classList.toggle('abierto', v); abrir.setAttribute('aria-expanded', v); };
  abrir?.addEventListener('click', () => menu(!nav.classList.contains('abierto')));
  document.addEventListener('click', e => { if (nav?.classList.contains('abierto') && !e.target.closest('.barra')) menu(false); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && nav?.classList.contains('abierto')) { menu(false); abrir.focus(); } });

  document.querySelectorAll('select[data-enviar]').forEach(s => s.addEventListener('change', () => s.form.requestSubmit()));
  document.querySelectorAll('[data-imprimir]').forEach(b => b.addEventListener('click', () => window.print()));

  // --- Solicitudes a la API
  async function api(url, datos) {
    let r, j;
    const op = { credentials: 'same-origin', cache: 'no-store' };
    if (datos) Object.assign(op, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.body.dataset.csrf }, body: JSON.stringify(datos) });
    try { r = await fetch(url, op); } catch { throw new Error('No hay conexión con el servidor.'); }
    try { j = await r.json(); } catch { throw new Error('El servidor respondió algo inesperado. Recarga la página.'); }
    if (r.status === 401) { location.href = 'login.php'; }
    if (!r.ok || !j.ok) throw new Error(j.error || 'No se pudo completar la operación.');
    return j;
  }

  // --- Mensaje breve, con acción opcional (por ejemplo, Deshacer)
  let caja, reloj;
  function mensaje(texto, { error = false, accion = null } = {}) {
    caja?.remove(); clearTimeout(reloj);
    caja = el('div', { className: `tostada ${error ? 'error' : ''}`, role: error ? 'alert' : 'status' }, el('span', {}, texto));
    if (accion) caja.append(el('button', { type: 'button', onclick: () => { caja.remove(); accion.hacer(); } }, accion.texto));
    // Un diálogo abierto queda por encima de la página: el mensaje va dentro de él.
    ([...document.querySelectorAll('dialog[open]')].pop() ?? document.body).append(caja);
    reloj = setTimeout(() => caja.remove(), accion ? 9000 : 4500);
  }

  // --- Confirmación. Devuelve una promesa con true o false.
  function confirmar(titulo, texto, boton, peligro = false) {
    return new Promise(listo => {
      const d = el('dialog', { className: 'angosto' },
        el('form', { method: 'dialog', className: 'dialogo-cuerpo' }, el('h2', {}, titulo), el('p', {}, texto),
          el('div', { className: 'dialogo-pie' }, el('button', { className: 'btn', value: 'no' }, 'Cancelar'),
            el('button', { className: `btn ${peligro ? 'peligro' : 'principal'}`, value: 'si' }, boton))));
      d.addEventListener('close', () => { listo(d.returnValue === 'si'); d.remove(); });
      document.body.append(d); d.showModal();
    });
  }
  document.querySelectorAll('form[data-confirmar]').forEach(f => f.addEventListener('submit', async e => {
    if (f.dataset.confirmado) return;
    e.preventDefault();
    if (await confirmar(f.dataset.confirmar, f.dataset.detalle || '', f.dataset.boton || 'Continuar', f.dataset.peligro !== undefined)) { f.dataset.confirmado = 1; f.submit(); }
  }));
  document.querySelectorAll('dialog').forEach(d => {
    d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-cerrar]')) d.close(); });
  });

  // --- Etiqueta flotante para [data-punta]
  const punta = el('div', { className: 'punta', hidden: true, role: 'tooltip' });
  document.body.append(punta);
  const mostrar = (n, x, y) => {
    (n.closest('dialog') ?? document.body).append(punta);
    punta.textContent = n.dataset.punta; punta.hidden = false;
    const r = punta.getBoundingClientRect();
    punta.style.left = `${Math.min(innerWidth - r.width - 8, Math.max(8, x - r.width / 2))}px`;
    punta.style.top = `${y - r.height - 14 < 8 ? y + 20 : y - r.height - 14}px`;
  };
  // Las teselas con texto esperan un momento: la etiqueta solo amplía lo que ya se lee.
  let demora, sobre = null;
  document.addEventListener('pointermove', e => {
    const n = e.pointerType === 'mouse' && !e.buttons && e.target.closest?.('[data-punta]');
    if (!n) { clearTimeout(demora); sobre = null; punta.hidden = true; return; }
    if (n === sobre) { if (!punta.hidden) mostrar(n, e.clientX, e.clientY); return; }
    clearTimeout(demora); sobre = n; punta.hidden = true;
    const ver = () => { if (n.isConnected) mostrar(n, e.clientX, e.clientY); };
    if (n.matches('.tesela:not(.muda)')) demora = setTimeout(ver, 600); else ver();
  });
  document.addEventListener('pointerdown', () => { clearTimeout(demora); punta.hidden = true; });
  document.addEventListener('focusin', e => {
    const n = e.target.closest?.('[data-punta]');
    if (n && n.matches(':focus-visible')) { const r = n.getBoundingClientRect(); mostrar(n, r.left + r.width / 2, r.top); } else punta.hidden = true;
  });
  addEventListener('scroll', () => { punta.hidden = true; }, { passive: true });

  const normal = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const horas = h => `${Math.round(h * 100) / 100} h`;
  const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;
  const TIPOS = { TEORIA: 'Teoría', PRACTICA: 'Práctica', LABORATORIO: 'Laboratorio' };
  const ROMANOS = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
  const grupo = o => o.ciclo ? `${ROMANOS[o.ciclo] ?? o.ciclo}-${o.seccion}` : o.seccion;

  return { $, el, api, mensaje, confirmar, normal, horas, plural, grupo, TIPOS, ROMANOS };
})();
