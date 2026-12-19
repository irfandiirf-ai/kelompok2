        </div>
    </div>

    <!-- MOBILE BOTTOM NAVIGATION BAR (< 1024px) -->
    <?php
    $navNow = $activePublicNav ?? '';
    $isAccountSheetActive = in_array($navNow, ['profil', 'layanan', 'about'], true);
    ?>
    <nav class="bb-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-lg border-t border-[#e5eaf2] shadow-[0_-6px_24px_rgba(11,27,61,0.06)] px-1.5 pt-1.5 pb-2" aria-label="Navigasi utama mobile">
        <div class="bb-bottom-nav-grid grid grid-cols-5 items-center max-w-[560px] mx-auto gap-0.5">
            <a href="<?= url('beranda/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $navNow === 'beranda' ? 'active' : 'text-[#7b8798]' ?>" <?= $navNow === 'beranda' ? 'style="color:#062B55!important"' : '' ?>>
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $navNow === 'beranda' ? 'bb-bnav-icon-active' : '' ?>" <?= $navNow === 'beranda' ? 'style="background:#FFD84D!important;color:#062B55!important"' : '' ?>>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $navNow === 'beranda' ? 'font-bold' : 'font-medium' ?>" <?= $navNow === 'beranda' ? 'style="color:#062B55!important"' : '' ?>>Jelajahi</span>
            </a>

            <a href="<?= url('katalog/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $navNow === 'katalog' ? 'active' : 'text-[#7b8798]' ?>" <?= $navNow === 'katalog' ? 'style="color:#062B55!important"' : '' ?>>
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $navNow === 'katalog' ? 'bb-bnav-icon-active' : '' ?>" <?= $navNow === 'katalog' ? 'style="background:#FFD84D!important;color:#062B55!important"' : '' ?>>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $navNow === 'katalog' ? 'font-bold' : 'font-medium' ?>" <?= $navNow === 'katalog' ? 'style="color:#062B55!important"' : '' ?>>Katalog</span>
            </a>

            <a href="<?= url('member/dashboard/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $navNow === 'pustaka' ? 'active' : 'text-[#7b8798]' ?>" <?= $navNow === 'pustaka' ? 'style="color:#062B55!important"' : '' ?>>
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $navNow === 'pustaka' ? 'bb-bnav-icon-active' : '' ?>" <?= $navNow === 'pustaka' ? 'style="background:#FFD84D!important;color:#062B55!important"' : '' ?>>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                    <?php if (($notifCount ?? 0) > 0): ?>
                        <span class="bb-bnav-badge absolute -top-0.5 right-1 min-w-[15px] h-[15px] px-1 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center ring-2 ring-white"><?= (int) $notifCount ?></span>
                    <?php endif; ?>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $navNow === 'pustaka' ? 'font-bold' : 'font-medium' ?>" <?= $navNow === 'pustaka' ? 'style="color:#062B55!important"' : '' ?>>Pustaka</span>
            </a>

            <a href="<?= url('member/riwayat/') ?>" class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $navNow === 'riwayat' ? 'active' : 'text-[#7b8798]' ?>" <?= $navNow === 'riwayat' ? 'style="color:#062B55!important"' : '' ?>>
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $navNow === 'riwayat' ? 'bb-bnav-icon-active' : '' ?>" <?= $navNow === 'riwayat' ? 'style="background:#FFD84D!important;color:#062B55!important"' : '' ?>>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $navNow === 'riwayat' ? 'font-bold' : 'font-medium' ?>" <?= $navNow === 'riwayat' ? 'style="color:#062B55!important"' : '' ?>>Riwayat</span>
            </a>

            <button type="button"
                    onclick="bbOpenSheet('bbMobileAccountSheet', 'bbMobileAccountBackdrop')"
                    class="bb-bnav-item flex flex-col items-center justify-center gap-0.5 py-1 px-0.5 rounded-xl <?= $isAccountSheetActive ? 'active' : 'text-[#7b8798]' ?>" <?= $isAccountSheetActive ? 'style="color:#062B55!important"' : '' ?>>
                <span class="bb-bnav-icon w-11 h-7 rounded-full flex items-center justify-center relative <?= $isAccountSheetActive ? 'bb-bnav-icon-active' : '' ?>" <?= $isAccountSheetActive ? 'style="background:#FFD84D!important;color:#062B55!important"' : '' ?>>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                    </svg>
                </span>
                <span class="bb-bnav-label text-[10.5px] leading-tight truncate max-w-full <?= $isAccountSheetActive ? 'font-bold' : 'font-medium' ?>" <?= $isAccountSheetActive ? 'style="color:#062B55!important"' : '' ?>>Akun</span>
            </button>
        </div>
    </nav>

    <!-- MOBILE ACCOUNT & MENU BOTTOM SHEET (< 1024px) -->
    <div id="bbMobileAccountBackdrop"
         onclick="bbCloseSheet('bbMobileAccountSheet', 'bbMobileAccountBackdrop')"
         class="bb-sheet-backdrop lg:hidden fixed inset-0 z-50 bg-[#061a3a]/50 backdrop-blur-sm opacity-0 invisible pointer-events-none transition-all duration-200"></div>

    <div id="bbMobileAccountSheet"
         role="dialog"
         aria-modal="true"
         aria-label="Menu Akun & Layanan"
         class="bb-sheet-panel lg:hidden fixed inset-x-0 bottom-0 z-[55] bg-white rounded-t-3xl shadow-2xl max-h-[85dvh] overflow-y-auto px-5 pt-3 pb-6 translate-y-full invisible transition-all duration-300">
        <div class="bb-sheet-handle w-10 h-1 rounded-full bg-slate-300 mx-auto mb-3.5"></div>

        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-[#0b1b3d]">Akun &amp; Layanan</h2>
            <button type="button"
                    onclick="bbCloseSheet('bbMobileAccountSheet', 'bbMobileAccountBackdrop')"
                    aria-label="Tutup menu"
                    class="w-8 h-8 rounded-full bg-[#f4f7fc] text-[#7b8798] flex items-center justify-center active:scale-90 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
                </svg>
            </button>
        </div>

        <?php if (!empty($loggedMember)): ?>
            <div class="p-3.5 rounded-2xl bg-[#061a3a] text-white flex items-center gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-xl bg-[#0061ff] text-white font-bold text-base flex items-center justify-center flex-shrink-0 shadow-md shadow-blue-600/30">
                    <?= e(strtoupper(substr($loggedMember['nama_anggota'], 0, 1))) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold text-white truncate"><?= e($loggedMember['nama_anggota']) ?></div>
                    <div class="text-[11px] text-blue-300 font-mono-code">
                        <?= e($loggedMember['id_anggota']) ?> &middot; <span class="capitalize font-sans text-slate-300"><?= e($loggedMember['jenis_anggota'] ?? 'Anggota') ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="p-4 rounded-2xl bg-[#f4f7fc] border border-[#e5eaf2] mb-4 space-y-3">
                <div>
                    <div class="text-sm font-bold text-[#0b1b3d]">Masuk ke BookBase FTII</div>
                    <p class="text-xs text-[#7b8798] mt-0.5">Pinjam koleksi buku lintas cabang dan pantau tenggat langsung dari ponsel Anda.</p>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="<?= url('login/') ?>" class="inst-btn inst-btn-outline text-xs py-2.5">Masuk</a>
                    <a href="<?= url('daftar/') ?>" class="inst-btn inst-btn-primary text-xs py-2.5">Buat Akun</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="space-y-1">
            <?php if (!empty($loggedMember)): ?>
                <a href="<?= url('member/profil/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $navNow === 'profil' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                    <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $navNow === 'profil' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                        </svg>
                    </span>
                    <span class="flex-1">Pengaturan Profil &amp; Password</span>
                    <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                </a>

                <a href="<?= url('member/pinjam/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-[#0b1b3d] font-medium hover:bg-[#f4f7fc] transition">
                    <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-[#f4f7fc] text-[#7b8798]">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/>
                        </svg>
                    </span>
                    <span class="flex-1">Pinjam Koleksi Baru</span>
                    <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            <?php endif; ?>

            <a href="<?= url('layanan/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $navNow === 'layanan' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $navNow === 'layanan' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                </span>
                <span class="flex-1">Tarif Denda &amp; Jadwal Layanan</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= url('about/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] transition <?= $navNow === 'about' ? 'active bg-[#eef4ff] text-[#0061ff] font-semibold' : 'text-[#0b1b3d] font-medium hover:bg-[#f4f7fc]' ?>">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 <?= $navNow === 'about' ? 'bg-[#0061ff] text-white' : 'bg-[#f4f7fc] text-[#7b8798]' ?>">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                    </svg>
                </span>
                <span class="flex-1">Tentang BookBase &amp; Tim</span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <a href="<?= !empty($loggedAdmin) ? url('admin/dashboard/') : url('login/') . '?role=admin' ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-[#0b1b3d] font-medium hover:bg-[#f4f7fc] transition">
                <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-[#f4f7fc] text-[#7b8798]">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
                <span class="flex-1"><?= !empty($loggedAdmin) ? 'Dashboard Admin' : 'Portal Petugas / Admin' ?></span>
                <svg class="w-4 h-4 text-[#94a3b8] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <?php if (!empty($loggedMember) || !empty($loggedAdmin)): ?>
                <div class="pt-2 mt-2 border-t border-[#f1f4f9]">
                    <a href="<?= url('logout/') ?>" class="bb-sheet-row flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[13.5px] text-rose-600 font-semibold hover:bg-rose-50 transition">
                        <span class="bb-sheet-row-icon w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 bg-rose-50 text-rose-600">
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                            </svg>
                        </span>
                        <span class="flex-1">Keluar Akun</span>
                    </a>
                </div>
            <?php endif; ?>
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
                bbCloseSheet('bbMobileAccountSheet', 'bbMobileAccountBackdrop');
                if (typeof closeBookInspector === 'function') {
                    closeBookInspector();
                }
            }
        });
    </script>

    <script src="<?= url('assets/js/motion.js') ?>" defer></script>
</body>
</html>

