<?php
// api/kunjungan_kalender.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

// ── Method spoofing: PUT/DELETE dikirim via ?_method= dari JS ─
$method = $_GET['_method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ── OPTIONS (preflight CORS) ─────────────────────────────────
if ($method === 'OPTIONS') {
    http_response_code(200);
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit;
}

// ── GET: ambil data kunjungan per kategori kalender ──────────
if ($method === 'GET') {
    $tahun = getParam('tahun', 0, 'int');
    $data  = getKunjunganKalender($tahun);
    jsonResponse(['status' => 'success', 'data' => $data]);
}

// ── POST: set flag kalender di dim_waktu ─────────────────────
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['tanggal', 'kategori', 'keterangan'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim($body[$field]) === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $tanggal    = trim($body['tanggal']);
    $kategori   = trim($body['kategori']);
    $keterangan = addslashes(trim($body['keterangan']));

    $kategoriValid = ['UTS', 'UAS', 'Perkuliahan', 'Liburan Akademik', 'Hari Libur', 'Lainnya'];
    if (!in_array($kategori, $kategoriValid)) {
        jsonResponse(['status' => 'error', 'pesan' => "Kategori '$kategori' tidak valid. Pilihan: " . implode(', ', $kategoriValid)], 400);
    }

    $waktu = supaQuery("
        SELECT waktu_id FROM dim_waktu
        WHERE tanggal = '$tanggal'
        LIMIT 1
    ");
    if (empty($waktu)) {
        jsonResponse(['status' => 'error', 'pesan' => "Tanggal '$tanggal' tidak ditemukan di dim_waktu."], 404);
    }
    $waktu_id = $waktu[0]['waktu_id'];

    $result = supaUpdate(
        'dim_waktu',
        [
            'is_masa_uts'              => $kategori === 'UTS',
            'is_masa_uas'              => $kategori === 'UAS',
            'is_masa_perkuliahan'      => $kategori === 'Perkuliahan',
            'is_masa_liburan_akademik' => $kategori === 'Liburan Akademik',
            'is_hari_libur'            => $kategori === 'Hari Libur',
            'kegiatan_akademik'        => $kategori !== 'Hari Libur' ? trim($body['keterangan']) : null,
            'keterangan_libur'         => $kategori === 'Hari Libur' ? trim($body['keterangan']) : null,
        ],
        'waktu_id=eq.' . $waktu_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Kalender akademik tanggal '$tanggal' berhasil diset",
            'detail' => [
                'tanggal'    => $tanggal,
                'waktu_id'   => $waktu_id,
                'kategori'   => $kategori,
                'keterangan' => trim($body['keterangan']),
            ],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── PUT: update kategori kalender di dim_waktu ───────────────
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['tanggal', 'kategori', 'keterangan'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim($body[$field]) === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $tanggal    = trim($body['tanggal']);
    $kategori   = trim($body['kategori']);
    $keterangan = addslashes(trim($body['keterangan']));

    $kategoriValid = ['UTS', 'UAS', 'Perkuliahan', 'Liburan Akademik', 'Hari Libur', 'Lainnya'];
    if (!in_array($kategori, $kategoriValid)) {
        jsonResponse(['status' => 'error', 'pesan' => "Kategori '$kategori' tidak valid. Pilihan: " . implode(', ', $kategoriValid)], 400);
    }

    $waktu = supaQuery("
        SELECT waktu_id FROM dim_waktu
        WHERE tanggal = '$tanggal'
        LIMIT 1
    ");
    if (empty($waktu)) {
        jsonResponse(['status' => 'error', 'pesan' => "Tanggal '$tanggal' tidak ditemukan di dim_waktu."], 404);
    }
    $waktu_id = $waktu[0]['waktu_id'];

    $result = supaUpdate(
        'dim_waktu',
        [
            'is_masa_uts'              => $kategori === 'UTS',
            'is_masa_uas'              => $kategori === 'UAS',
            'is_masa_perkuliahan'      => $kategori === 'Perkuliahan',
            'is_masa_liburan_akademik' => $kategori === 'Liburan Akademik',
            'is_hari_libur'            => $kategori === 'Hari Libur',
            'kegiatan_akademik'        => $kategori !== 'Hari Libur' ? trim($body['keterangan']) : null,
            'keterangan_libur'         => $kategori === 'Hari Libur' ? trim($body['keterangan']) : null,
        ],
        'waktu_id=eq.' . $waktu_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Kalender akademik tanggal '$tanggal' berhasil diupdate",
            'detail' => [
                'tanggal'    => $tanggal,
                'waktu_id'   => $waktu_id,
                'kategori'   => $kategori,
                'keterangan' => trim($body['keterangan']),
            ],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: reset semua flag kalender di dim_waktu ───────────
// Body wajib: tanggal
// Reset semua flag ke false dan keterangan ke null
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['tanggal']) || trim($body['tanggal']) === '') {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'tanggal' wajib diisi."], 400);
    }

    $tanggal = trim($body['tanggal']);

    // Cek apakah tanggal ada di dim_waktu
    $waktu = supaQuery("
        SELECT waktu_id FROM dim_waktu
        WHERE tanggal = '$tanggal'
        LIMIT 1
    ");
    if (empty($waktu)) {
        jsonResponse(['status' => 'error', 'pesan' => "Tanggal '$tanggal' tidak ditemukan di dim_waktu."], 404);
    }
    $waktu_id = $waktu[0]['waktu_id'];

    // Reset semua flag ke false dan keterangan ke null
    $result = supaUpdate(
        'dim_waktu',
        [
            'is_masa_uts'              => false,
            'is_masa_uas'              => false,
            'is_masa_perkuliahan'      => false,
            'is_masa_liburan_akademik' => false,
            'is_hari_libur'            => false,
            'kegiatan_akademik'        => null,
            'keterangan_libur'         => null,
        ],
        'waktu_id=eq.' . $waktu_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Flag kalender tanggal '$tanggal' berhasil direset ke default",
            'detail' => [
                'tanggal'  => $tanggal,
                'waktu_id' => $waktu_id,
            ],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal reset database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);