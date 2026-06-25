<?php
// ============================================================
//  api/olap_dice.php
//  OLAP Operation: Dice (filter multi-dimensi)
// ============================================================
//
//  GET Parameters:
//    mode          = 'dice' | 'list_ruang'       (default: dice)
//
//    -- Hanya untuk mode=dice --
//    tahun         = int, 0 = semua tahun         (default: 0)
//    bulan         = int 1-12, 0 = semua bulan    (default: 0)
//    jenis_anggota = 'Mahasiswa'|'Dosen/Staff'|'Lainnya'|''
//                                                 (default: '')
//    nama_ruang    = string nama ruang spesifik|'' (default: '')
//
//  Contoh penggunaan:
//    api/olap_dice.php?mode=list_ruang
//      → daftar semua nama ruang (untuk isi dropdown)
//
//    api/olap_dice.php?tahun=2026&bulan=3
//      → kunjungan Maret 2026, semua ruang, semua jenis anggota
//
//    api/olap_dice.php?tahun=2026&jenis_anggota=Mahasiswa&nama_ruang=Ruang+Baca
//      → kunjungan tahun 2026, hanya Mahasiswa, hanya Ruang Baca
//
// ============================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$mode         = getParam('mode',          'dice',  'string');
$tahun        = getParam('tahun',         0,       'int');
$bulan        = getParam('bulan',         0,       'int');
$jenisAnggota = getParam('jenis_anggota', '',      'string');
$namaRuang    = getParam('nama_ruang',    '',      'string');

// ── Mode: list_ruang ─────────────────────────────────────────
// Kembalikan daftar nama ruang untuk mengisi dropdown di frontend
if ($mode === 'list_ruang') {
    try {
        $data = getDaftarRuang();
        jsonResponse([
            'status' => 'success',
            'meta'   => [
                'operation'    => 'list_ruang',
                'total_record' => count($data),
            ],
            'data' => $data,
        ]);
    } catch (Exception $e) {
        jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
    return; // stop eksekusi
}

// ── Mode: dice ───────────────────────────────────────────────
// Validasi parameter bulan
if ($bulan < 0 || $bulan > 12) {
    jsonResponse([
        'status'  => 'error',
        'message' => 'Parameter bulan tidak valid (1-12, atau 0 untuk semua)',
    ], 400);
}

// Validasi jenis_anggota
$validJenis = ['', 'Mahasiswa', 'Dosen/Staff', 'Lainnya'];
if (!in_array($jenisAnggota, $validJenis)) {
    jsonResponse([
        'status'  => 'error',
        'message' => 'jenis_anggota tidak valid. Gunakan: Mahasiswa, Dosen/Staff, Lainnya, atau kosong',
    ], 400);
}

// Bangun label filter aktif untuk meta response
$filtersAktif = [];
if ($tahun > 0)        $filtersAktif[] = "tahun=$tahun";
if ($bulan > 0)        $filtersAktif[] = "bulan=$bulan";
if ($jenisAnggota !== '') $filtersAktif[] = "jenis_anggota=$jenisAnggota";
if ($namaRuang !== '')    $filtersAktif[] = "nama_ruang=$namaRuang";

try {
    $data = getDiceKunjungan($tahun, $bulan, $jenisAnggota, $namaRuang);

    jsonResponse([
        'status' => 'success',
        'meta'   => [
            'operation'     => 'dice',
            'keterangan'    => 'Dice — filter simultan pada ' . count($filtersAktif) . ' dimensi',
            'filter_aktif'  => count($filtersAktif) > 0 ? $filtersAktif : ['(tidak ada filter — tampil semua)'],
            'dimensi_dipakai' => [
                'dim_waktu'        => ($tahun > 0 || $bulan > 0) ? true : false,
                'dim_anggota'      => $jenisAnggota !== ''        ? true : false,
                'dim_lokasi_ruang' => $namaRuang !== ''           ? true : false,
            ],
            'total_record'  => count($data),
        ],
        'data' => $data,
    ]);

} catch (Exception $e) {
    jsonResponse([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], 500);
}