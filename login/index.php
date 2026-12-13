<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$roleTab = ($_GET['role'] ?? ($_POST['login_role'] ?? 'anggota')) === 'admin' ? 'admin' : 'anggota';

if ($roleTab === 'admin' && isLoggedIn()) {
    header('Location: ' . url('admin/dashboard/'));
    exit;
}
if ($roleTab === 'anggota' && isMemberLoggedIn()) {
    header('Location: ' . url('member/dashboard/'));
    exit;
}

$dbError = null;
$initMessage = null;
$initSuccess = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'init_db') {
    $msg = '';
    $initSuccess = initializeDatabaseFromSqlFile($msg);
    $initMessage = $msg;
}

$pdo = getDb($dbError);
$loginError = null;
$oldIdentifier = '';
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $oldIdentifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$pdo) {
        $loginError = 'Database belum terpasang. Silakan muat database awal terlebih dahulu.';
    } elseif ($roleTab === 'admin') {
        $stmt = $pdo->prepare('SELECT * FROM petugas WHERE username = ? LIMIT 1');
        $stmt->execute([$oldIdentifier]);
        $petugas = $stmt->fetch();

        if ($petugas && password_verify($password, $petugas['password_hash'])) {
            $_SESSION['petugas'] = [
                'id_petugas'   => $petugas['id_petugas'],
                'username'     => $petugas['username'],
                'nama_petugas' => $petugas['nama_petugas'],
                'peran'        => $petugas['peran'],
                'cabang_tugas' => $petugas['cabang_tugas'],
            ];
            setFlash('success', 'Selamat bertugas, ' . $petugas['nama_petugas'] . '.');
            header('Location: ' . url('admin/dashboard/'));
            exit;
        } else {
            $loginError = 'Username atau password petugas salah.';
        }
    } else {
        // Login Anggota berdasarkan ID Anggota (misal AGT002) atau Email
        $stmt = $pdo->prepare('SELECT * FROM anggota WHERE id_anggota = ? OR email = ? LIMIT 1');
        $stmt->execute([strtoupper($oldIdentifier), strtolower($oldIdentifier)]);
        $anggota = $stmt->fetch();

        if ($anggota && password_verify($password, $anggota['password_hash'])) {
            $_SESSION['anggota'] = [
                'id_anggota'    => $anggota['id_anggota'],
                'nama_anggota'  => $anggota['nama_anggota'],
                'email'         => $anggota['email'],
                'jenis_anggota' => $anggota['jenis_anggota'],
                'kd_fakultas'   => $anggota['kd_fakultas'],
                'tgl_daftar'    => $anggota['tgl_daftar'],
            ];
            setFlash('success', 'Selamat datang, ' . $anggota['nama_anggota'] . ' (' . $anggota['id_anggota'] . ').');
            $redirect = $_SESSION['redirect_after_login'] ?? url('member/dashboard/');
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        } else {
            $loginError = 'ID Anggota / Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0A3F7A">
    <link rel="icon" type="image/webp" href="<?= url('assets/img/ftii-uhamka.webp') ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Masuk · BookBase FTII UHAMKA</title>
    <script>document.documentElement.classList.add('js')</script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bitter:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(APP_ROOT . '/assets/css/style.css') ?: '2' ?>">
</head>
<body class="bb-login-page">

    <main class="bb-login-card">
        <section class="bb-login-visual">
            <a href="<?= url('beranda/') ?>" class="bb-login-brand" aria-label="Kembali ke beranda">
                <img src="<?= url('assets/img/ftii-uhamka.webp') ?>" alt="Logo FTII UHAMKA">
            </a>

            <div class="bb-login-intro">
                <h1>Halo lagi.<br>Lanjut <em>baca</em> yuk.</h1>
                <p><?= $roleTab === 'admin' ? 'Masuk buat mengelola sirkulasi dan data perpustakaan.' : 'Masuk buat cek pinjamanmu, lihat tenggat, dan pinjam buku baru.' ?></p>
            </div>

            <div class="bb-login-books" aria-hidden="true">
                <div class="bb-login-book bb-login-book-1"><small>Basis Data</small></div>
                <div class="bb-login-book bb-login-book-2"><small>Algoritma</small></div>
                <div class="bb-login-book bb-login-book-3"><small>Jaringan</small></div>
                <div class="bb-login-book bb-login-book-4"><small>Rekayasa PL</small></div>
                <div class="bb-login-book bb-login-book-5"><small>AI</small></div>
            </div>
        </section>

        <section class="bb-login-form-wrap">
            <div class="bb-login-tabs">
                <a href="<?= url('login/') ?>?role=anggota" class="<?= $roleTab === 'anggota' ? 'active' : '' ?>">Anggota</a>
                <a href="<?= url('login/') ?>?role=admin" class="<?= $roleTab === 'admin' ? 'active' : '' ?>">Petugas</a>
            </div>

            <h2>Masuk ke akunmu</h2>

            <?php if ($flash): ?>
                <div class="bb-login-message bb-login-message-info">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($initMessage): ?>
                <div class="bb-login-message <?= $initSuccess ? 'bb-login-message-success' : 'bb-login-message-danger' ?>">
                    <?= e($initMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!$pdo): ?>
                <div class="bb-login-message bb-login-message-warning">
                    <strong>Database belum tersedia</strong>
                    <p>Pastikan MySQL aktif di Laragon, lalu muat database awal.</p>
                    <form method="post">
                        <input type="hidden" name="action" value="init_db">
                        <button type="submit" class="inst-btn inst-btn-accent">Muat Database Awal</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($loginError): ?>
                <div class="bb-login-message bb-login-message-danger">
                    <?= e($loginError) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="bb-login-form">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="login_role" value="<?= e($roleTab) ?>">

                <div>
                    <label for="identifier" class="inst-label">
                        <?= $roleTab === 'admin' ? 'Username Petugas' : 'ID Anggota atau Email' ?>
                    </label>
                    <input type="text"
                           id="identifier"
                           name="identifier"
                           value="<?= e($oldIdentifier) ?>"
                           placeholder="<?= $roleTab === 'admin' ? 'Masukkan username petugas' : 'Contoh: AGT002 atau email Anda' ?>"
                           autofocus
                           required
                           class="inst-input">
                </div>

                <div>
                    <label for="password" class="inst-label">Password</label>
                    <div class="bb-login-password">
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Masukkan password"
                               required
                               class="inst-input">
                        <button type="button"
                                onclick="togglePassword()"
                                aria-label="Tampilkan password">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="inst-btn inst-btn-primary bb-login-submit">Masuk</button>
            </form>

            <?php if ($roleTab === 'anggota'): ?>
                <p class="bb-login-register">Belum punya akun? <a href="<?= url('daftar/') ?>"><b>Daftar dulu, gratis</b></a></p>
            <?php endif; ?>

            <a href="<?= url('beranda/') ?>" class="bb-login-back">&larr; Kembali ke Website Pengunjung</a>
            <p class="bb-login-copyright">&copy; <?= date('Y') ?> Perpustakaan FTII UHAMKA &middot; Kelompok 2</p>
        </section>
    </main>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
    <script src="<?= url('assets/js/motion.js') ?>" defer></script>
</body>
</html>
