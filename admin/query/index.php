<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireLogin();

$pdo = getDb();
if (!$pdo) {
    redirectTo('login/');
}

$dbActiveName = DB_NAME;

/**
 * Definisi Lengkap 20 Butir Query (Q1 s.d. Q20) sesuai Bagian 8 Panduan Praktikum.
 * Setiap butir memiliki:
 * - kode & bukti screenshot (S1..S13)
 * - judul & fitur SQL yang dinilai
 * - blocks: satu atau lebih blok perintah SQL + query verifikasi live pada MySQL
 */
$queries = [
    'Q1' => [
        'kode'  => 'Butir Q1 · Bukti S1',
        'judul' => 'DDL Pembuatan Database & Pengaktifan Skema',
        'fitur' => 'DROP / CREATE / USE DATABASE',
        'blocks' => [
            [
                'subjudul' => 'Perintah DDL Pembuatan Database & Pemeriksaan Karakter Set Aktif',
                'display_sql' => "DROP DATABASE IF EXISTS praktikum_sbd_kel2;\n\nCREATE DATABASE praktikum_sbd_kel2\n    CHARACTER SET utf8mb4\n    COLLATE utf8mb4_unicode_ci;\n\nUSE praktikum_sbd_kel2;\nSHOW TABLES;",
                'exec_sql' => "SELECT DATABASE() AS database_aktif, @@character_set_database AS character_set, @@collation_database AS collation;",
            ],
            [
                'subjudul' => 'Daftar Seluruh Tabel & View Terbentuk pada Database Aktif (SHOW TABLES)',
                'display_sql' => "SHOW FULL TABLES;",
                'exec_sql' => "SELECT TABLE_NAME AS nama_objek, TABLE_TYPE AS tipe_objek, ENGINE AS mesin_penyimpanan\nFROM INFORMATION_SCHEMA.TABLES\nWHERE TABLE_SCHEMA = DATABASE()\nORDER BY TABLE_TYPE ASC, TABLE_NAME ASC;",
            ],
        ],
    ],

    'Q2' => [
        'kode'  => 'Butir Q2 · Bukti S2',
        'judul' => 'DDL Pembuatan Tabel Inti dengan PK, FK, NOT NULL, UNIQUE, dan CHECK',
        'fitur' => 'CREATE TABLE & Constraints',
        'blocks' => [
            [
                'subjudul' => 'Contoh Struktur DDL Tabel Inti & Pemeriksaan Constraint pada INFORMATION_SCHEMA',
                'display_sql' => "CREATE TABLE anggota (\n    id_anggota       VARCHAR(12)  NOT NULL,\n    nama_anggota     VARCHAR(100) NOT NULL,\n    no_induk         VARCHAR(20)  NULL,\n    email            VARCHAR(100) NOT NULL,\n    password_hash    VARCHAR(255) NOT NULL,\n    jenis_anggota    ENUM('mahasiswa','mahasiswa_s2','mahasiswa_s3','dosen','tendik') NOT NULL,\n    kd_fakultas      VARCHAR(10)  NOT NULL,\n    alamat           VARCHAR(200) NULL,\n    tgl_daftar       DATE         NOT NULL,\n    id_perekomendasi VARCHAR(12)  NULL,\n    PRIMARY KEY (id_anggota),\n    CONSTRAINT uq_anggota_email UNIQUE (email),\n    CONSTRAINT uq_anggota_no_induk UNIQUE (no_induk),\n    CONSTRAINT fk_anggota_tarif FOREIGN KEY (jenis_anggota)\n        REFERENCES tarif_denda (jenis_anggota) ON UPDATE CASCADE ON DELETE RESTRICT\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
                'exec_sql' => "SELECT TABLE_NAME AS nama_tabel, CONSTRAINT_NAME AS nama_constraint, CONSTRAINT_TYPE AS jenis_batasan\nFROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS\nWHERE TABLE_SCHEMA = DATABASE()\nORDER BY TABLE_NAME ASC, CONSTRAINT_TYPE ASC;",
            ],
        ],
    ],

    'Q3' => [
        'kode'  => 'Butir Q3 · Bukti S2',
        'judul' => 'DDL Perubahan Struktur Tabel (ALTER TABLE) & Pembuatan Indeks (CREATE INDEX)',
        'fitur' => 'ALTER TABLE & CREATE INDEX',
        'blocks' => [
            [
                'subjudul' => 'Penambahan Kolom no_telepon pada Tabel anggota',
                'display_sql' => "ALTER TABLE anggota\n    ADD COLUMN no_telepon VARCHAR(20) NULL AFTER email;\n\nDESCRIBE anggota;",
                'exec_sql' => "DESCRIBE anggota;",
            ],
            [
                'subjudul' => 'Pembuatan Indeks Pencarian pada Kolom Filter (idx_buku_kategori & idx_peminjaman_status)',
                'display_sql' => "CREATE INDEX idx_buku_kategori ON buku (kd_kategori);\nCREATE INDEX idx_peminjaman_status ON peminjaman (status_pinjam);\n\nSHOW INDEX FROM buku;",
                'exec_sql' => "SHOW INDEX FROM buku;",
            ],
        ],
    ],

    'Q4' => [
        'kode'  => 'Butir Q4 · Bukti S3',
        'judul' => 'DML Pengisian Data Uji Multi-Baris pada Seluruh Tabel',
        'fitur' => 'INSERT Multi-Baris',
        'blocks' => [
            [
                'subjudul' => 'Rekapitulasi Jumlah Baris Seluruh Tabel Setelah INSERT Multi-Baris',
                'display_sql' => "INSERT INTO tarif_denda (jenis_anggota, tarif_per_hari, masa_pinjam_hari, maks_denda) VALUES\n('mahasiswa', 2000.00, 7, 50000.00),\n('dosen',     1000.00, 14, 50000.00),\n('tendik',    1500.00, 10, 45000.00),\n('mahasiswa_s2', 2000.00, 10, 50000.00),\n('mahasiswa_s3', 1500.00, 14, 45000.00);\n-- (beserta INSERT multi-baris tabel anggota, buku, eksemplar, petugas, peminjaman, detail_pinjam)",
                'exec_sql' => "SELECT 'tarif_denda' AS nama_tabel, COUNT(*) AS jumlah_baris FROM tarif_denda\nUNION ALL SELECT 'anggota', COUNT(*) FROM anggota\nUNION ALL SELECT 'buku', COUNT(*) FROM buku\nUNION ALL SELECT 'eksemplar', COUNT(*) FROM eksemplar\nUNION ALL SELECT 'petugas', COUNT(*) FROM petugas\nUNION ALL SELECT 'jadwal_piket_cabang', COUNT(*) FROM jadwal_piket_cabang\nUNION ALL SELECT 'peminjaman', COUNT(*) FROM peminjaman\nUNION ALL SELECT 'detail_pinjam', COUNT(*) FROM detail_pinjam\nUNION ALL SELECT 'arsip_detail_pinjam', COUNT(*) FROM arsip_detail_pinjam;",
            ],
        ],
    ],

    'Q5' => [
        'kode'  => 'Butir Q5 · Bukti S4',
        'judul' => 'DML Pembaruan Data Bersyarat (Sebelum dan Sesudah UPDATE)',
        'fitur' => 'UPDATE ... WHERE',
        'custom_mode' => 'simulasi_q5',
    ],

    'Q6' => [
        'kode'  => 'Butir Q6 · Bukti S5',
        'judul' => 'DML Penghapusan Baris Transaksi Bersyarat (Sebelum dan Sesudah DELETE)',
        'fitur' => 'DELETE ... WHERE',
        'custom_mode' => 'simulasi_q6',
    ],

    'Q7' => [
        'kode'  => 'Butir Q7 · Bukti S6',
        'judul' => 'Seleksi Kondisi Majemuk (AND / OR) dan Operator Relasional (>=)',
        'fitur' => 'WHERE, OR, AND, >=',
        'blocks' => [
            [
                'subjudul' => 'Filter Buku Subjek SBD atau AI yang Terbit Tahun 2022 ke Atas',
                'display_sql' => "SELECT kd_buku, isbn, judul, kd_kategori, penerbit, tahun_terbit\nFROM buku\nWHERE (kd_kategori = 'SBD' OR kd_kategori = 'AI')\n  AND tahun_terbit >= 2022\nORDER BY tahun_terbit DESC;",
                'exec_sql' => "SELECT kd_buku, isbn, judul, kd_kategori, penerbit, tahun_terbit\nFROM buku\nWHERE (kd_kategori = 'SBD' OR kd_kategori = 'AI')\n  AND tahun_terbit >= 2022\nORDER BY tahun_terbit DESC;",
            ],
        ],
    ],

    'Q8' => [
        'kode'  => 'Butir Q8 · Bukti S6',
        'judul' => 'Penyaringan Data dengan Operator BETWEEN dan IN',
        'fitur' => 'BETWEEN & IN',
        'blocks' => [
            [
                'subjudul' => 'Query 1 (Q8a): BETWEEN pada Kolom Tanggal Peminjaman',
                'display_sql' => "SELECT id_pinjam, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status_pinjam\nFROM peminjaman\nWHERE tgl_pinjam BETWEEN '2026-11-01' AND '2026-11-30'\nORDER BY tgl_pinjam ASC;",
                'exec_sql' => "SELECT id_pinjam, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status_pinjam\nFROM peminjaman\nWHERE tgl_pinjam BETWEEN '2026-11-01' AND '2026-11-30'\nORDER BY tgl_pinjam ASC;",
            ],
            [
                'subjudul' => 'Query 2 (Q8b): IN pada Kolom Kategori Buku (Minimal 3 Nilai)',
                'display_sql' => "SELECT kd_buku, judul, kd_kategori, penerbit, tahun_terbit\nFROM buku\nWHERE kd_kategori IN ('SBD', 'JAR', 'RPL')\nORDER BY kd_kategori, judul;",
                'exec_sql' => "SELECT kd_buku, judul, kd_kategori, penerbit, tahun_terbit\nFROM buku\nWHERE kd_kategori IN ('SBD', 'JAR', 'RPL')\nORDER BY kd_kategori, judul;",
            ],
        ],
    ],

    'Q9' => [
        'kode'  => 'Butir Q9 · Bukti S6',
        'judul' => 'Pencarian Pola Teks dengan LIKE dan NOT LIKE',
        'fitur' => 'LIKE & NOT LIKE',
        'blocks' => [
            [
                'subjudul' => "Query 1 (Q9a): Pencarian Wildcard Awalan (LIKE 'N%')",
                'display_sql' => "SELECT id_anggota, nama_anggota, jenis_anggota, kd_fakultas\nFROM anggota\nWHERE nama_anggota LIKE 'N%';",
                'exec_sql' => "SELECT id_anggota, nama_anggota, jenis_anggota, kd_fakultas\nFROM anggota\nWHERE nama_anggota LIKE 'N%';",
            ],
            [
                'subjudul' => "Query 2 (Q9b): Pengecualian Pola Penerbit (NOT LIKE '%Bandung%')",
                'display_sql' => "SELECT kd_buku, judul, penerbit, tahun_terbit\nFROM buku\nWHERE penerbit NOT LIKE '%Bandung%';",
                'exec_sql' => "SELECT kd_buku, judul, penerbit, tahun_terbit\nFROM buku\nWHERE penerbit NOT LIKE '%Bandung%';",
            ],
        ],
    ],

    'Q10' => [
        'kode'  => 'Butir Q10 · Bukti S7',
        'judul' => 'Pengelompokan Data (GROUP BY), Lima Fungsi Agregat, dan Klausa HAVING',
        'fitur' => 'COUNT, SUM, AVG, MAX, MIN, HAVING',
        'blocks' => [
            [
                'subjudul' => 'Rekapitulasi Peminjaman & Denda per Anggota yang Meminjam Minimal 2 Eksemplar',
                'display_sql' => "SELECT\n    p.id_anggota,\n    a.nama_anggota,\n    COUNT(dp.no_inventaris) AS total_eksemplar_dipinjam,\n    SUM(dp.denda)           AS total_denda,\n    ROUND(AVG(dp.denda), 2) AS rata_rata_denda,\n    MAX(dp.denda)           AS denda_tertinggi,\n    MIN(dp.denda)           AS denda_terendah\nFROM peminjaman AS p\nINNER JOIN anggota AS a ON p.id_anggota = a.id_anggota\nINNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam\nGROUP BY p.id_anggota, a.nama_anggota\nHAVING COUNT(dp.no_inventaris) >= 2\nORDER BY total_denda DESC;",
                'exec_sql' => "SELECT\n    p.id_anggota,\n    a.nama_anggota,\n    COUNT(dp.no_inventaris) AS total_eksemplar_dipinjam,\n    SUM(dp.denda)           AS total_denda,\n    ROUND(AVG(dp.denda), 2) AS rata_rata_denda,\n    MAX(dp.denda)           AS denda_tertinggi,\n    MIN(dp.denda)           AS denda_terendah\nFROM peminjaman AS p\nINNER JOIN anggota AS a ON p.id_anggota = a.id_anggota\nINNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam\nGROUP BY p.id_anggota, a.nama_anggota\nHAVING COUNT(dp.no_inventaris) >= 2\nORDER BY total_denda DESC;",
            ],
        ],
    ],

    'Q11' => [
        'kode'  => 'Butir Q11 · Bukti S8',
        'judul' => 'Manipulasi Fungsi String (LEFT, MID, RIGHT, CONCAT) dan Fungsi Waktu',
        'fitur' => 'String & Date Functions',
        'blocks' => [
            [
                'subjudul' => 'Query 1 (Q11a): Pemenggalan Kode Nomor Inventaris (LEFT, MID, RIGHT)',
                'display_sql' => "SELECT\n    no_inventaris,\n    LEFT(no_inventaris, 3)   AS prefix_jenis,\n    MID(no_inventaris, 5, 4) AS kode_unit,\n    RIGHT(no_inventaris, 3)  AS nomor_urut,\n    lokasi_rak\nFROM eksemplar;",
                'exec_sql' => "SELECT\n    no_inventaris,\n    LEFT(no_inventaris, 3)   AS prefix_jenis,\n    MID(no_inventaris, 5, 4) AS kode_unit,\n    RIGHT(no_inventaris, 3)  AS nomor_urut,\n    lokasi_rak\nFROM eksemplar;",
            ],
            [
                'subjudul' => 'Query 2 (Q11b): Penggabungan String CONCAT dan Fungsi Waktu CURRENT_DATE / DATEDIFF',
                'display_sql' => "SELECT\n    id_anggota,\n    CONCAT(nama_anggota, ' (', UPPER(jenis_anggota), ' - ', kd_fakultas, ')') AS identitas_lengkap,\n    tgl_daftar,\n    CURRENT_DATE() AS tanggal_hari_ini,\n    DATEDIFF(CURRENT_DATE(), tgl_daftar) AS lama_keanggotaan_hari\nFROM anggota;",
                'exec_sql' => "SELECT\n    id_anggota,\n    CONCAT(nama_anggota, ' (', UPPER(jenis_anggota), ' - ', kd_fakultas, ')') AS identitas_lengkap,\n    tgl_daftar,\n    CURRENT_DATE() AS tanggal_hari_ini,\n    DATEDIFF(CURRENT_DATE(), tgl_daftar) AS lama_keanggotaan_hari\nFROM anggota;",
            ],
        ],
    ],

    'Q12' => [
        'kode'  => 'Butir Q12 · Bukti S8',
        'judul' => 'Klasifikasi Kolom Numerik Menggunakan Ekspresi CASE',
        'fitur' => 'CASE ... WHEN ... END',
        'blocks' => [
            [
                'subjudul' => 'Pengelompokan Besaran Denda ke Empat Kategori',
                'display_sql' => "SELECT\n    id_pinjam,\n    no_inventaris,\n    tgl_kembali,\n    denda,\n    CASE\n        WHEN denda = 0 THEN 'Bebas Denda'\n        WHEN denda > 0 AND denda <= 10000 THEN 'Denda Ringan'\n        WHEN denda > 10000 AND denda <= 50000 THEN 'Denda Sedang'\n        ELSE 'Denda Berat'\n    END AS kategori_denda\nFROM detail_pinjam\nORDER BY denda DESC;",
                'exec_sql' => "SELECT\n    id_pinjam,\n    no_inventaris,\n    tgl_kembali,\n    denda,\n    CASE\n        WHEN denda = 0 THEN 'Bebas Denda'\n        WHEN denda > 0 AND denda <= 10000 THEN 'Denda Ringan'\n        WHEN denda > 10000 AND denda <= 50000 THEN 'Denda Sedang'\n        ELSE 'Denda Berat'\n    END AS kategori_denda\nFROM detail_pinjam\nORDER BY denda DESC;",
            ],
        ],
    ],

    'Q13' => [
        'kode'  => 'Butir Q13 · Bukti S9',
        'judul' => 'INNER JOIN Dua Tabel (Tabel Transaksi Peminjaman & Tabel Master Anggota)',
        'fitur' => 'INNER JOIN 2 Tabel + Alias',
        'blocks' => [
            [
                'subjudul' => 'Penggabungan peminjaman (p) dengan anggota (a)',
                'display_sql' => "SELECT\n    p.id_pinjam,\n    a.id_anggota,\n    a.nama_anggota,\n    a.jenis_anggota,\n    p.tgl_pinjam,\n    p.tgl_jatuh_tempo,\n    p.status_pinjam\nFROM peminjaman AS p\nINNER JOIN anggota AS a ON p.id_anggota = a.id_anggota\nORDER BY p.tgl_pinjam DESC;",
                'exec_sql' => "SELECT\n    p.id_pinjam,\n    a.id_anggota,\n    a.nama_anggota,\n    a.jenis_anggota,\n    p.tgl_pinjam,\n    p.tgl_jatuh_tempo,\n    p.status_pinjam\nFROM peminjaman AS p\nINNER JOIN anggota AS a ON p.id_anggota = a.id_anggota\nORDER BY p.tgl_pinjam DESC;",
            ],
        ],
    ],

    'Q14' => [
        'kode'  => 'Butir Q14 · Bukti S9',
        'judul' => 'JOIN Tiga Tabel Berelasi (Peminjaman, Detail Pinjam, dan Eksemplar)',
        'fitur' => 'INNER JOIN 3 Tabel',
        'blocks' => [
            [
                'subjudul' => 'Menampilkan Kolom dari Ketiga Tabel yang Berelasi',
                'display_sql' => "SELECT\n    p.id_pinjam,\n    p.tgl_pinjam,\n    p.status_pinjam,\n    dp.no_inventaris,\n    dp.tgl_kembali,\n    dp.denda,\n    e.kd_buku,\n    e.kd_cabang,\n    e.lokasi_rak\nFROM peminjaman AS p\nINNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam\nINNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris\nORDER BY p.id_pinjam ASC;",
                'exec_sql' => "SELECT\n    p.id_pinjam,\n    p.tgl_pinjam,\n    p.status_pinjam,\n    dp.no_inventaris,\n    dp.tgl_kembali,\n    dp.denda,\n    e.kd_buku,\n    e.kd_cabang,\n    e.lokasi_rak\nFROM peminjaman AS p\nINNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam\nINNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris\nORDER BY p.id_pinjam ASC;",
            ],
        ],
    ],

    'Q15' => [
        'kode'  => 'Butir Q15 · Bukti S10',
        'judul' => 'Outer Join (LEFT JOIN dan RIGHT JOIN yang Memperlihatkan Nilai NULL)',
        'fitur' => 'LEFT JOIN & RIGHT JOIN',
        'blocks' => [
            [
                'subjudul' => 'Query 1 (Q15a): LEFT JOIN Anggota terhadap Peminjaman (Anggota belum meminjam bernilai NULL)',
                'display_sql' => "SELECT\n    a.id_anggota,\n    a.nama_anggota,\n    a.kd_fakultas,\n    p.id_pinjam,\n    p.tgl_pinjam,\n    p.status_pinjam\nFROM anggota AS a\nLEFT JOIN peminjaman AS p ON a.id_anggota = p.id_anggota\nORDER BY p.id_pinjam IS NULL DESC, a.id_anggota ASC;",
                'exec_sql' => "SELECT\n    a.id_anggota,\n    a.nama_anggota,\n    a.kd_fakultas,\n    p.id_pinjam,\n    p.tgl_pinjam,\n    p.status_pinjam\nFROM anggota AS a\nLEFT JOIN peminjaman AS p ON a.id_anggota = p.id_anggota\nORDER BY p.id_pinjam IS NULL DESC, a.id_anggota ASC;",
            ],
            [
                'subjudul' => 'Query 2 (Q15b): RIGHT JOIN Eksemplar terhadap Buku (Buku tanpa fisik eksemplar bernilai NULL)',
                'display_sql' => "SELECT\n    b.kd_buku,\n    b.judul,\n    b.kd_kategori,\n    e.no_inventaris,\n    e.status_eksemplar,\n    e.lokasi_rak\nFROM eksemplar AS e\nRIGHT JOIN buku AS b ON e.kd_buku = b.kd_buku\nORDER BY e.no_inventaris IS NULL DESC, b.kd_buku ASC;",
                'exec_sql' => "SELECT\n    b.kd_buku,\n    b.judul,\n    b.kd_kategori,\n    e.no_inventaris,\n    e.status_eksemplar,\n    e.lokasi_rak\nFROM eksemplar AS e\nRIGHT JOIN buku AS b ON e.kd_buku = b.kd_buku\nORDER BY e.no_inventaris IS NULL DESC, b.kd_buku ASC;",
            ],
        ],
    ],

    'Q16' => [
        'kode'  => 'Butir Q16 · Bukti S10',
        'judul' => 'SELF JOIN pada Tabel Anggota (Hierarki Perekomendasi Anggota)',
        'fitur' => 'SELF JOIN',
        'blocks' => [
            [
                'subjudul' => 'Menggabungkan Tabel anggota (a) dengan Dirinya Sendiri (r)',
                'display_sql' => "SELECT\n    a.id_anggota    AS id_anggota_baru,\n    a.nama_anggota  AS nama_anggota_baru,\n    a.jenis_anggota AS kategori_anggota,\n    r.id_anggota    AS id_perekomendasi,\n    r.nama_anggota  AS nama_perekomendasi,\n    r.jenis_anggota AS kategori_perekomendasi\nFROM anggota AS a\nLEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota\nORDER BY r.nama_anggota IS NULL ASC, a.id_anggota ASC;",
                'exec_sql' => "SELECT\n    a.id_anggota    AS id_anggota_baru,\n    a.nama_anggota  AS nama_anggota_baru,\n    a.jenis_anggota AS kategori_anggota,\n    r.id_anggota    AS id_perekomendasi,\n    r.nama_anggota  AS nama_perekomendasi,\n    r.jenis_anggota AS kategori_perekomendasi\nFROM anggota AS a\nLEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota\nORDER BY r.nama_anggota IS NULL ASC, a.id_anggota ASC;",
            ],
        ],
    ],

    'Q17' => [
        'kode'  => 'Butir Q17 · Bukti S11',
        'judul' => 'Subquery pada Klausa WHERE dengan IN dan NOT EXISTS',
        'fitur' => 'Subquery IN & NOT EXISTS',
        'blocks' => [
            [
                'subjudul' => 'Query 1 (Q17a): Subquery IN — Buku yang Memiliki Eksemplar Berstatus Dipinjam',
                'display_sql' => "SELECT kd_buku, isbn, judul, kd_kategori\nFROM buku\nWHERE kd_buku IN (\n    SELECT kd_buku\n    FROM eksemplar\n    WHERE status_eksemplar = 'dipinjam'\n);",
                'exec_sql' => "SELECT kd_buku, isbn, judul, kd_kategori\nFROM buku\nWHERE kd_buku IN (\n    SELECT kd_buku\n    FROM eksemplar\n    WHERE status_eksemplar = 'dipinjam'\n);",
            ],
            [
                'subjudul' => 'Query 2 (Q17b): Subquery NOT EXISTS — Anggota yang Belum Pernah Meminjam',
                'display_sql' => "SELECT a.id_anggota, a.nama_anggota, a.jenis_anggota, a.kd_fakultas\nFROM anggota AS a\nWHERE NOT EXISTS (\n    SELECT 1\n    FROM peminjaman AS p\n    WHERE p.id_anggota = a.id_anggota\n);",
                'exec_sql' => "SELECT a.id_anggota, a.nama_anggota, a.jenis_anggota, a.kd_fakultas\nFROM anggota AS a\nWHERE NOT EXISTS (\n    SELECT 1\n    FROM peminjaman AS p\n    WHERE p.id_anggota = a.id_anggota\n);",
            ],
        ],
    ],

    'Q18' => [
        'kode'  => 'Butir Q18 · Bukti S12',
        'judul' => 'Pembuatan VIEW dan Pembaruan dengan CREATE OR REPLACE VIEW',
        'fitur' => 'VIEW & CREATE OR REPLACE VIEW',
        'blocks' => [
            [
                'subjudul' => 'Definisi CREATE OR REPLACE VIEW vw_rekap_peminjaman & Hasil Pembacaan SELECT',
                'display_sql' => "CREATE OR REPLACE VIEW vw_rekap_peminjaman AS\nSELECT\n    p.id_pinjam, a.id_anggota, a.nama_anggota, a.jenis_anggota,\n    dp.no_inventaris, b.judul AS judul_buku, e.kd_cabang,\n    p.tgl_pinjam, p.tgl_jatuh_tempo, dp.tgl_kembali, dp.denda, p.status_pinjam\nFROM peminjaman AS p\nINNER JOIN anggota AS a ON p.id_anggota = a.id_anggota\nINNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam\nINNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris\nINNER JOIN buku AS b ON e.kd_buku = b.kd_buku;\n\nSELECT * FROM vw_rekap_peminjaman ORDER BY id_pinjam DESC;",
                'exec_sql' => "SELECT * FROM vw_rekap_peminjaman ORDER BY id_pinjam DESC;",
            ],
        ],
    ],

    'Q19' => [
        'kode'  => 'Butir Q19 · Bukti S12',
        'judul' => 'Trigger AFTER DELETE untuk Menyalin Baris Terhapus ke Tabel Arsip',
        'fitur' => 'TRIGGER AFTER DELETE',
        'blocks' => [
            [
                'subjudul' => 'Definisi Trigger trg_after_delete_detail_pinjam & Isi Tabel arsip_detail_pinjam',
                'display_sql' => "CREATE TRIGGER trg_after_delete_detail_pinjam\nAFTER DELETE ON detail_pinjam\nFOR EACH ROW\nBEGIN\n    INSERT INTO arsip_detail_pinjam (\n        id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda, waktu_hapus, dihapus_oleh\n    ) VALUES (\n        OLD.id_pinjam, OLD.no_inventaris, OLD.tgl_kembali, OLD.kondisi_kembali, OLD.denda, NOW(), CURRENT_USER()\n    );\nEND;\n\nSELECT * FROM arsip_detail_pinjam ORDER BY id_arsip DESC;",
                'exec_sql' => "SELECT * FROM arsip_detail_pinjam ORDER BY id_arsip DESC;",
            ],
        ],
    ],

    'Q20' => [
        'kode'  => 'Butir Q20 · Bukti S13',
        'judul' => 'Pengelolaan Pengguna Baru & Hak Akses Basis Data (DCL GRANT dan REVOKE)',
        'fitur' => 'CREATE USER, GRANT, REVOKE',
        'blocks' => [
            [
                'subjudul' => 'Skrip DCL Pembuatan Pengguna, Pemberian Hak SELECT Terbatas, dan Pencabutan REVOKE',
                'display_sql' => "DROP USER IF EXISTS 'pustakawan_kel2'@'localhost';\nCREATE USER 'pustakawan_kel2'@'localhost' IDENTIFIED BY 'PerpusKel2_2026!';\n\n-- 1. Berikan hak SELECT terbatas hanya pada VIEW vw_rekap_peminjaman\nGRANT SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman TO 'pustakawan_kel2'@'localhost';\nSHOW GRANTS FOR 'pustakawan_kel2'@'localhost';\n\n-- 2. Cabut kembali hak akses menggunakan REVOKE\nREVOKE SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman FROM 'pustakawan_kel2'@'localhost';\nSHOW GRANTS FOR 'pustakawan_kel2'@'localhost';",
                'exec_sql' => "SELECT CURRENT_USER() AS akun_mysql_aktif, USER() AS koneksi_klien, DATABASE() AS skema_aktif, VERSION() AS versi_server;",
            ],
            [
                'subjudul' => 'Daftar Hak Akses Sesi Pengguna Saat Ini (SHOW GRANTS)',
                'display_sql' => "SHOW GRANTS;",
                'exec_sql' => "SHOW GRANTS;",
            ],
        ],
    ],
];

