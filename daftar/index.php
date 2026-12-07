<?php
require_once dirname(__DIR__) . '/includes/auth.php';

if (isMemberLoggedIn()) {
    header('Location: ' . url('member/dashboard/'));
    exit;
}

$dbErr = null;
$pdo = getDb($dbErr);
$error = null;

$tarifList = [];
$nextIdAnggota = 'AGT009';
if ($pdo) {
    $tarifList = $pdo->query('SELECT * FROM tarif_denda ORDER BY masa_pinjam_hari DESC')->fetchAll();
    $nextIdAnggota = generateNextIdAnggota($pdo);
}

$old = [
    'nama_anggota'  => '',
    'email'         => '',
    'no_telepon'    => '',
    'jenis_anggota' => 'mahasiswa',
    'kd_fakultas'   => 'FTII',
    'alamat'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if (!$pdo) {
        $error = 'Database belum siap. Silakan muat database awal pada halaman login.';
    } elseif ($old['nama_anggota'] === '' || $old['email'] === '' || $old['kd_fakultas'] === '') {
        $error = 'Nama lengkap, email, dan fakultas wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal terdiri dari 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $idBaru = generateNextIdAnggota($pdo);
            $tglDaftar = date('Y-m-d');

            $st = $pdo->prepare('
                INSERT INTO anggota (id_anggota, nama_anggota, email, password_hash, no_telepon, jenis_anggota, kd_fakultas, alamat, tgl_daftar, id_perekomendasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)
            ');
            $st->execute([
                $idBaru,
                $old['nama_anggota'],
                strtolower($old['email']),
                password_hash($password, PASSWORD_BCRYPT),
                $old['no_telepon'] !== '' ? $old['no_telepon'] : null,
                $old['jenis_anggota'],
                strtoupper($old['kd_fakultas']),
                $old['alamat'] !== '' ? $old['alamat'] : null,
                $tglDaftar,
            ]);

            $_SESSION['anggota'] = [
                'id_anggota'    => $idBaru,
                'nama_anggota'  => $old['nama_anggota'],
                'email'         => strtolower($old['email']),
                'jenis_anggota' => $old['jenis_anggota'],
                'kd_fakultas'   => strtoupper($old['kd_fakultas']),
                'tgl_daftar'    => $tglDaftar,
            ];

            setFlash('success', "Pendaftaran berhasil! Nomor Anggota Anda adalah {$idBaru}. Selamat datang di Dashboard Anggota.");
            $redirect = $_SESSION['redirect_after_login'] ?? url('member/dashboard/');
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'uq_anggota_email') || str_contains($e->getMessage(), 'Duplicate')) {
                $error = 'Email tersebut sudah terdaftar sebagai anggota. Silakan masuk.';
            } else {
                $error = 'Gagal mendaftar: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#eef2f8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Daftar Akun Anggota — Perpustakaan FTII UHAMKA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(APP_ROOT . '/assets/css/style.css') ?: '2' ?>">
</head>
<body class="min-h-screen bg-[#eef2f8] flex flex-col items-center justify-center px-4 py-8">

    <div class="w-full max-w-[490px]">
        <div class="text-center mb-6">
            <a href="<?= url('beranda/') ?>" class="inline-flex items-center justify-center w-12 h-12 mb-3 rounded-2xl bg-[#0061ff] text-white shadow-lg shadow-blue-500/25">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <path d="M9 22V12h6v10"/>
                </svg>
            </a>
            <h1 class="text-xl font-bold text-[#0b1b3d] tracking-tight">Daftar Anggota BookBase</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar keanggotaan untuk meminjam koleksi buku lintas cabang</p>
        </div>

        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6 sm:p-7">
            <?php if ($error): ?>
                <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-3.5">
                <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                    <span class="text-slate-500">Nomor Anggota Otomatis (<code class="font-mono-code">id_anggota</code>)</span>
                    <span class="font-mono-code font-bold text-slate-900"><?= e($nextIdAnggota) ?></span>
                </div>

                <div>
                    <label class="inst-label">Nama Lengkap</label>
                    <input type="text" name="nama_anggota" maxlength="100" required
                           value="<?= e($old['nama_anggota']) ?>" placeholder="Masukkan nama lengkap Anda"
                           class="inst-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="inst-label">Email</label>
                        <input type="email" name="email" maxlength="100" required
                               value="<?= e($old['email']) ?>" placeholder="nama@email.com"
                               class="inst-input">
                    </div>
                    <div>
                        <label class="inst-label">No. Telepon (Opsional)</label>
                        <input type="text" name="no_telepon" maxlength="20"
                               value="<?= e($old['no_telepon']) ?>" placeholder="0812xxxxxxxx"
                               class="inst-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="inst-label">Jenis Keanggotaan</label>
                        <select name="jenis_anggota" required class="inst-select">
                            <?php if (!empty($tarifList)): ?>
                                <?php foreach ($tarifList as $t): ?>
                                    <option value="<?= e($t['jenis_anggota']) ?>" <?= $old['jenis_anggota'] === $t['jenis_anggota'] ? 'selected' : '' ?>>
                                        <?= ucfirst(e($t['jenis_anggota'])) ?> (Pinjam <?= (int) $t['masa_pinjam_hari'] ?> hari)
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="mahasiswa">Mahasiswa</option>
                                <option value="dosen">Dosen</option>
                                <option value="tendik">Tendik</option>
                                <option value="alumni">Alumni</option>
                                <option value="tamu">Tamu</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="inst-label">Fakultas / Unit</label>
                        <select name="kd_fakultas" required class="inst-select">
                            <?php foreach (['FTII' => 'FTII — Teknik & Informatika', 'FEB' => 'FEB — Ekonomi & Bisnis', 'FKIP' => 'FKIP — Keguruan', 'FFS' => 'FFS — Farmasi & Sains', 'FK' => 'FK — Kedokteran', 'UMUM' => 'UMUM — Luar Kampus'] as $kf => $lbl): ?>
                                <option value="<?= $kf ?>" <?= $old['kd_fakultas'] === $kf ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="inst-label">Alamat Lengkap</label>
                    <input type="text" name="alamat" maxlength="200" required
                           value="<?= e($old['alamat']) ?>" placeholder="Alamat tempat tinggal saat ini"
                           class="inst-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="inst-label">Password</label>
                        <input type="password" name="password" minlength="6" required
                               placeholder="Minimal 6 karakter" class="inst-input">
                    </div>
                    <div>
                        <label class="inst-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirm" minlength="6" required
                               placeholder="Ulangi password" class="inst-input">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="inst-btn inst-btn-primary w-full py-2.5 text-sm">
                        Daftar Akun Anggota
                    </button>
                </div>
            </form>

            <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                Sudah memiliki akun anggota?
                <a href="<?= url('login/') ?>" class="font-semibold text-blue-600 hover:underline ml-1">Masuk di sini</a>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="<?= url('beranda/') ?>" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
                &larr; Kembali ke Beranda Perpustakaan
            </a>
        </div>
    </div>

</body>
</html>
