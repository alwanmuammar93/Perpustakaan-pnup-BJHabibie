<?php
// ============================================================
//  TOKEN.PHP — Sistem Token per User (File-based)
//  Lokasi: includes/token.php
//
//  Aturan:
//  - Setiap user punya 10 token
//  - POST/PUT/DELETE mengurangi 1 token (GET bebas)
//  - Token habis → tunggu 1 jam → penuh kembali (10)
//  - Role 'manager' → token selalu penuh, tidak pernah berkurang
//  - Token disimpan di data/tokens.json (bukan session)
// ============================================================

define('TOKEN_MAX',    10);
define('TOKEN_REGEN',  3600);  // 1 jam dalam detik
define('TOKEN_FILE',   __DIR__ . '/../data/tokens.json');

// ── Pastikan folder data/ dan file tokens.json ada ──────────
function _tokenEnsureFile(): void {
    $dir = dirname(TOKEN_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (!file_exists(TOKEN_FILE)) {
        file_put_contents(TOKEN_FILE, json_encode([], JSON_PRETTY_PRINT));
    }
}

// ── Baca semua token dari file ───────────────────────────────
function _tokenReadAll(): array {
    _tokenEnsureFile();
    $raw = file_get_contents(TOKEN_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ── Tulis semua token ke file ────────────────────────────────
function _tokenWriteAll(array $data): void {
    _tokenEnsureFile();
    file_put_contents(TOKEN_FILE, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

// ── Ambil username dari session ──────────────────────────────
function _tokenGetUser(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['pnup_user'] ?? '';
}

// ── Ambil role dari session ──────────────────────────────────
function _tokenGetRole(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['pnup_role'] ?? 'user';
}

// ── Init token user jika belum ada di file ───────────────────
function _tokenInitUser(string $username): void {
    $all = _tokenReadAll();
    if (!isset($all[$username])) {
        $all[$username] = [
            'sisa'       => TOKEN_MAX,
            'maks'       => TOKEN_MAX,
            'reset_time' => null,
        ];
        _tokenWriteAll($all);
    }
}

// ── Cek & jalankan regenerasi jika sudah 1 jam ───────────────
function _tokenCheckRegen(string $username): void {
    $all = _tokenReadAll();
    if (!isset($all[$username])) return;

    $entry = $all[$username];
    if (
        $entry['sisa'] <= 0 &&
        $entry['reset_time'] !== null &&
        (time() - $entry['reset_time']) >= TOKEN_REGEN
    ) {
        $all[$username]['sisa']       = TOKEN_MAX;
        $all[$username]['reset_time'] = null;
        _tokenWriteAll($all);
    }
}

// ============================================================
//  PUBLIC API
// ============================================================

/**
 * Kurangi 1 token untuk user yang sedang login.
 * Manager tidak pernah berkurang.
 * Return true  → boleh lanjut
 * Return false → token habis, tolak request
 */
function consumeToken(): bool {
    $username = _tokenGetUser();
    $role     = _tokenGetRole();

    // Manager selalu diizinkan, token tidak berkurang
    if ($role === 'manager') {
        return true;
    }

    if ($username === '') return true; // tidak ada session → lewati

    _tokenInitUser($username);
    _tokenCheckRegen($username);

    $all = _tokenReadAll();

    if ($all[$username]['sisa'] <= 0) {
        return false;
    }

    $all[$username]['sisa']--;

    // Catat waktu saat token baru saja habis
    if ($all[$username]['sisa'] === 0) {
        $all[$username]['reset_time'] = time();
    }

    _tokenWriteAll($all);
    return true;
}

/**
 * Info token user yang sedang login.
 */
function getTokenInfo(): array {
    $username = _tokenGetUser();
    $role     = _tokenGetRole();

    // Manager → selalu penuh
    if ($role === 'manager') {
        return [
            'sisa'     => TOKEN_MAX,
            'maks'     => TOKEN_MAX,
            'habis'    => false,
            'reset_in' => null,
            'reset_at' => null,
        ];
    }

    if ($username === '') {
        return [
            'sisa'     => TOKEN_MAX,
            'maks'     => TOKEN_MAX,
            'habis'    => false,
            'reset_in' => null,
            'reset_at' => null,
        ];
    }

    _tokenInitUser($username);
    _tokenCheckRegen($username);

    $all   = _tokenReadAll();
    $entry = $all[$username];
    $sisa  = (int) $entry['sisa'];
    $habis = $sisa <= 0;

    $resetIn = null;
    $resetAt = null;

    if ($habis && $entry['reset_time'] !== null) {
        $resetAt = (int) $entry['reset_time'] + TOKEN_REGEN;
        $resetIn = max(0, $resetAt - time());
    }

    return [
        'sisa'     => $sisa,
        'maks'     => TOKEN_MAX,
        'habis'    => $habis,
        'reset_in' => $resetIn,
        'reset_at' => $resetAt,
    ];
}

/**
 * Ambil token semua user — untuk halaman manager.
 */
function getAllTokenInfo(): array {
    _tokenEnsureFile();
    $all    = _tokenReadAll();
    $result = [];

    foreach ($all as $username => $entry) {
        $sisa  = (int) $entry['sisa'];
        $habis = $sisa <= 0;

        $resetIn = null;
        $resetAt = null;

        if ($habis && !empty($entry['reset_time'])) {
            $elapsed = time() - (int) $entry['reset_time'];
            if ($elapsed >= TOKEN_REGEN) {
                // Sudah bisa regen — update langsung
                $all[$username]['sisa']       = TOKEN_MAX;
                $all[$username]['reset_time'] = null;
                _tokenWriteAll($all);
                $sisa    = TOKEN_MAX;
                $habis   = false;
            } else {
                $resetAt = (int) $entry['reset_time'] + TOKEN_REGEN;
                $resetIn = max(0, $resetAt - time());
            }
        }

        $result[$username] = [
            'sisa'     => $sisa,
            'maks'     => TOKEN_MAX,
            'habis'    => $habis,
            'reset_in' => $resetIn,
            'reset_at' => $resetAt,
        ];
    }

    return $result;
}

/**
 * Reset token satu user — dipanggil oleh manager.
 */
function resetTokenUser(string $username): bool {
    _tokenEnsureFile();
    $all = _tokenReadAll();
    if (!isset($all[$username])) return false;

    $all[$username]['sisa']       = TOKEN_MAX;
    $all[$username]['reset_time'] = null;
    _tokenWriteAll($all);
    return true;
}

/**
 * Reset token semua user sekaligus — dipanggil oleh manager.
 */
function resetAllTokens(): void {
    $all = _tokenReadAll();
    foreach ($all as $username => $_) {
        $all[$username]['sisa']       = TOKEN_MAX;
        $all[$username]['reset_time'] = null;
    }
    _tokenWriteAll($all);
}

/**
 * Reset token manual untuk user sendiri — admin/debug.
 */
function resetToken(): void {
    $username = _tokenGetUser();
    if ($username !== '') resetTokenUser($username);
}