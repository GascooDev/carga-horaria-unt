/* Grilla semanal. Una tesela por clase.
   UNTGrilla.render(caja, eventos, opciones)
   evento:   {id, dia 1-7, inicio 'HH:MM', fin, asignatura, seccion, ciclo, tipo, docente, docente_corto, aula, marca:''|'previa'|'cruce'|'tenue'|'elegida', movible}
             o el que devuelve noLectiva(bloque)
   opciones: mural (sin texto, para ver toda la semana), ver ('ciclo'|'docente'|'aula'|'todo'), sombras [{dia,inicio,fin,clase}],
             onClase(ev), onHueco(dia, 'HH:MM'), onMover(ev, dia, 'HH:MM')
*/
(() => {
  'use strict';
  const { el, TIPOS, grupo } = UNT;
  const DIAS = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
  const min = h => { const [a, b] = String(h).split(':'); return a * 60 + Number(b || 0); };
  const hhmm = m => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;

  // Reparte en carriles las clases que se superponen en un mismo día.
  function carriles(lista, parejo) {
    const orden = [...lista].sort((a, b) => min(a.inicio) - min(b.inicio) || min(b.fin) - min(a.fin));
    const res = new Map(); let g = [], fin = -1, maximo = 1;
    const cerrar = () => {
      const libres = [];
      for (const ev of g) {
        let c = libres.findIndex(f => f <= min(ev.inicio));
        if (c < 0) c = libres.push(0) - 1;
        libres[c] = min(ev.fin); res.set(ev, { c, n: 0 });
      }
      for (const ev of g) res.get(ev).n = libres.length;
      maximo = Math.max(maximo, libres.length);
    };
    for (const ev of orden) {
      if (g.length && min(ev.inicio) >= fin) { cerrar(); g = []; fin = -1; }
      g.push(ev); fin = Math.max(fin, min(ev.fin));
    }
    if (g.length) cerrar();
    if (parejo) for (const v of res.values()) v.n = maximo;
    return res;
  }

  // Bloque de carga no lectiva con la forma de un evento. Su id empieza con "n" para no chocar con el de una clase.
  const noLectiva = b => ({ id: `n${b.id}`, bloque: b, dia: b.dia, inicio: b.inicio, fin: b.fin, tipo: b.actividad ? 'nolec' : 'prep', titulo: b.nombre, lineas: [b.detalle, [b.lugar, b.ambiente].filter(Boolean).join(', ')].filter(Boolean) });

  function descripcion(ev) {
    if (ev.lineas) return [ev.titulo, `${DIAS[ev.dia]} ${ev.inicio} a ${ev.fin}`, ...ev.lineas].join('\n');
    const nota = { previa: 'Propuesta', cruce: 'Con cruce' }[ev.marca];
    return [`${ev.titulo ?? `${ev.asignatura}, ${grupo(ev)}`}`, `${TIPOS[ev.tipo] ?? 'Actividad sin definir'}. ${DIAS[ev.dia]} ${ev.inicio} a ${ev.fin}`,
      ev.docente, ev.aula ? `Ambiente ${ev.aula}` : 'Sin aula', nota].filter(Boolean).join('\n');
  }

  function contenido(ev, ver, alto) {
    const lugar = ev.aula || 'Sin aula';
    const linea = ev.lineas ?? {
      docente: [grupo(ev), lugar], aula: [grupo(ev), ev.docente_corto],
      ciclo: [lugar, ev.docente_corto],
    }[ver] ?? [`${grupo(ev)}, ${lugar}`, ev.docente_corto];
    const nodos = [el('strong', {}, ev.titulo ?? ev.asignatura)];
    const tx = [TIPOS[ev.tipo], ...linea, `${ev.inicio} a ${ev.fin}`].filter(Boolean);
    for (const t of tx.slice(0, Math.max(1, Math.floor((alto - 50) / 17.5)))) nodos.push(el('span', {}, t));
    return nodos;
  }

  function arrastrar(b, ev, op, grid, desde, porHora) {
    b.classList.add('movible');
    b.addEventListener('pointerdown', ini => {
      if (ini.button !== 0 || ini.pointerType === 'touch') return;
      const cols = [...grid.querySelectorAll('.g-col')], dur = min(ev.fin) - min(ev.inicio);
      const agarre = ini.clientY - b.getBoundingClientRect().top;
      let fantasma = null, destino = null;
      const mover = e => {
        if (!fantasma) {
          if (Math.hypot(e.clientX - ini.clientX, e.clientY - ini.clientY) < 6) return;
          fantasma = b.cloneNode(true); fantasma.classList.add('arrastre'); fantasma.style.left = '2px'; fantasma.style.width = 'calc(100% - 4px)';
          b.classList.add('tenue'); document.body.style.cursor = 'grabbing';
        }
        const col = cols.find(c => { const r = c.getBoundingClientRect(); return e.clientX >= r.left && e.clientX < r.right; });
        if (!col) return;
        const r = col.getBoundingClientRect(), n = Number(getComputedStyle(grid).getPropertyValue('--n'));
        const m = Math.max(0, Math.min(n * 60 - dur, Math.round((e.clientY - agarre - r.top) / porHora() * 2) * 30));
        destino = { dia: Number(col.dataset.dia), hora: hhmm(desde + m) };
        fantasma.style.top = `calc(${m / 60} * var(--hora) + 1px)`;
        col.append(fantasma);
      };
      const soltar = e => {
        removeEventListener('pointermove', mover); removeEventListener('pointerup', soltar); removeEventListener('pointercancel', soltar);
        document.body.style.cursor = '';
        if (!fantasma) return;
        fantasma.remove(); b.classList.remove('tenue');
        // El clic que sigue a un arrastre no debe abrir la ficha.
        const frenar = x => { x.stopImmediatePropagation(); x.preventDefault(); };
        b.addEventListener('click', frenar, true);
        setTimeout(() => b.removeEventListener('click', frenar, true), 0);
        if (e.type === 'pointerup' && destino && (destino.dia !== ev.dia || destino.hora !== ev.inicio)) op.onMover(ev, destino.dia, destino.hora);
      };
      addEventListener('pointermove', mover); addEventListener('pointerup', soltar); addEventListener('pointercancel', soltar);
    });
  }

  function render(caja, eventos, op = {}) {
    let desde = op.desde ?? 7 * 60, hasta = op.hasta ?? 20 * 60;
    for (const e of eventos) { desde = Math.min(desde, Math.floor(min(e.inicio) / 60) * 60); hasta = Math.max(hasta, Math.ceil(min(e.fin) / 60) * 60); }
    const ultimo = Math.max(op.dias ?? 6, ...eventos.map(e => Number(e.dia)));
    const dias = DIAS.map((_, i) => i).slice(1, ultimo + 1), n = (hasta - desde) / 60;
    const grid = el('div', { className: `g ${op.mural ? `mural ${caja.querySelector('.mural') ? '' : 'entra'}` : ''}`, style: { '--dias': dias.length, '--n': n } });
    grid.append(el('div'));
    for (const d of dias) {
      const suma = eventos.filter(e => Number(e.dia) === d && !['tenue', 'previa', 'cruce'].includes(e.marca)).reduce((t, e) => t + (min(e.fin) - min(e.inicio)) / 60, 0);
      grid.append(el('div', { className: 'g-dia' }, DIAS[d], suma ? el('small', {}, UNT.horas(suma)) : null));
    }
    const eje = el('div', { className: 'g-horas', 'aria-hidden': 'true' });
    for (let h = 0; h <= n; h += op.mural ? 2 : 1) eje.append(el('span', { style: { top: `calc(${h} * var(--hora))` } }, hhmm(desde + h * 60)));
    grid.append(eje);
    const porHora = () => grid.querySelector('.g-col').getBoundingClientRect().height / n;
    const remPx = parseFloat(getComputedStyle(document.documentElement).fontSize);

    for (const d of dias) {
      const col = el('div', { className: 'g-col', dataset: { dia: d }, role: 'group', 'aria-label': DIAS[d] });
      for (const s of op.sombras ?? []) if (s.dia === d && min(s.fin) > desde && min(s.inicio) < hasta) {
        const a = Math.max(desde, min(s.inicio)), z = Math.min(hasta, min(s.fin));
        col.append(el('div', { className: `g-sombra ${s.clase ?? ''}`, style: { top: `calc(${(a - desde) / 60} * var(--hora))`, height: `calc(${(z - a) / 60} * var(--hora))` } }));
      }
      if (op.onHueco) for (let h = 0; h < n; h++) {
        const t = hhmm(desde + h * 60);
        col.append(el('button', { type: 'button', className: 'g-hueco', tabIndex: -1, style: { top: `calc(${h} * var(--hora))` }, 'aria-label': `Nuevo bloque, ${DIAS[d]} ${t}`, onclick: () => op.onHueco(d, t) }, t));
      }
      const delDia = eventos.filter(e => Number(e.dia) === d), pos = carriles(delDia, op.mural);
      delDia.sort((a, b) => min(a.inicio) - min(b.inicio) || pos.get(a).c - pos.get(b).c);
      delDia.forEach((ev, i) => {
        const { c, n: total } = pos.get(ev), dur = (min(ev.fin) - min(ev.inicio)) / 60;
        const b = el(op.mural && !op.onClase ? 'div' : 'button', {
          className: `tesela ${String(ev.tipo ?? '').toLowerCase()} ${ev.marca ?? ''}`,
          dataset: { punta: descripcion(ev), id: ev.id },
          style: { top: `calc(${(min(ev.inicio) - desde) / 60} * var(--hora) + 1px)`, height: `calc(${dur} * var(--hora) - 2px)`,
            left: `calc(${100 / total * c}% + 1px)`, width: `calc(${100 / total}% - 2px)`, '--i': i * 3 + d * 14 },
        });
        if (b.type !== undefined) { b.type = 'button'; b.setAttribute('aria-label', descripcion(ev).replaceAll('\n', '. ')); }
        const mudo = op.mural || total > 3;
        if (mudo) b.classList.add('muda');
        else {
          const alto = dur * 3.35 * remPx;
          if (total > 1) b.classList.add('minima');
          b.style.setProperty('--lineas', alto < 60 ? 1 : total > 1 ? 3 : 2);
          b.append(...contenido(ev, op.ver, alto));
        }
        if (op.onClase) b.addEventListener('click', () => op.onClase(ev));
        if (op.onMover && ev.movible) arrastrar(b, ev, op, grid, desde, porHora);
        col.append(b);
      });
      grid.append(col);
    }

    // En pantallas angostas se ve un día a la vez.
    const partes = [];
    if (!op.mural) {
      const elegir = d => {
        caja.dataset.dia = d;
        grid.querySelectorAll('.g-col').forEach(c => c.classList.toggle('activa', Number(c.dataset.dia) === d));
        tabs.querySelectorAll('button').forEach((b, i) => b.setAttribute('aria-pressed', dias[i] === d));
      };
      const tabs = el('div', { className: 'g-tabs' }, ...dias.map(d => el('button', { type: 'button', 'aria-label': DIAS[d], onclick: () => elegir(d) }, DIAS[d].slice(0, 3))));
      const hoy = new Date().getDay();
      elegir(Number(caja.dataset.dia) || (dias.includes(hoy) ? hoy : 1));
      partes.push(tabs);
    }
    const marco = el('div', { className: 'g-caja' }, grid), izq = caja.querySelector('.g-caja')?.scrollLeft ?? 0;
    caja.replaceChildren(...partes, marco); marco.scrollLeft = izq;
  }

  window.UNTGrilla = { render, noLectiva, DIAS, min, hhmm };
})();
