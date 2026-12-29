<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

$entries = KnowledgeBase::load($config['knowledge_base_path']);
$sourceCount = 0;
foreach ($entries as $entry) {
    $sourceCount += count($entry['sources'] ?? []);
}
$totalQuestions = (int) $pdo->query('SELECT COUNT(*) FROM conversations')->fetchColumn();
$avgTime = (int) round((float) ($pdo->query('SELECT AVG(response_time_ms) FROM conversations')->fetchColumn() ?: 0));
$apiEnabled = ($config['ai']['api_key'] ?? '') !== '';

$pageTitle = 'Yapay Zekâ Destekli Sağlık Asistanı';
$activeNav = 'chat';
require __DIR__ . '/partials/layout_top.php';
?>

<!-- Arka plan: kaynak temanın mavi/turkuaz gradyan + dot-grid + halo dokusu -->
<section class="ha-hero py-5">
  <div class="ha-hero-glow"></div>
  <div class="container py-3">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <span class="ha-hero-kicker"><span class="dot"></span> YAPAY ZEKÂ DESTEKLI SAĞLIK ASISTANI</span>
        <h1>Sağlık sorularınıza <span>sade ve güvenilir</span> yanıtlar</h1>
        <p>Doğal dilde sorun; doğrulanmış kaynaklara dayalı, anlaşılır bilgilendirme alın. Sohbet geçmişiniz kaydedilir, her yanıtla birlikte kaynaklar gösterilir.</p>
        <div class="ha-hero-features">
          <span><i class="bi bi-patch-check-fill"></i> NIH / MedlinePlus kaynakları</span>
          <span><i class="bi bi-clock-history"></i> Soru geçmişi</span>
          <span><i class="bi bi-shield-exclamation"></i> 112 acil yönlendirmesi</span>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="ha-hero-panel">
          <div class="ha-hero-panel-head">
            <div class="ha-avatars">
              <span class="ha-avatar">N</span><span class="ha-avatar">M</span><span class="ha-avatar ha-avatar-more">+12</span>
            </div>
            <div>
              <strong class="d-block" style="font-size:.85rem">Güvenilir Kaynak Paneli</strong>
              <small style="color:rgba(255,255,255,.7);font-size:.72rem">Bilimsel dayanaklı bilgilendirme</small>
            </div>
            <span class="ha-online">ÇEVRİMİÇİ</span>
          </div>
          <div class="ha-panel-grid">
            <div class="ha-panel-item"><i class="bi bi-journal-check"></i><strong>Doğrulanmış Kaynak</strong><small>Her yanıtta atıf</small></div>
            <div class="ha-panel-item"><i class="bi bi-chat-square-text"></i><strong>Sade Dil</strong><small>Tıbbi terimler açıklanır</small></div>
            <div class="ha-panel-item"><i class="bi bi-shield-lock"></i><strong>Güvenli Oturum</strong><small>CSRF + hazırlanmış SQL</small></div>
            <div class="ha-panel-item"><i class="bi bi-telephone-fill"></i><strong>Acil Farkındalık</strong><small>Hayati bulguda 112</small></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="stats-bar">
  <div class="container">
    <div class="row g-3 text-center">
      <div class="col-6 col-lg-3"><div class="stat-item"><i class="bi bi-journal-medical"></i><strong><?= count($entries) ?></strong><span>Bilgi Tabanı Kaydı</span></div></div>
      <div class="col-6 col-lg-3"><div class="stat-item"><i class="bi bi-link-45deg"></i><strong><?= $sourceCount ?></strong><span>Güvenilir Kaynak</span></div></div>
      <div class="col-6 col-lg-3"><div class="stat-item"><i class="bi bi-chat-dots"></i><strong><?= $totalQuestions ?></strong><span>Sorulan Soru</span></div></div>
      <div class="col-6 col-lg-3"><div class="stat-item"><i class="bi bi-stopwatch"></i><strong><?= $avgTime ?> ms</strong><span>Ortalama Yanıt Süresi</span></div></div>
    </div>
  </div>
</div>

