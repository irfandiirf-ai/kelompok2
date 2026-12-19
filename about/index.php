<?php
require_once dirname(__DIR__) . '/includes/auth.php';

/**
 * Data tim di balik BookBase.
 * - peran     : jabatan dalam proyek website
 * - portfolio : tautan portfolio (GitHub, LinkedIn, situs pribadi, dll). Kosongkan bila belum ada.
 */
$teamMembers = [
    ['nama' => 'Putri Ramadhan',   'peran' => 'Tech Lead',              'foto' => 'foto_team/putri.png',    'portfolio' => ''],
    ['nama' => 'Irfandi Abdillah', 'peran' => 'Back End Developer',     'foto' => 'foto_team/Irfandi.webp', 'portfolio' => 'https://about.irfdesign.com'],
    ['nama' => 'Wildan Malaki',    'peran' => 'Front-end Developer',    'foto' => 'foto_team/wildan.jpg',   'portfolio' => ''],
    ['nama' => 'Fathimah Ismaili', 'peran' => 'Presentation Outlining', 'foto' => 'foto_team/Fathimah.jpeg', 'portfolio' => ''],
    ['nama' => 'Gerald',           'peran' => 'Brainstorming',          'foto' => null,                     'portfolio' => ''],
];

$layanan = [
    ['judul' => 'Cari koleksi kapan saja', 'isi' => 'Telusuri buku berdasarkan judul, penulis, atau kategori dari HP maupun laptop, 24 jam sehari.'],
    ['judul' => 'Cek ketersediaan langsung', 'isi' => 'Lihat berapa eksemplar yang siap dipinjam, di cabang mana, dan di rak mana sebelum kamu datang.'],
    ['judul' => 'Pinjam tanpa antre', 'isi' => 'Pilih buku yang kamu mau dan pinjam langsung dari akunmu, hingga 3 buku dalam sekali pinjam.'],
    ['judul' => 'Pantau tenggat pengembalian', 'isi' => 'Tanggal kembali dan perkiraan denda selalu terlihat di Pustaka Saya, jadi kamu tidak lupa.'],
    ['judul' => 'Riwayat yang rapi', 'isi' => 'Semua buku yang pernah kamu pinjam tercatat lengkap, kapan pun kamu ingin melihatnya lagi.'],
    ['judul' => 'Dilayani di beberapa cabang', 'isi' => 'Petugas kami siap membantu peminjaman dan pengembalian di perpustakaan cabang fakultas.'],
];

$langkah = [
    ['judul' => 'Daftar akun anggota', 'isi' => 'Cukup isi data diri singkat. Prosesnya hanya sekitar 2 menit.'],
    ['judul' => 'Pilih buku', 'isi' => 'Temukan buku di halaman Jelajahi atau Katalog, lalu klik Pinjam Sekarang.'],
    ['judul' => 'Baca & kembalikan', 'isi' => 'Kembalikan buku ke petugas di cabang sebelum tenggat agar bebas denda.'],
];

$publicTitle = 'Tentang BookBase';
$activePublicNav = 'about';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<main class="bb-about-page flex-1 min-w-0">
    <header class="bb-about-hero" data-reveal>
        <span class="bb-kicker">TENTANG KAMI</span>
        <h1>Perpustakaan FTII UHAMKA, kini dalam genggaman</h1>
        <p>
            BookBase adalah layanan perpustakaan digital Fakultas Teknologi Industri dan Informatika UHAMKA.
            Lewat BookBase, kamu bisa mencari koleksi buku, memastikan bukunya tersedia, dan meminjamnya
            tanpa harus antre di meja layanan.
        </p>
        <p>
            Layanan ini terbuka untuk mahasiswa, dosen, tenaga kependidikan, alumni, dan tamu.
            Daftar sekali, lalu nikmati kemudahan meminjam buku kapan saja.
        </p>
    </header>

    <section class="bb-about-section" data-reveal>
        <h2>Yang bisa kamu lakukan</h2>
        <div class="bb-about-features">
            <?php foreach ($layanan as $i => $item): ?>
                <article class="bb-about-feature">
                    <span class="bb-about-feature-no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <h3><?= e($item['judul']) ?></h3>
                    <p><?= e($item['isi']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="bb-about-section" data-reveal>
        <h2>Cara mulai meminjam</h2>
        <ol class="bb-about-steps">
            <?php foreach ($langkah as $i => $item): ?>
                <li>
                    <span class="bb-about-step-no"><?= $i + 1 ?></span>
                    <div>
                        <strong><?= e($item['judul']) ?></strong>
                        <span><?= e($item['isi']) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="bb-about-cta" data-reveal>
        <div>
            <h2>Siap mulai membaca?</h2>
            <p>Ribuan halaman ilmu menunggumu. Jelajahi koleksi kami sekarang.</p>
        </div>
        <div class="bb-about-cta-actions">
            <a href="<?= url('beranda/') ?>" class="inst-btn bb-about-cta-primary">Jelajahi Koleksi</a>
            <?php if (isMemberLoggedIn()): ?>
                <a href="<?= url('member/dashboard/') ?>" class="inst-btn bb-about-cta-secondary">Buka Pustaka Saya</a>
            <?php else: ?>
                <a href="<?= url('daftar/') ?>" class="inst-btn bb-about-cta-secondary">Daftar Anggota</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="bb-team-section bb-about-team" data-reveal>
        <h2>Orang-orang di balik BookBase</h2>
        <p>Tim yang merancang dan membangun BookBase untuk kamu.</p>
        <div class="bb-team-grid">
            <?php foreach ($teamMembers as $member): ?>
                <article class="bb-team-card">
                    <?php if (!empty($member['foto'])): ?>
                        <img class="bb-team-photo" src="<?= url($member['foto']) ?>" alt="Foto <?= e($member['nama']) ?>">
                    <?php else: ?>
                        <div class="bb-team-avatar"><?= e(strtoupper(substr($member['nama'], 0, 1))) ?></div>
                    <?php endif; ?>
                    <div class="bb-team-info">
                        <strong><?= e($member['nama']) ?></strong>
                        <span><?= e($member['peran']) ?></span>
                        <?php if (!empty($member['portfolio'])): ?>
                            <a class="bb-team-link" href="<?= e($member['portfolio']) ?>" target="_blank" rel="noopener noreferrer">
                                Lihat Portfolio &rarr;
                            </a>
                        <?php else: ?>
                            <span class="bb-team-link is-empty" title="Portfolio belum tersedia">Segera hadir</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
