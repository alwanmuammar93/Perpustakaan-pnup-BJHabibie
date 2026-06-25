<?php
// ============================================================
//  IMPORT.PHP — ETL Data Warehouse Perpustakaan PNUP
//  Mendukung: Excel (.xlsx) & CSV (segala format/kondisi)
//  ETL: Parse → Flatten → Normalize → Resolve FK → Load
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin('import.php');

// ── Handle AJAX/API request ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');

    switch ($_POST['action']) {
        case 'preview': etlPreview(); break;
        case 'import':  etlImport();  break;
        default:
            echo json_encode(['status' => 'error', 'message' => 'Action tidak dikenal']);
    }
    exit;
}

// ============================================================
//  ETL STEP 1 — PREVIEW
// ============================================================
function etlPreview(): void {
    $tipe = $_POST['tipe'] ?? '';
    if (!in_array($tipe, ['kunjungan', 'peminjaman', 'anggota', 'buku'])) {
        echo json_encode(['status' => 'error', 'message' => 'Tipe data tidak valid']); return;
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'File gagal diupload']); return;
    }

    $file = $_FILES['file'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Parse berdasarkan ekstensi
    if ($ext === 'xlsx' || $ext === 'xls') {
        $rows = parseExcel($file['tmp_name']);
    } elseif (in_array($ext, ['csv', 'txt', ''])) {
        $rows = parseCsvRobust($file['tmp_name']);
    } else {
        echo json_encode(['status' => 'error', 'message' => "Format file .$ext tidak didukung. Gunakan .xlsx atau .csv"]); return;
    }

    if (empty($rows)) {
        echo json_encode(['status' => 'error', 'message' => 'File kosong atau tidak bisa dibaca']); return;
    }

    // Flatten: deteksi format nested (laporan PNUP) atau flat
    $rows = flattenRows($rows, $tipe);

    // Transform & validasi
    $result = transformData($rows, $tipe);

    echo json_encode([
        'status'   => 'success',
        'tipe'     => $tipe,
        'total'    => count($result['valid']),
        'errors'   => $result['errors'],
        'preview'  => array_slice($result['valid'], 0, 10),
        'all_data' => $result['valid'],
        'columns'  => array_keys($result['valid'][0] ?? []),
    ]);
}

// ============================================================
//  ETL STEP 2 — IMPORT
// ============================================================
function etlImport(): void {
    $tipe    = $_POST['tipe']    ?? '';
    $rawData = $_POST['data']    ?? '';

    if (!$tipe || !$rawData) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']); return;
    }

    $data = json_decode($rawData, true);
    if (!is_array($data)) {
        echo json_encode(['status' => 'error', 'message' => 'Format data tidak valid']); return;
    }

    switch ($tipe) {
        case 'kunjungan':  [$ok, $err] = loadKunjungan($data);  break;
        case 'peminjaman': [$ok, $err] = loadPeminjaman($data); break;
        case 'anggota':    [$ok, $err] = loadAnggota($data);    break;
        case 'buku':       [$ok, $err] = loadBuku($data);       break;
        default:
            echo json_encode(['status' => 'error', 'message' => 'Tipe tidak valid']); return;
    }

    echo json_encode([
        'status'  => 'success',
        'message' => "Berhasil import $ok baris.",
        'success' => $ok,
        'errors'  => $err,
    ]);
}

// ============================================================
//  PARSER 1: EXCEL (.xlsx) — pakai PHP native (ZipArchive)
//  Tidak butuh library eksternal, baca shared strings + sheet
// ============================================================
function parseExcel(string $path): array {
    // Coba pakai com_dotnet atau fallback ke ZIP XML parse
    if (!class_exists('ZipArchive')) {
        return parseCsvRobust($path); // fallback
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return [];

    // Baca shared strings
    $strings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $xml = simplexml_load_string($ssXml);
        foreach ($xml->si as $si) {
            // Gabungkan semua <t> dalam satu <si> (rich text)
            $val = '';
            foreach ($si->r ?? [$si] as $part) {
                $val .= (string)($part->t ?? $part);
            }
            if (!isset($si->r)) $val = (string)($si->t ?? '');
            $strings[] = $val;
        }
    }

    // Baca sheet pertama
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheetXml) return [];

    $xml  = simplexml_load_string($sheetXml);
    $rows = [];

    foreach ($xml->sheetData->row ?? [] as $row) {
        $rowData = [];
        foreach ($row->c as $cell) {
            $type  = (string)($cell['t'] ?? '');
            $raw   = (string)($cell->v ?? '');
            $value = '';

            if ($type === 's') {
                // Shared string
                $value = $strings[(int)$raw] ?? '';
            } elseif ($type === 'str' || $type === 'inlineStr') {
                $value = (string)($cell->is->t ?? $raw);
            } else {
                $value = $raw;
            }

            // Deteksi kolom dari referensi sel (A1, B2, dst)
            $ref = (string)($cell['r'] ?? '');
            preg_match('/^([A-Z]+)/', $ref, $m);
            $colIdx = colLetterToIndex($m[1] ?? 'A');

            // Isi gap kalau ada kolom kosong di tengah
            while (count($rowData) < $colIdx) $rowData[] = '';
            $rowData[] = trim($value);
        }
        if (!empty(array_filter($rowData))) $rows[] = $rowData;
    }

    return $rows;
}

function colLetterToIndex(string $col): int {
    $n = 0;
    foreach (str_split($col) as $c) {
        $n = $n * 26 + (ord($c) - ord('A'));
    }
    return $n;
}

// ============================================================
//  PARSER 2: CSV ROBUST
//  Handle: BOM, delimiter auto-detect, encoding, baris rusak
// ============================================================
function parseCsvRobust(string $path): array {
    $content = file_get_contents($path);
    if ($content === false) return [];

    // Strip BOM
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    // Fix encoding: coba konversi dari Latin-1/Windows-1252 ke UTF-8
    if (!mb_check_encoding($content, 'UTF-8')) {
        $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }

    // Normalize line endings
    $content = str_replace(["\r\n", "\r"], "\n", $content);
    $lines   = explode("\n", trim($content));
    if (empty($lines)) return [];

    // Auto-detect delimiter dari baris pertama yang tidak kosong
    $sampleLine = '';
    foreach ($lines as $l) { if (trim($l) !== '') { $sampleLine = $l; break; } }
    $delim = detectDelimiter($sampleLine);

    $rows = [];
    foreach ($lines as $line) {
        if (trim($line) === '') continue;
        // Parse CSV dengan quotes
        $parsed = str_getcsv($line, $delim, '"');
        $parsed = array_map('trim', $parsed);
        if (!empty(array_filter($parsed))) $rows[] = $parsed;
    }

    return $rows;
}

function detectDelimiter(string $line): string {
    $counts = [
        ';'  => substr_count($line, ';'),
        ','  => substr_count($line, ','),
        "\t" => substr_count($line, "\t"),
        '|'  => substr_count($line, '|'),
    ];
    arsort($counts);
    return array_key_first($counts);
}

