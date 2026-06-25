<?php
require_once __DIR__ . '/config.php';

// ============================================================
//  DB.PHP — Query Helper via Supabase REST API
// ============================================================

// ─── KUNJUNGAN ───────────────────────────────────────────────

function getKunjunganBulanan(int $tahun = 0): array {
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            SUM(k.jumlah_anggota)::int     AS anggota,
            SUM(k.jumlah_non_anggota)::int AS non_anggota,
            SUM(k.jumlah_rombongan)::int   AS rombongan,
            SUM(k.total_kunjungan)::int    AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan
        ORDER BY w.tahun, w.bulan
    ");
}

function getKunjunganHarian(int $hari = 30): array {
    $hari = (int) $hari;
    return supaQuery("
        SELECT
            w.tanggal::text,
            SUM(k.jumlah_anggota)::int     AS anggota,
            SUM(k.jumlah_non_anggota)::int AS non_anggota,
            SUM(k.jumlah_rombongan)::int   AS rombongan,
            SUM(k.total_kunjungan)::int    AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        WHERE w.tanggal >= (
            SELECT MAX(w2.tanggal) - make_interval(days => $hari)
            FROM fact_kunjungan k2
            JOIN dim_waktu w2 ON k2.waktu_id = w2.waktu_id
        )
        GROUP BY w.tanggal
        ORDER BY w.tanggal
    ");
}

function getPeakDay(int $tahun = 0): array {
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            CASE TRIM(w.nama_hari)
                WHEN 'Monday'    THEN 'Senin'
                WHEN 'Tuesday'   THEN 'Selasa'
                WHEN 'Wednesday' THEN 'Rabu'
                WHEN 'Thursday'  THEN 'Kamis'
                WHEN 'Friday'    THEN 'Jumat'
                WHEN 'Saturday'  THEN 'Sabtu'
                WHEN 'Sunday'    THEN 'Minggu'
                ELSE TRIM(w.nama_hari)
            END AS nama_hari,
            w.hari_dalam_minggu AS dow,
            AVG(k.total_kunjungan)::int AS rata_kunjungan
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        $where
        GROUP BY w.nama_hari, w.hari_dalam_minggu
        ORDER BY w.hari_dalam_minggu
    ");
}

function getKunjunganKalender(int $tahun = 0): array {
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            CASE
                WHEN w.is_masa_uts                                   THEN 'UTS'
                WHEN w.is_masa_uas                                   THEN 'UAS'
                WHEN w.is_weekend AND w.is_hari_libur                THEN 'Weekend & Libur'
                WHEN w.is_hari_libur AND NOT w.is_weekend            THEN 'Hari Libur'
                WHEN w.is_masa_liburan_akademik AND NOT w.is_weekend THEN 'Liburan Akademik'
                WHEN w.is_masa_perkuliahan                           THEN 'Perkuliahan'
                ELSE 'Lainnya'
            END AS kategori,
            COUNT(*)::int               AS jumlah_hari,
            AVG(k.total_kunjungan)::int AS rata_kunjungan,
            SUM(k.total_kunjungan)::int AS total_kunjungan
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        $where
        GROUP BY kategori
        ORDER BY rata_kunjungan DESC
    ");
}

function getKunjunganPerLokasi(int $tahun = 0): array {
    $join  = $tahun > 0 ? "JOIN dim_waktu w ON k.waktu_id = w.waktu_id" : "";
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            r.nama_ruang,
            p.nama_perpustakaan,
            SUM(k.total_kunjungan)::int AS total
        FROM fact_kunjungan k
        JOIN dim_lokasi_ruang r ON k.ruang_id = r.ruang_id
        JOIN dim_lokasi_perpustakaan p ON r.perp_id = p.perp_id
        $join
        $where
        GROUP BY r.nama_ruang, p.nama_perpustakaan
        ORDER BY total DESC
    ");
}

// ─── PEMINJAMAN ───────────────────────────────────────────────

function getBukuTerpopuler(int $limit = 10, int $tahun = 0): array {
    $join  = $tahun > 0 ? "JOIN dim_waktu w ON p.waktu_pinjam_id = w.waktu_id" : "";
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    $limit = (int) $limit;
    return supaQuery("
        SELECT
            b.judul,
            b.penerbit,
            s.subjek,
            s.kode_ddc,
            COUNT(*)::int AS jumlah_pinjam
        FROM fact_peminjaman p
        JOIN dim_buku b ON p.buku_id = b.buku_id
        LEFT JOIN dim_subjek s ON b.subjek_id = s.subjek_id
        $join
        $where
        GROUP BY b.judul, b.penerbit, s.subjek, s.kode_ddc
        ORDER BY jumlah_pinjam DESC
        LIMIT $limit
    ");
}

function getPeminjamanBulanan(int $tahun = 0): array {
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            COUNT(*)::int AS total_transaksi,
            SUM(CASE WHEN p.status_kembali = 'terlambat' THEN 1 ELSE 0 END)::int AS terlambat,
            ROUND(AVG(p.hari_terlambat) FILTER (WHERE p.hari_terlambat > 0), 1) AS rata_terlambat
        FROM fact_peminjaman p
        JOIN dim_waktu w ON p.waktu_pinjam_id = w.waktu_id
        $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan
        ORDER BY w.tahun, w.bulan
    ");
}

// ── BARU: getPeminjamanHarian ─────────────────────────────────
// Rekap peminjaman per hari dalam N hari terakhir
// Parameter: $hari = jumlah hari ke belakang (default 30)

function getPeminjamanHarian(int $hari = 30): array {
    $hari = (int) $hari;
    return supaQuery("
        SELECT
            w.tanggal::text                                                        AS tanggal,
            COUNT(*)::int                                                          AS total_transaksi,
            SUM(CASE WHEN p.status_kembali = 'terlambat' THEN 1 ELSE 0 END)::int  AS terlambat,
            SUM(CASE WHEN p.status_kembali = 'aktif'     THEN 1 ELSE 0 END)::int  AS aktif,
            SUM(CASE WHEN p.status_kembali = 'kembali'   THEN 1 ELSE 0 END)::int  AS kembali
        FROM fact_peminjaman p
        JOIN dim_waktu w ON p.waktu_pinjam_id = w.waktu_id
        WHERE w.tanggal >= (
            SELECT MAX(w2.tanggal) - make_interval(days => $hari)
            FROM fact_peminjaman p2
            JOIN dim_waktu w2 ON p2.waktu_pinjam_id = w2.waktu_id
        )
        GROUP BY w.tanggal
        ORDER BY w.tanggal
    ");
}

// ── BARU: getPeminjamanAnggota ────────────────────────────────
// Rekap peminjaman per anggota (top peminjam)
// Parameter: $tahun = filter tahun (0 = semua), $limit = jumlah baris

function getPeminjamanAnggota(int $tahun = 0, int $limit = 20): array {
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";
    $limit = (int) $limit;
    return supaQuery("
        SELECT
            a.nama_anggota,
            a.no_anggota,
            CASE
                WHEN LENGTH(a.no_anggota) >= 15 THEN 'Dosen/Staff'
                WHEN LENGTH(a.no_anggota) = 8   THEN 'Mahasiswa'
                ELSE 'Lainnya'
            END                                                                    AS jenis_anggota,
            COUNT(*)::int                                                          AS total_pinjam,
            SUM(CASE WHEN p.status_kembali = 'terlambat' THEN 1 ELSE 0 END)::int  AS total_terlambat,
            SUM(CASE WHEN p.status_kembali = 'aktif'     THEN 1 ELSE 0 END)::int  AS masih_dipinjam,
            ROUND(AVG(p.hari_terlambat) FILTER (WHERE p.hari_terlambat > 0), 1)   AS rata_terlambat
        FROM fact_peminjaman p
        JOIN dim_anggota a ON p.anggota_id = a.anggota_id
        JOIN dim_waktu   w ON p.waktu_pinjam_id = w.waktu_id
        $where
        GROUP BY a.nama_anggota, a.no_anggota
        ORDER BY total_pinjam DESC
        LIMIT $limit
    ");
}

// ─── ANGGOTA ─────────────────────────────────────────────────

function getDistribusiAnggota(): array {
    return supaQuery("
        SELECT
            CASE
                WHEN LENGTH(no_anggota) = 8   THEN 'Mahasiswa'
                WHEN LENGTH(no_anggota) >= 15 THEN 'Dosen/Staff'
                ELSE 'Lainnya'
            END AS jenis_anggota,
            COUNT(*)::int AS jumlah
        FROM dim_anggota
        GROUP BY
            CASE
                WHEN LENGTH(no_anggota) = 8   THEN 'Mahasiswa'
                WHEN LENGTH(no_anggota) >= 15 THEN 'Dosen/Staff'
                ELSE 'Lainnya'
            END
        ORDER BY jumlah DESC
    ");
}

function getDaftarAnggota(int $limit = 200): array {
    return supaQuery("
        SELECT
            no_anggota,
            nama_anggota,
            CASE
                WHEN LENGTH(no_anggota) >= 15 THEN 'Dosen/Staff'
                WHEN LENGTH(no_anggota) = 8   THEN 'Mahasiswa'
                ELSE 'Lainnya'
            END AS jenis_anggota
        FROM dim_anggota
        ORDER BY
            CASE
                WHEN LENGTH(no_anggota) >= 15 THEN 1
                WHEN LENGTH(no_anggota) = 8   THEN 2
                ELSE 3
            END,
            nama_anggota
        LIMIT $limit
    ");
}

// ─── SUMMARY — DIPERBAIKI ────────────────────────────────────
//  FIX: query subquery bertingkat dalam satu SELECT tidak bisa
//  dijalankan lewat run_query (json_agg wrapper).
//  Solusi: pisah menjadi query-query kecil, gabung di PHP.

function getSummaryDashboard(): array {
    $r1 = supaQuery("
        SELECT COALESCE(SUM(total_kunjungan), 0)::int AS v
        FROM fact_kunjungan
    ");

    $r2 = supaQuery("
        SELECT COUNT(*)::int AS v
        FROM fact_peminjaman
    ");

    $r3 = supaQuery("
        SELECT COUNT(*)::int AS v
        FROM dim_anggota
    ");

    $r4 = supaQuery("
        SELECT COUNT(*)::int AS v
        FROM dim_buku
    ");

    $r5 = supaQuery("
        SELECT COALESCE(SUM(k.total_kunjungan), 0)::int AS v
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        WHERE w.tahun = EXTRACT(YEAR  FROM CURRENT_DATE)::int
          AND w.bulan = EXTRACT(MONTH FROM CURRENT_DATE)::int
    ");

    $r6 = supaQuery("
        SELECT COUNT(*)::int AS v
        FROM fact_peminjaman
        WHERE status_kembali = 'aktif'
    ");

    $r7 = supaQuery("
        SELECT w2.bulan::int AS v
        FROM fact_kunjungan k2
        JOIN dim_waktu w2 ON k2.waktu_id = w2.waktu_id
        ORDER BY w2.tanggal DESC
        LIMIT 1
    ");

    $r8 = supaQuery("
        SELECT w2.tahun::int AS v
        FROM fact_kunjungan k2
        JOIN dim_waktu w2 ON k2.waktu_id = w2.waktu_id
        ORDER BY w2.tanggal DESC
        LIMIT 1
    ");

    return [
        'total_kunjungan'     => $r1[0]['v'] ?? 0,
        'total_peminjaman'    => $r2[0]['v'] ?? 0,
        'total_anggota'       => $r3[0]['v'] ?? 0,
        'total_buku'          => $r4[0]['v'] ?? 0,
        'kunjungan_bulan_ini' => $r5[0]['v'] ?? 0,
        'peminjaman_aktif'    => $r6[0]['v'] ?? 0,
        'bulan_terakhir_data' => $r7[0]['v'] ?? 0,
        'tahun_terakhir_data' => $r8[0]['v'] ?? 0,
    ];
}

// ─── DAFTAR TAHUN ────────────────────────────────────────────

function getDaftarTahun(): array {
    $rows = supaQuery("
        SELECT DISTINCT w.tahun
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        ORDER BY w.tahun DESC
    ");
    return array_column($rows, 'tahun');
}

// ============================================================
//  OLAP OPERATIONS
// ============================================================

// ─── OLAP 1: DICE ────────────────────────────────────────────

function getDaftarRuang(): array {
    return supaQuery("
        SELECT DISTINCT r.nama_ruang
        FROM dim_lokasi_ruang r
        ORDER BY r.nama_ruang
    ");
}

function getDiceKunjungan(
    int    $tahun         = 0,
    int    $bulan         = 0,
    string $jenis_anggota = '',
    string $nama_ruang    = ''
): array {
    $conditions = [];

    if ($tahun > 0)
        $conditions[] = "w.tahun = $tahun";

    if ($bulan > 0)
        $conditions[] = "w.bulan = $bulan";

    if ($nama_ruang !== '')
        $conditions[] = "r.nama_ruang = '" . str_replace("'", "''", $nama_ruang) . "'";

    $where = count($conditions) > 0
        ? "WHERE " . implode(" AND ", $conditions)
        : "";

    // PENTING: fact_kunjungan TIDAK punya anggota_id
    // Filter jenis_anggota tidak bisa JOIN ke dim_anggota
    // Solusi: pakai kolom agregat sebagai proxy
    // Mahasiswa  → tampilkan jumlah_anggota saja
    // Selain itu → tampilkan total_kunjungan
    if ($jenis_anggota === 'Mahasiswa') {
        $colAnggota    = "SUM(k.jumlah_anggota)::int";
        $colNonAnggota = "0::int";
        $colTotal      = "SUM(k.jumlah_anggota)::int";
    } else {
        $colAnggota    = "SUM(k.jumlah_anggota)::int";
        $colNonAnggota = "SUM(k.jumlah_non_anggota)::int";
        $colTotal      = "SUM(k.total_kunjungan)::int";
    }

    return supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            r.nama_ruang,
            $colAnggota     AS anggota,
            $colNonAnggota  AS non_anggota,
            SUM(k.jumlah_rombongan)::int AS rombongan,
            $colTotal       AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w          ON k.waktu_id = w.waktu_id
        JOIN dim_lokasi_ruang r   ON k.ruang_id = r.ruang_id
        $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan, r.nama_ruang
        ORDER BY w.tahun, w.bulan, r.nama_ruang
    ");
}

// ─── OLAP 2: PIVOT / CUBE ────────────────────────────────────

function getPivotBulanLokasi(int $tahun = 0): array {
    $where = $tahun > 0 ? "AND w.tahun = $tahun" : "";
    return supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            r.nama_ruang,
            SUM(k.total_kunjungan)::int AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w        ON k.waktu_id = w.waktu_id
        JOIN dim_lokasi_ruang r ON k.ruang_id = r.ruang_id
        WHERE 1=1 $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan, r.nama_ruang
        ORDER BY w.tahun, w.bulan, r.nama_ruang
    ");
}

// ─── OLAP 3: ROLL UP ─────────────────────────────────────────

function getRollUpKunjungan(string $level = 'bulanan', int $tahun = 0): array {
    $level = in_array($level, ['harian', 'bulanan', 'tahunan']) ? $level : 'bulanan';
    $where = $tahun > 0 ? "WHERE w.tahun = $tahun" : "";

    if ($level === 'tahunan') {
        return supaQuery("
            SELECT
                w.tahun,
                NULL::int  AS bulan,
                NULL::text AS nama_bulan,
                NULL::text AS tanggal,
                SUM(k.jumlah_anggota)::int     AS anggota,
                SUM(k.jumlah_non_anggota)::int AS non_anggota,
                SUM(k.jumlah_rombongan)::int   AS rombongan,
                SUM(k.total_kunjungan)::int    AS total
            FROM fact_kunjungan k
            JOIN dim_waktu w ON k.waktu_id = w.waktu_id
            $where
            GROUP BY w.tahun
            ORDER BY w.tahun
        ");
    }

    if ($level === 'harian') {
        return supaQuery("
            SELECT
                w.tahun,
                w.bulan,
                w.nama_bulan,
                w.tanggal::text AS tanggal,
                SUM(k.jumlah_anggota)::int     AS anggota,
                SUM(k.jumlah_non_anggota)::int AS non_anggota,
                SUM(k.jumlah_rombongan)::int   AS rombongan,
                SUM(k.total_kunjungan)::int    AS total
            FROM fact_kunjungan k
            JOIN dim_waktu w ON k.waktu_id = w.waktu_id
            $where
            GROUP BY w.tahun, w.bulan, w.nama_bulan, w.tanggal
            ORDER BY w.tanggal
        ");
    }

    // Default: bulanan
    return supaQuery("
        SELECT
            w.tahun,
            w.bulan,
            w.nama_bulan,
            NULL::text AS tanggal,
            SUM(k.jumlah_anggota)::int     AS anggota,
            SUM(k.jumlah_non_anggota)::int AS non_anggota,
            SUM(k.jumlah_rombongan)::int   AS rombongan,
            SUM(k.total_kunjungan)::int    AS total
        FROM fact_kunjungan k
        JOIN dim_waktu w ON k.waktu_id = w.waktu_id
        $where
        GROUP BY w.tahun, w.bulan, w.nama_bulan
        ORDER BY w.tahun, w.bulan
    ");
}

// ============================================================
//  TIMELINE AKADEMIK — TAMBAHAN BARU
// ============================================================

function getTimelineAkademik(int $tahun = 0): array {
    $whereTahun = $tahun > 0 ? "AND w.tahun = $tahun" : "";

    // ── BAGIAN 1: Periode besar dari flag boolean ─────────────
    // Ambil tanggal_mulai dan tanggal_selesai tiap blok flag
    // menggunakan MIN/MAX tanggal per grup flag yang aktif.
    // Setiap flag diquery terpisah agar sederhana & aman.

    $result = [];

    // 1a. Perkuliahan Semester
    $rows = supaQuery("
        SELECT
            'Perkuliahan Semester'   AS nama_kegiatan,
            'perkuliahan'            AS tipe_event,
            MIN(w.tanggal)::text     AS tanggal_mulai,
            MAX(w.tanggal)::text     AS tanggal_selesai,
            COUNT(DISTINCT k.waktu_id)::int AS ada_data_kunjungan
        FROM dim_waktu w
        LEFT JOIN fact_kunjungan k ON k.waktu_id = w.waktu_id
        WHERE w.is_masa_perkuliahan = true
          AND w.is_masa_uts = false
          AND w.is_weekend = false
          $whereTahun
    ");
    if (!empty($rows[0]['tanggal_mulai'])) {
        $result[] = $rows[0];
    }

    // 1b. Pelaksanaan UTS
    $rows = supaQuery("
        SELECT
            'Pelaksanaan UTS'        AS nama_kegiatan,
            'uts'                    AS tipe_event,
            MIN(w.tanggal)::text     AS tanggal_mulai,
            MAX(w.tanggal)::text     AS tanggal_selesai,
            COUNT(DISTINCT k.waktu_id)::int AS ada_data_kunjungan
        FROM dim_waktu w
        LEFT JOIN fact_kunjungan k ON k.waktu_id = w.waktu_id
        WHERE w.is_masa_uts = true
          AND w.is_weekend = false
          $whereTahun
    ");
    if (!empty($rows[0]['tanggal_mulai'])) {
        $result[] = $rows[0];
    }

    // 1c. Pelaksanaan UAS
    $rows = supaQuery("
        SELECT
            'Pelaksanaan UAS'        AS nama_kegiatan,
            'uas'                    AS tipe_event,
            MIN(w.tanggal)::text     AS tanggal_mulai,
            MAX(w.tanggal)::text     AS tanggal_selesai,
            COUNT(DISTINCT k.waktu_id)::int AS ada_data_kunjungan
        FROM dim_waktu w
        LEFT JOIN fact_kunjungan k ON k.waktu_id = w.waktu_id
        WHERE w.is_masa_uas = true
          AND w.is_weekend = false
          $whereTahun
    ");
    if (!empty($rows[0]['tanggal_mulai'])) {
        $result[] = $rows[0];
    }

    // 1d. Liburan Akademik
    $rows = supaQuery("
        SELECT
            'Liburan Akademik'       AS nama_kegiatan,
            'liburan_akademik'       AS tipe_event,
            MIN(w.tanggal)::text     AS tanggal_mulai,
            MAX(w.tanggal)::text     AS tanggal_selesai,
            0::int                   AS ada_data_kunjungan
        FROM dim_waktu w
        WHERE w.is_masa_liburan_akademik = true
          AND w.is_weekend = false
          $whereTahun
    ");
    if (!empty($rows[0]['tanggal_mulai'])) {
        $result[] = $rows[0];
    }

    // ── BAGIAN 2: Kegiatan khusus dari kolom kegiatan_akademik ─
    // GROUP BY nama kegiatan, ambil MIN/MAX tanggal per kegiatan
    $rows = supaQuery("
        SELECT
            w.kegiatan_akademik          AS nama_kegiatan,
            'kegiatan_khusus'            AS tipe_event,
            MIN(w.tanggal)::text         AS tanggal_mulai,
            MAX(w.tanggal)::text         AS tanggal_selesai,
            COUNT(DISTINCT k.waktu_id)::int AS ada_data_kunjungan
        FROM dim_waktu w
        LEFT JOIN fact_kunjungan k ON k.waktu_id = w.waktu_id
        WHERE w.kegiatan_akademik IS NOT NULL
          AND w.kegiatan_akademik <> ''
          $whereTahun
        GROUP BY w.kegiatan_akademik
        ORDER BY MIN(w.tanggal)
    ");
    foreach ($rows as $r) {
        if (!empty($r['tanggal_mulai'])) {
            $result[] = $r;
        }
    }

    // ── BAGIAN 3: Libur nasional dari keterangan_libur ─────────
    // Hanya libur non-weekend, GROUP BY keterangan
    $rows = supaQuery("
        SELECT
            w.keterangan_libur           AS nama_kegiatan,
            'libur_nasional'             AS tipe_event,
            MIN(w.tanggal)::text         AS tanggal_mulai,
            MAX(w.tanggal)::text         AS tanggal_selesai,
            0::int                       AS ada_data_kunjungan
        FROM dim_waktu w
        WHERE w.is_hari_libur = true
          AND w.is_weekend = false
          AND w.keterangan_libur IS NOT NULL
          AND w.keterangan_libur <> ''
          AND w.keterangan_libur <> 'Hari Libur Akhir Pekan'
          $whereTahun
        GROUP BY w.keterangan_libur
        ORDER BY MIN(w.tanggal)
    ");
    foreach ($rows as $r) {
        if (!empty($r['tanggal_mulai'])) {
            $result[] = $r;
        }
    }

    // ── Urutkan semua hasil berdasarkan tanggal_mulai ──────────
    usort($result, function($a, $b) {
        return strcmp($a['tanggal_mulai'], $b['tanggal_mulai']);
    });

    return $result;
}