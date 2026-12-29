(() => {
  'use strict';

  const messages = document.getElementById('messages');
  if (!messages) return; // sohbet dışındaki sayfalarda çalışmaz

  const { post, toast, escapeHtml } = window.HealthAI;
  const form = document.getElementById('chatForm');
  const input = document.getElementById('questionInput');
  const sendBtn = document.getElementById('sendBtn');

  function addMessage(role, text, meta = {}) {
    const isUser = role === 'user';
    const wrap = document.createElement('div');
    wrap.className = 'thread-msg ' + (isUser ? 'thread-msg-user' : 'thread-msg-staff');

    const avatar = document.createElement('span');
    avatar.className = 'thread-avatar';
    avatar.innerHTML = isUser ? '<i class="bi bi-person-fill"></i>' : '<i class="bi bi-heart-pulse"></i>';

    const body = document.createElement('div');
    body.className = 'thread-body';

    const head = document.createElement('div');
    head.className = 'thread-meta';
    head.innerHTML = '<strong>' + (isUser ? 'Siz' : 'HealthAI') + '</strong> <span class="text-muted small">· ' +
        new Date().toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' }) + '</span>';
    body.appendChild(head);

    const textEl = document.createElement('div');
    textEl.className = 'thread-text';
    textEl.textContent = text; // XSS güvenli
    if (meta.typing) textEl.classList.add('ha-typing');
    body.appendChild(textEl);

    if (!isUser && Object.keys(meta).length > 0 && !meta.typing) {
      const info = document.createElement('div');
      info.className = 'ha-meta';
      if (meta.mode) {
        const tag = document.createElement('span');
        tag.className = 'badge-soft';
        tag.textContent = meta.mode === 'api' ? 'YZ API' : 'Yerel Bilgi Tabanı';
        info.appendChild(tag);
      }
      if (typeof meta.response_time_ms === 'number') {
        const time = document.createElement('span');
        time.innerHTML = '<i class="bi bi-stopwatch me-1"></i>' + (meta.response_time_ms / 1000).toFixed(2) + ' sn';
        info.appendChild(time);
      }
      if (meta.note) {
        const note = document.createElement('span');
        note.textContent = meta.note;
        info.appendChild(note);
      }
      body.appendChild(info);

      if (Array.isArray(meta.sources) && meta.sources.length > 0) {
        const box = document.createElement('div');
        box.className = 'ha-sources';
        const title = document.createElement('strong');
        title.innerHTML = '<i class="bi bi-link-45deg me-1"></i>Kaynaklar';
        box.appendChild(title);
        const ul = document.createElement('ul');
        ul.className = 'mb-0';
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
        body.appendChild(box);
      }
    }

    wrap.append(avatar, body);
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
    const typing = addMessage('assistant', 'Yanıt hazırlanıyor...', { typing: true });

    try {
      const data = await post('api/chat.php', { question: q });
      typing.remove();
      addMessage('assistant', data.answer, {
        mode: data.mode,
        response_time_ms: data.response_time_ms,
        sources: data.sources,
        note: data.note,
      });
      loadHistory();
      refreshStatsStrip();
    } catch (err) {
      typing.remove();
      addMessage('assistant', err.message || 'Bir hata oluştu. Lütfen tekrar deneyin.');
      toast(err.message, 'error');
    } finally {
      sendBtn.disabled = false;
      input.focus();
    }
  }

  async function refreshStatsStrip() {
    try {
      const res = await fetch('api/stats.php');
      const s = await res.json();
      const items = document.querySelectorAll('.stats-bar .stat-item strong');
      if (items.length >= 4) {
        items[2].textContent = s.total_questions;
        items[3].textContent = s.avg_response_ms + ' ms';
      }
    } catch { /* sessiz geç */ }
  }

  form.addEventListener('submit', e => { e.preventDefault(); sendQuestion(input.value); });
  document.querySelectorAll('.ha-example-chip').forEach(chip => {
    chip.addEventListener('click', () => sendQuestion(chip.textContent));
  });

  // Geçmiş paneli
  const historyList = document.getElementById('historyList');
  async function loadHistory() {
    if (!historyList) return;
    try {
      const res = await fetch('api/history.php');
      const data = await res.json();
      historyList.replaceChildren();
      const items = (data.conversations || []).slice().reverse();
      if (items.length === 0) {
        historyList.textContent = 'Henüz kayıtlı soru yok.';
        return;
      }
      for (const c of items.slice(-8)) {
        const item = document.createElement('div');
        item.className = 'py-2 border-bottom';
        const q = document.createElement('div');
        q.className = 'fw-semibold text-dark';
        q.style.fontSize = '.82rem';
        q.textContent = c.question;
        const d = document.createElement('div');
        d.className = 'text-muted';
        d.style.fontSize = '.72rem';
        d.textContent = (c.mode === 'api' ? 'YZ API' : 'Yerel') + ' · ' +
          (Number(c.response_time_ms) / 1000).toFixed(2) + ' sn · ' + (c.created_at || '').slice(0, 16);
        item.append(q, d);
        historyList.appendChild(item);
      }
    } catch {
      historyList.textContent = 'Geçmiş yüklenemedi.';
    }
  }

  const clearHistoryBtn = document.getElementById('clearHistoryBtn');
  if (clearHistoryBtn) {
    clearHistoryBtn.addEventListener('click', async () => {
      if (!confirm('Soru geçmişi temizlensin mi?')) return;
      try {
        await post('api/history.php', undefined, 'DELETE');
        historyList.textContent = 'Geçmiş temizlendi.';
        toast('Soru geçmişi temizlendi.', 'success');
        refreshStatsStrip();
      } catch (err) { toast(err.message, 'error'); }
    });
  }

  loadHistory();
})();

// Değerlendirme formu (degerlendirme.php)
(() => {
  'use strict';
  const form = document.getElementById('evalForm');
  if (!form) return;
  const { post, toast } = window.HealthAI;

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const payload = {
      question: document.getElementById('evalQuestion').value,
      answer: document.getElementById('evalAnswer').value,
      category: document.getElementById('evalCategory').value,
      response_time_ms: Number(document.getElementById('evalMs').value || 0),
      comment: document.getElementById('evalComment').value,
      accuracy: Number(document.getElementById('score_accuracy').value),
      relevance: Number(document.getElementById('score_relevance').value),
      clarity: Number(document.getElementById('score_clarity').value),
      source_score: Number(document.getElementById('score_source_score').value),
    };
    try {
      await post('api/evaluation.php', payload);
      toast('Değerlendirme kaydedildi.', 'success');
      setTimeout(() => location.reload(), 600);
    } catch (err) {
      toast(err.message, 'error');
    }
  });
})();
