<?php
// api/kunjungan_lokasi.php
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

// ── GET: ambil data kunjungan per lokasi ─────────────────────
if ($method === 'GET') {
    $tahun = getParam('tahun', 0, 'int');
    $data  = getKunjunganPerLokasi($tahun);
    jsonResponse(['status' => 'success', 'data' => $data]);
}

// ── POST: tambah ruang baru ke dim_lokasi_ruang ──────────────
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['nama_ruang', 'nama_perpustakaan'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim($body[$field]) === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $nama_ruang = addslashes(trim($body['nama_ruang']));
    $nama_perp  = addslashes(trim($body['nama_perpustakaan']));

    $perp = supaQuery("
        SELECT perp_id FROM dim_lokasi_perpustakaan
        WHERE nama_perpustakaan = '$nama_perp'
        LIMIT 1
    ");
    if (empty($perp)) {
        jsonResponse(['status' => 'error', 'pesan' => "Perpustakaan '$nama_perp' tidak ditemukan di database."], 404);
    }
    $perp_id = $perp[0]['perp_id'];

    $cek = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM dim_lokasi_ruang
        WHERE nama_ruang = '$nama_ruang'
          AND perp_id = $perp_id
    ");
    if (!empty($cek) && $cek[0]['jumlah'] > 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Ruang '$nama_ruang' di '$nama_perp' sudah ada. Gunakan PUT untuk update."], 409);
    }

    $result = supaInsert('dim_lokasi_ruang', [
        'nama_ruang' => trim($body['nama_ruang']),
        'perp_id'    => (int) $perp_id,
    ]);

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => 'Ruang baru berhasil ditambahkan',
            'detail' => [
                'nama_ruang'        => trim($body['nama_ruang']),
                'nama_perpustakaan' => trim($body['nama_perpustakaan']),
                'perp_id'           => $perp_id,
            ],
        ], 201);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal insert ke database', 'detail' => $result], 500);
}

// ── PUT: update nama ruang di dim_lokasi_ruang ───────────────
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['ruang_id']) || (int)$body['ruang_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'ruang_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    if (!isset($body['nama_ruang']) || trim($body['nama_ruang']) === '') {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'nama_ruang' wajib diisi."], 400);
    }

    $ruang_id   = (int) $body['ruang_id'];
    $nama_ruang = trim($body['nama_ruang']);

    $cek = supaQuery("
        SELECT ruang_id FROM dim_lokasi_ruang
        WHERE ruang_id = $ruang_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Ruang dengan ruang_id '$ruang_id' tidak ditemukan."], 404);
    }

    $result = supaUpdate(
        'dim_lokasi_ruang',
        ['nama_ruang' => $nama_ruang],
        'ruang_id=eq.' . $ruang_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Ruang ruang_id '$ruang_id' berhasil diupdate",
            'detail' => [
                'ruang_id'   => $ruang_id,
                'nama_ruang' => $nama_ruang,
            ],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: hapus ruang dari dim_lokasi_ruang ────────────────
// Body wajib: ruang_id
// Catatan: tidak bisa hapus ruang yang masih punya data di fact_kunjungan
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['ruang_id']) || (int)$body['ruang_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'ruang_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $ruang_id = (int) $body['ruang_id'];

    // Cek apakah ruang_id ada
    $cek = supaQuery("
        SELECT ruang_id FROM dim_lokasi_ruang
        WHERE ruang_id = $ruang_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Ruang dengan ruang_id '$ruang_id' tidak ditemukan."], 404);
    }

    // Cek apakah ruang masih dipakai di fact_kunjungan
    $cekFact = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM fact_kunjungan
        WHERE ruang_id = $ruang_id
    ");
    if (!empty($cekFact) && $cekFact[0]['jumlah'] > 0) {
        jsonResponse([
            'status' => 'error',
            'pesan'  => "Ruang ruang_id '$ruang_id' tidak bisa dihapus karena masih memiliki " . $cekFact[0]['jumlah'] . " data kunjungan. Hapus data kunjungannya terlebih dahulu.",
        ], 409);
    }

    // Hapus dari dim_lokasi_ruang
    $result = supaDelete(
        'dim_lokasi_ruang',
        'ruang_id=eq.' . $ruang_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Ruang ruang_id '$ruang_id' berhasil dihapus",
            'detail' => ['ruang_id' => $ruang_id],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal hapus dari database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);