<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/book_cover.php';

$pdo = getDb();
if (!$pdo) {
    header('Location: ' . url('beranda/'));
    exit;
}

$loggedMember = currentMember();

$q        = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$cabang   = trim($_GET['cabang'] ?? '');
$tersedia = isset($_GET['tersedia']) && $_GET['tersedia'] === '1';

$kategoriMap = [
    'SBD' => 'Basis Data',
    'AI'  => 'Kecerdasan Buatan',
    'RPL' => 'Rekayasa PL',
    'JAR' => 'Jaringan',
    'ALG' => 'Algoritma',
];

$sql = "
    SELECT b.*,
           COUNT(e.no_inventaris) AS total_eks,
           SUM(CASE WHEN e.status_eksemplar = 'tersedia' THEN 1 ELSE 0 END) AS siap_pinjam
    FROM buku AS b
    LEFT JOIN eksemplar AS e ON b.kd_buku = e.kd_buku
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.isbn LIKE ? OR b.penerbit LIKE ? OR b.kd_buku LIKE ?)';
    for ($i = 0; $i < 5; $i++) {
        $params[] = "%$q%";
    }
}
if ($kategori !== '') {
    $sql .= ' AND b.kd_kategori = ?';
    $params[] = $kategori;
}
if ($cabang !== '') {
    $sql .= ' AND e.kd_cabang = ?';
    $params[] = $cabang;
}

$sql .= ' GROUP BY b.kd_buku';
if ($tersedia) {
    $sql .= " HAVING SUM(CASE WHEN e.status_eksemplar = 'tersedia' THEN 1 ELSE 0 END) > 0";
}
$sql .= ' ORDER BY b.judul ASC';

$st = $pdo->prepare($sql);
$st->execute($params);
$bukuList = $st->fetchAll();

$eksRows = $pdo->query('SELECT * FROM eksemplar ORDER BY kd_cabang ASC, no_inventaris ASC')->fetchAll();
$eksemplarByBuku = [];
foreach ($eksRows as $er) {
    $eksemplarByBuku[$er['kd_buku']][] = $er;
}

$cabangOptions = $pdo->query('SELECT DISTINCT kd_cabang FROM eksemplar ORDER BY kd_cabang')->fetchAll(PDO::FETCH_COLUMN);

