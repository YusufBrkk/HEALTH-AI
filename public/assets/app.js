(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const messages = $('messages');
  const hero = $('hero');
  const form = $('chatForm');
  const input = $('questionInput');
  const sendBtn = $('sendBtn');
  const drawer = $('historyDrawer');
  const authModal = $('authModal');
  let authTab = 'login';

  function addMessage(role, text, meta = {}) {
    hero.classList.add('compact');
    const wrap = document.createElement('div');
    wrap.className = `msg ${role}`;

    const bubble = document.createElement('div');
    bubble.className = 'bubble';
    // Kullanıcı girdisi ve model yanıtı metin olarak işlenir (XSS güvenli)
    bubble.textContent = text;
    wrap.appendChild(bubble);

    if (role === 'assistant' && Object.keys(meta).length > 0) {
      const info = document.createElement('div');
      info.className = 'meta';
      if (meta.mode) {
        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = meta.mode === 'api' ? 'YZ API' : 'Yerel Bilgi Tabanı';
        info.appendChild(tag);
      }
      if (typeof meta.response_time_ms === 'number') {
        const time = document.createElement('span');
        time.textContent = `${(meta.response_time_ms / 1000).toFixed(2)} sn`;
        info.appendChild(time);
      }
      if (meta.note) {
        const note = document.createElement('span');
        note.textContent = meta.note;
        info.appendChild(note);
      }
      wrap.appendChild(info);

      if (Array.isArray(meta.sources) && meta.sources.length > 0) {
        const box = document.createElement('div');
        box.className = 'sources';
        const title = document.createElement('div');
        title.className = 'sources-title';
        title.textContent = 'Kaynaklar';
        box.appendChild(title);
        const ul = document.createElement('ul');
        for (const s of meta.sources) {
          const li = document.createElement('li');
          const a = document.createElement('a');
          a.href = s.url;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.textContent = s.title || s.url;
          li.appendChild(a);
          ul.appendChild(li);
        }
        box.appendChild(ul);
        wrap.appendChild(box);
      }
    }

    messages.appendChild(wrap);
    messages.scrollTop = messages.scrollHeight;
    return wrap;
  }

  async function sendQuestion(question) {
    const q = String(question || '').trim();
    if (!q) return;
    addMessage('user', q);
    input.value = '';
    sendBtn.disabled = true;
    const typing = addMessage('assistant', 'Yanıt hazırlanıyor...');
    typing.querySelector('.bubble').classList.add('typing');

    try {
      const res = await fetch('api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ question: q }),
      });
      const data = await res.json();
      typing.remove();
      if (!res.ok) {
        addMessage('assistant', data.error || 'Bir hata oluştu. Lütfen tekrar deneyin.');
        return;
      }
      addMessage('assistant', data.answer, {
        mode: data.mode,
        response_time_ms: data.response_time_ms,
        sources: data.sources,
        note: data.note,
      });
    } catch (err) {
      typing.remove();
      addMessage('assistant', 'Sunucuya ulaşılamadı. PHP sunucusunun çalıştığından emin olun.');
    } finally {
      sendBtn.disabled = false;
      input.focus();
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    sendQuestion(input.value);
  });

  for (const chip of document.querySelectorAll('.example-chip')) {
    chip.addEventListener('click', () => sendQuestion(chip.textContent));
  }

  // Geçmiş
  $('historyBtn').addEventListener('click', async () => {
    drawer.hidden = !drawer.hidden;
    if (drawer.hidden) return;
    const list = $('historyList');
    list.textContent = 'Yükleniyor...';
    try {
      const res = await fetch('api/history.php');
      const data = await res.json();
      list.replaceChildren();
      if (!data.conversations || data.conversations.length === 0) {
        const p = document.createElement('p');
        p.className = 'muted';
        p.textContent = 'Henüz kayıtlı soru yok.';
        list.appendChild(p);
        return;
      }
      for (const c of data.conversations) {
        const item = document.createElement('div');
        item.className = 'history-item';
        const q = document.createElement('div'); q.className = 'q'; q.textContent = c.question;
        const a = document.createElement('div'); a.className = 'a'; a.textContent = c.answer;
        const d = document.createElement('div'); d.className = 'd';
        d.textContent = `${c.created_at} · ${c.mode === 'api' ? 'YZ API' : 'Yerel'} · ${(Number(c.response_time_ms) / 1000).toFixed(2)} sn`;
        item.append(q, a, d);
        list.appendChild(item);
      }
    } catch {
      list.textContent = 'Geçmiş yüklenemedi.';
    }
  });

  $('closeHistoryBtn').addEventListener('click', () => { drawer.hidden = true; });
  $('clearHistoryBtn').addEventListener('click', async () => {
    if (!confirm('Soru geçmişi temizlensin mi?')) return;
    await fetch('api/history.php', { method: 'DELETE' });
    $('historyList').textContent = 'Geçmiş temizlendi.';
  });

  // Giriş / Kayıt
  function openAuth() {
    authModal.hidden = false;
    $('authError').hidden = true;
  }
  function closeAuth() { authModal.hidden = true; }
  function setTab(tab) {
    authTab = tab;
    document.querySelectorAll('.tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
    $('nameField').hidden = tab !== 'register';
    $('authSubmit').textContent = tab === 'register' ? 'Kayıt Ol' : 'Giriş Yap';
    $('authTitle').textContent = tab === 'register' ? 'Yeni Hesap Oluştur' : 'Hesap Girişi';
  }

  $('authBtn').addEventListener('click', () => {
    if ($('authBtn').dataset.loggedIn === '1') {
      fetch('api/auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'logout' }),
      }).then(() => location.reload());
      return;
    }
    openAuth();
  });
  $('closeAuthBtn').addEventListener('click', closeAuth);
  authModal.addEventListener('click', (e) => { if (e.target === authModal) closeAuth(); });
  document.querySelectorAll('.tab').forEach((b) => b.addEventListener('click', () => setTab(b.dataset.tab)));

  $('authForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const err = $('authError');
    err.hidden = true;
    try {
      const res = await fetch('api/auth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: authTab,
          name: $('authName').value,
          email: $('authEmail').value,
          password: $('authPassword').value,
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        err.textContent = data.error || 'İşlem başarısız.';
        err.hidden = false;
        return;
      }
      location.reload();
    } catch {
      err.textContent = 'Sunucuya ulaşılamadı.';
      err.hidden = false;
    }
  });

  if (hero.classList.contains('compact')) input.focus();
})();
