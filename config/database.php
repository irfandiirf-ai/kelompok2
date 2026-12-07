<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO)
 * Kelompok 2 - Sistem Informasi Perpustakaan (praktikum_sbd_kel2)
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'praktikum_sbd_kel2');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

/**
 * Membuat koneksi ke server MySQL (tanpa memilih database terlebih dahulu)
 */
function getServerPdo(): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/**
 * Mendapatkan koneksi PDO ke database praktikum_sbd_kel2.
 * Mengembalikan null bila database belum diinisialisasi.
 */
function getDb(?string &$errorMsg = null): ?PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        $errorMsg = $e->getMessage();
        return null;
    }
}

/**
 * Mengeksekusi ulang berkas SBD3F_Kelompok2_Praktikum_Perpustakaan.sql
 * untuk menginisialisasi atau mereset database ke kondisi awal praktikum.
 */
function initializeDatabaseFromSqlFile(string &$message): bool
{
    $sqlFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'SBD3F_Kelompok2_Praktikum_Perpustakaan.sql';
    if (!file_exists($sqlFile)) {
        $message = 'Berkas SBD3F_Kelompok2_Praktikum_Perpustakaan.sql tidak ditemukan.';
        return false;
    }

    try {
        $pdo = getServerPdo();
        $rawSql = file_get_contents($sqlFile);

        // Pisahkan blok berdasarkan perubahan DELIMITER (untuk mendukung pembuatan TRIGGER)
        $lines = preg_split('/\R/', $rawSql);
        $delimiter = ';';
        $buffer = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Abaikan baris kosong atau komentar satu baris
            if ($buffer === '' && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
                continue;
            }

            if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $matches)) {
                $delimiter = $matches[1];
                continue;
            }

            $buffer .= $line . "\n";

            if (str_ends_with(rtrim($buffer), $delimiter)) {
                $stmtSql = substr(rtrim($buffer), 0, -strlen($delimiter));
                $buffer = '';

                $cleanCheck = trim(preg_replace('/^\s*--.*$/m', '', $stmtSql));
                if ($cleanCheck === '') {
                    continue;
                }

                $stmt = $pdo->query($stmtSql);
                if ($stmt) {
                    $stmt->closeCursor();
                }
            }
        }

        $message = 'Database praktikum_sbd_kel2 berhasil diinisialisasi beserta tabel, data uji, View, Trigger, dan DCL.';
        return true;
    } catch (Throwable $e) {
        $message = 'Gagal mengeksekusi skrip SQL: ' . $e->getMessage();
        return false;
    }
}
