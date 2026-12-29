<?php
/** @var string $pageTitle @var string $activeNav @var array $config */
$pageTitle = $pageTitle ?? 'HealthAI';
$activeNav = $activeNav ?? 'chat';
$userName = $_SESSION['user_name'] ?? null;
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Yapay Zekâ Destekli Sağlık Soru–Cevap Asistanı (BM523 prototip)">
  <?= csrf_meta() ?>
  <title><?= e($pageTitle) ?> · HealthAI</title>
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" onerror="this.remove()">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" onerror="this.remove()">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/prusa.css">
  <link rel="stylesheet" href="assets/healthai.css">
  <script>window.ROOT = '';</script>
</head>
<body class="pr-body">
<a class="visually-hidden-focusable position-fixed top-0 start-0 bg-white p-2 z-3" href="#main-content">İçeriğe geç</a>

<header class="pr-header">
  <div class="pr-topbar d-none d-lg-block">
    <div class="container d-flex justify-content-between align-items-center">
      <div class="d-flex gap-4">
        <span><i class="bi bi-shield-check me-1"></i> Genel Bilgilendirme · Kaynak: NIH / MedlinePlus</span>
        <span><i class="bi bi-info-circle me-1"></i> Tanı ve tedavi vermez</span>
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="tel:112"><i class="bi bi-telephone me-1"></i> Acil: 112</a>
        <button type="button" class="btn btn-link p-0 pr-login-link" id="topAuthBtn"<?= $userName ? ' data-logged-in="1"' : '' ?>><?= $userName ? e($userName) . ' · Çıkış' : 'Giriş / Kayıt' ?></button>
      </div>
    </div>
  </div>

  <nav class="navbar navbar-expand-lg pr-navbar" aria-label="Ana menü">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="index.php" aria-label="HealthAI ana sayfa">
        <span class="brand-mark"><i class="bi bi-heart-pulse-fill"></i></span>
        <span class="brand-text">HealthAI <span class="brand-badge">BETA</span></span>
      </a>
      <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#haMobileMenu" aria-label="Menüyü aç"><i class="bi bi-list"></i></button>
      <div class="collapse navbar-collapse justify-content-center d-none d-lg-flex">
        <ul class="navbar-nav align-items-center">
          <li class="nav-item"><a class="nav-link <?= $activeNav === 'chat' ? 'active ha-nav-link-active' : '' ?>" href="index.php"><i class="bi bi-chat-dots me-1"></i>Sohbet</a></li>
          <li class="nav-item"><a class="nav-link <?= $activeNav === 'kb' ? 'active ha-nav-link-active' : '' ?>" href="bilgi-bankasi.php"><i class="bi bi-journal-medical me-1"></i>Bilgi Bankası</a></li>
          <li class="nav-item"><a class="nav-link <?= $activeNav === 'panel' ? 'active ha-nav-link-active' : '' ?>" href="panel.php"><i class="bi bi-bar-chart-line me-1"></i>İstatistik Paneli</a></li>
          <li class="nav-item"><a class="nav-link <?= $activeNav === 'eval' ? 'active ha-nav-link-active' : '' ?>" href="degerlendirme.php"><i class="bi bi-clipboard2-check me-1"></i>Değerlendirme</a></li>
        </ul>
      </div>
      <div class="d-none d-lg-flex align-items-center gap-2">
        <a href="index.php" class="btn pr-btn-primary pr-nav-login"><i class="bi bi-plus-lg me-1"></i>Yeni Soru</a>
      </div>
    </div>
  </nav>

  <div class="pr-campaign" id="prCampaign">
    <div class="container">
      <a href="degerlendirme.php"><span>DUYURU</span> Bu bir eğitim prototipidir; acil durumlarda 112’yi arayın · Değerlendirme çalışmasını inceleyin <i class="bi bi-arrow-right ms-1"></i></a>
      <button type="button" id="prCampaignClose" aria-label="Duyuruyu kapat"><i class="bi bi-x-lg"></i></button>
    </div>
  </div>
</header>

<div class="offcanvas offcanvas-end pr-offcanvas" tabindex="-1" id="haMobileMenu" aria-labelledby="haMobileTitle">
  <div class="offcanvas-header">
    <strong id="haMobileTitle" class="brand-text"><i class="bi bi-heart-pulse-fill text-primary me-2"></i>HealthAI</strong>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Kapat"></button>
  </div>
  <div class="offcanvas-body">
    <a class="pr-mobile-single" href="index.php"><i class="bi bi-chat-dots me-2"></i>Sohbet</a>
    <a class="pr-mobile-single" href="bilgi-bankasi.php"><i class="bi bi-journal-medical me-2"></i>Bilgi Bankası</a>
    <a class="pr-mobile-single" href="panel.php"><i class="bi bi-bar-chart-line me-2"></i>İstatistik Paneli</a>
    <a class="pr-mobile-single" href="degerlendirme.php"><i class="bi bi-clipboard2-check me-2"></i>Değerlendirme</a>
    <div class="d-grid gap-2 mt-4">
      <a href="tel:112" class="btn btn-outline-danger"><i class="bi bi-telephone-fill me-1"></i>Acil: 112</a>
    </div>
  </div>
</div>

<main id="main-content">
  <?php if ($msg = flash('success')): ?><div class="container mt-3"><div class="alert alert-success alert-dismissible mb-0"><i class="bi bi-check-circle me-2"></i><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div><?php endif; ?>
  <?php if ($msg = flash('error')): ?><div class="container mt-3"><div class="alert alert-danger alert-dismissible mb-0"><i class="bi bi-exclamation-circle me-2"></i><?= e($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div><?php endif; ?>
