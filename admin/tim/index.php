<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/team.php';
requireLogin();

if (empty($_SESSION['team_csrf'])) {
    $_SESSION['team_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['team_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $members = teamLoadMembers();
    $id      = (string) ($_POST['id'] ?? '');
    $index   = null;
    foreach ($members as $i => $m) {
        if ($m['id'] === $id) {
            $index = $i;
            break;
        }
    }

    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }

        if ($action === 'add' || $action === 'update') {
            $nama  = trim((string) ($_POST['nama'] ?? ''));
            $peran = trim((string) ($_POST['peran'] ?? ''));
            $portfolio = teamNormalizeUrl((string) ($_POST['portfolio'] ?? ''));
            if ($nama === '' || mb_strlen($nama) > 80) {
                throw new RuntimeException('Nama wajib diisi (maksimal 80 karakter).');
            }
            if ($peran === '' || mb_strlen($peran) > 80) {
                throw new RuntimeException('Jabatan wajib diisi (maksimal 80 karakter).');
            }
            if ($portfolio === null) {
                throw new RuntimeException('Link portfolio tidak valid. Contoh: https://namakamu.com');
            }
            if ($action === 'update' && $index === null) {
                throw new RuntimeException('Data anggota tim tidak ditemukan.');
            }

            $foto = teamStoreUploadedPhoto($_FILES['foto'] ?? null);

            if ($action === 'add') {
                $members[] = [
                    'id' => bin2hex(random_bytes(6)), 'nama' => $nama, 'peran' => $peran,
                    'foto' => $foto, 'portfolio' => $portfolio,
                ];
                $msg = $nama . ' berhasil ditambahkan ke tim.';
            } else {
                $old = $members[$index]['foto'];
                if ($foto !== '') {
                    $members[$index]['foto'] = $foto;
                } elseif (!empty($_POST['hapus_foto'])) {
                    $members[$index]['foto'] = '';
                }
                if ($members[$index]['foto'] !== $old) {
                    teamDeleteUploadedPhoto($old);
                }
                $members[$index]['nama']      = $nama;
                $members[$index]['peran']     = $peran;
                $members[$index]['portfolio'] = $portfolio;
                $msg = 'Profil ' . $nama . ' berhasil diperbarui.';
            }
        } elseif ($action === 'delete') {
            if ($index === null) {
                throw new RuntimeException('Data anggota tim tidak ditemukan.');
            }
            $msg = $members[$index]['nama'] . ' dihapus dari tim.';
            teamDeleteUploadedPhoto($members[$index]['foto']);
            array_splice($members, $index, 1);
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $target = $action === 'move_up' ? $index - 1 : $index + 1;
            if ($index === null || !isset($members[$target])) {
                throw new RuntimeException('Urutan tidak dapat dipindahkan.');
            }
            [$members[$index], $members[$target]] = [$members[$target], $members[$index]];
            $msg = 'Urutan tim diperbarui.';
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }

        if (!teamSaveMembers($members)) {
            throw new RuntimeException('Data tim gagal disimpan. Pastikan folder data/ dapat ditulis oleh server.');
        }
        setFlash('success', $msg);
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/tim/'));
    exit;
}

$members = teamLoadMembers();

