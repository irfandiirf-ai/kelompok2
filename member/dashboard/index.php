<?php
$memberPage = 'dashboard';
require dirname(__DIR__, 2) . '/includes/member_bootstrap.php';

$publicTitle = 'Pustaka & Ringkasan (' . $profil['id_anggota'] . ')';
require dirname(__DIR__, 2) . '/includes/public_header.php';
?>

<div class="flex-1 p-5 sm:p-6 space-y-6 min-w-0">
    <?php require dirname(__DIR__, 2) . '/includes/member_nav.php'; ?>

    <!-- 4 Kartu Metrik Ringkas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="inst-stat-box">
            <div class="text-xs text-[#7b8798]">Sedang Dipinjam</div>
            <div class="text-xl font-bold text-[#0b1b3d] mt-1"><?= count($pinjamanAktif) ?> <span class="text-xs font-normal text-[#7b8798]">/ 4 Buku</span></div>
        </div>
        <div class="inst-stat-box">
            <div class="text-xs text-[#7b8798]">Tenggat Terdekat</div>
            <div class="text-xl font-bold text-[#0b1b3d] mt-1"><?= $nearestDue ? formatTanggal($nearestDue) : 'Aman' ?></div>
        </div>
        <div class="inst-stat-box">
            <div class="text-xs text-[#7b8798]">Total Riwayat</div>
            <div class="text-xl font-bold text-[#0b1b3d] mt-1"><?= $totalRiwayat ?> Koleksi</div>
        </div>
        <div class="inst-stat-box">
            <div class="text-xs text-[#7b8798]">Akumulasi Denda</div>
            <div class="text-xl font-bold <?= ($totalDendaFinal + $totalEstimasiTelat) > 0 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1">
                <?= formatRupiah($totalDendaFinal + $totalEstimasiTelat) ?>
            </div>
        </div>
    </div>

    <!-- Visual Rak Buku yang Sedang Dipinjam -->
    <section class="bb-card p-5 sm:p-6">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="text-base font-bold text-[#0b1b3d]">Buku yang Sedang Anda Pinjam</h2>
                <p class="text-xs text-[#7b8798]">Kembalikan ke ruang baca cabang sebelum melewati tanggal jatuh tempo</p>
            </div>
            <a href="<?= url('member/pinjam/') ?>" class="bb-see-all">+ Pinjam Baru</a>
        </div>

        <?php if (empty($pinjamanAktif)): ?>
            <div class="py-10 text-center space-y-3">
                <div class="text-sm font-bold text-[#0b1b3d]">Belum ada buku yang sedang dipinjam</div>
                <p class="text-xs text-[#7b8798]">Kuota peminjaman Anda tersedia penuh (maksimal 4 eksemplar).</p>
                <a href="<?= url('katalog/') ?>" class="inst-btn inst-btn-primary text-xs">Jelajahi Katalog Buku</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($pinjamanAktif as $pa): ?>
                    <div class="border border-[#e5eaf2] rounded-2xl p-4 flex gap-4 items-center bg-[#fafcff]">
                        <div class="w-24 flex-shrink-0">
                            <?= renderBookStage($pa, true) ?>
                        </div>
                        <div class="min-w-0 space-y-1.5">
                            <span class="text-[10.5px] font-mono-code font-semibold text-[#0061ff]"><?= e($pa['id_pinjam']) ?></span>
                            <h3 class="text-xs font-bold text-[#0b1b3d] line-clamp-2"><?= e($pa['judul']) ?></h3>
                            <div class="text-[11px] font-mono-code text-[#7b8798]"><?= e($pa['no_inventaris']) ?> &middot; <?= e($pa['kd_cabang']) ?></div>
                            <div class="text-[11px] text-slate-600">Tenggat: <strong><?= formatTanggal($pa['tgl_jatuh_tempo']) ?></strong></div>
                            <?php if ($pa['sisa_hari'] < 0): ?>
                                <span class="inst-badge inst-badge-red">Terlambat <?= abs($pa['sisa_hari']) ?> hr (~<?= formatRupiah($pa['estimasi_denda']) ?>)</span>
                            <?php else: ?>
                                <span class="inst-badge inst-badge-green">Sisa <?= $pa['sisa_hari'] ?> hari</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Rekomendasi Koleksi Siap Pinjam -->
    <section class="bb-card p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[#0b1b3d]">Siap Dipinjam Hari Ini</h2>
            <a href="<?= url('katalog/') ?>?tersedia=1" class="bb-see-all">Katalog Lengkap &rsaquo;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php foreach (array_slice($koleksiTersedia, 0, 4) as $rek): ?>
                <div class="bb-book-card flex flex-col justify-between">
                    <div>
                        <?= renderBookStage($rek, true) ?>
                        <div class="mt-2.5 px-1">
                            <h3 class="text-xs font-bold text-[#0b1b3d] truncate"><?= e($rek['judul']) ?></h3>
                            <p class="text-[11px] font-mono-code text-[#7b8798] mt-0.5"><?= e($rek['no_inventaris']) ?> (<?= e($rek['kd_cabang']) ?>)</p>
                        </div>
                    </div>
                    <form method="post" action="<?= url('member/dashboard/') ?>" class="mt-2.5 px-1">
                        <input type="hidden" name="action" value="pinjam_koleksi">
                        <input type="hidden" name="no_inventaris[]" value="<?= e($rek['no_inventaris']) ?>">
                        <button type="submit" class="inst-btn inst-btn-primary w-full text-xs py-1.5">Pinjam</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php
require dirname(__DIR__, 2) . '/includes/member_aside.php';
require_once dirname(__DIR__, 2) . '/includes/public_footer.php';
