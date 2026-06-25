<?php
// api/peminjaman_bulanan.php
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

// ── GET: ambil data peminjaman bulanan ───────────────────────
if ($method === 'GET') {
    $tahun = getParam('tahun', 0, 'int');
    $data  = getPeminjamanBulanan($tahun);
    jsonResponse(['status' => 'success', 'data' => $data]);
}

// ── POST: tambah data peminjaman baru ────────────────────────
// Body wajib: id_anggota, id_buku, tanggal_pinjam, tanggal_kembali, petugas
if ($method === 'POST') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    $required = ['id_anggota', 'id_buku', 'tanggal_pinjam', 'tanggal_kembali'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || $body[$field] === '') {
            jsonResponse(['status' => 'error', 'pesan' => "Field '$field' wajib diisi."], 400);
        }
    }

    $id_anggota      = (int) $body['id_anggota'];
    $id_buku         = (int) $body['id_buku'];
    $tanggal_pinjam  = trim($body['tanggal_pinjam']);
    $tanggal_kembali = trim($body['tanggal_kembali']);
    $petugas         = isset($body['petugas']) ? addslashes(trim($body['petugas'])) : 'admin';

    // 1. Resolve waktu_pinjam_id dari dim_waktu
    $waktu = supaQuery("
        SELECT waktu_id FROM dim_waktu
        WHERE tanggal = '$tanggal_pinjam'
        LIMIT 1
    ");
    if (empty($waktu)) {
        jsonResponse(['status' => 'error', 'pesan' => "Tanggal pinjam '$tanggal_pinjam' tidak ditemukan di dim_waktu."], 404);
    }
    $waktu_pinjam_id = $waktu[0]['waktu_id'];

    // 2. Cek apakah anggota ada
    $anggota = supaQuery("
        SELECT anggota_id FROM dim_anggota
        WHERE anggota_id = $id_anggota
        LIMIT 1
    ");
    if (empty($anggota)) {
        jsonResponse(['status' => 'error', 'pesan' => "Anggota dengan id '$id_anggota' tidak ditemukan."], 404);
    }

    // 3. Cek apakah buku ada
    $buku = supaQuery("
        SELECT buku_id FROM dim_buku
        WHERE buku_id = $id_buku
        LIMIT 1
    ");
    if (empty($buku)) {
        jsonResponse(['status' => 'error', 'pesan' => "Buku dengan id '$id_buku' tidak ditemukan."], 404);
    }

    // 4. Hitung hari terlambat (0 jika belum dikembalikan)
    $result = supaInsert('fact_peminjaman', [
        'waktu_pinjam_id' => (int) $waktu_pinjam_id,
        'anggota_id'      => $id_anggota,
        'buku_id'         => $id_buku,
        'status_kembali'  => 'aktif',
        'hari_terlambat'  => 0,
    ]);

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => 'Data peminjaman berhasil ditambahkan',
            'detail' => [
                'waktu_pinjam_id' => $waktu_pinjam_id,
                'anggota_id'      => $id_anggota,
                'buku_id'         => $id_buku,
                'tanggal_pinjam'  => $tanggal_pinjam,
                'tanggal_kembali' => $tanggal_kembali,
                'status_kembali'  => 'aktif',
            ],
        ], 201);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal insert ke database', 'detail' => $result], 500);
}

// ── PUT: update data peminjaman ──────────────────────────────
// Body wajib: peminjaman_id, status
// Body opsional: hari_terlambat
if ($method === 'PUT') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['peminjaman_id']) || (int)$body['peminjaman_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'peminjaman_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $peminjaman_id = (int) $body['peminjaman_id'];

    // Minimal satu field harus diisi
    $fieldsUpdate = ['status_kembali', 'hari_terlambat'];
    $adaField = false;
    foreach ($fieldsUpdate as $f) {
        if (isset($body[$f]) && $body[$f] !== '') {
            $adaField = true;
            break;
        }
    }
    if (!$adaField) {
        jsonResponse(['status' => 'error', 'pesan' => 'Minimal satu field harus diisi: status_kembali atau hari_terlambat.'], 400);
    }

    // Validasi status_kembali
    if (isset($body['status_kembali'])) {
        $statusValid = ['aktif', 'kembali', 'terlambat'];
        if (!in_array($body['status_kembali'], $statusValid)) {
            jsonResponse(['status' => 'error', 'pesan' => "status_kembali tidak valid. Pilihan: " . implode(', ', $statusValid)], 400);
        }
    }

    // Cek apakah peminjaman_id ada
    $cek = supaQuery("
        SELECT peminjaman_id FROM fact_peminjaman
        WHERE peminjaman_id = $peminjaman_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Data peminjaman dengan peminjaman_id '$peminjaman_id' tidak ditemukan."], 404);
    }

    // Bangun data update
    $dataUpdate = [];
    if (isset($body['status_kembali'])  && $body['status_kembali']  !== '') $dataUpdate['status_kembali']  = $body['status_kembali'];
    if (isset($body['hari_terlambat']) && $body['hari_terlambat'] !== '') $dataUpdate['hari_terlambat'] = (int) $body['hari_terlambat'];

    $result = supaUpdate(
        'fact_peminjaman',
        $dataUpdate,
        'peminjaman_id=eq.' . $peminjaman_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Data peminjaman peminjaman_id '$peminjaman_id' berhasil diupdate",
            'detail' => array_merge(['peminjaman_id' => $peminjaman_id], $dataUpdate),
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal update database', 'detail' => $result], 500);
}

// ── DELETE: hapus data peminjaman ────────────────────────────
// Body wajib: peminjaman_id
if ($method === 'DELETE') {

    $body = getPostBody();

    if (empty($body)) {
        jsonResponse(['status' => 'error', 'pesan' => 'Body kosong. Kirim JSON di field payload.'], 400);
    }

    if (!isset($body['peminjaman_id']) || (int)$body['peminjaman_id'] <= 0) {
        jsonResponse(['status' => 'error', 'pesan' => "Field 'peminjaman_id' wajib diisi dan harus angka lebih dari 0."], 400);
    }

    $peminjaman_id = (int) $body['peminjaman_id'];

    // Cek apakah peminjaman_id ada
    $cek = supaQuery("
        SELECT peminjaman_id FROM fact_peminjaman
        WHERE peminjaman_id = $peminjaman_id
        LIMIT 1
    ");
    if (empty($cek)) {
        jsonResponse(['status' => 'error', 'pesan' => "Data peminjaman dengan peminjaman_id '$peminjaman_id' tidak ditemukan."], 404);
    }

    $result = supaDelete(
        'fact_peminjaman',
        'peminjaman_id=eq.' . $peminjaman_id
    );

    if ($result['ok']) {
        jsonResponse([
            'status' => 'success',
            'pesan'  => "Data peminjaman peminjaman_id '$peminjaman_id' berhasil dihapus",
            'detail' => ['peminjaman_id' => $peminjaman_id],
        ], 200);
    }

    jsonResponse(['status' => 'error', 'pesan' => 'Gagal hapus dari database', 'detail' => $result], 500);
}

// ── Method lain ──────────────────────────────────────────────
jsonResponse(['status' => 'error', 'pesan' => "Method '$method' belum diimplementasi."], 405);