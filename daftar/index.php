<?php
require_once dirname(__DIR__) . '/includes/auth.php';

if (isMemberLoggedIn()) {
    header('Location: ' . url('member/dashboard/'));
    exit;
}

$dbErr = null;
$pdo = getDb($dbErr);
$error = null;

$jenisDaftar = jenisAnggotaTerdaftar();

$tarifMap = [];
$nextIdAnggota = 'AGT009';
if ($pdo) {
    foreach ($pdo->query('SELECT * FROM tarif_denda')->fetchAll() as $t) {
        $tarifMap[$t['jenis_anggota']] = $t;
    }
    $nextIdAnggota = generateNextIdAnggota($pdo);
}

$old = [
    'nama_anggota'  => '',
    'no_induk'      => '',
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
    } elseif ($errInduk = validasiNoInduk($old['jenis_anggota'], $old['no_induk'])) {
        $error = $errInduk;
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal terdiri dari 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $idBaru = generateNextIdAnggota($pdo);
            $tglDaftar = date('Y-m-d');

            $st = $pdo->prepare('
                INSERT INTO anggota (id_anggota, nama_anggota, no_induk, email, password_hash, no_telepon, jenis_anggota, kd_fakultas, alamat, tgl_daftar, id_perekomendasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)
            ');
            $st->execute([
                $idBaru,
                $old['nama_anggota'],
                $old['no_induk'],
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
            if (str_contains($e->getMessage(), 'uq_anggota_no_induk')) {
                $error = $jenisDaftar[$old['jenis_anggota']]['induk'] . ' tersebut sudah terdaftar sebagai anggota. Silakan masuk.';
            } elseif (str_contains($e->getMessage(), 'uq_anggota_email') || str_contains($e->getMessage(), 'Duplicate')) {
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
                    <label class="inst-label">Jenis Keanggotaan</label>
                    <select name="jenis_anggota" id="jenis_anggota" required class="inst-select">
                        <?php foreach ($jenisDaftar as $jk => $jd): ?>
                            <option value="<?= e($jk) ?>"
                                    data-induk="<?= e($jd['induk']) ?>"
                                    data-nama="<?= e($jd['nama']) ?>"
                                    <?= $old['jenis_anggota'] === $jk ? 'selected' : '' ?>>
                                <?= e($jd['label']) ?><?= isset($tarifMap[$jk]) ? ' (Pinjam ' . (int) $tarifMap[$jk]['masa_pinjam_hari'] . ' hari)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php $jdAktif = $jenisDaftar[$old['jenis_anggota']] ?? $jenisDaftar['mahasiswa']; ?>
                <div>
                    <label class="inst-label" id="no_induk_label"><?= e($jdAktif['induk']) ?> (<?= e($jdAktif['nama']) ?>)</label>
                    <input type="text" name="no_induk" id="no_induk" required
                           maxlength="10" inputmode="numeric" pattern="<?= e(NO_INDUK_POLA) ?>"
                           value="<?= e($old['no_induk']) ?>" placeholder="Masukkan <?= e($jdAktif['induk']) ?> (<?= NO_INDUK_HINT ?>)"
                           title="<?= NO_INDUK_HINT ?>"
                           class="inst-input">
                </div>

                <div>
                    <label class="inst-label">No. Telepon (Opsional)</label>
                    <input type="text" name="no_telepon" maxlength="20"
                           value="<?= e($old['no_telepon']) ?>" placeholder="0812xxxxxxxx"
                           class="inst-input">
                </div>

                <div>
                    <label class="inst-label">Fakultas / Unit</label>
                    <select name="kd_fakultas" required class="inst-select">
                        <?php foreach (['FTII' => 'FTII - Teknik & Informatika', 'FEB' => 'FEB - Ekonomi & Bisnis', 'FKIP' => 'FKIP - Keguruan', 'FFS' => 'FFS - Farmasi & Sains', 'FK' => 'FK - Kedokteran'] as $kf => $lbl): ?>
                            <option value="<?= $kf ?>" <?= $old['kd_fakultas'] === $kf ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bb-register-address">
                    <label class="inst-label">Alamat Lengkap</label>
                    <input type="text" name="alamat" maxlength="200" required
                           value="<?= e($old['alamat']) ?>" placeholder="Alamat tempat tinggal saat ini"
                           class="inst-input">
                </div>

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

<script>
(function () {
    var sel = document.getElementById('jenis_anggota');
    var input = document.getElementById('no_induk');
    var label = document.getElementById('no_induk_label');
    if (!sel || !input || !label) return;
    sel.addEventListener('change', function () {
        var opt = sel.options[sel.selectedIndex];
        label.textContent = opt.dataset.induk + ' (' + opt.dataset.nama + ')';
        input.placeholder = 'Masukkan ' + opt.dataset.induk + ' (<?= NO_INDUK_HINT ?>)';
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
