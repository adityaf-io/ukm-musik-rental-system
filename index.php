<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/helpers.php';

$pdo = getDB();

// Statistik utama untuk hero stats strip
$alatStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_kelayakan = 'Layak') AS layak,
        COUNT(*) FILTER (WHERE status_kelayakan = 'Rusak') AS rusak
    FROM alat_musik
")->fetch();

$kontrakStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_approval = 'Disetujui') AS disetujui,
        COUNT(*) FILTER (WHERE status_approval = 'Menunggu') AS menunggu,
        COALESCE(SUM(total_biaya) FILTER (WHERE status_approval = 'Disetujui'), 0) AS nilai_disetujui
    FROM kontrak_sewa
")->fetch();

$terminStats = $pdo->query("
    SELECT
        COUNT(*) FILTER (WHERE status_lunas = 'Lunas') AS lunas,
        COUNT(*) FILTER (WHERE status_lunas = 'Belum' AND tanggal_jatuh_tempo < CURRENT_DATE) AS menunggak,
        COALESCE(SUM(nominal) FILTER (WHERE status_lunas = 'Lunas'), 0) AS total_terbayar
    FROM termin_pembayaran
")->fetch();

// 4 Kontrak terbaru untuk preview panel
$kontrakTerbaru = $pdo->query("
    SELECT ks.kontrak_id,
           p.nama AS nama_penyewa,
           CASE
               WHEN m.pihak_id IS NOT NULL THEN 'Mahasiswa Internal'
               WHEN v.pihak_id IS NOT NULL THEN 'Vendor Eksternal'
               ELSE '-'
           END AS jenis_pihak,
           ks.tanggal_mulai,
           ks.tanggal_selesai,
           ks.status_approval,
           ks.total_biaya
    FROM kontrak_sewa ks
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    LEFT JOIN mahasiswa_internal m ON p.pihak_id = m.pihak_id
    LEFT JOIN vendor_eksternal v ON p.pihak_id = v.pihak_id
    ORDER BY ks.kontrak_id DESC
    LIMIT 4
")->fetchAll();

// 3 Alat pilihan siap sewa untuk light showcase section
$alatPilihan = $pdo->query("
    SELECT a.alat_id, a.nama_alat, a.status_kelayakan, k.nama_kategori, k.deskripsi
    FROM alat_musik a
    JOIN kategori_alat k ON a.kategori_id = k.kategori_id
    ORDER BY CASE a.status_kelayakan WHEN 'Layak' THEN 1 WHEN 'Perlu Perbaikan' THEN 2 ELSE 3 END, a.alat_id ASC
    LIMIT 3
")->fetchAll();

// Termin menunggak / belum lunas
$terminPrioritas = $pdo->query("
    SELECT t.termin_id, t.kontrak_id, t.urutan_termin, t.nominal, t.tanggal_jatuh_tempo, t.status_lunas,
           p.nama AS nama_penyewa,
           (CURRENT_DATE - t.tanggal_jatuh_tempo) AS hari_terlambat
    FROM termin_pembayaran t
    JOIN kontrak_sewa ks ON t.kontrak_id = ks.kontrak_id
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    WHERE t.status_lunas = 'Belum'
    ORDER BY t.tanggal_jatuh_tempo ASC
    LIMIT 4
")->fetchAll();

$pageTitle = 'Beranda — MAX Logistik UKM Musik IPB';
$activeNav = 'beranda';
$basePath  = '';
require __DIR__ . '/layout/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-glow"></div>
  <div class="container">
    <div class="hero-content">
      <div class="hero-eyebrow">
        <span>&#9835;</span> Sistem Persewaan &amp; Logistik UKM Musik IPB
      </div>
      <h1 class="hero-title">Mainkan musikmu, <span>kami urus logistiknya.</span></h1>
      <p class="hero-desc">
        Kelola ketersediaan instrumen studio, pengajuan kontrak sewa dengan validasi kelayakan otomatis, hingga pelacakan termin pembayaran dalam satu platform terpadu.
      </p>
      <div class="hero-actions">
        <a href="kontrak/create.php" class="btn btn-primary btn-lg">+ Ajukan Kontrak Sewa</a>
        <a href="alat/index.php" class="btn btn-secondary btn-lg">Jelajahi Katalog Alat</a>
      </div>
    </div>
  </div>
</section>

<!-- LIVE DATABASE STATS STRIP -->
<section class="stats-strip">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-item">
        <span class="stat-label">Alat Siap Sewa</span>
        <span class="stat-value"><?= (int) $alatStats['layak'] ?> <span class="text-muted" style="font-size: 16px;">/ <?= (int) $alatStats['total'] ?></span></span>
        <span class="stat-sub"><?= (int) $alatStats['rusak'] ?> unit berstatus Rusak (diblokir otomatis)</span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Kontrak Disetujui</span>
        <span class="stat-value"><?= (int) $kontrakStats['disetujui'] ?></span>
        <span class="stat-sub"><?= (int) $kontrakStats['menunggu'] ?> kontrak menunggu persetujuan</span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Nilai Sewa Aktif</span>
        <span class="stat-value" style="font-size: 22px;"><?= formatRupiah($kontrakStats['nilai_disetujui']) ?></span>
        <span class="stat-sub">Terbayar: <?= formatRupiah($terminStats['total_terbayar']) ?></span>
      </div>
      <div class="stat-item">
        <span class="stat-label">Termin Menunggak</span>
        <span class="stat-value <?= ((int) $terminStats['menunggak']) > 0 ? 'text-danger' : 'text-success' ?>">
          <?= (int) $terminStats['menunggak'] ?>
        </span>
        <span class="stat-sub"><?= (int) $terminStats['lunas'] ?> termin telah diverifikasi Lunas</span>
      </div>
    </div>
  </div>
</section>

<!-- FEATURE SPLIT 1: KONTRAK & RINCIAN SEWA -->
<section class="section">
  <div class="container">
    <div class="feature-split">
      <div>
        <div class="section-kicker">01 &bull; Kontrak &amp; Rincian Sewa</div>
        <h2 class="section-title">Pengajuan sewa cepat dengan validasi alat otomatis.</h2>
        <p class="section-desc">
          Setiap rincian alat yang dimasukkan ke kontrak langsung divalidasi oleh trigger database PostgreSQL. Instrumen berstatus <strong>Rusak</strong> otomatis ditolak sebelum sempat disewakan.
        </p>
        <div style="margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
          <a href="kontrak/index.php" class="btn btn-primary">Kelola Kontrak Sewa</a>
          <a href="kontrak/create.php" class="btn btn-ghost">+ Buat Kontrak</a>
        </div>
      </div>

      <div class="feature-panel">
        <div class="card-header" style="margin-bottom: 14px;">
          <h3 class="card-title" style="font-size: 15px;">Kontrak Sewa Terbaru</h3>
          <a href="kontrak/index.php" class="text-accent" style="font-size: 13px; font-weight: 600;">Lihat semua &rarr;</a>
        </div>
        <div class="feature-list">
          <?php if (empty($kontrakTerbaru)): ?>
            <div class="empty-state">Belum ada kontrak sewa.</div>
          <?php else: ?>
            <?php foreach ($kontrakTerbaru as $k): ?>
              <a href="kontrak/detail.php?id=<?= (int) $k['kontrak_id'] ?>" class="feature-row">
                <div>
                  <div style="font-weight: 700; font-size: 14.5px;">
                    #<?= (int) $k['kontrak_id'] ?> &mdash; <?= e($k['nama_penyewa']) ?>
                  </div>
                  <div class="text-muted" style="font-size: 12.5px;">
                    <?= e($k['jenis_pihak']) ?> &bull; <?= formatTanggal($k['tanggal_mulai']) ?> – <?= formatTanggal($k['tanggal_selesai']) ?>
                  </div>
                </div>
                <div style="text-align: right;">
                  <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;"><?= formatRupiah($k['total_biaya']) ?></div>
                  <span class="badge <?= statusBadgeClass($k['status_approval']) ?>"><?= e($k['status_approval']) ?></span>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- FEATURE SPLIT 2: TERMIN PEMBAYARAN -->
    <div class="feature-split reverse" style="margin-bottom: 0;">
      <div class="feature-panel">
        <div class="card-header" style="margin-bottom: 14px;">
          <h3 class="card-title" style="font-size: 15px;">Tagihan Termin Belum Lunas</h3>
          <a href="termin/index.php" class="text-accent" style="font-size: 13px; font-weight: 600;">Kelola termin &rarr;</a>
        </div>
        <div class="feature-list">
          <?php if (empty($terminPrioritas)): ?>
            <div class="empty-state">Seluruh termin pembayaran sudah lunas!</div>
          <?php else: ?>
            <?php foreach ($terminPrioritas as $t): ?>
              <?php $terlambat = (int) $t['hari_terlambat']; ?>
              <a href="kontrak/detail.php?id=<?= (int) $t['kontrak_id'] ?>" class="feature-row">
                <div>
                  <div style="font-weight: 700; font-size: 14.5px;">
                    Kontrak #<?= (int) $t['kontrak_id'] ?> &bull; Termin <?= (int) $t['urutan_termin'] ?>
                  </div>
                  <div class="text-muted" style="font-size: 12.5px;">
                    <?= e($t['nama_penyewa']) ?> &bull; Jatuh tempo <?= formatTanggal($t['tanggal_jatuh_tempo']) ?>
                  </div>
                </div>
                <div style="text-align: right;">
                  <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;"><?= formatRupiah($t['nominal']) ?></div>
                  <?php if ($terlambat > 0): ?>
                    <span class="badge badge-danger">Terlambat <?= $terlambat ?> hari</span>
                  <?php else: ?>
                    <span class="badge badge-info">Belum Lunas</span>
                  <?php endif; ?>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <div class="section-kicker">02 &bull; Termin Pembayaran</div>
        <h2 class="section-title">Pembayaran bertahap terpantau tanpa selisih.</h2>
        <p class="section-desc">
          Catat cicilan hingga 3 termin per kontrak, verifikasi status pelunasan dalam sekali klik, dan deteksi otomatis tagihan yang melewati tanggal jatuh tempo.
        </p>
        <div style="margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
          <a href="termin/index.php" class="btn btn-primary">Pantau Pembayaran</a>
          <a href="termin/create.php" class="btn btn-ghost">+ Tambah Termin</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- QUOTE BAND (Reference centerpiece) -->
<section class="quote-band">
  <div class="container">
    <p class="quote-text">
      &ldquo;Setiap instrumen terjaga kelaikannya, setiap kontrak tercatat transparan, dan setiap termin terpantau akurat.&rdquo;
    </p>
    <div class="quote-author">Divisi Logistik &bull; UKM Musik IPB University</div>
  </div>
</section>

<!-- LIGHT CONTRAST SHOWCASE: KATALOG ALAT MUSIK -->
<section class="light-showcase">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-kicker" style="color: #0d9488;">03 &bull; Katalog Inventaris</div>
        <h2 class="section-title">Instrumen Studio Siap Pakai</h2>
        <p class="section-desc">Cuplikan inventaris alat musik UKM Musik IPB yang siap mendukung latihan maupun panggung acaramu.</p>
      </div>
      <a href="alat/index.php" class="btn btn-primary">Lihat Semua Alat &rarr;</a>
    </div>

    <div class="catalog-cards">
      <?php foreach ($alatPilihan as $a): ?>
        <div class="catalog-card">
          <div class="catalog-thumb">
            <div>
              <div style="font-size: 11px; opacity: 0.75; letter-spacing: 0.08em; text-transform: uppercase;">ID #<?= (int) $a['alat_id'] ?></div>
              <div style="font-size: 15px; font-weight: 700; margin-top: 2px;"><?= e($a['nama_kategori']) ?></div>
            </div>
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#2dd4bf" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 18V5l12-2v13"/>
              <circle cx="6" cy="18" r="3"/>
              <circle cx="18" cy="16" r="3"/>
            </svg>
          </div>
          <span class="catalog-cat"><?= e($a['nama_kategori']) ?></span>
          <h3 class="catalog-name"><?= e($a['nama_alat']) ?></h3>
          <p style="margin: 0; font-size: 13.5px; color: #64748b;"><?= e($a['deskripsi'] ?: 'Instrumen inventaris UKM Musik IPB.') ?></p>
          <div class="catalog-meta">
            <span class="badge <?= statusBadgeClass($a['status_kelayakan']) ?>"><?= e($a['status_kelayakan']) ?></span>
            <a href="alat/edit.php?id=<?= (int) $a['alat_id'] ?>" style="color: #0d9488; font-weight: 600;">Kelola &rarr;</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
