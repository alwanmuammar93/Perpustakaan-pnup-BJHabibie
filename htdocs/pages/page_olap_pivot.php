<!-- ======= PAGE: OLAP PIVOT ======= -->
<div class="page" id="page-olap_pivot">
    <div class="section-title">🔀 Pivot / Cube — Bulan × Jenis Pengunjung</div>
    <div class="gold-line"></div>
    <div class="olap-info">
        🔀 <strong>Pivot</strong> menampilkan perpotongan dua dimensi sekaligus:
        <strong>Bulan</strong> (baris) × <strong>Jenis Pengunjung</strong> (kolom).
        Intensitas warna sel menunjukkan volume kunjungan (heatmap otomatis).
    </div>

    <div class="olap-filter-bar">
        <div class="fgroup">
            <label>Filter Tahun</label>
            <select class="filter-select" id="pivot-tahun">
                <option value="0">Semua Tahun</option>
            </select>
        </div>
        <button class="btn-refresh" onclick="loadOlapPivot()">↻ Terapkan</button>
    </div>

    <div class="chart-box" style="margin-bottom:20px">
        <h3>📊 Grouped Bar — Kunjungan per Jenis Pengunjung per Bulan</h3>
        <canvas id="chart-pivot-heatmap"></canvas>
    </div>

    <div class="table-box">
        <h3>🔢 Tabel Pivot Bulan × Jenis Pengunjung (dengan heatmap &amp; total)</h3>
        <div class="pivot-wrap" id="tabel-pivot">
            <div class="loading"><div class="spinner"></div> Memuat...</div>
        </div>
    </div>
</div>