// ============================================================
//  FLATTEN: Deteksi format nested laporan PNUP
//  Format PNUP: baris "Nomor Transaksi: xxx" lalu baris detail
//  Format flat : baris pertama = header kolom
// ============================================================
function flattenRows(array $rawRows, string $tipe): array {
    if ($tipe !== 'peminjaman') {
        // Untuk kunjungan/anggota/buku: format flat biasa
        return flattenFlat($rawRows);
    }

    // Deteksi apakah ini format laporan PNUP
    // Ciri: ada sel yang mengandung "Nomor Transaksi" atau "No.Anggota"
    $isNested = false;
    foreach (array_slice($rawRows, 0, 10) as $row) {
        foreach ($row as $cell) {
            if (stripos((string)$cell, 'Nomor Transaksi') !== false ||
                stripos((string)$cell, 'No.Anggota') !== false) {
                $isNested = true; break 2;
            }
        }
    }

    return $isNested ? flattenPNUP($rawRows) : flattenFlat($rawRows);
}

// ── Flatten format flat (header baris pertama) ──
function flattenFlat(array $rawRows): array {
    if (count($rawRows) < 2) return [];

    // Cari baris header (baris pertama yang tidak kosong)
    $headerIdx = 0;
    $header    = [];
    foreach ($rawRows as $i => $row) {
        $clean = array_filter(array_map('trim', $row));
        if (!empty($clean)) {
            $header    = array_map(fn($h) => normalizeKey($h), $row);
            $headerIdx = $i;
            break;
        }
    }

    $result = [];
    for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
        $row = $rawRows[$i];
        if (empty(array_filter(array_map('trim', $row)))) continue;

        // Pad atau trim supaya jumlah kolom sama
        while (count($row) < count($header)) $row[] = '';
        $row = array_slice($row, 0, count($header));

        $mapped = array_combine($header, $row);
        if ($mapped) $result[] = $mapped;
    }
    return $result;
}

// ── Flatten format nested laporan PNUP ──
//  Rekonstruksi setiap baris detail buku + info transaksi & anggota
function flattenPNUP(array $rawRows): array {
    $result     = [];
    $currentTrx = [];  // [no_transaksi, no_anggota, nama_anggota]

    // Kolom header tabel detail: #, No Barcode, Judul, Penerbit, Tgl.Pinjam, Jatuh Tempo, Hari Terlambat, Lokasi
    // Kita deteksi posisi kolom dari baris header tabel
    $colMap = [];  // ['judul' => 2, 'tgl_pinjam' => 4, ...]

    foreach ($rawRows as $row) {
        // Gabungkan semua sel jadi satu string untuk cek pola
        $rowText = implode(' ', array_map('trim', $row));
        $rowText = preg_replace('/\s+/', ' ', $rowText);

        // ── Deteksi baris "Nomor Transaksi : XXXXX" ──
        if (preg_match('/Nomor Transaksi\s*[:\-]\s*([^\s]+)/i', $rowText, $m)) {
            $currentTrx['no_transaksi'] = trim($m[1]);
            continue;
        }

        // ── Deteksi baris "No.Anggota : XXXXX" ──
        if (preg_match('/No[\.\s]*Anggota\s*[:\-]\s*([^\s]+)/i', $rowText, $m)) {
            $currentTrx['no_anggota'] = trim($m[1]);
            continue;
        }

        // ── Deteksi baris "Nama Anggota : XXXXX" ──
        if (preg_match('/Nama Anggota\s*[:\-]\s*(.+)/i', $rowText, $m)) {
            $currentTrx['nama_anggota'] = trim($m[1]);
            continue;
        }

        // ── Deteksi baris header tabel (mengandung "Judul" dan "Barcode") ──
        if (stripos($rowText, 'Judul') !== false && stripos($rowText, 'Barcode') !== false) {
            $colMap = detectColumnMap($row);
            continue;
        }

        // ── Baris data detail (baris bernomor urut) ──
        // Syarat: sel pertama (atau kedua) adalah angka urut
        $firstCell = trim($row[0] ?? '');
        $secondCell = trim($row[1] ?? '');
        if (!is_numeric($firstCell) && !is_numeric($secondCell)) continue;
        if (empty(array_filter(array_map('trim', $row)))) continue;

        // Kalau colMap belum diset, coba tebak posisi dari jumlah kolom
        if (empty($colMap)) {
            $colMap = guessColumnMap(count($row));
        }

        // Ambil nilai dari posisi kolom
        $barcode   = getCol($row, $colMap, 'barcode',   1);
        $judul     = getCol($row, $colMap, 'judul',     2);
        $penerbit  = getCol($row, $colMap, 'penerbit',  3);
        $tglPinjam = getCol($row, $colMap, 'tgl_pinjam',4);
        $jatuhTempo= getCol($row, $colMap, 'jatuh_tempo',5);
        $hariLambat= getCol($row, $colMap, 'hari_terlambat',6);
        $lokasi    = getCol($row, $colMap, 'lokasi',    7);

        // Skip kalau judul kosong
        if (trim($judul) === '' && trim($barcode) === '') continue;

        $result[] = [
            'no_transaksi'           => $currentTrx['no_transaksi'] ?? '',
            'no_anggota'             => $currentTrx['no_anggota']   ?? '',
            'nama_anggota'           => $currentTrx['nama_anggota'] ?? '',
            'no_barcode'             => trim($barcode),
            'judul_buku'             => trim($judul),
            'penerbit'               => trim(rtrim(trim($penerbit), ',')),
            'tanggal_pinjam'         => trim($tglPinjam),
            'tanggal_kembali_rencana'=> trim($jatuhTempo),
            'tanggal_kembali_aktual' => '',
            'hari_terlambat'         => trim($hariLambat),
            'lokasi_perpustakaan'    => trim($lokasi) ?: 'Perpustakaan Pusat',
        ];
    }

    return $result;
}

// Deteksi posisi kolom dari baris header tabel
function detectColumnMap(array $headerRow): array {
    $map = [];
    foreach ($headerRow as $i => $cell) {
        $c = strtolower(trim($cell));
        if (str_contains($c, 'barcode'))                 $map['barcode']        = $i;
        elseif (str_contains($c, 'judul'))               $map['judul']          = $i;
        elseif (str_contains($c, 'penerbit'))            $map['penerbit']       = $i;
        elseif (str_contains($c, 'pinjam'))              $map['tgl_pinjam']     = $i;
        elseif (str_contains($c, 'tempo') || str_contains($c, 'kembali')) $map['jatuh_tempo'] = $i;
        elseif (str_contains($c, 'terlambat') || str_contains($c, 'lambat')) $map['hari_terlambat'] = $i;
        elseif (str_contains($c, 'lokasi'))              $map['lokasi']         = $i;
    }
    return $map;
}

// Fallback posisi kolom berdasarkan jumlah kolom (format PNUP standar)
function guessColumnMap(int $count): array {
    // Format PNUP: #, Barcode, Judul, Penerbit, Tgl.Pinjam, Jatuh Tempo, Hari Terlambat, Lokasi, Hapus
    if ($count >= 8) {
        return ['barcode'=>1,'judul'=>2,'penerbit'=>3,'tgl_pinjam'=>4,'jatuh_tempo'=>5,'hari_terlambat'=>6,'lokasi'=>7];
    }
    // Format minimal
    return ['barcode'=>0,'judul'=>1,'penerbit'=>2,'tgl_pinjam'=>3,'jatuh_tempo'=>4,'hari_terlambat'=>5,'lokasi'=>6];
}

function getCol(array $row, array $map, string $key, int $default): string {
    $idx = $map[$key] ?? $default;
    return trim($row[$idx] ?? '');
}

