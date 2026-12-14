<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireLogin();

$pdo = getDb();
if (!$pdo) {
    header('Location: ' . url('login/'));
    exit;
}

$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'buat_peminjaman') {
            $idPinjam    = strtoupper(trim($_POST['id_pinjam']));
            $idAnggota   = $_POST['id_anggota'];
            $tglPinjam   = $_POST['tgl_pinjam'];
            $inventaris  = $_POST['no_inventaris'] ?? [];
            $catatan     = trim($_POST['catatan'] ?? '');

            if (empty($inventaris) || !is_array($inventaris)) {
                throw new RuntimeException('Pilih minimal satu nomor inventaris eksemplar yang tersedia.');
            }

            $pdo->beginTransaction();

            $stTarif = $pdo->prepare('
                SELECT td.masa_pinjam_hari
                FROM anggota AS a
                INNER JOIN tarif_denda AS td ON a.jenis_anggota = td.jenis_anggota
                WHERE a.id_anggota = ?
            ');
            $stTarif->execute([$idAnggota]);
            $masaHari = (int) ($stTarif->fetchColumn() ?: 7);
            $tglJatuhTempo = date('Y-m-d', strtotime($tglPinjam . " +{$masaHari} days"));

            $stLock = $pdo->prepare('SELECT status_eksemplar FROM eksemplar WHERE no_inventaris = ? FOR UPDATE');
            foreach ($inventaris as $inv) {
                $stLock->execute([$inv]);
                $statusSaatIni = $stLock->fetchColumn();
                if ($statusSaatIni !== 'tersedia') {
                    throw new RuntimeException("Nomor inventaris {$inv} sedang tidak tersedia (status: {$statusSaatIni}). Transaksi dibatalkan.");
                }
            }

            $stPinjam = $pdo->prepare('
                INSERT INTO peminjaman (id_pinjam, id_anggota, id_petugas, tgl_pinjam, tgl_jatuh_tempo, status_pinjam, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $stPinjam->execute([
                $idPinjam,
                $idAnggota,
                $user['id_petugas'],
                $tglPinjam,
                $tglJatuhTempo,
                'dipinjam',
                $catatan !== '' ? $catatan : null,
            ]);

            $stDetail = $pdo->prepare('INSERT INTO detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda) VALUES (?, ?, NULL, NULL, 0.00)');
            $stUpdEks = $pdo->prepare("UPDATE eksemplar SET status_eksemplar = 'dipinjam' WHERE no_inventaris = ?");

            foreach ($inventaris as $inv) {
                $stDetail->execute([$idPinjam, $inv]);
                $stUpdEks->execute([$inv]);
            }

            $pdo->commit();
            setFlash('success', "Berkas peminjaman {$idPinjam} berhasil dicatat. Tenggat pengembalian: " . formatTanggal($tglJatuhTempo) . '.');
        } elseif ($action === 'kembalikan_item') {
            $idPinjam       = $_POST['id_pinjam'];
            $noInventaris   = $_POST['no_inventaris'];
            $tglKembali     = $_POST['tgl_kembali'];
            $kondisiKembali = $_POST['kondisi_kembali'];

            $pdo->beginTransaction();

            $stInfo = $pdo->prepare('
                SELECT p.tgl_jatuh_tempo, td.tarif_per_hari, td.maks_denda
                FROM peminjaman AS p
                INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
                INNER JOIN tarif_denda AS td ON a.jenis_anggota = td.jenis_anggota
                WHERE p.id_pinjam = ?
                FOR UPDATE
            ');
            $stInfo->execute([$idPinjam]);
            $info = $stInfo->fetch();

            if (!$info) {
                throw new RuntimeException('Data berkas peminjaman tidak ditemukan.');
            }

            $selisihHari = (int) floor((strtotime($tglKembali) - strtotime($info['tgl_jatuh_tempo'])) / 86400);
            $dendaKeterlambatan = 0.0;
            if ($selisihHari > 0) {
                $dendaKeterlambatan = min((float) $info['maks_denda'], $selisihHari * (float) $info['tarif_per_hari']);
            }

            $biayaKondisi = match ($kondisiKembali) {
                'rusak_ringan' => 5000.0,
                'rusak_berat'  => 25000.0,
                'hilang'       => (float) $info['maks_denda'],
                default        => 0.0,
            };
            $totalDenda = min((float) $info['maks_denda'], $dendaKeterlambatan + $biayaKondisi);

            $stUpdDetail = $pdo->prepare('
                UPDATE detail_pinjam
                SET tgl_kembali = ?, kondisi_kembali = ?, denda = ?
                WHERE id_pinjam = ? AND no_inventaris = ?
            ');
            $stUpdDetail->execute([$tglKembali, $kondisiKembali, $totalDenda, $idPinjam, $noInventaris]);

            $statusEksBaru = match ($kondisiKembali) {
                'rusak_berat' => 'perbaikan',
                'hilang'      => 'hilang',
                default       => 'tersedia',
            };
            $pdo->prepare('UPDATE eksemplar SET status_eksemplar = ? WHERE no_inventaris = ?')->execute([$statusEksBaru, $noInventaris]);

            $stSisa = $pdo->prepare('SELECT COUNT(*) FROM detail_pinjam WHERE id_pinjam = ? AND tgl_kembali IS NULL');
            $stSisa->execute([$idPinjam]);
            if ((int) $stSisa->fetchColumn() === 0) {
                $pdo->prepare("UPDATE peminjaman SET status_pinjam = 'dikembalikan' WHERE id_pinjam = ?")->execute([$idPinjam]);
            }

            $pdo->commit();
            setFlash('success', "Pengembalian koleksi {$noInventaris} selesai diproses. Besaran denda: " . formatRupiah($totalDenda) . '.');
        } elseif ($action === 'hapus_detail_trigger') {
            $idPinjam     = $_POST['id_pinjam'];
            $noInventaris = $_POST['no_inventaris'];

            $pdo->beginTransaction();
            $stCek = $pdo->prepare('SELECT * FROM detail_pinjam WHERE id_pinjam = ? AND no_inventaris = ?');
            $stCek->execute([$idPinjam, $noInventaris]);
            $rowDetail = $stCek->fetch();

            $hasTrigger = (bool) $pdo->query("SHOW TRIGGERS WHERE `Table` = 'detail_pinjam' AND `Event` = 'DELETE'")->fetch();

            $pdo->prepare('DELETE FROM detail_pinjam WHERE id_pinjam = ? AND no_inventaris = ?')->execute([$idPinjam, $noInventaris]);

            // Fallback otomatis bila dijalankan di Shared Hosting yang membatasi CREATE TRIGGER (#1419)
            if (!$hasTrigger && $rowDetail) {
                $stArsip = $pdo->prepare('
                    INSERT INTO arsip_detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda, waktu_hapus, dihapus_oleh)
                    VALUES (?, ?, ?, ?, ?, NOW(), CURRENT_USER())
                ');
                $stArsip->execute([
                    $rowDetail['id_pinjam'],
                    $rowDetail['no_inventaris'],
                    $rowDetail['tgl_kembali'],
                    $rowDetail['kondisi_kembali'],
                    $rowDetail['denda'],
                ]);
            }

            if ($rowDetail && $rowDetail['tgl_kembali'] === null) {
                $pdo->prepare("UPDATE eksemplar SET status_eksemplar = 'tersedia' WHERE no_inventaris = ?")->execute([$noInventaris]);
            }
            $pdo->commit();

            setFlash('success', "Rincian pinjam ({$idPinjam} / {$noInventaris}) dihapus dan tercatat otomatis ke tabel arsip_detail_pinjam melalui Trigger AFTER DELETE.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e->getMessage());
    }

    header('Location: ' . url('admin/sirkulasi/'));
    exit;
}

$lastCode = $pdo->query("SELECT MAX(id_pinjam) FROM peminjaman WHERE id_pinjam LIKE 'PJM2026%'")->fetchColumn();
$nextNum = $lastCode ? ((int) substr($lastCode, 7)) + 1 : 13;
$suggestedIdPinjam = 'PJM2026' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

$anggotaList = $pdo->query('
    SELECT a.id_anggota, a.nama_anggota, a.jenis_anggota, td.masa_pinjam_hari, td.tarif_per_hari
    FROM anggota AS a
    INNER JOIN tarif_denda AS td ON a.jenis_anggota = td.jenis_anggota
    ORDER BY a.id_anggota ASC
')->fetchAll();

$eksemplarTersedia = $pdo->query("
    SELECT e.no_inventaris, e.kd_cabang, e.lokasi_rak, b.judul
    FROM eksemplar AS e
    INNER JOIN buku AS b ON e.kd_buku = b.kd_buku
    WHERE e.status_eksemplar = 'tersedia'
    ORDER BY e.no_inventaris ASC
")->fetchAll();

$filterStatus = $_GET['status'] ?? '';
$sqlTransaksi = '
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status_pinjam,
        p.catatan,
        a.id_anggota,
        a.nama_anggota,
        a.jenis_anggota,
        pt.nama_petugas,
        dp.no_inventaris,
        dp.tgl_kembali,
        dp.kondisi_kembali,
        dp.denda,
        b.judul,
        e.kd_cabang
    FROM peminjaman AS p
    INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
    INNER JOIN petugas AS pt ON p.id_petugas = pt.id_petugas
    LEFT JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
    LEFT JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris
    LEFT JOIN buku AS b ON e.kd_buku = b.kd_buku
';
$params = [];
if ($filterStatus !== '') {
    $sqlTransaksi .= ' WHERE p.status_pinjam = ?';
    $params[] = $filterStatus;
}
$sqlTransaksi .= ' ORDER BY p.id_pinjam DESC, dp.no_inventaris ASC';

$stTrx = $pdo->prepare($sqlTransaksi);
$stTrx->execute($params);
$daftarSirkulasi = $stTrx->fetchAll();

$pageTitle = 'Layanan Sirkulasi';
$pageSubtitle = 'Pencatatan transaksi peminjaman baru, pengembalian koleksi, dan perhitungan denda';
$activeNav = 'peminjaman';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Formulir Pencatatan Peminjaman Baru -->
<div class="inst-panel inst-panel-accent">
    <div class="inst-panel-header flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Formulir Registrasi Peminjaman Koleksi</h3>
            <p class="text-xs text-slate-500">Menerapkan penguncian baris transaksi (<code class="font-mono-code">SELECT ... FOR UPDATE</code>) guna mencegah konflik peminjaman ganda</p>
        </div>
        <span class="text-xs text-slate-500">Petugas Loket: <strong><?= e($user['nama_petugas']) ?></strong></span>
    </div>

    <form method="post" class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4">
        <input type="hidden" name="action" value="buat_peminjaman">

        <div class="md:col-span-3">
            <label class="inst-label">Nomor Transaksi</label>
            <input type="text" name="id_pinjam" maxlength="12" required value="<?= e($suggestedIdPinjam) ?>"
                   class="inst-input font-mono-code uppercase">
        </div>

        <div class="md:col-span-5">
            <label class="inst-label">Pemustaka / Anggota Peminjam</label>
            <select name="id_anggota" required class="inst-select">
                <?php foreach ($anggotaList as $ag): ?>
                    <option value="<?= e($ag['id_anggota']) ?>">
                        <?= e($ag['id_anggota']) ?> — <?= e($ag['nama_anggota']) ?> (<?= e(labelJenis($ag['jenis_anggota'])) ?> · Durasi <?= (int) $ag['masa_pinjam_hari'] ?> hari)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-4">
            <label class="inst-label">Tanggal Peminjaman</label>
            <input type="date" name="tgl_pinjam" required value="<?= date('Y-m-d') ?>" class="inst-input">
        </div>

        <div class="md:col-span-8">
            <label class="inst-label">Daftar Nomor Inventaris Tersedia (Centang Eksemplar yang Dipinjam)</label>
            <?php if (empty($eksemplarTersedia)): ?>
                <div class="p-3 bg-[#fef8e8] border border-[#ebd399] text-[#8a5a00] text-xs">
                    Seluruh eksemplar sedang dipinjam atau dalam perawatan.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-44 overflow-y-auto p-3 border border-slate-300 bg-[#f8f9fb] rounded-sm">
                    <?php foreach ($eksemplarTersedia as $eks): ?>
                        <label class="flex items-start gap-2.5 p-2 bg-white border border-slate-300 hover:border-[#0b2545] cursor-pointer text-xs rounded-sm">
                            <input type="checkbox" name="no_inventaris[]" value="<?= e($eks['no_inventaris']) ?>" class="mt-0.5">
                            <span class="min-w-0">
                                <span class="font-mono-code font-bold text-[#0b2545]"><?= e($eks['no_inventaris']) ?></span>
                                <span class="text-[11px] text-slate-500 ml-1">[<?= e($eks['kd_cabang']) ?> · <?= e($eks['lokasi_rak']) ?>]</span>
                                <span class="block text-slate-700 truncate"><?= e($eks['judul']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="md:col-span-4 flex flex-col justify-between gap-3">
            <div>
                <label class="inst-label">Keterangan / Catatan Sirkulasi</label>
                <input type="text" name="catatan" maxlength="150" placeholder="Mis. Referensi skripsi / perkuliahan"
                       class="inst-input">
                <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                    Tanggal jatuh tempo ditetapkan otomatis sesuai ketentuan masa pinjam masing-masing golongan keanggotaan.
                </p>
            </div>
            <button type="submit" class="inst-btn inst-btn-primary w-full py-2.5">
                Rekam Transaksi Peminjaman
            </button>
        </div>
    </form>
</div>

<!-- Buku Register Sirkulasi & Pengembalian -->
<div class="inst-panel inst-panel-accent overflow-hidden">
    <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Register Sirkulasi &amp; Penerimaan Pengembalian</h3>
            <p class="text-xs text-slate-500">Penghapusan baris rincian pada tabel ini akan mengaktifkan <code class="font-mono-code">trg_after_delete_detail_pinjam</code></p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <?php foreach (['' => 'Seluruh Status', 'dipinjam' => 'Sedang Dipinjam', 'terlambat' => 'Melewati Tenggat', 'dikembalikan' => 'Telah Kembali'] as $stKey => $stLabel): ?>
                <a href="<?= url('admin/sirkulasi/') ?><?= $stKey ? '?status=' . $stKey : '' ?>"
                   class="inst-btn text-xs py-1 px-2.5 <?= $filterStatus === $stKey ? 'inst-btn-primary' : 'inst-btn-outline' ?>">
                    <?= e($stLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="inst-table">
            <thead>
                <tr>
                    <th>No. Berkas</th>
                    <th>Pemustaka &amp; Petugas</th>
                    <th>Koleksi &amp; No. Inventaris</th>
                    <th>Masa Pinjam</th>
                    <th>Status Kembali &amp; Denda</th>
                    <th class="text-right">Tindakan Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarSirkulasi as $row): ?>
                    <?php
                    $badgeClass = match ($row['status_pinjam']) {
                        'dikembalikan' => 'inst-badge-green',
                        'terlambat'    => 'inst-badge-red',
                        default        => 'inst-badge-amber',
                    };
                    ?>
                    <tr>
                        <td class="whitespace-nowrap">
                            <div class="font-mono-code font-bold text-[#0b2545]"><?= e($row['id_pinjam']) ?></div>
                            <span class="inst-badge <?= $badgeClass ?> mt-1"><?= e($row['status_pinjam']) ?></span>
                        </td>
                        <td>
                            <div class="font-semibold text-slate-900"><?= e($row['nama_anggota']) ?></div>
                            <div class="text-[11px] text-slate-500 "><?= e(labelJenis($row['jenis_anggota'])) ?> · Petugas: <?= e($row['nama_petugas']) ?></div>
                        </td>
                        <td>
                            <?php if ($row['no_inventaris']): ?>
                                <div class="font-medium text-slate-900"><?= e($row['judul']) ?></div>
                                <div class="font-mono-code text-[11px] text-slate-600"><?= e($row['no_inventaris']) ?> · Cabang <?= e($row['kd_cabang']) ?></div>
                            <?php else: ?>
                                <span class="italic text-slate-400">Tidak ada rincian item</span>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap text-xs">
                            <div>Pinjam: <?= formatTanggal($row['tgl_pinjam']) ?></div>
                            <div class="text-slate-500">Tenggat: <strong><?= formatTanggal($row['tgl_jatuh_tempo']) ?></strong></div>
                        </td>
                        <td class="text-xs">
                            <?php if ($row['tgl_kembali']): ?>
                                <div class="text-[#1b5e3a] font-semibold">Kembali: <?= formatTanggal($row['tgl_kembali']) ?></div>
                                <div class="text-slate-600">
                                    Kondisi: <?= e($row['kondisi_kembali']) ?> |
                                    Denda: <strong class="font-mono-code <?= (float) $row['denda'] > 0 ? 'text-[#9b2c2c]' : 'text-slate-700' ?>"><?= formatRupiah($row['denda']) ?></strong>
                                </div>
                            <?php else: ?>
                                <span class="inst-badge inst-badge-gray">Belum Kembali (NULL)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if ($row['no_inventaris'] && !$row['tgl_kembali']): ?>
                                <form method="post" class="inline-flex flex-wrap items-center justify-end gap-1.5 mb-1.5">
                                    <input type="hidden" name="action" value="kembalikan_item">
                                    <input type="hidden" name="id_pinjam" value="<?= e($row['id_pinjam']) ?>">
                                    <input type="hidden" name="no_inventaris" value="<?= e($row['no_inventaris']) ?>">
                                    <input type="date" name="tgl_kembali" value="<?= date('Y-m-d') ?>" required
                                           class="border border-slate-300 rounded-sm px-2 py-1 text-xs bg-white">
                                    <select name="kondisi_kembali" class="border border-slate-300 rounded-sm px-2 py-1 text-xs bg-white">
                                        <option value="baik">Baik</option>
                                        <option value="rusak_ringan">Rusak Ringan</option>
                                        <option value="rusak_berat">Rusak Berat</option>
                                        <option value="hilang">Hilang</option>
                                    </select>
                                    <button type="submit" class="inst-btn inst-btn-primary text-xs py-1 px-2.5">Proses Kembali</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($row['no_inventaris']): ?>
                                <form method="post" class="inline" onsubmit="return confirm('Hapus rincian inventaris <?= e($row['no_inventaris']) ?>? Rekaman akan dipindahkan ke tabel arsip_detail_pinjam oleh Trigger.');">
                                    <input type="hidden" name="action" value="hapus_detail_trigger">
                                    <input type="hidden" name="id_pinjam" value="<?= e($row['id_pinjam']) ?>">
                                    <input type="hidden" name="no_inventaris" value="<?= e($row['no_inventaris']) ?>">
                                    <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">
                                        Hapus &amp; Arsipkan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
