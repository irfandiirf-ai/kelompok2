<?php
/**
 * Bootstrap Dashboard Anggota (dipakai oleh semua halaman di folder member/*)
 * - Memastikan anggota sudah login
 * - Memproses aksi POST (pinjam koleksi, ubah profil, ubah password)
 * - Menyiapkan data profil, pinjaman aktif, riwayat, dan koleksi tersedia
 *
 * Halaman pemanggil wajib mendefinisikan $memberPage: 'dashboard' | 'pinjam' | 'riwayat' | 'profil'
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/book_cover.php';

$memberPage = $memberPage ?? 'dashboard';
requireMemberLogin(url('member/' . $memberPage . '/'));

$pdo = getDb();
if (!$pdo) {
    redirectTo('beranda/');
}

$idAnggota = currentMember()['id_anggota'];

/* ============================== AKSI POST ============================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'pinjam_koleksi') {
            $inventaris = $_POST['no_inventaris'] ?? [];
            if (is_string($inventaris)) {
                $inventaris = [$inventaris];
            }
            $inventaris = array_values(array_unique(array_filter($inventaris)));

            if (empty($inventaris)) {
                throw new RuntimeException('Pilih minimal satu eksemplar buku yang ingin dipinjam.');
            }
            if (count($inventaris) > 3) {
                throw new RuntimeException('Maksimal peminjaman dalam satu transaksi adalah 3 eksemplar.');
            }

            $pdo->beginTransaction();

            $stAktif = $pdo->prepare('
                SELECT COUNT(*)
                FROM peminjaman AS p
                INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
                WHERE p.id_anggota = ? AND dp.tgl_kembali IS NULL
            ');
            $stAktif->execute([$idAnggota]);
            $jmlAktif = (int) $stAktif->fetchColumn();

            if (($jmlAktif + count($inventaris)) > 4) {
                throw new RuntimeException("Kuota pinjaman aktif maksimal 4 eksemplar. Saat ini Anda masih meminjam {$jmlAktif} eksemplar.");
            }

            // Masa pinjam diambil dari TARIF_DENDA sesuai jenis_anggota
            $stTarif = $pdo->prepare('
                SELECT td.masa_pinjam_hari
                FROM anggota AS a
                INNER JOIN tarif_denda AS td ON a.jenis_anggota = td.jenis_anggota
                WHERE a.id_anggota = ?
            ');
            $stTarif->execute([$idAnggota]);
            $masaPinjam = (int) ($stTarif->fetchColumn() ?: 7);

            // Kunci baris eksemplar untuk mencegah uncommitted update / peminjaman ganda
            $stLock = $pdo->prepare('SELECT status_eksemplar, kd_cabang FROM eksemplar WHERE no_inventaris = ? FOR UPDATE');
            $cabangUtama = 'FTII';
            foreach ($inventaris as $idx => $noInv) {
                $stLock->execute([$noInv]);
                $eksRow = $stLock->fetch();
                if (!$eksRow) {
                    throw new RuntimeException("Nomor inventaris {$noInv} tidak ditemukan.");
                }
                if ($eksRow['status_eksemplar'] !== 'tersedia') {
                    throw new RuntimeException("Eksemplar {$noInv} sedang tidak tersedia (status: {$eksRow['status_eksemplar']}).");
                }
                if ($idx === 0) {
                    $cabangUtama = $eksRow['kd_cabang'];
                }
            }

            $stPtg = $pdo->prepare('SELECT id_petugas FROM petugas WHERE cabang_tugas = ? ORDER BY id_petugas ASC LIMIT 1');
            $stPtg->execute([$cabangUtama]);
            $idPetugas = $stPtg->fetchColumn() ?: 'PTG01';

            $idPinjamBaru  = generateNextIdPinjam($pdo);
            $tglPinjam     = date('Y-m-d');
            $tglJatuhTempo = date('Y-m-d', strtotime("+{$masaPinjam} days"));

            $pdo->prepare('
                INSERT INTO peminjaman (id_pinjam, id_anggota, id_petugas, tgl_pinjam, tgl_jatuh_tempo, status_pinjam, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $idPinjamBaru,
                $idAnggota,
                $idPetugas,
                $tglPinjam,
                $tglJatuhTempo,
                'dipinjam',
                'Peminjaman mandiri via Portal Anggota',
            ]);

            $stInsDetail = $pdo->prepare('
                INSERT INTO detail_pinjam (id_pinjam, no_inventaris, tgl_kembali, kondisi_kembali, denda)
                VALUES (?, ?, NULL, NULL, 0.00)
            ');
            $stUpdEks = $pdo->prepare("UPDATE eksemplar SET status_eksemplar = 'dipinjam' WHERE no_inventaris = ?");

            foreach ($inventaris as $noInv) {
                $stInsDetail->execute([$idPinjamBaru, $noInv]);
                $stUpdEks->execute([$noInv]);
            }

            $pdo->commit();
            setFlash('success', "Peminjaman berhasil dicatat ({$idPinjamBaru}). Jatuh tempo pengembalian: " . formatTanggal($tglJatuhTempo) . '.');
            redirectTo('member/dashboard/');
        }

        if ($action === 'update_profil') {
            $namaBaru   = trim($_POST['nama_anggota'] ?? '');
            $emailBaru  = strtolower(trim($_POST['email'] ?? ''));
            $telpBaru   = trim($_POST['no_telepon'] ?? '');
            $alamatBaru = trim($_POST['alamat'] ?? '');

            if ($namaBaru === '' || $emailBaru === '') {
                throw new RuntimeException('Nama lengkap dan email tidak boleh kosong.');
            }

            $pdo->prepare('
                UPDATE anggota
                SET nama_anggota = ?, email = ?, no_telepon = ?, alamat = ?
                WHERE id_anggota = ?
            ')->execute([
                $namaBaru,
                $emailBaru,
                $telpBaru !== '' ? $telpBaru : null,
                $alamatBaru !== '' ? $alamatBaru : null,
                $idAnggota,
            ]);

            $_SESSION['anggota']['nama_anggota'] = $namaBaru;
            $_SESSION['anggota']['email'] = $emailBaru;

            setFlash('success', 'Profil keanggotaan Anda berhasil diperbarui.');
            redirectTo('member/profil/');
        }

        if ($action === 'ubah_password') {
            $passLama = $_POST['password_lama'] ?? '';
            $passBaru = $_POST['password_baru'] ?? '';
            $passKonf = $_POST['password_konfirmasi'] ?? '';

            $stCek = $pdo->prepare('SELECT password_hash FROM anggota WHERE id_anggota = ?');
            $stCek->execute([$idAnggota]);
            $currHash = $stCek->fetchColumn();

            if (!$currHash || !password_verify($passLama, $currHash)) {
                throw new RuntimeException('Password saat ini tidak sesuai.');
            }
            if (strlen($passBaru) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }
            if ($passBaru !== $passKonf) {
                throw new RuntimeException('Konfirmasi password baru tidak cocok.');
            }

            $pdo->prepare('UPDATE anggota SET password_hash = ? WHERE id_anggota = ?')
                ->execute([password_hash($passBaru, PASSWORD_BCRYPT), $idAnggota]);

            setFlash('success', 'Password akun anggota Anda berhasil diperbarui.');
            redirectTo('member/profil/');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e->getMessage());
        redirectTo($action === 'pinjam_koleksi' ? 'member/pinjam/' : 'member/profil/');
    }
}

/* ============================== DATA HALAMAN ============================== */

