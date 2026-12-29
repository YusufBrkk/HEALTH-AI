<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
[$config, $pdo] = healthai_bootstrap();
$entries = KnowledgeBase::load($config['knowledge_base_path']);

$categories = array_values(array_unique(array_map(static fn(array $e): string => (string) $e['category'], $entries)));
$activeCategory = trim((string) ($_GET['kategori'] ?? ''));
$query = trim((string) ($_GET['q'] ?? ''));

$filtered = array_values(array_filter($entries, static function (array $e) use ($activeCategory, $query): bool {
    if ($activeCategory !== '' && $e['category'] !== $activeCategory) return false;
    if ($query === '') return true;
    $haystack = KnowledgeBase::normalize($e['question'] . ' ' . $e['answer'] . ' ' . implode(' ', $e['keywords']));
    return str_contains($haystack, KnowledgeBase::normalize($query));
}));

$pageTitle = 'Bilgi Bankası';
$activeNav = 'kb';
require __DIR__ . '/partials/layout_top.php';
?>

<section class="page-hero py-4">
  <div class="container">
    <nav class="page-breadcrumb small" aria-label="Sayfa yolu"><a href="index.php">Ana Sayfa</a> / <span class="active">Bilgi Bankası</span></nav>
    <h1 class="h2 text-white mb-2"><i class="bi bi-journal-medical me-2" style="color:#67e8d1"></i>Bilgi Bankası</h1>
    <p class="text-white-50 mb-0">Yerel Türkçe bilgi tabanındaki <?= count($entries) ?> kayıt ve doğrulanmış kaynak bağlantıları. MedQuAD (NIH) yapısına uygun örnek küme.</p>
  </div>
</section>

<div class="container py-4">
  <div class="pr-info-note mb-4"><i class="bi bi-info-circle-fill"></i><div>Bu kayıtlar <strong>genel bilgilendirme</strong> amaçlıdır; tanı, ilaç dozu veya tedavi reçetesi içermez. Ödev/sunum öncesinde MedQuAD (abachaa/MedQuAD, CC BY 4.0) ile doğrulanmalıdır.</div></div>

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div class="filter-tabs">
      <a href="bilgi-bankasi.php" class="<?= $activeCategory === '' ? 'active' : '' ?>">Tümü (<?= count($entries) ?>)</a>
      <?php foreach ($categories as $cat): ?>
        <a href="bilgi-bankasi.php?kategori=<?= rawurlencode($cat) ?>" class="<?= $activeCategory === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>
    <form class="ha-kb-search input-group" method="get">
      <?php if ($activeCategory !== ''): ?><input type="hidden" name="kategori" value="<?= e($activeCategory) ?>"><?php endif; ?>
      <input class="form-control" type="search" name="q" value="<?= e($query) ?>" placeholder="Konu veya anahtar kelime ara...">
      <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
    </form>
  </div>

  <p class="text-muted small mb-3"><?= count($filtered) ?> kayıt listeleniyor<?= $query !== '' ? ' · Arama: “' . e($query) . '”' : '' ?></p>

  <?php if ($filtered === []): ?>
    <div class="pr-empty-state"><i class="bi bi-search"></i><h3>Sonuç bulunamadı</h3><p>Farklı bir kelime veya kategori deneyin.</p><a href="bilgi-bankasi.php" class="btn btn-outline-primary">Tüm kayıtlar</a></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($filtered as $entry): ?>
        <div class="col-md-6">
          <article class="pr-kb-item h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <span class="badge-soft"><i class="bi bi-tag me-1"></i><?= e($entry['category']) ?></span>
              <span class="text-muted small"><i class="bi bi-upc me-1"></i><?= e($entry['id']) ?></span>
            </div>
            <h3><?= e($entry['question']) ?></h3>
            <p class="mb-2"><?= e(mb_strimwidth($entry['answer'], 0, 210, '...', 'UTF-8')) ?></p>
            <div class="border-top pt-2 mt-auto">
              <?php foreach ($entry['sources'] as $s): ?>
                <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="small d-block"><i class="bi bi-link-45deg me-1"></i><?= e($s['title']) ?></a>
              <?php endforeach; ?>
              <div class="small text-muted mt-1">Etiketler: <?= e(implode(', ', array_slice($entry['keywords'], 0, 5))) ?></div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/layout_bottom.php'; ?>
