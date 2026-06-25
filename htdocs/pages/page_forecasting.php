<!-- ======= PAGE: FORECASTING ======= -->
<div class="page" id="page-forecasting">
    <div class="section-title">🔮 Forecasting Kunjungan</div>
    <div class="gold-line"></div>

    <!-- UPGRADE: teks metode diperbarui ke Seasonal Dummy Regression -->
    <div class="alert alert-purple">
        🔮 <div>
            <strong>Metode:</strong> Seasonal Dummy Regression — menangkap pola musiman bulanan
            (UTS, UAS, liburan semester) + tren pertumbuhan antar-tahun.
            Akurasi jauh lebih baik dari Linear Regression sederhana.
        </div>
    </div>

    <!-- BARIS 1: Chart historis + tabel prediksi (tetap sama) -->
    <div class="charts-grid col-2">
        <div class="chart-box">
            <h3>📈 Historis + Prediksi Kunjungan</h3>
            <canvas id="chart-forecast"></canvas>
        </div>
        <div class="chart-box">
            <!-- UPGRADE: judul diperbarui, tabel sekarang punya 5 kolom -->
            <h3>📋 Hasil Prediksi 3 Bulan ke Depan</h3>
            <div id="tabel-forecast">
                <div class="loading"><div class="spinner"></div> Menghitung...</div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: Akurasi model + chart peminjaman (tetap sama, konten diupgrade JS) -->
    <div class="charts-grid col-2" style="margin-top:0">
        <div class="chart-box">
            <!-- UPGRADE: sekarang tampilkan R², RMSE, MAE, nama metode -->
            <h3>📊 Akurasi Model (R² Score)</h3>
            <div id="info-akurasi" style="padding:20px 0;text-align:center">
                <div class="loading"><div class="spinner"></div> Menghitung...</div>
            </div>
        </div>
        <div class="chart-box">
            <h3>📈 Tren Peminjaman + Prediksi</h3>
            <canvas id="chart-forecast-pinjam"></canvas>
        </div>
    </div>

    <!-- BARIS 3: UPGRADE — Faktor Musiman per Bulan (section baru) -->
    <div class="charts-grid col-2" style="margin-top:0">
        <div class="chart-box">
            <h3>🌊 Faktor Musiman per Bulan</h3>
            <p style="font-size:12px;color:var(--text-muted);margin:0 0 12px 0">
                Nilai &gt; 1.0 = bulan di atas rata-rata &nbsp;|&nbsp;
                Nilai &lt; 1.0 = bulan di bawah rata-rata
            </p>
            <canvas id="chart-faktor-musiman" style="min-height:300px;"></canvas>
        </div>
        <div class="chart-box">
            <h3>📅 Pola Kunjungan per Periode Akademik</h3>
            <div id="tabel-pola-musiman" style="padding-top:8px">
                <div class="loading"><div class="spinner"></div> Menghitung...</div>
            </div>
        </div>
    </div>

</div>