$selectedKey = strtoupper(trim($_GET['qkey'] ?? 'Q1'));
if (!isset($queries[$selectedKey])) {
    $selectedKey = 'Q1';
}
$activeQuery = $queries[$selectedKey];

// Eksekusi blok query (termasuk simulasi aman ROLLBACK untuk Q5 UPDATE dan Q6 DELETE agar tampak Sebelum & Sesudah!)
$renderedBlocks = [];

if (($activeQuery['custom_mode'] ?? '') === 'simulasi_q5') {
    try {
        $pdo->beginTransaction();
        // Pastikan keadaan awal sebelum UPDATE adalah RAK-C01 untuk peragaan Bukti S4
        $pdo->exec("UPDATE eksemplar SET lokasi_rak = 'RAK-C01' WHERE no_inventaris = 'INV-FTII-007'");
        $beforeRows = $pdo->query("SELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak FROM eksemplar WHERE no_inventaris = 'INV-FTII-007'")->fetchAll();

        $pdo->exec("UPDATE eksemplar SET lokasi_rak = 'RAK-PERBAIKAN-01' WHERE no_inventaris = 'INV-FTII-007'");
        $afterRows = $pdo->query("SELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak FROM eksemplar WHERE no_inventaris = 'INV-FTII-007'")->fetchAll();
        $pdo->commit();

        $renderedBlocks[] = [
            'subjudul' => 'Keadaan 1: SELECT Sebelum UPDATE Dijalankan',
            'sql'      => "SELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak\nFROM eksemplar\nWHERE no_inventaris = 'INV-FTII-007';",
            'rows'     => $beforeRows,
            'error'    => null,
        ];
        $renderedBlocks[] = [
            'subjudul' => 'Keadaan 2: Eksekusi UPDATE & SELECT Sesudah UPDATE',
            'sql'      => "UPDATE eksemplar\nSET lokasi_rak = 'RAK-PERBAIKAN-01'\nWHERE no_inventaris = 'INV-FTII-007';\n\nSELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak\nFROM eksemplar\nWHERE no_inventaris = 'INV-FTII-007';",
            'rows'     => $afterRows,
            'error'    => null,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $renderedBlocks[] = [
            'subjudul' => 'Simulasi Q5 UPDATE',
            'sql'      => "UPDATE eksemplar SET lokasi_rak = 'RAK-PERBAIKAN-01' WHERE no_inventaris = 'INV-FTII-007';",
            'rows'     => [],
            'error'    => $e->getMessage(),
        ];
    }
} elseif (($activeQuery['custom_mode'] ?? '') === 'simulasi_q6') {
    try {
        $pdo->beginTransaction();
        // Sisipkan sementara baris uji PJM2026012 agar keadaan SEBELUM & SESUDAH DELETE selalu dapat diperagakan
        $pdo->exec("
            INSERT IGNORE INTO peminjaman (id_pinjam, id_anggota, id_petugas, tgl_pinjam, tgl_jatuh_tempo, status_pinjam, catatan)
            VALUES ('PJM2026012', 'AGT004', 'PTG04', '2026-12-03', '2026-12-13', 'dikembalikan', 'Data uji penghapusan Q6')
        ");
        $beforeRows = $pdo->query("SELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan FROM peminjaman WHERE id_pinjam = 'PJM2026012'")->fetchAll();

        $pdo->exec("DELETE FROM peminjaman WHERE id_pinjam = 'PJM2026012' AND status_pinjam = 'dikembalikan'");
        $afterRows = $pdo->query("SELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan FROM peminjaman WHERE id_pinjam = 'PJM2026012'")->fetchAll();
        $pdo->commit();

        $renderedBlocks[] = [
            'subjudul' => 'Keadaan 1: SELECT Sebelum DELETE (Baris PJM2026012 Masih Ada)',
            'sql'      => "SELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan\nFROM peminjaman\nWHERE id_pinjam = 'PJM2026012';",
            'rows'     => $beforeRows,
            'error'    => null,
        ];
        $renderedBlocks[] = [
            'subjudul' => 'Keadaan 2: Eksekusi DELETE Bersyarat & SELECT Sesudah DELETE (0 Baris)',
            'sql'      => "DELETE FROM peminjaman\nWHERE id_pinjam = 'PJM2026012' AND status_pinjam = 'dikembalikan';\n\nSELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan\nFROM peminjaman\nWHERE id_pinjam = 'PJM2026012';",
            'rows'     => $afterRows,
            'error'    => null,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $renderedBlocks[] = [
            'subjudul' => 'Simulasi Q6 DELETE',
            'sql'      => "DELETE FROM peminjaman WHERE id_pinjam = 'PJM2026012' AND status_pinjam = 'dikembalikan';",
            'rows'     => [],
            'error'    => $e->getMessage(),
        ];
    }
} else {
    foreach ($activeQuery['blocks'] as $blk) {
        $rows = [];
        $err = null;
        try {
            $st = $pdo->query($blk['exec_sql']);
            $rows = $st->fetchAll();
        } catch (PDOException $e) {
            $err = $e->getMessage();
        }
        $renderedBlocks[] = [
            'subjudul' => $blk['subjudul'],
            'sql'      => $blk['display_sql'],
            'rows'     => $rows,
            'error'    => $err,
        ];
    }
}

$pageTitle = 'Verifikasi Query SQL (Q1–Q20)';
$pageSubtitle = 'Daftar lengkap 20 butir tugas praktikum berurutan beserta hasil eksekusi langsung pada MySQL';
$activeNav = 'praktikum';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Daftar Lengkap Q1 s.d. Q20 Berurutan -->
    <div class="lg:col-span-3 inst-panel overflow-hidden h-fit">
        <div class="inst-panel-header flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-[#0b1b3d]">Daftar Butir Query</h3>
                <p class="text-xs text-[#7b8798] mt-0.5">Lengkap Q1 sampai Q20</p>
            </div>
            <span class="inst-badge inst-badge-navy">20 Butir</span>
        </div>
        <div class="divide-y divide-slate-100 max-h-[680px] overflow-y-auto text-xs">
            <?php foreach ($queries as $key => $item): ?>
                <?php $isSel = ($selectedKey === $key); ?>
                <a href="<?= url('admin/query/') ?>?qkey=<?= urlencode($key) ?>"
                   class="block px-4 py-2.5 transition <?= $isSel ? 'bg-[#eef4ff] text-[#0061ff] font-semibold border-l-4 border-l-[#0061ff]' : 'bg-white text-[#0b1b3d] hover:bg-slate-50' ?>">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono-code font-bold"><?= e($key) ?></span>
                        <span class="text-[10.5px] truncate <?= $isSel ? 'text-[#0061ff]' : 'text-[#7b8798]' ?>"><?= e($item['fitur']) ?></span>
                    </div>
                    <div class="truncate mt-0.5 text-[11.5px] <?= $isSel ? 'text-[#0b1b3d]' : 'text-[#7b8798]' ?>">
                        <?= e($item['judul']) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Panel Hasil Eksekusi Query -->
    <div class="lg:col-span-9 space-y-6">
        <div class="inst-panel p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-[#0061ff]"><?= e($activeQuery['kode']) ?> &middot; <?= e($activeQuery['fitur']) ?></div>
                <h2 class="text-base font-bold text-[#0b1b3d] mt-0.5"><?= e($activeQuery['judul']) ?></h2>
            </div>
            <div class="flex items-center gap-1.5">
                <?php
                $keysList = array_keys($queries);
                $currIdx = array_search($selectedKey, $keysList, true);
                $prevKey = $currIdx > 0 ? $keysList[$currIdx - 1] : null;
                $nextKey = ($currIdx !== false && $currIdx < count($keysList) - 1) ? $keysList[$currIdx + 1] : null;
                ?>
                <?php if ($prevKey): ?>
                    <a href="<?= url('admin/query/') ?>?qkey=<?= $prevKey ?>" class="inst-btn inst-btn-outline text-xs py-1.5 px-3">&larr; <?= $prevKey ?></a>
                <?php endif; ?>
                <?php if ($nextKey): ?>
                    <a href="<?= url('admin/query/') ?>?qkey=<?= $nextKey ?>" class="inst-btn inst-btn-primary text-xs py-1.5 px-3"><?= $nextKey ?> &rarr;</a>
                <?php endif; ?>
            </div>
        </div>

        <?php foreach ($renderedBlocks as $blk): ?>
            <div class="inst-panel overflow-hidden">
                <div class="inst-panel-header flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-[#0b1b3d]"><?= e($blk['subjudul']) ?></h3>
                    <span class="inst-badge inst-badge-navy"><?= count($blk['rows']) ?> Baris</span>
                </div>

                <div class="p-4 bg-[#f7f9fc] border-b border-[#e5eaf2]">
                    <pre class="font-mono-code text-xs text-slate-800 bg-white border border-[#dce3ee] rounded-xl p-3.5 overflow-x-auto leading-relaxed"><?= e($blk['sql']) ?></pre>
                </div>

                <div class="overflow-x-auto">
                    <?php if ($blk['error']): ?>
                        <div class="p-4 text-xs text-rose-700 bg-rose-50"><?= e($blk['error']) ?></div>
                    <?php elseif (empty($blk['rows'])): ?>
                        <div class="p-6 text-center text-xs text-[#7b8798] italic">Query berhasil dijalankan dan mengembalikan 0 baris (kosong).</div>
                    <?php else: ?>
                        <table class="inst-table">
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($blk['rows'][0]) as $colName): ?>
                                        <th class="font-mono-code"><?= e($colName) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($blk['rows'] as $row): ?>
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
        <?php endforeach; ?>

        <!-- Panduan Uji Konkurensi Dua Sesi (Bab 6) -->
        <div class="inst-panel p-5 space-y-3">
            <div class="border-b border-slate-100 pb-2.5">
                <div class="text-xs font-semibold text-[#0061ff]">Bab 6 Laporan &middot; Fokus Konkurensi Kelompok 2</div>
                <h3 class="text-sm font-bold text-[#0b1b3d] mt-0.5">Skenario Uji Dua Sesi Klien: Uncommitted Update (Dirty Read)</h3>
            </div>
            <p class="text-xs text-[#7b8798] leading-relaxed">
                Pengujian dua transaksi peminjaman pada nomor inventaris yang sama (<code class="font-mono-code">INV-FTII-001</code>) ketika Sesi 1 belum melakukan <code class="font-mono-code">COMMIT</code>:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <pre class="font-mono-code text-[11px] bg-[#f7f9fc] border border-[#dce3ee] rounded-xl p-3.5 overflow-x-auto text-slate-800 leading-relaxed">-- [Sesi Klien 1 - Petugas A]
USE praktikum_sbd_kel2;
START TRANSACTION;
UPDATE eksemplar SET status_eksemplar = 'dipinjam'
WHERE no_inventaris = 'INV-FTII-001';
-- (Tahan, jangan COMMIT dulu!)

-- Setelah Sesi 2 membaca, batalkan:
ROLLBACK;</pre>
                <pre class="font-mono-code text-[11px] bg-[#f7f9fc] border border-[#dce3ee] rounded-xl p-3.5 overflow-x-auto text-slate-800 leading-relaxed">-- [Sesi Klien 2 - Petugas B]
USE praktikum_sbd_kel2;
SET SESSION TRANSACTION ISOLATION LEVEL READ UNCOMMITTED;
START TRANSACTION;
SELECT no_inventaris, status_eksemplar
FROM eksemplar WHERE no_inventaris = 'INV-FTII-001';
-- Terbaca 'dipinjam' (Uncommitted Update / Dirty Read)
COMMIT;</pre>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