// ============================================================
//  TRANSFORM: dispatch ke fungsi per tipe
// ============================================================
function transformData(array $rows, string $tipe): array {
    return match($tipe) {
        'kunjungan'  => transformKunjungan($rows),
        'peminjaman' => transformPeminjaman($rows),
        'anggota'    => transformAnggota($rows),
        'buku'       => transformBuku($rows),
        default      => ['valid' => [], 'errors' => []],
    };
}

// ── Transform Kunjungan ──
function transformKunjungan(array $rows): array {
    $valid = []; $errors = [];
    foreach ($rows as $i => $r) {
        $line = $i + 2;
        $tgl  = normalizeDate($r['tanggal'] ?? $r['date'] ?? $r['tgl'] ?? '');
        if (!$tgl) { $errors[] = "Baris $line: tanggal tidak valid"; continue; }

        $anggota    = abs((int)preg_replace('/[^0-9]/', '', $r['jumlah_anggota']     ?? $r['anggota']     ?? '0'));
        $nonAnggota = abs((int)preg_replace('/[^0-9]/', '', $r['jumlah_non_anggota'] ?? $r['non_anggota'] ?? $r['tamu'] ?? '0'));
        $rombongan  = abs((int)preg_replace('/[^0-9]/', '', $r['jumlah_rombongan']   ?? $r['rombongan']   ?? '0'));
        $total      = $anggota + $nonAnggota + $rombongan;

        $namaRuang = trim($r['nama_ruang']        ?? $r['ruang']        ?? 'Ruang Baca Umum') ?: 'Ruang Baca Umum';
        $namaPerp  = trim($r['nama_perpustakaan'] ?? $r['perpustakaan'] ?? 'Perpustakaan Pusat') ?: 'Perpustakaan Pusat';

        $valid[] = [
            'tanggal'            => $tgl,
            'jumlah_anggota'     => $anggota,
            'jumlah_non_anggota' => $nonAnggota,
            'jumlah_rombongan'   => $rombongan,
            'total_kunjungan'    => $total ?: 1,
            'nama_ruang'         => $namaRuang,
            'nama_perpustakaan'  => $namaPerp,
        ];
    }
    return ['valid' => $valid, 'errors' => $errors];
}

// ── Transform Peminjaman ──
function transformPeminjaman(array $rows): array {
    $valid = []; $errors = [];
    foreach ($rows as $i => $r) {
        $line = $i + 2;

        $tglPinjam  = normalizeDate($r['tanggal_pinjam']          ?? $r['tgl_pinjam']   ?? $r['tgl.pinjam'] ?? '');
        $tglRencana = normalizeDate($r['tanggal_kembali_rencana']  ?? $r['jatuh_tempo']  ?? $r['tgl_rencana'] ?? '');
        $tglAktual  = normalizeDate($r['tanggal_kembali_aktual']   ?? $r['tgl_kembali']  ?? '');
        $noAnggota  = trim($r['no_anggota'] ?? $r['nim'] ?? $r['nip'] ?? '');
        $judul      = trim($r['judul_buku'] ?? $r['judul'] ?? '');
        $barcode    = trim($r['no_barcode'] ?? $r['barcode'] ?? '');

        // Minimal: tanggal pinjam + (anggota atau barcode atau judul)
        if (!$tglPinjam) { $errors[] = "Baris $line: tanggal_pinjam tidak valid — dilewati"; continue; }
        if (!$noAnggota && !$barcode) { $errors[] = "Baris $line: no_anggota & barcode kosong — dilewati"; continue; }
        if (!$judul && !$barcode) { $errors[] = "Baris $line: judul & barcode kosong — dilewati"; continue; }

        // Hitung keterlambatan
        $hariLambat    = (int)($r['hari_terlambat'] ?? 0);
        $statusKembali = 'aktif';
        if ($tglAktual) {
            $statusKembali = ($hariLambat > 0) ? 'terlambat' : 'kembali';
        } elseif ($hariLambat > 0) {
            $statusKembali = 'terlambat';
        }

        // Auto-detect jenis anggota dari panjang no_anggota
        $jenisAnggota = strlen($noAnggota) >= 15 ? 'Dosen/Staff' : 'Mahasiswa';

        $valid[] = [
            'no_transaksi'           => trim($r['no_transaksi'] ?? ''),
            'no_anggota'             => $noAnggota,
            'nama_anggota'           => trim($r['nama_anggota'] ?? ''),
            'jenis_anggota'          => $jenisAnggota,
            'no_barcode'             => $barcode,
            'judul_buku'             => $judul ?: "[$barcode]",
            'penerbit'               => trim(rtrim(trim($r['penerbit'] ?? ''), ',')),
            'tanggal_pinjam'         => $tglPinjam,
            'tanggal_kembali_rencana'=> $tglRencana ?: null,
            'tanggal_kembali_aktual' => $tglAktual  ?: null,
            'hari_terlambat'         => abs($hariLambat),
            'status_kembali'         => $statusKembali,
            'lokasi_perpustakaan'    => trim($r['lokasi_perpustakaan'] ?? 'Perpustakaan Pusat') ?: 'Perpustakaan Pusat',
        ];
    }
    return ['valid' => $valid, 'errors' => $errors];
}

// ── Transform Anggota ──
function transformAnggota(array $rows): array {
    $valid = []; $errors = []; $seen = [];
    foreach ($rows as $i => $r) {
        $line      = $i + 2;
        $noAnggota = trim($r['no_anggota'] ?? $r['nim'] ?? $r['nip'] ?? array_values($r)[0] ?? '');
        $nama      = trim($r['nama_anggota'] ?? $r['nama'] ?? array_values($r)[1] ?? '');

        // Bersihkan karakter non-alfanumerik dari no_anggota
        $noAnggota = preg_replace('/[^\w\-]/', '', $noAnggota);

        if (!$noAnggota || !$nama) { $errors[] = "Baris $line: no_anggota/nama kosong — dilewati"; continue; }
        if (isset($seen[$noAnggota])) { $errors[] = "Baris $line: '$noAnggota' duplikat dalam file"; continue; }
        $seen[$noAnggota] = true;

        $jenis = trim($r['jenis_anggota'] ?? $r['jenis'] ?? '');
        if (!$jenis) $jenis = strlen($noAnggota) >= 15 ? 'Dosen/Staff' : 'Mahasiswa';

        $valid[] = ['no_anggota' => $noAnggota, 'nama_anggota' => $nama, 'jenis_anggota' => $jenis];
    }
    return ['valid' => $valid, 'errors' => $errors];
}

// ── Transform Buku ──
function transformBuku(array $rows): array {
    $valid = []; $errors = [];
    foreach ($rows as $i => $r) {
        $line  = $i + 2;
        $judul = trim($r['judul'] ?? $r['judul_buku'] ?? array_values($r)[0] ?? '');
        if (!$judul) { $errors[] = "Baris $line: judul kosong — dilewati"; continue; }

        $valid[] = [
            'judul'        => $judul,
            'penerbit'     => trim(rtrim(trim($r['penerbit'] ?? ''), ',')),
            'tahun_terbit' => (int)($r['tahun_terbit'] ?? $r['tahun'] ?? 0) ?: null,
            'subjek'       => trim($r['subjek'] ?? ''),
            'kode_ddc'     => trim($r['kode_ddc'] ?? $r['ddc'] ?? ''),
            'isbn'         => trim($r['isbn'] ?? ''),
            'no_barcode'   => trim($r['no_barcode'] ?? $r['barcode'] ?? ''),
        ];
    }
    return ['valid' => $valid, 'errors' => $errors];
}

