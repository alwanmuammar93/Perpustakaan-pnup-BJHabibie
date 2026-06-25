<?php
// test_koneksi.php — Upload ke htdocs, hapus setelah selesai!
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Cek lokasi config.php dulu
$configPath = '';
if (file_exists(__DIR__ . '/includes/config.php')) {
    $configPath = __DIR__ . '/includes/config.php';
} elseif (file_exists(__DIR__ . '/config.php')) {
    $configPath = __DIR__ . '/config.php';
} else {
    die("❌ config.php tidak ditemukan di /includes/ maupun root!");
}

require_once $configPath;

echo "<h2>🔍 Test Supabase Koneksi</h2><hr>";

// ── 1. Konfigurasi ──────────────────────────────────────────
echo "<h3>1. Konfigurasi</h3>";
echo "Config path : <code>$configPath</code><br>";
echo "SUPA_URL    : <code>" . SUPA_URL . "</code><br>";
echo "SUPA_KEY    : <code>" . substr(SUPA_KEY, 0, 25) . "...</code><br>";
echo "allow_url_fopen : <strong>" . (ini_get('allow_url_fopen') ? '✅ ON' : '❌ OFF') . "</strong><br>";
echo "cURL tersedia   : <strong>" . (function_exists('curl_init') ? '✅ YA' : '❌ TIDAK') . "</strong><br>";

// ── 2. Test file_get_contents ke Supabase ──────────────────
echo "<h3>2. Test Koneksi (file_get_contents)</h3>";
$url = SUPA_URL . '/rest/v1/rpc/run_query';
$payload = json_encode(['query' => 'SELECT 1 AS ping']);
$opts = [
    'http' => [
        'method'        => 'POST',
        'header'        => implode("\r\n", [
            'Content-Type: application/json',
            'apikey: '               . SUPA_KEY,
            'Authorization: Bearer ' . SUPA_KEY,
        ]),
        'content'       => $payload,
        'timeout'       => 15,
        'ignore_errors' => true,
    ]
];
$ctx  = stream_context_create($opts);
$resp = @file_get_contents($url, false, $ctx);

if ($resp === false) {
    echo "❌ <strong>file_get_contents GAGAL</strong> — InfinityFree kemungkinan blokir request ke Supabase<br>";
    echo "→ Solusi: Ganti ke cURL (saya siapkan di bawah)<br>";
} else {
    $httpCode = 0;
    preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0] ?? '', $m);
    $httpCode = $m[1] ?? 0;
    echo "HTTP Code : <strong>$httpCode</strong><br>";
    echo "Response  : <pre>" . htmlspecialchars($resp) . "</pre>";
    if ($httpCode == 200) {
        echo "✅ <strong>Koneksi file_get_contents BERHASIL!</strong><br>";
    } else {
        echo "⚠️ Koneksi sampai tapi ada error HTTP $httpCode<br>";
    }
}

// ── 3. Test supaQuery langsung ──────────────────────────────
echo "<h3>3. Test supaQuery()</h3>";
$hasil = supaQuery("SELECT COUNT(*)::int AS total FROM fact_kunjungan");
if (empty($hasil)) {
    echo "❌ supaQuery() return kosong — koneksi gagal atau tabel kosong<br>";
} elseif (isset($hasil[0]['total'])) {
    echo "✅ <strong>supaQuery() BERHASIL!</strong><br>";
    echo "Jumlah baris fact_kunjungan: <strong>" . $hasil[0]['total'] . "</strong><br>";
} else {
    echo "⚠️ Response tidak terduga:<br><pre>" . json_encode($hasil, JSON_PRETTY_PRINT) . "</pre>";
}

// ── 4. Cek semua tabel ──────────────────────────────────────
echo "<h3>4. Cek Semua Tabel</h3>";
$tabelList = ['fact_kunjungan', 'fact_peminjaman', 'dim_anggota', 'dim_buku', 'dim_waktu'];
foreach ($tabelList as $tabel) {
    $r = supaQuery("SELECT COUNT(*)::int AS n FROM $tabel");
    $n = $r[0]['n'] ?? '❌ gagal';
    echo "$tabel : <strong>$n</strong> baris<br>";
}

echo "<hr><p style='color:red;font-size:12px'>⚠️ Hapus file ini setelah selesai testing!</p>";