<?php
// ============================================================
//  api/olap_pivot.php
//  OLAP Operation: Pivot / Cube (Bulan × Jenis Pengunjung)
// ============================================================
//
//  GET Parameters:
//    tahun = int, 0 = semua tahun  (default: 0)
//
//  Response:
//    data.rows    → array label baris  (nama bulan + tahun)
//    data.matrix  → array 2D [baris][0,1,2] = [anggota, non_anggota, rombongan]
//    data.totals  → { per_baris: [...], per_kolom: [...], grand: int }
//
//  Contoh penggunaan:
//    api/olap_pivot.php            → pivot semua tahun
//    api/olap_pivot.php?tahun=2026 → pivot tahun 2026 saja
//
// ============================================================

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$tahun = getParam('tahun', 0, 'int');

try {
    // ── Query pivot Bulan × Jenis Pengunjung ─────────────────
    $where = $tahun ? "WHERE w.tahun = $tahun" : '';

    $sql = "
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            SUM(k.jumlah_anggota)::int     AS total_anggota,
            SUM(k.jumlah_non_anggota)::int AS total_non_anggota,
            SUM(k.jumlah_rombongan)::int   AS total_rombongan,
            SUM(k.total_kunjungan)::int    AS grand_total
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan
        ORDER BY w.tahun ASC, w.bulan ASC
    ";

    $raw = supaQuery($sql);

    if (empty($raw)) {
        jsonResponse([
            'status' => 'success',
            'meta'   => ['operation' => 'pivot', 'total_record' => 0],
            'data'   => ['rows' => [], 'matrix' => [], 'totals' => []],
        ]);
    }

    // ── Label baris: "NamaBulan Tahun" ───────────────────────
    $rowLabels = [];
    foreach ($raw as $r) {
        $rowLabels[] = $r['nama_bulan'] . ' ' . $r['tahun'];
    }

    // ── Matrix 2D: [baris][0=anggota, 1=non_anggota, 2=rombongan] ──
    $matrix2d = [];
    foreach ($raw as $r) {
        $matrix2d[] = [
            (int) $r['total_anggota'],
            (int) $r['total_non_anggota'],
            (int) $r['total_rombongan'],
        ];
    }

    // ── Totals per baris (= grand_total tiap bulan) ───────────
    $totalPerBaris = [];
    foreach ($raw as $r) {
        $totalPerBaris[] = (int) $r['grand_total'];
    }

    // ── Totals per kolom (sum seluruh bulan per jenis) ────────
    $totalAnggota    = 0;
    $totalNonAnggota = 0;
    $totalRombongan  = 0;
    foreach ($raw as $r) {
        $totalAnggota    += (int) $r['total_anggota'];
        $totalNonAnggota += (int) $r['total_non_anggota'];
        $totalRombongan  += (int) $r['total_rombongan'];
    }

    $grandTotal = $totalAnggota + $totalNonAnggota + $totalRombongan;

    jsonResponse([
        'status' => 'success',
        'meta'   => [
            'operation'    => 'pivot',
            'keterangan'   => 'Cube/Pivot — perpotongan dimensi Bulan × Jenis Pengunjung',
            'tahun_filter' => $tahun ?: 'semua',
            'jumlah_baris' => count($rowLabels),
            'jumlah_kolom' => 3,
            'total_sel'    => count($rowLabels) * 3,
        ],
        'data' => [
            'rows'   => $rowLabels,
            'matrix' => $matrix2d,
            'totals' => [
                'per_baris' => $totalPerBaris,
                'per_kolom' => [$totalAnggota, $totalNonAnggota, $totalRombongan],
                'grand'     => $grandTotal,
            ],
        ],
    ]);

} catch (Exception $e) {
    jsonResponse([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ], 500);
}