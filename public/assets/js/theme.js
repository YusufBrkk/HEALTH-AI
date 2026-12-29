/* =====================================================================
   HealthAI Tema JavaScript
   Hosting-Satis-Yonetim-Tamamlanmis / assets/js/app.js ortak yardımcılarından
   uyarlanmıştır: CSRF'li post(), toast(), kampanya kapatma, yukarı çık,
   şifre gücü/gösterimi, form doğrulama ve hesap penceresi.
   ===================================================================== */
(function () {
    'use strict';

    const metaToken = document.querySelector('meta[name="csrf-token"]');
    const CSRF_TOKEN = metaToken ? metaToken.getAttribute('content') : '';
    window.ROOT = window.ROOT || '';

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function toast(message, type) {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const kind = type === 'error' ? 'danger' : (type || 'success');

        if (window.bootstrap && window.bootstrap.Toast) {
            const el = document.createElement('div');
            el.className = 'toast align-items-center text-bg-' + kind + ' border-0 mb-2';
            el.setAttribute('role', 'alert');
            el.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="bi bi-info-circle-fill me-2"></i>' +
                escapeHtml(message) + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
            container.appendChild(el);
            const instance = new bootstrap.Toast(el, { delay: 4500 });
            instance.show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
            return;
        }

        // Bootstrap CDN erişilemezse yerel toast yedeği
        const el = document.createElement('div');
        el.className = 'ha-toast mb-2 ' + (type === 'error' ? 'error' : (type === 'success' ? 'success' : ''));
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => el.remove(), 4500);
    }

    async function post(url, data, method) {
        const response = await fetch(url, {
            method: method || 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: data === undefined ? undefined : JSON.stringify(data)
        });
        let json;
        try {
            json = await response.json();
        } catch (e) {
            throw new Error('Sunucu yanıtı okunamadı. Lütfen tekrar deneyin.');
        }
        if (!response.ok) {
            const err = new Error(json.error || 'İşlem başarısız.');
            err.status = response.status;
            err.data = json;
            throw err;
        }
        return json;
    }

    window.HealthAI = { toast, post, escapeHtml, CSRF_TOKEN };

    // Duyuru çubuğunu kapatma
    const campaign = document.getElementById('prCampaign');
    const campaignClose = document.getElementById('prCampaignClose');
    if (campaign && campaignClose && localStorage.getItem('ha_campaign_closed') !== '1') {
        campaignClose.addEventListener('click', () => {
            campaign.remove();
            localStorage.setItem('ha_campaign_closed', '1');
        });
    } else if (campaign && localStorage.getItem('ha_campaign_closed') === '1') {
        campaign.remove();
    }

    // Yukarı çık
    const btnToTop = document.getElementById('btnToTop');
    if (btnToTop) {
        window.addEventListener('scroll', () => btnToTop.classList.toggle('show', window.scrollY > 350));
        btnToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // Şifre göster/gizle + şifre gücü göstergesi
    const togglePassword = document.getElementById('togglePassword');
    const passwordField = document.getElementById('authPassword');
    if (togglePassword && passwordField) {
        togglePassword.addEventListener('click', () => {
            const isPassword = passwordField.type === 'password';
            passwordField.type = isPassword ? 'text' : 'password';
            togglePassword.innerHTML = '<i class="bi bi-' + (isPassword ? 'eye-slash' : 'eye') + '"></i>';
        });

        const wrap = document.getElementById('passwordStrength');
        const bar = document.getElementById('strengthBar');
        const text = document.getElementById('strengthText');
        passwordField.addEventListener('input', function () {
            if (!wrap) return;
            const value = this.value;
            if (value.length === 0) { wrap.classList.add('d-none'); return; }
            wrap.classList.remove('d-none');
            let score = 0;
            if (value.length >= 6) score++;
            if (value.length >= 10) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            const levels = [
                { width: '20%', color: '#e0344a', label: 'Çok zayıf' },
                { width: '40%', color: '#f5a524', label: 'Zayıf' },
                { width: '60%', color: '#f5a524', label: 'Orta' },
                { width: '80%', color: '#12a150', label: 'Güçlü' },
                { width: '100%', color: '#12a150', label: 'Çok güçlü' }
            ];
            const level = levels[Math.min(Math.max(score - 1, 0), 4)];
            if (bar) { bar.style.width = level.width; bar.style.backgroundColor = level.color; }
            if (text) { text.textContent = 'Şifre gücü: ' + level.label; text.style.color = level.color; }
        });
    }

    // Hesap penceresi (giriş / kayıt / çıkış)
    const authModal = document.getElementById('authModal');
    let authTab = 'login';
    function setAuthTab(tab) {
        authTab = tab;
        document.querySelectorAll('.tab').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
        const nameField = document.getElementById('nameField');
        const submit = document.getElementById('authSubmit');
        const title = document.getElementById('authTitle');
        if (nameField) nameField.hidden = tab !== 'register';
        if (submit) submit.textContent = tab === 'register' ? 'Kayıt Ol' : 'Giriş Yap';
        if (title) title.textContent = tab === 'register' ? 'Yeni Hesap Oluştur' : 'Hesap Girişi';
    }
    const authError = document.getElementById('authError');
    function openAuth() { if (authModal) { authModal.hidden = false; if (authError) authError.hidden = true; } }
    function closeAuth() { if (authModal) authModal.hidden = true; }

    function openAuthModal() { openAuth(); }
    window.HealthAI.openAuth = openAuthModal;

    const topAuthBtn = document.getElementById('topAuthBtn');
    if (topAuthBtn) {
        topAuthBtn.addEventListener('click', () => {
            if (topAuthBtn.dataset.loggedIn === '1') {
                post('api/auth.php', { action: 'logout' })
                    .then(() => location.reload())
                    .catch(err => toast(err.message, 'error'));
            } else {
                openAuth();
            }
        });
    }
    const closeAuthBtn = document.getElementById('closeAuthBtn');
    if (closeAuthBtn) closeAuthBtn.addEventListener('click', closeAuth);
    if (authModal) authModal.addEventListener('click', e => { if (e.target === authModal) closeAuth(); });
    document.querySelectorAll('.tab').forEach(b => b.addEventListener('click', () => setAuthTab(b.dataset.tab)));

    const authForm = document.getElementById('authForm');
    if (authForm) {
        authForm.addEventListener('submit', async e => {
            e.preventDefault();
            if (authError) authError.hidden = true;
            try {
                await post('api/auth.php', {
                    action: authTab,
                    name: document.getElementById('authName').value,
                    email: document.getElementById('authEmail').value,
                    password: document.getElementById('authPassword').value
                });
                toast(authTab === 'register' ? 'Hesabınız oluşturuldu.' : 'Giriş başarılı.', 'success');
                location.reload();
            } catch (err) {
                if (authError) { authError.textContent = err.message; authError.hidden = false; }
                toast(err.message, 'error');
            }
        });
    }

    // Zorunlu alan doğrulaması
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', event => {
            const invalid = form.querySelector(':invalid');
            if (invalid) { event.preventDefault(); invalid.focus(); invalid.classList.add('is-invalid'); }
        });
    });
})();
