-- ============================================================================
-- Tambahan koleksi buku asli untuk database BookBase yang SUDAH berjalan.
-- Jalankan sekali lewat phpMyAdmin / MySQL client pada database aplikasi.
-- Aman dijalankan ulang: baris yang sudah ada dilewati (INSERT IGNORE).
-- (Impor baru dari file SQL utama sudah otomatis berisi data ini.)
-- ============================================================================

SET NAMES utf8mb4;

-- Tambahan koleksi: 20 buku asli terbitan Indonesia (4 judul per kategori), masing-masing 2 eksemplar tersedia
INSERT IGNORE INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES
('BK009', '978-602-6232-66-3', 'Basis Data (Edisi Revisi Ketiga)', 'Fathansyah', 'SBD', 'Informatika Bandung', 2018),
('BK010', '978-602-02-6225-3', 'Database Design: Case Study All in One', 'Indrajani', 'SBD', 'Elex Media Komputindo', 2015),
('BK011', '978-602-04-7790-9', 'Database Design All in One: Theory, Practice, and Case Study', 'Indrajani', 'SBD', 'Elex Media Komputindo', 2018),
('BK012', '979-763-824-3', 'Strategi Perancangan dan Pengelolaan Basis Data', 'Kusrini', 'SBD', 'Andi', 2007),
('BK013', '978-602-1514-91-7', 'Algoritma dan Pemrograman dalam Bahasa Pascal, C, dan C++', 'Rinaldi Munir, Leony Lidya', 'ALG', 'Informatika Bandung', 2016),
('BK014', '978-602-6232-13-7', 'Matematika Diskrit (Revisi Keenam)', 'Rinaldi Munir', 'ALG', 'Informatika Bandung', 2016),
('BK015', '978-602-1514-92-4', 'Metode Numerik (Revisi Keempat)', 'Rinaldi Munir', 'ALG', 'Informatika Bandung', 2015),
('BK016', '978-602-8759-08-3', 'Modul Pembelajaran Struktur Data', 'Rosa A.S., M. Shalahuddin', 'ALG', 'Modula', 2010),
('BK017', '978-602-8758-77-2', 'Cisco CCNA & Jaringan Komputer (Edisi Revisi)', 'Iwan Sofana', 'JAR', 'Informatika Bandung', 2012),
('BK018', '978-602-8758-79-6', 'Cisco CCNP dan Jaringan Komputer', 'Iwan Sofana', 'JAR', 'Informatika Bandung', 2012),
('BK019', '979-763-003-X', 'Pengantar Jaringan Komputer', 'Melwin Syafrizal', 'JAR', 'Andi', 2005),
('BK020', '978-623-7131-05-2', 'Kriptografi (Edisi Kedua)', 'Rinaldi Munir', 'JAR', 'Informatika Bandung', 2019),
('BK021', '978-602-1514-05-4', 'Rekayasa Perangkat Lunak Terstruktur dan Berorientasi Objek', 'Rosa A.S., M. Shalahuddin', 'RPL', 'Informatika Bandung', 2013),
('BK022', '979-731-560-6', 'Analisis dan Desain Sistem Informasi: Pendekatan Terstruktur Teori dan Praktik Aplikasi Bisnis', 'Jogiyanto Hartono', 'RPL', 'Andi', 2005),
('BK023', '978-979-29-0216-7', 'Analisis dan Perancangan Sistem Informasi untuk Keunggulan Bersaing Perusahaan dan Organisasi Modern', 'Hanif Al Fatta', 'RPL', 'Andi', 2007),
('BK024', '978-979-29-2158-8', 'Pengenalan Sistem Informasi (Edisi Revisi)', 'Abdul Kadir', 'RPL', 'Andi', 2014),
('BK025', '978-602-1514-44-3', 'Artificial Intelligence: Searching, Reasoning, Planning dan Learning (Edisi Revisi Kedua)', 'Suyanto', 'AI', 'Informatika Bandung', 2014),
('BK026', '978-602-6232-78-6', 'Machine Learning Tingkat Dasar dan Lanjut', 'Suyanto', 'AI', 'Informatika Bandung', 2018),
('BK027', '979-3289-19-8', 'Artificial Intelligence (Teknik dan Aplikasinya)', 'Sri Kusumadewi', 'AI', 'Graha Ilmu', 2003),
('BK028', '978-979-29-0809-1', 'Algoritma Data Mining', 'Kusrini, Emha Taufiq Luthfi', 'AI', 'Andi', 2009);

INSERT IGNORE INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES
('INV-FTII-015', 'BK009', 'FTII', 'tersedia', 'RAK-A05', '2021-02-01'),
('INV-FTII-016', 'BK009', 'FEB', 'tersedia', 'RAK-A05', '2021-02-01'),
('INV-FTII-017', 'BK010', 'FTII', 'tersedia', 'RAK-A06', '2021-03-08'),
('INV-FTII-018', 'BK010', 'FKIP', 'tersedia', 'RAK-A06', '2021-03-08'),
('INV-FTII-019', 'BK011', 'FTII', 'tersedia', 'RAK-A07', '2021-04-15'),
('INV-FTII-020', 'BK011', 'FFS', 'tersedia', 'RAK-A07', '2021-04-15'),
('INV-FTII-021', 'BK012', 'FTII', 'tersedia', 'RAK-A08', '2021-05-22'),
('INV-FTII-022', 'BK012', 'FEB', 'tersedia', 'RAK-A08', '2021-05-22'),
('INV-FTII-023', 'BK013', 'FTII', 'tersedia', 'RAK-B05', '2021-06-02'),
('INV-FTII-024', 'BK013', 'FKIP', 'tersedia', 'RAK-B05', '2021-06-02'),
('INV-FTII-025', 'BK014', 'FTII', 'tersedia', 'RAK-B06', '2021-07-09'),
('INV-FTII-026', 'BK014', 'FFS', 'tersedia', 'RAK-B06', '2021-07-09'),
('INV-FTII-027', 'BK015', 'FTII', 'tersedia', 'RAK-B07', '2021-08-16'),
('INV-FTII-028', 'BK015', 'FEB', 'tersedia', 'RAK-B07', '2021-08-16'),
('INV-FTII-029', 'BK016', 'FTII', 'tersedia', 'RAK-B08', '2021-09-23'),
('INV-FTII-030', 'BK016', 'FKIP', 'tersedia', 'RAK-B08', '2021-09-23'),
('INV-FTII-031', 'BK017', 'FTII', 'tersedia', 'RAK-C05', '2021-10-03'),
('INV-FTII-032', 'BK017', 'FFS', 'tersedia', 'RAK-C05', '2021-10-03'),
('INV-FTII-033', 'BK018', 'FTII', 'tersedia', 'RAK-C06', '2021-02-10'),
('INV-FTII-034', 'BK018', 'FEB', 'tersedia', 'RAK-C06', '2021-02-10'),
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
('INV-FTII-051', 'BK027', 'FTII', 'tersedia', 'RAK-E07', '2021-02-19'),
('INV-FTII-052', 'BK027', 'FEB', 'tersedia', 'RAK-E07', '2021-02-19'),
('INV-FTII-053', 'BK028', 'FTII', 'tersedia', 'RAK-E08', '2021-03-26'),
('INV-FTII-054', 'BK028', 'FKIP', 'tersedia', 'RAK-E08', '2021-03-26');
