<?php
/** Navigasi tab Dashboard Anggota — membutuhkan $memberPage, $profil, $totalRiwayat */
$memberTabs = [
    'dashboard' => 'Pustaka & Ringkasan',
    'pinjam'    => '+ Pinjam Buku',
    'riwayat'   => 'Riwayat & Denda (' . $totalRiwayat . ')',
    'profil'    => 'Profil & Password',
];
?>
<div class="bb-card p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        <?php foreach ($memberTabs as $key => $label): ?>
            <a href="<?= url('member/' . $key . '/') ?>" class="bb-pill <?= $memberPage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <span class="text-xs text-[#7b8798] hidden sm:inline">Terdaftar sejak <?= formatTanggal($profil['tgl_daftar']) ?></span>
</div>
