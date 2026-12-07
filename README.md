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
│   └── css/style.css             # Sistem desain BookBase
├── config/
│   └── database.php              # Koneksi PDO & parser .env
├── database/
│   ├── SBD3F_Kelompok2_Praktikum_Perpustakaan.sql   # Skrip resmi OLU UHAMKA (Q1-Q20)
│   └── database_hosting.sql                         # Skrip impor khusus Shared Hosting
├── includes/                     # Komponen layout, otentikasi, & cover buku 3D
├── beranda/index.php             # Halaman Jelajahi Pengunjung (3-kolom BookBase)
├── katalog/index.php             # Halaman Katalog Buku & Peminjaman
├── layanan/index.php             # Halaman Prosedur & Tarif Denda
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
    └── query/index.php           # Verifikasi Interaktif Query Q1–Q20
```

## Akun Pengujian
- **Anggota Peminjam:** `AGT002` (atau `AGT001`–`AGT008`) / Password: `anggota123`
- **Petugas / Admin:** `admin` (atau `irfandi`, `gerald`, `wildan`, `putri`) / Password: `admin123`
