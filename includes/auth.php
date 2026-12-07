<?php
/**
 * Helper Otentikasi, Session, Flash Message, dan Format Tampilan
 */

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        session_save_path(sys_get_temp_dir());
    }
    session_start();
}

require_once __DIR__ . '/../config/database.php';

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
        header('Location: login.php');
        exit;
    }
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
