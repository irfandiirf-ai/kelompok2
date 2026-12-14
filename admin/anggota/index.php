<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireLogin();

$pdo = getDb();
if (!$pdo) {
    header('Location: ' . url('login/'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if (in_array($action, ['add_anggota', 'edit_anggota'], true)) {
            $noIndukPost = trim($_POST['no_induk'] ?? '');
            if ($errInduk = validasiNoInduk($_POST['jenis_anggota'] ?? '', $noIndukPost)) {
                setFlash('error', $errInduk);
                $back = $action === 'edit_anggota' ? '?edit=' . urlencode($_POST['id_anggota'] ?? '') : '';
                header('Location: ' . url('admin/anggota/') . $back);
                exit;
            }
        }

        if ($action === 'add_anggota') {
            $rawPass = trim($_POST['password_anggota'] ?? '') !== '' ? trim($_POST['password_anggota']) : 'anggota123';
            $stmt = $pdo->prepare('
                INSERT INTO anggota (id_anggota, nama_anggota, no_induk, email, password_hash, no_telepon, jenis_anggota, kd_fakultas, alamat, tgl_daftar, id_perekomendasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                strtoupper(trim($_POST['id_anggota'])),
                trim($_POST['nama_anggota']),
                $noIndukPost,
                trim($_POST['email']),
                password_hash($rawPass, PASSWORD_BCRYPT),
                trim($_POST['no_telepon']) !== '' ? trim($_POST['no_telepon']) : null,
                $_POST['jenis_anggota'],
                strtoupper(trim($_POST['kd_fakultas'])),
                trim($_POST['alamat']) !== '' ? trim($_POST['alamat']) : null,
                $_POST['tgl_daftar'],
                ($_POST['id_perekomendasi'] ?? '') !== '' ? $_POST['id_perekomendasi'] : null,
            ]);
            setFlash('success', 'Data pemustaka baru berhasil didaftarkan (Password awal: ' . $rawPass . ').');
        } elseif ($action === 'edit_anggota') {
            $stmt = $pdo->prepare('
                UPDATE anggota
                SET nama_anggota = ?, no_induk = ?, email = ?, no_telepon = ?, jenis_anggota = ?, kd_fakultas = ?, alamat = ?, id_perekomendasi = ?
                WHERE id_anggota = ?
            ');
            $stmt->execute([
                trim($_POST['nama_anggota']),
                $noIndukPost,
                trim($_POST['email']),
                trim($_POST['no_telepon']) !== '' ? trim($_POST['no_telepon']) : null,
                $_POST['jenis_anggota'],
                strtoupper(trim($_POST['kd_fakultas'])),
                trim($_POST['alamat']) !== '' ? trim($_POST['alamat']) : null,
                ($_POST['id_perekomendasi'] ?? '') !== '' ? $_POST['id_perekomendasi'] : null,
                $_POST['id_anggota'],
            ]);
            setFlash('success', 'Data keanggotaan ' . $_POST['id_anggota'] . ' berhasil diperbarui.');
        } elseif ($action === 'delete_anggota') {
            $stmt = $pdo->prepare('DELETE FROM anggota WHERE id_anggota = ?');
            $stmt->execute([$_POST['id_anggota']]);
            setFlash('success', 'Keanggotaan ' . $_POST['id_anggota'] . ' berhasil dihapus.');
        } elseif ($action === 'update_tarif') {
            $stmt = $pdo->prepare('
                UPDATE tarif_denda
                SET tarif_per_hari = ?, masa_pinjam_hari = ?, maks_denda = ?
                WHERE jenis_anggota = ?
            ');
            $stmt->execute([
                (float) $_POST['tarif_per_hari'],
                (int) $_POST['masa_pinjam_hari'],
                (float) $_POST['maks_denda'],
                $_POST['jenis_anggota'],
            ]);
            setFlash('success', 'Ketentuan tarif denda golongan ' . labelJenis($_POST['jenis_anggota']) . ' berhasil diperbarui.');
        }
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'uq_anggota_no_induk')) {
            setFlash('error', labelNoInduk($_POST['jenis_anggota'] ?? '') . ' ' . trim($_POST['no_induk'] ?? '') . ' sudah dipakai anggota lain.');
        } else {
            setFlash('error', 'Pemrosesan data ditolak oleh basis data: ' . $e->getMessage());
        }
    }
    header('Location: ' . url('admin/anggota/'));
    exit;
}

$daftarAnggota = $pdo->query('
    SELECT
        a.*,
        r.nama_anggota AS nama_perekomendasi,
        COUNT(p.id_pinjam) AS total_transaksi
    FROM anggota AS a
    LEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota
    LEFT JOIN peminjaman AS p ON a.id_anggota = p.id_anggota
    GROUP BY a.id_anggota
    ORDER BY a.id_anggota ASC
')->fetchAll();

$daftarTarif = $pdo->query('SELECT * FROM tarif_denda ORDER BY masa_pinjam_hari DESC')->fetchAll();
$jenisIzin = jenisAnggotaTerdaftar();

$editAnggota = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM anggota WHERE id_anggota = ?');
    $st->execute([$_GET['edit']]);
    $editAnggota = $st->fetch();
}

$pageTitle = 'Keanggotaan & Tarif';
$pageSubtitle = 'Pengelolaan data anggota perpustakaan serta aturan masa pinjam dan tarif denda';
$activeNav = 'anggota';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Formulir Pendaftaran Pemustaka -->
    <div class="lg:col-span-7 inst-panel inst-panel-accent">
        <div class="inst-panel-header flex items-center justify-between">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">
                <?= $editAnggota ? 'Pembaruan Biodata Pemustaka (' . e($editAnggota['id_anggota']) . ')' : 'Formulir Pendaftaran Anggota Perpustakaan' ?>
            </h3>
            <?php if ($editAnggota): ?>
                <a href="<?= url('admin/anggota/') ?>" class="text-xs font-semibold text-[#9b2c2c] hover:underline">Batalkan Perubahan</a>
            <?php endif; ?>
        </div>
        <form method="post" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <input type="hidden" name="action" value="<?= $editAnggota ? 'edit_anggota' : 'add_anggota' ?>">
            <div>
                <label class="inst-label">Nomor Anggota</label>
                <input type="text" name="id_anggota" maxlength="12" required placeholder="AGT009"
                       value="<?= e($editAnggota['id_anggota'] ?? '') ?>" <?= $editAnggota ? 'readonly' : '' ?>
                       class="inst-input font-mono-code uppercase">
            </div>
            <div>
                <label class="inst-label">Nama Lengkap Pemustaka</label>
                <input type="text" name="nama_anggota" maxlength="100" required placeholder="Nama lengkap sesuai identitas"
                       value="<?= e($editAnggota['nama_anggota'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Alamat Pos-el (Email)</label>
                <input type="email" name="email" maxlength="100" required placeholder="nama@simulasi.ac.id"
                       value="<?= e($editAnggota['email'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Nomor Telepon (Opsional)</label>
                <input type="text" name="no_telepon" maxlength="20" placeholder="0812xxxxxxxx"
                       value="<?= e($editAnggota['no_telepon'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Golongan Keanggotaan</label>
                <select name="jenis_anggota" id="jenis_anggota" class="inst-select">
                    <?php foreach ($daftarTarif as $t): ?>
                        <?php if (!isset($jenisIzin[$t['jenis_anggota']])) continue; ?>
                        <option value="<?= e($t['jenis_anggota']) ?>" data-induk="<?= e($jenisIzin[$t['jenis_anggota']]['induk']) ?>" <?= ($editAnggota['jenis_anggota'] ?? 'mahasiswa') === $t['jenis_anggota'] ? 'selected' : '' ?>>
                            <?= e(labelJenis($t['jenis_anggota'])) ?> (Maks. <?= (int) $t['masa_pinjam_hari'] ?> hari)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="inst-label" id="no_induk_label"><?= e(labelNoInduk($editAnggota['jenis_anggota'] ?? 'mahasiswa')) ?> (<?= NO_INDUK_HINT ?>)</label>
                <input type="text" name="no_induk" id="no_induk" required maxlength="10" inputmode="numeric"
                       pattern="<?= e(NO_INDUK_POLA) ?>" title="<?= NO_INDUK_HINT ?>" placeholder="10 digit angka"
                       value="<?= e($editAnggota['no_induk'] ?? '') ?>" class="inst-input font-mono-code">
            </div>
            <div>
                <label class="inst-label">Kode Fakultas / Unit Asal</label>
                <input type="text" name="kd_fakultas" maxlength="10" required placeholder="FTII / FEB / FKIP / FFS"
                       value="<?= e($editAnggota['kd_fakultas'] ?? 'FTII') ?>" class="inst-input uppercase font-mono-code">
            </div>
            <div>
                <label class="inst-label">Anggota Perekomendasi (Opsional)</label>
                <select name="id_perekomendasi" class="inst-select">
                    <option value="">-- Tidak Ada Perekomendasi --</option>
                    <?php foreach ($daftarAnggota as $ag): ?>
                        <?php if (($editAnggota['id_anggota'] ?? '') !== $ag['id_anggota']): ?>
                            <option value="<?= e($ag['id_anggota']) ?>" <?= ($editAnggota['id_perekomendasi'] ?? '') === $ag['id_anggota'] ? 'selected' : '' ?>>
                                <?= e($ag['id_anggota']) ?> — <?= e($ag['nama_anggota']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!$editAnggota): ?>
                <div>
                    <label class="inst-label">Tanggal Registrasi</label>
                    <input type="date" name="tgl_daftar" required value="<?= date('Y-m-d') ?>" class="inst-input">
                </div>
            <?php endif; ?>
            <div class="sm:col-span-2">
                <label class="inst-label">Alamat Domisili</label>
                <input type="text" name="alamat" maxlength="200" placeholder="Alamat lengkap tempat tinggal (opsional)"
                       value="<?= e($editAnggota['alamat'] ?? '') ?>" class="inst-input">
            </div>
            <div class="sm:col-span-2 pt-1">
                <button type="submit" class="inst-btn inst-btn-primary">
                    <?= $editAnggota ? 'Simpan Pembaruan Anggota' : 'Daftarkan Anggota Baru' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Ketentuan Tarif & Masa Pinjam -->
    <div class="lg:col-span-5 inst-panel inst-panel-gold overflow-hidden">
        <div class="inst-panel-header">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Ketentuan Masa Pinjam &amp; Denda</h3>
            <p class="text-xs text-slate-500">Peraturan sirkulasi berdasarkan golongan pemustaka</p>
        </div>
        <div class="overflow-x-auto">
            <table class="inst-table">
                <thead>
                    <tr>
                        <th>Golongan</th>
                        <th>Denda/Hari</th>
                        <th>Durasi</th>
                        <th>Batas Maks.</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarTarif as $t): ?>
                        <tr>
                            <form method="post">
                                <input type="hidden" name="action" value="update_tarif">
                                <input type="hidden" name="jenis_anggota" value="<?= e($t['jenis_anggota']) ?>">
                                <td class="font-bold uppercase text-xs text-[#0b2545] align-middle"><?= e(labelJenis($t['jenis_anggota'])) ?></td>
                                <td>
                                    <input type="number" step="500" min="0" name="tarif_per_hari" value="<?= (float) $t['tarif_per_hari'] ?>"
                                           class="inst-input py-1 px-2 text-xs w-20 font-mono-code">
                                </td>
                                <td>
                                    <input type="number" min="1" name="masa_pinjam_hari" value="<?= (int) $t['masa_pinjam_hari'] ?>"
                                           class="inst-input py-1 px-2 text-xs w-14 font-mono-code">
                                </td>
                                <td>
                                    <input type="number" step="1000" min="0" name="maks_denda" value="<?= (float) $t['maks_denda'] ?>"
                                           class="inst-input py-1 px-2 text-xs w-24 font-mono-code">
                                </td>
                                <td class="text-right align-middle">
                                    <button type="submit" class="inst-btn inst-btn-outline text-xs py-1 px-2">Simpan</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Buku Induk Anggota Perpustakaan -->
