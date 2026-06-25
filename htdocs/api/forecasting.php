<?php
// ============================================================
//  api/forecasting.php
//  Model prediksi: Seasonal Dummy Regression
//  Disesuaikan dengan struktur db.php project (supaQuery)
// ============================================================
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

// Jumlah bulan prediksi dari query string (default 3, max 12)
$nPred = max(1, min(12, (int)($_GET['bulan'] ?? 3)));

try {
    // ── 1. Ambil data historis kunjungan bulanan (semua tahun) ──
    // Menggunakan supaQuery() sesuai db.php project
    $data = supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            SUM(k.total_kunjungan)::int AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        GROUP BY w.tahun, w.bulan, w.nama_bulan
        ORDER BY w.tahun ASC, w.bulan ASC
    ");

    if (empty($data) || count($data) < 13) {
        jsonResponse([
            'ok'      => false,
            'error'   => 'Data historis kurang (minimal 13 bulan, saat ini: ' . count($data) . ')',
            'jumlah'  => count($data),
        ]);
        exit;
    }

    $n     = count($data);
    $yVals = array_map(fn($r) => (float)$r['total'], $data);
    $bVals = array_map(fn($r) => (int)$r['bulan'],   $data);
    $tVals = array_map(fn($r) => (int)$r['tahun'],   $data);

    // ── 2. Bangun matrix X untuk Seasonal Dummy Regression ──
    //    Kolom: [intercept, trend_t, dummy_Feb..Des, dummy_tahun2+]
    //    Januari jadi referensi (di-drop) agar tidak multikolinear
    $minTahun = min($tVals);
    $X = [];
    for ($i = 0; $i < $n; $i++) {
        $row   = [];
        $row[] = 1;        // intercept
        $row[] = $i + 1;   // trend (1, 2, 3, ...)

        // 11 dummy bulan (Feb=1, Mar=2, ..., Des=11; Jan=referensi)
        for ($m = 2; $m <= 12; $m++) {
            $row[] = ($bVals[$i] === $m) ? 1 : 0;
        }

        // Dummy tahun kedua dan seterusnya
        $row[] = ($tVals[$i] > $minTahun) ? 1 : 0;

        $X[] = $row;
    }

    // ── 3. Hitung koefisien via OLS: β = (XᵀX)⁻¹ Xᵀy ──
    $coeffs = olsRegression($X, $yVals);

    // ── 4. Fitted values & metrik akurasi ──
    $yHat = [];
    for ($i = 0; $i < $n; $i++) {
        $yHat[] = dotProduct($X[$i], $coeffs);
    }

    $meanY  = array_sum($yVals) / $n;
    $ssTot  = array_sum(array_map(fn($v) => ($v - $meanY) ** 2, $yVals));
    $ssRes  = 0;
    for ($i = 0; $i < $n; $i++) {
        $ssRes += ($yVals[$i] - $yHat[$i]) ** 2;
    }
    $r2   = $ssTot > 0 ? 1 - $ssRes / $ssTot : 0;
    $rmse = sqrt($ssRes / $n);
    $mae  = array_sum(
        array_map(fn($i) => abs($yVals[$i] - $yHat[$i]), range(0, $n - 1))
    ) / $n;

    // ── 5. Prediksi N bulan ke depan ──
    $lastBulan  = (int)$data[$n - 1]['bulan'];
    $lastTahun  = (int)$data[$n - 1]['tahun'];
    $NAMA_BULAN = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];

    $prediksi = [];
    for ($i = 1; $i <= $nPred; $i++) {
        $bln = $lastBulan + $i;
        $thn = $lastTahun;
        while ($bln > 12) { $bln -= 12; $thn++; }

        $tIdx = $n + $i;

        $xf = [1, $tIdx];
        for ($m = 2; $m <= 12; $m++) {
            $xf[] = ($bln === $m) ? 1 : 0;
        }
        $xf[] = ($thn > $minTahun) ? 1 : 0;

        $nilai = max(0, (int)round(dotProduct($xf, $coeffs)));

        $prediksi[] = [
            'bulan'          => $bln,
            'tahun'          => $thn,
            'label'          => $NAMA_BULAN[$bln] . ' ' . $thn,
            'nilai'          => $nilai,
            'interval_bawah' => max(0, (int)round($nilai - $rmse)),
            'interval_atas'  => (int)round($nilai + $rmse),
            'pola'           => polaSemester($bln),
        ];
    }

    // ── 6. Faktor musiman per bulan ──
    $monthlySum   = array_fill(1, 12, 0.0);
    $monthlyCount = array_fill(1, 12, 0);
    for ($i = 0; $i < $n; $i++) {
        $monthlySum[$bVals[$i]]   += $yVals[$i];
        $monthlyCount[$bVals[$i]] += 1;
    }
    $faktorMusiman = [];
    for ($m = 1; $m <= 12; $m++) {
        $avg = $monthlyCount[$m] > 0 ? $monthlySum[$m] / $monthlyCount[$m] : 0;
        $faktorMusiman[$NAMA_BULAN[$m]] = round($meanY > 0 ? $avg / $meanY : 0, 2);
    }

    // ── 7. Historis + fitted untuk grafik ──
    $historis = [];
    for ($i = 0; $i < $n; $i++) {
        $historis[] = [
            'label'  => $NAMA_BULAN[$bVals[$i]] . ' ' . $tVals[$i],
            'aktual' => (int)$yVals[$i],
            'fitted' => max(0, (int)round($yHat[$i])),
        ];
    }

    jsonResponse([
        'ok'       => true,
        'model'    => [
            'metode'         => 'Seasonal Dummy Regression',
            'r2'             => round($r2, 4),
            'r2_persen'      => round($r2 * 100, 1),
            'rmse'           => (int)round($rmse),
            'mae'            => (int)round($mae),
            'n_data'         => $n,
            'faktor_musiman' => $faktorMusiman,
        ],
        'historis' => $historis,
        'prediksi' => $prediksi,
    ]);

} catch (Exception $e) {
    jsonResponse([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], 500);
}

