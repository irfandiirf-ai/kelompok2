<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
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
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $oldUsername = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$pdo) {
        $loginError = 'Database belum terpasang. Silakan muat database awal terlebih dahulu.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM petugas WHERE username = ? LIMIT 1');
        $stmt->execute([$oldUsername]);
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
            header('Location: index.php');
            exit;
        } else {
            $loginError = 'Username atau password yang Anda masukkan salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Perpustakaan FTII UHAMKA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/institutional.css">
</head>
<body class="min-h-screen bg-slate-50 flex flex-col items-center justify-center px-4 py-10">

    <div class="w-full max-w-[380px]">
        <!-- Brand Header -->
        <div class="text-center mb-6">
            <div class="w-11 h-11 mx-auto mb-3.5 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-sm">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H19v20H6.5a2.5 2.5 0 0 1 0-5H19"/>
                    <path d="M8 7h6"/>
                    <path d="M8 11h4"/>
                </svg>
            </div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Perpustakaan FTII UHAMKA</h1>
            <p class="text-sm text-slate-500 mt-1">Masuk ke akun petugas perpustakaan</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white border border-slate-200/90 rounded-xl shadow-sm p-6 sm:p-7">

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

                <div>
                    <label for="username" class="inst-label">Username</label>
                    <input type="text"
                           id="username"
                           name="username"
                           value="<?= e($oldUsername) ?>"
                           placeholder="Masukkan username"
                           autocomplete="username"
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
                               autocomplete="current-password"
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
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            &copy; <?= date('Y') ?> Perpustakaan FTII UHAMKA &middot; Kelompok 2
        </p>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
