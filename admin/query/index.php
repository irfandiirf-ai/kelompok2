<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireLogin();

$pdo = getDb();
if (!$pdo) {
    header('Location: ' . url('login/'));
    exit;
}

$queries = [
    'S3' => [
        'kode'    => 'Butir Q4 · Bukti S3',
        'judul'   => 'Rekapitulasi Jumlah Baris Seluruh Tabel Hasil Pengisian Data',
        'fitur'   => 'COUNT(*) & UNION ALL',
        'sql'     => "SELECT 'tarif_denda' AS nama_tabel, COUNT(*) AS jumlah_baris FROM tarif_denda
UNION ALL SELECT 'anggota', COUNT(*) FROM anggota
UNION ALL SELECT 'buku', COUNT(*) FROM buku
UNION ALL SELECT 'eksemplar', COUNT(*) FROM eksemplar
UNION ALL SELECT 'petugas', COUNT(*) FROM petugas
UNION ALL SELECT 'jadwal_piket_cabang', COUNT(*) FROM jadwal_piket_cabang
UNION ALL SELECT 'peminjaman', COUNT(*) FROM peminjaman
UNION ALL SELECT 'detail_pinjam', COUNT(*) FROM detail_pinjam;",
    ],
    'Q7' => [
        'kode'    => 'Butir Q7 · Bukti S6',
        'judul'   => 'Seleksi Kondisi Majemuk (AND / OR) dan Operator Relasional (>=)',
        'fitur'   => 'WHERE, OR, AND, >=, ORDER BY',
        'sql'     => "SELECT kd_buku, isbn, judul, kd_kategori, penerbit, tahun_terbit
FROM buku
WHERE (kd_kategori = 'SBD' OR kd_kategori = 'AI')
  AND tahun_terbit >= 2022
ORDER BY tahun_terbit DESC;",
    ],
    'Q8a' => [
        'kode'    => 'Butir Q8a · Bukti S6',
        'judul'   => 'Penyaringan Rentang Tanggal Transaksi Menggunakan BETWEEN',
        'fitur'   => 'BETWEEN ... AND ...',
        'sql'     => "SELECT id_pinjam, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status_pinjam
FROM peminjaman
WHERE tgl_pinjam BETWEEN '2026-11-01' AND '2026-11-30'
ORDER BY tgl_pinjam ASC;",
    ],
    'Q8b' => [
        'kode'    => 'Butir Q8b · Bukti S6',
        'judul'   => 'Penyaringan Himpunan Subjek Buku Menggunakan Operator IN',
        'fitur'   => 'IN (3 Nilai Kategori)',
        'sql'     => "SELECT kd_buku, judul, kd_kategori, penerbit, tahun_terbit
FROM buku
WHERE kd_kategori IN ('SBD', 'JAR', 'RPL')
ORDER BY kd_kategori, judul;",
    ],
    'Q9a' => [
        'kode'    => 'Butir Q9a · Bukti S6',
        'judul'   => 'Pencarian Pola Nama Pemustaka dengan Wildcard Awalan (LIKE)',
        'fitur'   => "LIKE 'N%'",
        'sql'     => "SELECT id_anggota, nama_anggota, jenis_anggota, kd_fakultas
FROM anggota
WHERE nama_anggota LIKE 'N%';",
    ],
    'Q9b' => [
        'kode'    => 'Butir Q9b · Bukti S6',
        'judul'   => 'Pengecualian Pola Nama Penerbit Menggunakan NOT LIKE',
        'fitur'   => "NOT LIKE '%Bandung%'",
        'sql'     => "SELECT kd_buku, judul, penerbit, tahun_terbit
FROM buku
WHERE penerbit NOT LIKE '%Bandung%';",
    ],
    'Q10' => [
        'kode'    => 'Butir Q10 · Bukti S7',
        'judul'   => 'Pengelompokan Data (GROUP BY), Lima Fungsi Agregat, dan Klausa HAVING',
        'fitur'   => 'COUNT, SUM, AVG, MAX, MIN, HAVING',
        'sql'     => "SELECT
    p.id_anggota,
    a.nama_anggota,
    COUNT(dp.no_inventaris) AS total_eksemplar_dipinjam,
    SUM(dp.denda)           AS total_denda,
    ROUND(AVG(dp.denda), 2) AS rata_rata_denda,
    MAX(dp.denda)           AS denda_tertinggi,
    MIN(dp.denda)           AS denda_terendah
FROM peminjaman AS p
INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
GROUP BY p.id_anggota, a.nama_anggota
HAVING COUNT(dp.no_inventaris) >= 2
ORDER BY total_denda DESC;",
    ],
    'Q11a' => [
        'kode'    => 'Butir Q11a · Bukti S8',
        'judul'   => 'Pemenggalan Kode Nomor Inventaris dengan Fungsi LEFT, MID, dan RIGHT',
        'fitur'   => 'LEFT(), MID(), RIGHT()',
        'sql'     => "SELECT
    no_inventaris,
    LEFT(no_inventaris, 3)   AS prefix_jenis,
    MID(no_inventaris, 5, 4) AS kode_unit,
    RIGHT(no_inventaris, 3)  AS nomor_urut,
    lokasi_rak
FROM eksemplar;",
    ],
    'Q11b' => [
        'kode'    => 'Butir Q11b · Bukti S8',
        'judul'   => 'Penggabungan Teks (CONCAT) dan Perhitungan Usia Keanggotaan (CURRENT_DATE)',
        'fitur'   => 'CONCAT(), CURRENT_DATE(), DATEDIFF()',
        'sql'     => "SELECT
    id_anggota,
    CONCAT(nama_anggota, ' (', UPPER(jenis_anggota), ' - ', kd_fakultas, ')') AS identitas_lengkap,
    tgl_daftar,
    CURRENT_DATE() AS tanggal_hari_ini,
    DATEDIFF(CURRENT_DATE(), tgl_daftar) AS lama_keanggotaan_hari
FROM anggota;",
    ],
    'Q12' => [
        'kode'    => 'Butir Q12 · Bukti S8',
        'judul'   => 'Klasifikasi Tingkat Denda Menggunakan Ekspresi Kondisional CASE',
        'fitur'   => 'CASE ... WHEN ... END AS',
        'sql'     => "SELECT
    id_pinjam,
    no_inventaris,
    tgl_kembali,
    denda,
    CASE
        WHEN denda = 0 THEN 'Bebas Denda'
        WHEN denda > 0 AND denda <= 10000 THEN 'Denda Ringan'
        WHEN denda > 10000 AND denda <= 50000 THEN 'Denda Sedang'
        ELSE 'Denda Berat'
    END AS kategori_denda
FROM detail_pinjam
ORDER BY denda DESC;",
    ],
    'Q13' => [
        'kode'    => 'Butir Q13 · Bukti S9',
        'judul'   => 'Penggabungan Dua Tabel (INNER JOIN Transaksi Peminjaman dan Master Anggota)',
        'fitur'   => 'INNER JOIN 2 Tabel + Alias',
        'sql'     => "SELECT
    p.id_pinjam,
    a.id_anggota,
    a.nama_anggota,
    a.jenis_anggota,
    p.tgl_pinjam,
    p.tgl_jatuh_tempo,
    p.status_pinjam
FROM peminjaman AS p
INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
ORDER BY p.tgl_pinjam DESC;",
    ],
    'Q14' => [
        'kode'    => 'Butir Q14 · Bukti S9',
        'judul'   => 'Penggabungan Tiga Tabel Berelasi (Peminjaman, Detail Pinjam, dan Eksemplar)',
        'fitur'   => 'INNER JOIN 3 Tabel',
        'sql'     => "SELECT
    p.id_pinjam,
    p.tgl_pinjam,
    p.status_pinjam,
    dp.no_inventaris,
    dp.tgl_kembali,
    dp.denda,
    e.kd_buku,
    e.kd_cabang,
    e.lokasi_rak
FROM peminjaman AS p
INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
INNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris
ORDER BY p.id_pinjam ASC;",
    ],
    'Q15a' => [
        'kode'    => 'Butir Q15a · Bukti S10',
        'judul'   => 'Outer Join Kiri (LEFT JOIN Anggota terhadap Peminjaman — Memuat Nilai NULL)',
        'fitur'   => 'LEFT JOIN',
        'sql'     => "SELECT
    a.id_anggota,
    a.nama_anggota,
    a.kd_fakultas,
    p.id_pinjam,
    p.tgl_pinjam,
    p.status_pinjam
FROM anggota AS a
LEFT JOIN peminjaman AS p ON a.id_anggota = p.id_anggota
ORDER BY p.id_pinjam IS NULL DESC, a.id_anggota ASC;",
    ],
    'Q15b' => [
        'kode'    => 'Butir Q15b · Bukti S10',
        'judul'   => 'Outer Join Kanan (RIGHT JOIN Eksemplar terhadap Buku — Memuat Nilai NULL)',
        'fitur'   => 'RIGHT JOIN',
        'sql'     => "SELECT
    b.kd_buku,
    b.judul,
    b.kd_kategori,
    e.no_inventaris,
    e.status_eksemplar,
    e.lokasi_rak
FROM eksemplar AS e
RIGHT JOIN buku AS b ON e.kd_buku = b.kd_buku
ORDER BY e.no_inventaris IS NULL DESC, b.kd_buku ASC;",
    ],
    'Q16' => [
        'kode'    => 'Butir Q16 · Bukti S10',
        'judul'   => 'Penggabungan Tabel Mandiri (SELF JOIN Hierarki Perekomendasi Anggota)',
        'fitur'   => 'SELF JOIN',
        'sql'     => "SELECT
    a.id_anggota    AS id_anggota_baru,
    a.nama_anggota  AS nama_anggota_baru,
    a.jenis_anggota AS kategori_anggota,
    r.id_anggota    AS id_perekomendasi,
    r.nama_anggota  AS nama_perekomendasi,
    r.jenis_anggota AS kategori_perekomendasi
FROM anggota AS a
LEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota
ORDER BY r.nama_anggota IS NULL ASC, a.id_anggota ASC;",
    ],
    'Q17a' => [
        'kode'    => 'Butir Q17a · Bukti S11',
        'judul'   => 'Subquery dengan Predikat IN (Daftar Judul yang Memiliki Eksemplar Dipinjam)',
        'fitur'   => 'Subquery IN',
        'sql'     => "SELECT kd_buku, isbn, judul, kd_kategori
FROM buku
WHERE kd_buku IN (
    SELECT kd_buku
    FROM eksemplar
    WHERE status_eksemplar = 'dipinjam'
);",
    ],
    'Q17b' => [
        'kode'    => 'Butir Q17b · Bukti S11',
        'judul'   => 'Subquery dengan Predikat NOT EXISTS (Pemustaka Tanpa Riwayat Pinjam)',
        'fitur'   => 'Subquery NOT EXISTS',
        'sql'     => "SELECT a.id_anggota, a.nama_anggota, a.jenis_anggota, a.kd_fakultas
FROM anggota AS a
WHERE NOT EXISTS (
    SELECT 1
    FROM peminjaman AS p
    WHERE p.id_anggota = a.id_anggota
);",
    ],
    'Q18' => [
        'kode'    => 'Butir Q18 · Bukti S12',
        'judul'   => 'Pembacaan Objek VIEW vw_rekap_peminjaman (Versi CREATE OR REPLACE VIEW)',
        'fitur'   => 'VIEW 5 Tabel',
        'sql'     => "SELECT * FROM vw_rekap_peminjaman ORDER BY id_pinjam DESC;",
    ],
    'Q19' => [
        'kode'    => 'Butir Q19 · Bukti S12',
        'judul'   => 'Pemeriksaan Isi Tabel Arsip Hasil Trigger AFTER DELETE',
        'fitur'   => 'TRIGGER AFTER DELETE',
        'sql'     => "SELECT * FROM arsip_detail_pinjam ORDER BY id_arsip DESC;",
    ],
];

