<?php
declare(strict_types=1);

/**
 * Header & Navbar global.
 * Variabel yang bisa diset sebelum include:
 *   $pageTitle (string)
 *   $activeNav ('beranda' | 'alat' | 'kontrak' | 'termin')
 *   $basePath  ('' untuk root, '../' untuk subfolder)
 */
$pageTitle = $pageTitle ?? 'MAX Logistik — UKM Musik IPB';
$activeNav = $activeNav ?? 'beranda';
$basePath  = $basePath  ?? '';
$flash     = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
</head>
<body>
  <header class="navbar">
    <div class="container navbar-inner">
      <a href="<?= $basePath ?>index.php" class="brand">
        <span class="brand-mark" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 18V5l12-2v13"/>
            <circle cx="6" cy="18" r="3"/>
            <circle cx="18" cy="16" r="3"/>
          </svg>
        </span>
        <span class="brand-text">
          <span class="brand-title">MAX LOGISTIK</span>
          <span class="brand-sub">UKM Musik IPB University</span>
        </span>
      </a>

      <nav class="nav-links" aria-label="Navigasi utama">
        <a href="<?= $basePath ?>index.php" class="nav-link <?= $activeNav === 'beranda' ? 'active' : '' ?>">Beranda</a>
        <a href="<?= $basePath ?>alat/index.php" class="nav-link <?= $activeNav === 'alat' ? 'active' : '' ?>">Alat Musik</a>
        <a href="<?= $basePath ?>kontrak/index.php" class="nav-link <?= $activeNav === 'kontrak' ? 'active' : '' ?>">Kontrak Sewa</a>
        <a href="<?= $basePath ?>termin/index.php" class="nav-link <?= $activeNav === 'termin' ? 'active' : '' ?>">Termin Pembayaran</a>
      </nav>

      <div class="nav-actions">
        <a href="<?= $basePath ?>kontrak/create.php" class="btn btn-primary btn-sm">+ Buat Kontrak</a>
      </div>
    </div>
  </header>

  <main class="main-content">
    <?php if ($flash): ?>
      <div class="container" style="padding-top: 20px;">
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
        </div>
      </div>
    <?php endif; ?>
