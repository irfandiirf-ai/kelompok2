<?php
$memberPage = 'pinjam';
require dirname(__DIR__, 2) . '/includes/member_bootstrap.php';

$publicTitle = 'Pinjam Koleksi Buku (' . $profil['id_anggota'] . ')';
require dirname(__DIR__, 2) . '/includes/public_header.php';
?>

<div class="flex-1 p-5 sm:p-6 space-y-6 min-w-0">
    <?php require dirname(__DIR__, 2) . '/includes/member_nav.php'; ?>

    <form method="get" action="<?= url('member/pinjam/') ?>" class="bb-card p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="<?= e($qCari) ?>" placeholder="Cari judul buku, penulis, atau nomor inventaris..." class="inst-input flex-1">
        <button type="submit" class="inst-btn inst-btn-primary px-5">Cari</button>
        <?php if ($qCari !== ''): ?>
            <a href="<?= url('member/pinjam/') ?>" class="inst-btn inst-btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <form method="post" action="<?= url('member/pinjam/') ?>" class="bb-card overflow-hidden">
        <input type="hidden" name="action" value="pinjam_koleksi">
        <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-[#0b1b3d]">Pilih Eksemplar Tersedia (Maks. 3 Buku / Transaksi)</h2>
                <p class="text-xs text-[#7b8798]">Durasi pinjam otomatis <?= (int) $profil['masa_pinjam_hari'] ?> hari sesuai golongan <?= e(labelJenis($profil['jenis_anggota'])) ?></p>
            </div>
            <button type="submit" class="inst-btn inst-btn-primary text-xs py-2 px-4">Proses Peminjaman &rarr;</button>
        </div>
        <?php if (empty($koleksiTersedia)): ?>
            <div class="p-10 text-center text-xs text-[#7b8798]">Tidak ada eksemplar tersedia yang cocok dengan pencarian Anda.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="inst-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">Pilih</th>
                            <th>No. Inventaris</th>
                            <th>Judul Buku &amp; Penulis</th>
                            <th>Kategori</th>
                            <th>Cabang &amp; Rak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($koleksiTersedia as $kt): ?>
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" name="no_inventaris[]" value="<?= e($kt['no_inventaris']) ?>" class="rounded border-slate-300 text-[#0061ff] cursor-pointer">
                                </td>
                                <td class="font-mono-code font-semibold text-[#0b1b3d]"><?= e($kt['no_inventaris']) ?></td>
                                <td>
                                    <div class="font-semibold text-[#0b1b3d]"><?= e($kt['judul']) ?></div>
                                    <div class="text-xs text-[#7b8798]"><?= e($kt['penulis']) ?> &middot; <?= e($kt['penerbit']) ?></div>
                                </td>
                                <td><span class="inst-badge inst-badge-navy"><?= e($kt['kd_kategori']) ?></span></td>
                                <td class="text-xs"><strong><?= e($kt['kd_cabang']) ?></strong> &middot; <span class="font-mono-code"><?= e($kt['lokasi_rak']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php
require dirname(__DIR__, 2) . '/includes/member_aside.php';
require_once dirname(__DIR__, 2) . '/includes/public_footer.php';
