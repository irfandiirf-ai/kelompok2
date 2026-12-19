<?php
require_once dirname(__DIR__) . '/includes/auth.php';

/**
 * Data tim di balik BookBase.
 * - peran     : jabatan dalam proyek website
 * - portfolio : tautan portfolio (GitHub, LinkedIn, situs pribadi, dll). Kosongkan bila belum ada.
 */
$teamMembers = [
    ['nama' => 'Putri Ramadhan',   'peran' => 'Tech Lead',              'foto' => 'foto_team/putri.png',    'portfolio' => ''],
    ['nama' => 'Irfandi Abdillah', 'peran' => 'Back End Developer',     'foto' => 'foto_team/Irfandi.webp', 'portfolio' => ''],
    ['nama' => 'Wildan Malaki',    'peran' => 'Front-end Developer',    'foto' => 'foto_team/wildan.jpg',   'portfolio' => ''],
    ['nama' => 'Fathimah Ismaili', 'peran' => 'Presentation Outlining', 'foto' => 'foto_team/Fathimah.jpeg', 'portfolio' => ''],
    ['nama' => 'Gerald',           'peran' => 'Brainstorming',          'foto' => null,                     'portfolio' => ''],
];

$fiturUtama = [
    ['judul' => 'Jelajahi & Katalog',    'isi' => 'Cari buku berdasarkan judul, penulis, atau kategori, lalu lihat ketersediaan tiap eksemplar secara langsung.'],
    ['judul' => 'Peminjaman Mandiri',    'isi' => 'Anggota memilih nomor inventaris yang tersedia dan meminjam beberapa eksemplar sekaligus dari akunnya sendiri.'],
    ['judul' => 'Tenggat & Denda Otomatis', 'isi' => 'Tanggal jatuh tempo dan estimasi denda dihitung dari tabel tarif sesuai golongan anggota.'],
    ['judul' => 'Sirkulasi Petugas',     'isi' => 'Petugas memproses peminjaman, pengembalian, dan kondisi buku dari dashboard admin di tiap cabang.'],
    ['judul' => 'Arsip & Audit',         'isi' => 'Data peminjaman yang dihapus otomatis tersalin ke tabel arsip lewat trigger, lengkap dengan waktu dan penggunanya.'],
    ['judul' => 'Verifikasi Query',      'isi' => 'Seluruh query praktikum Q1–Q20 bisa dijalankan dan diperiksa hasilnya langsung dari halaman admin.'],
];

$publicTitle = 'Tentang BookBase';
$activePublicNav = 'about';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<main class="bb-about-page flex-1 min-w-0">
    <header class="bb-about-hero" data-reveal>
        <span class="bb-kicker">TENTANG</span>
        <h1>BookBase FTII UHAMKA</h1>
        <p>
            BookBase adalah sistem informasi perpustakaan fakultas berbasis web. Satu judul buku bisa punya banyak
            eksemplar dengan nomor inventaris berbeda, setiap peminjaman mencatat tenggat dan denda keterlambatan,
            dan layanan tersedia di beberapa cabang perpustakaan fakultas.
        </p>
        <p>
            Website ini dibuat sebagai Tugas Kelompok Praktikum Sistem Basis Data (03015028) Kelas 3F,
            Semester Gasal 2026/2027, Program Studi Teknik Informatika FTII UHAMKA.
        </p>
    </header>

    <section class="bb-about-section" data-reveal>
        <h2>Apa yang bisa dilakukan</h2>
        <div class="bb-about-features">
            <?php foreach ($fiturUtama as $i => $fitur): ?>
                <article class="bb-about-feature">
                    <span class="bb-about-feature-no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <h3><?= e($fitur['judul']) ?></h3>
                    <p><?= e($fitur['isi']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="bb-about-section" data-reveal>
        <h2>Dibangun dengan</h2>
        <ul class="bb-about-stack">
            <li><strong>PHP native</strong><span>Logika aplikasi &amp; koneksi PDO</span></li>
            <li><strong>MySQL / MariaDB</strong><span>Basis data relasional, trigger, view</span></li>
            <li><strong>Tailwind CSS</strong><span>Tampilan responsif desktop &amp; mobile</span></li>
        </ul>
    </section>

    <section class="bb-team-section bb-about-team" data-reveal>
        <h2>Orang-orang di balik BookBase</h2>
        <p>Kelompok 2, Kelas 3F Teknik Informatika</p>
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
