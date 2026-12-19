-- ============================================================================
-- Tambahan koleksi buku asli untuk database BookBase yang SUDAH berjalan.
-- Jalankan sekali lewat phpMyAdmin / MySQL client pada database aplikasi.
-- Aman dijalankan ulang: baris yang sudah ada dilewati (INSERT IGNORE).
-- (Impor baru dari file SQL utama sudah otomatis berisi data ini.)
-- ============================================================================

SET NAMES utf8mb4;

-- Tambahan koleksi: 20 buku asli yang beredar (4 judul per kategori), masing-masing 2 eksemplar tersedia
INSERT IGNORE INTO buku (kd_buku, isbn, judul, penulis, kd_kategori, penerbit, tahun_terbit) VALUES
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

INSERT IGNORE INTO eksemplar (no_inventaris, kd_buku, kd_cabang, status_eksemplar, lokasi_rak, tgl_pengadaan) VALUES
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