$selectedKey = $_GET['qkey'] ?? 'Q10';
if (!isset($queries[$selectedKey])) {
    $selectedKey = 'Q10';
}
$activeQuery = $queries[$selectedKey];

$queryResult = [];
$queryError = null;
try {
    $st = $pdo->query($activeQuery['sql']);
    $queryResult = $st->fetchAll();
} catch (PDOException $e) {
    $queryError = $e->getMessage();
}

$pageTitle = 'Verifikasi Query SQL (Q1–Q20)';
$pageSubtitle = 'Pengujian langsung perintah SQL praktikum beserta skenario konkurensi dan hak akses';
$activeNav = 'praktikum';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Daftar Butir Query -->
    <div class="lg:col-span-3 inst-panel overflow-hidden">
        <div class="inst-panel-header">
            <h3 class="text-sm font-bold text-slate-900">Daftar Butir Query</h3>
            <p class="text-xs text-slate-500 mt-0.5">Bagian 8 Panduan Praktikum</p>
        </div>
        <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto text-xs">
            <?php foreach ($queries as $key => $item): ?>
                <a href="<?= url('admin/query/') ?>?qkey=<?= urlencode($key) ?>"
                   class="block px-4 py-2.5 transition <?= $selectedKey === $key ? 'bg-blue-50/80 text-blue-700 font-semibold border-l-2 border-l-blue-600' : 'bg-white text-slate-700 hover:bg-slate-50' ?>">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-code font-bold"><?= e($key) ?></span>
                        <span class="text-[11px] <?= $selectedKey === $key ? 'text-blue-600' : 'text-slate-400' ?>"><?= e($item['fitur']) ?></span>
                    </div>
                    <div class="truncate mt-0.5 <?= $selectedKey === $key ? 'text-blue-900/80' : 'text-slate-500' ?>">
                        <?= e($item['judul']) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Lembar Kode SQL & Hasil Tabel -->
    <div class="lg:col-span-9 space-y-6">
        <div class="inst-panel overflow-hidden">
            <div class="inst-panel-header flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-semibold text-blue-600"><?= e($activeQuery['kode']) ?> &middot; <?= e($activeQuery['fitur']) ?></div>
                    <h3 class="text-sm font-bold text-slate-900 mt-0.5"><?= e($activeQuery['judul']) ?></h3>
                </div>
                <span class="inst-badge inst-badge-navy"><?= count($queryResult) ?> baris</span>
            </div>

            <div class="p-4 bg-slate-50 border-b border-slate-200">
                <pre class="font-mono-code text-xs text-slate-800 bg-white border border-slate-200 rounded-lg p-3.5 overflow-x-auto leading-relaxed"><?= e($activeQuery['sql']) ?></pre>
            </div>

            <!-- Tabel Keluaran MySQL -->
            <div class="overflow-x-auto">
                <?php if ($queryError): ?>
                    <div class="p-4 text-xs text-[#822020] bg-[#fdf0f0]"><?= e($queryError) ?></div>
                <?php elseif (empty($queryResult)): ?>
                    <div class="p-6 text-center text-xs text-slate-500 italic">Perintah selesai dijalankan (0 baris dikembalikan).</div>
                <?php else: ?>
                    <table class="inst-table">
                        <thead>
                            <tr>
                                <?php foreach (array_keys($queryResult[0]) as $colName): ?>
                                    <th class="font-mono-code"><?= e($colName) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($queryResult as $row): ?>
                                <tr>
                                    <?php foreach ($row as $val): ?>
                                        <td>
                                            <?php if ($val === null): ?>
                                                <span class="inst-badge inst-badge-amber font-mono-code">NULL</span>
                                            <?php else: ?>
                                                <?= e((string) $val) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Prosedur Pengujian Dua Sesi: Konkurensi & Hak Akses DCL -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="inst-panel p-5 space-y-3">
                <div class="border-b border-slate-100 pb-2.5">
                    <div class="text-xs font-semibold text-blue-600">Bab 6 Laporan &middot; Fokus Konkurensi</div>
                    <h3 class="text-sm font-bold text-slate-900 mt-0.5">Uji Dua Sesi: Uncommitted Update</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Prosedur pengujian pada dua terminal klien MySQL ketika dua petugas memproses nomor inventaris <code class="font-mono-code">INV-FTII-001</code> secara bersamaan sebelum transaksi pertama di-<em>commit</em>:
                </p>
                <pre class="font-mono-code text-[11px] bg-slate-50 border border-slate-200 rounded-lg p-3 overflow-x-auto text-slate-800 leading-relaxed">-- [Sesi Klien 1]
