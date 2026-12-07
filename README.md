# Sistem Informasi Perpustakaan Fakultas (SIMPUS) — Kelompok 2

Aplikasi berbasis web dan skrip basis data MySQL untuk **Tugas Kelompok Praktikum Sistem Basis Data (03015028)** Kelas **3F** Semester Gasal 2026/2027, Program Studi Teknik Informatika FTII UHAMKA.

## Susunan Anggota Kelompok 2 (Topik 2)
1. **2203015120** — Putri Ramadhan *(Teori)*
2. **2403015077** — Fathimah Ismaili *(Teori + Praktikum)*
3. **2503015008** — Irfandi Abdillah *(Teori + Praktikum)*
4. **2503015068** — Gerald Abidzar Al Gifari *(Teori + Praktikum)*
5. **2503015089** — Wildan Malaki *(Teori + Praktikum)*

---

## Struktur Berkas Proyek
- `SBD3F_Kelompok2_Praktikum_Perpustakaan.sql` — Skrip SQL utama siap kumpul ke OLU UHAMKA (mencakup **Q1 s.d. Q20**, DDL, DML, JOIN, Subquery, View, Trigger `AFTER DELETE`, DCL `GRANT/REVOKE`, dan panduan skenario konkurensi *Uncommitted Update*).
- `config/database.php` — Konfigurasi koneksi PDO MySQL (`praktikum_sbd_kel2`) serta fitur inisialisasi/reset otomatis dari berkas `.sql`.
- `index.php` — Dashboard ringkasan statistik perpustakaan & pembacaan `VIEW vw_rekap_peminjaman`.
- `peminjaman.php` — Modul transaksi sirkulasi peminjaman (dilengkapi transaksi ACID + `SELECT ... FOR UPDATE`), pengembalian otomatis hitung denda, dan uji penghapusan item pemicu Trigger `Q19`.
- `buku.php` — CRUD katalog master buku (`buku`) dan eksemplar fisik lintas cabang fakultas (`eksemplar`).
- `anggota.php` — CRUD anggota perpustakaan (`anggota`, termasuk relasi perekomendasi `SELF JOIN`) dan pengaturan `tarif_denda`.
- `arsip.php` — Pemantauan tabel `arsip_detail_pinjam` (hasil Trigger `AFTER DELETE`) dan pengelolaan `jadwal_piket_cabang` (*composite key* ke-2).
- `praktikum_sql.php` — Laboratorium interaktif untuk menjalankan dan memverifikasi butir query `Q1–Q20` secara langsung di antarmuka web.

---

## Cara Menjalankan di Laragon / XAMPP
1. Pastikan **Apache/Nginx** dan **MySQL 8.x** pada Laragon sudah aktif (**Start All**).
2. Buka browser dan akses:
   - `http://localhost/sbd-kelompok2` atau `http://sbd-kelompok2.test`
3. Bila database `praktikum_sbd_kel2` belum dibuat, klik tombol **"Inisialisasi Database Otomatis Sekarang"** pada halaman login (atau jalankan `SBD3F_Kelompok2_Praktikum_Perpustakaan.sql` melalui terminal MySQL / phpMyAdmin).
4. Login menggunakan salah satu akun petugas demo:
   - **Username:** `admin` / `irfandi` / `gerald` / `wildan` / `putri`
   - **Kata Sandi:** `admin123`
