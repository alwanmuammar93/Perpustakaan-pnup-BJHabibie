<?php
// api/kunjungan_harian.php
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

// ── GET: ambil data kunjungan harian ────────────────────────
if ($method === 'GET') {
    $hari = getParam('hari', 30, 'int');
    $data = getKunjunganHarian($hari);
    jsonResponse(['status' => 'success', 'hari' => $hari, 'data' => $data]);
}

// ── POST: tambah data kunjungan harian baru ─────────────────
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['tanggal', 'jumlah_anggota', 'jumlah_non_anggota', 'jumlah_rombongan'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || $body[$field] === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $tanggal          = $body['tanggal'];
    $jumlah_anggota   = (int) $body['jumlah_anggota'];
    $jumlah_non       = (int) $body['jumlah_non_anggota'];
    $jumlah_rombongan = (int) $body['jumlah_rombongan'];

    $nama_ruang = isset($body['nama_ruang']) && $body['nama_ruang'] !== ''
        ? addslashes($body['nama_ruang'])
        : 'Ruang Baca Umum';
    $nama_perp  = isset($body['nama_perpustakaan']) && $body['nama_perpustakaan'] !== ''
        ? addslashes($body['nama_perpustakaan'])
        : 'Perpustakaan Pusat';

    $waktu = supaQuery("
        SELECT waktu_id FROM dim_waktu
        WHERE tanggal = '$tanggal'
        LIMIT 1
    ");
    if (empty($waktu)) {
        jsonResponse(['status' => 'error', 'pesan' => "Tanggal '$tanggal' tidak ditemukan di dim_waktu."], 404);
    }
    $waktu_id = $waktu[0]['waktu_id'];

    $ruang = supaQuery("
        SELECT r.ruang_id
        FROM dim_lokasi_ruang r
        JOIN dim_lokasi_perpustakaan p ON r.perp_id = p.perp_id
        WHERE r.nama_ruang = '$nama_ruang'
          AND p.nama_perpustakaan = '$nama_perp'
        LIMIT 1
    ");
    if (empty($ruang)) {
        jsonResponse(['status' => 'error', 'pesan' => "Ruang '$nama_ruang' di '$nama_perp' tidak ditemukan."], 404);
    }
    $ruang_id = $ruang[0]['ruang_id'];

    $cek = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM fact_kunjungan
        WHERE waktu_id = $waktu_id
          AND ruang_id = $ruang_id
    ");
    if (!empty($cek) && $cek[0]['jumlah'] > 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Data kunjungan tanggal '$tanggal' di '$nama_ruang' sudah ada. Gunakan PUT untuk update."], 409);
    }

    $result = supaInsert('fact_kunjungan', [
        'waktu_id'           => (int) $waktu_id,
        'ruang_id'           => (int) $ruang_id,
        'jumlah_anggota'     => $jumlah_anggota,
        'jumlah_non_anggota' => $jumlah_non,
        'jumlah_rombongan'   => $jumlah_rombongan,
    ]);

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => 'Data kunjungan harian berhasil ditambahkan',
            'detail' => [
                'tanggal'            => $tanggal,
                'waktu_id'           => $waktu_id,
                'ruang_id'           => $ruang_id,
                'jumlah_anggota'     => $jumlah_anggota,
                'jumlah_non_anggota' => $jumlah_non,
                'jumlah_rombongan'   => $jumlah_rombongan,
            ],
        ], 201);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal insert ke database', 'detail' => $result], 500);
}

// ── PUT: update data kunjungan harian yang sudah ada ─────────
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['kunjungan_id']) || (int)$body['kunjungan_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'kunjungan_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $kunjungan_id = (int) $body['kunjungan_id'];

    $fieldsUpdate = ['jumlah_anggota', 'jumlah_non_anggota', 'jumlah_rombongan'];
    $adaField = false;
    foreach ($fieldsUpdate as $f) {
        if (isset($body[$f]) && $body[$f] !== '') {
            $adaField = true;
            break;
        }
    }
    if (!$adaField) {
        jsonResponse(['status' => 'error', 'pesan' => 'Minimal satu field harus diisi: jumlah_anggota, jumlah_non_anggota, atau jumlah_rombongan.'], 400);
    }

    $cek = supaQuery("
        SELECT kunjungan_id FROM fact_kunjungan
        WHERE kunjungan_id = $kunjungan_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Data kunjungan dengan kunjungan_id '$kunjungan_id' tidak ditemukan."], 404);
    }

    $dataUpdate = [];
    if (isset($body['jumlah_anggota'])     && $body['jumlah_anggota']     !== '') $dataUpdate['jumlah_anggota']     = (int) $body['jumlah_anggota'];
    if (isset($body['jumlah_non_anggota']) && $body['jumlah_non_anggota'] !== '') $dataUpdate['jumlah_non_anggota'] = (int) $body['jumlah_non_anggota'];
    if (isset($body['jumlah_rombongan'])   && $body['jumlah_rombongan']   !== '') $dataUpdate['jumlah_rombongan']   = (int) $body['jumlah_rombongan'];

    $result = supaUpdate(
        'fact_kunjungan',
        $dataUpdate,
        'kunjungan_id=eq.' . $kunjungan_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Data kunjungan harian kunjungan_id '$kunjungan_id' berhasil diupdate",
            'detail' => array_merge(['kunjungan_id' => $kunjungan_id], $dataUpdate),
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: hapus data kunjungan harian berdasarkan kunjungan_id ──
// Body wajib: kunjungan_id
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['kunjungan_id']) || (int)$body['kunjungan_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'kunjungan_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $kunjungan_id = (int) $body['kunjungan_id'];

    // Cek apakah kunjungan_id ada
    $cek = supaQuery("
        SELECT kunjungan_id FROM fact_kunjungan
        WHERE kunjungan_id = $kunjungan_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Data kunjungan dengan kunjungan_id '$kunjungan_id' tidak ditemukan."], 404);
    }

    // Hapus dari fact_kunjungan
    $result = supaDelete(
        'fact_kunjungan',
        'kunjungan_id=eq.' . $kunjungan_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Data kunjungan harian kunjungan_id '$kunjungan_id' berhasil dihapus",
            'detail' => ['kunjungan_id' => $kunjungan_id],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal hapus dari database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);