USE praktikum_sbd_kel2;
START TRANSACTION;
UPDATE eksemplar SET status_eksemplar = 'dipinjam'
WHERE no_inventaris = 'INV-FTII-001';
-- (Tahan sebelum COMMIT)

-- [Sesi Klien 2]
USE praktikum_sbd_kel2;
SET SESSION TRANSACTION ISOLATION LEVEL READ UNCOMMITTED;
START TRANSACTION;
SELECT no_inventaris, status_eksemplar
FROM eksemplar WHERE no_inventaris = 'INV-FTII-001';
-- Terbaca 'dipinjam' (Uncommitted Update)
COMMIT;

-- [Sesi Klien 1] Membatalkan perubahan:
ROLLBACK;</pre>
            </div>

            <div class="inst-panel p-5 space-y-3">
                <div class="border-b border-slate-100 pb-2.5">
                    <div class="text-xs font-semibold text-blue-600">Butir Q20 &middot; Bukti S13</div>
                    <h3 class="text-sm font-bold text-slate-900 mt-0.5">Pengelolaan Hak Akses Pengguna (DCL)</h3>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pemberian dan pencabutan wewenang baca terbatas pada pengguna <code class="font-mono-code">'pustakawan_kel2'@'localhost'</code>:
                </p>
                <pre class="font-mono-code text-[11px] bg-slate-50 border border-slate-200 rounded-lg p-3 overflow-x-auto text-slate-800 leading-relaxed">-- [Koneksi root]
CREATE USER 'pustakawan_kel2'@'localhost'
  IDENTIFIED BY 'PerpusKel2_2026!';
GRANT SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman
  TO 'pustakawan_kel2'@'localhost';

-- [Koneksi pustakawan_kel2]
SELECT * FROM vw_rekap_peminjaman LIMIT 5; -- Berhasil
SELECT * FROM anggota;                     -- Ditolak

-- [Koneksi root: Pencabutan Hak]
REVOKE SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman
  FROM 'pustakawan_kel2'@'localhost';

-- [Koneksi pustakawan_kel2]
SELECT * FROM vw_rekap_peminjaman LIMIT 5;
-- ERROR 1142 (42000): SELECT command denied</pre>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
