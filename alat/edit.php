<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();
$id  = (int) ($_GET['id'] ?? $_POST['alat_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM alat_musik WHERE alat_id = :id');
$stmt->execute([':id' => $id]);
$alat = $stmt->fetch();

if (!$alat) {
    setFlash('error', 'Data alat musik tidak ditemukan.');
    redirect('index.php');
}

$kategoris = $pdo->query('SELECT kategori_id, nama_kategori FROM kategori_alat ORDER BY nama_kategori')->fetchAll();

$errors          = [];
$namaAlat        = $alat['nama_alat'];
$kategoriId      = (int) $alat['kategori_id'];
$statusKelayakan = $alat['status_kelayakan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaAlat        = trim((string) ($_POST['nama_alat'] ?? ''));
    $kategoriId      = (int) ($_POST['kategori_id'] ?? 0);
    $statusKelayakan = trim((string) ($_POST['status_kelayakan'] ?? ''));

    if ($namaAlat === '') {
        $errors[] = 'Nama alat musik wajib diisi.';
    }
    if ($kategoriId <= 0) {
        $errors[] = 'Kategori alat wajib dipilih.';
    }
    if (!in_array($statusKelayakan, ['Layak', 'Perlu Perbaikan', 'Rusak'], true)) {
        $errors[] = 'Status kelayakan tidak valid.';
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare("
                UPDATE alat_musik
                SET nama_alat = :nama_alat,
                    kategori_id = :kategori_id,
                    status_kelayakan = :status_kelayakan
                WHERE alat_id = :id
            ");
            $upd->execute([
                ':nama_alat'        => $namaAlat,
                ':kategori_id'      => $kategoriId,
                ':status_kelayakan' => $statusKelayakan,
                ':id'               => $id,
            ]);
            setFlash('success', "Alat musik \"{$namaAlat}\" berhasil diperbarui.");
            redirect('index.php');
        } catch (PDOException $e) {
            $errors[] = friendlyPgError($e);
        }
    }
}

$pageTitle = 'Edit Alat Musik — MAX Logistik IPB';
$activeNav = 'alat';
$basePath  = '../';
require __DIR__ . '/../layout/header.php';
?>

<div class="container page-wrap">
  <div class="page-head">
    <div>
      <div class="breadcrumb">
        <a href="../index.php">Beranda</a> <span>/</span>
        <a href="index.php">Alat Musik</a> <span>/</span>
        <span>Edit #<?= (int) $id ?></span>
      </div>
      <h1 class="page-title">Edit Alat Musik</h1>
      <p class="page-subtitle">Perbarui informasi atau status kelayakan instrumen #<?= (int) $id ?>.</p>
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
      <input type="hidden" name="alat_id" value="<?= (int) $id ?>">

      <div class="form-group">
        <label for="nama_alat">Nama &amp; Model Alat <span class="required">*</span></label>
        <input type="text" id="nama_alat" name="nama_alat" maxlength="100" required
               value="<?= e($namaAlat) ?>">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="kategori_id">Kategori Alat <span class="required">*</span></label>
          <select id="kategori_id" name="kategori_id" required>
            <?php foreach ($kategoris as $kat): ?>
              <option value="<?= (int) $kat['kategori_id'] ?>" <?= $kategoriId === (int) $kat['kategori_id'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="status_kelayakan">Status Kelayakan <span class="required">*</span></label>
          <select id="status_kelayakan" name="status_kelayakan" required>
            <?php foreach (['Layak', 'Perlu Perbaikan', 'Rusak'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusKelayakan === $st ? 'selected' : '' ?>><?= e($st) ?></option>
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
