-- ============================================================================
-- BERKAS IMPOR KHUSUS SHARED HOSTING (HOSTINGER / CPANEL PHPMYADMIN)
-- Sistem Informasi Perpustakaan - Kelompok 2 (SBD Kelas 3F FTII UHAMKA)
--
-- CARA IMPOR DI PHPMYADMIN HOSTING:
--   1. Klik nama database Anda terlebih dahulu di panel kiri phpMyAdmin
--      (misal: u834983576_perpus atau nama database hosting Anda).
--   2. Buka tab "Impor" (Import), pilih berkas "database_hosting.sql" ini,
--      lalu klik "Kirim" / "Import".
--
-- Catatan: Untuk pengumpulan tugas ke OLU UHAMKA (MySQL Lokal root), tetap
-- gunakan berkas resmi: SBD3F_Kelompok2_Praktikum_Perpustakaan.sql
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TRIGGER IF EXISTS trg_after_delete_detail_pinjam;
DROP VIEW IF EXISTS vw_rekap_peminjaman;

DROP TABLE IF EXISTS arsip_detail_pinjam;
DROP TABLE IF EXISTS detail_pinjam;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS jadwal_piket_cabang;
DROP TABLE IF EXISTS petugas;
DROP TABLE IF EXISTS eksemplar;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS tarif_denda;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Inti Master: tarif_denda
CREATE TABLE tarif_denda (
    jenis_anggota    ENUM('mahasiswa', 'mahasiswa_s2', 'mahasiswa_s3', 'dosen', 'tendik') NOT NULL,
    tarif_per_hari   DECIMAL(10, 2) NOT NULL,
    masa_pinjam_hari INT            NOT NULL,
    maks_denda       DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (jenis_anggota),
    CONSTRAINT chk_tarif_positif CHECK (tarif_per_hari >= 0),
    CONSTRAINT chk_masa_pinjam   CHECK (masa_pinjam_hari > 0),
    CONSTRAINT chk_maks_denda    CHECK (maks_denda >= tarif_per_hari)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Inti Master: anggota
CREATE TABLE anggota (
    id_anggota       VARCHAR(12)  NOT NULL,
    nama_anggota     VARCHAR(100) NOT NULL,
    no_induk         VARCHAR(20)  NULL,
    email            VARCHAR(100) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    no_telepon       VARCHAR(20)  NULL,
    jenis_anggota    ENUM('mahasiswa', 'mahasiswa_s2', 'mahasiswa_s3', 'dosen', 'tendik') NOT NULL,
    kd_fakultas      VARCHAR(10)  NOT NULL,
    alamat           VARCHAR(200) NULL,
    tgl_daftar       DATE         NOT NULL,
    id_perekomendasi VARCHAR(12)  NULL,
    PRIMARY KEY (id_anggota),
    CONSTRAINT uq_anggota_email UNIQUE (email),
    CONSTRAINT uq_anggota_no_induk UNIQUE (no_induk),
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
    CONSTRAINT uq_buku_isbn   UNIQUE (isbn),
    CONSTRAINT chk_tahun_buku CHECK (tahun_terbit BETWEEN 1950 AND 2100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_buku_kategori ON buku (kd_kategori);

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

-- 5. Tabel Pendukung Master: petugas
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

-- 6. Tabel Pendukung Composite Key ke-2: jadwal_piket_cabang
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
    id_pinjam       VARCHAR(12)  NOT NULL,
    id_anggota      VARCHAR(12)  NOT NULL,
    id_petugas      VARCHAR(10)  NOT NULL,
    tgl_pinjam      DATE         NOT NULL,
    tgl_jatuh_tempo DATE         NOT NULL,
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

CREATE INDEX idx_peminjaman_status ON peminjaman (status_pinjam);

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

-- 9. Tabel Pendukung Arsip Trigger: arsip_detail_pinjam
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
-- DATA AWAL (SEED DATA)
-- ============================================================================

INSERT INTO tarif_denda (jenis_anggota, tarif_per_hari, masa_pinjam_hari, maks_denda) VALUES
('mahasiswa', 2000.00,  7,  50000.00),
('dosen',     1000.00, 14,  50000.00),
('tendik',    1500.00, 10,  45000.00),
('mahasiswa_s2', 2000.00, 10,  50000.00),
('mahasiswa_s3', 1500.00, 14,  45000.00);

-- Password default seluruh anggota uji: anggota123
INSERT INTO anggota (id_anggota, nama_anggota, no_induk, email, password_hash, no_telepon, jenis_anggota, kd_fakultas, alamat, tgl_daftar, id_perekomendasi) VALUES
('AGT001', 'Raka Pratama Putra',    '0310018501', 'raka.pratama@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010001', 'dosen',     'FTII', 'Jl. Tanah Merdeka No. 10, Jakarta Timur', '2024-02-10', NULL),
('AGT002', 'Nadia Kusuma Wardhani', '2503010002', 'nadia.kusuma@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010002', 'mahasiswa', 'FTII', 'Jl. Raya Bogor KM 22, Jakarta Timur',     '2025-09-01', 'AGT001'),
('AGT003', 'Bagas Adi Saputra',     '2502020003', 'bagas.saputra@simulasi.ac.id',  '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010003', 'mahasiswa', 'FEB',  'Jl. Condet Raya No. 45, Jakarta Timur',   '2025-09-03', 'AGT001'),
('AGT004', 'Siti Rahmawati',        '2406150004', 'siti.rahmawati@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010004', 'tendik',    'FKIP', 'Jl. Pasar Rebo No. 18, Jakarta Timur',    '2024-06-15', NULL),
('AGT005', 'Dimas Arya Wibowo',     '2503010005', 'dimas.wibowo@simulasi.ac.id',   '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010005', 'mahasiswa', 'FTII', 'Jl. Kalisari No. 77, Jakarta Timur',      '2025-09-10', 'AGT002'),
('AGT006', 'Aulia Fitriani',        '2504050006', 'aulia.fitriani@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', NULL,           'mahasiswa', 'FFS',  NULL,                                      '2025-01-20', 'AGT004'),
('AGT007', 'Hendra Gunawan',        '0312017702', 'hendra.gunawan@simulasi.ac.id', '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', '081200010007', 'dosen',     'FTII', 'Jl. Margonda Raya No. 88, Depok',         '2026-01-12', NULL),
('AGT008', 'Larasati Maharani',     '2605060008', 'larasati.m@simulasi.ac.id',     '$2y$10$M6lpSA8vIPgKqh2gSccWQeMJbNDLJb5jw2OdOHg1Yp3vNmw3zC3ru', NULL,           'mahasiswa', 'FK',   'Jl. Cijantung No. 12, Jakarta Timur',     '2026-09-05', 'AGT002');

INSERT INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES
('BK001', '978-602-0001-01-1', 'Konsep Sistem Basis Data Modern',       'Fathansyah Putra',  'SBD', 'Informatika Bandung', 2022),
('BK002', '978-602-0001-02-8', 'Administrasi dan Optimasi MySQL 8',     'Adi Nugroho',       'SBD', 'Andi Offset',         2024),
('BK003', '978-602-0001-03-5', 'Algoritma dan Struktur Data Terapan',   'Rinaldi Munir',     'ALG', 'Informatika Bandung', 2021),
('BK004', '978-602-0001-04-2', 'Arsitektur Jaringan Komputer Kampus',   'Budi Raharjo',      'JAR', 'Elex Media',          2020),
('BK005', '978-602-0001-05-9', 'Rekayasa Perangkat Lunak Berbasis Web', 'Rosa Ariani',       'RPL', 'Modula Press',        2023),
('BK006', '978-602-0001-06-6', 'Pengantar Kecerdasan Buatan Generatif', 'Suyanto Pratama',   'AI',  'Informatika Bandung', 2025),
('BK007', '978-602-0001-07-3', 'Keamanan Jaringan dan Kriptografi',     'Onno Purbo',        'JAR', 'Andi Offset',         2023),
('BK008', '978-602-0001-08-0', 'Audit Sistem Informasi Perpustakaan',   'Jogiyanto Hartono', 'RPL', 'Salemba Empat',       2024);

INSERT INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES
('INV-FTII-001', 'BK001', 'FTII', 'tersedia',  'RAK-A01',          '2023-01-15'),
('INV-FTII-002', 'BK001', 'FTII', 'dipinjam',  'RAK-A01',          '2023-01-15'),
('INV-FTII-003', 'BK002', 'FTII', 'tersedia',  'RAK-A02',          '2024-03-10'),
('INV-FTII-004', 'BK002', 'FTII', 'dipinjam',  'RAK-A02',          '2024-03-10'),
('INV-FTII-005', 'BK003', 'FTII', 'tersedia',  'RAK-B01',          '2022-07-20'),
('INV-FTII-006', 'BK003', 'FEB',  'tersedia',  'RAK-B02',          '2022-07-20'),
('INV-FTII-007', 'BK004', 'FTII', 'perbaikan', 'RAK-PERBAIKAN-01', '2021-05-11'),
('INV-FTII-008', 'BK004', 'FKIP', 'tersedia',  'RAK-C02',          '2021-05-11'),
('INV-FTII-009', 'BK005', 'FTII', 'dipinjam',  'RAK-D01',          '2023-08-25'),
('INV-FTII-010', 'BK005', 'FEB',  'tersedia',  'RAK-D02',          '2023-08-25'),
('INV-FTII-011', 'BK006', 'FTII', 'tersedia',  'RAK-E01',          '2025-02-01'),
('INV-FTII-012', 'BK006', 'FTII', 'dipinjam',  'RAK-E01',          '2025-02-01'),
('INV-FTII-013', 'BK007', 'FTII', 'tersedia',  'RAK-C03',          '2023-11-09'),
('INV-FTII-014', 'BK007', 'FFS',  'hilang',    'RAK-C04',          '2023-11-09');

-- Password default seluruh petugas: admin123
INSERT INTO petugas (id_petugas, username, password_hash, nama_petugas, peran, cabang_tugas) VALUES
('PTG01', 'admin',   '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Fathimah Ismaili',         'admin',      'FTII'),
('PTG02', 'irfandi', '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Irfandi Abdillah',         'pustakawan', 'FTII'),
('PTG03', 'gerald',  '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Gerald Abidzar Al Gifari', 'pustakawan', 'FEB'),
('PTG04', 'wildan',  '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Wildan Malaki',            'pustakawan', 'FKIP'),
('PTG05', 'putri',   '$2y$10$sqLnBN7do8/BImToKKF4juXWeroP6NM1J9XpGNeZwrV1fURIWOz1q', 'Putri Ramadhan',           'pustakawan', 'FFS');

INSERT INTO jadwal_piket_cabang (id_petugas, kd_cabang, hari_piket, shift_jaga) VALUES
('PTG01', 'FTII', 'Senin',  'Pagi'),
('PTG02', 'FTII', 'Selasa', 'Pagi'),
('PTG02', 'FTII', 'Kamis',  'Siang'),
('PTG03', 'FEB',  'Rabu',   'Pagi'),
('PTG04', 'FKIP', 'Jumat',  'Pagi'),
('PTG05', 'FFS',  'Sabtu',  'Siang');

INSERT INTO peminjaman (id_pinjam, id_anggota, id_petugas, tgl_pinjam, tgl_jatuh_tempo, status_pinjam, catatan) VALUES
('PJM2026001', 'AGT002', 'PTG01', '2026-10-01', '2026-10-08', 'dikembalikan', 'Peminjaman referensi praktikum'),
('PJM2026002', 'AGT003', 'PTG03', '2026-10-05', '2026-10-12', 'dikembalikan', 'Terlambat 3 hari'),
('PJM2026003', 'AGT001', 'PTG02', '2026-10-10', '2026-10-24', 'dikembalikan', 'Bahan ajar dosen'),
('PJM2026004', 'AGT004', 'PTG04', '2026-10-15', '2026-10-25', 'dikembalikan', 'Terlambat 4 hari'),
('PJM2026005', 'AGT005', 'PTG01', '2026-11-01', '2026-11-08', 'dikembalikan', 'Terlambat 5 hari'),
('PJM2026006', 'AGT006', 'PTG05', '2026-11-05', '2026-11-12', 'dikembalikan', 'Terlambat 10 hari'),
('PJM2026007', 'AGT007', 'PTG02', '2026-11-10', '2026-11-13', 'dikembalikan', 'Pinjam untuk riset, terlambat 15 hari'),
('PJM2026008', 'AGT002', 'PTG01', '2026-11-18', '2026-11-25', 'terlambat',    'Belum dikembalikan melewati tenggat'),
('PJM2026009', 'AGT005', 'PTG02', '2026-11-20', '2026-11-27', 'terlambat',    'Masih dibawa mahasiswa'),
('PJM2026010', 'AGT003', 'PTG03', '2026-12-01', '2026-12-08', 'dipinjam',     'Sedang dipinjam aktif'),
('PJM2026011', 'AGT001', 'PTG01', '2026-12-02', '2026-12-16', 'dipinjam',     'Referensi penelitian akhir tahun');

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
('PJM2026011', 'INV-FTII-005', '2026-12-04', 'baik',         0.00);

-- ============================================================================
-- VIEW (Q18)
-- ============================================================================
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

-- ============================================================================
-- DATA AWAL ARSIP PENGHAPUSAN (Q19)
-- Catatan: Banyak layanan Shared Hosting (seperti Hostinger) menonaktifkan hak
-- SUPER untuk CREATE TRIGGER ketika binary logging aktif (Error #1419).
-- Oleh karena itu, data awal arsip diisi langsung agar impor phpMyAdmin 100%
-- berhasil, dan aplikasi PHP otomatis mengarsipkan penghapusan bila server
-- hosting membatasi pembuatan Trigger.
-- ============================================================================
DELETE FROM detail_pinjam
WHERE id_pinjam = 'PJM2026011' AND no_inventaris = 'INV-FTII-005';

INSERT INTO arsip_detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda, waktu_hapus, dihapus_oleh)
VALUES ('PJM2026011', 'INV-FTII-005', '2026-12-04', 'baik', 0.00, NOW(), CURRENT_USER());
