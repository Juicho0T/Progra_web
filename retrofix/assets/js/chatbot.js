// Asistentes de RetroFix: dibuja la conversación sin interpretar HTML (todo con textContent).
(() => {
  const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };

  function grafica(g) {
    const columnas = g.tipo === 'columnas';
    const box = el('figure', 'chat-chart' + (columnas ? ' is-columns' : ''));
    if (g.titulo) box.append(el('figcaption', '', g.titulo));
    const max = Math.max(1, ...g.datos.map(d => Number(d[1]) || 0));
    const fmt = v => g.moneda ? mxn.format(v / 100) : String(v);
    const list = el('div', 'chat-bars');
    const paso = columnas ? Math.ceil(g.datos.length / 6) : 1;
    g.datos.forEach(([label, value], i) => {
      const row = el('div', 'chat-bar');
      row.title = label + ': ' + fmt(value);
      const pct = Math.max(value > 0 ? 2 : 0, Math.round((Number(value) || 0) * 100 / max));
      const fill = el('span', 'chat-bar-fill');
      if (columnas) fill.style.height = pct + '%'; else fill.style.width = pct + '%';
      const track = el('span', 'chat-bar-track'); track.append(fill);
      row.append(el('span', 'chat-bar-label', columnas && i % paso ? '' : label), track);
      if (!columnas) row.append(el('span', 'chat-bar-value', fmt(value)));
      list.append(row);
    });
    box.append(list);
    return box;
  }

  function tabla(t) {
    const wrap = el('div', 'chat-table');
    const table = el('table'); const thead = el('thead'); const tr = el('tr');
    t.columnas.forEach(c => tr.append(el('th', '', c))); thead.append(tr); table.append(thead);
    const tbody = el('tbody');
    t.filas.forEach(f => { const r = el('tr'); f.forEach(c => r.append(el('td', '', c))); tbody.append(r); });
    table.append(tbody); wrap.append(table); return wrap;
  }

  function mensajeBot(r) {
    const b = el('div', 'chat-msg is-bot');
    let destino = b;
    // Descripción de un juego: portada a la izquierda y texto a la derecha.
    if (r.imagen && /^assets\/images\/juegos\/[A-Za-z0-9_-]+\.(jpg|png|webp)(\?v=\d+)?$/.test(r.imagen)) {
      const fila = el('div', 'chat-product'); const img = el('img'); img.src = r.imagen; img.alt = ''; img.loading = 'lazy';
      destino = el('div'); fila.append(img, destino); b.append(fila);
    }
    (r.texto || []).forEach(p => destino.append(el('p', '', p)));
    if (r.lista && r.lista.length) { const ul = el('ul'); r.lista.forEach(i => ul.append(el('li', '', i))); b.append(ul); }
    if (r.grafica && r.grafica.datos && r.grafica.datos.length) b.append(grafica(r.grafica));
    if (r.tabla && r.tabla.filas && r.tabla.filas.length) b.append(tabla(r.tabla));
    if (r.enlaces && r.enlaces.length) {
      const links = el('div', 'chat-links');
      r.enlaces.forEach(([t, u]) => { if (!/^index\.php\?/.test(u)) return; const a = el('a', '', t); a.href = u; links.append(a); });
      b.append(links);
    }
    return b;
  }

  function iniciar(root) {
    const log = root.querySelector('.chat-log');
    const chips = root.querySelector('.chat-chips');
    const form = root.querySelector('.chat-form');
    const input = form.querySelector('input');
    const enviarBtn = form.querySelector('button');
    const subtitle = root.querySelector('[data-chat-subtitle]');
    const subtituloBase = subtitle.textContent;
    let cargado = false, ocupado = false;

    const motor = m => { subtitle.textContent = m === 'ia' ? subtituloBase + ' · IA local' : subtituloBase; };
    const alFinal = () => { log.scrollTop = log.scrollHeight; };
    const estadoBoton = () => { enviarBtn.disabled = ocupado || !input.value.trim(); };
    const sugerencias = list => {
      chips.replaceChildren();
      (list || []).slice(0, 3).forEach(s => { const c = el('button', 'chat-chip', s); c.type = 'button'; c.addEventListener('click', () => enviar(s)); chips.append(c); });
    };
    const pintar = (rol, data) => {
      log.append(rol === 'u' ? el('div', 'chat-msg is-user', data) : mensajeBot(data));
      if (rol === 'b') sugerencias(data.sugerencias);
    };

    async function api(campos) {
      const body = new FormData();
      body.append('csrf', root.dataset.csrf); body.append('bot', root.dataset.bot);
      Object.entries(campos).forEach(([k, v]) => body.append(k, v));
      const res = await fetch(root.dataset.endpoint, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
      let json = null; try { json = await res.json(); } catch (e) { /* respuesta no JSON */ }
      if (!res.ok || !json || !json.ok) throw new Error((json && json.error) || 'No hay conexión con el asistente.');
      return json;
    }

    async function cargar(op = 'historial') {
      try {
        const j = await api({ op });
        motor(j.motor);
        log.replaceChildren(); j.historial.forEach(([rol, d]) => pintar(rol, d)); cargado = true; alFinal();
      } catch (e) { log.replaceChildren(el('div', 'chat-msg is-error', e.message)); }
    }

    async function enviar(texto) {
      texto = texto.trim();
      if (!texto || ocupado) return;
      ocupado = true; estadoBoton();
      pintar('u', texto); input.value = ''; chips.replaceChildren();
      const escribiendo = el('div', 'chat-typing'); escribiendo.append(el('i'), el('i'), el('i')); escribiendo.setAttribute('aria-label', 'Escribiendo');
      log.append(escribiendo); alFinal();
      const pensando = setTimeout(() => escribiendo.append(el('span', '', 'Pensando…')), 3000);
      let respuesta = null;
      try {
        const [j] = await Promise.all([api({ op: 'mensaje', mensaje: texto }), new Promise(r => setTimeout(r, 250))]);
        motor(j.motor);
        respuesta = mensajeBot(j.respuesta);
        escribiendo.replaceWith(respuesta);
        sugerencias(j.respuesta.sugerencias);
      } catch (e) { escribiendo.replaceWith(el('div', 'chat-msg is-error', e.message)); }
      clearTimeout(pensando);
      // Respuestas largas: se muestra su inicio en lugar de saltar al final.
      if (respuesta && respuesta.offsetHeight > log.clientHeight * 0.7) log.scrollTop = respuesta.offsetTop - 16; else alFinal();
      ocupado = false; estadoBoton(); input.focus({ preventScroll: true });
    }

    input.addEventListener('input', estadoBoton);
    form.addEventListener('submit', e => { e.preventDefault(); enviar(input.value); });
    root.querySelector('[data-chat-reset]')?.addEventListener('click', () => cargar('reiniciar'));
    root.chat = { abrir: () => { if (!cargado) cargar(); setTimeout(() => input.focus({ preventScroll: true }), 60); }, enviar };
  }

  document.querySelectorAll('[data-chat]').forEach(iniciar);

  // Botón flotante.
  const widget = document.querySelector('[data-chat-widget]');
  if (widget) {
    const fab = widget.querySelector('.chat-fab'); const pop = widget.querySelector('.chat-popover'); const chat = pop.querySelector('[data-chat]');
    const abrir = open => {
      pop.hidden = !open; widget.classList.toggle('is-open', open); document.documentElement.classList.toggle('chat-abierto', open);
      fab.setAttribute('aria-expanded', String(open)); fab.setAttribute('aria-label', open ? 'Cerrar asistente' : 'Abrir asistente');
      if (open) chat.chat.abrir(); else fab.focus();
    };
    fab.addEventListener('click', () => abrir(pop.hidden));
    chat.querySelector('[data-chat-close]').addEventListener('click', () => abrir(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !pop.hidden) abrir(false); });
  }

  // Página del asistente: selector entre el asistente del equipo y el de clientes.
  const stage = document.querySelector('.assistant-stage');
  if (stage) {
    stage.querySelectorAll('[data-chat-close]').forEach(b => b.remove());
    const tabs = [...document.querySelectorAll('.assistant-switch [data-tab]')];
    const mostrar = id => {
      stage.querySelectorAll('[data-chat]').forEach(c => { c.hidden = c.id !== id; });
      tabs.forEach(t => t.setAttribute('aria-selected', String(t.dataset.tab === id)));
      document.getElementById(id).chat.abrir();
    };
    tabs.forEach(t => t.addEventListener('click', () => mostrar(t.dataset.tab)));
    mostrar(tabs[0] ? tabs[0].dataset.tab : stage.querySelector('[data-chat]').id);
    // Si el menú superior empuja el chat fuera de la pantalla, se alinea la sección bajo la cabecera fija.
    const pagina = document.querySelector('.assistant-page');
    if (stage.getBoundingClientRect().bottom > window.innerHeight) {
      const cabecera = document.querySelector('.global-header')?.offsetHeight || 0;
      window.scrollTo({ top: window.scrollY + pagina.getBoundingClientRect().top - cabecera - 16, behavior: 'instant' });
    }
  }
})();
