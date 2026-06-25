<?php
// ============================================================
//  api/olap_rollup.php
//  OLAP Operation: Roll Up & Drill Down
// ============================================================
//
//  GET Parameters:
//    level  = 'harian' | 'bulanan' | 'tahunan'  (default: bulanan)
//    tahun  = int 0 = semua tahun               (default: 0)
//
//  Contoh penggunaan:
//    api/olap_rollup.php                        → bulanan, semua tahun
//    api/olap_rollup.php?level=tahunan          → roll up ke tahunan
//    api/olap_rollup.php?level=harian&tahun=2026 → drill down ke harian
//
// ============================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$level = getParam('level', 'bulanan', 'string');
$tahun = getParam('tahun', 0, 'int');

// Validasi level
$validLevels = ['harian', 'bulanan', 'tahunan'];
if (!in_array($level, $validLevels)) {
    jsonResponse([
        'status'  => 'error',
        'message' => "Level tidak valid. Gunakan: " . implode(', ', $validLevels),
    ], 400);
}

try {
    $data = getRollUpKunjungan($level, $tahun);

    jsonResponse([
        'status' => 'success',
        'meta'   => [
            'operation'   => 'roll_up_drill_down',
            'level'       => $level,
            'tahun_filter'=> $tahun ?: 'semua',
            'total_record'=> count($data),
            'keterangan'  => match($level) {
                'tahunan' => 'Roll Up — data diagregasi ke level TAHUN (granularitas terendah)',
                'bulanan' => 'Roll Up — data diagregasi ke level BULAN',
                'harian'  => 'Drill Down — data dipecah ke level HARIAN (granularitas tertinggi)',
            },
        ],
        'data' => $data,
    ]);

} catch (Exception $e) {
    jsonResponse([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], 500);
}