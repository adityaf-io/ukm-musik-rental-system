<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id  = (int) ($_POST['alat_id'] ?? 0);
$pdo = getDB();

try {
    $stmt = $pdo->prepare('DELETE FROM alat_musik WHERE alat_id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        setFlash('success', "Alat musik #{$id} berhasil dihapus.");
    } else {
        setFlash('warning', 'Data alat musik tidak ditemukan.');
    }
} catch (PDOException $e) {
    setFlash('error', friendlyPgError($e));
}

redirect('index.php');
