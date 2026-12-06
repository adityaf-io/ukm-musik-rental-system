<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();

$pihaks = $pdo->query("
    SELECT p.pihak_id, p.nama,
           CASE
               WHEN m.pihak_id IS NOT NULL THEN 'Mahasiswa Internal (' || m.nim || ')'
               WHEN v.pihak_id IS NOT NULL THEN 'Vendor Eksternal (' || v.nama_perusahaan || ')'
               ELSE 'Lainnya'
           END AS keterangan
    FROM pihak_transaksi p
    LEFT JOIN mahasiswa_internal m ON p.pihak_id = m.pihak_id
    LEFT JOIN vendor_eksternal v ON p.pihak_id = v.pihak_id
    ORDER BY p.nama
")->fetchAll();

$stafs = $pdo->query('SELECT staf_id, nama_lengkap, jabatan FROM pengurus_logistik ORDER BY staf_id')->fetchAll();

$errors         = [];
$pihakId        = 0;
$stafId         = 0;
$tanggalMulai   = date('Y-m-d');
$tanggalSelesai = date('Y-m-d', strtotime('+2 days'));
$totalBiaya     = '0';
$statusApproval = 'Menunggu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pihakId        = (int) ($_POST['pihak_id'] ?? 0);
    $stafId         = (int) ($_POST['staf_id'] ?? 0);
    $tanggalMulai   = trim((string) ($_POST['tanggal_mulai'] ?? ''));
    $tanggalSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
    $totalBiaya     = trim((string) ($_POST['total_biaya'] ?? '0'));
    $statusApproval = trim((string) ($_POST['status_approval'] ?? 'Menunggu'));

    if ($pihakId <= 0) {
        $errors[] = 'Pihak penyewa wajib dipilih.';
    }
    if ($stafId <= 0) {
        $errors[] = 'Pengurus penanggung jawab wajib dipilih.';
    }
    if ($tanggalMulai === '' || $tanggalSelesai === '') {
        $errors[] = 'Tanggal mulai dan tanggal selesai wajib diisi.';
    }
    if (!is_numeric($totalBiaya)) {
        $errors[] = 'Total biaya harus berupa angka.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO kontrak_sewa (tanggal_mulai, tanggal_selesai, status_approval, total_biaya, pihak_id, staf_id)
                VALUES (:tanggal_mulai, :tanggal_selesai, :status_approval, :total_biaya, :pihak_id, :staf_id)
                RETURNING kontrak_id
            ");
            $stmt->execute([
                ':tanggal_mulai'   => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
                ':status_approval' => $statusApproval,
                ':total_biaya'     => (float) $totalBiaya,
                ':pihak_id'        => $pihakId,
                ':staf_id'         => $stafId,
            ]);
            $newId = (int) $stmt->fetchColumn();

            setFlash('success', "Kontrak sewa #{$newId} berhasil dibuat. Silakan tambahkan rincian alat dan termin pembayaran.");
            redirect("detail.php?id={$newId}");
        } catch (PDOException $e) {
            $errors[] = friendlyPgError($e);
        }
    }
}

$pageTitle = 'Buat Kontrak Sewa — MAX Logistik IPB';
$activeNav = 'kontrak';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span>
        <a href="index.php">Kontrak Sewa</a> <span>/</span>
        <span>Buat Baru</span>
      </div>
      <h1 class="page-title">Buat Kontrak Sewa Baru</h1>
      <p class="page-subtitle">Ajukan dokumen kontrak sewa baru. Setelah tersimpan, kamu bisa menambahkan rincian alat dan termin pembayaran.</p>
    </div>
    <a href="index.php" class="btn btn-ghost">&larr; Kembali</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <div><?= implode('<br>', array_map('e', $errors)) ?></div>
    </div>
  <?php endif; ?>

  <div class="card form-card">
    <form method="post">
      <div class="form-group">
        <label for="pihak_id">Pihak Penyewa <span class="required">*</span></label>
        <select id="pihak_id" name="pihak_id" required>
          <option value="">-- Pilih Mahasiswa Internal / Vendor Eksternal --</option>
          <?php foreach ($pihaks as $p): ?>
            <option value="<?= (int) $p['pihak_id'] ?>" <?= $pihakId === (int) $p['pihak_id'] ? 'selected' : '' ?>>
              <?= e($p['nama']) ?> &mdash; <?= e($p['keterangan']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="staf_id">Pengurus Penanggung Jawab <span class="required">*</span></label>
        <select id="staf_id" name="staf_id" required>
          <option value="">-- Pilih Pengurus Logistik --</option>
          <?php foreach ($stafs as $s): ?>
            <option value="<?= (int) $s['staf_id'] ?>" <?= $stafId === (int) $s['staf_id'] ? 'selected' : '' ?>>
              <?= e($s['nama_lengkap']) ?> (<?= e($s['jabatan']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal_mulai">Tanggal Mulai Sewa <span class="required">*</span></label>
          <input type="date" id="tanggal_mulai" name="tanggal_mulai" required value="<?= e($tanggalMulai) ?>">
        </div>

        <div class="form-group">
          <label for="tanggal_selesai">Tanggal Selesai Sewa <span class="required">*</span></label>
          <input type="date" id="tanggal_selesai" name="tanggal_selesai" required value="<?= e($tanggalSelesai) ?>">
          <span class="form-hint">Harus &ge; tanggal mulai (divalidasi CHECK constraint).</span>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="total_biaya">Total Biaya Sewa (Rp) <span class="required">*</span></label>
          <input type="number" id="total_biaya" name="total_biaya" step="1000" required
                 value="<?= e($totalBiaya) ?>">
        </div>

        <div class="form-group">
          <label for="status_approval">Status Awal Approval</label>
          <select id="status_approval" name="status_approval">
            <?php foreach (['Menunggu', 'Disetujui', 'Ditolak'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusApproval === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan &amp; Lanjut Pilih Alat &rarr;</button>
        <a href="index.php" class="btn btn-ghost">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