// ============================================================
//  Math Helpers
// ============================================================

/** Ordinary Least Squares: β = (XᵀX)⁻¹ Xᵀy */
function olsRegression(array $X, array $y): array {
    $nRow = count($X);
    $nCol = count($X[0]);

    // XᵀX
    $XtX = array_fill(0, $nCol, array_fill(0, $nCol, 0.0));
    for ($r = 0; $r < $nRow; $r++) {
        for ($i = 0; $i < $nCol; $i++) {
            for ($j = 0; $j < $nCol; $j++) {
                $XtX[$i][$j] += $X[$r][$i] * $X[$r][$j];
            }
        }
    }

    // Xᵀy
    $Xty = array_fill(0, $nCol, 0.0);
    for ($r = 0; $r < $nRow; $r++) {
        for ($i = 0; $i < $nCol; $i++) {
            $Xty[$i] += $X[$r][$i] * $y[$r];
        }
    }

    // Invers XᵀX via Gauss-Jordan
    $inv = invertMatrix($XtX);

    // β = inv · Xᵀy
    $coeffs = array_fill(0, $nCol, 0.0);
    for ($i = 0; $i < $nCol; $i++) {
        for ($j = 0; $j < $nCol; $j++) {
            $coeffs[$i] += $inv[$i][$j] * $Xty[$j];
        }
    }
    return $coeffs;
}

function dotProduct(array $a, array $b): float {
    $sum = 0.0;
    for ($i = 0; $i < count($a); $i++) {
        $sum += $a[$i] * $b[$i];
    }
    return $sum;
}

/** Gauss-Jordan matrix inversion */
function invertMatrix(array $M): array {
    $n   = count($M);
    $aug = [];
    for ($i = 0; $i < $n; $i++) {
        $aug[$i] = $M[$i];
        for ($j = 0; $j < $n; $j++) {
            $aug[$i][] = ($i === $j) ? 1.0 : 0.0;
        }
    }
    for ($col = 0; $col < $n; $col++) {
        // Partial pivoting
        $maxRow = $col;
        for ($r = $col + 1; $r < $n; $r++) {
            if (abs($aug[$r][$col]) > abs($aug[$maxRow][$col])) {
                $maxRow = $r;
            }
        }
        [$aug[$col], $aug[$maxRow]] = [$aug[$maxRow], $aug[$col]];

        $pivot = $aug[$col][$col];
        if (abs($pivot) < 1e-12) continue; // singular — skip

        for ($j = 0; $j < 2 * $n; $j++) {
            $aug[$col][$j] /= $pivot;
        }
        for ($r = 0; $r < $n; $r++) {
            if ($r === $col) continue;
            $factor = $aug[$r][$col];
            for ($j = 0; $j < 2 * $n; $j++) {
                $aug[$r][$j] -= $factor * $aug[$col][$j];
            }
        }
    }
    $inv = [];
    for ($i = 0; $i < $n; $i++) {
        $inv[$i] = array_slice($aug[$i], $n);
    }
    return $inv;
}

/** Label pola semester untuk tiap bulan */
function polaSemester(int $bulan): string {
    return match($bulan) {
        1       => 'Akhir sem. ganjil / UAS',
        2, 3    => 'Awal sem. genap',
        4, 5, 6 => 'Semester genap aktif',
        7, 8    => 'Libur semester',
        9, 10   => 'Awal sem. ganjil',
        11, 12  => 'Semester ganjil aktif',
        default => '-',
    };
}