(() => {
  const CSRF = document.querySelector('meta[name="csrf"]')?.content || '';
  const EMOJIS = ['❤️', '👍', '🔥', '😂', '👏'];
  const $ = (s, el = document) => el.querySelector(s);

  async function api(action, data, method = 'POST') {
    const opts = { method, headers: { 'X-CSRF': CSRF }, credentials: 'same-origin' };
    let url = 'api.php?action=' + action;
    if (method === 'POST') opts.body = new URLSearchParams(data);
    else if (data) url += '&' + new URLSearchParams(data);
    const r = await fetch(url, opts);
    if (r.status === 401) { location.href = 'login.php?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search); throw new Error('login'); }
    const j = await r.json().catch(() => ({ error: 'bad_response' }));
    if (!r.ok) throw new Error(j.error || r.status);
    return j;
  }

  /* theme */
  const tb = $('#themeBtn');
  if (tb) {
    const root = document.documentElement;
    const icon = () => tb.textContent = root.dataset.theme === 'light' ? '☾' : '☀';
    icon();
    tb.onclick = () => { root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light'; icon(); try { localStorage.setItem('theme', root.dataset.theme) } catch (e) {} };
  }

  /* post reactions */
  document.addEventListener('click', async e => {
    const b = e.target.closest('.reacts .rx');
    if (!b) return;
    const box = b.closest('.reacts');
    try {
      const j = await api('react', { post_id: box.dataset.post, emoji: b.dataset.emoji });
      box.querySelectorAll('.rx').forEach(x => {
        const n = j.counts[x.dataset.emoji] || 0;
        x.querySelector('b').textContent = n || '';
        x.classList.toggle('mine', x.dataset.emoji === j.mine);
      });
      b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
    } catch (err) { if (err.message !== 'login') console.warn(err); }
  });

  /* comments */
  const cform = $('#cform');
  if (cform) {
    const esc = s => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    cform.onsubmit = async e => {
      e.preventDefault();
      const ta = cform.body, body = ta.value.trim(), btn = cform.querySelector('button');
      if (!body) return;
      btn.disabled = true;
      try {
        const c = await api('comment', { post_id: cform.dataset.post, body });
        $('#nocom')?.remove();
        $('#clist').insertAdjacentHTML('beforeend',
          `<div class="comment" id="c-${c.id}"><span class="avatar">${esc(c.initials)}</span><div><b>${esc(c.name)}</b>${c.admin ? ' <span class="badge">Author</span>' : ''} <span class="mute small">just now</span><p>${esc(c.body)}</p><button class="link small" data-delc="${c.id}">Delete</button></div></div>`);
        ta.value = '';
        const cc = $('#ccount'); cc.textContent = '(' + document.querySelectorAll('#clist .comment').length + ')';
      } catch (err) { alert('Could not post your comment. Please try again.'); }
      btn.disabled = false;
    };
    cform.body.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) cform.requestSubmit(); });
  }
  document.addEventListener('click', async e => {
    const d = e.target.closest('[data-delc]');
    if (!d || !confirm('Delete this comment?')) return;
    try { await api('delete_comment', { id: d.dataset.delc }); $('#c-' + d.dataset.delc)?.remove(); } catch (err) { alert('Could not delete.'); }
  });

  /* chat */
  const box = $('#msgs');
  if (box) {
    const client = box.dataset.client;
    let last = 0, lastDay = '', busy = false;
    const nodes = new Map();
    const nearBottom = () => box.scrollHeight - box.scrollTop - box.clientHeight < 120;

    function render(m) {
      if (m.day !== lastDay) { lastDay = m.day; const d = document.createElement('div'); d.className = 'day'; d.textContent = m.day; box.append(d); }
      const el = document.createElement('div');
      el.className = 'msg' + (m.mine ? ' mine' : '');
      el.dataset.id = m.id;
      const pick = document.createElement('div'); pick.className = 'pick';
      EMOJIS.forEach(em => { const b = document.createElement('button'); b.type = 'button'; b.textContent = em; b.dataset.em = em; pick.append(b); });
      const bub = document.createElement('div'); bub.className = 'bubble'; bub.textContent = m.body;
      const t = document.createElement('div'); t.className = 'mtime';
      const rx = document.createElement('span'); rx.className = 'mrx';
      el.append(pick, bub, t, rx);
      box.append(el);
      nodes.set(m.id, el);
      update(m);
    }
    function update(s) {
      const el = nodes.get(s.id); if (!el) return;
      const rx = el.querySelector('.mrx');
      rx.textContent = s.reaction || ''; rx.style.display = s.reaction ? '' : 'none';
      if (s.time) el.dataset.time = s.time;
      el.querySelector('.mtime').textContent = (el.dataset.time || '') + (el.classList.contains('mine') ? (s.read ? ' ✓✓' : ' ✓') : '');
    }
    async function poll() {
      if (busy) return; busy = true;
      try {
        const j = await api('messages', { client_id: client, after: last }, 'GET');
        $('#loading')?.remove();
        const stick = nearBottom() || last === 0;
        j.messages.forEach(m => { if (!nodes.has(m.id)) render(m); last = Math.max(last, m.id); });
        j.state.forEach(update);
        if (!nodes.size && !$('#nomsg')) box.insertAdjacentHTML('beforeend', '<div class="mute small center" id="nomsg">No messages yet. Say hello 👋</div>');
        if (nodes.size) $('#nomsg')?.remove();
        if (stick && j.messages.length) box.scrollTop = box.scrollHeight;
      } catch (err) { if (err.message !== 'login') console.warn(err); }
      busy = false;
    }
    box.addEventListener('click', async e => {
      const b = e.target.closest('.pick button');
      const msg = e.target.closest('.msg');
      if (!b) { document.querySelectorAll('.msg.picking').forEach(x => x !== msg && x.classList.remove('picking')); msg?.classList.toggle('picking'); return; }
      const cur = msg.querySelector('.mrx').textContent;
      const em = cur === b.dataset.em ? '' : b.dataset.em;
      try { await api('react_msg', { id: msg.dataset.id, emoji: em }); update({ id: +msg.dataset.id, reaction: em }); poll(); } catch (err) {}
      msg.classList.remove('picking');
    });
    const form = $('#composer');
    const ta = form.body;
    ta.addEventListener('input', () => { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; });
    ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });
    form.onsubmit = async e => {
      e.preventDefault();
      const body = ta.value.trim(); if (!body) return;
      ta.value = ''; ta.style.height = '';
      try { await api('send', { client_id: client, body }); await poll(); box.scrollTop = box.scrollHeight; }
      catch (err) { ta.value = body; alert('Message not sent. Please check your connection.'); }
    };
    poll();
    setInterval(() => { if (!document.hidden) poll(); }, 3000);
  }
})();
