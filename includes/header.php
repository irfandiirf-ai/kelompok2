<?php
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Dashboard Admin';
$pageSubtitle = $pageSubtitle ?? 'Panel pengelolaan sirkulasi, koleksi, dan basis data perpustakaan';
$activeNav = $activeNav ?? 'dashboard';
$user = currentUser();
$flash = getFlash();

$initial = $user ? strtoupper(substr(trim($user['nama_petugas']), 0, 1)) : 'A';

$adminMenus = [
    ['key' => 'dashboard',  'href' => url('admin/dashboard/'), 'label' => 'Dashboard',        'icon' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
    ['key' => 'peminjaman', 'href' => url('admin/sirkulasi/'), 'label' => 'Sirkulasi Pinjam', 'icon' => '<path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/>'],
    ['key' => 'buku',       'href' => url('admin/buku/'),      'label' => 'Katalog & Buku',   'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
    ['key' => 'anggota',    'href' => url('admin/anggota/'),   'label' => 'Anggota & Tarif',  'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
    ['key' => 'arsip',      'href' => url('admin/arsip/'),     'label' => 'Arsip & Jadwal',   'icon' => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>'],
    ['key' => 'praktikum',  'href' => url('admin/query/'),     'label' => 'Query Q1–Q20',     'icon' => '<polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/>'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title><?= e($pageTitle) ?> — BookBase Admin FTII</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(APP_ROOT . '/assets/css/style.css') ?: '2' ?>">
</head>
<body class="min-h-screen bg-[#eef2f8] text-[#0b1b3d] flex flex-col lg:flex-row pb-20 lg:pb-0 bb-has-bottom-nav">

    <!-- SIDEBAR ADMIN (Desktop >= 1024px) -->
    <aside class="hidden lg:flex lg:w-[240px] bg-white border-r border-[#e5eaf2] flex-shrink-0 flex-col justify-between">
        <div>
            <div class="h-20 px-6 flex items-center justify-between">
                <a href="<?= url('admin/dashboard/') ?>" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#0061ff] text-white flex items-center justify-center shadow-md shadow-blue-500/25">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <path d="M9 22V12h6v10"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[18px] font-bold tracking-tight text-[#0b1b3d]">BookBase</span>
                        <span class="block text-[10px] font-semibold text-[#0061ff] uppercase -mt-1">Admin Panel</span>
                    </div>
                </a>
            </div>

            <nav class="px-4 py-2 flex flex-col gap-1.5">
                <?php foreach ($adminMenus as $item): ?>
                    <a href="<?= e($item['href']) ?>" class="bb-nav-item <?= $activeNav === $item['key'] ? 'active' : '' ?>">
                        <span class="bb-nav-icon">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <?= $item['icon'] ?>
                            </svg>
                        </span>
                        <span class="whitespace-nowrap"><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="px-4 py-6 space-y-1.5 border-t border-[#f1f4f9]">
            <a href="<?= url('beranda/') ?>" class="bb-nav-item">
                <span class="bb-nav-icon">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </span>
                <span>Website Pengunjung</span>
            </a>
            <a href="<?= url('logout/') ?>" class="bb-nav-item">
                <span class="bb-nav-icon">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                </span>
                <span>Keluar</span>
            </a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">

        <!-- MOBILE ADMIN APP TOP BAR (< 1024px) -->
        <?php $hasAdminQuery = trim($_GET['q'] ?? '') !== ''; ?>
        <header class="lg:hidden sticky top-0 z-30 bb-mobile-topbar bg-white/95 backdrop-blur-md border-b border-[#e5eaf2] flex-shrink-0">
            <div class="h-14 px-4 flex items-center justify-between gap-2">
                <a href="<?= url('admin/dashboard/') ?>" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-[#0061ff] text-white flex items-center justify-center shadow-sm shadow-blue-500/25 flex-shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <path d="M9 22V12h6v10"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-[15px] font-bold tracking-tight text-[#0b1b3d] leading-tight">BookBase</span>
                        <span class="block text-[9.5px] font-semibold text-[#0061ff] uppercase tracking-wider leading-tight">Admin Panel</span>
                    </div>
                </a>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <button type="button"
                            id="bbAdminSearchBtn"
                            onclick="bbToggleMobileSearch('bbAdminSearchBar', 'bbAdminSearchBtn', 'bbAdminSearchInput')"
                            aria-label="Cari buku"
                            class="bb-mobile-icon-btn w-9 h-9 rounded-xl inline-flex items-center justify-center relative <?= $hasAdminQuery ? 'active bg-[#eef4ff] text-[#0061ff]' : 'bg-[#f4f7fc] text-[#0b1b3d]' ?>">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                    </button>

                    <button type="button"
                            onclick="bbOpenSheet('bbAdminMoreSheet', 'bbAdminMoreBackdrop')"
                            aria-label="Menu Admin"
                            class="ml-0.5 flex items-center justify-center active:scale-95 transition">
                        <span class="w-9 h-9 rounded-full bg-[#061a3a] text-white font-bold text-xs flex items-center justify-center shadow-sm">
                            <?= e($initial) ?>
                        </span>
                    </button>
                </div>
            </div>

            <!-- Collapsible Admin Mobile Search -->
            <div id="bbAdminSearchBar" class="<?= $hasAdminQuery ? '' : 'hidden' ?> px-4 pb-3 pt-0.5">
                <form action="<?= url('admin/buku/') ?>" method="get" class="relative flex items-center">
                    <svg class="w-4 h-4 text-[#8c98a9] absolute left-3.5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           id="bbAdminSearchInput"
                           name="q"
                           value="<?= e($_GET['q'] ?? '') ?>"
                           placeholder="Cari data buku, ISBN, atau inventaris..."
                           class="w-full bg-[#f4f7fc] focus:bg-white border border-[#e5eaf2] focus:border-[#0061ff] rounded-xl pl-10 pr-16 py-2.5 text-xs text-[#0b1b3d] placeholder-[#8c98a9] focus:outline-none transition">
                    <button type="submit" class="absolute right-1.5 px-3 py-1.5 rounded-lg bg-[#0061ff] text-white text-[11px] font-semibold">
                        Cari
                    </button>
                </form>
            </div>
        </header>

        <!-- DESKTOP ADMIN HEADER (>= 1024px) -->
        <header class="hidden lg:flex h-20 bg-white border-b border-[#e5eaf2] px-6 items-center justify-between gap-4">
            <form action="<?= url('admin/buku/') ?>" method="get" class="flex-1 max-w-md">
                <div class="relative flex items-center">
                    <svg class="w-4 h-4 text-[#8c98a9] absolute left-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           name="q"
                           placeholder="Cari data buku, ISBN, atau inventaris..."
                           class="w-full bg-[#f4f7fc] focus:bg-white border border-transparent focus:border-[#0061ff] rounded-xl pl-11 pr-4 py-2.5 text-xs text-[#0b1b3d] placeholder-[#8c98a9] focus:outline-none transition">
                </div>
            </form>

            <div class="flex items-center gap-3">
                <a href="<?= url('beranda/') ?>" class="inline-flex bb-see-all py-2 px-3.5">
                    Lihat Web Pengunjung &#8599;
                </a>
                <a href="<?= url('database/SBD3F_Kelompok2_Praktikum_Perpustakaan.sql') ?>" download class="inline-flex inst-btn inst-btn-outline text-xs py-2 px-3">
                    Unduh .SQL
                </a>

                <?php if ($user): ?>
                    <div class="flex items-center gap-2.5 pl-2">
                        <div class="w-9 h-9 rounded-full bg-[#061a3a] text-white font-bold text-xs flex items-center justify-center">
                            <?= e($initial) ?>
                        </div>
                        <div class="leading-tight">
                            <div class="text-xs font-semibold text-[#0b1b3d]"><?= e($user['nama_petugas']) ?></div>
                            <div class="text-[10.5px] text-[#7b8798] capitalize"><?= e($user['peran']) ?> &middot; <?= e($user['cabang_tugas']) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="p-4 sm:p-6 flex-1 space-y-5 sm:space-y-6 max-w-7xl w-full mx-auto">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-[#0b1b3d] tracking-tight"><?= e($pageTitle) ?></h1>
                <p class="text-xs text-[#7b8798] mt-0.5"><?= e($pageSubtitle) ?></p>
            </div>

            <?php if ($flash): ?>
                <?php
                $flashStyle = match ($flash['type']) {
                    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                    'error'   => 'bg-rose-50 border-rose-200 text-rose-900',
                    default   => 'bg-blue-50 border-blue-200 text-blue-900',
                };
                ?>
                <div class="px-4 py-3 text-xs font-medium rounded-xl border <?= $flashStyle ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>
