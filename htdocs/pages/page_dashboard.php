<!-- ======= PAGE: OVERVIEW ======= -->
<div class="page active" id="page-dashboard">

    <!-- Header Section -->
    <div class="section-title">
        🎓 Overview Dashboard
    </div>
    <div class="gold-line"></div>

    <!-- KPI Cards -->
    <div class="cards-grid" id="cards-summary">
        <div class="loading"><div class="spinner"></div> Memuat data...</div>
    </div>

    <!-- Charts Row 1: Tren Kunjungan (besar) + Distribusi (kecil) -->
    <div class="charts-grid col-3">
        <div class="chart-box chart-box--blue">
            <h3>📈 Tren Kunjungan Bulanan</h3>
            <canvas id="chart-kunjungan-overview"></canvas>
        </div>
        <div class="chart-box chart-box--teal">
            <h3>🥧 Distribusi Kunjungan</h3>
            <canvas id="chart-dist-overview"></canvas>
        </div>
    </div>

    <!-- Charts Row 2: Peminjaman + Kunjungan per Hari -->
    <div class="charts-grid col-2">
        <div class="chart-box chart-box--navy">
            <h3>📖 Peminjaman Bulanan</h3>
            <canvas id="chart-pinjam-overview"></canvas>
        </div>
        <div class="chart-box chart-box--green">
            <h3>📅 Kunjungan per Hari</h3>
            <canvas id="chart-peakday-overview"></canvas>
        </div>
    </div>

</div>

<style>
/* ============================================================
   PAGE DASHBOARD — Overrides & Enhancements
   Tema: Academic Institutional · Navy · Blue · Green · Gold
   ============================================================ */

/* ── Section title dashboard ── */
#page-dashboard .section-title {
    font-size: 22px;
    background: linear-gradient(135deg, #4a9eca, #4caf82);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* ── Cards Grid animasi masuk ── */
#cards-summary {
    animation: fadeSlideUp .5s ease both;
}

@keyframes fadeSlideUp {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Card accent per posisi — palet akademik ── */
#cards-summary .card:nth-child(1) { --card-accent: linear-gradient(90deg, #1a6090, #2e7aaa); }
#cards-summary .card:nth-child(2) { --card-accent: linear-gradient(90deg, #4caf82, #2e8a60); }
#cards-summary .card:nth-child(3) { --card-accent: linear-gradient(90deg, #2e7aaa, #4a9eca); }
#cards-summary .card:nth-child(4) { --card-accent: linear-gradient(90deg, #c8a84a, #e0c060); }
#cards-summary .card:nth-child(5) { --card-accent: linear-gradient(90deg, #4a9eca, #6db8e0); }
#cards-summary .card:nth-child(6) { --card-accent: linear-gradient(90deg, #4caf82, #1a6090); }

/* Stagger animasi masuk per card */
#cards-summary .card:nth-child(1) { animation: fadeSlideUp .4s .05s ease both; }
#cards-summary .card:nth-child(2) { animation: fadeSlideUp .4s .10s ease both; }
#cards-summary .card:nth-child(3) { animation: fadeSlideUp .4s .15s ease both; }
#cards-summary .card:nth-child(4) { animation: fadeSlideUp .4s .20s ease both; }
#cards-summary .card:nth-child(5) { animation: fadeSlideUp .4s .25s ease both; }
#cards-summary .card:nth-child(6) { animation: fadeSlideUp .4s .30s ease both; }

/* ── Chart box variants — palet akademik ── */
.chart-box {
    position: relative;
    overflow: hidden;
}

/* Line chart kunjungan — biru utama */
.chart-box--blue {
    border-top: 2px solid rgba(74,158,202,.4);
}

.chart-box--blue::after {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 120px;
    height: 120px;
    background: radial-gradient(circle at top right,
        rgba(74,158,202,0.07) 0%,
        transparent 70%);
    pointer-events: none;
    border-radius: 0 var(--radius) 0 0;
}

/* Donut distribusi — teal/biru muda */
.chart-box--teal {
    border-top: 2px solid rgba(76,175,130,.4);
}

.chart-box--teal::after {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle at top right,
        rgba(76,175,130,0.07) 0%,
        transparent 70%);
    pointer-events: none;
    border-radius: 0 var(--radius) 0 0;
}

/* Bar peminjaman — navy */
.chart-box--navy {
    border-top: 2px solid rgba(26,96,144,.5);
}

.chart-box--navy::after {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle at top right,
        rgba(26,96,144,0.08) 0%,
        transparent 70%);
    pointer-events: none;
    border-radius: 0 var(--radius) 0 0;
}

/* Bar peak day — hijau */
.chart-box--green {
    border-top: 2px solid rgba(76,175,130,.4);
}

.chart-box--green::after {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle at top right,
        rgba(76,175,130,0.07) 0%,
        transparent 70%);
    pointer-events: none;
    border-radius: 0 var(--radius) 0 0;
}

/* ── Charts animasi masuk ── */
.charts-grid .chart-box:nth-child(1) { animation: fadeSlideUp .5s .15s ease both; }
.charts-grid .chart-box:nth-child(2) { animation: fadeSlideUp .5s .25s ease both; }
</style>