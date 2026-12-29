<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();

$questions = json_decode((string) file_get_contents(__DIR__ . '/../evaluation/test_questions.json'), true) ?: [];
$index = max(0, min(count($questions) - 1, (int) ($_GET['i'] ?? 0)));
$item = $questions[$index] ?? null;

$entries = KnowledgeBase::load($config['knowledge_base_path']);
$provider = new AiProvider($config, $entries);
$result = $item ? $provider->answer((string) $item['question']) : null;

$userId = healthai_user_id($pdo);
$saved = $pdo->prepare('SELECT * FROM evaluations WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$saved->execute([$userId]);
$rows = $saved->fetchAll();
$avg = ['accuracy' => 0.0, 'relevance' => 0.0, 'clarity' => 0.0, 'source_score' => 0.0];
if ($rows !== []) {
    foreach ($rows as $r) {
        foreach ($avg as $k => $_) $avg[$k] += (float) $r[$k];
    }
    foreach ($avg as $k => $v) $avg[$k] = round($v / count($rows), 2);
}
$quality = $rows !== [] ? round(array_sum($avg) / 4 * 20, 1) : 0;

$pageTitle = 'Akademik Değerlendirme';
$activeNav = 'eval';
require __DIR__ . '/partials/layout_top.php';
?>

<section class="page-hero py-4">
  <div class="container">
    <nav class="page-breadcrumb small" aria-label="Sayfa yolu"><a href="index.php">Ana Sayfa</a> / <span class="active">Değerlendirme</span></nav>
    <h1 class="h2 text-white mb-2"><i class="bi bi-clipboard2-check me-2" style="color:#67e8d1"></i>Akademik Değerlendirme</h1>
    <p class="text-white-50 mb-0">Ön raporun 11. bölümündeki 1–5 puanlık dört nitel ölçüt için uzman/kaynak karşılaştırması çalışması.</p>
  </div>
</section>

<div class="container py-4">
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-blue"><i class="bi bi-list-check"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Test Sorusu (örnek)</span><span class="admin-stat-value"><?= count($questions) ?></span></div></div></div>
    <div class="col-6 col-lg-3"><div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-teal"><i class="bi bi-pencil-square"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Puanlanan Yanıt</span><span class="admin-stat-value"><?= count($rows) ?></span></div></div></div>
    <div class="col-6 col-lg-3"><div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-green"><i class="bi bi-star-fill"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Ortalama Kalite</span><span class="admin-stat-value"><?= $avg['accuracy'] ?>/5</span></div></div></div>
    <div class="col-6 col-lg-3"><div class="admin-stat"><span class="admin-stat-icon ha-stat-icon-orange"><i class="bi bi-award"></i></span><div class="admin-stat-body"><span class="admin-stat-label">Kalite Puanı</span><span class="admin-stat-value"><?= $quality ?>/100</span></div></div></div>
  </div>

  <?php if ($item && $result): ?>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="panel-card">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="panel-title mb-0"><i class="bi bi-1-circle"></i> Soru <?= $index + 1 ?> / <?= count($questions) ?></div>
            <span class="badge-soft"><?= e($item['category']) ?></span>
          </div>
          <h3 class="h5 mb-2"><?= e($item['question']) ?></h3>
          <div class="small text-muted mb-3">
            Beklenen anahtarlar: <strong><?= e(implode(', ', $item['expected_keywords'])) ?></strong> ·
            Beklenen kaynak: <strong><?= e($item['expected_source']) ?></strong>
          </div>
          <div class="thread-msg thread-msg-staff mb-3">
            <span class="thread-avatar"><i class="bi bi-heart-pulse"></i></span>
            <div class="thread-body">
              <div class="thread-meta"><strong>HealthAI yanıtı</strong> <span class="text-muted small">· <?= $result['mode'] === 'api' ? 'YZ API' : 'Yerel Bilgi Tabanı' ?> · <?= $result['response_time_ms'] ?> ms</span></div>
              <div class="thread-text"><?= e($result['answer']) ?></div>
              <?php if ($result['sources'] !== []): ?>
                <div class="ha-sources"><strong>Kaynaklar</strong><ul>
                  <?php foreach ($result['sources'] as $s): ?><li><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['title']) ?></a></li><?php endforeach; ?>
                </ul></div>
              <?php endif; ?>
            </div>
          </div>

          <form id="evalForm" class="row g-3">
            <input type="hidden" id="evalQuestion" value="<?= e($item['question']) ?>">
            <input type="hidden" id="evalAnswer" value="<?= e($result['answer']) ?>">
            <input type="hidden" id="evalCategory" value="<?= e($item['category']) ?>">
            <input type="hidden" id="evalMs" value="<?= (int) $result['response_time_ms'] ?>">
            <div class="col-12"><strong class="small text-uppercase text-muted">1–5 arası puanlayın</strong></div>
            <?php
            $fields = [
                'accuracy' => 'Yanıt doğruluğu (tıbbi kaynaklarla uyum)',
                'relevance' => 'İlgililik (soruyu karşılama)',
                'clarity' => 'Anlaşılabilirlik (sade dil)',
                'source_score' => 'Kaynak güvenilirliği',
            ];
            foreach ($fields as $key => $label): ?>
              <div class="col-md-6">
                <label class="form-label" for="score_<?= $key ?>"><?= e($label) ?></label>
                <select class="form-select" id="score_<?= $key ?>" required>
                  <option value="">Puan seçin</option>
                  <?php for ($p = 1; $p <= 5; $p++): ?><option value="<?= $p ?>"><?= $p ?> / 5</option><?php endfor; ?>
                </select>
              </div>
            <?php endforeach; ?>
            <div class="col-12">
              <label class="form-label" for="evalComment">Not / gözlem (opsiyonel)</label>
              <textarea class="form-control" id="evalComment" rows="2" maxlength="1000" placeholder="Yanıttaki eksik veya hatalı noktaları yazın..."></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
              <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Puanı Kaydet</button>
              <a href="degerlendirme.php?i=<?= ($index + 1) % count($questions) ?>" class="btn btn-outline-primary">Sonraki Soru <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="panel-card mb-4">
          <div class="panel-title"><i class="bi bi-list-ol"></i> Test Soruları</div>
          <div style="max-height:420px;overflow-y:auto">
            <?php foreach ($questions as $i => $q): ?>
              <a href="degerlendirme.php?i=<?= $i ?>" class="ha-quick-link <?= $i === $index ? 'active' : '' ?>">
                <i class="bi bi-<?= $i === $index ? 'dot-fill' : 'circle' ?>"></i>
                <span class="text-truncate"><?= ($i + 1) ?>. <?= e($q['question']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="panel-card">
          <div class="panel-title"><i class="bi bi-bar-chart"></i> Ölçüt Ortalamaları</div>
          <?php foreach (['accuracy' => 'Doğruluk', 'relevance' => 'İlgililik', 'clarity' => 'Anlaşılabilirlik', 'source_score' => 'Kaynak'] as $key => $label): ?>
            <div class="mb-2">
              <div class="d-flex justify-content-between small"><span><?= e($label) ?></span><strong><?= $avg[$key] ?>/5</strong></div>
              <div class="progress" style="height:6px"><div class="progress-bar" style="width:<?= (int) ($avg[$key] * 20) ?>%;background:var(--grad-brand)"></div></div>
            </div>
          <?php endforeach; ?>
          <a href="evaluation/run_eval.php" class="small d-block mt-2">Otomatik ön tarama: <code>php evaluation/run_eval.php</code></a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="panel-card mt-4">
    <div class="panel-title"><i class="bi bi-table"></i> Kaydedilen Değerlendirmeler</div>
    <?php if ($rows === []): ?>
      <div class="empty-state"><i class="bi bi-clipboard"></i><h3>Henüz puan kaydı yok</h3><p>Yukarıdaki sorulardan birini seçip dört ölçütü puanlayın.</p></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>#</th><th>Kategori</th><th>Soru</th><th>Doğruluk</th><th>İlgililik</th><th>Anlaşılabilirlik</th><th>Kaynak</th><th>Tarih</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($rows) as $r): ?>
              <tr>
                <td class="text-muted"><?= (int) $r['id'] ?></td>
                <td><span class="badge-soft"><?= e($r['category']) ?></span></td>
                <td class="fw-semibold"><?= e(mb_strimwidth((string) $r['question'], 0, 46, '...', 'UTF-8')) ?></td>
                <td><?= (int) $r['accuracy'] ?>/5</td>
                <td><?= (int) $r['relevance'] ?>/5</td>
                <td><?= (int) $r['clarity'] ?>/5</td>
                <td><?= (int) $r['source_score'] ?>/5</td>
                <td class="text-muted small"><?= e(substr((string) $r['created_at'], 0, 16)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
