<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = getDB();
$id  = (int) ($_GET['id'] ?? $_POST['kontrak_id'] ?? 0);

// Tangani aksi POST pada halaman detail: approval cepat, tambah rincian alat, hapus rincian alat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'set_approval') {
            $newStatus = trim((string) ($_POST['status_approval'] ?? ''));
            $stmt = $pdo->prepare('UPDATE kontrak_sewa SET status_approval = :status WHERE kontrak_id = :id');
            $stmt->execute([':status' => $newStatus, ':id' => $id]);
            setFlash('success', "Status approval Kontrak #{$id} diperbarui menjadi \"{$newStatus}\".");
        } elseif ($action === 'add_rincian') {
            $alatId = (int) ($_POST['alat_id'] ?? 0);
            $jumlah = (int) ($_POST['jumlah'] ?? 1);

            if ($alatId <= 0) {
                setFlash('error', 'Silakan pilih alat musik terlebih dahulu.');
            } else {
                // INSERT ke rincian_sewa — Trigger trg_cek_kelayakan_alat otomatis menolak alat berstatus Rusak!
                $stmt = $pdo->prepare('INSERT INTO rincian_sewa (kontrak_id, alat_id, jumlah) VALUES (:kontrak_id, :alat_id, :jumlah)');
                $stmt->execute([
                    ':kontrak_id' => $id,
                    ':alat_id'    => $alatId,
                    ':jumlah'     => $jumlah,
                ]);
                setFlash('success', 'Alat musik berhasil ditambahkan ke rincian sewa.');
            }
        } elseif ($action === 'delete_rincian') {
            $rincianId = (int) ($_POST['rincian_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM rincian_sewa WHERE rincian_id = :rincian_id AND kontrak_id = :kontrak_id');
            $stmt->execute([':rincian_id' => $rincianId, ':kontrak_id' => $id]);
            setFlash('success', 'Item alat berhasil dihapus dari rincian sewa.');
        } elseif ($action === 'lunas_termin') {
            $terminId = (int) ($_POST['termin_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE termin_pembayaran SET status_lunas = 'Lunas' WHERE termin_id = :termin_id AND kontrak_id = :kontrak_id");
            $stmt->execute([':termin_id' => $terminId, ':kontrak_id' => $id]);
            setFlash('success', 'Termin pembayaran berhasil diverifikasi Lunas.');
        }
    } catch (PDOException $e) {
        setFlash('error', friendlyPgError($e));
    }

    redirect("detail.php?id={$id}");
}

// Ambil data detail kontrak
$stmt = $pdo->prepare("
    SELECT ks.*,
           p.nama AS nama_penyewa,
           p.nomor_kontak,
           p.alamat,
           CASE
               WHEN m.pihak_id IS NOT NULL THEN 'Mahasiswa Internal'
               WHEN v.pihak_id IS NOT NULL THEN 'Vendor Eksternal'
               ELSE '-'
           END AS jenis_pihak,
           COALESCE(m.nim, v.npwp) AS identitas_khusus,
           COALESCE(m.program_studi, v.nama_perusahaan) AS instansi_khusus,
           s.nama_lengkap AS pengurus_pj,
           s.jabatan AS jabatan_pj
    FROM kontrak_sewa ks
    JOIN pihak_transaksi p ON ks.pihak_id = p.pihak_id
    LEFT JOIN mahasiswa_internal m ON p.pihak_id = m.pihak_id
    LEFT JOIN vendor_eksternal v ON p.pihak_id = v.pihak_id
    JOIN pengurus_logistik s ON ks.staf_id = s.staf_id
    WHERE ks.kontrak_id = :id
");
$stmt->execute([':id' => $id]);
$kontrak = $stmt->fetch();

if (!$kontrak) {
    setFlash('error', 'Kontrak sewa tidak ditemukan.');
    redirect('index.php');
}

// Daftar rincian alat dalam kontrak
$stmtRincian = $pdo->prepare("
    SELECT r.rincian_id, r.jumlah, a.alat_id, a.nama_alat, a.status_kelayakan, k.nama_kategori
    FROM rincian_sewa r
    JOIN alat_musik a ON r.alat_id = a.alat_id
    JOIN kategori_alat k ON a.kategori_id = k.kategori_id
    WHERE r.kontrak_id = :id
    ORDER BY r.rincian_id
");
$stmtRincian->execute([':id' => $id]);
$rincians = $stmtRincian->fetchAll();

// Semua alat untuk dropdown tambah rincian (termasuk yang Rusak agar bisa demo Trigger!)
$allAlats = $pdo->query("
    SELECT a.alat_id, a.nama_alat, a.status_kelayakan, k.nama_kategori
    FROM alat_musik a
    JOIN kategori_alat k ON a.kategori_id = k.kategori_id
    ORDER BY k.nama_kategori, a.nama_alat
")->fetchAll();

// Daftar termin pembayaran dalam kontrak
$stmtTermin = $pdo->prepare("
    SELECT t.*, (CURRENT_DATE - t.tanggal_jatuh_tempo) AS hari_terlambat
    FROM termin_pembayaran t
    WHERE t.kontrak_id = :id
    ORDER BY t.urutan_termin ASC
");
$stmtTermin->execute([':id' => $id]);
$termins = $stmtTermin->fetchAll();

// Rekap pembayaran (sesuai Mission Objective 4)
$totalBiaya    = (float) $kontrak['total_biaya'];
$totalTerbayar = 0.0;
$belumCount    = 0;
foreach ($termins as $t) {
    if ($t['status_lunas'] === 'Lunas') {
        $totalTerbayar += (float) $t['nominal'];
    } else {
        $belumCount++;
    }
}
$sisaTagihan = max(0, $totalBiaya - $totalTerbayar);
if (count($termins) === 0) {
    $statusBayar = 'Belum Ada Termin';
} elseif ($belumCount === 0) {
    $statusBayar = 'Lunas';
} else {
    $statusBayar = 'Belum Lunas';
}

$pageTitle = "Detail Kontrak #{$id} — MAX Logistik IPB";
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
        <span>Kontrak #<?= (int) $id ?></span>
      </div>
      <h1 class="page-title">Detail Kontrak #<?= (int) $id ?></h1>
      <p class="page-subtitle">
        <?= e($kontrak['nama_penyewa']) ?> &bull; <?= e($kontrak['jenis_pihak']) ?>
      </p>
    </div>

    <div class="actions-cell">
      <a href="edit.php?id=<?= (int) $id ?>" class="btn btn-secondary">Edit Kontrak</a>
      <form method="post" action="delete.php" style="margin: 0;">
        <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
        <button type="submit" class="btn btn-danger"
                data-confirm="Hapus Kontrak #<?= (int) $id ?>? Semua rincian sewa dan termin pembayarannya akan ikut terhapus (ON DELETE CASCADE).">
          Hapus Kontrak
        </button>
      </form>
      <a href="index.php" class="btn btn-ghost">&larr; Kembali</a>
    </div>
  </div>

  <!-- BAGIAN 1: RINGKASAN KONTRAK & APPROVAL -->
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Informasi Kontrak &amp; Persetujuan</h2>
      </div>
      <div class="actions-cell">
        <span class="badge <?= statusBadgeClass($kontrak['status_approval']) ?>" style="font-size: 13px; padding: 6px 12px;">
          <?= e($kontrak['status_approval']) ?>
        </span>
        <?php if ($kontrak['status_approval'] !== 'Disetujui'): ?>
          <form method="post" style="margin: 0;">
            <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
            <input type="hidden" name="action" value="set_approval">
            <input type="hidden" name="status_approval" value="Disetujui">
            <button type="submit" class="btn btn-success btn-sm">&#10003; Setujui Kontrak</button>
          </form>
        <?php endif; ?>
        <?php if ($kontrak['status_approval'] !== 'Ditolak'): ?>
          <form method="post" style="margin: 0;">
            <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
            <input type="hidden" name="action" value="set_approval">
            <input type="hidden" name="status_approval" value="Ditolak">
            <button type="submit" class="btn btn-danger btn-sm">&times; Tolak</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-item">
        <div class="detail-label">Penyewa (<?= e($kontrak['jenis_pihak']) ?>)</div>
        <div class="detail-val"><?= e($kontrak['nama_penyewa']) ?></div>
        <div class="text-muted" style="font-size: 12.5px; margin-top: 2px;">
          <?= e($kontrak['instansi_khusus']) ?> &bull; <?= e($kontrak['nomor_kontak']) ?>
        </div>
      </div>
      <div class="detail-item">
        <div class="detail-label">Periode Sewa</div>
        <div class="detail-val"><?= formatTanggal($kontrak['tanggal_mulai']) ?> &ndash; <?= formatTanggal($kontrak['tanggal_selesai']) ?></div>
      </div>
      <div class="detail-item">
        <div class="detail-label">Pengurus Penanggung Jawab</div>
        <div class="detail-val"><?= e($kontrak['pengurus_pj']) ?></div>
        <div class="text-muted" style="font-size: 12.5px; margin-top: 2px;"><?= e($kontrak['jabatan_pj']) ?></div>
      </div>
      <div class="detail-item">
        <div class="detail-label">Total Biaya Kontrak</div>
        <div class="detail-val text-accent"><?= formatRupiah($kontrak['total_biaya']) ?></div>
      </div>
    </div>
  </div>

  <!-- BAGIAN 2: RINCIAN ALAT MUSIK YANG DISEWA (RELASI M:N + TRIGGER) -->
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Rincian Alat Musik yang Disewa</h2>
        <div class="text-muted" style="font-size: 13px;">
          Coba pilih alat berstatus <strong>Rusak</strong> untuk mendemonstrasikan penolakan otomatis dari Trigger <code>trg_cek_kelayakan_alat</code>.
        </div>
      </div>
    </div>

    <form method="post" class="inline-form">
      <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
      <input type="hidden" name="action" value="add_rincian">

      <div class="form-group" style="flex: 2 1 300px;">
        <label for="alat_id">Pilih Alat Musik</label>
        <select id="alat_id" name="alat_id" required>
          <option value="">-- Pilih Instrumen --</option>
          <?php foreach ($allAlats as $a): ?>
            <option value="<?= (int) $a['alat_id'] ?>">
              <?= e($a['nama_alat']) ?> — <?= e($a['nama_kategori']) ?> [<?= e($a['status_kelayakan']) ?>]
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="flex: 0 1 120px;">
        <label for="jumlah">Jumlah Unit</label>
        <input type="number" id="jumlah" name="jumlah" min="1" value="1" required>
      </div>

      <button type="submit" class="btn btn-primary">+ Tambah Alat</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Alat Musik</th>
            <th>Kategori</th>
            <th>Status Kelayakan</th>
            <th>Jumlah</th>
            <th style="text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rincians)): ?>
            <tr>
              <td colspan="5" class="empty-state">Belum ada alat musik yang ditambahkan pada kontrak ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($rincians as $r): ?>
              <tr>
                <td style="font-weight: 600;"><?= e($r['nama_alat']) ?></td>
                <td><?= e($r['nama_kategori']) ?></td>
                <td><span class="badge <?= statusBadgeClass($r['status_kelayakan']) ?>"><?= e($r['status_kelayakan']) ?></span></td>
                <td><?= (int) $r['jumlah'] ?> unit</td>
                <td style="text-align: right;">
                  <form method="post" style="margin: 0; display: inline;">
                    <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
                    <input type="hidden" name="action" value="delete_rincian">
                    <input type="hidden" name="rincian_id" value="<?= (int) $r['rincian_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"
                            data-confirm="Hapus '<?= e($r['nama_alat']) ?>' dari kontrak ini?">
                      Hapus
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- BAGIAN 3: TERMIN PEMBAYARAN (ENTITAS LEMAH) -->
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Termin Pembayaran</h2>
        <div class="text-muted" style="font-size: 13px;">
          Terbayar: <strong class="text-success"><?= formatRupiah($totalTerbayar) ?></strong> &bull;
          Sisa Tagihan: <strong class="<?= $sisaTagihan > 0 ? 'text-danger' : 'text-success' ?>"><?= formatRupiah($sisaTagihan) ?></strong> &bull;
          Status: <span class="badge <?= statusBadgeClass($statusBayar) ?>"><?= e($statusBayar) ?></span>
        </div>
      </div>
      <?php if (count($termins) < 3): ?>
        <a href="../termin/create.php?kontrak_id=<?= (int) $id ?>" class="btn btn-primary btn-sm">+ Tambah Termin</a>
      <?php else: ?>
        <span class="badge badge-muted">Maksimal 3 Termin Tercapai</span>
      <?php endif; ?>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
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
              <td colspan="5" class="empty-state">Belum ada jadwal termin pembayaran untuk kontrak ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($termins as $t): ?>
              <?php $terlambat = ($t['status_lunas'] === 'Belum' && (int) $t['hari_terlambat'] > 0); ?>
              <tr>
                <td style="font-weight: 600;">Termin ke-<?= (int) $t['urutan_termin'] ?></td>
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
                        <input type="hidden" name="kontrak_id" value="<?= (int) $id ?>">
                        <input type="hidden" name="action" value="lunas_termin">
                        <input type="hidden" name="termin_id" value="<?= (int) $t['termin_id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm">&#10003; Tandai Lunas</button>
                      </form>
                    <?php endif; ?>
                    <a href="../termin/edit.php?id=<?= (int) $t['termin_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <form method="post" action="../termin/delete.php" style="margin: 0;">
                      <input type="hidden" name="termin_id" value="<?= (int) $t['termin_id'] ?>">
                      <input type="hidden" name="return_to" value="../kontrak/detail.php?id=<?= (int) $id ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Hapus Termin ke-<?= (int) $t['urutan_termin'] ?>?">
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
