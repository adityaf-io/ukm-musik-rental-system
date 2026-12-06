<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();

$q          = trim((string) ($_GET['q'] ?? ''));
$kategoriId = (int) ($_GET['kategori_id'] ?? 0);
$status     = trim((string) ($_GET['status'] ?? ''));

// Daftar kategori untuk dropdown filter
$kategoris = $pdo->query('SELECT kategori_id, nama_kategori FROM kategori_alat ORDER BY nama_kategori')->fetchAll();

// Ringkasan KPI alat musik
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_kelayakan = 'Layak') AS layak,
        COUNT(*) FILTER (WHERE status_kelayakan = 'Perlu Perbaikan') AS perbaikan,
        COUNT(*) FILTER (WHERE status_kelayakan = 'Rusak') AS rusak
    FROM alat_musik
")->fetch();

// Query daftar alat musik dengan filter opsional
$sql = "
    SELECT a.alat_id,
           a.nama_alat,
           a.status_kelayakan,
           k.nama_kategori,
           COUNT(r.rincian_id) AS jumlah_sewa
    FROM alat_musik a
    JOIN kategori_alat k ON a.kategori_id = k.kategori_id
    LEFT JOIN rincian_sewa r ON a.alat_id = r.alat_id
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND LOWER(a.nama_alat) LIKE LOWER(:q)';
    $params[':q'] = '%' . $q . '%';
}
if ($kategoriId > 0) {
    $sql .= ' AND a.kategori_id = :kategori_id';
    $params[':kategori_id'] = $kategoriId;
}
if (in_array($status, ['Layak', 'Perlu Perbaikan', 'Rusak'], true)) {
    $sql .= ' AND a.status_kelayakan = :status';
    $params[':status'] = $status;
}

$sql .= ' GROUP BY a.alat_id, a.nama_alat, a.status_kelayakan, k.nama_kategori ORDER BY k.nama_kategori, a.nama_alat';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alats = $stmt->fetchAll();

$pageTitle = 'Alat Musik — MAX Logistik IPB';
$activeNav = 'alat';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span> <span>Alat Musik</span>
      </div>
      <h1 class="page-title">Inventaris Alat Musik</h1>
      <p class="page-subtitle">Kelola katalog instrumen UKM Musik IPB beserta kategori dan status kelayakannya.</p>
    </div>
    <a href="create.php" class="btn btn-primary">+ Tambah Alat Musik</a>
  </div>

  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Total Instrumen</div>
      <div class="kpi-value"><?= (int) $stats['total'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Layak Sewa</div>
      <div class="kpi-value text-success"><?= (int) $stats['layak'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Perlu Perbaikan</div>
      <div class="kpi-value" style="color: var(--warning);"><?= (int) $stats['perbaikan'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Rusak (Diblokir Sewa)</div>
      <div class="kpi-value text-danger"><?= (int) $stats['rusak'] ?></div>
    </div>
  </div>

  <div class="card">
    <form method="get" class="filter-bar">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama alat musik..." style="flex: 1 1 220px;">
      <select name="kategori_id" style="flex: 0 1 200px;">
        <option value="0">Semua Kategori</option>
        <?php foreach ($kategoris as $kat): ?>
          <option value="<?= (int) $kat['kategori_id'] ?>" <?= $kategoriId === (int) $kat['kategori_id'] ? 'selected' : '' ?>>
            <?= e($kat['nama_kategori']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="status" style="flex: 0 1 180px;">
        <option value="">Semua Status</option>
        <?php foreach (['Layak', 'Perlu Perbaikan', 'Rusak'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary">Filter</button>
      <?php if ($q !== '' || $kategoriId > 0 || $status !== ''): ?>
        <a href="index.php" class="btn btn-ghost">Reset</a>
      <?php endif; ?>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Alat Musik</th>
            <th>Kategori</th>
            <th>Status Kelayakan</th>
            <th>Riwayat Sewa</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($alats)): ?>
            <tr>
              <td colspan="6" class="empty-state">Tidak ada data alat musik yang sesuai filter.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($alats as $a): ?>
              <tr>
                <td class="font-mono text-muted">#<?= (int) $a['alat_id'] ?></td>
                <td style="font-weight: 600;"><?= e($a['nama_alat']) ?></td>
                <td><?= e($a['nama_kategori']) ?></td>
                <td>
                  <span class="badge <?= statusBadgeClass($a['status_kelayakan']) ?>">
                    <?= e($a['status_kelayakan']) ?>
                  </span>
                </td>
                <td class="text-muted"><?= (int) $a['jumlah_sewa'] ?> kontrak</td>
                <td>
                  <div class="actions-cell" style="justify-content: flex-end;">
                    <a href="edit.php?id=<?= (int) $a['alat_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <form method="post" action="delete.php" style="margin: 0;">
                      <input type="hidden" name="alat_id" value="<?= (int) $a['alat_id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Yakin ingin menghapus alat '<?= e($a['nama_alat']) ?>'?">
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
