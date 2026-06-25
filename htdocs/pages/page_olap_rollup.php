<!-- ======= PAGE: OLAP ROLL UP / DRILL DOWN ======= -->
<div class="page" id="page-olap_rollup">
    <div class="section-title">📉 Roll Up &amp; Drill Down</div>
    <div class="gold-line"></div>

    <div class="olap-info">
        📊 <strong>Roll Up</strong> mengagregasi data ke level yang lebih tinggi (harian → bulanan → tahunan).
        <strong>Drill Down</strong> memecah data ke granularitas lebih rinci.
        Pilih level dan filter tahun lalu klik <strong>Terapkan</strong>.
    </div>

    <div class="olap-filter-bar">
        <div class="fgroup">
            <label>Level Granularitas</label>
            <select class="filter-select" id="rollup-level">
                <option value="tahunan">📦 Tahunan (Roll Up)</option>
                <option value="bulanan" selected>📅 Bulanan</option>
                <option value="harian">📆 Harian (Drill Down)</option>
            </select>
        </div>
        <div class="fgroup">
            <label>Filter Tahun</label>
            <select class="filter-select" id="rollup-tahun">
                <option value="0">Semua Tahun</option>
            </select>
        </div>
        <button class="btn-refresh" onclick="loadOlapRollup()">↻ Terapkan</button>
    </div>

    <div class="chart-box" style="margin-bottom:20px">
        <h3>📈 Visualisasi Tren</h3>
        <canvas id="chart-rollup"></canvas>
    </div>

    <div class="chart-box">
        <h3>📋 Data Agregasi</h3>
        <div id="tabel-rollup" style="max-height:400px;overflow-y:auto">
            <div class="loading"><div class="spinner"></div> Memuat...</div>
        </div>
    </div>
</div>