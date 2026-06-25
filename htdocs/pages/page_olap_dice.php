<!-- ======= PAGE: OLAP DICE ======= -->
<div class="page" id="page-olap_dice">
    <div class="section-title">🎲 Dice — Filter Multi-Dimensi</div>
    <div class="gold-line"></div>

    <div class="olap-info">
        🎲 <strong>Dice</strong> memotong kubus data dengan filter simultan pada beberapa dimensi:
        <strong>waktu</strong> (tahun/bulan), <strong>jenis anggota</strong>, dan <strong>lokasi ruang</strong>.
        Kombinasikan filter sesuai kebutuhan analisis, lalu klik <strong>Terapkan Filter</strong>.
    </div>

    <div class="olap-filter-bar">
        <div class="fgroup">
            <label>Tahun</label>
            <select class="filter-select" id="dice-tahun">
                <option value="0">Semua</option>
            </select>
        </div>
        <div class="fgroup">
            <label>Bulan</label>
            <select class="filter-select" id="dice-bulan">
                <option value="0">Semua</option>
                <option value="1">Januari</option><option value="2">Februari</option>
                <option value="3">Maret</option><option value="4">April</option>
                <option value="5">Mei</option><option value="6">Juni</option>
                <option value="7">Juli</option><option value="8">Agustus</option>
                <option value="9">September</option><option value="10">Oktober</option>
                <option value="11">November</option><option value="12">Desember</option>
            </select>
        </div>
        <div class="fgroup">
            <label>Jenis Anggota</label>
            <select class="filter-select" id="dice-jenis">
                <option value="">Semua</option>
                <option value="Mahasiswa">Mahasiswa</option>
                <option value="Dosen/Staff">Dosen/Staff</option>
                <option value="Lainnya">Lainnya</option>
            </select>
        </div>
        <div class="fgroup">
            <label>Lokasi Ruang</label>
            <select class="filter-select" id="dice-ruang">
                <option value="">Semua Ruang</option>
            </select>
        </div>
        <button class="btn-refresh" onclick="loadOlapDice()">🎲 Terapkan Filter</button>
    </div>

    <div id="dice-meta"></div>

    <div class="chart-box" style="margin-bottom:20px">
        <h3>📊 Hasil Dice — Visualisasi</h3>
        <canvas id="chart-dice"></canvas>
    </div>

    <div class="chart-box">
        <h3>📋 Hasil Dice — Data Detail</h3>
        <div id="tabel-dice" style="max-height:400px;overflow-y:auto">
            <div class="loading">Terapkan filter untuk melihat data.</div>
        </div>
    </div>
</div>