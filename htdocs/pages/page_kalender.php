<!-- ======= PAGE: KALENDER ======= -->
<div class="page" id="page-kalender">
    <div class="section-title">🗓️ Korelasi Kalender Akademik</div>
    <div class="gold-line"></div>

    <div class="alert alert-gold">
        ℹ️ <div><strong>Catatan:</strong> Data kunjungan tercatat pada periode <strong>9 Feb – 27 Apr 2026</strong>.
        Perpustakaan tidak mencatat kunjungan di hari libur &amp; weekend, sehingga hanya kategori
        <strong>Perkuliahan</strong> dan <strong>UTS</strong> yang memiliki data.
        Kategori lain (UAS, Liburan Akademik) belum tercakup dalam periode pencatatan.</div>
    </div>

    <div class="charts-grid col-2">
        <div class="chart-box">
            <h3>📊 Rata-rata Kunjungan per Kategori Hari</h3>
            <canvas id="chart-kalender-full"></canvas>
        </div>
        <div class="chart-box">
            <h3>📋 Detail Statistik</h3>
            <div id="tabel-kalender">
                <div class="loading"><div class="spinner"></div> Memuat...</div>
            </div>
        </div>
    </div>

    <div class="chart-box" style="margin-top:20px">
        <h3>📅 Timeline Event Akademik Semester Genap 2025/2026</h3>
        <div style="padding:8px 0;overflow-x:auto">
            <table class="tbl">
                <thead>
                    <tr><th>Kegiatan</th><th>Mulai</th><th>Selesai</th><th>Status Data</th></tr>
                </thead>
                <tbody>
                    <tr><td>Perkuliahan Semester Genap</td><td>9 Feb 2026</td><td>12 Jun 2026</td><td><span class="badge badge-green">✅ Ada data kunjungan</span></td></tr>
                    <tr><td>Audit Mutu Internal</td><td>16 Feb 2026</td><td>27 Feb 2026</td><td><span class="badge badge-green">✅ Tercakup dalam Perkuliahan</span></td></tr>
                    <tr><td>Libur Idul Fitri &amp; Cuti Bersama</td><td>16 Mar 2026</td><td>22 Mar 2026</td><td><span class="badge badge-red">❌ Perpustakaan tutup</span></td></tr>
                    <tr><td>Pelaksanaan UTS</td><td>6 Apr 2026</td><td>10 Apr 2026</td><td><span class="badge badge-green">✅ Ada data kunjungan</span></td></tr>
                    <tr><td>Pekan Ilmiah &amp; Olahraga 2026</td><td>13 Apr 2026</td><td>18 Apr 2026</td><td><span class="badge badge-gold">⚠️ Tercakup, data terbatas</span></td></tr>
                    <tr><td>Pelaksanaan UAS</td><td>8 Jun 2026</td><td>19 Jun 2026</td><td><span class="badge badge-red">❌ Belum ada data kunjungan</span></td></tr>
                    <tr><td>Liburan Akademik / Kompensasi</td><td>22 Jun 2026</td><td>17 Agt 2026</td><td><span class="badge badge-red">❌ Belum ada data kunjungan</span></td></tr>
                    <tr><td>PKKMB 2026</td><td>10 Agt 2026</td><td>15 Agt 2026</td><td><span class="badge badge-red">❌ Belum ada data kunjungan</span></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>