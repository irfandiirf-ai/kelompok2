<?php /** Panel kanan biru tua — Kartu Anggota Digital */ ?>
<aside class="mx-4 mb-4 rounded-2xl xl:mx-0 xl:mb-0 xl:rounded-none xl:w-[300px] bg-[#061a3a] text-white p-6 xl:p-7 flex flex-col justify-between flex-shrink-0 shadow-lg xl:shadow-none">
    <div>
        <div class="text-center">
            <div class="w-20 h-20 mx-auto rounded-2xl bg-[#0061ff] text-white font-bold text-2xl flex items-center justify-center shadow-xl shadow-blue-600/30">
                <?= e(strtoupper(substr(trim($profil['nama_anggota']), 0, 1))) ?>
            </div>
            <span class="inline-block mt-4 px-3 py-0.5 rounded-full bg-white/10 text-blue-300 font-mono-code text-xs font-semibold">
                <?= e($profil['id_anggota']) ?>
            </span>
            <h2 class="text-base font-bold text-white mt-2"><?= e($profil['nama_anggota']) ?></h2>
            <p class="text-xs text-slate-300 capitalize mt-0.5"><?= e($profil['jenis_anggota']) ?> &middot; Fakultas <?= e($profil['kd_fakultas']) ?></p>
        </div>

        <div class="grid grid-cols-3 text-center mt-6 py-3 border-y border-white/10">
            <div>
                <div class="text-sm font-bold text-white"><?= count($pinjamanAktif) ?>/4</div>
                <div class="text-[10.5px] text-slate-400 mt-0.5">Pinjam</div>
            </div>
            <div class="border-x border-white/15">
                <div class="text-sm font-bold text-emerald-400"><?= (int) $profil['masa_pinjam_hari'] ?> Hr</div>
                <div class="text-[10.5px] text-slate-400 mt-0.5">Durasi</div>
            </div>
            <div>
                <div class="text-sm font-bold text-white"><?= $totalRiwayat ?></div>
                <div class="text-[10.5px] text-slate-400 mt-0.5">Riwayat</div>
            </div>
        </div>

        <div class="mt-5 space-y-2.5 text-xs text-slate-300">
            <div class="flex justify-between">
                <span class="text-slate-400">Tarif Denda / Hari</span>
                <strong class="font-mono-code text-white"><?= formatRupiah($profil['tarif_per_hari']) ?></strong>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-400">Maksimum Denda</span>
                <strong class="font-mono-code text-white"><?= formatRupiah($profil['maks_denda']) ?></strong>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-slate-400">Email</span>
                <span class="text-white truncate max-w-[160px]"><?= e($profil['email']) ?></span>
            </div>
        </div>
    </div>

    <div class="mt-7 pt-4 border-t border-white/10">
        <a href="<?= url('katalog/') ?>?tersedia=1"
           class="w-full py-3.5 px-5 rounded-xl bg-[#0061ff] hover:bg-[#0051d6] text-white font-semibold text-sm flex items-center justify-center gap-2 transition shadow-lg shadow-blue-600/35">
            <span>Jelajahi &amp; Pinjam Buku</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    </div>
</aside>