$pageTitle = 'Tim BookBase';
$pageSubtitle = 'Kelola profil "Orang-orang di balik BookBase" yang tampil di halaman Tentang';
$activeNav = 'tim';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 inst-panel inst-panel-gold self-start">
        <div class="inst-panel-header">
            <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Tambah Anggota Tim</h3>
            <p class="text-xs text-slate-500">Profil baru langsung tampil di halaman Tentang BookBase</p>
        </div>
        <form method="post" enctype="multipart/form-data" class="p-5 space-y-3.5">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <div>
                <label class="inst-label" for="add-nama">Nama</label>
                <input id="add-nama" type="text" name="nama" maxlength="80" required class="inst-input" placeholder="Nama lengkap">
            </div>
            <div>
                <label class="inst-label" for="add-peran">Jabatan di Proyek</label>
                <input id="add-peran" type="text" name="peran" maxlength="80" required class="inst-input" placeholder="mis. UI/UX Designer">
            </div>
            <div>
                <label class="inst-label" for="add-portfolio">Link Portfolio <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="add-portfolio" type="text" inputmode="url" name="portfolio" class="inst-input" placeholder="https://...">
            </div>
            <div>
                <label class="inst-label" for="add-foto">Foto <span class="font-normal text-slate-400">(JPG/PNG/WEBP, maks. 2 MB)</span></label>
                <input id="add-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="inst-input">
            </div>
            <button type="submit" class="inst-btn inst-btn-primary w-full">Tambahkan ke Tim</button>
        </form>
    </div>

    <div class="lg:col-span-8 inst-panel inst-panel-accent overflow-hidden">
        <div class="inst-panel-header flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-serif-inst text-sm font-bold text-[#0b2545]">Orang-orang di balik BookBase (<?= count($members) ?>)</h3>
                <p class="text-xs text-slate-500">Urutan di sini sama dengan urutan tampil di halaman Tentang</p>
            </div>
            <a href="<?= url('about/') ?>" target="_blank" rel="noopener" class="inst-btn inst-btn-outline text-xs py-1 px-3">Lihat Halaman Tentang</a>
        </div>

        <?php if (empty($members)): ?>
            <p class="p-6 text-center text-sm text-slate-500 italic">Belum ada anggota tim. Tambahkan lewat formulir di samping.</p>
        <?php endif; ?>

        <ul class="divide-y divide-slate-100">
            <?php foreach ($members as $i => $m): ?>
                <li class="p-4 sm:p-5">
                    <div class="flex items-center gap-3.5">
                        <?php if ($m['foto'] !== ''): ?>
                            <img src="<?= url($m['foto']) ?>" alt="Foto <?= e($m['nama']) ?>" class="w-12 h-12 rounded-xl object-cover flex-shrink-0 bg-slate-100">
                        <?php else: ?>
                            <div class="w-12 h-12 rounded-xl bg-[#0b2545] text-white font-bold flex items-center justify-center flex-shrink-0"><?= e(mb_strtoupper(mb_substr($m['nama'], 0, 1))) ?></div>
                        <?php endif; ?>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-slate-900 truncate"><?= e($m['nama']) ?></div>
                            <div class="text-xs text-slate-500 truncate"><?= e($m['peran']) ?></div>
                            <?php if ($m['portfolio'] !== ''): ?>
                                <a href="<?= e($m['portfolio']) ?>" target="_blank" rel="noopener noreferrer" class="text-xs text-[#0061ff] hover:underline truncate block"><?= e($m['portfolio']) ?></a>
                            <?php else: ?>
                                <span class="text-xs text-slate-400 italic">Portfolio belum diisi</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <?php foreach (['move_up' => ['↑', 'Naikkan', $i === 0], 'move_down' => ['↓', 'Turunkan', $i === count($members) - 1]] as $act => [$sym, $lbl, $disabled]): ?>
                                <form method="post" class="inline">
                                    <input type="hidden" name="action" value="<?= $act ?>">
                                    <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <button type="submit" class="inst-btn inst-btn-outline text-xs py-1 px-2.5 disabled:opacity-30" title="<?= $lbl ?>" aria-label="<?= $lbl ?> <?= e($m['nama']) ?>" <?= $disabled ? 'disabled' : '' ?>><?= $sym ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <details class="mt-3 group">
                        <summary class="cursor-pointer text-xs font-semibold text-[#13315c] select-none">Edit profil</summary>
                        <form method="post" enctype="multipart/form-data" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <div>
                                <label class="inst-label">Nama</label>
                                <input type="text" name="nama" maxlength="80" required class="inst-input" value="<?= e($m['nama']) ?>">
                            </div>
                            <div>
                                <label class="inst-label">Jabatan di Proyek</label>
                                <input type="text" name="peran" maxlength="80" required class="inst-input" value="<?= e($m['peran']) ?>">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="inst-label">Link Portfolio <span class="font-normal text-slate-400">(kosongkan bila belum ada)</span></label>
                                <input type="text" inputmode="url" name="portfolio" class="inst-input" placeholder="https://..." value="<?= e($m['portfolio']) ?>">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="inst-label">Ganti Foto <span class="font-normal text-slate-400">(JPG/PNG/WEBP, maks. 2 MB)</span></label>
                                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="inst-input">
                                <?php if ($m['foto'] !== ''): ?>
                                    <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                                        <input type="checkbox" name="hapus_foto" value="1"> Hapus foto (tampilkan inisial)
                                    </label>
                                <?php endif; ?>
                            </div>
                            <div class="sm:col-span-2 flex flex-wrap gap-2">
                                <button type="submit" class="inst-btn inst-btn-primary text-xs">Simpan Perubahan</button>
                            </div>
                        </form>
                        <form method="post" class="mt-2" onsubmit="return confirm('Hapus <?= e(addslashes($m['nama'])) ?> dari tim?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="inst-btn inst-btn-danger text-xs py-1 px-2.5">Hapus dari Tim</button>
                        </form>
                    </details>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
