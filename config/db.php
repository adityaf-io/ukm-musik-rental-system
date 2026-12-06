<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi PostgreSQL menggunakan PDO (Prepared Statements).
 * Sesuaikan DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS dengan PostgreSQL lokal Anda.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', getenv('PGHOST') ?: '127.0.0.1');
define('DB_PORT', getenv('PGPORT') ?: '5432');
define('DB_NAME', getenv('PGDATABASE') ?: 'sistem_logistik_ukm_musik');
define('DB_USER', getenv('PGUSER') ?: 'postgres');
define('DB_PASS', getenv('PGPASSWORD') ?: 'postgres');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Koneksi Database Gagal — MAX Logistik IPB</title>
  <style>
    body { background:#09131f; color:#e2e8f0; font-family:system-ui,-apple-system,sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; padding:24px; }
    .box { max-width:560px; background:#101f33; border:1px solid rgba(45,212,191,.25); border-radius:16px; padding:28px; }
    h1 { margin:0 0 12px; font-size:20px; color:#2dd4bf; }
    p { color:#94a3b8; line-height:1.6; margin:0 0 12px; }
    code { background:#09131f; padding:2px 6px; border-radius:6px; color:#f8fafc; font-size:13px; }
    pre { background:#09131f; padding:12px; border-radius:8px; overflow:auto; color:#fca5a5; font-size:12px; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Koneksi ke PostgreSQL Gagal</h1>
    <p>Pastikan layanan PostgreSQL aktif, ekstensi PHP <code>pdo_pgsql</code> sudah diaktifkan di <code>php.ini</code>, database <code>sistem_logistik_ukm_musik</code> sudah dibuat, dan kredensial di <code>config/db.php</code> sudah sesuai.</p>
    <pre>{$msg}</pre>
  </div>
</body>
</html>
HTML;
            exit;
        }
    }

    return $pdo;
}
