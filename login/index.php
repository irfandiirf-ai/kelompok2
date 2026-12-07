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
    <meta name="theme-color" content="#eef2f8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Masuk — Perpustakaan FTII UHAMKA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(APP_ROOT . '/assets/css/style.css') ?: '2' ?>">
</head>
<body class="min-h-screen bg-[#eef2f8] flex flex-col items-center justify-center px-4 py-8">

    <div class="w-full max-w-[400px]">
        <!-- Brand Header -->
        <div class="text-center mb-6">
            <a href="<?= url('beranda/') ?>" class="inline-flex items-center justify-center w-12 h-12 mb-3 rounded-2xl bg-[#0061ff] text-white shadow-lg shadow-blue-500/25">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <path d="M9 22V12h6v10"/>
                </svg>
            </a>
            <h1 class="text-xl font-bold text-[#0b1b3d] tracking-tight">BookBase FTII</h1>
            <p class="text-sm text-slate-500 mt-1">
                <?= $roleTab === 'admin' ? 'Masuk ke Dashboard Petugas / Admin' : 'Masuk akun anggota untuk meminjam koleksi' ?>
            </p>
        </div>

        <!-- Login Card -->
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6 sm:p-7">

            <!-- Tab Pemilih Peran (Anggota vs Petugas Admin) -->
            <div class="grid grid-cols-2 p-1 rounded-lg bg-slate-100 mb-5 text-xs font-semibold">
                <a href="<?= url('login/') ?>?role=anggota"
                   class="text-center py-2 rounded-md transition <?= $roleTab === 'anggota' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>">
                    Anggota Peminjam
                </a>
                <a href="<?= url('login/') ?>?role=admin"
                   class="text-center py-2 rounded-md transition <?= $roleTab === 'admin' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>">
                    Petugas / Admin
                </a>
            </div>

            <?php if ($flash): ?>
                <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-xs">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($initMessage): ?>
                <div class="mb-4 px-3.5 py-2.5 rounded-lg text-xs border <?= $initSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                    <?= e($initMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!$pdo): ?>
                <div class="mb-5 p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2.5">
                    <p class="font-semibold">Database belum tersedia</p>
                    <p class="leading-relaxed text-amber-800">Pastikan MySQL aktif di Laragon, lalu klik tombol di bawah untuk memuat database awal.</p>
                    <form method="post">
                        <input type="hidden" name="action" value="init_db">
                        <button type="submit" class="inst-btn inst-btn-accent w-full text-xs py-2">
                            Muat Database Awal
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($loginError): ?>
                <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    <?= e($loginError) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-4">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="login_role" value="<?= e($roleTab) ?>">

                <div>
                    <label for="identifier" class="inst-label">
                        <?= $roleTab === 'admin' ? 'Username Petugas' : 'Email atau ID Anggota' ?>
                    </label>
                    <input type="text"
                           id="identifier"
                           name="identifier"
                           value="<?= e($oldIdentifier) ?>"
                           placeholder="<?= $roleTab === 'admin' ? 'Masukkan username petugas' : 'Contoh: AGT002 atau email Anda' ?>"
                           autofocus
                           required
                           class="inst-input py-2.5">
                </div>

                <div>
                    <label for="password" class="inst-label">Password</label>
                    <div class="relative">
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Masukkan password"
                               required
                               class="inst-input py-2.5 pr-10">
                        <button type="button"
                                onclick="togglePassword()"
                                aria-label="Tampilkan password"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" class="inst-btn inst-btn-primary w-full py-2.5 text-sm">
                        Masuk
                    </button>
                </div>
            </form>

            <?php if ($roleTab === 'anggota'): ?>
                <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                    Belum punya akun anggota?
                    <a href="<?= url('daftar/') ?>" class="font-semibold text-blue-600 hover:underline ml-1">Daftar Akun Baru</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-5 space-y-2">
            <a href="<?= url('beranda/') ?>" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-800 transition">
                &larr; Kembali ke Website Pengunjung
            </a>
            <p class="text-xs text-slate-400">
                &copy; <?= date('Y') ?> Perpustakaan FTII UHAMKA &middot; Kelompok 2
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
