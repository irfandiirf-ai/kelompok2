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
<?php
$publicTitle = 'Daftar Anggota';
$activePublicNav = 'beranda';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<main class="bb-register-page">
    <header class="bb-register-heading">
        <span class="bb-kicker">DAFTAR</span>
        <h1>Bikin akun anggota</h1>
        <p>Cuma butuh 2 menit. Setelah ini kamu bisa langsung pinjam buku.</p>
    </header>

    <div class="bb-register-layout">
        <section class="bb-register-form-card">
            <?php if ($error): ?>
                <div class="bb-register-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="bb-register-form">
                <div class="bb-register-id-row">
                    <span>Nomor Anggota Otomatis (<code>id_anggota</code>)</span>
                    <strong><?= e($nextIdAnggota) ?></strong>
                </div>

                <div>
                    <label class="inst-label">Nama Lengkap</label>
                    <input type="text" name="nama_anggota" maxlength="100" required
                           value="<?= e($old['nama_anggota']) ?>" placeholder="Masukkan nama lengkap Anda"
                           class="inst-input">
                </div>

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
                        <?php foreach (['FTII' => 'FTII - Teknik & Informatika', 'FEB' => 'FEB - Ekonomi & Bisnis', 'FKIP' => 'FKIP - Keguruan', 'FFS' => 'FFS - Farmasi & Sains', 'FK' => 'FK - Kedokteran', 'UMUM' => 'UMUM - Luar Kampus'] as $kf => $lbl): ?>
                            <option value="<?= $kf ?>" <?= $old['kd_fakultas'] === $kf ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="inst-label">Password</label>
                    <input type="password" name="password" minlength="6" required
                           placeholder="Minimal 6 karakter" class="inst-input">
                </div>

                <div class="bb-register-address">
                    <label class="inst-label">Alamat Lengkap</label>
                    <input type="text" name="alamat" maxlength="200" required
                           value="<?= e($old['alamat']) ?>" placeholder="Alamat tempat tinggal saat ini"
                           class="inst-input">
                </div>

                <div>
                    <label class="inst-label">Konfirmasi Password</label>
                    <input type="password" name="password_confirm" minlength="6" required
                           placeholder="Ulangi password" class="inst-input">
                </div>

                <div class="bb-register-submit">
                    <button type="submit" class="inst-btn inst-btn-primary">Buat akun</button>
                </div>
            </form>

            <div class="bb-register-login-link">
                Sudah punya akun anggota? <a href="<?= url('login/') ?>"><b>Masuk di sini</b></a>
            </div>
        </section>

        <aside class="bb-register-benefits">
            <img src="<?= url('assets/img/ftii-uhamka.webp') ?>" alt="Logo FTII UHAMKA">
            <h2>Kenapa daftar?</h2>
            <p>Pinjam sampai 3 buku sekali jalan.<br>Pantau tenggat dari satu halaman.<br>Riwayat dan dendamu tercatat rapi.</p>
        </aside>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
