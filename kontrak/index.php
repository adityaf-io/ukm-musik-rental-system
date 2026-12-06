<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo    = getDB();
$q      = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_approval = 'Disetujui') AS disetujui,
        COUNT(*) FILTER (WHERE status_approval = 'Menunggu') AS menunggu,
        COUNT(*) FILTER (WHERE status_approval = 'Ditolak') AS ditolak
    FROM kontrak_sewa
")->fetch();

$sql = "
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
           ks.total_biaya,
           s.nama_lengkap AS pengurus_pj,
           (SELECT COUNT(*) FROM rincian_sewa r WHERE r.kontrak_id = ks.kontrak_id) AS jumlah_item,
           (SELECT COALESCE(SUM(t.nominal) FILTER (WHERE t.status_lunas = 'Lunas'), 0)
            FROM termin_pembayaran t WHERE t.kontrak_id = ks.kontrak_id) AS total_terbayar
    FROM kontrak_sewa ks
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    LEFT JOIN mahasiswa_internal m ON p.pihak_id = m.pihak_id
    LEFT JOIN vendor_eksternal v ON p.pihak_id = v.pihak_id
    JOIN pengurus_logistik s ON ks.staf_id = s.staf_id
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND LOWER(p.nama) LIKE LOWER(:q)';
    $params[':q'] = '%' . $q . '%';
}
if (in_array($status, ['Menunggu', 'Disetujui', 'Ditolak'], true)) {
    $sql .= ' AND ks.status_approval = :status';
    $params[':status'] = $status;
}

$sql .= ' ORDER BY ks.kontrak_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kontraks = $stmt->fetchAll();

$pageTitle = 'Kontrak Sewa — MAX Logistik IPB';
$activeNav = 'kontrak';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span> <span>Kontrak Sewa</span>
      </div>
      <h1 class="page-title">Kontrak &amp; Rincian Sewa</h1>
      <p class="page-subtitle">Kelola pengajuan kontrak sewa, rincian instrumen yang dipinjam, dan status persetujuan.</p>
    </div>
    <a href="create.php" class="btn btn-primary">+ Buat Kontrak Sewa</a>
  </div>

  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Total Kontrak</div>
      <div class="kpi-value"><?= (int) $stats['total'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Disetujui</div>
      <div class="kpi-value text-success"><?= (int) $stats['disetujui'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Menunggu Approval</div>
      <div class="kpi-value" style="color: var(--warning);"><?= (int) $stats['menunggu'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Ditolak</div>
      <div class="kpi-value text-danger"><?= (int) $stats['ditolak'] ?></div>
    </div>
  </div>

  <div class="card">
    <form method="get" class="filter-bar">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama penyewa..." style="flex: 1 1 240px;">
      <select name="status" style="flex: 0 1 200px;">
        <option value="">Semua Status Approval</option>
        <?php foreach (['Menunggu', 'Disetujui', 'Ditolak'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Filter</button>
      <?php if ($q !== '' || $status !== ''): ?>
        <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Penyewa</th>
            <th>Periode Sewa</th>
            <th>Pengurus PJ</th>
            <th>Item</th>
            <th>Total Biaya</th>
            <th>Approval</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($kontraks)): ?>
            <tr>
              <td colspan="8" class="empty-state">Belum ada kontrak sewa yang sesuai filter.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($kontraks as $k): ?>
              <tr>
                <td class="font-mono text-muted">#<?= (int) $k['kontrak_id'] ?></td>
                <td>
                  <div style="font-weight: 600;"><?= e($k['nama_penyewa']) ?></div>
                  <div class="text-muted" style="font-size: 12px;"><?= e($k['jenis_pihak']) ?></div>
                </td>
                <td style="white-space: nowrap;">
                  <?= formatTanggal($k['tanggal_mulai']) ?><br>
                  <span class="text-muted" style="font-size: 12px;">s/d <?= formatTanggal($k['tanggal_selesai']) ?></span>
                </td>
                <td><?= e($k['pengurus_pj']) ?></td>
                <td><?= (int) $k['jumlah_item'] ?> alat</td>
                <td>
                  <div style="font-weight: 600;"><?= formatRupiah($k['total_biaya']) ?></div>
                  <div class="text-muted" style="font-size: 12px;">Terbayar: <?= formatRupiah($k['total_terbayar']) ?></div>
                </td>
                <td>
                  <span class="badge <?= statusBadgeClass($k['status_approval']) ?>">
                    <?= e($k['status_approval']) ?>
                  </span>
                </td>
                <td>
                  <div class="actions-cell" style="justify-content: flex-end;">
                    <a href="detail.php?id=<?= (int) $k['kontrak_id'] ?>" class="btn btn-primary btn-sm">Detail</a>
                    <a href="edit.php?id=<?= (int) $k['kontrak_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <form method="post" action="delete.php" style="margin: 0;">
                      <input type="hidden" name="kontrak_id" value="<?= (int) $k['kontrak_id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Hapus Kontrak #<?= (int) $k['kontrak_id'] ?>? Seluruh rincian sewa dan termin pembayarannya akan ikut terhapus (ON DELETE CASCADE).">
                        Hapus
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