$publicTitle = 'Katalog Buku';
$activePublicNav = 'katalog';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<div class="flex-1 p-4 sm:p-6 space-y-4 sm:space-y-5 min-w-0">

    <!-- Filter Katalog Bergaya BookBase -->
    <div class="bb-card p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-[#0b1b3d]">Katalog Koleksi &amp; Eksemplar</h1>
                <p class="text-xs text-[#7b8798] mt-0.5">Pilih satu atau beberapa nomor inventaris eksemplar berstatus tersedia untuk dipinjam.</p>
            </div>
            <?php if (!$loggedMember): ?>
                <a href="<?= url('daftar/') ?>" class="bb-see-all">Buat Akun Anggota untuk Meminjam &rarr;</a>
            <?php endif; ?>
        </div>

        <!-- Baris Pill Kategori -->
        <div class="flex items-center gap-2 overflow-x-auto bb-no-scrollbar pb-1">
            <a href="<?= url('katalog/') ?><?= $q ? '?q=' . urlencode($q) : '' ?>"
               class="bb-pill <?= $kategori === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($kategoriMap as $kode => $nama): ?>
                <a href="<?= url('katalog/') ?>?kategori=<?= urlencode($kode) ?><?= $q ? '&q=' . urlencode($q) : '' ?><?= $cabang ? '&cabang=' . urlencode($cabang) : '' ?>"
                   class="bb-pill <?= $kategori === $kode ? 'active' : '' ?>"><?= e($nama) ?></a>
            <?php endforeach; ?>
        </div>

        <form method="get" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end pt-1">
            <input type="hidden" name="kategori" value="<?= e($kategori) ?>">
            <div class="sm:col-span-5">
                <input type="text" name="q" value="<?= e($q) ?>" placeholder="Filter judul, penulis, ISBN, penerbit..." class="inst-input">
            </div>
            <div class="sm:col-span-3">
                <select name="cabang" class="inst-select">
                    <option value="">Semua Cabang Fakultas</option>
                    <?php foreach ($cabangOptions as $cb): ?>
                        <option value="<?= e($cb) ?>" <?= $cabang === $cb ? 'selected' : '' ?>>Cabang <?= e($cb) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center h-10">
                <label class="inline-flex items-center gap-2 text-xs text-[#0b1b3d] font-medium cursor-pointer">
                    <input type="checkbox" name="tersedia" value="1" <?= $tersedia ? 'checked' : '' ?> onchange="this.form.submit()" class="rounded border-slate-300 text-[#0061ff]">
                    <span>Hanya Tersedia</span>
                </label>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="inst-btn inst-btn-primary flex-1">Terapkan</button>
                <?php if ($q !== '' || $kategori !== '' || $cabang !== '' || $tersedia): ?>
                    <a href="<?= url('katalog/') ?>" class="inst-btn inst-btn-outline px-3">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($loggedMember): ?>
        <form id="multiBorrowForm" action="<?= url('member/dashboard/') ?>" method="post">
            <input type="hidden" name="action" value="pinjam_koleksi">
            <div id="multiBorrowBar" class="hidden sticky top-16 lg:top-4 z-20 mb-4 p-4 rounded-2xl bg-[#061a3a] text-white shadow-xl flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs">
                    <span id="selectedCount" class="font-bold text-amber-400">0</span> eksemplar dipilih ke dalam transaksi peminjaman (<code class="font-mono-code">detail_pinjam</code>)
                </div>
                <button type="submit" class="inst-btn inst-btn-primary text-xs py-2 px-4">
                    Proses Peminjaman Sekarang &rarr;
                </button>
            </div>
    <?php endif; ?>

    <?php if (empty($bukuList)): ?>
        <div class="bb-card p-10 text-center space-y-2">
            <div class="text-sm font-bold text-[#0b1b3d]">Koleksi tidak ditemukan</div>
            <p class="text-xs text-[#7b8798]">Gunakan kata kunci pencarian lain atau hapus filter kategori.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($bukuList as $bk): ?>
                <?php
                $siap = (int) $bk['siap_pinjam'];
                $eksItems = $eksemplarByBuku[$bk['kd_buku']] ?? [];
                ?>
                <div class="bb-card p-4 sm:p-5 flex flex-col md:flex-row gap-4 sm:gap-5">
                    <!-- Sampul Buku 3D di Kiri -->
                    <div class="w-full md:w-44 flex-shrink-0">
                        <?= renderBookStage($bk, true) ?>
                    </div>

                    <!-- Rincian Bibliografi & Tabel Eksemplar di Kanan -->
                    <div class="flex-1 space-y-4 min-w-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inst-badge inst-badge-navy"><?= e($kategoriMap[$bk['kd_kategori']] ?? $bk['kd_kategori']) ?></span>
                                    <span class="text-xs font-mono-code text-[#7b8798]"><?= e($bk['kd_buku']) ?> &middot; ISBN <?= e($bk['isbn']) ?></span>
                                </div>
                                <h2 class="text-base font-bold text-[#0b1b3d] mt-1.5"><?= e($bk['judul']) ?></h2>
                                <p class="text-xs text-[#7b8798] mt-0.5">
                                    Penulis: <strong class="text-[#0b1b3d]"><?= e($bk['penulis']) ?></strong> &middot;
                                    Penerbit: <?= e($bk['penerbit']) ?> (<?= (int) $bk['tahun_terbit'] ?>)
                                </p>
                            </div>
                            <?php if ($siap > 0): ?>
                                <span class="inst-badge inst-badge-green"><?= $siap ?> Tersedia</span>
                            <?php elseif (count($eksItems) > 0): ?>
                                <span class="inst-badge inst-badge-amber">Dipinjam / Perawatan</span>
                            <?php else: ?>
                                <span class="inst-badge inst-badge-gray">Belum Ada Fisik</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($eksItems)): ?>
                            <div class="border border-[#e5eaf2] rounded-xl overflow-x-auto">
                                <table class="inst-table text-xs">
                                    <thead>
                                        <tr>
                                            <?php if ($loggedMember): ?>
                                                <th class="w-10 text-center">Pilih</th>
                                            <?php endif; ?>
                                            <th>No. Inventaris</th>
                                            <th>Cabang</th>
                                            <th>Lokasi Rak</th>
                                            <th>Status</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($eksItems as $item): ?>
                                            <?php
                                            $isReady = ($item['status_eksemplar'] === 'tersedia');
                                            $itemBadge = match ($item['status_eksemplar']) {
                                                'tersedia'  => 'inst-badge-green',
                                                'dipinjam'  => 'inst-badge-amber',
                                                'perbaikan' => 'inst-badge-gray',
                                                default     => 'inst-badge-red',
                                            };
                                            ?>
                                            <tr>
                                                <?php if ($loggedMember): ?>
                                                    <td class="text-center">
                                                        <?php if ($isReady): ?>
                                                            <input type="checkbox" name="no_inventaris[]" value="<?= e($item['no_inventaris']) ?>"
                                                                   onchange="updateBorrowSelection()"
                                                                   class="borrow-checkbox rounded border-slate-300 text-[#0061ff] cursor-pointer">
                                                        <?php else: ?>
                                                            <span class="text-slate-300">&mdash;</span>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endif; ?>
                                                <td class="font-mono-code font-semibold text-[#0b1b3d]"><?= e($item['no_inventaris']) ?></td>
                                                <td>Cabang <strong><?= e($item['kd_cabang']) ?></strong></td>
                                                <td class="font-mono-code text-slate-600"><?= e($item['lokasi_rak']) ?></td>
                                                <td><span class="inst-badge <?= $itemBadge ?>"><?= e($item['status_eksemplar']) ?></span></td>
                                                <td class="text-right">
                                                    <?php if ($isReady): ?>
                                                        <?php if ($loggedMember): ?>
                                                            <button type="button" onclick="pinjamSatu('<?= e($item['no_inventaris']) ?>')" class="inst-btn inst-btn-primary text-xs py-1.5 px-3">
                                                                Pinjam
                                                            </button>
                                                        <?php else: ?>
                                                            <a href="<?= url('login/') ?>" class="inst-btn inst-btn-outline text-xs py-1.5 px-3">Masuk untuk Pinjam</a>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-xs text-[#7b8798]">Tidak tersedia</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($loggedMember): ?>
        </form>
        <script>
            function updateBorrowSelection() {
                const checked = document.querySelectorAll('.borrow-checkbox:checked').length;
                const bar = document.getElementById('multiBorrowBar');
                document.getElementById('selectedCount').textContent = checked;
                bar.classList.toggle('hidden', checked === 0);
            }
            function pinjamSatu(noInv) {
                document.querySelectorAll('.borrow-checkbox').forEach(cb => { cb.checked = (cb.value === noInv); });
                document.getElementById('multiBorrowForm').submit();
            }
        </script>
    <?php endif; ?>

</div>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
