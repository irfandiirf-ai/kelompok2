<?php
$memberPage = 'profil';
require dirname(__DIR__, 2) . '/includes/member_bootstrap.php';

$publicTitle = 'Profil & Password (' . $profil['id_anggota'] . ')';
require dirname(__DIR__, 2) . '/includes/public_header.php';
?>

<div class="flex-1 p-5 sm:p-6 space-y-6 min-w-0">
    <?php require dirname(__DIR__, 2) . '/includes/member_nav.php'; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bb-card overflow-hidden">
            <div class="inst-panel-header">
                <h2 class="text-sm font-bold text-[#0b1b3d]">Biodata Anggota (<code class="font-mono-code">anggota</code>)</h2>
            </div>
            <form method="post" action="<?= url('member/profil/') ?>" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="hidden" name="action" value="update_profil">
                <div>
                    <label class="inst-label">ID Anggota</label>
                    <input type="text" value="<?= e($profil['id_anggota']) ?>" readonly class="inst-input font-mono-code">
                </div>
                <div>
                    <label class="inst-label">Tanggal Daftar</label>
                    <input type="text" value="<?= formatTanggal($profil['tgl_daftar']) ?>" readonly class="inst-input">
                </div>
                <?php if (!empty($profil['no_induk'])): ?>
                    <?php $labelInduk = ['mahasiswa' => 'NIM', 'dosen' => 'NIDN', 'tendik' => 'NITK'][$profil['jenis_anggota']] ?? 'No. Induk'; ?>
                    <div class="sm:col-span-2">
                        <label class="inst-label"><?= $labelInduk ?></label>
                        <input type="text" value="<?= e($profil['no_induk']) ?>" readonly class="inst-input font-mono-code">
                    </div>
                <?php endif; ?>
                <div class="sm:col-span-2">
                    <label class="inst-label">Nama Lengkap</label>
                    <input type="text" name="nama_anggota" maxlength="100" required value="<?= e($profil['nama_anggota']) ?>" class="inst-input">
                </div>
                <div>
                    <label class="inst-label">Email</label>
                    <input type="email" name="email" maxlength="100" required value="<?= e($profil['email']) ?>" class="inst-input">
                </div>
                <div>
                    <label class="inst-label">No. Telepon</label>
                    <input type="text" name="no_telepon" maxlength="20" value="<?= e($profil['no_telepon'] ?? '') ?>" class="inst-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="inst-label">Alamat Domisili</label>
                    <input type="text" name="alamat" maxlength="200" value="<?= e($profil['alamat'] ?? '') ?>" class="inst-input">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="inst-btn inst-btn-primary">Simpan Biodata</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-5 bb-card overflow-hidden h-fit">
            <div class="inst-panel-header">
                <h2 class="text-sm font-bold text-[#0b1b3d]">Ubah Password Akun</h2>
            </div>
            <form method="post" action="<?= url('member/profil/') ?>" class="p-5 space-y-3.5">
                <input type="hidden" name="action" value="ubah_password">
                <div>
                    <label class="inst-label">Password Saat Ini</label>
                    <input type="password" name="password_lama" required class="inst-input">
                </div>
                <div>
                    <label class="inst-label">Password Baru</label>
                    <input type="password" name="password_baru" minlength="6" required class="inst-input">
                </div>
                <div>
                    <label class="inst-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_konfirmasi" minlength="6" required class="inst-input">
                </div>
                <button type="submit" class="inst-btn inst-btn-outline w-full">Perbarui Password</button>
            </form>
        </div>
    </div>
</div>

<?php
require dirname(__DIR__, 2) . '/includes/member_aside.php';
require_once dirname(__DIR__, 2) . '/includes/public_footer.php';