<div class="container py-4">
  <div class="ha-chat-wrap">
    <section class="panel-card ha-chat-card" aria-label="Sağlık sohbeti">
      <div class="ha-chat-head">
        <div><strong><i class="bi bi-robot me-2 text-primary"></i>HealthAI Asistan</strong><div class="small text-muted">Sağlık hakkında merak ettiklerinizi sorabilirsiniz.</div></div>
        <span class="badge-soft" id="modePill"><?= $apiEnabled ? 'YZ API Bağlı' : 'Yerel Bilgi Tabanı' ?></span>
      </div>
      <div class="ha-examples" id="examples">
        <button type="button" class="ha-example-chip">Migren nedir ve belirtileri nelerdir?</button>
        <button type="button" class="ha-example-chip">Grip belirtileri nelerdir?</button>
        <button type="button" class="ha-example-chip">Tansiyon nedir?</button>
      </div>
      <div class="ha-messages" id="messages" aria-live="polite">
        <div class="thread-msg thread-msg-staff">
          <span class="thread-avatar"><i class="bi bi-heart-pulse"></i></span>
          <div class="thread-body">
            <div class="thread-meta"><strong>HealthAI</strong> <span class="text-muted small">· Hoş geldiniz</span></div>
            <div class="thread-text">Merhaba! Size nasıl yardımcı olabilirim? Sağlıkla ilgili genel sorularınızı yazabilir veya yukarıdaki örnek sorulardan birini seçebilirsiniz.</div>
            <div class="ha-meta"><span class="badge-soft">Genel bilgilendirme</span></div>
          </div>
        </div>
      </div>
      <div class="ha-composer">
        <form class="ha-composer-form" id="chatForm" autocomplete="off">
          <input type="text" class="form-control" id="questionInput" maxlength="500" placeholder="Sorunuzu yazın..." aria-label="Sorunuz" required>
          <button type="submit" class="btn btn-primary" id="sendBtn"><i class="bi bi-send-fill me-1"></i>Gönder</button>
        </form>
        <p class="ha-composer-note"><i class="bi bi-info-circle me-1"></i><?= e($config['disclaimer']) ?></p>
      </div>
    </section>

    <aside>
      <div class="panel-card ha-side-card">
        <div class="panel-title"><i class="bi bi-lightning-charge"></i> Hızlı Erişim</div>
        <a class="ha-quick-link active" href="index.php"><i class="bi bi-chat-dots"></i> Sağlık Sohbeti</a>
        <a class="ha-quick-link" href="bilgi-bankasi.php"><i class="bi bi-journal-medical"></i> Bilgi Bankası</a>
        <a class="ha-quick-link" href="panel.php"><i class="bi bi-bar-chart-line"></i> İstatistik Paneli</a>
        <a class="ha-quick-link" href="degerlendirme.php"><i class="bi bi-clipboard2-check"></i> Değerlendirme</a>
      </div>
      <div class="panel-card ha-side-card">
        <div class="panel-title"><i class="bi bi-shield-exclamation"></i> Sağlık Uyarısı</div>
        <div class="ha-disclaimer"><i class="bi bi-exclamation-triangle-fill"></i><?= e($config['disclaimer']) ?> Hayati belirti varsa hemen <strong>112</strong>’yi arayın.</div>
      </div>
      <div class="panel-card ha-side-card">
        <div class="panel-title d-flex justify-content-between align-items-center">
          <span><i class="bi bi-clock-history"></i> Soru Geçmişi</span>
          <button type="button" class="btn btn-link btn-sm p-0" id="clearHistoryBtn">Temizle</button>
        </div>
        <div id="historyList" class="small text-muted">Yükleniyor...</div>
      </div>
      <div class="sidebar-help">
        <i class="bi bi-question-circle"></i>
        <div class="fw-bold small mt-1">Nasıl çalışır?</div>
        <p class="small text-muted mb-0 mt-1">Sorunuz doğrulanmış bilgi tabanıyla eşleştirilir; API anahtarı varsa kaynak bağlamıyla YZ modeline gönderilir.</p>
      </div>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