// Profil ANGGOTA + aturan TARIF_DENDA + perekomendasi (SELF JOIN)
$stProfil = $pdo->prepare('
    SELECT a.*, td.tarif_per_hari, td.masa_pinjam_hari, td.maks_denda, r.nama_anggota AS nama_perekomendasi
    FROM anggota AS a
    INNER JOIN tarif_denda AS td ON a.jenis_anggota = td.jenis_anggota
    LEFT JOIN anggota AS r ON a.id_perekomendasi = r.id_anggota
    WHERE a.id_anggota = ?
');
$stProfil->execute([$idAnggota]);
$profil = $stProfil->fetch();

if (!$profil) {
    unset($_SESSION['anggota']);
    redirectTo('login/');
}

// PEMINJAMAN + DETAIL_PINJAM + EKSEMPLAR + BUKU
$stPinjaman = $pdo->prepare('
    SELECT
        p.id_pinjam, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status_pinjam, p.id_petugas,
        pt.nama_petugas,
        dp.no_inventaris, dp.tgl_kembali, dp.kondisi_kembali, dp.denda,
        e.lokasi_rak, e.kd_cabang,
        b.kd_buku, b.isbn, b.judul, b.penulis, b.kd_kategori, b.penerbit
    FROM peminjaman AS p
    INNER JOIN detail_pinjam AS dp ON p.id_pinjam = dp.id_pinjam
    INNER JOIN eksemplar AS e ON dp.no_inventaris = e.no_inventaris
    INNER JOIN buku AS b ON e.kd_buku = b.kd_buku
    LEFT JOIN petugas AS pt ON p.id_petugas = pt.id_petugas
    WHERE p.id_anggota = ?
    ORDER BY dp.tgl_kembali IS NULL DESC, p.tgl_pinjam DESC, p.id_pinjam DESC
');
$stPinjaman->execute([$idAnggota]);
$semuaPinjaman = $stPinjaman->fetchAll();

$pinjamanAktif = [];
$totalRiwayat = count($semuaPinjaman);
$totalDendaFinal = 0.0;
$totalEstimasiTelat = 0.0;
$nearestDue = null;

foreach ($semuaPinjaman as &$item) {
    $item['sisa_hari'] = null;
    $item['estimasi_denda'] = 0.0;

    if ($item['tgl_kembali'] === null) {
        $selisih = (int) floor((strtotime($item['tgl_jatuh_tempo']) - strtotime(date('Y-m-d'))) / 86400);
        $item['sisa_hari'] = $selisih;
        if ($selisih < 0) {
            $item['estimasi_denda'] = min((float) $profil['maks_denda'], abs($selisih) * (float) $profil['tarif_per_hari']);
            $totalEstimasiTelat += $item['estimasi_denda'];
        }
        if ($nearestDue === null || strtotime($item['tgl_jatuh_tempo']) < strtotime($nearestDue)) {
            $nearestDue = $item['tgl_jatuh_tempo'];
        }
        $pinjamanAktif[] = $item;
    } else {
        $totalDendaFinal += (float) $item['denda'];
    }
}
unset($item);

// Eksemplar berstatus tersedia (untuk halaman pinjam & rekomendasi)
$qCari = trim($_GET['q'] ?? '');
$sqlReady = "
    SELECT e.no_inventaris, e.kd_cabang, e.lokasi_rak, e.tgl_pengadaan,
           b.kd_buku, b.isbn, b.judul, b.penulis, b.kd_kategori, b.penerbit, b.tahun_terbit
    FROM eksemplar AS e
    INNER JOIN buku AS b ON e.kd_buku = b.kd_buku
    WHERE e.status_eksemplar = 'tersedia'
";
$readyParams = [];
if ($qCari !== '' && $memberPage === 'pinjam') {
    $sqlReady .= ' AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.kd_kategori LIKE ? OR e.no_inventaris LIKE ?)';
    for ($i = 0; $i < 4; $i++) {
        $readyParams[] = "%$qCari%";
    }
}
$sqlReady .= ' ORDER BY b.tahun_terbit DESC, e.no_inventaris ASC';
$stReady = $pdo->prepare($sqlReady);
$stReady->execute($readyParams);
$koleksiTersedia = $stReady->fetchAll();

$activePublicNav = match ($memberPage) {
    'riwayat' => 'riwayat',
    'profil'  => 'profil',
    default   => 'pustaka',
};
