<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id  = (int) ($_POST['kontrak_id'] ?? 0);
$pdo = getDB();

try {
    $stmt = $pdo->prepare('DELETE FROM kontrak_sewa WHERE kontrak_id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        setFlash('success', "Kontrak sewa #{$id} beserta rincian alat dan termin pembayarannya berhasil dihapus (ON DELETE CASCADE).");
    } else {
        setFlash('warning', 'Data kontrak sewa tidak ditemukan.');
    }
} catch (PDOException $e) {
    setFlash('error', friendlyPgError($e));
}

redirect('index.php');
