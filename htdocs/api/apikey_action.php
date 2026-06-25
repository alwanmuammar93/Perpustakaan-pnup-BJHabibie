<?php
// ============================================================
//  APIKEY_ACTION.PHP — Endpoint aksi API Key untuk user
//  Lokasi: api/apikey_action.php
//
//  Aksi yang didukung (via POST field 'payload'):
//  - regen → regenerasi API Key milik user yang login
//
//  Hanya bisa diakses user yang sudah login.
//  Tidak memerlukan api_key (aksi internal dari dalam web).
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/apikey.php';

// ── Hanya POST ───────────────────────────────────────────────
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'POST') {
    jsonResponse(['ok' => false, 'pesan' => 'Method tidak didukung.'], 405);
}

// ── Harus sudah login ────────────────────────────────────────
if (!isLoggedIn()) {
    jsonResponse(['ok' => false, 'pesan' => 'Akses ditolak. Silakan login terlebih dahulu.'], 401);
}

// ── Hanya role 'user' yang punya API Key ────────────────────
$role = getLoggedInRole();
if ($role !== 'user') {
    jsonResponse(['ok' => false, 'pesan' => 'Manager tidak memerlukan API Key.'], 403);
}

// ── Baca body ────────────────────────────────────────────────
$body = getPostBody();
$aksi = $body['aksi'] ?? '';

if ($aksi === '') {
    jsonResponse(['ok' => false, 'pesan' => "Field 'aksi' wajib diisi."], 400);
}

$username = getLoggedInUser();

// ── AKSI: regen ──────────────────────────────────────────────
if ($aksi === 'regen') {
    $result = apikeyRegen($username);

    if ($result['ok']) {
        jsonResponse([
            'ok'            => true,
            'pesan'         => $result['pesan'],
            'key'           => $result['key'],
            'cooldown_sisa' => $result['cooldown_sisa'],
        ], 200);
    }

    jsonResponse([
        'ok'            => false,
        'pesan'         => $result['pesan'],
        'cooldown_sisa' => $result['cooldown_sisa'] ?? 0,
    ], 429);
}

// ── Aksi tidak dikenal ───────────────────────────────────────
jsonResponse(['ok' => false, 'pesan' => "Aksi '{$aksi}' tidak dikenal."], 400);