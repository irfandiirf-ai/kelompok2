-- ============================================================================
-- TUGAS KELOMPOK PRAKTIKUM SISTEM BASIS DATA (03015028) - KELAS 3F
-- Semester Gasal 2026/2027 - Teknik Informatika FTII UHAMKA
-- Dosen Pengampu : Ade Davy Wiranata, S.Kom., M.Kom.
--
-- KELOMPOK 2 - TOPIK 2: SISTEM INFORMASI PERPUSTAKAAN
-- Anggota Kelompok:
--   1. 2203015120 - PUTRI RAMADHAN (Teori)
--   2. 2403015077 - FATHIMAH ISMAILI (Teori + Praktikum)
--   3. 2503015008 - IRFANDI ABDILLAH (Teori + Praktikum)
--   4. 2503015068 - GERALD ABIDZAR AL GIFARI (Teori + Praktikum)
--   5. 2503015089 - WILDAN MALAKI (Teori + Praktikum)
-- ============================================================================

-- ============================================================================
-- [Q1] DDL DATABASE
-- Membuat database praktikum_sbd_kel2 dengan karakter set utf8mb4
-- ============================================================================
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS praktikum_sbd_kel2;

CREATE DATABASE praktikum_sbd_kel2
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE praktikum_sbd_kel2;

-- Bukti S1 (Bagian 1): Menampilkan daftar database
SHOW DATABASES LIKE 'praktikum_sbd_kel2';


-- ============================================================================
-- [Q2] DDL TABEL
-- Membuat 6 tabel inti sesuai Bagian 4.2 + tabel pendukung (petugas,
-- jadwal_piket_cabang [composite key ke-2], dan arsip_detail_pinjam [trigger])
-- Mesin penyimpanan InnoDB, PK, FK eksplisit, NOT NULL, UNIQUE, dan CHECK
-- ============================================================================

