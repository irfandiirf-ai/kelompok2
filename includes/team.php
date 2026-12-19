<?php
/**
 * Data "Orang-orang di balik BookBase" (halaman About).
 *
 * Disimpan di data/tim.json (bukan di database) agar tidak ikut terhapus saat
 * database dimuat ulang dari skrip praktikum. Bila berkas belum ada, dipakai
 * data bawaan di bawah. Foto unggahan disimpan di foto_team/uploads/.
 */

const TEAM_DATA_FILE   = APP_ROOT . '/data/tim.json';
const TEAM_UPLOAD_DIR  = 'foto_team/uploads';
const TEAM_PHOTO_MAX   = 2 * 1024 * 1024; // 2 MB

function teamDefaultMembers(): array
{
    return [
        ['id' => 'putri',    'nama' => 'Putri Ramadhan',   'peran' => 'Tech Lead',              'foto' => 'foto_team/putri.png',     'portfolio' => ''],
        ['id' => 'irfandi',  'nama' => 'Irfandi Abdillah', 'peran' => 'Back End Developer',     'foto' => 'foto_team/Irfandi.webp',  'portfolio' => 'https://about.irfdesign.com'],
        ['id' => 'wildan',   'nama' => 'Wildan Malaki',    'peran' => 'Front-end Developer',    'foto' => 'foto_team/wildan.jpg',    'portfolio' => ''],
        ['id' => 'fathimah', 'nama' => 'Fathimah Ismaili', 'peran' => 'Presentation Outlining', 'foto' => 'foto_team/Fathimah.jpeg', 'portfolio' => ''],
        ['id' => 'gerald',   'nama' => 'Gerald',           'peran' => 'Brainstorming',          'foto' => '',                        'portfolio' => ''],
    ];
}

function teamLoadMembers(): array
{
    if (is_file(TEAM_DATA_FILE)) {
        $data = json_decode((string) file_get_contents(TEAM_DATA_FILE), true);
        if (is_array($data)) {
            $members = [];
            foreach ($data as $row) {
                if (!is_array($row) || empty($row['id']) || !isset($row['nama'])) {
                    continue;
                }
                $members[] = [
                    'id'        => (string) $row['id'],
                    'nama'      => (string) $row['nama'],
                    'peran'     => (string) ($row['peran'] ?? ''),
                    'foto'      => (string) ($row['foto'] ?? ''),
                    'portfolio' => (string) ($row['portfolio'] ?? ''),
                ];
            }
            return $members;
        }
    }
    return teamDefaultMembers();
}

function teamSaveMembers(array $members): bool
{
    $dir = dirname(TEAM_DATA_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return false;
    }
    $json = json_encode(array_values($members), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = TEAM_DATA_FILE . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return @rename($tmp, TEAM_DATA_FILE);
}

/** Hanya tautan http(s) yang valid; selain itu dianggap kosong. */
function teamNormalizeUrl(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    return $url;
}

/**
 * Menyimpan foto unggahan. Mengembalikan path relatif, '' bila tidak ada
 * berkas, atau melempar RuntimeException bila berkas tidak valid.
 */
function teamStoreUploadedPhoto(?array $file): string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Foto gagal diunggah. Coba lagi dengan berkas lain.');
    }
    if ($file['size'] > TEAM_PHOTO_MAX) {
        throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) {
        throw new RuntimeException('Foto harus berupa gambar JPG, PNG, atau WEBP.');
    }
    $absDir = APP_ROOT . '/' . TEAM_UPLOAD_DIR;
    if (!is_dir($absDir) && !@mkdir($absDir, 0775, true)) {
        throw new RuntimeException('Folder foto tidak dapat dibuat di server.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $absDir . '/' . $name)) {
        throw new RuntimeException('Foto tidak dapat disimpan di server.');
    }
    return TEAM_UPLOAD_DIR . '/' . $name;
}

/** Hapus berkas foto hanya bila berasal dari folder unggahan. */
function teamDeleteUploadedPhoto(string $path): void
{
    if ($path !== '' && str_starts_with($path, TEAM_UPLOAD_DIR . '/') && !str_contains($path, '..')) {
        @unlink(APP_ROOT . '/' . $path);
    }
}
