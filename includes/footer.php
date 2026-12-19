        </main>

        <footer class="hidden lg:flex px-6 py-4 bg-white border-t border-slate-200 text-xs text-slate-500 flex-wrap items-center justify-between gap-2">
            <span>Panel Admin SIMPUS FTII UHAMKA &middot; Praktikum SBD Kelas 3F</span>
            <span>Kelompok 2: Putri &middot; Fathimah &middot; Irfandi &middot; Gerald &middot; Wildan</span>
        </footer>
    </div>

    <!-- MOBILE ADMIN BOTTOM NAVIGATION BAR (< 1024px) -->
    <?php
    $adminNavNow = $activeNav ?? '';
    $isAdminMoreActive = in_array($adminNavNow, ['arsip', 'praktikum', 'tim'], true);
    ?>
    <nav class="bb-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-lg border-t border-[#e5eaf2] shadow-[0_-6px_24px_rgba(11,27,61,0.06)] px-1.5 pt-1.5 pb-2" aria-label="Navigasi admin mobile">
        <div class="bb-bottom-nav-grid grid grid-cols-5 items-center max-w-[560px] mx-auto gap-0.5">
            <a href="<?= url('admin/dashboard/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $adminNavNow === 'dashboard' ? 'active text-[#0061ff]' : 'text-[#7b8798]' ?>">
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $adminNavNow === 'dashboard' ? 'bg-[#eef4ff] text-[#0061ff]' : '' ?>">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $adminNavNow === 'dashboard' ? 'font-bold' : 'font-medium' ?>">Beranda</span>
            </a>

            <a href="<?= url('admin/sirkulasi/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $adminNavNow === 'peminjaman' ? 'active text-[#0061ff]' : 'text-[#7b8798]' ?>">
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $adminNavNow === 'peminjaman' ? 'bg-[#eef4ff] text-[#0061ff]' : '' ?>">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $adminNavNow === 'peminjaman' ? 'font-bold' : 'font-medium' ?>">Sirkulasi</span>
            </a>

            <a href="<?= url('admin/buku/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $adminNavNow === 'buku' ? 'active text-[#0061ff]' : 'text-[#7b8798]' ?>">
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $adminNavNow === 'buku' ? 'bg-[#eef4ff] text-[#0061ff]' : '' ?>">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $adminNavNow === 'buku' ? 'font-bold' : 'font-medium' ?>">Buku</span>
            </a>

            <a href="<?= url('admin/anggota/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $adminNavNow === 'anggota' ? 'active text-[#0061ff]' : 'text-[#7b8798]' ?>">
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $adminNavNow === 'anggota' ? 'bg-[#eef4ff] text-[#0061ff]' : '' ?>">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $adminNavNow === 'anggota' ? 'font-bold' : 'font-medium' ?>">Anggota</span>
            </a>

            <button type="button"
                    onclick="bbOpenSheet('bbAdminMoreSheet', 'bbAdminMoreBackdrop')"
                    class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $isAdminMoreActive ? 'active text-[#0061ff]' : 'text-[#7b8798]' ?>">
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $isAdminMoreActive ? 'bg-[#eef4ff] text-[#0061ff]' : '' ?>">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $isAdminMoreActive ? 'font-bold' : 'font-medium' ?>">Lainnya</span>
            </button>
        </div>
    </nav>

    <!-- MOBILE ADMIN MORE BOTTOM SHEET (< 1024px) -->
    <div id="bbAdminMoreBackdrop"
         onclick="bbCloseSheet('bbAdminMoreSheet', 'bbAdminMoreBackdrop')"
         class="bb-sheet-backdrop lg:hidden fixed inset-0 z-50 bg-[#061a3a]/50 backdrop-blur-sm opacity-0 invisible pointer-events-none transition-all duration-200"></div>

    <div id="bbAdminMoreSheet"
         role="dialog"
         aria-modal="true"
         aria-label="Menu Admin Lainnya"
         class="bb-sheet-panel lg:hidden fixed inset-x-0 bottom-0 z-[55] bg-white rounded-t-3xl shadow-2xl max-h-[85dvh] overflow-y-auto px-5 pt-3 pb-6 translate-y-full invisible transition-all duration-300">
        <div class="bb-sheet-handle w-10 h-1 rounded-full bg-slate-300 mx-auto mb-3.5"></div>

        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-[#0b1b3d]">Menu Admin</h2>
            <button type="button"
                    onclick="bbCloseSheet('bbAdminMoreSheet', 'bbAdminMoreBackdrop')"
                    aria-label="Tutup menu"
                    class="w-8 h-8 rounded-full bg-[#f4f7fc] text-[#7b8798] flex items-center justify-center active:scale-90 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                </svg>
            </button>
        </div>

        <?php if (!empty($user)): ?>
            <div class="p-3.5 rounded-2xl bg-[#061a3a] text-white flex items-center gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-xl bg-[#0061ff] text-white font-bold text-base flex items-center justify-center flex-shrink-0 shadow-md shadow-blue-600/30">
                    <?= e($initial ?? 'A') ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold text-white truncate"><?= e($user['nama_petugas']) ?></div>
                    <div class="text-[11px] text-slate-300 capitalize">
                        <?= e($user['peran']) ?> &middot; Cabang <?= e($user['cabang_tugas']) ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="space-y-1">
            <a href="<?= url('admin/arsip/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $adminNavNow === 'arsip' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $adminNavNow === 'arsip' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>
                    </svg>
                </span>
                <span class="flex-1">Arsip &amp; Jadwal Piket</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= url('admin/tim/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $adminNavNow === 'tim' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $adminNavNow === 'tim' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                    </svg>
                </span>
                <span class="flex-1">Tim BookBase (Halaman Tentang)</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= url('admin/query/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $adminNavNow === 'praktikum' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $adminNavNow === 'praktikum' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/>
                    </svg>
                </span>
                <span class="flex-1">Query Praktikum Q1–Q20</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= url('beranda/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-[#0b1b3d] font-medium hover:bg-[#f4f7fc] transition">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-[#f4f7fc] text-[#7b8798]">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                    </svg>
                </span>
                <span class="flex-1">Website Pengunjung</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= url('database/SBD3F_Kelompok2_Praktikum_Perpustakaan.sql') ?>" download class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-[#0b1b3d] font-medium hover:bg-[#f4f7fc] transition">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-[#f4f7fc] text-[#7b8798]">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                    </svg>
                </span>
                <span class="flex-1">Unduh Berkas Database .SQL</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <div class="pt-2 mt-2 border-t border-[#f1f4f9]">
                <a href="<?= url('logout/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-rose-600 font-semibold hover:bg-rose-50 transition">
                    <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-rose-50 text-rose-600">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                        </svg>
                    </span>
                    <span class="flex-1">Keluar Admin</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        function bbToggleMobileSearch(barId, btnId, inputId) {
            const bar = document.getElementById(barId);
            const btn = document.getElementById(btnId);
            if (!bar) return;
            const willOpen = bar.classList.contains('hidden');
            bar.classList.toggle('hidden', !willOpen);
            if (btn) {
                btn.classList.toggle('active', willOpen);
                btn.classList.toggle('bg-[#eef4ff]', willOpen);
                btn.classList.toggle('text-[#0061ff]', willOpen);
                btn.classList.toggle('bg-[#f4f7fc]', !willOpen);
                btn.classList.toggle('text-[#0b1b3d]', !willOpen);
            }
            if (willOpen && inputId) {
                const inp = document.getElementById(inputId);
                if (inp) setTimeout(() => inp.focus(), 60);
            }
        }

        function bbOpenSheet(sheetId, backdropId) {
            const sheet = document.getElementById(sheetId);
            const backdrop = document.getElementById(backdropId);
            if (!sheet || !backdrop) return;
            sheet.classList.remove('translate-y-full', 'invisible');
            sheet.classList.add('translate-y-0', 'visible', 'is-open');
            backdrop.classList.remove('opacity-0', 'invisible', 'pointer-events-none');
            backdrop.classList.add('opacity-100', 'visible', 'pointer-events-auto', 'is-open');
            document.body.style.overflow = 'hidden';
        }

        function bbCloseSheet(sheetId, backdropId) {
            const sheet = document.getElementById(sheetId);
            const backdrop = document.getElementById(backdropId);
            if (sheet) {
                sheet.classList.remove('translate-y-0', 'visible', 'is-open');
                sheet.classList.add('translate-y-full', 'invisible');
            }
            if (backdrop) {
                backdrop.classList.remove('opacity-100', 'visible', 'pointer-events-auto', 'is-open');
                backdrop.classList.add('opacity-0', 'invisible', 'pointer-events-none');
            }
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                bbCloseSheet('bbAdminMoreSheet', 'bbAdminMoreBackdrop');
            }
        });
    </script>

    <script src="<?= url('assets/js/motion.js') ?>" defer></script>
</body>
</html>

