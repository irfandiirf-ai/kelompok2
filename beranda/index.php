<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/book_cover.php';

$dbErr = null;
$initMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'init_db_public') {
    $m = '';
    initializeDatabaseFromSqlFile($m);
    $initMsg = $m;
}

$pdo = getDb($dbErr);
$loggedMember = currentMember();

$kategoriMap = [
    'SBD' => 'Basis Data',
    'AI'  => 'Kecerdasan Buatan',
    'RPL' => 'Rekayasa PL',
    'JAR' => 'Jaringan',
    'ALG' => 'Algoritma',
];

$allBooks = [];
$eksemplarTersediaByBuku = [];

if ($pdo) {
    $allBooks = $pdo->query("
        SELECT b.*,
               COUNT(e.no_inventaris) AS total_eks,
               SUM(CASE WHEN e.status_eksemplar = 'tersedia' THEN 1 ELSE 0 END) AS siap_pinjam
        FROM buku AS b
        LEFT JOIN eksemplar AS e ON b.kd_buku = e.kd_buku
        GROUP BY b.kd_buku
        ORDER BY b.kd_buku ASC
    ")->fetchAll();

    $eksRows = $pdo->query("
        SELECT no_inventaris, kd_buku, kd_cabang, lokasi_rak, status_eksemplar
        FROM eksemplar
        ORDER BY status_eksemplar = 'tersedia' DESC, no_inventaris ASC
    ")->fetchAll();

    foreach ($eksRows as $er) {
        $eksemplarTersediaByBuku[$er['kd_buku']][] = $er;
    }
}

// Siapkan payload JSON buku untuk panel kanan interaktif (Dark Navy Inspector)
$booksPayload = [];
foreach ($allBooks as $bk) {
    $theme = getBookVisualTheme($bk['kd_buku'], $bk['kd_kategori']);
    $eksList = $eksemplarTersediaByBuku[$bk['kd_buku']] ?? [];
    $readyList = array_values(array_filter($eksList, fn($x) => $x['status_eksemplar'] === 'tersedia'));

    $booksPayload[$bk['kd_buku']] = [
        'kd_buku'      => $bk['kd_buku'],
        'isbn'         => $bk['isbn'],
        'judul'        => $bk['judul'],
        'penulis'      => $bk['penulis'],
        'penerbit'     => $bk['penerbit'],
        'tahun_terbit' => (int) $bk['tahun_terbit'],
        'kd_kategori'  => $bk['kd_kategori'],
        'kategori_lbl' => $kategoriMap[$bk['kd_kategori']] ?? $bk['kd_kategori'],
        'total_eks'    => (int) $bk['total_eks'],
        'siap_pinjam'  => (int) $bk['siap_pinjam'],
        'theme'        => $theme,
        'ready_items'  => $readyList,
        'deskripsi'    => sprintf(
            'Koleksi referensi "%s" karya %s yang diterbitkan oleh %s (%d). Terdaftar dalam subjek %s dengan nomor ISBN %s.',
            $bk['judul'],
            $bk['penulis'],
            $bk['penerbit'],
            (int) $bk['tahun_terbit'],
            $kategoriMap[$bk['kd_kategori']] ?? $bk['kd_kategori'],
            $bk['isbn']
        ),
    ];
}

$recommendedBooks = array_slice($allBooks, 0, 4);
$initialBook = !empty($allBooks) ? $booksPayload[$allBooks[0]['kd_buku']] : null;

$publicTitle = 'Jelajahi Koleksi';
$activePublicNav = 'beranda';
require_once dirname(__DIR__) . '/includes/public_header.php';
?>

<?php if (!$pdo): ?>
    <div class="flex-1 p-8">
        <div class="bb-card p-6 max-w-xl mx-auto space-y-3">
            <h2 class="text-base font-bold text-[#0b1b3d]">Database Perpustakaan Belum Dimuat</h2>
            <p class="text-xs text-[#7b8798]">Pastikan layanan MySQL pada Laragon sudah aktif, lalu klik tombol di bawah untuk menginisialisasi database <code class="font-mono-code"><?= e(DB_NAME) ?></code>.</p>
            <?php if ($initMsg): ?>
                <div class="p-3 rounded-xl bg-blue-50 text-xs text-blue-900"><?= e($initMsg) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="action" value="init_db_public">
                <button type="submit" class="inst-btn inst-btn-primary">Muat Database Awal</button>
            </form>
        </div>
    </div>
<?php else: ?>

    <div class="bb-home-layout">
    <!-- HERO KAMPUS HANGAT -->
    <section class="bb-home-hero" data-reveal>
        <div class="bb-home-hero-copy">
            <span class="bb-kicker">PERPUSTAKAAN DIGITAL FTII</span>
            <h1>Cari bukunya, <em>pinjam</em> langsung dari sini.</h1>
            <p>Koleksi lintas cabang FTII UHAMKA, gampang dicari dan langsung bisa dipinjam.</p>
            <form action="<?= url('katalog/') ?>" method="get" class="bb-home-search">
                <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari judul, penulis, atau ISBN..." aria-label="Cari buku">
                <button type="submit" class="inst-btn inst-btn-primary">Cari</button>
            </form>
            <div class="bb-category-chips">
                <?php foreach ($kategoriMap as $kode => $label): ?>
                    <a href="<?= url('katalog/') ?>?q=<?= urlencode($label) ?>" class="bb-pill"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bb-book-rack" aria-hidden="true">
            <?php foreach (array_slice($allBooks, 0, 5) as $index => $rackBook): ?>
                <?php $rackTheme = getBookVisualTheme($rackBook['kd_buku'], $rackBook['kd_kategori']); ?>
                <div class="bb-rack-book bb-rack-book-<?= $index + 1 ?>" style="background:<?= e($rackTheme['jacket_bg']) ?>;color:<?= e($rackTheme['jacket_text']) ?>">
                    <span><?= e($rackBook['kd_kategori']) ?></span>
                </div>
            <?php endforeach; ?>
            <div class="bb-rack-shelf"></div>
        </div>
    </section>

    <!-- CENTER CANVAS (Recommended + Categories seperti BookBase UI) -->
    <div class="flex-1 p-4 sm:p-6 space-y-4 sm:space-y-6 min-w-0">

        <!-- CARD 1: RECOMMENDED (4 Sampul Buku 3D Utama) -->
        <section class="bb-card p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4 sm:mb-5">
                <div>
                    <h2 class="text-base font-bold text-[#0b1b3d]">Rekomendasi Utama</h2>
                    <p class="text-[11px] text-[#7b8798] xl:hidden mt-0.5">Ketuk sampul buku untuk melihat detail &amp; pinjam</p>
                </div>
                <a href="<?= url('katalog/') ?>" class="bb-see-all">
                    <span>Lihat Semua</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                <?php foreach ($recommendedBooks as $idx => $bk): ?>
                    <div onclick="selectBook('<?= e($bk['kd_buku']) ?>', this)"
                         data-book-card="<?= e($bk['kd_buku']) ?>"
                         class="bb-book-card <?= $idx === 0 ? 'selected' : '' ?>">
                        <?= renderBookStage($bk, false) ?>
                        <div class="mt-2.5 sm:mt-3 px-1">
                            <h3 class="text-[13px] font-bold text-[#0b1b3d] truncate" title="<?= e($bk['judul']) ?>">
                                <?= e($bk['judul']) ?>
                            </h3>
                            <p class="text-[11.5px] text-[#7b8798] truncate mt-0.5"><?= e($bk['penulis']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- CARD 2: CATEGORIES (Filter Pill Biru + Grid Buku Interaktif) -->
        <section class="bb-card p-4 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#0b1b3d]">Kategori Koleksi</h2>
                <a href="<?= url('katalog/') ?>?tersedia=1" title="Filter Tersedia" class="w-8 h-8 rounded-lg bg-[#eef4ff] text-[#0061ff] flex items-center justify-center hover:bg-[#dce8ff] transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="16" y1="12" y2="12"/><line x1="4" x2="12" y1="18" y2="18"/></svg>
                </a>
            </div>

            <!-- Baris Filter Pill Kategori -->
            <div class="flex items-center gap-2 overflow-x-auto bb-no-scrollbar pb-2 mb-4 sm:mb-5">
                <button type="button" onclick="filterCategory('ALL', this)" class="bb-pill active" data-cat-btn="ALL">
                    Semua
                </button>
                <?php foreach ($kategoriMap as $kode => $label): ?>
                    <button type="button" onclick="filterCategory('<?= e($kode) ?>', this)" class="bb-pill" data-cat-btn="<?= e($kode) ?>">
                        <?= e($label) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Grid Buku Kategori -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4" id="categoryGrid">
                <?php foreach ($allBooks as $bk): ?>
                    <?php
                    $theme = getBookVisualTheme($bk['kd_buku'], $bk['kd_kategori']);
                    $siap = (int) $bk['siap_pinjam'];
                    ?>
                    <div onclick="selectBook('<?= e($bk['kd_buku']) ?>', this)"
                         data-book-card="<?= e($bk['kd_buku']) ?>"
                         data-cat-item="<?= e($bk['kd_kategori']) ?>"
                         class="bb-book-card relative group">

                        <!-- Badge Rating & Status di Atas Cover (muncul elegan saat hover/aktif) -->
                        <div class="relative">
                            <span class="absolute top-2 left-2 z-10 w-6 h-6 rounded-full bg-black/45 text-rose-400 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            </span>
                            <span class="absolute top-2 right-2 z-10 px-1.5 py-0.5 rounded-full bg-black/55 text-white text-[10px] font-semibold flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition">
                                <span class="text-amber-400">&#9733;</span> <?= e($theme['rating']) ?>
                            </span>
                            <?= renderBookStage($bk, true) ?>
                        </div>

                        <div class="mt-2.5 px-1">
                            <h3 class="text-[12.5px] font-bold text-[#0b1b3d] truncate" title="<?= e($bk['judul']) ?>">
                                <?= e($bk['judul']) ?>
                            </h3>
                            <div class="flex items-center justify-between gap-1 mt-0.5">
                                <p class="text-[11px] text-[#7b8798] truncate"><?= e($bk['penulis']) ?></p>
                                <span class="w-2 h-2 rounded-full flex-shrink-0 <?= $siap > 0 ? 'bg-emerald-500' : 'bg-amber-400' ?>"
                                      title="<?= $siap > 0 ? $siap . ' eksemplar tersedia' : 'Tidak tersedia' ?>"></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </div>

    <?php
    $teamMembers = [
        ['nama' => 'Wildan Malaki', 'peran' => 'Front-end Developer', 'foto' => 'foto_team/wildan.jpg'],
        ['nama' => 'Irfandi Abdillah', 'peran' => 'Back End Developer', 'foto' => 'foto_team/Irfandi.webp'],
        ['nama' => 'Putri Ramadhan', 'peran' => 'Tech Lead', 'foto' => 'foto_team/putri.png'],
        ['nama' => 'Fathimah Ismaili', 'peran' => 'Presentation Outlining', 'foto' => 'foto_team/Fathimah.jpeg'],
        ['nama' => 'Gerald', 'peran' => 'Brainstorming', 'foto' => null],
    ];
    ?>
    <section class="bb-team-section" data-reveal>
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
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    </div>

    <!-- RIGHT DARK-NAVY BOOK INSPECTOR PANEL (Desktop: Sidebar Kanan, Mobile/Tablet: Slide-Up Bottom Sheet) -->
    <?php if ($initialBook): ?>
        <div id="bookInspectorBackdrop"
             onclick="closeBookInspector()"
             class="bb-sheet-backdrop xl:hidden fixed inset-0 z-[58] bg-[#061a3a]/50 backdrop-blur-sm opacity-0 invisible pointer-events-none transition-all duration-200"></div>

        <aside id="bookInspectorPanel"
               class="bb-inspector-sheet w-full xl:w-[320px] bg-[#061a3a] text-white p-6 xl:p-7 flex flex-col justify-between flex-shrink-0 max-xl:fixed max-xl:inset-x-0 max-xl:bottom-0 max-xl:z-[60] max-xl:max-h-[88dvh] max-xl:overflow-y-auto max-xl:rounded-t-3xl max-xl:shadow-2xl max-xl:transition-all max-xl:duration-300 max-xl:translate-y-full max-xl:invisible">
            <div>
                <!-- Mobile Sheet Drag Handle & Close Bar (< 1280px) -->
                <div class="xl:hidden mb-4">
                    <div class="w-10 h-1 rounded-full bg-white/25 mx-auto mb-3"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-blue-300">Detail Buku</span>
                        <button type="button"
                                onclick="closeBookInspector()"
                                aria-label="Tutup detail buku"
                                class="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center active:scale-90 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Preview Sampul Buku Terpilih -->
                <div id="inspStage"
                     class="w-44 xl:w-48 mx-auto rounded-2xl p-4 xl:p-5 shadow-2xl flex items-center justify-center transition-colors duration-200"
                     style="background-color: <?= e($initialBook['theme']['stage_bg']) ?>;">
                    <div id="inspJacket"
                         class="bb-jacket max-w-[132px]"
                         style="background-color: <?= e($initialBook['theme']['jacket_bg']) ?>; color: <?= e($initialBook['theme']['jacket_text']) ?>;">
                        <div>
                            <div id="inspKat" class="text-[8px] font-bold uppercase tracking-widest opacity-80" style="color: <?= e($initialBook['theme']['accent']) ?>;">
                                <?= e($initialBook['kd_kategori']) ?>
                            </div>
                            <div id="inspCoverTitle" class="text-[11px] font-bold leading-snug mt-1 line-clamp-4">
                                <?= e($initialBook['judul']) ?>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-current/10">
                            <div id="inspBar" class="w-4 h-0.5 mb-1.5 rounded" style="background-color: <?= e($initialBook['theme']['accent']) ?>;"></div>
                            <div id="inspCoverAuthor" class="text-[8.5px] font-medium truncate" style="color: <?= e($initialBook['theme']['sub_text']) ?>;">
                                <?= e($initialBook['penulis']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Judul, Penulis & Bintang Rating -->
                <div class="text-center mt-5 xl:mt-6">
                    <h2 id="inspTitle" class="text-base font-bold text-white leading-snug">
                        <?= e($initialBook['judul']) ?>
                    </h2>
                    <p id="inspAuthor" class="text-xs text-slate-300 mt-1">
                        <?= e($initialBook['penulis']) ?>
                    </p>

                    <div class="flex items-center justify-center gap-1 mt-2.5 text-amber-400 text-sm">
                        <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                        <span id="inspRating" class="text-xs text-slate-200 font-semibold ml-1.5"><?= e($initialBook['theme']['rating']) ?></span>
                    </div>
                </div>

                <!-- 3 Kolom Statistik dengan Pemisah Vertikal -->
                <div class="grid grid-cols-3 text-center mt-5 xl:mt-6 py-3 border-y border-white/10">
                    <div>
                        <div id="inspYear" class="text-sm font-bold text-white"><?= (int) $initialBook['tahun_terbit'] ?></div>
                        <div class="text-[10.5px] text-slate-400 mt-0.5">Tahun</div>
                    </div>
                    <div class="border-x border-white/15">
                        <div id="inspReady" class="text-sm font-bold text-emerald-400"><?= (int) $initialBook['siap_pinjam'] ?> Eks</div>
                        <div class="text-[10.5px] text-slate-400 mt-0.5">Tersedia</div>
                    </div>
                    <div>
                        <div id="inspPages" class="text-sm font-bold text-white"><?= (int) $initialBook['theme']['pages'] ?></div>
                        <div class="text-[10.5px] text-slate-400 mt-0.5">Halaman</div>
                    </div>
                </div>

                <!-- Deskripsi Bibliografis -->
                <p id="inspDesc" class="text-xs text-slate-300/90 leading-relaxed text-center mt-4 xl:mt-5">
                    <?= e($initialBook['deskripsi']) ?>
                </p>
            </div>

            <!-- Form Peminjaman Langsung (Tombol Biru "Pinjam Sekarang") -->
            <div class="mt-6 xl:mt-7 pt-4 border-t border-white/10">
                <?php if ($loggedMember): ?>
                    <form action="<?= url('member/dashboard/') ?>" method="post" id="inspBorrowForm" class="space-y-3">
                        <input type="hidden" name="action" value="pinjam_koleksi">
                        <div id="inspSelectWrap" class="<?= empty($initialBook['ready_items']) ? 'hidden' : '' ?>">
                            <label class="block text-[11px] text-slate-300 mb-1.5">Pilih Nomor Inventaris Eksemplar:</label>
                            <select name="no_inventaris[]" id="inspInvSelect"
                                    class="w-full rounded-xl bg-[#0d2752] border border-white/15 px-3 py-2 text-xs text-white focus:outline-none focus:border-[#0061ff]">
                                <?php foreach ($initialBook['ready_items'] as $ri): ?>
                                    <option value="<?= e($ri['no_inventaris']) ?>">
                                        <?= e($ri['no_inventaris']) ?> — Cabang <?= e($ri['kd_cabang']) ?> (<?= e($ri['lokasi_rak']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit"
                                id="inspBorrowBtn"
                                <?= empty($initialBook['ready_items']) ? 'disabled' : '' ?>
                                class="w-full py-3.5 px-5 rounded-xl font-semibold text-sm flex items-center justify-center gap-2.5 transition <?= empty($initialBook['ready_items']) ? 'bg-slate-700 text-slate-400 cursor-not-allowed' : 'bg-[#0061ff] hover:bg-[#0051d6] text-white' ?>">
                            <span id="inspBtnText"><?= empty($initialBook['ready_items']) ? 'Eksemplar Sedang Dipinjam' : 'Pinjam Sekarang' ?></span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= url('login/') ?>"
                       id="inspGuestBtn"
                       class="w-full py-3.5 px-5 rounded-xl bg-[#0061ff] hover:bg-[#0051d6] text-white font-semibold text-sm flex items-center justify-center gap-2.5 transition">
                        <span>Buat Akun / Masuk untuk Pinjam</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>
        </aside>
    <?php endif; ?>

    <script>
        const BOOKS_DATA = <?= json_encode($booksPayload, JSON_UNESCAPED_UNICODE) ?>;
        const IS_MEMBER = <?= $loggedMember ? 'true' : 'false' ?>;

        function openBookInspector() {
            if (window.innerWidth >= 1280) return;
            const panel = document.getElementById('bookInspectorPanel');
            const backdrop = document.getElementById('bookInspectorBackdrop');
            if (!panel || !backdrop) return;
            panel.classList.remove('max-xl:translate-y-full', 'max-xl:invisible');
            panel.classList.add('max-xl:translate-y-0', 'max-xl:visible', 'is-open');
            backdrop.classList.remove('opacity-0', 'invisible', 'pointer-events-none');
            backdrop.classList.add('opacity-100', 'visible', 'pointer-events-auto', 'is-open');
            document.body.style.overflow = 'hidden';
        }

        function closeBookInspector() {
            const panel = document.getElementById('bookInspectorPanel');
            const backdrop = document.getElementById('bookInspectorBackdrop');
            if (panel) {
                panel.classList.remove('max-xl:translate-y-0', 'max-xl:visible', 'is-open');
                panel.classList.add('max-xl:translate-y-full', 'max-xl:invisible');
            }
            if (backdrop) {
                backdrop.classList.remove('opacity-100', 'visible', 'pointer-events-auto', 'is-open');
                backdrop.classList.add('opacity-0', 'invisible', 'pointer-events-none');
            }
            document.body.style.overflow = '';
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1280) {
                closeBookInspector();
            }
        });

        function selectBook(kdBuku, cardEl) {
            const b = BOOKS_DATA[kdBuku];
            if (!b) return;

            document.querySelectorAll('[data-book-card]').forEach(el => el.classList.remove('selected'));
            document.querySelectorAll(`[data-book-card="${kdBuku}"]`).forEach(el => el.classList.add('selected'));

            document.getElementById('inspStage').style.backgroundColor = b.theme.stage_bg;
            const jacket = document.getElementById('inspJacket');
            jacket.style.backgroundColor = b.theme.jacket_bg;
            jacket.style.color = b.theme.jacket_text;

            const kat = document.getElementById('inspKat');
            kat.textContent = b.kd_kategori;
            kat.style.color = b.theme.accent;

            document.getElementById('inspCoverTitle').textContent = b.judul;
            const cAuth = document.getElementById('inspCoverAuthor');
            cAuth.textContent = b.penulis;
            cAuth.style.color = b.theme.sub_text;
            document.getElementById('inspBar').style.backgroundColor = b.theme.accent;

            document.getElementById('inspTitle').textContent = b.judul;
            document.getElementById('inspAuthor').textContent = b.penulis;
            document.getElementById('inspRating').textContent = b.theme.rating;
            document.getElementById('inspYear').textContent = b.tahun_terbit;
            document.getElementById('inspReady').textContent = b.siap_pinjam + ' Eks';
            document.getElementById('inspPages').textContent = b.theme.pages;
            document.getElementById('inspDesc').textContent = b.deskripsi;

            if (IS_MEMBER) {
                const selectWrap = document.getElementById('inspSelectWrap');
                const selectEl = document.getElementById('inspInvSelect');
                const btn = document.getElementById('inspBorrowBtn');
                const btnText = document.getElementById('inspBtnText');

                selectEl.innerHTML = '';
                if (b.ready_items.length > 0) {
                    b.ready_items.forEach(ri => {
                        const opt = document.createElement('option');
                        opt.value = ri.no_inventaris;
                        opt.textContent = `${ri.no_inventaris} — Cabang ${ri.kd_cabang} (${ri.lokasi_rak})`;
                        selectEl.appendChild(opt);
                    });
                    selectWrap.classList.remove('hidden');
                    btn.disabled = false;
                    btn.className = 'w-full py-3.5 px-5 rounded-xl font-semibold text-sm flex items-center justify-center gap-2.5 transition bg-[#0061ff] hover:bg-[#0051d6] text-white';
                    btnText.textContent = 'Pinjam Sekarang';
                } else {
                    selectWrap.classList.add('hidden');
                    btn.disabled = true;
                    btn.className = 'w-full py-3.5 px-5 rounded-xl font-semibold text-sm flex items-center justify-center gap-2.5 transition bg-slate-700 text-slate-400 cursor-not-allowed';
                    btnText.textContent = 'Eksemplar Sedang Dipinjam';
                }
            }

            openBookInspector();
        }

        function filterCategory(catCode, btnEl) {
            document.querySelectorAll('[data-cat-btn]').forEach(b => b.classList.remove('active'));
            btnEl.classList.add('active');

            document.querySelectorAll('[data-cat-item]').forEach(card => {
                if (catCode === 'ALL' || card.getAttribute('data-cat-item') === catCode) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        }
    </script>

<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/public_footer.php'; ?>
