<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = getDb();
if (!$pdo) {
    header('Location: ' . url('beranda/'));
    exit;
}

$aturanTarif = $pdo->query('SELECT * FROM tarif_denda ORDER BY masa_pinjam_hari DESC')->fetchAll();
$jadwalLayanan = $pdo->query('
    SELECT j.*, p.nama_petugas
    FROM jadwal_piket_cabang AS j
    INNER JOIN petugas AS p ON j.id_petugas = p.id_petugas
    ORDER BY FIELD(j.hari_piket, "Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"), j.kd_cabang
')->fetchAll();

$publicTitle = 'Tarif & Layanan';
$activePublicNav = 'layanan';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<div class="flex-1 p-5 sm:p-6 space-y-6 min-w-0">

    <!-- Header Card -->
    <div class="bb-card p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-bold text-[#0b1b3d]">Prosedur Peminjaman &amp; Tarif Denda</h1>
            <p class="text-xs text-[#7b8798] mt-0.5">Ketentuan durasi peminjaman, tarif keterlambatan per golongan anggota, dan jadwal layanan cabang.</p>
        </div>
        <?php if (isMemberLoggedIn()): ?>
            <a href="<?= url('member/dashboard/') ?>" class="inst-btn inst-btn-primary">Buka Pustaka Saya &rarr;</a>
        <?php else: ?>
            <a href="<?= url('daftar/') ?>" class="inst-btn inst-btn-primary">Daftar Akun Anggota &rarr;</a>
        <?php endif; ?>
    </div>

    <!-- 3 Langkah Alur -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bb-card p-5 space-y-2">
            <span class="inst-badge inst-badge-navy">1 &middot; Akun Anggota</span>
            <h2 class="text-sm font-bold text-[#0b1b3d] pt-1">Daftar Keanggotaan</h2>
            <p class="text-xs text-[#7b8798] leading-relaxed">
                Pendaftaran mandiri hanya untuk mahasiswa S1/S2/S3 (<code class="font-mono-code">mahasiswa</code>, <code class="font-mono-code">mahasiswa_s2</code>, <code class="font-mono-code">mahasiswa_s3</code>, wajib NIM), <code class="font-mono-code">dosen</code> (wajib NIDN), dan <code class="font-mono-code">tendik</code> (wajib NITK) untuk mendapatkan nomor <code class="font-mono-code">id_anggota</code>.
            </p>
        </div>
        <div class="bb-card p-5 space-y-2">
            <span class="inst-badge inst-badge-navy">2 &middot; Pilih Eksemplar</span>
            <h2 class="text-sm font-bold text-[#0b1b3d] pt-1">Pinjam dari Katalog</h2>
            <p class="text-xs text-[#7b8798] leading-relaxed">
                Klik sampul buku pada halaman Jelajahi atau Katalog, pilih nomor inventaris eksemplar yang tersedia, lalu klik <strong>Pinjam Sekarang</strong>.
            </p>
        </div>
        <div class="bb-card p-5 space-y-2">
            <span class="inst-badge inst-badge-navy">3 &middot; Pengembalian</span>
            <h2 class="text-sm font-bold text-[#0b1b3d] pt-1">Sirkulasi &amp; Denda</h2>
            <p class="text-xs text-[#7b8798] leading-relaxed">
                Tenggat kembali dihitung otomatis dari tabel <code class="font-mono-code">tarif_denda</code>. Pengembalian fisik buku diproses oleh petugas di cabang fakultas.
            </p>
        </div>
    </div>

    <!-- Tabel Tarif Denda & Jadwal Cabang -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 bb-card overflow-hidden">
            <div class="inst-panel-header">
                <h2 class="text-sm font-bold text-[#0b1b3d]">Ketentuan Masa Pinjam &amp; Tarif Denda (<code class="font-mono-code">tarif_denda</code>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="inst-table">
                    <thead>
                        <tr>
                            <th>Golongan</th>
                            <th>Masa Pinjam</th>
                            <th>Tarif / Hari</th>
                            <th>Maksimum Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aturanTarif as $tr): ?>
                            <tr>
                                <td class="font-semibold text-[#0b1b3d]"><?= e(labelJenis($tr['jenis_anggota'])) ?></td>
                                <td><?= (int) $tr['masa_pinjam_hari'] ?> hari</td>
                                <td class="font-mono-code"><?= formatRupiah($tr['tarif_per_hari']) ?></td>
                                <td class="font-mono-code text-[#7b8798]"><?= formatRupiah($tr['maks_denda']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-6 bb-card overflow-hidden">
            <div class="inst-panel-header">
                <h2 class="text-sm font-bold text-[#0b1b3d]">Jadwal Pustakawan Cabang Fakultas</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="inst-table">
                    <thead>
                        <tr>
                            <th>Hari</th>
                            <th>Cabang</th>
                            <th>Shift</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jadwalLayanan as $jl): ?>
                            <tr>
                                <td class="font-medium text-[#0b1b3d]"><?= e($jl['hari_piket']) ?></td>
                                <td><span class="inst-badge inst-badge-navy"><?= e($jl['kd_cabang']) ?></span></td>
                                <td><?= e($jl['shift_jaga']) ?></td>
                                <td><?= e($jl['nama_petugas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
