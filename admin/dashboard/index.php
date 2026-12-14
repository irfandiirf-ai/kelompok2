<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireLogin();

$dbErr = null;
$pdo = getDb($dbErr);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_db') {
    $msg = '';
    if (initializeDatabaseFromSqlFile($msg)) {
        setFlash('success', $msg);
    } else {
        setFlash('error', $msg);
    }
    header('Location: ' . url('admin/dashboard/'));
    exit;
}

if (!$pdo) {
    header('Location: ' . url('login/'));
    exit;
}

$stats = [
    'total_buku'       => (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn(),
    'total_eksemplar'  => (int) $pdo->query('SELECT COUNT(*) FROM eksemplar')->fetchColumn(),
    'eksemplar_ready'  => (int) $pdo->query("SELECT COUNT(*) FROM eksemplar WHERE status_eksemplar = 'tersedia'")->fetchColumn(),
    'total_anggota'    => (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn(),
    'pinjam_aktif'     => (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status_pinjam IN ('dipinjam', 'terlambat')")->fetchColumn(),
    'pinjam_terlambat' => (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status_pinjam = 'terlambat'")->fetchColumn(),
    'total_denda'      => (float) $pdo->query('SELECT COALESCE(SUM(denda), 0) FROM detail_pinjam')->fetchColumn(),
    'total_arsip'      => (int) $pdo->query('SELECT COUNT(*) FROM arsip_detail_pinjam')->fetchColumn(),
];

$recentLoans = $pdo->query('SELECT * FROM vw_rekap_peminjaman ORDER BY tgl_pinjam DESC, id_pinjam DESC LIMIT 8')->fetchAll();

$cabangStats = $pdo->query("
    SELECT
        kd_cabang,
        COUNT(*) AS total_koleksi,
        SUM(CASE WHEN status_eksemplar = 'tersedia' THEN 1 ELSE 0 END) AS tersedia,
        SUM(CASE WHEN status_eksemplar = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam
    FROM eksemplar
    GROUP BY kd_cabang
    ORDER BY total_koleksi DESC
")->fetchAll();

$pageTitle = 'Dashboard Admin Perpustakaan';
$pageSubtitle = 'Ringkasan operasional sirkulasi, inventaris lintas cabang, dan administrasi basis data';
$activeNav = 'dashboard';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Pintasan Aksi Cepat Admin -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <a href="<?= url('admin/sirkulasi/') ?>" class="inst-panel p-4 hover:border-blue-400 transition flex items-center justify-between">
        <div>
            <div class="text-sm font-bold text-slate-900">+ Transaksi Peminjaman Baru</div>
            <div class="text-xs text-slate-500 mt-0.5">Layani sirkulasi &amp; pengembalian buku</div>
        </div>
        <span class="text-blue-600 font-bold">&rarr;</span>
    </a>
    <a href="<?= url('admin/buku/') ?>" class="inst-panel p-4 hover:border-blue-400 transition flex items-center justify-between">
        <div>
            <div class="text-sm font-bold text-slate-900">+ Tambah Buku / Eksemplar</div>
            <div class="text-xs text-slate-500 mt-0.5">Kelola katalog induk &amp; nomor inventaris</div>
        </div>
        <span class="text-blue-600 font-bold">&rarr;</span>
    </a>
    <a href="<?= url('admin/query/') ?>" class="inst-panel p-4 hover:border-blue-400 transition flex items-center justify-between">
        <div>
            <div class="text-sm font-bold text-slate-900">Uji Query Praktikum (Q1–Q20)</div>
            <div class="text-xs text-slate-500 mt-0.5">Jalankan &amp; verifikasi hasil query SQL</div>
        </div>
        <span class="text-blue-600 font-bold">&rarr;</span>
    </a>
</div>

<!-- Kartu Metrik Operasional -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="inst-stat-box">
        <div class="text-xs font-medium text-slate-500">Koleksi Katalog</div>
        <div class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1"><?= $stats['total_buku'] ?> Judul</div>
        <div class="text-[11px] sm:text-xs text-slate-500 mt-2 pt-2 border-t border-slate-100">
            <span class="font-semibold text-emerald-700"><?= $stats['eksemplar_ready'] ?> tersedia</span> dari <?= $stats['total_eksemplar'] ?> eks
        </div>
    </div>

    <div class="inst-stat-box">
        <div class="text-xs font-medium text-slate-500">Anggota Aktif</div>
        <div class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1"><?= $stats['total_anggota'] ?> Orang</div>
        <div class="text-[11px] sm:text-xs text-slate-500 mt-2 pt-2 border-t border-slate-100">
            Mahasiswa S1/S2/S3, Dosen, Tendik
        </div>
    </div>

    <div class="inst-stat-box">
        <div class="text-xs font-medium text-slate-500">Pinjaman Berjalan</div>
        <div class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1"><?= $stats['pinjam_aktif'] ?> Transaksi</div>
        <div class="text-[11px] sm:text-xs text-slate-500 mt-2 pt-2 border-t border-slate-100">
            <span class="font-semibold text-rose-600"><?= $stats['pinjam_terlambat'] ?> terlambat</span> melewati tenggat
        </div>
    </div>

    <div class="inst-stat-box">
        <div class="text-xs font-medium text-slate-500">Akumulasi Denda</div>
        <div class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1"><?= formatRupiah($stats['total_denda']) ?></div>
        <div class="text-[11px] sm:text-xs text-slate-500 mt-2 pt-2 border-t border-slate-100">
            Log arsip trigger: <span class="font-semibold text-slate-700"><?= $stats['total_arsip'] ?> baris</span>
        </div>
    </div>
</div>

<!-- Tabel Aktivitas Sirkulasi & Panel Cabang / Reset -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 inst-panel overflow-hidden">
        <div class="inst-panel-header flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Rekap Sirkulasi Terbaru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Diambil dari <code class="font-mono-code text-slate-700">VIEW vw_rekap_peminjaman</code></p>
            </div>
            <a href="<?= url('admin/sirkulasi/') ?>" class="inst-btn inst-btn-outline text-xs py-1.5 px-3">Kelola Sirkulasi</a>
        </div>
        <div class="overflow-x-auto">
            <table class="inst-table">
                <thead>
                    <tr>
                        <th>ID Pinjam</th>
                        <th>Peminjam</th>
                        <th>Koleksi &amp; Inventaris</th>
                        <th>Jatuh Tempo</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLoans as $row): ?>
                        <?php
                        $badgeClass = match ($row['status_pinjam']) {
                            'dikembalikan' => 'inst-badge-green',
                            'terlambat'    => 'inst-badge-red',
                            default        => 'inst-badge-amber',
                        };
                        ?>
                        <tr>
                            <td class="font-mono-code font-semibold text-slate-900 whitespace-nowrap"><?= e($row['id_pinjam']) ?></td>
                            <td>
                                <div class="font-semibold text-slate-900"><?= e($row['nama_anggota']) ?></div>
                                <div class="text-xs text-slate-500 "><?= e(labelJenis($row['jenis_anggota'])) ?> &middot; <?= e($row['id_anggota']) ?></div>
                            </td>
                            <td>
                                <div class="font-medium text-slate-800"><?= e($row['judul_buku']) ?></div>
                                <div class="text-xs font-mono-code text-slate-500"><?= e($row['no_inventaris']) ?> &middot; <?= e($row['kd_cabang']) ?></div>
                            </td>
                            <td class="whitespace-nowrap text-slate-600"><?= formatTanggal($row['tgl_jatuh_tempo']) ?></td>
                            <td class="whitespace-nowrap font-mono-code <?= (float) $row['denda'] > 0 ? 'text-rose-600 font-semibold' : 'text-slate-500' ?>">
                                <?= formatRupiah($row['denda']) ?>
                            </td>
                            <td>
                                <span class="inst-badge <?= $badgeClass ?>"><?= e($row['status_pinjam']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-4 space-y-6">
        <div class="inst-panel overflow-hidden">
            <div class="inst-panel-header">
                <h2 class="text-sm font-bold text-slate-900">Stok Eksemplar Cabang</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pemantauan stok tiap fakultas</p>
            </div>
            <div class="overflow-x-auto">
                <table class="inst-table">
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Tersedia</th>
                            <th class="text-right">Pinjam</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cabangStats as $cb): ?>
                            <tr>
                                <td class="font-semibold text-slate-900"><?= e($cb['kd_cabang']) ?></td>
                                <td class="text-right font-mono-code text-slate-600"><?= (int) $cb['total_koleksi'] ?></td>
                                <td class="text-right font-mono-code text-emerald-700 font-semibold"><?= (int) $cb['tersedia'] ?></td>
                                <td class="text-right font-mono-code text-amber-700"><?= (int) $cb['dipinjam'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="inst-panel p-5 space-y-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Reset Data Uji Praktikum</h2>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Kembalikan seluruh tabel, <em>view</em>, dan <em>trigger</em> ke kondisi awal sesuai berkas <code class="font-mono-code text-slate-700">.sql</code>.
                </p>
            </div>
            <form method="post" onsubmit="return confirm('Reset seluruh data pada praktikum_sbd_kel2 ke kondisi awal?');">
                <input type="hidden" name="action" value="reset_db">
                <button type="submit" class="inst-btn inst-btn-outline w-full text-xs">
                    Reset Database ke Data Awal
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
