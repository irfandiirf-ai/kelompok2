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
        if ($action === 'add_jadwal') {
            $st = $pdo->prepare('INSERT INTO jadwal_piket_cabang (id_petugas, kd_cabang, hari_piket, shift_jaga) VALUES (?, ?, ?, ?)');
            $st->execute([
                $_POST['id_petugas'],
                strtoupper(trim($_POST['kd_cabang'])),
                $_POST['hari_piket'],
                $_POST['shift_jaga'],
            ]);
            setFlash('success', 'Jadwal penugasan petugas cabang berhasil ditambahkan.');
        } elseif ($action === 'delete_jadwal') {
            $st = $pdo->prepare('DELETE FROM jadwal_piket_cabang WHERE id_petugas = ? AND kd_cabang = ? AND hari_piket = ?');
            $st->execute([$_POST['id_petugas'], $_POST['kd_cabang'], $_POST['hari_piket']]);
            setFlash('success', 'Jadwal penugasan petugas berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Penambahan jadwal ditolak oleh basis data: ' . $e->getMessage());
    }
    header('Location: ' . url('admin/arsip/'));
    exit;
}

$arsipRows = $pdo->query('SELECT * FROM arsip_detail_pinjam ORDER BY id_arsip DESC')->fetchAll();
$petugasList = $pdo->query('SELECT * FROM petugas ORDER BY id_petugas ASC')->fetchAll();
$jadwalRows = $pdo->query('
    SELECT j.*, p.nama_petugas, p.peran
    FROM jadwal_piket_cabang AS j
    INNER JOIN petugas AS p ON j.id_petugas = p.id_petugas
    ORDER BY FIELD(j.hari_piket, "Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"), j.kd_cabang
')->fetchAll();

$pageTitle = 'Arsip Trigger & Jadwal Piket';
$pageSubtitle = 'Rekaman audit penghapusan otomatis (Trigger AFTER DELETE) dan jadwal piket cabang';
$activeNav = 'arsip';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Buku Arsip Trigger -->
<div class="inst-panel inst-panel-accent overflow-hidden">
    <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Log Audit Arsip Penghapusan Rincian Pinjam (<code class="font-mono-code">arsip_detail_pinjam</code>)</h3>
            <p class="text-xs text-slate-500">Terisi otomatis melalui objek <code class="font-mono-code">TRIGGER trg_after_delete_detail_pinjam</code> setiap kali baris rincian sirkulasi dihapus</p>
        </div>
        <a href="<?= url('admin/sirkulasi/') ?>" class="inst-btn inst-btn-outline text-xs py-1 px-3">
            Buka Register Sirkulasi
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="inst-table">
            <thead>
                <tr>
                    <th>No. Arsip</th>
                    <th>No. Transaksi</th>
                    <th>No. Inventaris</th>
                    <th>Tgl Kembali Asal</th>
                    <th>Kondisi Fisik</th>
                    <th>Nominal Denda</th>
                    <th>Waktu Penghapusan</th>
                    <th>Akun Basis Data</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($arsipRows)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-6 text-slate-500 italic">Belum terdapat rekaman penghapusan pada buku arsip.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($arsipRows as $ar): ?>
                        <tr>
                            <td class="font-mono-code font-bold text-[#0b2545]">#<?= (int) $ar['id_arsip'] ?></td>
                            <td class="font-mono-code text-slate-800"><?= e($ar['id_pinjam']) ?></td>
                            <td class="font-mono-code font-semibold text-[#13315c]"><?= e($ar['no_inventaris']) ?></td>
                            <td><?= $ar['tgl_kembali'] ? formatTanggal($ar['tgl_kembali']) : '<span class="text-slate-400 italic">NULL</span>' ?></td>
                            <td><?= $ar['kondisi_kembali'] ? e($ar['kondisi_kembali']) : '<span class="text-slate-400 italic">NULL</span>' ?></td>
                            <td class="font-mono-code"><?= formatRupiah($ar['denda']) ?></td>
                            <td class="font-mono-code text-xs text-slate-700"><?= e($ar['waktu_hapus']) ?></td>
                            <td class="font-mono-code text-xs text-slate-600"><?= e($ar['dihapus_oleh']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Penjadwalan Piket Petugas Cabang -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 inst-panel inst-panel-gold">
        <div class="inst-panel-header">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Penugasan Piket Pustakawan</h3>
            <p class="text-xs text-slate-500">Kunci gabungan: <code class="font-mono-code">(id_petugas, kd_cabang, hari_piket)</code></p>
        </div>
        <form method="post" class="p-5 space-y-3.5">
            <input type="hidden" name="action" value="add_jadwal">
            <div>
                <label class="inst-label">Nama Petugas</label>
                <select name="id_petugas" class="inst-select">
                    <?php foreach ($petugasList as $pt): ?>
                        <option value="<?= e($pt['id_petugas']) ?>"><?= e($pt['id_petugas']) ?> — <?= e($pt['nama_petugas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="inst-label">Ruang Baca Cabang</label>
                <select name="kd_cabang" class="inst-select">
                    <option value="FTII">Cabang FTII</option>
                    <option value="FEB">Cabang FEB</option>
                    <option value="FKIP">Cabang FKIP</option>
                    <option value="FFS">Cabang FFS</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="inst-label">Hari Bertugas</label>
                    <select name="hari_piket" class="inst-select">
                        <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hr): ?>
                            <option value="<?= $hr ?>"><?= $hr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="inst-label">Giliran (Shift)</label>
                    <select name="shift_jaga" class="inst-select">
                        <option value="Pagi">Pagi (08.00–12.00)</option>
                        <option value="Siang">Siang (13.00–16.30)</option>
                    </select>
                </div>
            </div>
            <div class="pt-1">
                <button type="submit" class="inst-btn inst-btn-primary w-full">
                    Tetapkan Jadwal Tugas
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-8 inst-panel inst-panel-accent overflow-hidden">
        <div class="inst-panel-header">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Daftar Jadwal Piket Layanan Cabang</h3>
            <p class="text-xs text-slate-500">Distribusi petugas layanan sirkulasi pada masing-masing fakultas</p>
        </div>
        <div class="overflow-x-auto">
            <table class="inst-table">
                <thead>
                    <tr>
                        <th>ID Petugas</th>
                        <th>Nama Pustakawan</th>
                        <th>Cabang</th>
                        <th>Hari</th>
                        <th>Shift Layanan</th>
                        <th class="text-right">Kelola</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jadwalRows as $jd): ?>
                        <tr>
                            <td class="font-mono-code font-bold text-[#0b2545]"><?= e($jd['id_petugas']) ?></td>
                            <td class="font-semibold text-slate-900"><?= e($jd['nama_petugas']) ?></td>
                            <td><span class="inst-badge inst-badge-navy"><?= e($jd['kd_cabang']) ?></span></td>
                            <td><?= e($jd['hari_piket']) ?></td>
                            <td><?= e($jd['shift_jaga']) ?></td>
                            <td class="text-right">
                                <form method="post" class="inline" onsubmit="return confirm('Hapus penugasan piket ini?');">
                                    <input type="hidden" name="action" value="delete_jadwal">
                                    <input type="hidden" name="id_petugas" value="<?= e($jd['id_petugas']) ?>">
                                    <input type="hidden" name="kd_cabang" value="<?= e($jd['kd_cabang']) ?>">
                                    <input type="hidden" name="hari_piket" value="<?= e($jd['hari_piket']) ?>">
                                    <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
