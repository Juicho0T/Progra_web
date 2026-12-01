// Asistentes de RetroFix: dibuja la conversación sin interpretar HTML (todo con textContent).
(() => {
  const mxn = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };

  function grafica(g) {
    const box = el('figure', 'chat-chart' + (g.tipo === 'columnas' ? ' is-columns' : ''));
    if (g.titulo) box.append(el('figcaption', '', g.titulo));
    const max = Math.max(1, ...g.datos.map(d => Number(d[1]) || 0));
    const fmt = v => g.moneda ? mxn.format(v / 100) : String(v);
    const list = el('div', 'chat-bars');
    const paso = g.tipo === 'columnas' ? Math.ceil(g.datos.length / 7) : 1;
    g.datos.forEach(([label, value], i) => {
      const row = el('div', 'chat-bar');
      row.title = label + ': ' + fmt(value);
      const fill = el('span', 'chat-bar-fill');
      const pct = Math.max(value > 0 ? 3 : 0, Math.round((Number(value) || 0) * 100 / max));
      if (g.tipo === 'columnas') fill.style.height = pct + '%'; else fill.style.width = pct + '%';
      const track = el('span', 'chat-bar-track'); track.append(fill);
      const visible = i % paso === 0 || i === g.datos.length - 1 && paso === 1;
      row.append(el('span', 'chat-bar-label', visible ? label : ''), track);
      if (g.tipo !== 'columnas') row.append(el('span', 'chat-bar-value', fmt(value)));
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

  function burbujaBot(r) {
    const b = el('div', 'chat-msg is-bot');
    if (r.motor === 'ia') b.append(el('small', 'chat-motor-label', 'IA local'));
    (r.texto || []).forEach(p => b.append(el('p', '', p)));
    if (r.lista && r.lista.length) { const ul = el('ul'); r.lista.forEach(i => ul.append(el('li', '', i))); b.append(ul); }
    if (r.grafica && r.grafica.datos && r.grafica.datos.length) b.append(grafica(r.grafica));
    if (r.tabla && r.tabla.filas && r.tabla.filas.length) b.append(tabla(r.tabla));
    if (r.enlaces && r.enlaces.length) {
      const links = el('div', 'chat-links');
      r.enlaces.forEach(([t, u]) => { if (!/^index\.php\?/.test(u)) return; const a = el('a', '', t + ' ›'); a.href = u; links.append(a); });
      b.append(links);
    }
    return b;
  }

  function iniciar(root) {
    const log = root.querySelector('.chat-log');
    const chips = root.querySelector('.chat-chips');
    const form = root.querySelector('.chat-form');
    const input = form.querySelector('input');
    let cargado = false, ocupado = false;
    const subtitle = root.querySelector('[data-chat-subtitle]');
    const originalSubtitle = subtitle.textContent;
    const motor = value => { subtitle.textContent = value === 'ia' ? 'IA local activa' : originalSubtitle; };

    const scroll = () => { log.scrollTop = log.scrollHeight; };
    const sugerencias = list => { chips.replaceChildren(); (list || []).slice(0, 4).forEach(s => { const c = el('button', 'chat-chip', s); c.type = 'button'; c.addEventListener('click', () => enviar(s)); chips.append(c); }); };
    const pintar = (rol, data) => { log.append(rol === 'u' ? el('div', 'chat-msg is-user', data) : burbujaBot(data)); if (rol === 'b') sugerencias(data.sugerencias); };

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
        log.replaceChildren(); j.historial.forEach(([rol, d]) => pintar(rol, d)); cargado = true; scroll();
      } catch (e) { log.replaceChildren(el('div', 'chat-msg is-error', e.message)); }
    }

    async function enviar(texto) {
      texto = texto.trim();
      if (!texto || ocupado) return;
      ocupado = true; form.classList.add('is-busy');
      pintar('u', texto); input.value = ''; chips.replaceChildren();
      const typing = el('div', 'chat-msg is-bot is-typing'); typing.append(el('i'), el('i'), el('i')); typing.setAttribute('aria-label', 'Escribiendo');
      log.append(typing); scroll();
      const pensando = setTimeout(() => { typing.replaceChildren(el('span', '', 'Pensando…')); }, 3000);
      try {
        const [j] = await Promise.all([api({ op: 'mensaje', mensaje: texto }), new Promise(r => setTimeout(r, 350))]);
        clearTimeout(pensando); motor(j.motor); typing.remove(); pintar('b', j.respuesta);
        // Respuestas largas: mostrar su inicio en lugar de saltar al final.
        const ultima = log.lastElementChild;
        if (ultima && ultima.offsetHeight > log.clientHeight * 0.7) { log.scrollTop = ultima.offsetTop - 12; ocupado = false; form.classList.remove('is-busy'); input.focus({ preventScroll: true }); return; }
      } catch (e) { clearTimeout(pensando); typing.remove(); log.append(el('div', 'chat-msg is-error', e.message)); }
      ocupado = false; form.classList.remove('is-busy'); scroll(); input.focus({ preventScroll: true });
    }

    form.addEventListener('submit', e => { e.preventDefault(); enviar(input.value); });
    root.querySelector('[data-chat-reset]')?.addEventListener('click', () => cargar('reiniciar'));
    root.chat = { abrir: () => { if (!cargado) cargar(); setTimeout(() => input.focus({ preventScroll: true }), 60); }, enviar };
    return root;
  }

  const chats = [...document.querySelectorAll('[data-chat]')].map(iniciar);

  // Widget flotante.
  const widget = document.querySelector('[data-chat-widget]');
  if (widget) {
    const fab = widget.querySelector('.chat-fab'); const pop = widget.querySelector('.chat-popover'); const chat = pop.querySelector('[data-chat]');
    const set = open => { pop.hidden = !open; fab.setAttribute('aria-expanded', String(open)); widget.classList.toggle('is-open', open); if (open) chat.chat.abrir(); else fab.focus(); };
    fab.addEventListener('click', () => set(pop.hidden));
    chat.querySelector('[data-chat-close]').addEventListener('click', () => set(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !pop.hidden) set(false); });
  }

  // Página de asistentes: pestañas y ejemplos clicables.
  const tabs = [...document.querySelectorAll('.assistant-tabs [data-tab]')];
  const stage = document.querySelector('.assistant-stage');
  const activo = () => stage && [...stage.querySelectorAll('[data-chat]')].find(c => !c.hidden);
  if (stage) {
    stage.querySelectorAll('[data-chat-close]').forEach(b => b.remove());
    const mostrar = id => { stage.querySelectorAll('[data-chat]').forEach(c => { c.hidden = c.id !== id; }); tabs.forEach(t => t.setAttribute('aria-selected', String(t.dataset.tab === id))); activo()?.chat.abrir(); };
    tabs.forEach(t => t.addEventListener('click', () => mostrar(t.dataset.tab)));
    mostrar(tabs[0] ? tabs[0].dataset.tab : stage.querySelector('[data-chat]').id);
    document.querySelectorAll('.assistant-examples li').forEach(li => {
      li.tabIndex = 0; li.setAttribute('role', 'button');
      const go = () => { const destino = li.closest('section').querySelector('.eyebrow').textContent.includes('CLIENTES') ? 'chat-cliente' : (tabs[0]?.dataset.tab || 'chat-cliente'); if (tabs.length) mostrar(destino); activo()?.chat.enviar(li.textContent); };
      li.addEventListener('click', go); li.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    });
  }
  void chats;
})();
