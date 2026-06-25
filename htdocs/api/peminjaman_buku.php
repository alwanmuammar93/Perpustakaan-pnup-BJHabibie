<?php
// api/peminjaman_buku.php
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

// ── GET: ambil data buku terpopuler ──────────────────────────
if ($method === 'GET') {
    $tahun = getParam('tahun', 0, 'int');
    $limit = getParam('limit', 10, 'int');
    $data  = getBukuTerpopuler($limit, $tahun);
    jsonResponse(['status' => 'success', 'data' => $data]);
}

// ── POST: tambah buku baru ke dim_buku ───────────────────────
// Body wajib: judul_buku, penerbit
// Body opsional: subjek, kode_ddc
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['judul_buku', 'penerbit'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim($body[$field]) === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $judul   = addslashes(trim($body['judul_buku']));
    $penerbit = addslashes(trim($body['penerbit']));
    $subjek   = isset($body['subjek'])   && trim($body['subjek'])   !== '' ? addslashes(trim($body['subjek']))   : null;
    $kode_ddc = isset($body['kode_ddc']) && trim($body['kode_ddc']) !== '' ? addslashes(trim($body['kode_ddc'])) : null;

    // Cek duplikat judul buku
    $cek = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM dim_buku
        WHERE judul = '$judul'
    ");
    if (!empty($cek) && $cek[0]['jumlah'] > 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Buku '$judul' sudah ada di database. Gunakan PUT untuk update."], 409);
    }

    // Resolve atau buat subjek_id jika ada subjek
    $subjek_id = null;
    if ($subjek !== null) {
        $cekSubjek = supaQuery("
            SELECT subjek_id FROM dim_subjek
            WHERE subjek = '$subjek'
            LIMIT 1
        ");
        if (!empty($cekSubjek)) {
            $subjek_id = (int) $cekSubjek[0]['subjek_id'];
        } else if ($kode_ddc !== null) {
            // Insert subjek baru
            $newSubjek = supaInsert('dim_subjek', [
                'subjek'   => trim($body['subjek']),
                'kode_ddc' => trim($body['kode_ddc']),
            ]);
            if ($newSubjek['ok'] && !empty($newSubjek['data'][0]['subjek_id'])) {
                $subjek_id = (int) $newSubjek['data'][0]['subjek_id'];
            }
        }
    }

    // Insert ke dim_buku
    $dataBuku = [
        'judul'    => trim($body['judul_buku']),
        'penerbit' => trim($body['penerbit']),
    ];
    if ($subjek_id !== null) $dataBuku['subjek_id'] = $subjek_id;

    $result = supaInsert('dim_buku', $dataBuku);

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => 'Buku baru berhasil ditambahkan',
            'detail' => [
                'judul'     => trim($body['judul_buku']),
                'penerbit'  => trim($body['penerbit']),
                'subjek'    => $subjek,
                'kode_ddc'  => $kode_ddc,
                'subjek_id' => $subjek_id,
            ],
        ], 201);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal insert ke database', 'detail' => $result], 500);
}

// ── PUT: update data buku di dim_buku ────────────────────────
// Body wajib: id_buku
// Body opsional: judul_buku, penerbit
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['id_buku']) || (int)$body['id_buku'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'id_buku' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $id_buku = (int) $body['id_buku'];

    $fieldsUpdate = ['judul_buku', 'penerbit'];
    $adaField = false;
    foreach ($fieldsUpdate as $f) {
        if (isset($body[$f]) && trim($body[$f]) !== '') {
            $adaField = true;
            break;
        }
    }
    if (!$adaField) {
        jsonResponse(['status' => 'error', 'pesan' => 'Minimal satu field harus diisi: judul_buku atau penerbit.'], 400);
    }

    // Cek apakah buku ada
    $cek = supaQuery("
        SELECT buku_id FROM dim_buku
        WHERE buku_id = $id_buku
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Buku dengan id '$id_buku' tidak ditemukan."], 404);
    }

    $dataUpdate = [];
    if (isset($body['judul_buku']) && trim($body['judul_buku']) !== '') $dataUpdate['judul']    = trim($body['judul_buku']);
    if (isset($body['penerbit'])   && trim($body['penerbit'])   !== '') $dataUpdate['penerbit'] = trim($body['penerbit']);

    $result = supaUpdate(
        'dim_buku',
        $dataUpdate,
        'buku_id=eq.' . $id_buku
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Buku id '$id_buku' berhasil diupdate",
            'detail' => array_merge(['id_buku' => $id_buku], $dataUpdate),
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: hapus buku dari dim_buku ─────────────────────────
// Body wajib: id_buku
// Catatan: tidak bisa hapus buku yang masih punya data peminjaman
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['id_buku']) || (int)$body['id_buku'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'id_buku' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $id_buku = (int) $body['id_buku'];

    // Cek apakah buku ada
    $cek = supaQuery("
        SELECT buku_id FROM dim_buku
        WHERE buku_id = $id_buku
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Buku dengan id '$id_buku' tidak ditemukan."], 404);
    }

    // Cek apakah buku masih punya data peminjaman
    $cekFact = supaQuery("
        SELECT COUNT(*)::int AS jumlah
        FROM fact_peminjaman
        WHERE buku_id = $id_buku
    ");
    if (!empty($cekFact) && $cekFact[0]['jumlah'] > 0) {
        jsonResponse([
            'status' => 'error',
            'pesan'  => "Buku id '$id_buku' tidak bisa dihapus karena masih memiliki " . $cekFact[0]['jumlah'] . " data peminjaman.",
        ], 409);
    }

    $result = supaDelete(
        'dim_buku',
        'buku_id=eq.' . $id_buku
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Buku id '$id_buku' berhasil dihapus",
            'detail' => ['id_buku' => $id_buku],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal hapus dari database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);