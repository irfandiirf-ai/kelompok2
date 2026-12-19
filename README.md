# Sistem Informasi Perpustakaan Fakultas (BookBase FTII) — Kelompok 2

Aplikasi berbasis web dan skrip basis data MySQL untuk **Tugas Kelompok Praktikum Sistem Basis Data (03015028)** Kelas **3F** Semester Gasal 2026/2027, Program Studi Teknik Informatika FTII UHAMKA.

## Struktur Folder Modular
```text
sbd-kelompok2/
├── index.php                     # Redirect ke /beranda/
├── .env.example                  # Template konfigurasi database
├── .gitignore                    # Mengabaikan .env & berkas sementara
├── .htaccess                     # Proteksi akses publik ke .env
├── assets/
│   ├── css/style.css             # Sistem desain BookBase
│   ├── js/motion.js              # Motion aksesibel berbasis IntersectionObserver
│   └── img/ftii-uhamka.webp      # Logo FTII UHAMKA
├── foto_team/                    # Foto anggota tim untuk halaman About
├── config/
│   └── database.php              # Koneksi PDO & parser .env
├── database/
│   ├── SBD3F_Kelompok2_Praktikum_Perpustakaan.sql   # Skrip resmi OLU UHAMKA (Q1-Q20)
│   └── database_hosting.sql                         # Skrip impor khusus Shared Hosting
├── includes/                     # Komponen layout, otentikasi, & cover buku 3D
├── data/                         # Data tim hasil edit admin (tim.json, tidak di-commit)
├── beranda/index.php             # Halaman Jelajahi Pengunjung (3-kolom BookBase)
├── katalog/index.php             # Halaman Katalog Buku & Peminjaman
├── layanan/index.php             # Halaman Prosedur & Tarif Denda
├── about/index.php               # Halaman Tentang BookBase & Tim Pengembang
├── login/index.php               # Halaman Login (Anggota & Petugas Admin)
├── daftar/index.php              # Halaman Registrasi Akun Anggota Baru
├── logout/index.php              # Proses Logout
├── member/                       # Area Dashboard Anggota (Peminjam)
│   ├── dashboard/index.php       # Pustaka Saya & Ringkasan Pinjaman
│   ├── pinjam/index.php          # Form Peminjaman Multi-Eksemplar
│   ├── riwayat/index.php         # Riwayat Peminjaman & Denda
│   └── profil/index.php          # Biodata Anggota & Ubah Password
└── admin/                        # Area Dashboard Admin / Petugas
    ├── dashboard/index.php       # Ringkasan Operasional Admin
    ├── sirkulasi/index.php       # Layanan Peminjaman & Pengembalian Buku
    ├── buku/index.php            # CRUD Katalog Buku & Eksemplar
    ├── anggota/index.php         # CRUD Anggota & Tarif Denda
    ├── arsip/index.php           # Log Arsip Trigger (Q19) & Jadwal Piket
    ├── tim/index.php             # Kelola profil Tim BookBase (halaman Tentang)
    └── query/index.php           # Verifikasi Interaktif Query Q1–Q20
```

## Jalankan Lokal

1. Aktifkan MySQL melalui XAMPP atau Laragon.
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan kredensial database bila diperlukan.
3. Jalankan PHP dari root proyek:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t .
```

4. Buka `http://127.0.0.1:8080/`.
5. Jika database belum diinisialisasi, gunakan tombol **Muat Database Awal** pada halaman yang tersedia.

Default lokal aplikasi memakai:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `praktikum_sbd_kel2`
- User: `root`

Jangan commit `.env` atau kredensial nyata ke repository.

## Struktur dan Kontribusi

- `config/database.php` dan `database/*.sql` menjadi tanggung jawab konfigurasi database; jangan mengubah schema tanpa koordinasi tim.
- `includes/` berisi layout dan komponen bersama.
- Folder beranda, katalog, layanan, login, daftar, member, dan admin memuat halaman aplikasi.
- `Paket-Referensi-Mockup-BookBase/` hanya dipakai sebagai referensi desain dan sudah diabaikan oleh Git.
