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
        if ($action === 'add_buku') {
            $stmt = $pdo->prepare('INSERT INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                strtoupper(trim($_POST['kd_buku'])),
                trim($_POST['isbn']),
                trim($_POST['judul']),
                trim($_POST['penulis']),
                strtoupper(trim($_POST['kd_kategori'])),
                trim($_POST['penerbit']),
                (int) $_POST['tahun_terbit'],
            ]);
            setFlash('success', 'Entri bibliografi buku baru berhasil didaftarkan ke katalog induk.');
        } elseif ($action === 'edit_buku') {
            $stmt = $pdo->prepare('UPDATE buku SET isbn = ?, judul = ?, penulis = ?, kd_kategori = ?, penerbit = ?, tahun_terbit = ? WHERE kd_buku = ?');
            $stmt->execute([
                trim($_POST['isbn']),
                trim($_POST['judul']),
                trim($_POST['penulis']),
                strtoupper(trim($_POST['kd_kategori'])),
                trim($_POST['penerbit']),
                (int) $_POST['tahun_terbit'],
                trim($_POST['kd_buku']),
            ]);
            setFlash('success', 'Data bibliografi ' . $_POST['kd_buku'] . ' berhasil diperbarui.');
        } elseif ($action === 'delete_buku') {
            $stmt = $pdo->prepare('DELETE FROM buku WHERE kd_buku = ?');
            $stmt->execute([$_POST['kd_buku']]);
            setFlash('success', 'Entri buku ' . $_POST['kd_buku'] . ' berhasil dihapus dari katalog.');
        } elseif ($action === 'add_eksemplar') {
            $stmt = $pdo->prepare('INSERT INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                strtoupper(trim($_POST['no_inventaris'])),
                trim($_POST['kd_buku']),
                strtoupper(trim($_POST['kd_cabang'])),
                $_POST['status_eksemplar'],
                strtoupper(trim($_POST['lokasi_rak'])),
                $_POST['tgl_pengadaan'],
            ]);
            setFlash('success', 'Nomor inventaris eksemplar ' . $_POST['no_inventaris'] . ' berhasil diregistrasi.');
        } elseif ($action === 'update_eksemplar') {
            $stmt = $pdo->prepare('UPDATE eksemplar SET kd_cabang = ?, status_eksemplar = ?, lokasi_rak = ? WHERE no_inventaris = ?');
            $stmt->execute([
                strtoupper(trim($_POST['kd_cabang'])),
                $_POST['status_eksemplar'],
                strtoupper(trim($_POST['lokasi_rak'])),
                $_POST['no_inventaris'],
            ]);
            setFlash('success', 'Data penempatan eksemplar ' . $_POST['no_inventaris'] . ' berhasil diperbarui.');
        } elseif ($action === 'delete_eksemplar') {
            $stmt = $pdo->prepare('DELETE FROM eksemplar WHERE no_inventaris = ?');
            $stmt->execute([$_POST['no_inventaris']]);
            setFlash('success', 'Nomor inventaris ' . $_POST['no_inventaris'] . ' berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Operasi ditolak oleh aturan integritas referensial basis data: ' . $e->getMessage());
    }
    header('Location: ' . url('admin/buku/'));
    exit;
}

$q = trim($_GET['q'] ?? '');
$kat = trim($_GET['kategori'] ?? '');

$sqlBuku = "
    SELECT b.*,
           COUNT(e.no_inventaris) AS jml_eksemplar,
           SUM(CASE WHEN e.status_eksemplar = 'tersedia' THEN 1 ELSE 0 END) AS jml_tersedia
    FROM buku AS b
    LEFT JOIN eksemplar AS e ON b.kd_buku = e.kd_buku
    WHERE 1=1
";
$params = [];
if ($q !== '') {
    $sqlBuku .= ' AND (b.judul LIKE ? OR b.isbn LIKE ? OR b.penerbit LIKE ? OR b.penulis LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($kat !== '') {
    $sqlBuku .= ' AND b.kd_kategori = ?';
    $params[] = $kat;
}
$sqlBuku .= ' GROUP BY b.kd_buku ORDER BY b.kd_buku ASC';

