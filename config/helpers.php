<?php
declare(strict_types=1);

/**
 * Helper umum untuk formatting, flash message, URL, dan penerjemahan error PostgreSQL.
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah(float|int|string|null $angka): string
{
    $nilai = (float) ($angka ?? 0);
    return 'Rp ' . number_format($nilai, 0, ',', '.');
}

function formatTanggal(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return e($tanggal);
    }
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success | error | warning | info
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Mengubah pesan PDOException PostgreSQL menjadi pesan ramah pengguna
 * agar demonstrasi Trigger & Constraint terlihat jelas saat presentasi.
 */
function friendlyPgError(PDOException $e): string
{
    $code = $e->getCode();
    $msg  = $e->getMessage();

    // Trigger custom RAISE EXCEPTION (SQLSTATE P0001)
    if ($code === 'P0001' || stripos($msg, 'berstatus Rusak') !== false) {
        if (preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/i', $msg, $m)) {
            return 'Ditolak oleh Trigger Database: ' . trim($m[1]);
        }
        return 'Ditolak oleh Trigger Database: Alat berstatus Rusak dan tidak boleh disewakan.';
    }

    // Foreign key violation (23503)
    if ($code === '23503') {
        return 'Operasi ditolak (Foreign Key RESTRICT): Data ini masih digunakan oleh transaksi/tabel lain sehingga tidak dapat dihapus.';
    }

    // Unique violation (23505)
    if ($code === '23505') {
        if (stripos($msg, 'uq_rincian_kontrak_alat') !== false) {
            return 'Duplikasi ditolak (UNIQUE): Alat tersebut sudah tercatat pada kontrak ini.';
        }
        if (stripos($msg, 'uq_termin_kontrak') !== false) {
            return 'Duplikasi ditolak (UNIQUE): Urutan termin tersebut sudah ada pada kontrak ini.';
        }
        return 'Duplikasi data ditolak oleh constraint UNIQUE database.';
    }

    // Check violation (23514)
    if ($code === '23514') {
        if (stripos($msg, 'chk_tanggal_kontrak') !== false) {
            return 'Validasi ditolak (CHECK): Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        }
        if (stripos($msg, 'chk_total_biaya') !== false) {
            return 'Validasi ditolak (CHECK): Total biaya tidak boleh bernilai negatif.';
        }
        if (stripos($msg, 'chk_nominal_termin') !== false) {
            return 'Validasi ditolak (CHECK): Nominal termin harus lebih besar dari 0.';
        }
        if (stripos($msg, 'chk_jumlah_positif') !== false) {
            return 'Validasi ditolak (CHECK): Jumlah unit alat minimal 1.';
        }
        return 'Input melanggar aturan validasi (CHECK Constraint) database.';
    }

    return 'Terjadi kesalahan database: ' . $msg;
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Layak', 'Disetujui', 'Lunas'       => 'badge-success',
        'Perlu Perbaikan', 'Menunggu'       => 'badge-warning',
        'Rusak', 'Ditolak', 'Menunggak'     => 'badge-danger',
        'Belum', 'Belum Lunas'              => 'badge-info',
        default                             => 'badge-muted',
    };
}
