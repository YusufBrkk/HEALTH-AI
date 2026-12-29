<footer class="site-footer mt-5">
  <div class="container py-5">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="footer-brand"><span class="brand-mark"><i class="bi bi-heart-pulse-fill"></i></span><strong class="text-white fs-5">HealthAI</strong></div>
        <p class="footer-text mt-3">Yapay Zekâ Destekli Sağlık Soru–Cevap Asistanı. BM523 ön raporu kapsamında geliştirilen eğitim prototipi; güvenilir kaynaklara dayalı, sade ve anlaşılır genel sağlık bilgilendirmesi sunar.</p>
        <div class="footer-note mt-3"><i class="bi bi-exclamation-triangle"></i><p><strong>Sınırlama:</strong> Bu sistem doktor değildir, teşhis koymaz ve tedavi önermez. Acil veya hayati belirtilerde <strong>112</strong>’yi arayın.</p></div>
      </div>
      <div class="col-lg-3 col-6">
        <div class="footer-title">Bağlantılar</div>
        <ul class="footer-links">
          <li><a href="index.php"><i class="bi bi-chat-dots me-2"></i>Sohbet</a></li>
          <li><a href="bilgi-bankasi.php"><i class="bi bi-journal-medical me-2"></i>Bilgi Bankası</a></li>
          <li><a href="panel.php"><i class="bi bi-bar-chart-line me-2"></i>İstatistik Paneli</a></li>
          <li><a href="degerlendirme.php"><i class="bi bi-clipboard2-check me-2"></i>Değerlendirme</a></li>
        </ul>
      </div>
      <div class="col-lg-4 col-6">
        <div class="footer-title">Kaynak ve Lisans</div>
        <p class="footer-text">Örnek bilgi tabanı NIH / MedlinePlus ve WHO kaynaklarına göre hazırlanmıştır. Akademik çalışmada <strong>MedQuAD (abachaa/MedQuAD, CC BY 4.0)</strong> ile doğrulama yapılmalıdır.</p>
        <div class="footer-status mt-3">
          <div class="footer-status-head"><span class="footer-status-dot"></span> Prototip durumu: <strong><?= ($config['ai']['api_key'] ?? '') !== '' ? 'YZ API Bağlı' : 'Yerel Bilgi Tabanı' ?></strong></div>
        </div>
      </div>
    </div>
    <div class="footer-divider"></div>
    <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="footer-copy">© 2026 HealthAI · BM523 Ön Rapor Prototipi</span>
      <span class="footer-copy">Tasarım altyapısı: Hostly Hosting kurumsal temasından uyarlanmıştır</span>
    </div>
  </div>
</footer>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:1080"></div>
<button type="button" class="btn pr-to-top" id="btnToTop" aria-label="Yukarı çık"><i class="bi bi-arrow-up"></i></button>
<a href="tel:112" class="ha-float-emergency" title="Acil durum: 112" aria-label="Acil durumda 112'yi ara"><i class="bi bi-telephone-fill"></i></a>

<!-- Giriş / Kayıt penceresi (tüm sayfalarda) -->
<div class="modal-backdrop" id="authModal" hidden>
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="authTitle">
    <div class="modal-head">
      <strong id="authTitle">Hesap Girişi</strong>
      <button type="button" class="btn-link" id="closeAuthBtn">Kapat</button>
    </div>
    <div class="tabs">
      <button type="button" class="tab active" data-tab="login">Giriş</button>
      <button type="button" class="tab" data-tab="register">Kayıt</button>
    </div>
    <form id="authForm">
      <label id="nameField" hidden>Ad Soyad<input type="text" id="authName" maxlength="100"></label>
      <label>E-posta<input type="email" id="authEmail" required></label>
      <label>Şifre
        <span class="position-relative d-block">
          <input type="password" id="authPassword" minlength="6" required class="pe-5">
          <button type="button" class="btn btn-sm position-absolute end-0 top-50 translate-middle-y border-0" id="togglePassword" tabindex="-1" aria-label="Şifreyi göster"><i class="bi bi-eye"></i></button>
        </span>
      </label>
      <div id="passwordStrength" d-none>
        <div class="progress" style="height:5px"><div class="progress-bar" id="strengthBar" style="width:0%"></div></div>
        <small id="strengthText" class="d-block mt-1"></small>
      </div>
      <p class="form-error" id="authError" hidden></p>
      <button type="submit" class="btn btn-primary w-100" id="authSubmit">Giriş Yap</button>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" onerror="this.remove()"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
