<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();

// Aksi cepat verifikasi lunas langsung dari halaman daftar termin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'lunas') {
    $terminId = (int) ($_POST['termin_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE termin_pembayaran SET status_lunas = 'Lunas' WHERE termin_id = :id");
        $stmt->execute([':id' => $terminId]);
        setFlash('success', "Termin #{$terminId} berhasil diverifikasi Lunas.");
    } catch (PDOException $e) {
        setFlash('error', friendlyPgError($e));
    }
    redirect('index.php');
}

$filter = trim((string) ($_GET['filter'] ?? ''));

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(nominal) FILTER (WHERE status_lunas = 'Lunas'), 0) AS total_lunas,
        COALESCE(SUM(nominal) FILTER (WHERE status_lunas = 'Belum'), 0) AS total_belum,
        COUNT(*) FILTER (WHERE status_lunas = 'Belum' AND tanggal_jatuh_tempo < CURRENT_DATE) AS menunggak
    FROM termin_pembayaran
")->fetch();

$sql = "
    SELECT t.termin_id,
           t.kontrak_id,
           t.urutan_termin,
           t.nominal,
           t.tanggal_jatuh_tempo,
           t.status_lunas,
           p.nama AS nama_penyewa,
           (CURRENT_DATE - t.tanggal_jatuh_tempo) AS hari_terlambat
    FROM termin_pembayaran t
    JOIN kontrak_sewa ks ON t.kontrak_id = ks.kontrak_id
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    WHERE 1=1
";
if ($filter === 'Lunas') {
    $sql .= " AND t.status_lunas = 'Lunas'";
} elseif ($filter === 'Belum') {
    $sql .= " AND t.status_lunas = 'Belum'";
} elseif ($filter === 'Menunggak') {
    $sql .= " AND t.status_lunas = 'Belum' AND t.tanggal_jatuh_tempo < CURRENT_DATE";
}
$sql .= ' ORDER BY t.tanggal_jatuh_tempo ASC, t.kontrak_id ASC, t.urutan_termin ASC';

$termins = $pdo->query($sql)->fetchAll();

