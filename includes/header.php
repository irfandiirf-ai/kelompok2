<?php
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Sistem Informasi Perpustakaan';
$pageSubtitle = $pageSubtitle ?? 'Layanan Katalog Koleksi, Keanggotaan, dan Sirkulasi Terpadu';
$activeNav = $activeNav ?? 'dashboard';
$user = currentUser();
$flash = getFlash();

$initial = $user ? strtoupper(substr(trim($user['nama_petugas']), 0, 1)) : 'P';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Perpustakaan FTII UHAMKA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/institutional.css">
</head>
<body class="min-h-screen flex flex-col">

    <!-- Header Utama Modern & Sticky -->
    <div class="sticky top-0 z-30 modern-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="index.php" class="flex items-center gap-3 group">
                <div class="w-9 h-9 rounded-lg bg-slate-900 text-white flex items-center justify-center flex-shrink-0 group-hover:bg-blue-600 transition">
                    <svg class="w-4.5 h-4.5" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19v20H6.5a2.5 2.5 0 0 1 0-5H19"/>
                        <path d="M8 7h6"/>
                        <path d="M8 11h4"/>
                    </svg>
                </div>
                <div>
                    <div class="text-sm font-bold text-slate-900 tracking-tight leading-none">Perpustakaan FTII</div>
                    <div class="text-xs text-slate-500 mt-1 leading-none">UHAMKA &middot; Sistem Otomasi Koleksi</div>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <a href="SBD3F_Kelompok2_Praktikum_Perpustakaan.sql" download class="hidden sm:inline-flex inst-btn inst-btn-outline text-xs py-1.5 px-3">
                    Unduh .SQL
                </a>

                <?php if ($user): ?>
                    <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-semibold text-xs flex items-center justify-center">
                            <?= e($initial) ?>
                        </div>
                        <div class="hidden md:block text-left leading-tight">
                            <div class="text-xs font-semibold text-slate-800"><?= e($user['nama_petugas']) ?></div>
                            <div class="text-[11px] text-slate-500 capitalize"><?= e($user['peran']) ?> &middot; <?= e($user['cabang_tugas']) ?></div>
                        </div>
                        <a href="logout.php" class="ml-1 text-xs font-medium text-slate-500 hover:text-rose-600 px-2 py-1 rounded-md hover:bg-rose-50 transition">
                            Keluar
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigasi Tab Horizontal Bersih -->
        <nav class="border-t border-slate-100 bg-white/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center gap-1 overflow-x-auto">
                <a href="index.php" class="inst-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">Beranda</a>
                <a href="peminjaman.php" class="inst-nav-link <?= $activeNav === 'peminjaman' ? 'active' : '' ?>">Sirkulasi</a>
                <a href="buku.php" class="inst-nav-link <?= $activeNav === 'buku' ? 'active' : '' ?>">Katalog &amp; Eksemplar</a>
                <a href="anggota.php" class="inst-nav-link <?= $activeNav === 'anggota' ? 'active' : '' ?>">Keanggotaan &amp; Tarif</a>
                <a href="arsip.php" class="inst-nav-link <?= $activeNav === 'arsip' ? 'active' : '' ?>">Arsip &amp; Jadwal</a>
                <a href="praktikum_sql.php" class="inst-nav-link <?= $activeNav === 'praktikum' ? 'active' : '' ?>">Query SQL (Q1–Q20)</a>
            </div>
        </nav>
    </div>

    <!-- Konten Halaman -->
    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-7 flex-1 space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight"><?= e($pageTitle) ?></h1>
                <p class="text-sm text-slate-500 mt-0.5"><?= e($pageSubtitle) ?></p>
            </div>
            <div class="text-xs text-slate-400 font-mono-code bg-white border border-slate-200 px-2.5 py-1 rounded-md">
                <?= e(DB_NAME) ?>
            </div>
        </div>

        <?php if ($flash): ?>
            <?php
            $flashStyle = match ($flash['type']) {
                'success' => 'bg-emerald-50/90 border-emerald-200 text-emerald-900',
                'error'   => 'bg-rose-50/90 border-rose-200 text-rose-900',
                default   => 'bg-blue-50/90 border-blue-200 text-blue-900',
            };
            ?>
            <div class="px-4 py-3 text-sm rounded-lg border <?= $flashStyle ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
