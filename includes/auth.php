<?php
/**
 * Helper Inti: Session, Otentikasi (Petugas & Anggota), URL Builder, Flash, & Format
 */

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        session_save_path(sys_get_temp_dir());
    }
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

/**
 * BASE_PATH: awalan URL aplikasi.
 * - Laragon virtual host (http://sbd-kelompok2.test)   => ''
 * - Subfolder (http://localhost/sbd-kelompok2)          => '/sbd-kelompok2'
 * Dapat dipaksa lewat APP_BASE_PATH pada berkas .env.
 */
if (!defined('BASE_PATH')) {
    $basePath = '';
    if (defined('APP_BASE_PATH') && APP_BASE_PATH !== '') {
        $basePath = '/' . trim(APP_BASE_PATH, '/');
    } else {
        $rootReal = realpath(APP_ROOT);
        $docReal  = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        if ($rootReal && $docReal) {
            $rootNorm = rtrim(str_replace('\\', '/', $rootReal), '/');
            $docNorm  = rtrim(str_replace('\\', '/', $docReal), '/');
            if (stripos($rootNorm, $docNorm) === 0) {
                $basePath = substr($rootNorm, strlen($docNorm));
            }
        }
    }
    define('BASE_PATH', rtrim($basePath, '/'));
}

/**
 * Membangun URL absolut dari root aplikasi, contoh: url('admin/buku/') => /admin/buku/
 */
function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

function redirectTo(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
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

/* --- Session Petugas / Admin --- */
function isLoggedIn(): bool
{
    return isset($_SESSION['petugas']) && is_array($_SESSION['petugas']);
}

function currentUser(): ?array
{
    return $_SESSION['petugas'] ?? null;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . url('login/') . '?role=admin');
        exit;
    }
}

/* --- Session Anggota / Pengunjung Peminjam --- */
function isMemberLoggedIn(): bool
{
    return isset($_SESSION['anggota']) && is_array($_SESSION['anggota']);
}

function currentMember(): ?array
{
    return $_SESSION['anggota'] ?? null;
}

function requireMemberLogin(?string $redirectAfter = null): void
{
    if (!isMemberLoggedIn()) {
        if ($redirectAfter) {
            $_SESSION['redirect_after_login'] = $redirectAfter;
        }
        setFlash('info', 'Silakan masuk atau daftar akun anggota terlebih dahulu untuk meminjam koleksi.');
        header('Location: ' . url('login/'));
        exit;
    }
}

/**
 * Generate ID Anggota otomatis berikutnya (misal AGT009, AGT010, dst.)
 */
function generateNextIdAnggota(PDO $pdo): string
{
    $last = $pdo->query("SELECT MAX(id_anggota) FROM anggota WHERE id_anggota LIKE 'AGT%'")->fetchColumn();
    $num = $last ? ((int) substr($last, 3)) + 1 : 1;
    return 'AGT' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
}

/**
 * Generate ID Peminjaman otomatis berikutnya (misal PJM2026013, dst.)
 */
function generateNextIdPinjam(PDO $pdo): string
{
    $prefix = 'PJM' . date('Y');
    $st = $pdo->prepare('SELECT MAX(id_pinjam) FROM peminjaman WHERE id_pinjam LIKE ?');
    $st->execute([$prefix . '%']);
    $last = $st->fetchColumn();
    $num = $last ? ((int) substr($last, 7)) + 1 : 1;
    return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
}

function formatRupiah(float|int|string|null $nominal): string
{
    $val = (float) ($nominal ?? 0);
    return 'Rp ' . number_format($val, 0, ',', '.');
}

function formatTanggal(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $ts = strtotime($date);
    if (!$ts) {
        return htmlspecialchars($date);
    }
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

/**
 * Golongan anggota yang diizinkan (pendaftaran mandiri maupun input admin)
 * beserta nomor induk wajibnya. Semua nomor induk berupa 10 digit angka.
 */
function jenisAnggotaTerdaftar(): array
{
    return [
        'mahasiswa'    => ['label' => 'Mahasiswa S1', 'induk' => 'NIM',  'nama' => 'Nomor Induk Mahasiswa'],
        'mahasiswa_s2' => ['label' => 'Mahasiswa S2', 'induk' => 'NIM',  'nama' => 'Nomor Induk Mahasiswa'],
        'mahasiswa_s3' => ['label' => 'Mahasiswa S3', 'induk' => 'NIM',  'nama' => 'Nomor Induk Mahasiswa'],
        'dosen'        => ['label' => 'Dosen',        'induk' => 'NIDN', 'nama' => 'Nomor Induk Dosen Nasional'],
        'tendik'       => ['label' => 'Tendik',       'induk' => 'NITK', 'nama' => 'Nomor Induk Tenaga Kependidikan'],
    ];
}

const NO_INDUK_POLA = '^\d{10}$';
const NO_INDUK_HINT = '10 digit angka';

/**
 * Validasi golongan + nomor induk. Mengembalikan pesan galat, atau null bila valid.
 */
function validasiNoInduk(string $jenis, string $noInduk): ?string
{
    $daftar = jenisAnggotaTerdaftar();
    if (!isset($daftar[$jenis])) {
        return 'Keanggotaan hanya untuk Mahasiswa (S1/S2/S3), Dosen, dan Tendik.';
    }
    $induk = $daftar[$jenis]['induk'];
    if ($noInduk === '') {
        return "{$induk} wajib diisi untuk golongan {$daftar[$jenis]['label']}.";
    }
    if (!preg_match('/' . NO_INDUK_POLA . '/', $noInduk)) {
        return "{$induk} tidak valid (harus " . NO_INDUK_HINT . ').';
    }
    return null;
}

/** Nama tampilan golongan, misal mahasiswa_s2 => "Mahasiswa S2". */
function labelJenis(?string $jenis): string
{
    return jenisAnggotaTerdaftar()[$jenis]['label'] ?? ucfirst(str_replace('_', ' ', (string) $jenis));
}

function labelNoInduk(?string $jenis): string
{
    return jenisAnggotaTerdaftar()[$jenis]['induk'] ?? 'No. Induk';
}