$stmtBuku = $pdo->prepare($sqlBuku);
$stmtBuku->execute($params);
$daftarBuku = $stmtBuku->fetchAll();

$allBukuSelect = $pdo->query('SELECT kd_buku, judul FROM buku ORDER BY kd_buku ASC')->fetchAll();
$kategoriList = $pdo->query('SELECT DISTINCT kd_kategori FROM buku ORDER BY kd_kategori')->fetchAll(PDO::FETCH_COLUMN);

$daftarEksemplar = $pdo->query('
    SELECT e.*, b.judul
    FROM eksemplar AS e
    INNER JOIN buku AS b ON e.kd_buku = b.kd_buku
    ORDER BY e.no_inventaris ASC
')->fetchAll();

$editBuku = null;
if (isset($_GET['edit_buku'])) {
    $st = $pdo->prepare('SELECT * FROM buku WHERE kd_buku = ?');
    $st->execute([$_GET['edit_buku']]);
    $editBuku = $st->fetch();
}

$pageTitle = 'Katalog & Eksemplar';
$pageSubtitle = 'Pengelolaan daftar judul buku dan nomor inventaris eksemplar per cabang fakultas';
$activeNav = 'buku';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<!-- Formulir Pengolahan Bibliografi & Inventaris -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Formulir Entri Buku -->
    <div class="inst-panel inst-panel-accent">
        <div class="inst-panel-header flex items-center justify-between">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">
                <?= $editBuku ? 'Pembaruan Entri Bibliografi (' . e($editBuku['kd_buku']) . ')' : 'Pendaftaran Judul Monograf / Buku Baru' ?>
            </h3>
            <?php if ($editBuku): ?>
                <a href="<?= url('admin/buku/') ?>" class="text-xs font-semibold text-[#9b2c2c] hover:underline">Batalkan Perubahan</a>
            <?php endif; ?>
        </div>
        <form method="post" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <input type="hidden" name="action" value="<?= $editBuku ? 'edit_buku' : 'add_buku' ?>">
            <div>
                <label class="inst-label">Kode Buku</label>
                <input type="text" name="kd_buku" maxlength="10" required placeholder="BK009"
                       value="<?= e($editBuku['kd_buku'] ?? '') ?>" <?= $editBuku ? 'readonly' : '' ?>
                       class="inst-input font-mono-code uppercase">
            </div>
            <div>
                <label class="inst-label">Nomor ISBN</label>
                <input type="text" name="isbn" maxlength="20" required placeholder="978-602-0001-09-7"
                       value="<?= e($editBuku['isbn'] ?? '') ?>" class="inst-input font-mono-code">
            </div>
            <div class="sm:col-span-2">
                <label class="inst-label">Judul Utama Koleksi</label>
                <input type="text" name="judul" maxlength="150" required placeholder="Judul lengkap buku..."
                       value="<?= e($editBuku['judul'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Pengarang / Penulis</label>
                <input type="text" name="penulis" maxlength="100" required placeholder="Nama pengarang"
                       value="<?= e($editBuku['penulis'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Penerbit</label>
                <input type="text" name="penerbit" maxlength="100" required placeholder="Nama badan penerbit"
                       value="<?= e($editBuku['penerbit'] ?? '') ?>" class="inst-input">
            </div>
            <div>
                <label class="inst-label">Kode Klasifikasi Subjek</label>
                <input type="text" name="kd_kategori" maxlength="10" required placeholder="SBD / RPL / AI / JAR"
                       value="<?= e($editBuku['kd_kategori'] ?? 'SBD') ?>" class="inst-input uppercase font-mono-code">
            </div>
            <div>
                <label class="inst-label">Tahun Terbit</label>
                <input type="number" name="tahun_terbit" min="1950" max="2100" required
                       value="<?= e((string) ($editBuku['tahun_terbit'] ?? '2025')) ?>" class="inst-input">
            </div>
            <div class="sm:col-span-2 pt-1">
                <button type="submit" class="inst-btn inst-btn-primary">
                    <?= $editBuku ? 'Simpan Pembaruan Bibliografi' : 'Simpan ke Katalog Induk' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Formulir Registrasi Eksemplar -->
    <div class="inst-panel inst-panel-gold">
        <div class="inst-panel-header">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Registrasi Nomor Inventaris Eksemplar Fisik</h3>
        </div>
        <form method="post" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <input type="hidden" name="action" value="add_eksemplar">
            <div>
                <label class="inst-label">Nomor Inventaris</label>
                <input type="text" name="no_inventaris" maxlength="15" required placeholder="INV-FTII-015"
                       class="inst-input font-mono-code uppercase">
            </div>
            <div>
                <label class="inst-label">Cabang Ruang Baca</label>
                <select name="kd_cabang" class="inst-select">
                    <option value="FTII">FTII — Teknik &amp; Informatika</option>
                    <option value="FEB">FEB — Ekonomi &amp; Bisnis</option>
                    <option value="FKIP">FKIP — Keguruan &amp; Ilmu Pendidikan</option>
                    <option value="FFS">FFS — Farmasi &amp; Sains</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="inst-label">Judul Induk Bibliografi</label>
                <select name="kd_buku" required class="inst-select">
                    <?php foreach ($allBukuSelect as $b): ?>
                        <option value="<?= e($b['kd_buku']) ?>"><?= e($b['kd_buku']) ?> — <?= e($b['judul']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="inst-label">Nomor Rak / Lokasi Simpan</label>
                <input type="text" name="lokasi_rak" maxlength="20" required placeholder="RAK-A03"
                       class="inst-input font-mono-code uppercase">
            </div>
            <div>
                <label class="inst-label">Status Ketersediaan</label>
                <select name="status_eksemplar" class="inst-select">
                    <option value="tersedia">tersedia</option>
                    <option value="perbaikan">perbaikan</option>
                    <option value="dipinjam">dipinjam</option>
                    <option value="hilang">hilang</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="inst-label">Tanggal Pengadaan Koleksi</label>
                <input type="date" name="tgl_pengadaan" required value="<?= date('Y-m-d') ?>" class="inst-input">
            </div>
            <div class="sm:col-span-2 pt-1">
                <button type="submit" class="inst-btn inst-btn-primary">
                    Daftarkan Nomor Inventaris
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Katalog Induk Buku -->
<div class="inst-panel inst-panel-accent overflow-hidden">
    <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Daftar Katalog Induk Monograf</h3>
            <p class="text-xs text-slate-500">Menampilkan keseluruhan entri bibliografi beserta ketersediaan eksemplarnya</p>
        </div>
        <form method="get" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Kata kunci judul / pengarang / ISBN..."
                   class="inst-input w-56 py-1.5 text-xs">
            <select name="kategori" class="inst-select w-36 py-1.5 text-xs">
                <option value="">Semua Subjek</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= e($k) ?>" <?= $kat === $k ? 'selected' : '' ?>>Subjek <?= e($k) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="inst-btn inst-btn-primary text-xs py-1.5 px-3">Saring</button>
            <?php if ($q !== '' || $kat !== ''): ?>
                <a href="<?= url('admin/buku/') ?>" class="inst-btn inst-btn-outline text-xs py-1.5 px-3">Atur Ulang</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="inst-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>ISBN</th>
                    <th>Deskripsi Bibliografis</th>
                    <th>Subjek</th>
                    <th>Impresum (Penerbit &amp; Tahun)</th>
                    <th>Ketersediaan</th>
                    <th class="text-right">Kelola</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarBuku as $b): ?>
                    <tr>
                        <td class="font-mono-code font-bold text-[#0b2545]"><?= e($b['kd_buku']) ?></td>
                        <td class="font-mono-code text-xs text-slate-600 whitespace-nowrap"><?= e($b['isbn']) ?></td>
                        <td>
                            <div class="font-semibold text-slate-900"><?= e($b['judul']) ?></div>
                            <div class="text-xs text-slate-500">Pengarang: <?= e($b['penulis']) ?></div>
                        </td>
                        <td><span class="inst-badge inst-badge-navy"><?= e($b['kd_kategori']) ?></span></td>
                        <td class="text-slate-700"><?= e($b['penerbit']) ?>, <?= (int) $b['tahun_terbit'] ?></td>
                        <td class="whitespace-nowrap">
                            <?php if ((int) $b['jml_eksemplar'] === 0): ?>
                                <span class="inst-badge inst-badge-gray">Belum Ada Fisik</span>
                            <?php else: ?>
                                <span class="font-semibold text-[#1b5e3a]"><?= (int) $b['jml_tersedia'] ?> tersedia</span>
                                <span class="text-slate-500">/ <?= (int) $b['jml_eksemplar'] ?> eks.</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right whitespace-nowrap space-x-1">
                            <a href="<?= url('admin/buku/') ?>?edit_buku=<?= urlencode($b['kd_buku']) ?>" class="inst-btn inst-btn-outline text-xs py-1 px-2.5">Ubah</a>
                            <form method="post" class="inline" onsubmit="return confirm('Hapus judul buku <?= e($b['kd_buku']) ?> dari katalog?');">
                                <input type="hidden" name="action" value="delete_buku">
                                <input type="hidden" name="kd_buku" value="<?= e($b['kd_buku']) ?>">
                                <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Buku Inventaris Eksemplar -->
<div class="inst-panel inst-panel-accent overflow-hidden">
    <div class="inst-panel-header">
        <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Buku Induk Inventaris Eksemplar</h3>
        <p class="text-xs text-slate-500">Pembaruan penempatan rak dan status kondisi fisik per nomor inventaris</p>
    </div>
    <div class="overflow-x-auto">
        <table class="inst-table">
            <thead>
                <tr>
                    <th>No. Inventaris</th>
                    <th>Judul Buku</th>
                    <th>Cabang</th>
                    <th>Lokasi Rak</th>
                    <th>Status Koleksi</th>
                    <th>Tgl Pengadaan</th>
                    <th class="text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarEksemplar as $eks): ?>
                    <tr>
                        <form method="post">
                            <input type="hidden" name="action" value="update_eksemplar">
                            <input type="hidden" name="no_inventaris" value="<?= e($eks['no_inventaris']) ?>">
                            <td class="font-mono-code font-bold text-[#0b2545] whitespace-nowrap"><?= e($eks['no_inventaris']) ?></td>
                            <td>
                                <span class="font-mono-code text-xs text-slate-500"><?= e($eks['kd_buku']) ?></span> —
                                <span class="font-medium text-slate-900"><?= e($eks['judul']) ?></span>
                            </td>
                            <td>
                                <input type="text" name="kd_cabang" value="<?= e($eks['kd_cabang']) ?>" maxlength="10"
                                       class="inst-input w-20 py-1 px-2 text-xs uppercase font-mono-code">
                            </td>
                            <td>
                                <input type="text" name="lokasi_rak" value="<?= e($eks['lokasi_rak']) ?>" maxlength="20"
                                       class="inst-input w-36 py-1 px-2 text-xs uppercase font-mono-code">
                            </td>
                            <td>
                                <select name="status_eksemplar" class="inst-select w-32 py-1 px-2 text-xs">
                                    <?php foreach (['tersedia', 'dipinjam', 'perbaikan', 'hilang'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $eks['status_eksemplar'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="text-slate-600 whitespace-nowrap"><?= formatTanggal($eks['tgl_pengadaan']) ?></td>
                            <td class="text-right whitespace-nowrap space-x-1">
                                <button type="submit" class="inst-btn inst-btn-primary text-xs py-1 px-2.5">Simpan</button>
                        </form>
                        <form method="post" class="inline" onsubmit="return confirm('Hapus nomor inventaris <?= e($eks['no_inventaris']) ?>?');">
                            <input type="hidden" name="action" value="delete_eksemplar">
                            <input type="hidden" name="no_inventaris" value="<?= e($eks['no_inventaris']) ?>">
                            <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">Hapus</button>
                        </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
