<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO)
 * Membaca pengaturan secara otomatis dari berkas .env di root proyek.
 */

/**
 * Parser ringan berkas .env tanpa ketergantungan library eksternal
 */
function loadProjectDotEnv(string $envPath): array
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return [];
    }

    $vars = [];
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        // Hapus tanda kutip pembungkus ("..." atau '...') bila ada
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        } else {
            // Hapus komentar inline (misal: DB_PORT=3306 # port default)
            $hashPos = strpos($val, ' #');
            if ($hashPos !== false) {
                $val = trim(substr($val, 0, $hashPos));
            }
        }

        if ($key !== '') {
            $vars[$key] = $val;
        }
    }

    return $vars;
}

$dotEnv = loadProjectDotEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

if (file_exists(__DIR__ . '/env.local.php')) {
    require_once __DIR__ . '/env.local.php';
}

$resolveEnv = static function (string $key, string $default) use ($dotEnv): string {
    $sysVal = getenv($key);
    if ($sysVal !== false && $sysVal !== '') {
        return $sysVal;
    }
    if (array_key_exists($key, $dotEnv)) {
        return $dotEnv[$key];
    }
    return $default;
};

if (!defined('DB_HOST')) define('DB_HOST', $resolveEnv('DB_HOST', '127.0.0.1'));
if (!defined('DB_PORT')) define('DB_PORT', $resolveEnv('DB_PORT', '3306'));
if (!defined('DB_NAME')) define('DB_NAME', $resolveEnv('DB_NAME', 'praktikum_sbd_kel2'));
if (!defined('DB_USER')) define('DB_USER', $resolveEnv('DB_USER', 'root'));
if (!defined('APP_BASE_PATH')) define('APP_BASE_PATH', $resolveEnv('APP_BASE_PATH', ''));
if (!defined('DB_PASS')) {
    $sysPass = getenv('DB_PASS');
    $passVal = ($sysPass !== false) ? $sysPass : ($dotEnv['DB_PASS'] ?? '');
    define('DB_PASS', $passVal);
}

/**
 * Membuat koneksi ke server MySQL (tanpa memilih database)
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
 * Mendapatkan koneksi PDO ke database aktif (memastikan tabel inti sudah terbentuk).
 */
