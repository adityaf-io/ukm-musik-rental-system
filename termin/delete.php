<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id       = (int) ($_POST['termin_id'] ?? 0);
$returnTo = trim((string) ($_POST['return_to'] ?? 'index.php'));
// Cegah open redirect: hanya izinkan path lokal relatif
if (!preg_match('/^(index\.php|\.\.\/kontrak\/detail\.php\?id=\d+)$/', $returnTo)) {
    $returnTo = 'index.php';
}

$pdo = getDB();

try {
    $stmt = $pdo->prepare('DELETE FROM termin_pembayaran WHERE termin_id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        setFlash('success', "Termin pembayaran #{$id} berhasil dihapus.");
    } else {
        setFlash('warning', 'Data termin pembayaran tidak ditemukan.');
    }
} catch (PDOException $e) {
    setFlash('error', friendlyPgError($e));
}

redirect($returnTo);