-- 1. Tabel Inti Master: tarif_denda
CREATE TABLE tarif_denda (
    jenis_anggota    ENUM('mahasiswa', 'dosen', 'tendik', 'alumni', 'tamu') NOT NULL,
    tarif_per_hari   DECIMAL(10, 2) NOT NULL,
    masa_pinjam_hari INT            NOT NULL,
    maks_denda       DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (jenis_anggota),
    CONSTRAINT chk_tarif_positif CHECK (tarif_per_hari >= 0),
    CONSTRAINT chk_masa_pinjam   CHECK (masa_pinjam_hari > 0),
    CONSTRAINT chk_maks_denda    CHECK (maks_denda >= tarif_per_hari)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Inti Master: anggota
-- Menyertakan id_perekomendasi (opsional/NULL) untuk mendukung relasi hierarki SELF JOIN
CREATE TABLE anggota (
    id_anggota       VARCHAR(12)  NOT NULL,
    nama_anggota     VARCHAR(100) NOT NULL,
    email            VARCHAR(100) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    jenis_anggota    ENUM('mahasiswa', 'dosen', 'tendik', 'alumni', 'tamu') NOT NULL,
    kd_fakultas      VARCHAR(10)  NOT NULL,
    alamat           VARCHAR(200) NULL,
    tgl_daftar       DATE         NOT NULL,
    id_perekomendasi VARCHAR(12)  NULL,
    PRIMARY KEY (id_anggota),
    CONSTRAINT uq_anggota_email UNIQUE (email),
    CONSTRAINT fk_anggota_tarif
        FOREIGN KEY (jenis_anggota) REFERENCES tarif_denda (jenis_anggota)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_anggota_perekomendasi
        FOREIGN KEY (id_perekomendasi) REFERENCES anggota (id_anggota)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Inti Master: buku
CREATE TABLE buku (
    kd_buku      VARCHAR(10)  NOT NULL,
    isbn         VARCHAR(20)  NOT NULL,
    judul        VARCHAR(150) NOT NULL,
    penulis      VARCHAR(100) NOT NULL,
    kd_kategori  VARCHAR(10)  NOT NULL,
    penerbit     VARCHAR(100) NOT NULL,
    tahun_terbit SMALLINT     NOT NULL,
    PRIMARY KEY (kd_buku),
    CONSTRAINT uq_buku_isbn    UNIQUE (isbn),
    CONSTRAINT chk_tahun_buku  CHECK (tahun_terbit BETWEEN 1950 AND 2100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Inti Master/Koleksi: eksemplar
CREATE TABLE eksemplar (
    no_inventaris    VARCHAR(15) NOT NULL,
    kd_buku          VARCHAR(10) NOT NULL,
    kd_cabang        VARCHAR(10) NOT NULL DEFAULT 'FTII',
    status_eksemplar ENUM('tersedia', 'dipinjam', 'perbaikan', 'hilang') NOT NULL DEFAULT 'tersedia',
    lokasi_rak       VARCHAR(20) NOT NULL,
    tgl_pengadaan    DATE        NOT NULL,
    PRIMARY KEY (no_inventaris),
    CONSTRAINT fk_eksemplar_buku
        FOREIGN KEY (kd_buku) REFERENCES buku (kd_buku)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Pendukung Master: petugas (untuk otentikasi web & referensi id_petugas)
CREATE TABLE petugas (
    id_petugas    VARCHAR(10)  NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nama_petugas  VARCHAR(100) NOT NULL,
    peran         ENUM('admin', 'pustakawan') NOT NULL DEFAULT 'pustakawan',
    cabang_tugas  VARCHAR(10)  NOT NULL DEFAULT 'FTII',
    PRIMARY KEY (id_petugas),
    CONSTRAINT uq_petugas_username UNIQUE (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Pendukung Ber-Composite Key ke-2: jadwal_piket_cabang
-- Memenuhi ketentuan Bagian 6.1 (minimal dua tabel menggunakan composite key)
CREATE TABLE jadwal_piket_cabang (
    id_petugas VARCHAR(10) NOT NULL,
    kd_cabang  VARCHAR(10) NOT NULL,
    hari_piket ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
    shift_jaga ENUM('Pagi', 'Siang') NOT NULL DEFAULT 'Pagi',
    PRIMARY KEY (id_petugas, kd_cabang, hari_piket),
    CONSTRAINT fk_jadwal_petugas
        FOREIGN KEY (id_petugas) REFERENCES petugas (id_petugas)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Inti Transaksi: peminjaman
CREATE TABLE peminjaman (
    id_pinjam       VARCHAR(12) NOT NULL,
    id_anggota      VARCHAR(12) NOT NULL,
    id_petugas      VARCHAR(10) NOT NULL,
    tgl_pinjam      DATE        NOT NULL,
    tgl_jatuh_tempo DATE        NOT NULL,
    status_pinjam   ENUM('dipinjam', 'dikembalikan', 'terlambat') NOT NULL DEFAULT 'dipinjam',
    catatan         VARCHAR(150) NULL,
    PRIMARY KEY (id_pinjam),
    CONSTRAINT chk_tgl_pinjam CHECK (tgl_jatuh_tempo >= tgl_pinjam),
    CONSTRAINT fk_peminjaman_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota (id_anggota)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_peminjaman_petugas
        FOREIGN KEY (id_petugas) REFERENCES petugas (id_petugas)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Inti Transaksi (Composite Key ke-1): detail_pinjam
CREATE TABLE detail_pinjam (
    id_pinjam       VARCHAR(12)    NOT NULL,
    no_inventaris   VARCHAR(15)    NOT NULL,
    tgl_kembali     DATE           NULL,
    kondisi_kembali ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang') NULL,
    denda           DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id_pinjam, no_inventaris),
    CONSTRAINT chk_denda_nonnegatif CHECK (denda >= 0),
    CONSTRAINT fk_detail_peminjaman
        FOREIGN KEY (id_pinjam) REFERENCES peminjaman (id_pinjam)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_detail_eksemplar
        FOREIGN KEY (no_inventaris) REFERENCES eksemplar (no_inventaris)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Pendukung Arsip Trigger (Bagian 6.2 & Q19): arsip_detail_pinjam
CREATE TABLE arsip_detail_pinjam (
    id_arsip        INT            NOT NULL AUTO_INCREMENT,
    id_pinjam       VARCHAR(12)    NOT NULL,
    no_inventaris   VARCHAR(15)    NOT NULL,
    tgl_kembali     DATE           NULL,
    kondisi_kembali VARCHAR(20)    NULL,
    denda           DECIMAL(10, 2) NOT NULL,
    waktu_hapus     DATETIME       NOT NULL,
    dihapus_oleh    VARCHAR(100)   NOT NULL,
    PRIMARY KEY (id_arsip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- [Q3] DDL ALTER TABLE DAN CREATE INDEX
-- Satu ALTER TABLE menambah kolom no_telepon pada anggota,
-- dan satu CREATE INDEX pada kolom filter kd_kategori di tabel buku
-- ============================================================================
ALTER TABLE anggota
    ADD COLUMN no_telepon VARCHAR(20) NULL AFTER email;

CREATE INDEX idx_buku_kategori ON buku (kd_kategori);
CREATE INDEX idx_peminjaman_status ON peminjaman (status_pinjam);

-- Bukti S1 (Bagian 2) & S2: Menampilkan daftar tabel dan struktur tabel inti
SHOW TABLES;
DESCRIBE tarif_denda;
DESCRIBE anggota;
DESCRIBE buku;
DESCRIBE eksemplar;
DESCRIBE peminjaman;
DESCRIBE detail_pinjam;


-- ============================================================================
-- [Q4] DML INSERT
-- Mengisi seluruh tabel sesuai ketentuan Bagian 6.2 menggunakan data rekaan:
--   - Tabel master >= 5 baris
--   - Tabel transaksi >= 10 baris pada >= 3 kategori
--   - Kolom opsional memuat NULL untuk pengujian LEFT JOIN
--   - Variasi nilai numerik terendah s.d. tertinggi
-- ============================================================================

-- Insert multi-baris tarif_denda (5 baris)
INSERT INTO tarif_denda (jenis_anggota, tarif_per_hari, masa_pinjam_hari, maks_denda) VALUES
('mahasiswa', 2000.00,  7,  50000.00),
('dosen',     1000.00, 14,  50000.00),
('tendik',    1500.00, 10,  45000.00),
('alumni',    3000.00,  7,  75000.00),
('tamu',      5000.00,  3, 100000.00);

-- Insert multi-baris anggota (8 baris; password default akun anggota uji: anggota123; AGT008 belum pernah meminjam untuk uji LEFT JOIN)
INSERT INTO anggota (id_anggota, nama_anggota, email, password_hash, no_telepon, jenis_anggota, kd_fakultas, alamat, tgl_daftar, id_perekomendasi) VALUES
('AGT001', 'Raka Pratama Putra',    'raka.pratama@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010001', 'dosen',     'FTII',  'Jl. Tanah Merdeka No. 10, Jakarta Timur', '2024-02-10', NULL),
('AGT002', 'Nadia Kusuma Wardhani', 'nadia.kusuma@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010002', 'mahasiswa', 'FTII',  'Jl. Raya Bogor KM 22, Jakarta Timur',     '2025-09-01', 'AGT001'),
('AGT003', 'Bagas Adi Saputra',     'bagas.saputra@simulasi.ac.id',  '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010003', 'mahasiswa', 'FEB',   'Jl. Condet Raya No. 45, Jakarta Timur',   '2025-09-03', 'AGT001'),
('AGT004', 'Siti Rahmawati',        'siti.rahmawati@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010004', 'tendik',    'FKIP',  'Jl. Pasar Rebo No. 18, Jakarta Timur',    '2024-06-15', NULL),
('AGT005', 'Dimas Arya Wibowo',     'dimas.wibowo@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010005', 'mahasiswa', 'FTII',  'Jl. Kalisari No. 77, Jakarta Timur',      '2025-09-10', 'AGT002'),
('AGT006', 'Aulia Fitriani',        'aulia.fitriani@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', NULL,           'alumni',    'FFS',   NULL,                                      '2025-01-20', 'AGT004'),
('AGT007', 'Hendra Gunawan',        'hendra.gunawan@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010007', 'tamu',      'UMUM',  'Jl. Margonda Raya No. 88, Depok',         '2026-01-12', NULL),
('AGT008', 'Larasati Maharani',     'larasati.m@simulasi.ac.id',     '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', NULL,           'mahasiswa', 'FK',    'Jl. Cijantung No. 12, Jakarta Timur',     '2026-09-05', 'AGT002');

-- Insert multi-baris buku (8 baris tersebar di 5 kategori; BK008 belum punya eksemplar/pinjaman untuk uji OUTER JOIN)
INSERT INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES
('BK001', '978-602-0001-01-1', 'Konsep Sistem Basis Data Modern',          'Fathansyah Putra',   'SBD', 'Informatika Bandung', 2022),
('BK002', '978-602-0001-02-8', 'Administrasi dan Optimasi MySQL 8',        'Adi Nugroho',        'SBD', 'Andi Offset',         2024),
('BK003', '978-602-0001-03-5', 'Algoritma dan Struktur Data Terapan',      'Rinaldi Munir',      'ALG', 'Informatika Bandung', 2021),
('BK004', '978-602-0001-04-2', 'Arsitektur Jaringan Komputer Kampus',      'Budi Raharjo',       'JAR', 'Elex Media',          2020),
('BK005', '978-602-0001-05-9', 'Rekayasa Perangkat Lunak Berbasis Web',    'Rosa Ariani',        'RPL', 'Modula Press',        2023),
('BK006', '978-602-0001-06-6', 'Pengantar Kecerdasan Buatan Generatif',    'Suyanto Pratama',    'AI',  'Informatika Bandung', 2025),
('BK007', '978-602-0001-07-3', 'Keamanan Jaringan dan Kriptografi',        'Onno Purbo',         'JAR', 'Andi Offset',         2023),
('BK008', '978-602-0001-08-0', 'Audit Sistem Informasi Perpustakaan',      'jogiyanto Hartono',  'RPL', 'Salemba Empat',       2024);

-- Insert multi-baris eksemplar (14 baris di beberapa cabang fakultas)
INSERT INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES
('INV-FTII-001', 'BK001', 'FTII', 'tersedia',  'RAK-A01', '2023-01-15'),
('INV-FTII-002', 'BK001', 'FTII', 'dipinjam',  'RAK-A01', '2023-01-15'),
('INV-FTII-003', 'BK002', 'FTII', 'tersedia',  'RAK-A02', '2024-03-10'),
('INV-FTII-004', 'BK002', 'FTII', 'dipinjam',  'RAK-A02', '2024-03-10'),
('INV-FTII-005', 'BK003', 'FTII', 'tersedia',  'RAK-B01', '2022-07-20'),
('INV-FTII-006', 'BK003', 'FEB',  'tersedia',  'RAK-B02', '2022-07-20'),
('INV-FTII-007', 'BK004', 'FTII', 'perbaikan', 'RAK-C01', '2021-05-11'),
('INV-FTII-008', 'BK004', 'FKIP', 'tersedia',  'RAK-C02', '2021-05-11'),
('INV-FTII-009', 'BK005', 'FTII', 'dipinjam',  'RAK-D01', '2023-08-25'),
('INV-FTII-010', 'BK005', 'FEB',  'tersedia',  'RAK-D02', '2023-08-25'),
('INV-FTII-011', 'BK006', 'FTII', 'tersedia',  'RAK-E01', '2025-02-01'),
('INV-FTII-012', 'BK006', 'FTII', 'dipinjam',  'RAK-E01', '2025-02-01'),
('INV-FTII-013', 'BK007', 'FTII', 'tersedia',  'RAK-C03', '2023-11-09'),
('INV-FTII-014', 'BK007', 'FFS',  'hilang',    'RAK-C04', '2023-11-09');

-- Tambahan koleksi: 20 buku asli yang beredar (4 judul per kategori), masing-masing 2 eksemplar tersedia
INSERT INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES
('BK009', '978-0-07-802215-9', 'Database System Concepts (7th Edition)', 'Abraham Silberschatz, Henry F. Korth, S. Sudarshan', 'SBD', 'McGraw-Hill Education', 2019),
('BK010', '978-0-13-397077-7', 'Fundamentals of Database Systems (7th Edition)', 'Ramez Elmasri, Shamkant B. Navathe', 'SBD', 'Pearson', 2016),
('BK011', '978-1-4493-7332-0', 'Designing Data-Intensive Applications', 'Martin Kleppmann', 'SBD', 'O''Reilly Media', 2017),
('BK012', '978-1-4920-5761-1', 'Learning SQL (3rd Edition)', 'Alan Beaulieu', 'SBD', 'O''Reilly Media', 2020),
('BK013', '978-0-262-04630-5', 'Introduction to Algorithms (4th Edition)', 'Thomas H. Cormen, Charles E. Leiserson, Ronald L. Rivest, Clifford Stein', 'ALG', 'MIT Press', 2022),
('BK014', '978-0-321-57351-3', 'Algorithms (4th Edition)', 'Robert Sedgewick, Kevin Wayne', 'ALG', 'Addison-Wesley', 2011),
('BK015', '978-3-030-54255-9', 'The Algorithm Design Manual (3rd Edition)', 'Steven S. Skiena', 'ALG', 'Springer', 2020),
('BK016', '978-1-61729-223-1', 'Grokking Algorithms', 'Aditya Y. Bhargava', 'ALG', 'Manning Publications', 2016),
('BK017', '978-0-13-668155-7', 'Computer Networking: A Top-Down Approach (8th Edition)', 'James F. Kurose, Keith W. Ross', 'JAR', 'Pearson', 2020),
('BK018', '978-0-13-752321-4', 'Computer Networks (6th Edition)', 'Andrew S. Tanenbaum, Nick Feamster, David J. Wetherall', 'JAR', 'Pearson', 2021),
('BK019', '978-0-321-33631-6', 'TCP/IP Illustrated, Volume 1: The Protocols (2nd Edition)', 'Kevin R. Fall, W. Richard Stevens', 'JAR', 'Addison-Wesley', 2011),
('BK020', '978-1-4493-8786-0', 'Network Warrior (2nd Edition)', 'Gary A. Donahue', 'JAR', 'O''Reilly Media', 2011),
('BK021', '978-0-13-235088-4', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 'RPL', 'Prentice Hall', 2008),
('BK022', '978-0-13-595705-9', 'The Pragmatic Programmer (20th Anniversary Edition)', 'David Thomas, Andrew Hunt', 'RPL', 'Addison-Wesley', 2019),
('BK023', '978-0-13-394303-0', 'Software Engineering (10th Edition)', 'Ian Sommerville', 'RPL', 'Pearson', 2016),
('BK024', '978-0-201-63361-0', 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides', 'RPL', 'Addison-Wesley', 1994),
('BK025', '978-0-13-461099-3', 'Artificial Intelligence: A Modern Approach (4th Edition)', 'Stuart Russell, Peter Norvig', 'AI', 'Pearson', 2020),
('BK026', '978-0-262-03561-3', 'Deep Learning', 'Ian Goodfellow, Yoshua Bengio, Aaron Courville', 'AI', 'MIT Press', 2016),
('BK027', '978-1-0981-2597-4', 'Hands-On Machine Learning with Scikit-Learn, Keras, and TensorFlow (3rd Edition)', 'Aurélien Géron', 'AI', 'O''Reilly Media', 2022),
('BK028', '978-0-387-31073-2', 'Pattern Recognition and Machine Learning', 'Christopher M. Bishop', 'AI', 'Springer', 2006);

INSERT INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES
('INV-FTII-015', 'BK009', 'FTII', 'tersedia', 'RAK-A05', '2021-02-01'),
('INV-FTII-016', 'BK009', 'FEB', 'tersedia', 'RAK-A05', '2021-02-01'),
('INV-FTII-017', 'BK010', 'FTII', 'tersedia', 'RAK-A06', '2021-03-08'),
('INV-FTII-018', 'BK010', 'FKIP', 'tersedia', 'RAK-A06', '2021-03-08'),
('INV-FTII-019', 'BK011', 'FTII', 'tersedia', 'RAK-A07', '2021-04-15'),
('INV-FTII-020', 'BK011', 'FFS', 'tersedia', 'RAK-A07', '2021-04-15'),
('INV-FTII-021', 'BK012', 'FTII', 'tersedia', 'RAK-A08', '2021-05-22'),
('INV-FTII-022', 'BK012', 'FEB', 'tersedia', 'RAK-A08', '2021-05-22'),
('INV-FTII-023', 'BK013', 'FTII', 'tersedia', 'RAK-B05', '2023-06-02'),
('INV-FTII-024', 'BK013', 'FKIP', 'tersedia', 'RAK-B05', '2023-06-02'),
('INV-FTII-025', 'BK014', 'FTII', 'tersedia', 'RAK-B06', '2021-07-09'),
('INV-FTII-026', 'BK014', 'FFS', 'tersedia', 'RAK-B06', '2021-07-09'),
('INV-FTII-027', 'BK015', 'FTII', 'tersedia', 'RAK-B07', '2021-08-16'),
('INV-FTII-028', 'BK015', 'FEB', 'tersedia', 'RAK-B07', '2021-08-16'),
('INV-FTII-029', 'BK016', 'FTII', 'tersedia', 'RAK-B08', '2021-09-23'),
('INV-FTII-030', 'BK016', 'FKIP', 'tersedia', 'RAK-B08', '2021-09-23'),
('INV-FTII-031', 'BK017', 'FTII', 'tersedia', 'RAK-C05', '2021-10-03'),
('INV-FTII-032', 'BK017', 'FFS', 'tersedia', 'RAK-C05', '2021-10-03'),
('INV-FTII-033', 'BK018', 'FTII', 'tersedia', 'RAK-C06', '2022-02-10'),
('INV-FTII-034', 'BK018', 'FEB', 'tersedia', 'RAK-C06', '2022-02-10'),
('INV-FTII-035', 'BK019', 'FTII', 'tersedia', 'RAK-C07', '2021-03-17'),
('INV-FTII-036', 'BK019', 'FKIP', 'tersedia', 'RAK-C07', '2021-03-17'),
('INV-FTII-037', 'BK020', 'FTII', 'tersedia', 'RAK-C08', '2021-04-24'),
('INV-FTII-038', 'BK020', 'FFS', 'tersedia', 'RAK-C08', '2021-04-24'),
('INV-FTII-039', 'BK021', 'FTII', 'tersedia', 'RAK-D05', '2021-05-04'),
('INV-FTII-040', 'BK021', 'FEB', 'tersedia', 'RAK-D05', '2021-05-04'),
('INV-FTII-041', 'BK022', 'FTII', 'tersedia', 'RAK-D06', '2021-06-11'),
('INV-FTII-042', 'BK022', 'FKIP', 'tersedia', 'RAK-D06', '2021-06-11'),
('INV-FTII-043', 'BK023', 'FTII', 'tersedia', 'RAK-D07', '2021-07-18'),
('INV-FTII-044', 'BK023', 'FFS', 'tersedia', 'RAK-D07', '2021-07-18'),
('INV-FTII-045', 'BK024', 'FTII', 'tersedia', 'RAK-D08', '2021-08-25'),
('INV-FTII-046', 'BK024', 'FEB', 'tersedia', 'RAK-D08', '2021-08-25'),
('INV-FTII-047', 'BK025', 'FTII', 'tersedia', 'RAK-E05', '2021-09-05'),
('INV-FTII-048', 'BK025', 'FKIP', 'tersedia', 'RAK-E05', '2021-09-05'),
('INV-FTII-049', 'BK026', 'FTII', 'tersedia', 'RAK-E06', '2021-10-12'),
('INV-FTII-050', 'BK026', 'FFS', 'tersedia', 'RAK-E06', '2021-10-12'),
('INV-FTII-051', 'BK027', 'FTII', 'tersedia', 'RAK-E07', '2023-02-19'),
('INV-FTII-052', 'BK027', 'FEB', 'tersedia', 'RAK-E07', '2023-02-19'),
('INV-FTII-053', 'BK028', 'FTII', 'tersedia', 'RAK-E08', '2021-03-26'),
('INV-FTII-054', 'BK028', 'FKIP', 'tersedia', 'RAK-E08', '2021-03-26');

-- Insert multi-baris petugas (5 baris; password default semua akun demo: admin123)
INSERT INTO petugas (id_petugas, username, password_hash, nama_petugas, peran, cabang_tugas) VALUES
('PTG01', 'admin',      '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Fathimah Ismaili',         'admin',      'FTII'),
('PTG02', 'irfandi',    '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Irfandi Abdillah',         'pustakawan', 'FTII'),
('PTG03', 'gerald',     '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Gerald Abidzar Al Gifari', 'pustakawan', 'FEB'),
('PTG04', 'wildan',     '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Wildan Malaki',            'pustakawan', 'FKIP'),
('PTG05', 'putri',      '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Putri Ramadhan',           'pustakawan', 'FFS');

-- Insert multi-baris jadwal_piket_cabang (6 baris)
INSERT INTO jadwal_piket_cabang (id_petugas, kd_cabang, hari_piket, shift_jaga) VALUES
('PTG01', 'FTII', 'Senin',  'Pagi'),
('PTG02', 'FTII', 'Selasa', 'Pagi'),
('PTG02', 'FTII', 'Kamis',  'Siang'),
('PTG03', 'FEB',  'Rabu',   'Pagi'),
('PTG04', 'FKIP', 'Jumat',  'Pagi'),
('PTG05', 'FFS',  'Sabtu',  'Siang');

-- Insert multi-baris peminjaman (12 baris transaksi pada 3 status: dikembalikan, dipinjam, terlambat)
INSERT INTO peminjaman (id_pinjam, id_anggota, id_petugas, tgl_pinjam, tgl_jatuh_tempo, status_pinjam, catatan) VALUES
('PJM2026001', 'AGT002', 'PTG01', '2026-10-01', '2026-10-08', 'dikembalikan', 'Peminjaman referensi praktikum'),
('PJM2026002', 'AGT003', 'PTG03', '2026-10-05', '2026-10-12', 'dikembalikan', 'Terlambat 3 hari'),
('PJM2026003', 'AGT001', 'PTG02', '2026-10-10', '2026-10-24', 'dikembalikan', 'Bahan ajar dosen'),
('PJM2026004', 'AGT004', 'PTG04', '2026-10-15', '2026-10-25', 'dikembalikan', 'Terlambat 4 hari'),
('PJM2026005', 'AGT005', 'PTG01', '2026-11-01', '2026-11-08', 'dikembalikan', 'Terlambat 5 hari'),
('PJM2026006', 'AGT006', 'PTG05', '2026-11-05', '2026-11-12', 'dikembalikan', 'Terlambat 10 hari'),
('PJM2026007', 'AGT007', 'PTG02', '2026-11-10', '2026-11-13', 'dikembalikan', 'Kunjungan tamu riset, terlambat 15 hari'),
('PJM2026008', 'AGT002', 'PTG01', '2026-11-18', '2026-11-25', 'terlambat',    'Belum dikembalikan melewati tenggat'),
('PJM2026009', 'AGT005', 'PTG02', '2026-11-20', '2026-11-27', 'terlambat',    'Masih dibawa mahasiswa'),
('PJM2026010', 'AGT003', 'PTG03', '2026-12-01', '2026-12-08', 'dipinjam',     'Sedang dipinjam aktif'),
('PJM2026011', 'AGT001', 'PTG01', '2026-12-02', '2026-12-16', 'dipinjam',     'Referensi penelitian akhir tahun'),
('PJM2026012', 'AGT004', 'PTG04', '2026-12-03', '2026-12-13', 'dikembalikan', 'Data uji penghapusan Q6');

-- Insert multi-baris detail_pinjam (16 baris transaksi; nilai denda bervariasi dari 0.00 s.d. 75000.00)
INSERT INTO detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda) VALUES
('PJM2026001', 'INV-FTII-001', '2026-10-07', 'baik',         0.00),
('PJM2026001', 'INV-FTII-005', '2026-10-07', 'baik',         0.00),
('PJM2026002', 'INV-FTII-006', '2026-10-15', 'baik',      6000.00),
('PJM2026003', 'INV-FTII-003', '2026-10-22', 'baik',         0.00),
('PJM2026003', 'INV-FTII-011', '2026-10-22', 'baik',         0.00),
('PJM2026004', 'INV-FTII-008', '2026-10-29', 'rusak_ringan', 6000.00),
('PJM2026005', 'INV-FTII-001', '2026-11-13', 'baik',     10000.00),
('PJM2026005', 'INV-FTII-013', '2026-11-13', 'baik',     10000.00),
('PJM2026006', 'INV-FTII-010', '2026-11-22', 'rusak_ringan', 30000.00),
('PJM2026007', 'INV-FTII-003', '2026-11-28', 'rusak_berat',  75000.00),
('PJM2026008', 'INV-FTII-002', NULL,         NULL,           0.00),
('PJM2026009', 'INV-FTII-004', NULL,         NULL,           0.00),
('PJM2026010', 'INV-FTII-009', NULL,         NULL,           0.00),
('PJM2026011', 'INV-FTII-012', NULL,         NULL,           0.00),
('PJM2026011', 'INV-FTII-005', '2026-12-04', 'baik',         0.00),
('PJM2026012', 'INV-FTII-008', '2026-12-04', 'baik',         0.00);

-- Bukti S3: Menampilkan jumlah baris seluruh tabel setelah pengisian data
SELECT 'tarif_denda' AS nama_tabel, COUNT(*) AS jumlah_baris FROM tarif_denda
UNION ALL SELECT 'anggota', COUNT(*) FROM anggota
UNION ALL SELECT 'buku', COUNT(*) FROM buku
UNION ALL SELECT 'eksemplar', COUNT(*) FROM eksemplar
UNION ALL SELECT 'petugas', COUNT(*) FROM petugas
UNION ALL SELECT 'jadwal_piket_cabang', COUNT(*) FROM jadwal_piket_cabang
UNION ALL SELECT 'peminjaman', COUNT(*) FROM peminjaman
UNION ALL SELECT 'detail_pinjam', COUNT(*) FROM detail_pinjam;


-- ============================================================================
-- [Q5] DML UPDATE
-- Mengubah lokasi_rak pada satu baris eksemplar bersyarat;
-- menampilkan SELECT sebelum dan sesudah UPDATE (Bukti S4)
-- ============================================================================
-- Sebelum UPDATE
SELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak
FROM eksemplar
WHERE no_inventaris = 'INV-FTII-007';

-- Eksekusi UPDATE
UPDATE eksemplar
SET lokasi_rak = 'RAK-PERBAIKAN-01'
WHERE no_inventaris = 'INV-FTII-007';

-- Sesudah UPDATE
SELECT no_inventaris, kd_buku, status_eksemplar, lokasi_rak
FROM eksemplar
WHERE no_inventaris = 'INV-FTII-007';


-- ============================================================================
-- [Q6] DML DELETE
-- Menghapus satu baris bersyarat pada tabel transaksi peminjaman (PJM2026012);
-- menampilkan keadaan sebelum dan sesudah DELETE (Bukti S5)
-- ============================================================================
-- Sebelum DELETE
SELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan
FROM peminjaman
WHERE id_pinjam = 'PJM2026012';

-- Eksekusi DELETE pada tabel transaksi
DELETE FROM peminjaman
WHERE id_pinjam = 'PJM2026012' AND status_pinjam = 'dikembalikan';

-- Sesudah DELETE
SELECT id_pinjam, id_anggota, tgl_pinjam, status_pinjam, catatan
FROM peminjaman
WHERE id_pinjam = 'PJM2026012';


-- ============================================================================
-- [Q7] SELECT KONDISI (Bukti S6)
-- Menampilkan data buku dengan minimal dua kondisi (AND/OR) dan operator relasional (>=)
-- ============================================================================
SELECT kd_buku, isbn, judul, kd_kategori, penerbit, tahun_terbit
FROM buku
WHERE (kd_kategori = 'SBD' OR kd_kategori = 'AI')
  AND tahun_terbit >= 2022
ORDER BY tahun_terbit DESC;


-- ============================================================================
-- [Q8] OPERATOR BETWEEN DAN IN (Bukti S6)
-- Query 1: Memakai BETWEEN pada kolom tanggal peminjaman
-- Query 2: Memakai IN pada kolom kategori buku dengan minimal tiga nilai
-- ============================================================================
-- Q8a: BETWEEN pada tanggal
SELECT id_pinjam, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status_pinjam
FROM peminjaman
WHERE tgl_pinjam BETWEEN '2026-11-01' AND '2026-11-30'
ORDER BY tgl_pinjam ASC;

-- Q8b: IN pada kolom kategori dengan minimal tiga nilai
SELECT kd_buku, judul, kd_kategori, penerbit, tahun_terbit
FROM buku
WHERE kd_kategori IN ('SBD', 'JAR', 'RPL')
ORDER BY kd_kategori, judul;


-- ============================================================================
-- [Q9] OPERATOR LIKE DAN NOT LIKE (Bukti S6)
-- Query 1: Pencarian pola dengan wildcard awalan
-- Query 2: Pencarian dengan NOT LIKE untuk mengecualikan pola
-- ============================================================================
-- Q9a: Wildcard awalan 'Konsep%' atau nama anggota berawalan 'N%'
SELECT id_anggota, nama_anggota, jenis_anggota, kd_fakultas
FROM anggota
WHERE nama_anggota LIKE 'N%';

-- Q9b: Mengecualikan penerbit yang mengandung kata 'Bandung'
SELECT kd_buku, judul, penerbit, tahun_terbit
FROM buku
WHERE penerbit NOT LIKE '%Bandung%';


-- ============================================================================
-- [Q10] GROUP BY, AGREGASI, DAN HAVING (Bukti S7)
-- Mengelompokkan data detail_pinjam per anggota dan menampilkan >= 3 fungsi
-- agregat (COUNT, SUM, AVG, MAX, MIN) serta klausa HAVING
-- ============================================================================
SELECT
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
ORDER BY total_denda DESC;


-- ============================================================================
-- [Q11] FUNGSI STRING DAN WAKTU (Bukti S8)
-- Query 1: Memakai LEFT, MID, dan RIGHT pada kolom kode no_inventaris
-- Query 2: Memakai CONCAT dan fungsi waktu CURRENT_DATE / DATEDIFF
-- ============================================================================
-- Q11a: Fungsi string LEFT, MID, RIGHT pada no_inventaris (contoh: INV-FTII-001)
SELECT
    no_inventaris,
    LEFT(no_inventaris, 3)  AS prefix_jenis,
    MID(no_inventaris, 5, 4) AS kode_unit,
    RIGHT(no_inventaris, 3) AS nomor_urut,
    lokasi_rak
FROM eksemplar;

-- Q11b: Fungsi CONCAT dan fungsi waktu CURRENT_DATE()
SELECT
    id_anggota,
    CONCAT(nama_anggota, ' (', UPPER(jenis_anggota), ' - ', kd_fakultas, ')') AS identitas_lengkap,
    tgl_daftar,
    CURRENT_DATE() AS tanggal_hari_ini,
    DATEDIFF(CURRENT_DATE(), tgl_daftar) AS lama_keanggotaan_hari
FROM anggota;


-- ============================================================================
-- [Q12] EKSPRESI CASE (Bukti S8)
-- Mengklasifikasikan kolom numerik denda ke minimal tiga kategori dan memberi alias
-- ============================================================================
SELECT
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
ORDER BY denda DESC;


-- ============================================================================
-- [Q13] INNER JOIN DUA TABEL (Bukti S9)
-- Menggabungkan tabel transaksi (peminjaman) dengan tabel master (anggota),
-- menampilkan >= 4 kolom dan menggunakan alias tabel secara konsisten
-- ============================================================================
SELECT
    p.id_pinjam,
    a.id_anggota,
    a.nama_anggota,
    a.jenis_anggota,
    p.tgl_pinjam,
    p.tgl_jatuh_tempo,
    p.status_pinjam
FROM peminjaman AS p
INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
ORDER BY p.tgl_pinjam DESC;


-- ============================================================================
-- [Q14] JOIN TIGA TABEL (Bukti S9)
-- Menggabungkan tiga tabel berelasi (peminjaman, detail_pinjam, eksemplar)
-- dan menampilkan kolom dari ketiganya
-- ============================================================================
SELECT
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
ORDER BY p.id_pinjam ASC;


-- ============================================================================
-- [Q15] LEFT JOIN DAN RIGHT JOIN (Bukti S10)
-- Dua query outer join yang menampilkan baris bernilai NULL akibat ketiadaan pasangan
-- ============================================================================
-- Q15a: LEFT JOIN anggota ke peminjaman (AGT008 muncul dengan id_pinjam = NULL)
SELECT
    a.id_anggota,
    a.nama_anggota,
    a.kd_fakultas,
    p.id_pinjam,
    p.tgl_pinjam,
    p.status_pinjam
FROM anggota AS a
LEFT JOIN peminjaman AS p ON a.id_anggota = p.id_anggota
ORDER BY p.id_pinjam IS NULL DESC, a.id_anggota ASC;

-- Q15b: RIGHT JOIN eksemplar ke buku (BK008 muncul dengan no_inventaris = NULL)
SELECT
    b.kd_buku,
    b.judul,
    b.kd_kategori,
    e.no_inventaris,
    e.status_eksemplar,
    e.lokasi_rak
FROM eksemplar AS e
RIGHT JOIN buku AS b ON e.kd_buku = b.kd_buku
ORDER BY e.no_inventaris IS NULL DESC, b.kd_buku ASC;


-- ============================================================================
-- [Q16] SELF JOIN (Bukti S10)
-- Menggabungkan tabel anggota dengan dirinya sendiri untuk menampilkan
-- hierarki perekomendasi (anggota senior/dosen yang merekomendasikan anggota baru)
-- ============================================================================
SELECT
    a.id_anggota        AS id_anggota_baru,
    a.nama_anggota      AS nama_anggota_baru,
    a.jenis_anggota     AS kategori_anggota,
    r.id_anggota        AS id_perekomendasi,
    r.nama_anggota      AS nama_perekomendasi,
    r.jenis_anggota     AS kategori_perekomendasi
FROM anggota AS a
LEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota
ORDER BY r.nama_anggota IS NULL ASC, a.id_anggota ASC;


-- ============================================================================
-- [Q17] SUBQUERY DENGAN IN DAN EXISTS / NOT EXISTS (Bukti S11)
-- ============================================================================
-- Q17a: Subquery pada klausa WHERE dengan IN
-- Menampilkan daftar buku yang memiliki eksemplar berstatus 'dipinjam'
SELECT kd_buku, isbn, judul, kd_kategori
FROM buku
WHERE kd_buku IN (
    SELECT kd_buku
    FROM eksemplar
    WHERE status_eksemplar = 'dipinjam'
);

-- Q17b: Subquery dengan NOT EXISTS
-- Menampilkan anggota yang belum pernah melakukan transaksi peminjaman sama sekali
SELECT a.id_anggota, a.nama_anggota, a.jenis_anggota, a.kd_fakultas
FROM anggota AS a
WHERE NOT EXISTS (
    SELECT 1
    FROM peminjaman AS p
    WHERE p.id_anggota = a.id_anggota
);


-- ============================================================================
-- [Q18] VIEW DAN CREATE OR REPLACE VIEW (Bukti S12)
-- Membuat view gabungan, menampilkan isinya, lalu memperbarui definisi view
-- ============================================================================
-- Versi awal View
CREATE VIEW vw_rekap_peminjaman AS
SELECT
    p.id_pinjam,
    a.nama_anggota,
    b.judul AS judul_buku,
    p.tgl_pinjam,
    p.tgl_jatuh_tempo,
    p.status_pinjam
FROM peminjaman AS p
INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
INNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris
INNER JOIN buku AS b ON e.kd_buku = b.kd_buku;

-- Menampilkan isi view versi awal
SELECT * FROM vw_rekap_peminjaman;

-- Versi perbaikan menggunakan CREATE OR REPLACE VIEW (menambahkan no_inventaris, cabang, tgl_kembali, dan denda)
CREATE OR REPLACE VIEW vw_rekap_peminjaman AS
SELECT
    p.id_pinjam,
    a.id_anggota,
    a.nama_anggota,
    a.jenis_anggota,
    dp.no_inventaris,
    b.judul AS judul_buku,
    e.kd_cabang,
    p.tgl_pinjam,
    p.tgl_jatuh_tempo,
    dp.tgl_kembali,
    dp.denda,
    p.status_pinjam
FROM peminjaman AS p
INNER JOIN anggota AS a ON p.id_anggota = a.id_anggota
INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
INNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris
INNER JOIN buku AS b ON e.kd_buku = b.kd_buku;

-- Menampilkan isi view versi perbaikan
SELECT * FROM vw_rekap_peminjaman ORDER BY id_pinjam DESC;


-- ============================================================================
-- [Q19] TRIGGER AFTER DELETE (Bukti S12)
-- Menyalin baris detail_pinjam yang dihapus ke tabel arsip_detail_pinjam
-- beserta waktu penghapusan (NOW()) dan pengguna basis data (CURRENT_USER())
-- ============================================================================
DELIMITER $$

CREATE TRIGGER trg_after_delete_detail_pinjam
AFTER DELETE ON detail_pinjam
FOR EACH ROW
BEGIN
    INSERT INTO arsip_detail_pinjam (
        id_pinjam,
        no_inventaris,
        tgl_kembali,
        kondisi_kembali,
        denda,
        waktu_hapus,
        dihapus_oleh
    ) VALUES (
        OLD.id_pinjam,
        OLD.no_inventaris,
        OLD.tgl_kembali,
        OLD.kondisi_kembali,
        OLD.denda,
        NOW(),
        CURRENT_USER()
    );
END$$

DELIMITER ;

-- Pengujian Trigger Q19: menghapus satu baris detail_pinjam lalu memeriksa tabel arsip
DELETE FROM detail_pinjam
WHERE id_pinjam = 'PJM2026011' AND no_inventaris = 'INV-FTII-005';

SELECT * FROM arsip_detail_pinjam;


-- ============================================================================
-- [Q20] DCL: CREATE USER, GRANT, DAN REVOKE (Bukti S13)
-- Membuat pengguna baru pustakawan_kel2, memberi hak SELECT pada view,
-- lalu mencabutnya kembali dengan REVOKE
-- ============================================================================
DROP USER IF EXISTS 'pustakawan_kel2'@'localhost';
CREATE USER 'pustakawan_kel2'@'localhost' IDENTIFIED BY 'PerpusKel2_2026!';

-- Memberikan hak akses terbatas (hanya SELECT pada vw_rekap_peminjaman)
GRANT SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman TO 'pustakawan_kel2'@'localhost';
FLUSH PRIVILEGES;

-- Menampilkan hak akses setelah GRANT
SHOW GRANTS FOR 'pustakawan_kel2'@'localhost';

-- ============================================================================
-- CATATAN PENGUJIAN DUA KONEKSI UNTUK BUKTI S13 (jalankan pada terminal ke-2):
--   1. Sebelum REVOKE dijalankan oleh root, login di terminal ke-2:
--      mysql -u pustakawan_kel2 -pPerpusKel2_2026! praktikum_sbd_kel2
--      SELECT * FROM vw_rekap_peminjaman LIMIT 5;   --> BERHASIL
--      SELECT * FROM anggota;                       --> DITOLAK (tidak diberi GRANT)
--   2. Setelah diuji, kembali ke koneksi root dan jalankan perintah REVOKE di bawah:
-- ============================================================================
REVOKE SELECT ON praktikum_sbd_kel2.vw_rekap_peminjaman FROM 'pustakawan_kel2'@'localhost';
FLUSH PRIVILEGES;

-- Menampilkan hak akses setelah REVOKE
SHOW GRANTS FOR 'pustakawan_kel2'@'localhost';

--   3. Pada terminal ke-2 (pustakawan_kel2), jalankan kembali:
--      SELECT * FROM vw_rekap_peminjaman LIMIT 5;
--      --> ERROR 1142 (42000): SELECT command denied to user 'pustakawan_kel2'@'localhost'


-- ============================================================================
-- LAMPIRAN BAB 6: SKENARIO UJI KONKURENSI TOPIK 2 (UNCOMMITTED UPDATE / DIRTY READ)
-- Fokus implementasi Kelompok 2 (Halaman 5 PDF):
-- "Dua transaksi peminjaman atas eksemplar yang sama, di mana satu transaksi
--  belum melakukan commit ketika transaksi lain membaca status eksemplar."
--
-- Jalankan pada DUA jendela/sesi klien MySQL berbeda:
--
-- [SESI A - Petugas Loket 1]
-- USE praktikum_sbd_kel2;
-- START TRANSACTION;
-- UPDATE eksemplar SET status_eksemplar = 'dipinjam' WHERE no_inventaris = 'INV-FTII-001';
-- -- (Jangan COMMIT dulu!)
--
-- [SESI B - Petugas Loket 2]
-- USE praktikum_sbd_kel2;
-- -- 1) Uji dengan READ UNCOMMITTED (memperlihatkan fenomena Dirty Read / Uncommitted Update):
-- SET SESSION TRANSACTION ISOLATION LEVEL READ UNCOMMITTED;
-- START TRANSACTION;
-- SELECT no_inventaris, status_eksemplar FROM eksemplar WHERE no_inventaris = 'INV-FTII-001';
-- -- Hasil Sesi B: terbaca 'dipinjam' padahal Sesi A belum COMMIT!
-- COMMIT;
--
-- [SESI A - Membatalkan transaksi]
-- ROLLBACK;
-- -- Status sebenarnya kembali menjadi 'tersedia', sehingga pembacaan Sesi B tadi tidak valid!
--
-- -- 2) Solusi Pencegahan (REPEATABLE READ + Locking SELECT ... FOR UPDATE):
-- SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ;
-- START TRANSACTION;
-- SELECT no_inventaris, status_eksemplar FROM eksemplar WHERE no_inventaris = 'INV-FTII-001' FOR UPDATE;
-- -- Baris dikunci (row-level lock InnoDB) hingga transaksi selesai (COMMIT/ROLLBACK).
-- ============================================================================