function getDb(?string &$errorMsg = null): ?PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $conn = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Pastikan tabel inti sudah diimpor (berguna di hosting ketika DB kosong sudah dibuat tapi tabel belum ada)
        $hasBuku = $conn->query("SHOW TABLES LIKE 'buku'")->fetch();
        if (!$hasBuku) {
            $errorMsg = 'Database "' . DB_NAME . '" sudah terhubung, tetapi tabel belum diimpor.';
            return null;
        }

        // Kompatibilitas otomatis kolom password_hash pada tabel anggota
        $colCheck = $conn->query("SHOW COLUMNS FROM anggota LIKE 'password_hash'")->fetch();
        if (!$colCheck) {
            $defaultMemberHash = '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru'; // anggota123
            $conn->exec("ALTER TABLE anggota ADD COLUMN password_hash VARCHAR(255) NOT NULL DEFAULT '{$defaultMemberHash}' AFTER email");
        }

        // Kompatibilitas otomatis kolom no_induk (NIM / NIDN / NITK) pada tabel anggota
        $colInduk = $conn->query("SHOW COLUMNS FROM anggota LIKE 'no_induk'")->fetch();
        if (!$colInduk) {
            $conn->exec("ALTER TABLE anggota ADD COLUMN no_induk VARCHAR(20) NULL AFTER nama_anggota, ADD CONSTRAINT uq_anggota_no_induk UNIQUE (no_induk)");
        }

        // UPDATE data anggota uji lama: isi NIM/NIDN/NITK dummy dan sesuaikan golongan
        // (hanya mahasiswa/dosen/tendik). Hanya menyentuh baris uji yang no_induk-nya masih kosong.
        $belumInduk = (int) $conn->query("SELECT COUNT(*) FROM anggota WHERE no_induk IS NULL AND email LIKE '%@simulasi.ac.id' AND id_anggota BETWEEN 'AGT001' AND 'AGT008'")->fetchColumn();
        if ($belumInduk > 0) {
            $dummyInduk = [
                // id_anggota => [no_induk, jenis_anggota, kd_fakultas (null = tetap)]
                'AGT001' => ['0310018501', 'dosen',     null],
                'AGT002' => ['2503010002', 'mahasiswa', null],
                'AGT003' => ['2502020003', 'mahasiswa', null],
                'AGT004' => ['2406150004', 'tendik',    null],
                'AGT005' => ['2503010005', 'mahasiswa', null],
                'AGT006' => ['2504050006', 'mahasiswa', null],
                'AGT007' => ['0312017702', 'dosen',     'FTII'],
                'AGT008' => ['2605060008', 'mahasiswa', null],
            ];
            $upd = $conn->prepare("
                UPDATE anggota
                SET no_induk = ?, jenis_anggota = ?, kd_fakultas = COALESCE(?, kd_fakultas)
                WHERE id_anggota = ? AND no_induk IS NULL AND email LIKE '%@simulasi.ac.id'
                  AND NOT EXISTS (SELECT 1 FROM (SELECT no_induk FROM anggota WHERE no_induk = ?) AS dup)
            ");
            foreach ($dummyInduk as $id => [$nomor, $jenis, $fak]) {
                $upd->execute([$nomor, $jenis, $fak, $id, $nomor]);
            }
        }

        // Golongan alumni & tamu dihapus; diganti mahasiswa_s2 & mahasiswa_s3 (tarif_denda tetap 5 baris)
        $tipeJenis = (string) ($conn->query("SHOW COLUMNS FROM tarif_denda LIKE 'jenis_anggota'")->fetch()['Type'] ?? '');
        if (str_contains($tipeJenis, "'alumni'") || !str_contains($tipeJenis, "'mahasiswa_s3'")) {
            $enumSementara = "ENUM('mahasiswa','mahasiswa_s2','mahasiswa_s3','dosen','tendik','alumni','tamu')";
            $enumFinal     = "ENUM('mahasiswa','mahasiswa_s2','mahasiswa_s3','dosen','tendik')";
            $adaFk = static fn (): bool => (bool) $conn->query("
                SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'anggota'
                  AND CONSTRAINT_NAME = 'fk_anggota_tarif' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ")->fetchColumn();
            // ENUM pada kolom ber-FOREIGN KEY tidak bisa diubah: lepas FK dulu, pasang lagi di akhir
            if ($adaFk()) {
                $conn->exec('ALTER TABLE anggota DROP FOREIGN KEY fk_anggota_tarif');
            }
            try {
                $conn->exec("ALTER TABLE tarif_denda MODIFY jenis_anggota {$enumSementara} NOT NULL");
                $conn->exec("ALTER TABLE anggota MODIFY jenis_anggota {$enumSementara} NOT NULL");
                $conn->exec("
                    INSERT IGNORE INTO tarif_denda (jenis_anggota, tarif_per_hari, masa_pinjam_hari, maks_denda) VALUES
                    ('mahasiswa_s2', 2000.00, 10, 50000.00),
                    ('mahasiswa_s3', 1500.00, 14, 45000.00)
                ");
                // Anggota lama bergolongan alumni/tamu dipindah ke mahasiswa agar tidak ada data yatim
                $conn->exec("UPDATE anggota SET jenis_anggota = 'mahasiswa' WHERE jenis_anggota IN ('alumni', 'tamu')");
                $conn->exec("DELETE FROM tarif_denda WHERE jenis_anggota IN ('alumni', 'tamu')");
                $conn->exec("ALTER TABLE tarif_denda MODIFY jenis_anggota {$enumFinal} NOT NULL");
                $conn->exec("ALTER TABLE anggota MODIFY jenis_anggota {$enumFinal} NOT NULL");
            } finally {
                if (!$adaFk()) {
                    $conn->exec('
                        ALTER TABLE anggota ADD CONSTRAINT fk_anggota_tarif
                        FOREIGN KEY (jenis_anggota) REFERENCES tarif_denda (jenis_anggota)
                        ON UPDATE CASCADE ON DELETE RESTRICT
                    ');
                }
            }
        }

        $pdo = $conn;
        return $pdo;
    } catch (PDOException $e) {
        $errorMsg = $e->getMessage();
        return null;
    }
}

/**
 * Mengeksekusi berkas SQL secara bertahap (mendukung blok DELIMITER untuk TRIGGER).
 */
function executeSqlScriptOnPdo(PDO $pdo, string $sqlFile): void
{
    $rawSql = file_get_contents($sqlFile);
    $lines = preg_split('/\R/', $rawSql);
    $delimiter = ';';
    $buffer = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);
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
}

/**
 * Menginisialisasi / mereset database (mendukung mode Lokal maupun Shared Hosting).
 */
function initializeDatabaseFromSqlFile(string &$message): bool
{
    $sqlDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
    $fullSqlFile = $sqlDir . DIRECTORY_SEPARATOR . 'SBD3F_Kelompok2_Praktikum_Perpustakaan.sql';
    $hostingSqlFile = $sqlDir . DIRECTORY_SEPARATOR . 'database_hosting.sql';

    if (DB_USER !== 'root' || DB_NAME !== 'praktikum_sbd_kel2') {
        try {
            if (!file_exists($hostingSqlFile)) {
                $message = 'Berkas database_hosting.sql tidak ditemukan.';
                return false;
            }
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdoDb = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            executeSqlScriptOnPdo($pdoDb, $hostingSqlFile);
            try {
                $pdoDb->exec("
                    CREATE TRIGGER trg_after_delete_detail_pinjam
                    AFTER DELETE ON detail_pinjam
                    FOR EACH ROW
                    INSERT INTO arsip_detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda, waktu_hapus, dihapus_oleh)
                    VALUES (OLD.id_pinjam, OLD.no_inventaris, OLD.tgl_kembali, OLD.kondisi_kembali, OLD.denda, NOW(), CURRENT_USER())
                ");
            } catch (Throwable $ignoreTriggerRestriction) {
                // Fallback ditangani otomatis oleh aplikasi PHP bila hosting membatasi SUPER trigger
            }
            $message = 'Tabel, data awal, dan View berhasil dimuat ke database "' . DB_NAME . '".';
            return true;
        } catch (Throwable $e) {
            $message = 'Gagal memuat database_hosting.sql: ' . $e->getMessage();
            return false;
        }
    }

    try {
        if (!file_exists($fullSqlFile)) {
            $message = 'Berkas SBD3F_Kelompok2_Praktikum_Perpustakaan.sql tidak ditemukan.';
            return false;
        }
        $pdo = getServerPdo();
        executeSqlScriptOnPdo($pdo, $fullSqlFile);
        $message = 'Database praktikum_sbd_kel2 berhasil diinisialisasi beserta tabel, data uji, View, Trigger, dan DCL.';
        return true;
    } catch (Throwable $e) {
        if (file_exists($hostingSqlFile)) {
            try {
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
                $pdoDb = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                executeSqlScriptOnPdo($pdoDb, $hostingSqlFile);
                $message = 'Tabel, data awal, dan View berhasil dimuat menggunakan mode hosting.';
                return true;
            } catch (Throwable $inner) {
            }
        }
        $message = 'Gagal mengeksekusi skrip SQL: ' . $e->getMessage();
        return false;
    }
}
