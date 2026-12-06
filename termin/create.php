<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();

$kontraks = $pdo->query("
    SELECT ks.kontrak_id, p.nama AS nama_penyewa, ks.total_biaya, ks.status_approval,
           (SELECT COUNT(*) FROM termin_pembayaran t WHERE t.kontrak_id = ks.kontrak_id) AS jumlah_termin
    FROM kontrak_sewa ks
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    ORDER BY ks.kontrak_id DESC
")->fetchAll();

$errors            = [];
$kontrakId         = (int) ($_GET['kontrak_id'] ?? $_POST['kontrak_id'] ?? 0);
$urutanTermin      = 1;
$nominal           = '';
$tanggalJatuhTempo = date('Y-m-d', strtotime('+3 days'));
$statusLunas       = 'Belum';

// Otomatis sarankan urutan termin berikutnya jika kontrak sudah dipilih
if ($kontrakId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmtNext = $pdo->prepare('SELECT COALESCE(MAX(urutan_termin), 0) + 1 FROM termin_pembayaran WHERE kontrak_id = :id');
    $stmtNext->execute([':id' => $kontrakId]);
    $urutanTermin = min(3, (int) $stmtNext->fetchColumn());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kontrakId         = (int) ($_POST['kontrak_id'] ?? 0);
    $urutanTermin      = (int) ($_POST['urutan_termin'] ?? 0);
    $nominal           = trim((string) ($_POST['nominal'] ?? ''));
    $tanggalJatuhTempo = trim((string) ($_POST['tanggal_jatuh_tempo'] ?? ''));
    $statusLunas       = trim((string) ($_POST['status_lunas'] ?? 'Belum'));

    if ($kontrakId <= 0) {
        $errors[] = 'Kontrak sewa wajib dipilih.';
    }
    if ($urutanTermin < 1 || $urutanTermin > 3) {
        $errors[] = 'Urutan termin harus antara 1 sampai 3 (maksimal 3 termin per kontrak).';
    }
    if (!is_numeric($nominal) || (float) $nominal <= 0) {
        $errors[] = 'Nominal termin harus lebih besar dari 0.';
    }
    if ($tanggalJatuhTempo === '') {
        $errors[] = 'Tanggal jatuh tempo wajib diisi.';
    }

    // Validasi maksimal 3 termin per kontrak
    if (empty($errors)) {
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM termin_pembayaran WHERE kontrak_id = :id');
        $cntStmt->execute([':id' => $kontrakId]);
        if ((int) $cntStmt->fetchColumn() >= 3) {
            $errors[] = "Kontrak #{$kontrakId} sudah memiliki maksimal 3 termin pembayaran.";
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO termin_pembayaran (kontrak_id, urutan_termin, nominal, tanggal_jatuh_tempo, status_lunas)
                VALUES (:kontrak_id, :urutan_termin, :nominal, :tanggal_jatuh_tempo, :status_lunas)
            ");
            $stmt->execute([
                ':kontrak_id'          => $kontrakId,
                ':urutan_termin'       => $urutanTermin,
                ':nominal'             => (float) $nominal,
                ':tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                ':status_lunas'        => $statusLunas,
            ]);
            setFlash('success', "Termin ke-{$urutanTermin} untuk Kontrak #{$kontrakId} berhasil ditambahkan.");
            redirect("../kontrak/detail.php?id={$kontrakId}");
        } catch (PDOException $e) {
            $errors[] = friendlyPgError($e);
        }
    }
}

$pageTitle = 'Tambah Termin Pembayaran — MAX Logistik IPB';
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
        <span>Tambah</span>
      </div>
      <h1 class="page-title">Tambah Termin Pembayaran</h1>
      <p class="page-subtitle">Tambahkan jadwal cicilan pembayaran untuk kontrak sewa (maksimal 3 termin per kontrak).</p>
    </div>
    <a href="<?= $kontrakId > 0 ? "../kontrak/detail.php?id={$kontrakId}" : 'index.php' ?>" class="btn btn-ghost">&larr; Kembali</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <div><?= implode('<br>', array_map('e', $errors)) ?></div>
    </div>
  <?php endif; ?>

  <div class="card form-card">
    <form method="post">
      <div class="form-group">
        <label for="kontrak_id">Kontrak Sewa <span class="required">*</span></label>
        <select id="kontrak_id" name="kontrak_id" required>
          <option value="">-- Pilih Kontrak Sewa --</option>
          <?php foreach ($kontraks as $k): ?>
            <option value="<?= (int) $k['kontrak_id'] ?>" <?= $kontrakId === (int) $k['kontrak_id'] ? 'selected' : '' ?>>
              #<?= (int) $k['kontrak_id'] ?> &mdash; <?= e($k['nama_penyewa']) ?> (<?= formatRupiah($k['total_biaya']) ?> | <?= (int) $k['jumlah_termin'] ?>/3 termin)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="urutan_termin">Urutan Termin (1–3) <span class="required">*</span></label>
          <input type="number" id="urutan_termin" name="urutan_termin" min="1" max="3" required value="<?= (int) $urutanTermin ?>">
          <span class="form-hint">Contoh: 1 = DP, 2 = Cicilan/Pelunasan.</span>
        </div>

        <div class="form-group">
          <label for="nominal">Nominal Tagihan (Rp) <span class="required">*</span></label>
          <input type="number" id="nominal" name="nominal" min="1" step="1000" required placeholder="Contoh: 150000" value="<?= e($nominal) ?>">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo <span class="required">*</span></label>
          <input type="date" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" required value="<?= e($tanggalJatuhTempo) ?>">
        </div>

        <div class="form-group">
          <label for="status_lunas">Status Pelunasan</label>
          <select id="status_lunas" name="status_lunas">
            <?php foreach (['Belum', 'Lunas'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusLunas === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Termin</button>
        <a href="index.php" class="btn btn-ghost">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