<div class="inst-panel inst-panel-accent overflow-hidden">
    <div class="inst-panel-header">
        <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Buku Induk Anggota Perpustakaan</h3>
        <p class="text-xs text-slate-500">Daftar seluruh pemustaka terdaftar beserta informasi perekomendasi dan jumlah frekuensi peminjaman</p>
    </div>
    <div class="overflow-x-auto">
        <table class="inst-table">
            <thead>
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama Pemustaka &amp; Kontak</th>
                    <th>Golongan / Unit</th>
                    <th>Perekomendasi</th>
                    <th>Tgl Terdaftar</th>
                    <th>Frekuensi</th>
                    <th class="text-right">Kelola</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarAnggota as $ag): ?>
                    <tr>
                        <td class="font-mono-code font-bold text-[#0b2545]"><?= e($ag['id_anggota']) ?></td>
                        <td>
                            <div class="font-semibold text-slate-900"><?= e($ag['nama_anggota']) ?></div>
                            <div class="text-xs text-slate-500">
                                <?= e($ag['email']) ?>
                                <?= $ag['no_telepon'] ? ' · ' . e($ag['no_telepon']) : ' · <span class="italic text-slate-400">Tanpa telepon</span>' ?>
                            </div>
                        </td>
                        <td>
                            <span class="inst-badge inst-badge-navy"><?= e(labelJenis($ag['jenis_anggota'])) ?></span>
                            <span class="ml-1 font-semibold text-xs text-slate-700"><?= e($ag['kd_fakultas']) ?></span>
                            <?php if (!empty($ag['no_induk'])): ?>
                                <div class="text-xs text-slate-500 mt-1"><?= labelNoInduk($ag['jenis_anggota']) ?>: <span class="font-mono-code"><?= e($ag['no_induk']) ?></span></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs text-slate-700">
                            <?php if ($ag['nama_perekomendasi']): ?>
                                <?= e($ag['nama_perekomendasi']) ?> <span class="font-mono-code text-slate-500">(<?= e($ag['id_perekomendasi']) ?>)</span>
                            <?php else: ?>
                                <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap text-slate-600"><?= formatTanggal($ag['tgl_daftar']) ?></td>
                        <td class="whitespace-nowrap">
                            <?php if ((int) $ag['total_transaksi'] === 0): ?>
                                <span class="text-xs text-slate-400 italic">Belum meminjam</span>
                            <?php else: ?>
                                <span class="font-semibold text-slate-800"><?= (int) $ag['total_transaksi'] ?> berkas</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right whitespace-nowrap space-x-1">
                            <a href="<?= url('admin/anggota/') ?>?edit=<?= urlencode($ag['id_anggota']) ?>" class="inst-btn inst-btn-outline text-xs py-1 px-2.5">Ubah</a>
                            <form method="post" class="inline" onsubmit="return confirm('Hapus keanggotaan <?= e($ag['id_anggota']) ?>?');">
                                <input type="hidden" name="action" value="delete_anggota">
                                <input type="hidden" name="id_anggota" value="<?= e($ag['id_anggota']) ?>">
                                <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var sel = document.getElementById('jenis_anggota');
    var label = document.getElementById('no_induk_label');
    if (!sel || !label) return;
    sel.addEventListener('change', function () {
        label.textContent = sel.options[sel.selectedIndex].dataset.induk + ' (<?= NO_INDUK_HINT ?>)';
    });
})();
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
