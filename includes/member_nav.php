<?php
/** Navigasi tab Dashboard Anggota — membutuhkan $memberPage, $profil, $totalRiwayat */
$memberTabs = [
    'dashboard' => 'Pustaka & Ringkasan',
    'pinjam'    => '+ Pinjam Buku',
    'riwayat'   => 'Riwayat & Denda (' . $totalRiwayat . ')',
    'profil'    => 'Profil & Password',
];
?>
<div class="bb-card p-3 sm:p-4 flex items-center justify-between gap-3">
    <div class="flex items-center gap-2 overflow-x-auto bb-no-scrollbar w-full sm:w-auto">
        <?php foreach ($memberTabs as $key => $label): ?>
            <a href="<?= url('member/' . $key . '/') ?>" class="bb-pill <?= $memberPage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <span class="text-xs text-[#7b8798] hidden sm:inline flex-shrink-0">Terdaftar sejak <?= formatTanggal($profil['tgl_daftar']) ?></span>
</div>
