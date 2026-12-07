<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/book_cover.php';

$publicTitle = $publicTitle ?? 'BookBase FTII';
$activePublicNav = $activePublicNav ?? 'beranda';
$loggedAdmin = currentUser();
$loggedMember = currentMember();
$flash = getFlash();

// Hitung notifikasi pinjaman aktif bila anggota sedang login
$notifCount = 0;
$pdoHeader = getDb();
if ($pdoHeader && $loggedMember) {
    $stNotif = $pdoHeader->prepare('
        SELECT COUNT(*)
        FROM peminjaman AS p
        INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
        WHERE p.id_anggota = ? AND dp.tgl_kembali IS NULL
    ');
    $stNotif->execute([$loggedMember['id_anggota']]);
    $notifCount = (int) $stNotif->fetchColumn();
}

$sideNav = [
    ['key' => 'beranda', 'href' => url('beranda/'),          'label' => 'Jelajahi',        'icon' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
    ['key' => 'katalog', 'href' => url('katalog/'),          'label' => 'Katalog',         'icon' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>'],
    ['key' => 'pustaka', 'href' => url('member/dashboard/'), 'label' => 'Pustaka Saya',    'icon' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
    ['key' => 'riwayat', 'href' => url('member/riwayat/'),   'label' => 'Riwayat Pinjam',  'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>'],
    ['key' => 'layanan', 'href' => url('layanan/'),          'label' => 'Tarif & Layanan', 'icon' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>'],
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
    <title><?= e($publicTitle) ?> — BookBase FTII UHAMKA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(APP_ROOT . '/assets/css/style.css') ?: '2' ?>">
</head>
<body class="min-h-screen bg-[#eef2f8] text-[#0b1b3d] flex flex-col lg:flex-row pb-20 lg:pb-0 bb-has-bottom-nav">

    <!-- SIDEBAR KIRI (Desktop >= 1024px) -->
    <aside class="hidden lg:flex lg:w-[235px] bg-white border-r border-[#e5eaf2] flex-shrink-0 flex-col justify-between">
        <div>
            <div class="h-20 px-6 flex items-center justify-between">
                <a href="<?= url('beranda/') ?>" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#0061ff] text-white flex items-center justify-center shadow-md shadow-blue-500/25">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <path d="M9 22V12h6v10"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[19px] font-bold tracking-tight text-[#0b1b3d]">BookBase</span>
                        <span class="block text-[10px] font-medium text-[#7b8798] -mt-1">FTII UHAMKA</span>
                    </div>
                </a>
            </div>

            <nav class="px-4 py-2 flex flex-col gap-1.5">
                <?php foreach ($sideNav as $nav): ?>
                    <a href="<?= e($nav['href']) ?>" class="bb-nav-item <?= $activePublicNav === $nav['key'] ? 'active' : '' ?>">
                        <span class="bb-nav-icon">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <?= $nav['icon'] ?>
                            </svg>
                        </span>
                        <span class="whitespace-nowrap"><?= e($nav['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="px-4 py-6 space-y-1.5 border-t border-[#f1f4f9]">
            <a href="<?= $loggedMember ? url('member/profil/') : url('daftar/') ?>" class="bb-nav-item <?= $activePublicNav === 'profil' ? 'active' : '' ?>">
                <span class="bb-nav-icon">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                    </svg>
                </span>
                <span><?= $loggedMember ? 'Pengaturan Profil' : 'Daftar Anggota' ?></span>
            </a>

            <a href="<?= $loggedAdmin ? url('admin/dashboard/') : url('login/') . '?role=admin' ?>" class="bb-nav-item">
                <span class="bb-nav-icon">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
                <span><?= $loggedAdmin ? 'Dashboard Admin' : 'Portal Petugas' ?></span>
            </a>

            <?php if ($loggedMember || $loggedAdmin): ?>
                <a href="<?= url('logout/') ?>" class="bb-nav-item">
                    <span class="bb-nav-icon">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                    </span>
                    <span>Keluar</span>
                </a>
            <?php else: ?>
                <a href="<?= url('login/') ?>" class="bb-nav-item">
                    <span class="bb-nav-icon">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/>
                        </svg>
                    </span>
                    <span>Masuk Akun</span>
                </a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- AREA KANAN -->
    <div class="flex-1 flex flex-col min-w-0">

        <!-- MOBILE APP TOP BAR (< 1024px) -->
        <?php $hasPublicQuery = trim($_GET['q'] ?? '') !== ''; ?>
        <header class="lg:hidden sticky top-0 z-30 bb-mobile-topbar bg-white/95 backdrop-blur-md border-b border-[#e5eaf2] flex-shrink-0">
            <div class="h-14 px-4 flex items-center justify-between gap-2">
                <a href="<?= url('beranda/') ?>" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-[#0061ff] text-white flex items-center justify-center shadow-sm shadow-blue-500/25 flex-shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <path d="M9 22V12h6v10"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-[15px] font-bold tracking-tight text-[#0b1b3d] leading-tight">BookBase</span>
                        <span class="block text-[10px] font-medium text-[#7b8798] truncate leading-tight"><?= e($publicTitle) ?></span>
                    </div>
                </a>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <button type="button"
                            id="bbMobileSearchBtn"
                            onclick="bbToggleMobileSearch('bbMobileSearchBar', 'bbMobileSearchBtn', 'bbMobileSearchInput')"
                            aria-label="Cari buku"
                            class="bb-mobile-icon-btn w-9 h-9 rounded-xl inline-flex items-center justify-center relative <?= $hasPublicQuery ? 'active bg-[#eef4ff] text-[#0061ff]' : 'bg-[#f4f7fc] text-[#0b1b3d]' ?>">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                    </button>

                    <a href="<?= $loggedMember ? url('member/dashboard/') : url('layanan/') ?>"
                       aria-label="Status Pinjaman"
                       class="bb-mobile-icon-btn w-9 h-9 rounded-xl inline-flex items-center justify-center bg-[#f4f7fc] text-[#0b1b3d] relative">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                        </svg>
                        <?php if ($notifCount > 0): ?>
                            <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[9.5px] font-bold flex items-center justify-center ring-2 ring-white">
                                <?= $notifCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <button type="button"
                            onclick="bbOpenSheet('bbMobileAccountSheet', 'bbMobileAccountBackdrop')"
                            aria-label="Menu Akun"
                            class="ml-0.5 flex items-center justify-center active:scale-95 transition">
                        <?php if ($loggedMember): ?>
                            <span class="w-9 h-9 rounded-full bg-[#0061ff] text-white font-bold text-xs flex items-center justify-center shadow-sm shadow-blue-500/25">
                                <?= e(strtoupper(substr($loggedMember['nama_anggota'], 0, 1))) ?>
                            </span>
                        <?php else: ?>
                            <span class="bb-mobile-icon-btn w-9 h-9 rounded-xl inline-flex items-center justify-center bg-[#eef4ff] text-[#0061ff]">
                                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                                </svg>
                            </span>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <!-- Collapsible Mobile Search Input -->
            <div id="bbMobileSearchBar" class="<?= $hasPublicQuery ? '' : 'hidden' ?> px-4 pb-3 pt-0.5">
                <form action="<?= url('katalog/') ?>" method="get" class="relative flex items-center">
                    <svg class="w-4 h-4 text-[#8c98a9] absolute left-3.5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           id="bbMobileSearchInput"
                           name="q"
                           value="<?= e($_GET['q'] ?? '') ?>"
                           placeholder="Cari judul buku, penulis, atau ISBN..."
                           class="w-full bg-[#f4f7fc] focus:bg-white border border-[#e5eaf2] focus:border-[#0061ff] rounded-xl pl-10 pr-16 py-2.5 text-xs text-[#0b1b3d] placeholder-[#8c98a9] focus:outline-none transition">
                    <button type="submit" class="absolute right-1.5 px-3 py-1.5 rounded-lg bg-[#0061ff] text-white text-[11px] font-semibold">
                        Cari
                    </button>
                </form>
            </div>
        </header>

        <!-- DESKTOP HEADER (>= 1024px) -->
        <header class="hidden lg:flex h-20 bg-white border-b border-[#e5eaf2] px-6 items-center justify-between gap-4 flex-shrink-0">
            <form action="<?= url('katalog/') ?>" method="get" class="flex-1 max-w-md">
                <div class="relative flex items-center">
                    <svg class="w-4 h-4 text-[#8c98a9] absolute left-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="text"
                           name="q"
                           value="<?= e($_GET['q'] ?? '') ?>"
                           placeholder="Cari buku favorit, penulis, atau ISBN..."
                           class="w-full bg-[#f4f7fc] hover:bg-[#edf2fa] focus:bg-white border border-transparent focus:border-[#0061ff] rounded-xl pl-11 pr-4 py-2.5 text-xs text-[#0b1b3d] placeholder-[#8c98a9] focus:outline-none transition">
                </div>
            </form>

            <div class="flex items-center gap-4">
                <a href="<?= $loggedMember ? url('member/dashboard/') : url('layanan/') ?>"
                   title="Status Pinjaman"
                   class="relative w-10 h-10 rounded-xl hover:bg-[#f4f7fc] flex items-center justify-center text-[#0b1b3d] transition">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <?php if ($notifCount > 0): ?>
                        <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                            <?= $notifCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if ($loggedMember): ?>
                    <a href="<?= url('member/dashboard/') ?>" class="flex items-center gap-3 pl-1 pr-2 py-1 rounded-full hover:bg-[#f4f7fc] transition">
                        <div class="w-9 h-9 rounded-full bg-[#0061ff] text-white font-bold text-xs flex items-center justify-center shadow-sm">
                            <?= e(strtoupper(substr($loggedMember['nama_anggota'], 0, 1))) ?>
                        </div>
                        <div class="text-left">
                            <div class="text-xs font-semibold text-[#0b1b3d] leading-tight"><?= e($loggedMember['nama_anggota']) ?></div>
                            <div class="text-[10.5px] text-[#7b8798] font-mono-code"><?= e($loggedMember['id_anggota']) ?></div>
                        </div>
                        <svg class="w-3.5 h-3.5 text-[#7b8798]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </a>
                <?php else: ?>
                    <div class="flex items-center gap-2">
                        <a href="<?= url('login/') ?>" class="inst-btn inst-btn-outline text-xs py-2 px-3.5">Masuk</a>
                        <a href="<?= url('daftar/') ?>" class="inst-btn inst-btn-primary text-xs py-2 px-4">Buat Akun</a>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($flash): ?>
            <?php
            $fStyle = match ($flash['type']) {
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                'error'   => 'bg-rose-50 border-rose-200 text-rose-900',
                default   => 'bg-blue-50 border-blue-200 text-blue-900',
            };
            ?>
            <div class="px-6 pt-5">
                <div class="px-4 py-3 text-xs font-medium rounded-xl border <?= $fStyle ?>">
                    <?= e($flash['message']) ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex-1 flex flex-col xl:flex-row min-w-0">
