<!-- ======= PAGE: ANGGOTA ======= -->
<div class="page" id="page-anggota">
    <div class="section-title">👥 Analisis Keanggotaan</div>
    <div class="gold-line"></div>

    <div class="cards-grid" style="margin-bottom:20px">
        <div class="card" style="--card-accent:#c9a84c">
            <span class="card-icon">🎓</span>
            <div class="card-value" id="val-mahasiswa">-</div>
            <div class="card-label">Mahasiswa</div>
        </div>
        <div class="card" style="--card-accent:#5c9ee0">
            <span class="card-icon">👨‍🏫</span>
            <div class="card-value" id="val-dosen">-</div>
            <div class="card-label">Dosen / Staff</div>
        </div>
        <div class="card" style="--card-accent:#4caf82">
            <span class="card-icon">👥</span>
            <div class="card-value" id="val-total-anggota">-</div>
            <div class="card-label">Total Anggota</div>
        </div>
    </div>

    <div class="charts-grid col-2">
        <div class="chart-box">
            <h3>🥧 Distribusi Jenis Anggota</h3>
            <canvas id="chart-anggota-dist"></canvas>
        </div>
        <div class="chart-box">
            <h3>📋 Daftar Anggota Terdaftar</h3>
            <div id="tabel-anggota" style="max-height:260px;overflow-y:auto">
                <div class="loading"><div class="spinner"></div> Memuat...</div>
            </div>
        </div>
    </div>
</div>