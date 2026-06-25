<?php
// ============================================================
//  APIKEY.PHP — Sistem API Key per User
//  Lokasi: includes/apikey.php
//
//  Aturan:
//  - Hanya role 'user' (petugas) yang punya API Key
//  - API Key format: pnup_ + 20 karakter random (unique)
//  - Regenerasi API Key ada cooldown (default 10 menit)
//  - Cooldown diatur oleh admin di api_manager.php
//  - Disimpan di data/api_keys.json
//  - Config cooldown di data/api_config.json
// ============================================================

define('APIKEY_FILE',   __DIR__ . '/../data/api_keys.json');
define('APIKEY_CONFIG', __DIR__ . '/../data/api_config.json');
define('APIKEY_PREFIX', 'pnup_');
define('APIKEY_LENGTH', 20);  // panjang random part

// ============================================================
//  FILE HELPERS
// ============================================================

function _apikeyEnsureFile(): void {
    $dir = dirname(APIKEY_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (!file_exists(APIKEY_FILE)) {
        file_put_contents(APIKEY_FILE, json_encode([], JSON_PRETTY_PRINT));
    }
    if (!file_exists(APIKEY_CONFIG)) {
        file_put_contents(APIKEY_CONFIG, json_encode([
            'cooldown_menit' => 10,
        ], JSON_PRETTY_PRINT));
    }
}

function _apikeyReadAll(): array {
    _apikeyEnsureFile();
    $raw  = file_get_contents(APIKEY_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function _apikeyWriteAll(array $data): void {
    _apikeyEnsureFile();
    file_put_contents(APIKEY_FILE, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

function _apikeyReadConfig(): array {
    _apikeyEnsureFile();
    $raw  = file_get_contents(APIKEY_CONFIG);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : ['cooldown_menit' => 10];
}

function _apikeyWriteConfig(array $data): void {
    _apikeyEnsureFile();
    file_put_contents(APIKEY_CONFIG, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

// ============================================================
//  GENERATE
// ============================================================

/**
 * Generate API Key baru yang unique.
 * Format: pnup_ + 20 karakter random (huruf + angka)
 */
function _apikeyGenerate(): string {
    $chars  = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $result = APIKEY_PREFIX;
    for ($i = 0; $i < APIKEY_LENGTH; $i++) {
        $result .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $result;
}

/**
 * Pastikan key yang digenerate benar-benar unique
 * (tidak ada di api_keys.json)
 */
function _apikeyGenerateUnique(): string {
    $all = _apikeyReadAll();
    $existingKeys = array_column($all, 'key');

    do {
        $key = _apikeyGenerate();
    } while (in_array($key, $existingKeys));

    return $key;
}

// ============================================================
//  PUBLIC API
// ============================================================

/**
 * Init API Key untuk user jika belum ada.
 * Dipanggil otomatis saat user pertama kali login.
 */
function apikeyInit(string $username): void {
    _apikeyEnsureFile();
    $all = _apikeyReadAll();

    if (!isset($all[$username])) {
        $all[$username] = [
            'key'                    => _apikeyGenerateUnique(),
            'aktif'                  => true,
            'dibuat'                 => time(),
            'last_regen'             => null,
            'regen_cooldown_selesai' => null,
        ];
        _apikeyWriteAll($all);
    }
}

/**
 * Ambil info API Key user yang sedang login.
 * Return array lengkap termasuk sisa cooldown.
 */
function apikeyGetInfo(string $username): array {
    _apikeyEnsureFile();
    $all = _apikeyReadAll();

    if (!isset($all[$username])) {
        apikeyInit($username);
        $all = _apikeyReadAll();
    }

    $entry   = $all[$username];
    $now     = time();
    $config  = _apikeyReadConfig();

    // Hitung sisa cooldown regenerasi
    $cooldownSisa = 0;
    $dalamCooldown = false;

    if (!empty($entry['regen_cooldown_selesai'])) {
        $selesai = (int) $entry['regen_cooldown_selesai'];
        if ($now < $selesai) {
            $dalamCooldown = true;
            $cooldownSisa  = $selesai - $now;
        }
    }

    return [
        'username'        => $username,
        'key'             => $entry['key'],
        'aktif'           => (bool) $entry['aktif'],
        'dibuat'          => $entry['dibuat'],
        'last_regen'      => $entry['last_regen'],
        'dalam_cooldown'  => $dalamCooldown,
        'cooldown_sisa'   => $cooldownSisa,   // detik tersisa
        'cooldown_menit'  => $config['cooldown_menit'],
    ];
}

/**
 * Regenerasi API Key user.
 * Return array: ['ok' => bool, 'pesan' => string, 'key' => string|null]
 */
function apikeyRegen(string $username): array {
    _apikeyEnsureFile();
    $all    = _apikeyReadAll();
    $config = _apikeyReadConfig();
    $now    = time();

    if (!isset($all[$username])) {
        apikeyInit($username);
        $all = _apikeyReadAll();
    }

    $entry = $all[$username];

    // Cek cooldown
    if (!empty($entry['regen_cooldown_selesai'])) {
        $selesai = (int) $entry['regen_cooldown_selesai'];
        if ($now < $selesai) {
            $sisa  = $selesai - $now;
            $menit = (int) floor($sisa / 60);
            $detik = (int) ($sisa % 60);
            return [
                'ok'    => false,
                'pesan' => "Masih dalam cooldown. Coba lagi dalam {$menit}m {$detik}d.",
                'key'   => null,
                'cooldown_sisa' => $sisa,
            ];
        }
    }

    // Generate key baru
    $newKey = _apikeyGenerateUnique();
    $cooldownDetik = (int) $config['cooldown_menit'] * 60;

    $all[$username]['key']                    = $newKey;
    $all[$username]['last_regen']             = $now;
    $all[$username]['regen_cooldown_selesai'] = $now + $cooldownDetik;

    _apikeyWriteAll($all);

    return [
        'ok'    => true,
        'pesan' => 'API Key berhasil diperbarui.',
        'key'   => $newKey,
        'cooldown_sisa' => $cooldownDetik,
    ];
}

/**
 * Validasi API Key dari request luar.
 * Return array: ['valid' => bool, 'status' => string, 'pesan' => string]
 *
 * Status kemungkinan:
 *   'missing'      → tidak ada api_key di request
 *   'invalid'      → key tidak dikenal
 *   'inactive'     → key dinonaktifkan admin
 *   'ok'           → valid dan aktif
 */
function apikeyValidate(string $key): array {
    if ($key === '') {
        return [
            'valid'  => false,
            'status' => 'missing',
            'pesan'  => 'API Key diperlukan. Sertakan ?api_key=YOUR_KEY pada URL.',
        ];
    }

    $all = _apikeyReadAll();

    // Cari key di semua user
    foreach ($all as $username => $entry) {
        if ($entry['key'] === $key) {
            if (!(bool) $entry['aktif']) {
                return [
                    'valid'  => false,
                    'status' => 'inactive',
                    'pesan'  => 'API Key Anda telah dinonaktifkan oleh admin.',
                ];
            }
            return [
                'valid'    => true,
                'status'   => 'ok',
                'pesan'    => 'OK',
                'username' => $username,
            ];
        }
    }

    return [
        'valid'  => false,
        'status' => 'invalid',
        'pesan'  => 'API Key tidak valid.',
    ];
}

// ============================================================
//  ADMIN FUNCTIONS
// ============================================================

/**
 * Ambil semua data API Key — untuk halaman api_manager.php
 */
function apikeyGetAll(): array {
    _apikeyEnsureFile();
    $all    = _apikeyReadAll();
    $config = _apikeyReadConfig();
    $now    = time();
    $result = [];

    foreach ($all as $username => $entry) {
        $dalamCooldown = false;
        $cooldownSisa  = 0;

        if (!empty($entry['regen_cooldown_selesai'])) {
            $selesai = (int) $entry['regen_cooldown_selesai'];
            if ($now < $selesai) {
                $dalamCooldown = true;
                $cooldownSisa  = $selesai - $now;
            }
        }

        $result[$username] = [
            'key'            => $entry['key'],
            'aktif'          => (bool) $entry['aktif'],
            'dibuat'         => $entry['dibuat'],
            'last_regen'     => $entry['last_regen'],
            'dalam_cooldown' => $dalamCooldown,
            'cooldown_sisa'  => $cooldownSisa,
            'cooldown_menit' => $config['cooldown_menit'],
        ];
    }

    return $result;
}

/**
 * Toggle aktif/nonaktif API Key user — oleh admin
 */
function apikeyToggle(string $username): array {
    $all = _apikeyReadAll();
    if (!isset($all[$username])) {
        return ['ok' => false, 'pesan' => 'User tidak ditemukan.'];
    }

    $all[$username]['aktif'] = !$all[$username]['aktif'];
    _apikeyWriteAll($all);

    $status = $all[$username]['aktif'] ? 'diaktifkan' : 'dinonaktifkan';
    return [
        'ok'    => true,
        'pesan' => "API Key {$username} berhasil {$status}.",
        'aktif' => $all[$username]['aktif'],
    ];
}

/**
 * Revoke & generate ulang API Key user — oleh admin
 * Tidak kena cooldown karena dilakukan admin
 */
function apikeyRevoke(string $username): array {
    $all = _apikeyReadAll();
    if (!isset($all[$username])) {
        return ['ok' => false, 'pesan' => 'User tidak ditemukan.'];
    }

    $newKey = _apikeyGenerateUnique();
    $all[$username]['key']                    = $newKey;
    $all[$username]['last_regen']             = time();
    $all[$username]['regen_cooldown_selesai'] = null; // admin reset → cooldown dihapus
    _apikeyWriteAll($all);

    return [
        'ok'    => true,
        'pesan' => "API Key {$username} berhasil di-revoke dan diperbarui.",
        'key'   => $newKey,
    ];
}

/**
 * Update cooldown menit — oleh admin
 */
function apikeySetCooldown(int $menit): void {
    $config = _apikeyReadConfig();
    $config['cooldown_menit'] = max(1, $menit); // minimal 1 menit
    _apikeyWriteConfig($config);
}

/**
 * Ambil config saat ini
 */
function apikeyGetConfig(): array {
    return _apikeyReadConfig();
}