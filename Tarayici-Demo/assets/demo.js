/* HealthAI Tarayıcı Demosu - PHP/veritabanı gerektirmez, file:// ile çalışır */
(function () {
  'use strict';

  const KB = window.HEALTHAI_KB || [];
  const DISCLAIMER = 'Bu bilgiler genel bilgilendirme amaçlıdır. Tanı ve tedavi için sağlık uzmanına başvurulmalıdır.';
  const EMERGENCY = 'ACİL DURUM: Bu asistan acil müdahale sağlayamaz. Hayati belirti varsa hemen 112\'yi arayın veya en yakın acil servise başvurun.';
  const EMERGENCY_PATTERNS = [
    'kalp krizi', 'nefes alam', 'nefes darligi', 'bayıld', 'bilinc kayb', 'bilinç kayb',
    'intihar', 'zehirlen', 'anafilaksi', 'boğul', 'felç', 'inme', 'şiddetli kanama',
    'en şiddetli baş ağr', 'acil durum', '112', 'göğüs ağrısı çok şiddetli'
  ];
  const TEST_QUESTIONS = [
    ['Hastalıklar', 'Migren nedir ve belirtileri nelerdir?'],
    ['Hastalıklar', 'Grip belirtileri nelerdir?'],
    ['Hastalıklar', 'Diyabet nedir?'],
    ['Hastalıklar', 'Astım nedir, belirtileri nelerdir?'],
    ['Belirtiler', 'Yüksek ateş ne zaman endişe vericidir?'],
    ['Belirtiler', 'Baş ağrısı türleri nelerdir?'],
    ['Belirtiler', 'Alerji belirtileri nelerdir?'],
    ['Belirtiler', 'Kalp krizi belirtileri nelerdir?'],
    ['Tedavi ve korunma', 'Aşılar neden önemlidir?'],
    ['Tedavi ve korunma', 'Düzenli egzersizin faydaları nelerdir?'],
    ['Genel sağlık bilgileri', 'Tansiyon nedir?'],
    ['Genel sağlık bilgileri', 'Soğuk algınlığı ile grip arasındaki fark nedir?'],
    ['Genel sağlık bilgileri', 'Kişisel genetik test sonucumu nasıl yorumlamalıyım?']
  ];

  let history = [];
  let evaluations = [];
  let currentView = 'chat';
  let kbCategory = '';
  let kbQuery = '';
  let evalIndex = 0;

  try {
    history = JSON.parse(localStorage.getItem('ha_demo_history') || '[]');
    evaluations = JSON.parse(localStorage.getItem('ha_demo_eval') || '[]');
    if (!Array.isArray(history)) history = [];
    if (!Array.isArray(evaluations)) evaluations = [];
  } catch (e) {
    history = [];
    evaluations = [];
  }

  function save() {
    try {
      localStorage.setItem('ha_demo_history', JSON.stringify(history.slice(-100)));
      localStorage.setItem('ha_demo_eval', JSON.stringify(evaluations.slice(-200)));
    } catch (e) { /* localStorage kapalıysa bellek içinde çalışır */ }
  }

  function esc(v) {
    return String(v == null ? '' : v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function normalize(text) {
    return String(text || '')
      .replace(/İ/g, 'i').replace(/I/g, 'ı')
      .toLocaleLowerCase('tr')
      .replace(/[^\p{L}\p{N}\s]+/gu, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function search(question, limit) {
    const q = normalize(question);
    const tokens = q.split(' ').filter(t => t.length > 2);
    const scored = [];

    KB.forEach(entry => {
      let score = 0;
      const title = normalize(entry.question);
      const answerText = normalize(entry.answer);

      (entry.keywords || []).forEach(kw => {
        const k = normalize(kw);
        if (!k) return;
        const escaped = k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const re = new RegExp('(^|\\s)' + escaped + '(\\s|$)', 'u');
        if (re.test(q)) score += 4;
        else if (q.includes(k)) score += 2;
        if (title.includes(k)) score += 0.8;
        if (answerText.includes(k)) score += 0.2;
      });

      tokens.forEach(t => {
        if (title.includes(t)) score += 0.4;
        else if (answerText.includes(t)) score += 0.1;
      });

      if (score > 0) {
        scored.push(Object.assign({}, entry, { score: Math.round(score * 100) / 100 }));
      }
    });

    scored.sort((a, b) => b.score - a.score);
    return scored.slice(0, limit || 3);
  }

  function isEmergency(q) {
    const n = normalize(q);
    return EMERGENCY_PATTERNS.some(p => n.includes(normalize(p)));
  }

  function answer(question) {
    const start = performance.now();
    const matches = search(question, 3);
    let sources = [];

    matches.forEach(m => {
      if (m.score < 2) return;
      (m.sources || []).forEach(s => {
        if (s && s.url && !sources.some(x => x.url === s.url)) sources.push(s);
      });
    });

    let text;
    let matched = null;

    if (matches.length && matches[0].score >= 2) {
      text = matches[0].answer;
      matched = matches[0].id;
    } else {
      text = 'Bu soru için yerel bilgi tabanımda yeterince eşleşen doğrulanmış kayıt bulamadım. ' +
        'Genel sağlık bilgileri için NIH/MedlinePlus veya Sağlık Bakanlığı gibi güvenilir kaynaklara bakabilir, ' +
        'durumunuz kişisel ise bir sağlık uzmanına danışabilirsiniz. Kişisel tanı ve tedavi önerisi veremem.';
      sources = [];
    }

    if (isEmergency(question)) {
      text = EMERGENCY + '\n\n' + text;
    }

    text = String(text).trim() + '\n\n' + DISCLAIMER;
    const ms = Math.max(1, Math.round(performance.now() - start));
    return { answer: text, sources: sources, matched: matched, ms: ms, matches: matches };
  }

  function toast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.remove('hidden');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.add('hidden'), 3200);
  }

  function formatMs(ms) {
    return (ms / 1000).toFixed(2) + ' sn';
  }

  function avgMs() {
    if (!history.length) return 0;
    return Math.round(history.reduce((n, h) => n + (Number(h.ms) || 0), 0) / history.length);
  }

  function statsBar() {
    const sourceCount = KB.reduce((n, e) => n + ((e.sources && e.sources.length) || 0), 0);
    return `
    <div class="stats"><div class="container"><div class="stats-grid">
      <div><strong>${KB.length}</strong><span>Bilgi Tabanı Kaydı</span></div>
      <div><strong>${sourceCount}</strong><span>Kaynak Bağlantısı</span></div>
      <div><strong>${history.length}</strong><span>Sorulan Soru</span></div>
      <div><strong>${avgMs() || 1} ms</strong><span>Ortalama Yanıt Süresi</span></div>
    </div></div></div>`;
  }

  function chatView() {
    return `
    <section class="hero"><div class="container">
      <div>
        <span class="kicker">YAPAY ZEKÂ DESTEKLİ SAĞLIK ASİSTANI</span>
        <h1>Sağlık sorularınıza <span>sade ve güvenilir</span> yanıtlar</h1>
        <p>Doğal dilde sorun; doğrulanmış kaynaklara dayalı, anlaşılır bilgilendirme alın. Bu tarayıcı demosunda yanıtlar yerel bilgi tabanından üretilir; PHP veya sunucu gerekmez.</p>
        <div class="hero-features">
          <span>✓ NIH / MedlinePlus kaynakları</span>
          <span>✓ Soru geçmişi</span>
          <span>✓ 112 acil yönlendirmesi</span>
        </div>
      </div>
      <div class="glass">
        <div class="panel-head">
          <div class="avatars"><span class="avatar">N</span><span class="avatar">M</span><span class="avatar">+12</span></div>
          <div><b style="font-size:13px">Güvenilir Kaynak Paneli</b><div style="font-size:11px;opacity:.78">Bilimsel dayanaklı bilgilendirme</div></div>
          <span class="online">DEMO</span>
        </div>
        <div class="panel-grid">
          <div class="panel-item"><b>Doğrulanmış Kaynak</b><small>Yanıtlarda atıf gösterilir</small></div>
          <div class="panel-item"><b>Sade Dil</b><small>Tıbbi terimler açıklanır</small></div>
          <div class="panel-item"><b>Yerel Çalışma</b><small>PHP ve kurulum yok</small></div>
          <div class="panel-item"><b>Acil Farkındalık</b><small>Hayati belirtide 112</small></div>
        </div>
      </div>
    </div></section>
    ${statsBar()}
    <div class="section"><div class="container"><div class="layout">
      <div class="card chat-card">
        <div class="chat-head">
          <div><b>HealthAI Asistan</b><div style="font-size:12px;color:var(--muted)">Sağlıkla ilgili genel sorularınızı yazabilirsiniz.</div></div>
          <span class="badge teal">Tarayıcı Demosu</span>
        </div>
        <div class="examples">
          <button type="button" class="chip" data-ask="Migren nedir ve belirtileri nelerdir?">Migren nedir ve belirtileri nelerdir?</button>
          <button type="button" class="chip" data-ask="Grip belirtileri nelerdir?">Grip belirtileri nelerdir?</button>
          <button type="button" class="chip" data-ask="Tansiyon nedir?">Tansiyon nedir?</button>
        </div>
        <div class="messages" id="messages">
          <div class="msg">
            <span class="av">H+</span>
            <div class="body">
              <div class="meta-name">HealthAI</div>
              <div class="msg-text">Merhaba! Size nasıl yardımcı olabilirim? Sağlıkla ilgili genel sorularınızı yazabilir veya yukarıdaki örnek sorulardan birini seçebilirsiniz.</div>
              <div class="msg-meta"><span class="badge">Genel bilgilendirme</span></div>
            </div>
          </div>
        </div>
        <div class="composer">
          <form id="chatForm">
            <input type="text" id="questionInput" maxlength="500" placeholder="Sorunuzu yazın..." autocomplete="off" required>
            <button type="submit" class="btn">Gönder</button>
          </form>
          <small>⚠️ ${esc(DISCLAIMER)}</small>
        </div>
      </div>
      <aside>
        <div class="card" style="margin-bottom:14px">
          <h3>Hızlı Erişim</h3>
          <div class="side-list">
            <a href="#" data-view="chat" class="active">💬 Sağlık Sohbeti</a>
            <a href="#" data-view="kb">📚 Bilgi Bankası</a>
            <a href="#" data-view="stats">📊 İstatistik</a>
            <a href="#" data-view="eval">📝 Değerlendirme</a>
          </div>
        </div>
        <div class="card" style="margin-bottom:14px">
          <h3>Sağlık Uyarısı</h3>
          <div class="notice">⚠️ ${esc(DISCLAIMER)} Hayati belirti varsa hemen <b>112</b>'yi arayın.</div>
        </div>
        <div class="card">
          <h3 style="display:flex;justify-content:space-between;align-items:center;gap:8px;">Soru Geçmişi <button type="button" class="btn outline sm" id="clearHistory">Temizle</button></h3>
          <div id="historyList"></div>
        </div>
      </aside>
    </div></div></div>`;
  }

  function appendMessage(role, text, meta) {
    const box = document.getElementById('messages');
    if (!box) return null;
    const wrap = document.createElement('div');
    wrap.className = 'msg ' + role;

    const av = document.createElement('span');
    av.className = 'av';
    av.textContent = role === 'user' ? 'Siz' : 'H+';

    const body = document.createElement('div');
    body.className = 'body';

    const name = document.createElement('div');
    name.className = 'meta-name';
    name.textContent = role === 'user' ? 'Siz' : 'HealthAI';

    const msgText = document.createElement('div');
    msgText.className = 'msg-text';
    msgText.textContent = text;

    body.appendChild(name);
    body.appendChild(msgText);

    if (role === 'assistant' && meta) {
      const m = document.createElement('div');
      m.className = 'msg-meta';
      m.innerHTML = '<span class="badge teal">Yerel Bilgi Tabanı</span><span>⏱ ' + esc(formatMs(meta.ms)) + '</span>';
      body.appendChild(m);

      if (meta.sources && meta.sources.length) {
        const s = document.createElement('div');
        s.className = 'sources';
        const b = document.createElement('b');
        b.textContent = 'Kaynaklar';
        s.appendChild(b);
        const ul = document.createElement('ul');
        meta.sources.forEach(x => {
          const li = document.createElement('li');
          const a = document.createElement('a');
          a.href = x.url;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.textContent = x.title;
          li.appendChild(a);
          ul.appendChild(li);
        });
        s.appendChild(ul);
        body.appendChild(s);
      }
    }

    wrap.appendChild(av);
    wrap.appendChild(body);
    box.appendChild(wrap);
    box.scrollTop = box.scrollHeight;
    return wrap;
  }

  function renderHistory() {
    const el = document.getElementById('historyList');
    if (!el) return;
    if (!history.length) {
      el.innerHTML = '<p style="color:var(--muted);font-size:12px;margin:0;">Henüz kayıtlı soru yok.</p>';
      return;
    }
    el.innerHTML = history.slice(-8).reverse().map(h => (
      '<div class="history-item">' +
        '<b>' + esc(String(h.q || '').slice(0, 60)) + '</b>' +
        '<small>Yerel · ' + esc(formatMs(Number(h.ms) || 0)) + ' · ' + esc(h.date || '') + '</small>' +
      '</div>'
    )).join('');
  }

  function refreshStats() {
    const nums = document.querySelectorAll('.stats strong');
    if (nums.length === 4) {
      nums[2].textContent = String(history.length);
      nums[3].textContent = (avgMs() || 1) + ' ms';
    }
  }

  function ask(q) {
    q = String(q || '').trim();
    if (!q) return;
    if (currentView !== 'chat') {
      currentView = 'chat';
      render();
    }
    appendMessage('user', q);
    const res = answer(q);
    appendMessage('assistant', res.answer, res);
    history.push({
      q: q,
      a: res.answer,
      sources: res.sources,
      matched: res.matched,
      ms: res.ms,
      date: new Date().toLocaleString('tr-TR')
    });
    save();
    renderHistory();
    refreshStats();
  }
  function kbView() {
    const cats = Array.from(new Set(KB.map(e => e.category)));
    const list = KB.filter(e => {
      const catOk = !kbCategory || e.category === kbCategory;
      const hay = normalize((e.question || '') + ' ' + (e.answer || '') + ' ' + ((e.keywords || []).join(' ')));
      const qOk = !kbQuery || hay.includes(normalize(kbQuery));
      return catOk && qOk;
    });

    return `
      <section class="hero" style="--grad-dark:linear-gradient(135deg,#062a63,#0052cc)"><div class="container" style="grid-template-columns:1fr;padding-top:28px;padding-bottom:28px">
        <div>
          <span class="kicker">BİLGİ BANKASI</span>
          <h1 style="font-size:30px">Yerel Türkçe sağlık bilgi tabanı</h1>
          <p style="margin:0">MedQuAD / NIH mantığında hazırlanmış ${KB.length} örnek kayıt ve doğrulanmış kaynak bağlantıları.</p>
        </div>
      </div></section>
      <div class="section"><div class="container">
        <div class="notice" style="margin-bottom:16px">⚠️ Bu kayıtlar genel bilgilendirme amaçlıdır; tanı, ilaç dozu veya tedavi önerisi içermez. Kaynaklar NIH/MedlinePlus bağlantılarıdır.</div>
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px">
          <div class="tabs" style="margin:0">
            <button type="button" class="kb-cat ${!kbCategory ? 'active' : ''}" data-cat="">Tümü (${KB.length})</button>
            ${cats.map(c => `<button type="button" class="kb-cat ${kbCategory === c ? 'active' : ''}" data-cat="${esc(c)}">${esc(c)}</button>`).join('')}
          </div>
          <form id="kbSearch" style="display:flex;gap:7px;min-width:280px;flex:1;max-width:420px">
            <input type="search" id="kbQuery" value="${esc(kbQuery)}" placeholder="Konu veya anahtar kelime ara...">
            <button class="btn sm" type="submit">Ara</button>
          </form>
        </div>
        <p style="color:var(--muted);font-size:12px;margin-top:0">${list.length} kayıt listeleniyor</p>
        <div class="kb-grid">
          ${list.map(e => `
            <article class="kb-item">
              <span class="badge">${esc(e.category)}</span>
              <h3>${esc(e.question)}</h3>
              <p>${esc(String(e.answer).slice(0, 220))}${String(e.answer).length > 220 ? '...' : ''}</p>
              <div class="kb-sources">
                ${(e.sources || []).map(s => `<a href="${esc(s.url)}" target="_blank" rel="noopener noreferrer">🔗 ${esc(s.title)}</a>`).join('<br>')}
              </div>
            </article>`).join('')}
        </div>
      </div></div>`;
  }

  function statsView() {
    const cats = {};
    KB.forEach(e => { cats[e.category] = (cats[e.category] || 0) + 1; });
    const max = Math.max(1, ...Object.values(cats));
    const avg = avgMs();
    const matched = history.filter(h => h.matched).length;
    const fallback = history.length - matched;

    return `
      <section class="hero" style="--grad-dark:linear-gradient(135deg,#062a63,#0052cc)"><div class="container" style="grid-template-columns:1fr;padding-top:28px;padding-bottom:28px">
        <div>
          <span class="kicker">İSTATİSTİK PANELİ</span>
          <h1 style="font-size:30px">Prototip kullanım özeti</h1>
          <p style="margin:0">Bu tarayıcıda gerçekleşen sorular ve bilgi tabanı dağılımı.</p>
        </div>
      </div></section>
      <div class="section"><div class="container">
        <div class="stat-cards">
          <div class="stat-card"><div class="stat-icon">💬</div><div><b>${history.length}</b><small>Toplam Soru</small></div></div>
          <div class="stat-card"><div class="stat-icon">⏱</div><div><b>${avg} ms</b><small>Ortalama Yanıt</small></div></div>
          <div class="stat-card"><div class="stat-icon">📚</div><div><b>${KB.length}</b><small>Bilgi Kaydı</small></div></div>
          <div class="stat-card"><div class="stat-icon">✅</div><div><b>${evaluations.length}</b><small>Değerlendirme</small></div></div>
        </div>

        <div class="layout" style="grid-template-columns:1.3fr .9fr">
          <div class="card">
            <h3>Son Sorular</h3>
            ${history.length ? `
              <div class="table-wrap"><table>
                <thead><tr><th>Soru</th><th>Eşleşme</th><th>Süre</th></tr></thead>
                <tbody>
                  ${history.slice(-10).reverse().map(h => `
                    <tr>
                      <td>${esc(String(h.q || '').slice(0, 60))}</td>
                      <td><span class="badge teal">${esc(h.matched || 'bulunamadı')}</span></td>
                      <td>${Number(h.ms) || 0} ms</td>
                    </tr>`).join('')}
                </tbody>
              </table></div>` : '<p style="color:var(--muted)">Henüz soru yok. Sohbet sekmesinden bir soru deneyin.</p>'}
            <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
              <span class="badge teal">Eşleşen: ${matched}</span>
              <span class="badge">${fallback ? 'Bilgi tabanı dışı: ' + fallback : 'Bilgi tabanı dışı: 0'}</span>
            </div>
          </div>

          <div class="card">
            <h3>Kategori Dağılımı</h3>
            ${Object.entries(cats).sort((a,b) => b[1]-a[1]).map(([c, n]) => `
              <div class="bar-row">
                <div class="bar-label"><span>${esc(c)}</span><strong>${n}</strong></div>
                <div class="track"><div class="fill" style="width:${Math.round((n/max)*100)}%"></div></div>
              </div>`).join('')}
          </div>
        </div>
      </div></div>`;
  }

  function evalView() {
    const [cat, q] = TEST_QUESTIONS[evalIndex];
    const res = answer(q);
    const n = evaluations.length;
    const avg = (key) => n ? (evaluations.reduce((s, e) => s + Number(e[key] || 0), 0) / n).toFixed(2) : '0.00';
    const quality = n ? Math.round(((Number(avg('accuracy')) + Number(avg('relevance')) + Number(avg('clarity')) + Number(avg('source_score'))) / 4) * 20) : 0;

    return `
      <section class="hero" style="--grad-dark:linear-gradient(135deg,#062a63,#0052cc)"><div class="container" style="grid-template-columns:1fr;padding-top:28px;padding-bottom:28px">
        <div>
          <span class="kicker">AKADEMİK DEĞERLENDİRME</span>
          <h1 style="font-size:30px">1–5 puanlık dört nitel ölçüt</h1>
          <p style="margin:0">Doğruluk, ilgililik, anlaşılabilirlik ve kaynak güvenilirliği (raporun değerlendirme planına uygun).</p>
        </div>
      </div></section>
      <div class="section"><div class="container">
        <div class="stat-cards">
          <div class="stat-card"><div class="stat-icon">📋</div><div><b>${TEST_QUESTIONS.length}</b><small>Örnek Soru</small></div></div>
          <div class="stat-card"><div class="stat-icon">✅</div><div><b>${n}</b><small>Puanlanan Yanıt</small></div></div>
          <div class="stat-card"><div class="stat-icon">🎯</div><div><b>${avg('accuracy')}/5</b><small>Ort. Doğruluk</small></div></div>
          <div class="stat-card"><div class="stat-icon">🏁</div><div><b>${quality}/100</b><small>Kalite Puanı</small></div></div>
        </div>

        <div class="eval-grid">
          <div class="card">
            <h3>Soru ${evalIndex + 1} / ${TEST_QUESTIONS.length} <span class="badge">${esc(cat)}</span></h3>
            <p style="font-weight:700;margin-top:0">${esc(q)}</p>
            <div class="notice" style="white-space:pre-wrap;margin-bottom:12px">${esc(res.answer)}</div>
            <div style="font-size:12px;color:var(--muted);margin-bottom:12px">
              Kaynak: ${res.sources.length ? esc(res.sources.map(s => s.title).join(', ')) : 'Yok (bilgi tabanı dışı)'} · ${res.ms} ms
            </div>

            <form id="evalForm">
              <div class="eval-form-grid">
                ${[['accuracy','Yanıt doğruluğu'],['relevance','İlgililik'],['clarity','Anlaşılabilirlik'],['source_score','Kaynak güvenilirliği']].map(([k,label]) => `
                  <div class="field">
                    <label for="s_${k}">${label}</label>
                    <select id="s_${k}" required>
                      <option value="">Puan seçin</option>
                      ${[1,2,3,4,5].map(p => `<option value="${p}">${p} / 5</option>`).join('')}
                    </select>
                  </div>`).join('')}
              </div>
              <div class="field">
                <label for="evalComment">Not (opsiyonel)</label>
                <textarea id="evalComment" rows="2" placeholder="Gözlemleriniz..."></textarea>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="submit" class="btn">Puanı Kaydet</button>
                <button type="button" class="btn outline" id="nextEval">Sonraki Soru →</button>
              </div>
            </form>
          </div>

          <div class="card">
            <h3>Soru Listesi</h3>
            <div class="eval-list">
              ${TEST_QUESTIONS.map((t, i) => `
                <a href="#" data-eval="${i}" class="eval-list-item ${i === evalIndex ? 'active' : ''}">
                  <span>${i + 1}.</span> ${esc(t[1].slice(0, 48))}${t[1].length > 48 ? '...' : ''}
                </a>`).join('')}
            </div>
            <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
            <h3>Ölçüt Ortalamaları</h3>
            ${[['accuracy','Doğruluk'],['relevance','İlgililik'],['clarity','Anlaşılabilirlik'],['source_score','Kaynak']].map(([k,l]) => `
              <div class="bar-row">
                <div class="bar-label"><span>${l}</span><strong>${avg(k)}/5</strong></div>
                <div class="track"><div class="fill" style="width:${Number(avg(k)) * 20}%"></div></div>
              </div>`).join('')}
          </div>
        </div>

        <div class="card" style="margin-top:16px">
          <h3>Kaydedilen Değerlendirmeler</h3>
          ${n ? `
            <div class="table-wrap"><table>
              <thead><tr><th>#</th><th>Soru</th><th>Doğruluk</th><th>İlgililik</th><th>Anlaşılabilirlik</th><th>Kaynak</th></tr></thead>
              <tbody>
                ${evaluations.map((e, i) => `
                  <tr>
                    <td>${i + 1}</td>
                    <td>${esc(String(e.q || '').slice(0, 50))}</td>
                    <td>${e.accuracy}/5</td>
                    <td>${e.relevance}/5</td>
                    <td>${e.clarity}/5</td>
                    <td>${e.source_score}/5</td>
                  </tr>`).join('')}
              </tbody>
            </table></div>` : '<p style="color:var(--muted)">Henüz puan kaydı yok.</p>'}
        </div>
      </div></div>`;
  }

  function render() {
    const box = document.getElementById('viewContainer');
    if (!box) return;

    if (currentView === 'kb') box.innerHTML = kbView();
    else if (currentView === 'stats') box.innerHTML = statsView();
    else if (currentView === 'eval') box.innerHTML = evalView();
    else box.innerHTML = chatView();

    document.querySelectorAll('[data-view]').forEach(el => {
      if (el.tagName === 'BUTTON') el.classList.toggle('active', el.dataset.view === currentView);
    });

    if (currentView === 'chat') {
      const form = document.getElementById('chatForm');
      if (form) {
        form.addEventListener('submit', ev => {
          ev.preventDefault();
          const input = document.getElementById('questionInput');
          const val = input ? input.value : '';
          if (input) input.value = '';
          ask(val);
          if (input) input.focus();
        });
      }
      const clearBtn = document.getElementById('clearHistory');
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          if (confirm('Geçmiş temizlensin mi?')) {
            history = [];
            save();
            render();
            toast('Geçmiş temizlendi.');
          }
        });
      }
      renderHistory();
    }

    if (currentView === 'kb') {
      document.querySelectorAll('.kb-cat').forEach(btn => {
        btn.addEventListener('click', () => { kbCategory = btn.dataset.cat || ''; render(); });
      });
      const form = document.getElementById('kbSearch');
      if (form) {
        form.addEventListener('submit', ev => {
          ev.preventDefault();
          const inp = document.getElementById('kbQuery');
          kbQuery = inp ? inp.value.trim() : '';
          render();
        });
      }
    }

    if (currentView === 'eval') {
      const form = document.getElementById('evalForm');
      if (form) {
        form.addEventListener('submit', ev => {
          ev.preventDefault();
          const get = id => { const el = document.getElementById(id); return el ? el.value : ''; };
          evaluations.push({
            q: TEST_QUESTIONS[evalIndex][1],
            accuracy: Number(get('s_accuracy')),
            relevance: Number(get('s_relevance')),
            clarity: Number(get('s_clarity')),
            source_score: Number(get('s_source_score')),
            comment: get('evalComment'),
            date: new Date().toLocaleString('tr-TR')
          });
          save();
          toast('Değerlendirme kaydedildi.');
          render();
        });
      }
      const next = document.getElementById('nextEval');
      if (next) next.addEventListener('click', () => { evalIndex = (evalIndex + 1) % TEST_QUESTIONS.length; render(); });
      document.querySelectorAll('[data-eval]').forEach(a => {
        a.addEventListener('click', ev => { ev.preventDefault(); evalIndex = Number(a.dataset.eval); render(); });
      });
    }
  }

  document.addEventListener('click', ev => {
    const askBtn = ev.target.closest('[data-ask]');
    if (askBtn) { ev.preventDefault(); ask(askBtn.dataset.ask); return; }

    const nav = ev.target.closest('[data-view]');
    if (nav) {
      ev.preventDefault();
      const view = nav.dataset.view;
      if (view) { currentView = view; render(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    }
  });

  const newBtn = document.getElementById('newQuestionBtn');
  if (newBtn) {
    newBtn.addEventListener('click', () => {
      currentView = 'chat';
      render();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      const input = document.getElementById('questionInput');
      if (input) input.focus();
    });
  }

  const campClose = document.getElementById('campaignClose');
  if (campClose) {
    campClose.addEventListener('click', () => {
      const bar = document.getElementById('campaignBar');
      if (bar) bar.remove();
    });
  }

  render();
})();
