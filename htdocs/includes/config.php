<?php
// ============================================================
//  CONFIG.PHP — Perpustakaan PNUP Data Warehouse
//  Koneksi ke Supabase via REST API
//
//  CATATAN: File ini AMAN untuk GitHub.
//  Kredensial asli disimpan di config.local.php (tidak di-commit)
// ============================================================

// Load kredensial dari config.local.php jika ada (lokal/hosting)
// Jika tidak ada, gunakan environment variable sebagai fallback
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// Fallback ke environment variable jika config.local.php tidak ada
if (!defined('SUPA_URL')) {
    define('SUPA_URL', getenv('SUPA_URL') ?: '');
}
if (!defined('SUPA_KEY')) {
    define('SUPA_KEY', getenv('SUPA_KEY') ?: '');
}

define('APP_NAME',    'Dashboard Perpustakaan PNUP');
define('APP_VERSION', '1.0.0');
date_default_timezone_set('Asia/Makassar');
define('DEBUG_MODE', true);

// ============================================================
//  FUNGSI UTAMA: Query SQL via Supabase RPC
// ============================================================
function supaQuery(string $sql): array {
    $url     = SUPA_URL . '/rest/v1/rpc/run_query';
    $payload = json_encode(['query' => $sql]);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'apikey: '               . SUPA_KEY,
            'Authorization: Bearer ' . SUPA_KEY,
            'Prefer: return=representation',
            'Content-Length: '       . strlen($payload),
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlErr !== '') {
        if (DEBUG_MODE) {
            die(json_encode([
                'status'     => 'error',
                'pesan'      => 'cURL gagal — server tidak bisa dijangkau',
                'curl_error' => $curlErr,
                'url'        => $url,
            ], JSON_PRETTY_PRINT));
        }
        return [];
    }
    $data = json_decode($response, true);
    if ($httpCode !== 200) {
        if (DEBUG_MODE) {
            die(json_encode([
                'status'    => 'error',
                'http_code' => $httpCode,
                'response'  => $data,
                'sql'       => $sql,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        return [];
    }
    return is_array($data) ? $data : [];
}

// ============================================================
//  FUNGSI: Insert data via Supabase REST API
// ============================================================
function supaInsert(string $table, array $data): array {
    $url     = SUPA_URL . '/rest/v1/' . $table;
    $payload = json_encode($data);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'apikey: '               . SUPA_KEY,
            'Authorization: Bearer ' . SUPA_KEY,
            'Prefer: return=representation',
            'Content-Length: '       . strlen($payload),
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlErr !== '') {
        return ['ok' => false, 'error' => 'cURL gagal: ' . $curlErr];
    }
    $decoded = json_decode($response, true);
    if ($httpCode === 201) {
        return ['ok' => true, 'data' => $decoded];
    }
    return ['ok' => false, 'http_code' => $httpCode, 'error' => $decoded];
}

// ============================================================
//  FUNGSI: Update data via Supabase REST API (PATCH)
// ============================================================
function supaUpdate(string $table, array $data, string $filter): array {
    $url     = SUPA_URL . '/rest/v1/' . $table . '?' . $filter;
    $payload = json_encode($data);
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'PATCH',
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'apikey: '               . SUPA_KEY,
            'Authorization: Bearer ' . SUPA_KEY,
            'Prefer: return=representation',
            'Content-Length: '       . strlen($payload),
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlErr !== '') {
        return ['ok' => false, 'error' => 'cURL gagal: ' . $curlErr];
    }
    $decoded = json_decode($response, true);
    if ($httpCode === 200) {
        return ['ok' => true, 'data' => $decoded];
    }
    return ['ok' => false, 'http_code' => $httpCode, 'error' => $decoded];
}

// ============================================================
//  FUNGSI: Delete data via Supabase REST API
// ============================================================
function supaDelete(string $table, string $filter): array {
    $url = SUPA_URL . '/rest/v1/' . $table . '?' . $filter;
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'DELETE',
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'apikey: '               . SUPA_KEY,
            'Authorization: Bearer ' . SUPA_KEY,
            'Prefer: return=representation',
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlErr !== '') {
        return ['ok' => false, 'error' => 'cURL gagal: ' . $curlErr];
    }
    $decoded = json_decode($response, true);
    if ($httpCode === 200) {
        return ['ok' => true, 'data' => $decoded];
    }
    return ['ok' => false, 'http_code' => $httpCode, 'error' => $decoded];
}

// ============================================================
//  FUNGSI: Baca body POST via $_POST['payload']
// ============================================================
function getPostBody(): array {
    $raw = $_POST['payload'] ?? '';
    if ($raw === '') return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

// ============================================================
//  HELPER
// ============================================================
function jsonResponse(array $data, int $httpCode = 200): void {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function getParam(string $key, $default = null, string $type = 'string') {
    $val = $_GET[$key] ?? $_POST[$key] ?? $default;
    return match($type) {
        'int'   => (int) $val,
        'float' => (float) $val,
        'bool'  => filter_var($val, FILTER_VALIDATE_BOOLEAN),
        default => htmlspecialchars(trim((string)$val), ENT_QUOTES, 'UTF-8'),
    };
}

function formatAngka(int|float $n): string {
    return number_format($n, 0, ',', '.');
}

// ============================================================
//  TOKEN MIDDLEWARE
// ============================================================
(function () {
    $scriptPath = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if (strpos(str_replace('\\', '/', $scriptPath), '/api/') === false) {
        return;
    }

    $method = strtoupper($_GET['_method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (in_array($method, ['GET', 'OPTIONS'])) {
        return;
    }

    $tokenFile = __DIR__ . '/token.php';
    if (!file_exists($tokenFile)) {
        return;
    }
    require_once $tokenFile;

    if (!consumeToken()) {
        $info    = getTokenInfo();
        $resetIn = $info['reset_in'] ?? 0;
        $menit   = (int) floor($resetIn / 60);
        $detik   = (int) ($resetIn % 60);
        $sisaText = $menit > 0
            ? "{$menit} menit {$detik} detik"
            : "{$detik} detik";

        jsonResponse([
            'status' => 'error',
            'pesan'  => "Token habis. Silakan coba lagi dalam {$sisaText}.",
            'token'  => $info,
        ], 429);
    }
})();

// ============================================================
//  API KEY MIDDLEWARE
// ============================================================
(function () {
    $scriptPath = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if (strpos(str_replace('\\', '/', $scriptPath), '/api/') === false) {
        return;
    }

    $method = strtoupper($_GET['_method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'OPTIONS') {
        return;
    }

    $referer   = $_SERVER['HTTP_REFERER'] ?? '';
    $ownDomain = $_SERVER['HTTP_HOST']    ?? '';

    if ($referer !== '' && $ownDomain !== '') {
        $refererHost = parse_url($referer, PHP_URL_HOST) ?? '';
        if ($refererHost === $ownDomain) {
            return;
        }
    }

    $apikeyFile = __DIR__ . '/apikey.php';
    if (!file_exists($apikeyFile)) {
        return;
    }
    require_once $apikeyFile;

    $key    = trim($_GET['api_key'] ?? '');
    $result = apikeyValidate($key);

    if (!$result['valid']) {
        $httpCode = $result['status'] === 'inactive' ? 403 : 401;
        jsonResponse([
            'status' => 'error',
            'pesan'  => $result['pesan'],
            'kode'   => $result['status'],
            'info'   => 'Sertakan API Key Anda: ?api_key=YOUR_KEY',
        ], $httpCode);
    }
})();