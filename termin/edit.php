<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();
$id  = (int) ($_GET['id'] ?? $_POST['termin_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*, p.nama AS nama_penyewa
    FROM termin_pembayaran t
    JOIN kontrak_sewa ks ON t.kontrak_id = ks.kontrak_id
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    WHERE t.termin_id = :id
");
$stmt->execute([':id' => $id]);
$termin = $stmt->fetch();

if (!$termin) {
    setFlash('error', 'Data termin pembayaran tidak ditemukan.');
    redirect('index.php');
}

$errors            = [];
$kontrakId         = (int) $termin['kontrak_id'];
$urutanTermin      = (int) $termin['urutan_termin'];
$nominal           = (string) $termin['nominal'];
$tanggalJatuhTempo = (string) $termin['tanggal_jatuh_tempo'];
$statusLunas       = (string) $termin['status_lunas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $urutanTermin      = (int) ($_POST['urutan_termin'] ?? 0);
    $nominal           = trim((string) ($_POST['nominal'] ?? ''));
    $tanggalJatuhTempo = trim((string) ($_POST['tanggal_jatuh_tempo'] ?? ''));
    $statusLunas       = trim((string) ($_POST['status_lunas'] ?? 'Belum'));

    if ($urutanTermin < 1 || $urutanTermin > 3) {
        $errors[] = 'Urutan termin harus antara 1 sampai 3.';
    }
    if (!is_numeric($nominal) || (float) $nominal <= 0) {
        $errors[] = 'Nominal termin harus lebih besar dari 0.';
    }
    if ($tanggalJatuhTempo === '') {
        $errors[] = 'Tanggal jatuh tempo wajib diisi.';
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare("
                UPDATE termin_pembayaran
                SET urutan_termin = :urutan_termin,
                    nominal = :nominal,
                    tanggal_jatuh_tempo = :tanggal_jatuh_tempo,
                    status_lunas = :status_lunas
                WHERE termin_id = :id
            ");
            $upd->execute([
                ':urutan_termin'       => $urutanTermin,
                ':nominal'             => (float) $nominal,
                ':tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                ':status_lunas'        => $statusLunas,
                ':id'                  => $id,
            ]);
            setFlash('success', "Termin pembayaran #{$id} berhasil diperbarui.");
            redirect("../kontrak/detail.php?id={$kontrakId}");
        } catch (PDOException $e) {
            $errors[] = friendlyPgError($e);
        }
    }
}

$pageTitle = "Edit Termin #{$id} — MAX Logistik IPB";
$activeNav = 'termin';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span>
        <a href="index.php">Termin Pembayaran</a> <span>/</span>
        <span>Edit #<?= (int) $id ?></span>
      </div>
      <h1 class="page-title">Edit Termin Pembayaran</h1>
      <p class="page-subtitle">Kontrak #<?= (int) $kontrakId ?> &mdash; <?= e($termin['nama_penyewa']) ?></p>
    </div>
    <a href="../kontrak/detail.php?id=<?= (int) $kontrakId ?>" class="btn btn-ghost">&larr; Kembali ke Kontrak</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <div><?= implode('<br>', array_map('e', $errors)) ?></div>
    </div>
  <?php endif; ?>

  <div class="card form-card">
    <form method="post">
      <input type="hidden" name="termin_id" value="<?= (int) $id ?>">

      <div class="form-grid">
        <div class="form-group">
          <label for="urutan_termin">Urutan Termin (1–3) <span class="required">*</span></label>
          <input type="number" id="urutan_termin" name="urutan_termin" min="1" max="3" required value="<?= (int) $urutanTermin ?>">
        </div>

        <div class="form-group">
          <label for="nominal">Nominal Tagihan (Rp) <span class="required">*</span></label>
          <input type="number" id="nominal" name="nominal" min="1" step="1000" required value="<?= e($nominal) ?>">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo <span class="required">*</span></label>
          <input type="date" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" required value="<?= e($tanggalJatuhTempo) ?>">
        </div>

        <div class="form-group">
          <label for="status_lunas">Status Pelunasan <span class="required">*</span></label>
          <select id="status_lunas" name="status_lunas" required>
            <?php foreach (['Belum', 'Lunas'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusLunas === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="index.php" class="btn btn-ghost">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