// ============================================================
//  LOAD: KUNJUNGAN
// ============================================================
function loadKunjungan(array $data): array {
    $ok = 0; $err = [];
    foreach ($data as $row) {
        try {
            $waktuId = resolveWaktu($row['tanggal']);
            if (!$waktuId) throw new Exception("Gagal resolve dim_waktu");

            $perpId  = resolvePerpustakaan($row['nama_perpustakaan']);
            $ruangId = resolveRuang($row['nama_ruang'], $perpId);

            $existing = supaQuery("SELECT kunjungan_id FROM fact_kunjungan WHERE waktu_id=$waktuId AND ruang_id=$ruangId LIMIT 1");

            if (!empty($existing)) {
                $id = (int)$existing[0]['kunjungan_id'];
                supaQuery("UPDATE fact_kunjungan SET
                    jumlah_anggota={$row['jumlah_anggota']},
                    jumlah_non_anggota={$row['jumlah_non_anggota']},
                    jumlah_rombongan={$row['jumlah_rombongan']},
                    total_kunjungan={$row['total_kunjungan']}
                    WHERE kunjungan_id=$id");
            } else {
                supaQuery("INSERT INTO fact_kunjungan
                    (waktu_id,ruang_id,jumlah_anggota,jumlah_non_anggota,jumlah_rombongan,total_kunjungan)
                    VALUES ($waktuId,$ruangId,{$row['jumlah_anggota']},{$row['jumlah_non_anggota']},{$row['jumlah_rombongan']},{$row['total_kunjungan']})");
            }
            $ok++;
        } catch (Exception $e) {
            $err[] = "{$row['tanggal']}: " . $e->getMessage();
        }
    }
    return [$ok, $err];
}

// ============================================================
//  LOAD: PEMINJAMAN
//  Flow: auto-insert anggota jika belum ada → resolve buku →
//        resolve waktu → insert fact_peminjaman
// ============================================================
function loadPeminjaman(array $data): array {
    $ok = 0; $err = [];

    foreach ($data as $row) {
        try {
            // 1. Auto-insert dim_anggota kalau belum ada
            $anggotaId = null;
            if ($row['no_anggota']) {
                $anggotaId = resolveAnggota(
                    $row['no_anggota'],
                    $row['nama_anggota'],
                    $row['jenis_anggota']
                );
            }
            if (!$anggotaId) throw new Exception("Gagal resolve dim_anggota ({$row['no_anggota']})");

            // 2. Resolve dim_buku (insert kalau belum ada)
            $bukuId = resolveBuku(
                $row['judul_buku'],
                $row['penerbit'],
                $row['no_barcode']
            );
            if (!$bukuId) throw new Exception("Gagal resolve dim_buku");

            // 3. Resolve dim_waktu
            $waktuPinjamId  = resolveWaktu($row['tanggal_pinjam']);
            $waktuKembaliId = $row['tanggal_kembali_aktual'] ? resolveWaktu($row['tanggal_kembali_aktual']) : null;

            // 4. Resolve dim_lokasi_perpustakaan
            $perpId = resolvePerpustakaan($row['lokasi_perpustakaan'] ?: 'Perpustakaan Pusat');

            // 5. Resolve dim_tujuan
            $tujuanId = resolveTujuan('Umum');

            // 6. Cek duplikat berdasarkan no_transaksi + buku_id
            $noTrx = escStr($row['no_transaksi']);
            if ($noTrx) {
                $dup = supaQuery("SELECT peminjaman_id FROM fact_peminjaman
                    WHERE no_transaksi='$noTrx' AND buku_id=$bukuId LIMIT 1");
                if (!empty($dup)) { $ok++; continue; } // skip duplikat
            }

            // 7. INSERT
            $tglRencana     = $row['tanggal_kembali_rencana'] ? "'{$row['tanggal_kembali_rencana']}'" : 'NULL';
            $tglAktual      = $row['tanggal_kembali_aktual']  ? "'{$row['tanggal_kembali_aktual']}'"  : 'NULL';
            $waktuKembaliSql= $waktuKembaliId ? $waktuKembaliId : 'NULL';
            $status         = escStr($row['status_kembali']);
            $hariLambat     = (int)$row['hari_terlambat'];
            $noTrxSql       = $noTrx ? "'$noTrx'" : 'NULL';

            supaQuery("INSERT INTO fact_peminjaman
                (no_transaksi, waktu_pinjam_id, waktu_kembali_id, anggota_id, buku_id,
                 perp_id, tujuan_id, tanggal_kembali_rencana, tanggal_kembali_aktual,
                 hari_terlambat, status_kembali)
                VALUES
                ($noTrxSql, $waktuPinjamId, $waktuKembaliSql, $anggotaId, $bukuId,
                 $perpId, $tujuanId, $tglRencana, $tglAktual,
                 $hariLambat, '$status')");
            $ok++;
        } catch (Exception $e) {
            $err[] = "[{$row['no_anggota']}] {$row['judul_buku']}: " . $e->getMessage();
        }
    }
    return [$ok, $err];
}

// ============================================================
//  LOAD: ANGGOTA
// ============================================================
function loadAnggota(array $data): array {
    $ok = 0; $err = [];
    foreach ($data as $row) {
        try {
            resolveAnggota($row['no_anggota'], $row['nama_anggota'], $row['jenis_anggota']);
            $ok++;
        } catch (Exception $e) {
            $err[] = "{$row['no_anggota']}: " . $e->getMessage();
        }
    }
    return [$ok, $err];
}

// ============================================================
//  LOAD: BUKU
// ============================================================
function loadBuku(array $data): array {
    $ok = 0; $err = [];
    foreach ($data as $row) {
        try {
            resolveBuku($row['judul'], $row['penerbit'], $row['no_barcode'] ?? '');
            $ok++;
        } catch (Exception $e) {
            $err[] = "{$row['judul']}: " . $e->getMessage();
        }
    }
    return [$ok, $err];
}

// ============================================================
//  DIMENSION RESOLVERS
//  Pola: cari → return id | insert → cari → return id
// ============================================================

function resolveAnggota(string $no, string $nama, string $jenis): ?int {
    $no   = escStr(preg_replace('/[^\w\-]/', '', $no));
    $nama = escStr($nama ?: 'TIDAK DIKETAHUI');

    $r = supaQuery("SELECT anggota_id FROM dim_anggota WHERE no_anggota='$no' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['anggota_id'];

    // Resolve jenis
    $jenisId = resolveJenisAnggota($jenis ?: 'Mahasiswa');

    supaQuery("INSERT INTO dim_anggota (no_anggota, nama_anggota, jenis_id)
               VALUES ('$no', '$nama', $jenisId)
               ON CONFLICT (no_anggota) DO NOTHING");

    $r2 = supaQuery("SELECT anggota_id FROM dim_anggota WHERE no_anggota='$no' LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['anggota_id'] : null;
}

function resolveJenisAnggota(string $jenis): int {
    $j = escStr(trim($jenis) ?: 'Mahasiswa');
    $r = supaQuery("SELECT jenis_id FROM dim_jenis_anggota WHERE nama_jenis='$j' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['jenis_id'];

    supaQuery("INSERT INTO dim_jenis_anggota (nama_jenis) VALUES ('$j') ON CONFLICT DO NOTHING");
    $r2 = supaQuery("SELECT jenis_id FROM dim_jenis_anggota WHERE nama_jenis='$j' LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['jenis_id'] : 1;
}

function resolveBuku(string $judul, string $penerbit = '', string $barcode = ''): ?int {
    $j = escStr($judul);
    $p = escStr($penerbit);
    $b = escStr($barcode);

    // Cari by barcode dulu (lebih akurat)
    if ($barcode) {
        $r = supaQuery("SELECT buku_id FROM dim_buku WHERE no_barcode='$b' LIMIT 1");
        if (!empty($r)) return (int)$r[0]['buku_id'];
    }

    // Cari by judul + penerbit
    $r = supaQuery("SELECT buku_id FROM dim_buku WHERE judul='$j' AND penerbit='$p' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['buku_id'];

    // Insert baru
    $barcodeSql = $barcode ? "'$b'" : 'NULL';
    supaQuery("INSERT INTO dim_buku (judul, penerbit, no_barcode)
               VALUES ('$j', '$p', $barcodeSql)
               ON CONFLICT DO NOTHING");

    $col = $barcode ? "no_barcode='$b'" : "judul='$j' AND penerbit='$p'";
    $r2  = supaQuery("SELECT buku_id FROM dim_buku WHERE $col LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['buku_id'] : null;
}

function resolveWaktu(string $tanggal): ?int {
    $tgl = escStr($tanggal);
    $r   = supaQuery("SELECT waktu_id FROM dim_waktu WHERE tanggal='$tgl' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['waktu_id'];

    $ts        = strtotime($tanggal);
    $tahun     = (int)date('Y', $ts);
    $bulan     = (int)date('n', $ts);
    $hari      = (int)date('j', $ts);
    $dow       = (int)date('N', $ts);
    $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'][$bulan];
    $namaHari  = ['','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'][$dow];
    $isWeekend = ($dow >= 6) ? 'true' : 'false';
    $kuartal   = (int)ceil($bulan / 3);

    supaQuery("INSERT INTO dim_waktu
        (tanggal, tahun, bulan, hari, hari_dalam_minggu, nama_bulan, nama_hari,
         is_weekend, kuartal, is_hari_libur, is_masa_perkuliahan,
         is_masa_uts, is_masa_uas, is_masa_liburan_akademik)
        VALUES
        ('$tgl', $tahun, $bulan, $hari, $dow, '$namaBulan', '$namaHari',
         $isWeekend, $kuartal, false, true, false, false, false)
        ON CONFLICT (tanggal) DO NOTHING");

    $r2 = supaQuery("SELECT waktu_id FROM dim_waktu WHERE tanggal='$tgl' LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['waktu_id'] : null;
}

function resolvePerpustakaan(string $nama): int {
    $n = escStr(trim($nama) ?: 'Perpustakaan Pusat');
    $r = supaQuery("SELECT perp_id FROM dim_lokasi_perpustakaan WHERE nama_perpustakaan='$n' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['perp_id'];

    supaQuery("INSERT INTO dim_lokasi_perpustakaan (nama_perpustakaan) VALUES ('$n') ON CONFLICT DO NOTHING");
    $r2 = supaQuery("SELECT perp_id FROM dim_lokasi_perpustakaan WHERE nama_perpustakaan='$n' LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['perp_id'] : 1;
}

function resolveRuang(string $nama, int $perpId): int {
    $n = escStr(trim($nama) ?: 'Ruang Baca Umum');
    $r = supaQuery("SELECT ruang_id FROM dim_lokasi_ruang WHERE nama_ruang='$n' AND perp_id=$perpId LIMIT 1");
    if (!empty($r)) return (int)$r[0]['ruang_id'];

    supaQuery("INSERT INTO dim_lokasi_ruang (nama_ruang, perp_id) VALUES ('$n', $perpId) ON CONFLICT DO NOTHING");
    $r2 = supaQuery("SELECT ruang_id FROM dim_lokasi_ruang WHERE nama_ruang='$n' AND perp_id=$perpId LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['ruang_id'] : 1;
}

function resolveTujuan(string $tujuan): int {
    $t = escStr(trim($tujuan) ?: 'Umum');
    $r = supaQuery("SELECT tujuan_id FROM dim_tujuan WHERE nama_tujuan='$t' LIMIT 1");
    if (!empty($r)) return (int)$r[0]['tujuan_id'];

    supaQuery("INSERT INTO dim_tujuan (nama_tujuan) VALUES ('$t') ON CONFLICT DO NOTHING");
    $r2 = supaQuery("SELECT tujuan_id FROM dim_tujuan WHERE nama_tujuan='$t' LIMIT 1");
    return !empty($r2) ? (int)$r2[0]['tujuan_id'] : 1;
}

// ============================================================
//  UTILITY
// ============================================================

function normalizeDate(string $raw): string {
    $raw = trim($raw);
    if (!$raw) return '';

    if (is_numeric($raw) && (int)$raw > 40000 && (int)$raw < 60000) {
        $excel_epoch = mktime(0, 0, 0, 12, 31, 1899);
        $ts = $excel_epoch + ((int)$raw * 86400);
        return date('Y-m-d', $ts);
    }

    $formats = [
        'Y-m-d', 'd-m-Y', 'd/m/Y', 'm/d/Y',
        'Y/m/d', 'd-M-Y', 'd M Y', 'Y-m-d H:i:s',
    ];
    foreach ($formats as $fmt) {
        $d = DateTime::createFromFormat($fmt, $raw);
        if ($d) return $d->format('Y-m-d');
    }

    $ts = @strtotime($raw);
    return $ts ? date('Y-m-d', $ts) : '';
}

function normalizeKey(string $key): string {
    $key = mb_strtolower(trim($key));
    $key = preg_replace('/[\s\.\-\/]+/', '_', $key);
    $key = preg_replace('/[^\w]/', '', $key);
    return $key;
}

function escStr(string $s): string {
    return str_replace(["'", "\\", "\0", "\n", "\r"], ["''", "\\\\", '', ' ', ' '], $s);
}

// ============================================================
//  HTML RENDER
// ============================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import Data ETL — Perpustakaan PNUP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#0f1117;--bg2:#16191f;--bg3:#1e2229;--border:#2a2f3a;
  --primary:#c9a84c;--primary-lt:#e8c97a;--primary-dk:#8a6f2e;
  --text:#e8e4dc;--text-muted:#8a8f9c;
  --green:#4caf82;--red:#e05c5c;--blue:#5c9ee0;--orange:#e8934c;
  --radius:12px;
  --font-head:'Playfair Display',Georgia,serif;
  --font-body:'DM Sans',system-ui,sans-serif;
}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;font-size:14px;line-height:1.6}
.wrapper{display:flex;min-height:100vh}
.sidebar{width:240px;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:100}
.sidebar-logo{padding:24px 20px 16px;border-bottom:1px solid var(--border)}
.sidebar-logo .logo-icon{font-size:28px;margin-bottom:6px;display:block}
.sidebar-logo h1{font-family:var(--font-head);font-size:15px;color:var(--primary);line-height:1.3}
.sidebar-logo p{font-size:11px;color:var(--text-muted);margin-top:2px}
.sidebar nav{flex:1;padding:16px 12px;overflow-y:auto}
.nav-label{font-size:10px;font-weight:600;color:var(--text-muted);letter-spacing:.1em;text-transform:uppercase;padding:12px 8px 6px}
.nav-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;cursor:pointer;color:var(--text-muted);font-size:13.5px;font-weight:400;transition:all .15s;margin-bottom:2px;border:none;background:none;width:100%;text-align:left;text-decoration:none}
.nav-item:hover{background:var(--bg3);color:var(--text)}
.nav-item.active{background:rgba(201,168,76,.12);color:var(--primary);font-weight:500}
.nav-item .icon{font-size:16px;width:20px;text-align:center}
.sidebar-footer{padding:16px 20px;border-top:1px solid var(--border);font-size:11px;color:var(--text-muted)}
.main{margin-left:240px;flex:1;display:flex;flex-direction:column}
.topbar{background:var(--bg2);border-bottom:1px solid var(--border);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar-title{font-family:var(--font-head);font-size:18px;color:var(--text)}
.content{padding:24px 28px;flex:1}
.section-title{font-family:var(--font-head);font-size:20px;color:var(--text);margin-bottom:20px;display:flex;align-items:center;gap:10px}
.section-title::after{content:'';flex:1;height:1px;background:var(--border);margin-left:8px}
.gold-line{height:1px;background:linear-gradient(90deg,transparent,var(--primary),transparent);margin:4px 0 20px;opacity:.4}
.steps{display:flex;gap:0;margin-bottom:32px;background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.step{flex:1;padding:14px 20px;display:flex;align-items:center;gap:10px;font-size:13px;color:var(--text-muted);border-right:1px solid var(--border);transition:all .2s}
.step:last-child{border-right:none}
.step.active{background:rgba(201,168,76,.08);color:var(--primary)}
.step.done{background:rgba(76,175,130,.06);color:var(--green)}
.step-num{width:24px;height:24px;border-radius:50%;background:var(--bg3);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex-shrink:0;border:1px solid var(--border)}
.step.active .step-num{background:var(--primary);color:#0f1117;border-color:var(--primary)}
.step.done .step-num{background:var(--green);color:#0f1117;border-color:var(--green)}
.cards-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.tipe-card{background:var(--bg2);border:2px solid var(--border);border-radius:var(--radius);padding:20px;cursor:pointer;transition:all .2s;text-align:center;position:relative}
.tipe-card:hover{border-color:var(--primary-dk);transform:translateY(-2px)}
.tipe-card.selected{border-color:var(--primary);background:rgba(201,168,76,.06)}
.tipe-card .tc-icon{font-size:32px;margin-bottom:10px;display:block}
.tipe-card .tc-title{font-weight:600;font-size:14px;margin-bottom:4px;color:var(--text)}
.tipe-card .tc-desc{font-size:11px;color:var(--text-muted);line-height:1.5}
.tipe-card .tc-badge{position:absolute;top:10px;right:10px;font-size:10px;padding:2px 7px;border-radius:20px;background:rgba(201,168,76,.15);color:var(--primary);font-weight:600}
.upload-area{border:2px dashed var(--border);border-radius:var(--radius);padding:40px;text-align:center;cursor:pointer;transition:all .2s;background:var(--bg2);position:relative;margin-bottom:20px}
.upload-area:hover,.upload-area.drag{border-color:var(--primary);background:rgba(201,168,76,.04)}
.upload-area input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.upload-icon{font-size:40px;margin-bottom:12px;display:block}
.upload-hint{font-size:12px;color:var(--text-muted);margin-top:6px}
.upload-filename{margin-top:10px;font-size:13px;color:var(--primary);font-weight:500;display:none}
.box{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:20px}
.box h3{font-size:13px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:16px;display:flex;align-items:center;gap:8px;justify-content:space-between}
.btn{padding:9px 20px;border-radius:8px;font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;border:none;transition:all .2s;display:inline-flex;align-items:center;gap:7px}
.btn-primary{background:var(--primary);color:#0f1117}
.btn-primary:hover{background:var(--primary-lt)}
.btn-primary:disabled{background:var(--border);color:var(--text-muted);cursor:not-allowed}
.btn-ghost{background:transparent;color:var(--text-muted);border:1px solid var(--border)}
.btn-ghost:hover{background:var(--bg3);color:var(--text)}
.btn-green{background:var(--green);color:#0f1117}
.btn-green:hover{opacity:.9}
.btn-green:disabled{background:var(--border);color:var(--text-muted);cursor:not-allowed}
.btn-sm{padding:5px 12px;font-size:12px}
.tbl{width:100%;border-collapse:collapse;font-size:12px}
.tbl th{text-align:left;padding:9px 14px;font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em;background:var(--bg3)}
.tbl td{padding:9px 14px;border-top:1px solid var(--border);color:var(--text);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tbl tr:hover td{background:var(--bg3)}
.badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:500}
.badge-green{background:rgba(76,175,130,.15);color:var(--green)}
.badge-red{background:rgba(224,92,92,.15);color:var(--red)}
.badge-gold{background:rgba(201,168,76,.15);color:var(--primary)}
.alert{padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;line-height:1.6}
.alert-info{background:rgba(92,158,224,.08);border:1px solid rgba(92,158,224,.2);color:var(--blue)}
.alert-success{background:rgba(76,175,130,.08);border:1px solid rgba(76,175,130,.2);color:var(--green)}
.alert-warning{background:rgba(232,147,76,.08);border:1px solid rgba(232,147,76,.2);color:var(--orange)}
.alert-error{background:rgba(224,92,92,.08);border:1px solid rgba(224,92,92,.2);color:var(--red)}
.progress-wrap{background:var(--bg3);border-radius:20px;height:6px;overflow:hidden;margin-top:8px}
.progress-bar{height:100%;background:var(--primary);border-radius:20px;transition:width .4s ease;width:0}
.stats-row{display:flex;gap:16px;margin-bottom:20px}
.stat-item{flex:1;background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:16px;text-align:center}
.stat-val{font-family:var(--font-head);font-size:28px;line-height:1;margin-bottom:4px}
.stat-lbl{font-size:11px;color:var(--text-muted)}
.error-list{max-height:180px;overflow-y:auto;background:var(--bg3);border-radius:8px;padding:10px 14px;font-size:12px;color:var(--red);line-height:2}
.loading{display:flex;align-items:center;justify-content:center;padding:32px;color:var(--text-muted);gap:10px;font-size:13px}
.spinner{width:18px;height:18px;border:2px solid var(--border);border-top-color:var(--primary);border-radius:50%;animation:spin .7s linear infinite;flex-shrink:0}
@keyframes spin{to{transform:rotate(360deg)}}
.format-tag{display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;margin-right:4px}
.tag-xlsx{background:rgba(76,175,130,.15);color:var(--green)}
.tag-csv{background:rgba(92,158,224,.15);color:var(--blue)}
.section{display:none}
.section.show{display:block}
@media(max-width:900px){
  .sidebar{transform:translateX(-100%)}
  .main{margin-left:0}
  .cards-grid{grid-template-columns:repeat(2,1fr)}
  .content{padding:16px}
  .stats-row{flex-wrap:wrap}
}
</style>
</head>
<body>
<div class="wrapper">

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <span class="logo-icon">📚</span>
    <h1>Perpustakaan<br>PNUP</h1>
    <p>Data Warehouse Dashboard</p>
  </div>
  <nav>
    <div class="nav-label">Analitik</div>
    <a class="nav-item" href="index.php"><span class="icon">🏠</span> Overview</a>
    <a class="nav-item" href="index.php?page=kunjungan"><span class="icon">📊</span> Tren Kunjungan</a>
    <a class="nav-item" href="index.php?page=peminjaman"><span class="icon">📖</span> Peminjaman Buku</a>
    <a class="nav-item" href="index.php?page=anggota"><span class="icon">👥</span> Keanggotaan</a>
    <a class="nav-item" href="index.php?page=kalender"><span class="icon">🗓️</span> Kalender Akademik</a>
    <a class="nav-item" href="index.php?page=forecasting"><span class="icon">🔮</span> Forecasting</a>
    <div class="nav-label">Data</div>
    <a class="nav-item" href="index.php?page=tabel_kunjungan"><span class="icon">📋</span> Tabel Kunjungan</a>
    <a class="nav-item" href="index.php?page=tabel_peminjaman"><span class="icon">📋</span> Tabel Peminjaman</a>
    <div class="nav-label">Kelola</div>
    <a class="nav-item active" href="import.php"><span class="icon">⬆️</span> Import Data</a>
  </nav>
  <div class="sidebar-footer">
    <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
      <div style="width:7px;height:7px;border-radius:50%;background:var(--green);box-shadow:0 0 6px var(--green)"></div>
      <span>Supabase Terhubung</span>
    </div>
    <div>PNUP &copy; <?= date('Y') ?></div>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <span class="topbar-title">⬆️ Import Data ETL</span>
    </div>
    <a href="index.php" class="btn btn-ghost btn-sm">← Kembali ke Dashboard</a>
  </header>

  <div class="content">
    <div class="section-title">⬆️ Import & ETL Data</div>
    <div class="gold-line"></div>

    <div class="alert alert-info" style="margin-bottom:24px">
      <span>ℹ️</span>
      <div>
        <strong>Cara kerja ETL:</strong> Upload file
        <span class="format-tag tag-xlsx">.xlsx</span>
        <span class="format-tag tag-csv">.csv</span>
        → sistem otomatis mendeteksi format, mem-parsing, memvalidasi, meresolve semua foreign key dimensi,
        lalu insert/update ke tabel yang sesuai. Data duplikat akan di-skip, data baru langsung masuk.
        <br><strong>Format laporan PNUP (nested) maupun CSV flat biasa sama-sama didukung.</strong>
      </div>
    </div>

    <!-- STEP WIZARD -->
    <div class="steps">
      <div class="step active" id="step-1">
        <div class="step-num">1</div>
        <div><div style="font-weight:500;color:inherit">Pilih Tipe Data</div><div style="font-size:11px">Kunjungan / Peminjaman / ...</div></div>
      </div>
      <div class="step" id="step-2">
        <div class="step-num">2</div>
        <div><div style="font-weight:500;color:inherit">Upload File</div><div style="font-size:11px">Pilih & preview data</div></div>
      </div>
      <div class="step" id="step-3">
        <div class="step-num">3</div>
        <div><div style="font-weight:500;color:inherit">Validasi & Preview</div><div style="font-size:11px">Cek sebelum import</div></div>
      </div>
      <div class="step" id="step-4">
        <div class="step-num">4</div>
        <div><div style="font-weight:500;color:inherit">Import ke Database</div><div style="font-size:11px">Eksekusi ETL</div></div>
      </div>
    </div>

    <!-- SECTION 1: PILIH TIPE -->
    <div class="section show" id="sec-tipe">
      <div class="cards-grid">
        <div class="tipe-card" onclick="pilihTipe('kunjungan',this)">
          <span class="tc-badge">fact</span>
          <span class="tc-icon">👣</span>
          <div class="tc-title">Data Kunjungan</div>
          <div class="tc-desc">Rekap kunjungan harian per ruang & jenis pengunjung</div>
        </div>
        <div class="tipe-card" onclick="pilihTipe('peminjaman',this)">
          <span class="tc-badge">fact</span>
          <span class="tc-icon">📖</span>
          <div class="tc-title">Data Peminjaman</div>
          <div class="tc-desc">Laporan peminjaman PNUP atau CSV transaksi</div>
        </div>
        <div class="tipe-card" onclick="pilihTipe('anggota',this)">
          <span class="tc-badge">dim</span>
          <span class="tc-icon">👥</span>
          <div class="tc-title">Data Anggota</div>
          <div class="tc-desc">Master anggota baru (mahasiswa & dosen/staff)</div>
        </div>
        <div class="tipe-card" onclick="pilihTipe('buku',this)">
          <span class="tc-badge">dim</span>
          <span class="tc-icon">📚</span>
          <div class="tc-title">Data Buku</div>
          <div class="tc-desc">Master koleksi buku & katalog perpustakaan</div>
        </div>
      </div>
      <div style="text-align:right">
        <button class="btn btn-primary" id="btn-next-1" onclick="goStep(2)" disabled>Lanjut → Upload File</button>
      </div>
    </div>

    <!-- SECTION 2: UPLOAD -->
    <div class="section" id="sec-upload">
      <div class="box">
        <h3><span id="upload-title">📂 Upload File</span></h3>
        <div class="upload-area" id="drop-zone">
          <input type="file" id="file-input" accept=".csv,.xlsx,.xls,.txt" onchange="onFileSelect(this)">
          <span class="upload-icon">📄</span>
          <div style="font-weight:500">Klik atau drag & drop file di sini</div>
          <div class="upload-hint">
            Format didukung: <strong>.xlsx</strong> (Excel) &nbsp;|&nbsp; <strong>.csv</strong> (segala delimiter)<br>
            Laporan format PNUP (nested) maupun tabel flat biasa → otomatis terdeteksi
          </div>
          <div class="upload-filename" id="file-name"></div>
        </div>
      </div>
      <div style="display:flex;gap:12px;justify-content:space-between">
        <button class="btn btn-ghost" onclick="goStep(1)">← Kembali</button>
        <button class="btn btn-primary" id="btn-preview" onclick="doPreview()" disabled>Proses & Preview →</button>
      </div>
    </div>

    <!-- SECTION 3: PREVIEW -->
    <div class="section" id="sec-preview">
      <div class="stats-row" id="preview-stats"></div>
      <div id="preview-errors-wrap" style="display:none" class="box">
        <h3><span style="color:var(--orange)">⚠️ Baris Dilewati (tidak valid)</span></h3>
        <div class="error-list" id="preview-errors"></div>
      </div>
      <div class="box">
        <h3>
          <span>👁 Preview 10 Baris Pertama</span>
          <span style="font-size:11px;font-weight:400;color:var(--text-muted)">Semua data valid akan diimport</span>
        </h3>
        <div style="overflow-x:auto">
          <table class="tbl">
            <thead id="preview-thead"></thead>
            <tbody id="preview-tbody"></tbody>
          </table>
        </div>
      </div>
      <div style="display:flex;gap:12px;justify-content:space-between">
        <button class="btn btn-ghost" onclick="goStep(2)">← Upload Ulang</button>
        <button class="btn btn-green" id="btn-import" onclick="doImport()">
          ✅ Import <span id="btn-import-count"></span> Baris ke Database
        </button>
      </div>
    </div>

    <!-- SECTION 4: HASIL -->
    <div class="section" id="sec-result">
      <div id="result-content"></div>
      <div style="display:flex;gap:12px;margin-top:24px">
        <button class="btn btn-primary" onclick="resetAll()">⬆️ Import Data Lagi</button>
        <a href="index.php" class="btn btn-ghost">← Dashboard</a>
      </div>
    </div>

  </div>
</div>
</div>

<script>
let state = { tipe:'', file:null, allData:[], totalValid:0 };

function goStep(n) {
  ['sec-tipe','sec-upload','sec-preview','sec-result'].forEach((id,i) => {
    document.getElementById(id).classList.toggle('show', i+1===n);
  });
  [1,2,3,4].forEach(i => {
    const el = document.getElementById('step-'+i);
    el.classList.toggle('active', i===n);
    el.classList.toggle('done',   i<n);
  });
}

function pilihTipe(tipe, card) {
  document.querySelectorAll('.tipe-card').forEach(c => c.classList.remove('selected'));
  card.classList.add('selected');
  state.tipe = tipe;
  document.getElementById('btn-next-1').disabled = false;
  const labels = {kunjungan:'Kunjungan',peminjaman:'Peminjaman',anggota:'Anggota',buku:'Buku'};
  document.getElementById('upload-title').textContent = '📂 Upload File — ' + labels[tipe];
}

function onFileSelect(input) {
  state.file = input.files[0] || null;
  const nameEl = document.getElementById('file-name');
  if (state.file) {
    nameEl.textContent   = '✓ ' + state.file.name + ' (' + (state.file.size/1024).toFixed(1) + ' KB)';
    nameEl.style.display = 'block';
    document.getElementById('btn-preview').disabled = false;
  } else {
    nameEl.style.display = 'none';
    document.getElementById('btn-preview').disabled = true;
  }
}

// Drag & drop
const dz = document.getElementById('drop-zone');
dz.addEventListener('dragover',  e => { e.preventDefault(); dz.classList.add('drag'); });
dz.addEventListener('dragleave', ()  => dz.classList.remove('drag'));
dz.addEventListener('drop', e => {
  e.preventDefault(); dz.classList.remove('drag');
  const fi = document.getElementById('file-input');
  fi.files = e.dataTransfer.files;
  onFileSelect(fi);
});

async function doPreview() {
  const btn = document.getElementById('btn-preview');
  btn.disabled = true; btn.textContent = '⏳ Memproses...';

  const fd = new FormData();
  fd.append('action', 'preview');
  fd.append('tipe',   state.tipe);
  fd.append('file',   state.file);

  try {
    const res  = await fetch('import.php', { method:'POST', body:fd });
    const json = await res.json();

    if (json.status !== 'success') { alert('❌ ' + json.message); return; }

    state.allData    = json.all_data;
    state.totalValid = json.total;

    const hasErr = json.errors && json.errors.length > 0;
    document.getElementById('preview-stats').innerHTML = `
      <div class="stat-item"><div class="stat-val" style="color:var(--green)">${json.total}</div><div class="stat-lbl">Baris Valid</div></div>
      <div class="stat-item"><div class="stat-val" style="color:${hasErr?'var(--red)':'var(--text-muted)'}">${json.errors.length}</div><div class="stat-lbl">Baris Dilewati</div></div>
      <div class="stat-item"><div class="stat-val" style="color:var(--blue)">${json.columns.length}</div><div class="stat-lbl">Kolom</div></div>
      <div class="stat-item"><div class="stat-val" style="color:var(--primary);font-size:16px;padding-top:6px">${state.tipe.charAt(0).toUpperCase()+state.tipe.slice(1)}</div><div class="stat-lbl">Tipe Data</div></div>
    `;

    if (hasErr) {
      document.getElementById('preview-errors-wrap').style.display = 'block';
      document.getElementById('preview-errors').innerHTML = json.errors.map(e=>`• ${e}`).join('<br>');
    } else {
      document.getElementById('preview-errors-wrap').style.display = 'none';
    }

    const cols = json.columns;
    document.getElementById('preview-thead').innerHTML =
      '<tr>' + cols.map(c=>`<th>${c}</th>`).join('') + '</tr>';
    document.getElementById('preview-tbody').innerHTML = json.preview.map(row =>
      '<tr>' + cols.map(c=>`<td title="${row[c]??''}">${row[c]??'-'}</td>`).join('') + '</tr>'
    ).join('');

    document.getElementById('btn-import-count').textContent = json.total;
    document.getElementById('btn-import').disabled = json.total === 0;
    if (json.total === 0) { alert('⚠️ Tidak ada data valid. Periksa format file.'); return; }
    goStep(3);
  } catch(e) {
    alert('❌ Error: ' + e.message);
  } finally {
    btn.disabled = false; btn.textContent = 'Proses & Preview →';
  }
}

async function doImport() {
  const btn = document.getElementById('btn-import');
  btn.disabled = true;
  btn.innerHTML = '<div class="spinner"></div> Mengimport...';
  goStep(4);

  document.getElementById('result-content').innerHTML = `
    <div class="box">
      <div class="loading"><div class="spinner"></div> ETL sedang berjalan, mohon tunggu...</div>
      <div class="progress-wrap"><div class="progress-bar" id="prog-bar" style="width:20%"></div></div>
      <div style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:8px">
        Memproses ${state.totalValid} baris — resolve dimensi & insert ke Supabase...
      </div>
    </div>`;

  let w = 20;
  const iv = setInterval(() => {
    w = Math.min(w + Math.random()*6, 88);
    const pb = document.getElementById('prog-bar');
    if (pb) pb.style.width = w+'%';
  }, 500);

  try {
    const fd = new FormData();
    fd.append('action', 'import');
    fd.append('tipe',   state.tipe);
    fd.append('data',   JSON.stringify(state.allData));

    const res  = await fetch('import.php', { method:'POST', body:fd });
    const json = await res.json();
    clearInterval(iv);

    if (json.status !== 'success') {
      document.getElementById('result-content').innerHTML =
        `<div class="alert alert-error">❌ ${json.message}</div>`; return;
    }

    const hasErr = json.errors && json.errors.length > 0;
    document.getElementById('result-content').innerHTML = `
      <div class="alert alert-success" style="font-size:15px;padding:16px 20px">
        ✅ <strong>Import selesai!</strong> ${json.success} baris berhasil disimpan ke Supabase.
      </div>
      ${hasErr ? `<div class="box">
        <h3><span style="color:var(--orange)">⚠️ ${json.errors.length} Baris Gagal</span></h3>
        <div class="error-list">${json.errors.map(e=>'• '+e).join('<br>')}</div>
      </div>` : ''}
      <div class="stats-row">
        <div class="stat-item"><div class="stat-val" style="color:var(--green)">${json.success}</div><div class="stat-lbl">Berhasil</div></div>
        <div class="stat-item"><div class="stat-val" style="color:var(--red)">${json.errors.length}</div><div class="stat-lbl">Gagal</div></div>
        <div class="stat-item"><div class="stat-val" style="color:var(--primary)">${state.totalValid}</div><div class="stat-lbl">Total Diproses</div></div>
      </div>
      <div class="alert alert-info">ℹ️ Refresh dashboard untuk melihat data terbaru.</div>
    `;
  } catch(e) {
    clearInterval(iv);
    document.getElementById('result-content').innerHTML =
      `<div class="alert alert-error">❌ Koneksi error: ${e.message}</div>`;
  }
}

function resetAll() {
  state = { tipe:'', file:null, allData:[], totalValid:0 };
  document.querySelectorAll('.tipe-card').forEach(c=>c.classList.remove('selected'));
  document.getElementById('btn-next-1').disabled = true;
  document.getElementById('btn-preview').disabled = true;
  document.getElementById('file-name').style.display = 'none';
  document.getElementById('file-input').value = '';
  goStep(1);
}
</script>
</body>
</html>