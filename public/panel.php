<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

$entries = KnowledgeBase::load($config['knowledge_base_path']);
$totalQuestions = (int) $pdo->query('SELECT COUNT(*) FROM conversations')->fetchColumn();
$avgMs = (int) round((float) ($pdo->query('SELECT AVG(response_time_ms) FROM conversations')->fetchColumn() ?: 0));
$apiCount = (int) $pdo->query("SELECT COUNT(*) FROM conversations WHERE mode = 'api'")->fetchColumn();
$localCount = (int) $pdo->query("SELECT COUNT(*) FROM conversations WHERE mode = 'local'")->fetchColumn();
$sourceCount = array_sum(array_map(static fn(array $e): int => count($e['sources'] ?? []), $entries));
$evalCount = (int) $pdo->query('SELECT COUNT(*) FROM evaluations')->fetchColumn();
$evalAvg = $pdo->query('SELECT AVG((accuracy + relevance + clarity + source_score) / 4.0) FROM evaluations')->fetchColumn();

$recent = $pdo->query('SELECT id, question, mode, response_time_ms, created_at FROM conversations ORDER BY id DESC LIMIT 10')->fetchAll();
$categories = [];
foreach ($entries as $entry) {
    $cat = (string) ($entry['category'] ?? 'Genel');
    $categories[$cat] = ($categories[$cat] ?? 0) + 1;
}
arsort($categories);
$maxCat = max(1, max($categories ?: [1]));

$pageTitle = 'İstatistik Paneli';
$activeNav = 'panel';
require __DIR__ . '/partials/layout_top.php';
?>

<section class="page-hero py-4">
  <div class="container">
    <nav class="page-breadcrumb small" aria-label="Sayfa yolu"><a href="index.php">Ana Sayfa</a> / <span class="active">İstatistik Paneli</span></nav>
    <h1 class="h2 text-white mb-2"><i class="bi bi-bar-chart-line me-2" style="color:#67e8d1"></i>İstatistik Paneli</h1>
    <p class="text-white-50 mb-0">Sohbet kayıtları, yanıt süreleri, çalışma modu ve değerlendirme özeti.</p>
  </div>
</section>

<div class="container py-4">
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-blue"><i class="bi bi-chat-dots"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Toplam Soru</span><span class="admin-stat-value"><?= $totalQuestions ?></span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-teal"><i class="bi bi-stopwatch"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Ortalama Yanıt</span><span class="admin-stat-value"><?= $avgMs ?> ms</span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-green"><i class="bi bi-journal-check"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Bilgi / Kaynak</span><span class="admin-stat-value"><?= count($entries) ?> / <?= $sourceCount ?></span></div></div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-orange"><i class="bi bi-clipboard2-check"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Değerlendirme</span><span class="admin-stat-value"><?= $evalCount ?> <small class="fs-6 text-muted"><?= $evalAvg !== null ? '· ' . number_format((float) $evalAvg, 2) . '/5' : '' ?></small></span></div></div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="panel-card h-100">
        <div class="panel-title"><i class="bi bi-clock-history"></i> Son Sorular</div>
        <p class="text-muted small">Veritabanına kaydedilen en son <?= count($recent) ?> soru.</p>
        <?php if ($recent === []): ?>
          <div class="empty-state"><i class="bi bi-chat-square"></i><h3>Henüz soru yok</h3><a href="index.php" class="btn btn-primary">İlk soruyu sor</a></div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light"><tr><th>#</th><th>Soru</th><th>Mod</th><th>Süre</th><th>Tarih</th></tr></thead>
              <tbody>
                <?php foreach ($recent as $row): ?>
                  <tr>
                    <td class="text-muted"><?= (int) $row['id'] ?></td>
                    <td class="fw-semibold"><?= e(mb_strimwidth((string) $row['question'], 0, 58, '...', 'UTF-8')) ?></td>
                    <td><span class="badge-soft"><?= $row['mode'] === 'api' ? 'YZ API' : 'Yerel' ?></span></td>
                    <td><?= (int) $row['response_time_ms'] ?> ms</td>
                    <td class="text-muted small"><?= e(substr((string) $row['created_at'], 0, 16)) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="panel-card mb-4">
        <div class="panel-title"><i class="bi bi-hdd-network"></i> Çalışma Modu Dağılımı</div>
        <ul class="info-list">
          <li><span>Yerel Bilgi Tabanı</span><strong><?= $localCount ?> soru</strong></li>
          <li><span>Yapay Zekâ API</span><strong><?= $apiCount ?> soru</strong></li>
          <li><span>API Anahtarı</span><strong><?= ($config['ai']['api_key'] ?? '') !== '' ? 'Etkin' : 'Tanımlı değil' ?></strong></li>
        </ul>
        <a href="degerlendirme.php" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-clipboard2-check me-1"></i>Değerlendirmeye geç</a>
      </div>

      <div class="panel-card">
        <div class="panel-title"><i class="bi bi-pie-chart"></i> Bilgi Tabanı Kategorileri</div>
        <?php foreach ($categories as $cat => $count): ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between small"><span><?= e($cat) ?></span><strong><?= $count ?></strong></div>
            <div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= (int) round($count / $maxCat * 100) ?>%;background:var(--grad-brand)"></div></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
