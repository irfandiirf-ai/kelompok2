<?php
/**
 * Generator Visual Sampul Buku 3D (BookBase Style)
 * Memberikan warna panggung (stage), warna sampul (jacket), rating simulasi konsisten,
 * dan tata letak tipografi buku yang unik untuk setiap kd_buku.
 */

function getBookVisualTheme(string $kdBuku, string $kdKategori = ''): array
{
    $themes = [
        // Sage Green Stage + Crisp White Book Jacket (mirip "The Psychology of Money")
        [
            'stage_bg'    => '#758e85',
            'jacket_bg'   => '#f8faf9',
            'jacket_text' => '#102a24',
            'accent'      => '#2d6a4f',
            'sub_text'    => '#52796f',
            'rating'      => '4.9',
            'pages'       => 340,
        ],
        // Vibrant Yellow Stage + Warm Gold Jacket (mirip "How Innovation Works")
        [
            'stage_bg'    => '#ffd600',
            'jacket_bg'   => '#f5c400',
            'jacket_text' => '#ffffff',
            'accent'      => '#1e293b',
            'sub_text'    => '#fef9c3',
            'rating'      => '4.8',
            'pages'       => 384,
        ],
        // Pearl Gray Stage + Clean Editorial White Jacket (mirip "Company of One")
        [
            'stage_bg'    => '#e5e9f0',
            'jacket_bg'   => '#ffffff',
            'jacket_text' => '#0b1b3d',
            'accent'      => '#ef4444',
            'sub_text'    => '#64748b',
            'rating'      => '4.8',
            'pages'       => 312,
        ],
        // Rich Espresso Stage + Warm Ochre Jacket (mirip "Stupore E Tremori")
        [
            'stage_bg'    => '#4a2511',
            'jacket_bg'   => '#dfc15b',
            'jacket_text' => '#2b1708',
            'accent'      => '#7c2d12',
            'sub_text'    => '#5c3a1e',
            'rating'      => '4.7',
            'pages'       => 276,
        ],
        // Deep Midnight Stage + Botanical Dark Jacket (mirip "The Bees")
        [
            'stage_bg'    => '#1b263b',
            'jacket_bg'   => '#0d1321',
            'jacket_text' => '#f8fafc',
            'accent'      => '#f59e0b',
            'sub_text'    => '#94a3b8',
            'rating'      => '4.9',
            'pages'       => 410,
        ],
        // Soft Rose/Crimson Stage + Maroon Editorial Jacket (mirip "The Fact of a Body")
        [
            'stage_bg'    => '#f3e8ee',
            'jacket_bg'   => '#7f1d1d',
            'jacket_text' => '#fef2f2',
            'accent'      => '#fca5a5',
            'sub_text'    => '#fecaca',
            'rating'      => '4.8',
            'pages'       => 328,
        ],
        // Cool Ice Stage + Slate Blue Jacket (mirip "The Room")
        [
            'stage_bg'    => '#dbe7f3',
            'jacket_bg'   => '#cbd5e1',
            'jacket_text' => '#0f172a',
            'accent'      => '#0061ff',
            'sub_text'    => '#475569',
            'rating'      => '4.6',
            'pages'       => 295,
        ],
        // Dusty Blush Stage + Pastel Coral Jacket (mirip "Through the Breaking")
        [
            'stage_bg'    => '#ead7d1',
            'jacket_bg'   => '#dfb8b0',
            'jacket_text' => '#271512',
            'accent'      => '#0d9488',
            'sub_text'    => '#573630',
            'rating'      => '4.7',
            'pages'       => 264,
        ],
    ];

    $num = (int) preg_replace('/\D/', '', $kdBuku);
    $idx = ($num > 0 ? ($num - 1) : crc32($kdBuku . $kdKategori)) % count($themes);
    return $themes[abs($idx)];
}

/**
 * Merender elemen visual sampul buku 3D di dalam stage berwarna
 */
function renderBookStage(array $buku, bool $compact = false): string
{
    $theme = getBookVisualTheme($buku['kd_buku'] ?? 'BK001', $buku['kd_kategori'] ?? '');
    $judul = htmlspecialchars($buku['judul'] ?? 'Judul Buku', ENT_QUOTES, 'UTF-8');
    $penulis = htmlspecialchars($buku['penulis'] ?? 'Penulis', ENT_QUOTES, 'UTF-8');
    $kat = htmlspecialchars($buku['kd_kategori'] ?? 'BUKU', ENT_QUOTES, 'UTF-8');

    $stagePad = $compact ? 'p-3' : 'p-4 sm:p-5';
    $jacketMax = $compact ? 'max-w-[106px]' : 'max-w-[126px]';
    $titleSize = $compact ? 'text-[10px]' : 'text-[11px]';

    return '
    <div class="bb-stage ' . $stagePad . '" style="background-color: ' . $theme['stage_bg'] . ';">
        <div class="bb-jacket ' . $jacketMax . '" style="background-color: ' . $theme['jacket_bg'] . '; color: ' . $theme['jacket_text'] . ';">
            <div>
                <div class="text-[8px] font-bold uppercase tracking-widest opacity-75" style="color: ' . $theme['accent'] . ';">' . $kat . '</div>
                <div class="' . $titleSize . ' font-bold leading-snug mt-1 line-clamp-4">' . $judul . '</div>
            </div>
            <div class="pt-2 border-t border-current/10">
                <div class="w-4 h-0.5 mb-1.5 rounded" style="background-color: ' . $theme['accent'] . ';"></div>
                <div class="text-[8.5px] font-medium truncate" style="color: ' . $theme['sub_text'] . ';">' . $penulis . '</div>
            </div>
        </div>
    </div>';
}