// Rekap status pembayaran per kontrak (Mission Objective 4)
$rekapKontrak = $pdo->query("
    SELECT ks.kontrak_id,
           p.nama AS nama_penyewa,
           ks.total_biaya,
           COALESCE(SUM(t.nominal) FILTER (WHERE t.status_lunas = 'Lunas'), 0) AS total_terbayar,
           ks.total_biaya - COALESCE(SUM(t.nominal) FILTER (WHERE t.status_lunas = 'Lunas'), 0) AS sisa_tagihan,
           CASE
               WHEN COUNT(t.termin_id) = 0 THEN 'Belum Ada Termin'
               WHEN COUNT(*) FILTER (WHERE t.status_lunas = 'Belum') = 0 THEN 'Lunas'
               ELSE 'Belum Lunas'
           END AS status_pembayaran
    FROM kontrak_sewa ks
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    LEFT JOIN termin_pembayaran t ON ks.kontrak_id = t.kontrak_id
    GROUP BY ks.kontrak_id, p.nama, ks.total_biaya
    ORDER BY ks.kontrak_id DESC
")->fetchAll();

$pageTitle = 'Termin Pembayaran — MAX Logistik IPB';
$activeNav = 'termin';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span> <span>Termin Pembayaran</span>
      </div>
      <h1 class="page-title">Termin Pembayaran</h1>
      <p class="page-subtitle">Pantau cicilan bertahap (maks. 3 termin per kontrak), verifikasi pelunasan, dan deteksi tunggakan.</p>
    </div>
    <a href="create.php" class="btn btn-primary">+ Tambah Termin</a>
  </div>

  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-label">Total Termin Tercatat</div>
      <div class="kpi-value"><?= (int) $stats['total'] ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Dana Terbayar (Lunas)</div>
      <div class="kpi-value text-success" style="font-size: 20px;"><?= formatRupiah($stats['total_lunas']) ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Sisa Belum Lunas</div>
      <div class="kpi-value" style="font-size: 20px; color: var(--info);"><?= formatRupiah($stats['total_belum']) ?></div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Termin Menunggak</div>
      <div class="kpi-value text-danger"><?= (int) $stats['menunggak'] ?></div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Termin Pembayaran</h2>
      <div class="actions-cell">
        <?php foreach (['' => 'Semua', 'Belum' => 'Belum Lunas', 'Menunggak' => 'Menunggak', 'Lunas' => 'Lunas'] as $key => $label): ?>
          <a href="index.php<?= $key !== '' ? '?filter=' . urlencode($key) : '' ?>"
             class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-ghost' ?>">
            <?= e($label) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kontrak</th>
            <th>Penyewa</th>
            <th>Termin</th>
            <th>Nominal</th>
            <th>Jatuh Tempo</th>
            <th>Status</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($termins)): ?>
            <tr>
              <td colspan="7" class="empty-state">Tidak ada data termin pembayaran untuk filter ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($termins as $t): ?>
              <?php $terlambat = ($t['status_lunas'] === 'Belum' && (int) $t['hari_terlambat'] > 0); ?>
              <tr>
                <td>
                  <a href="../kontrak/detail.php?id=<?= (int) $t['kontrak_id'] ?>" class="text-accent font-mono" style="font-weight: 700;">
                    #<?= (int) $t['kontrak_id'] ?>
                  </a>
                </td>
                <td style="font-weight: 600;"><?= e($t['nama_penyewa']) ?></td>
                <td>Termin ke-<?= (int) $t['urutan_termin'] ?></td>
                <td style="font-weight: 600;"><?= formatRupiah($t['nominal']) ?></td>
                <td><?= formatTanggal($t['tanggal_jatuh_tempo']) ?></td>
                <td>
                  <?php if ($terlambat): ?>
                    <span class="badge badge-danger">Menunggak (<?= (int) $t['hari_terlambat'] ?> hari)</span>
                  <?php else: ?>
                    <span class="badge <?= statusBadgeClass($t['status_lunas']) ?>"><?= e($t['status_lunas']) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="actions-cell" style="justify-content: flex-end;">
                    <?php if ($t['status_lunas'] !== 'Lunas'): ?>
                      <form method="post" style="margin: 0;">
                        <input type="hidden" name="action" value="lunas">
                        <input type="hidden" name="termin_id" value="<?= (int) $t['termin_id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm">&#10003; Lunas</button>
                      </form>
                    <?php endif; ?>
                    <a href="edit.php?id=<?= (int) $t['termin_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <form method="post" action="delete.php" style="margin: 0;">
                      <input type="hidden" name="termin_id" value="<?= (int) $t['termin_id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Hapus Termin ke-<?= (int) $t['urutan_termin'] ?> pada Kontrak #<?= (int) $t['kontrak_id'] ?>?">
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

  <!-- REKAP PEMBAYARAN PER KONTRAK -->
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Rekap Status Pembayaran per Kontrak</h2>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kontrak</th>
            <th>Penyewa</th>
            <th>Total Biaya</th>
            <th>Total Terbayar</th>
            <th>Sisa Tagihan</th>
            <th>Status Pembayaran</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rekapKontrak as $rk): ?>
            <tr>
              <td>
                <a href="../kontrak/detail.php?id=<?= (int) $rk['kontrak_id'] ?>" class="text-accent font-mono" style="font-weight: 700;">
                  #<?= (int) $rk['kontrak_id'] ?>
                </a>
              </td>
              <td style="font-weight: 600;"><?= e($rk['nama_penyewa']) ?></td>
              <td><?= formatRupiah($rk['total_biaya']) ?></td>
              <td class="text-success"><?= formatRupiah($rk['total_terbayar']) ?></td>
              <td class="<?= (float) $rk['sisa_tagihan'] > 0 ? 'text-danger' : 'text-muted' ?>" style="font-weight: 600;">
                <?= formatRupiah($rk['sisa_tagihan']) ?>
              </td>
              <td>
                <span class="badge <?= statusBadgeClass($rk['status_pembayaran']) ?>">
                  <?= e($rk['status_pembayaran']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
