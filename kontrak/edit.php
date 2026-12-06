<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();
$id  = (int) ($_GET['id'] ?? $_POST['kontrak_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM kontrak_sewa WHERE kontrak_id = :id');
$stmt->execute([':id' => $id]);
$kontrak = $stmt->fetch();

if (!$kontrak) {
    setFlash('error', 'Data kontrak sewa tidak ditemukan.');
    redirect('index.php');
}

$pihaks = $pdo->query("
    SELECT p.pihak_id, p.nama,
           CASE
               WHEN m.pihak_id IS NOT NULL THEN 'Mahasiswa Internal'
               WHEN v.pihak_id IS NOT NULL THEN 'Vendor Eksternal'
               ELSE 'Lainnya'
           END AS jenis
    FROM pihak_transaksi p
    LEFT JOIN mahasiswa_internal m ON p.pihak_id = m.pihak_id
    LEFT JOIN vendor_eksternal v ON p.pihak_id = v.pihak_id
    ORDER BY p.nama
")->fetchAll();

$stafs = $pdo->query('SELECT staf_id, nama_lengkap, jabatan FROM pengurus_logistik ORDER BY staf_id')->fetchAll();

$errors         = [];
$pihakId        = (int) $kontrak['pihak_id'];
$stafId         = (int) $kontrak['staf_id'];
$tanggalMulai   = (string) $kontrak['tanggal_mulai'];
$tanggalSelesai = (string) $kontrak['tanggal_selesai'];
$totalBiaya     = (string) $kontrak['total_biaya'];
$statusApproval = (string) $kontrak['status_approval'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pihakId        = (int) ($_POST['pihak_id'] ?? 0);
    $stafId         = (int) ($_POST['staf_id'] ?? 0);
    $tanggalMulai   = trim((string) ($_POST['tanggal_mulai'] ?? ''));
    $tanggalSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
    $totalBiaya     = trim((string) ($_POST['total_biaya'] ?? '0'));
    $statusApproval = trim((string) ($_POST['status_approval'] ?? 'Menunggu'));

    if ($pihakId <= 0 || $stafId <= 0) {
        $errors[] = 'Pihak penyewa dan pengurus penanggung jawab wajib dipilih.';
    }
    if ($tanggalMulai === '' || $tanggalSelesai === '') {
        $errors[] = 'Tanggal mulai dan tanggal selesai wajib diisi.';
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare("
                UPDATE kontrak_sewa
                SET pihak_id = :pihak_id,
                    staf_id = :staf_id,
                    tanggal_mulai = :tanggal_mulai,
                    tanggal_selesai = :tanggal_selesai,
                    total_biaya = :total_biaya,
                    status_approval = :status_approval
                WHERE kontrak_id = :id
            ");
            $upd->execute([
                ':pihak_id'        => $pihakId,
                ':staf_id'         => $stafId,
                ':tanggal_mulai'   => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
                ':total_biaya'     => (float) $totalBiaya,
                ':status_approval' => $statusApproval,
                ':id'              => $id,
            ]);
            setFlash('success', "Kontrak sewa #{$id} berhasil diperbarui.");
            redirect("detail.php?id={$id}");
        } catch (PDOException $e) {
            $errors[] = friendlyPgError($e);
        }
    }
}

$pageTitle = "Edit Kontrak #{$id} — MAX Logistik IPB";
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
        <a href="detail.php?id=<?= (int) $id ?>">Kontrak #<?= (int) $id ?></a> <span>/</span>
        <span>Edit</span>
      </div>
      <h1 class="page-title">Edit Kontrak #<?= (int) $id ?></h1>
      <p class="page-subtitle">Perbarui jadwal sewa, total biaya, penanggung jawab, atau status approval.</p>
    </div>
    <a href="detail.php?id=<?= (int) $id ?>" class="btn btn-ghost">&larr; Kembali</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <div><?= implode('<br>', array_map('e', $errors)) ?></div>
    </div>
  <?php endif; ?>

  <div class="card form-card">
    <form method="post">
      <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">

      <div class="form-group">
        <label for="pihak_id">Pihak Penyewa <span class="required">*</span></label>
        <select id="pihak_id" name="pihak_id" required>
          <?php foreach ($pihaks as $p): ?>
            <option value="<?= (int) $p['pihak_id'] ?>" <?= $pihakId === (int) $p['pihak_id'] ? 'selected' : '' ?>>
              <?= e($p['nama']) ?> (<?= e($p['jenis']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="staf_id">Pengurus Penanggung Jawab <span class="required">*</span></label>
        <select id="staf_id" name="staf_id" required>
          <?php foreach ($stafs as $s): ?>
            <option value="<?= (int) $s['staf_id'] ?>" <?= $stafId === (int) $s['staf_id'] ? 'selected' : '' ?>>
              <?= e($s['nama_lengkap']) ?> (<?= e($s['jabatan']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal_mulai">Tanggal Mulai <span class="required">*</span></label>
          <input type="date" id="tanggal_mulai" name="tanggal_mulai" required value="<?= e($tanggalMulai) ?>">
        </div>

        <div class="form-group">
          <label for="tanggal_selesai">Tanggal Selesai <span class="required">*</span></label>
          <input type="date" id="tanggal_selesai" name="tanggal_selesai" required value="<?= e($tanggalSelesai) ?>">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="total_biaya">Total Biaya Sewa (Rp) <span class="required">*</span></label>
          <input type="number" id="total_biaya" name="total_biaya" step="1000" required value="<?= e($totalBiaya) ?>">
        </div>

        <div class="form-group">
          <label for="status_approval">Status Approval <span class="required">*</span></label>
          <select id="status_approval" name="status_approval" required>
            <?php foreach (['Menunggu', 'Disetujui', 'Ditolak'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusApproval === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="detail.php?id=<?= (int) $id ?>" class="btn btn-ghost">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
