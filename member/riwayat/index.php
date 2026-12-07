<?php
$memberPage = 'riwayat';
require dirname(__DIR__, 2) . '/includes/member_bootstrap.php';

$filterStatus = $_GET['status'] ?? '';
$riwayatFiltered = array_filter($semuaPinjaman, fn($r) => $filterStatus === '' || $r['status_pinjam'] === $filterStatus);

$publicTitle = 'Riwayat Pinjam & Denda (' . $profil['id_anggota'] . ')';
require dirname(__DIR__, 2) . '/includes/public_header.php';
?>

<div class="flex-1 p-5 sm:p-6 space-y-6 min-w-0">
    <?php require dirname(__DIR__, 2) . '/includes/member_nav.php'; ?>

    <div class="bb-card overflow-hidden">
        <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-[#0b1b3d]">Riwayat Sirkulasi &amp; Denda Akun</h2>
            <div class="flex flex-wrap gap-1.5">
                <?php foreach (['' => 'Semua', 'dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan'] as $sKey => $sLbl): ?>
                    <a href="<?= url('member/riwayat/') ?><?= $sKey ? '?status=' . $sKey : '' ?>"
                       class="bb-pill text-xs py-1 px-3 <?= $filterStatus === $sKey ? 'active' : '' ?>"><?= e($sLbl) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (empty($riwayatFiltered)): ?>
            <div class="p-10 text-center text-xs text-[#7b8798]">Belum ada riwayat transaksi pada filter ini.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="inst-table">
                    <thead>
                        <tr>
                            <th>ID Pinjam</th>
                            <th>Buku &amp; Inventaris</th>
                            <th>Tgl Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Pengembalian</th>
                            <th>Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatFiltered as $rw): ?>
                            <?php
                            $bClass = match ($rw['status_pinjam']) {
                                'dikembalikan' => 'inst-badge-green',
                                'terlambat'    => 'inst-badge-red',
                                default        => 'inst-badge-amber',
                            };
                            ?>
                            <tr>
                                <td class="font-mono-code font-semibold text-[#0b1b3d]"><?= e($rw['id_pinjam']) ?></td>
                                <td>
                                    <div class="font-semibold text-[#0b1b3d]"><?= e($rw['judul']) ?></div>
                                    <div class="text-xs font-mono-code text-[#7b8798]"><?= e($rw['no_inventaris']) ?> &middot; Cabang <?= e($rw['kd_cabang']) ?></div>
                                </td>
                                <td class="text-xs"><?= formatTanggal($rw['tgl_pinjam']) ?></td>
                                <td class="text-xs font-medium"><?= formatTanggal($rw['tgl_jatuh_tempo']) ?></td>
                                <td class="text-xs">
                                    <?php if ($rw['tgl_kembali']): ?>
                                        <span class="text-emerald-700 font-medium"><?= formatTanggal($rw['tgl_kembali']) ?></span>
                                        <div class="text-[#7b8798]">Kondisi: <?= e($rw['kondisi_kembali']) ?></div>
                                    <?php else: ?>
                                        <span class="text-[#7b8798]">Masih dipinjam</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-mono-code text-xs">
                                    <?php if ($rw['tgl_kembali'] !== null): ?>
                                        <span class="<?= (float) $rw['denda'] > 0 ? 'text-rose-600 font-semibold' : 'text-[#7b8798]' ?>"><?= formatRupiah($rw['denda']) ?></span>
                                    <?php elseif ($rw['estimasi_denda'] > 0): ?>
                                        <span class="text-rose-600 font-semibold">~<?= formatRupiah($rw['estimasi_denda']) ?></span>
                                    <?php else: ?>
                                        <span class="text-[#7b8798]">Rp 0</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="inst-badge <?= $bClass ?>"><?= e($rw['status_pinjam']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require dirname(__DIR__, 2) . '/includes/member_aside.php';
require_once dirname(__DIR__, 2) . '/includes/public_footer.php';
