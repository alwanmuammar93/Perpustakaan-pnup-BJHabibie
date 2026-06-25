<?php
// api/peminjaman_anggota.php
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

// ── GET: ambil data top peminjam ─────────────────────────────
if ($method === 'GET') {
    $tahun = getParam('tahun', 0,  'int');
    $limit = getParam('limit', 20, 'int');
    $data  = getPeminjamanAnggota($tahun, $limit);
    jsonResponse(['status' => 'success', 'data' => $data]);
}

// ── POST: tambah anggota baru ke dim_anggota ─────────────────
// Body wajib: nama, nim
// Body opsional: jurusan, email, no_hp
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['nama', 'nim'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim($body[$field]) === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $nama       = addslashes(trim($body['nama']));
    $nim        = addslashes(trim($body['nim']));

    // Cek duplikat nim
    $cek = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM dim_anggota
        WHERE no_anggota = '$nim'
    ");
    if (!empty($cek) && $cek[0]['jumlah'] > 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Anggota dengan NIM '$nim' sudah ada. Gunakan PUT untuk update."], 409);
    }

    $result = supaInsert('dim_anggota', [
        'nama_anggota' => trim($body['nama']),
        'no_anggota'   => trim($body['nim']),
    ]);

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => 'Anggota baru berhasil ditambahkan',
            'detail' => [
                'nama_anggota' => trim($body['nama']),
                'no_anggota'   => trim($body['nim']),
            ],
        ], 201);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal insert ke database', 'detail' => $result], 500);
}

// ── PUT: update data anggota di dim_anggota ──────────────────
// Body wajib: id_anggota
// Body opsional: nama, nim
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['id_anggota']) || (int)$body['id_anggota'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'id_anggota' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $id_anggota = (int) $body['id_anggota'];

    $fieldsUpdate = ['nama', 'nim'];
    $adaField = false;
    foreach ($fieldsUpdate as $f) {
        if (isset($body[$f]) && trim($body[$f]) !== '') {
            $adaField = true;
            break;
        }
    }
    if (!$adaField) {
        jsonResponse(['status' => 'error', 'pesan' => 'Minimal satu field harus diisi: nama atau nim.'], 400);
    }

    // Cek apakah anggota ada
    $cek = supaQuery("
        SELECT anggota_id FROM dim_anggota
        WHERE anggota_id = $id_anggota
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Anggota dengan id '$id_anggota' tidak ditemukan."], 404);
    }

    $dataUpdate = [];
    if (isset($body['nama']) && trim($body['nama']) !== '') $dataUpdate['nama_anggota'] = trim($body['nama']);
    if (isset($body['nim'])  && trim($body['nim'])  !== '') $dataUpdate['no_anggota']   = trim($body['nim']);

    $result = supaUpdate(
        'dim_anggota',
        $dataUpdate,
        'anggota_id=eq.' . $id_anggota
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Anggota id '$id_anggota' berhasil diupdate",
            'detail' => array_merge(['id_anggota' => $id_anggota], $dataUpdate),
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: hapus anggota dari dim_anggota ───────────────────
// Body wajib: id_anggota
// Catatan: tidak bisa hapus anggota yang masih punya data peminjaman
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['id_anggota']) || (int)$body['id_anggota'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'id_anggota' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $id_anggota = (int) $body['id_anggota'];

    // Cek apakah anggota ada
    $cek = supaQuery("
        SELECT anggota_id FROM dim_anggota
        WHERE anggota_id = $id_anggota
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Anggota dengan id '$id_anggota' tidak ditemukan."], 404);
    }

    // Cek apakah anggota masih punya data peminjaman
    $cekFact = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM fact_peminjaman
        WHERE anggota_id = $id_anggota
    ");
    if (!empty($cekFact) && $cekFact[0]['jumlah'] > 0) {
        jsonResponse([
            'status' => 'error',
            'pesan'  => "Anggota id '$id_anggota' tidak bisa dihapus karena masih memiliki " . $cekFact[0]['jumlah'] . " data peminjaman.",
        ], 409);
    }

    $result = supaDelete(
        'dim_anggota',
        'anggota_id=eq.' . $id_anggota
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Anggota id '$id_anggota' berhasil dihapus",
            'detail' => ['id_anggota' => $id_anggota],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal hapus dari database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);