// ============================================================
//  DASHBOARD.JS — Load Overview Dashboard
// ============================================================

async function loadDashboard(tahun) {
    try {
        const s = await apiFetch('summary.php');
        document.getElementById('cards-summary').innerHTML = `
            <div class="card" style="--card-accent:linear-gradient(90deg,#1a6090,#2e7aaa)">
                <span class="card-icon">👣</span>
                <div class="card-value">${fmt(s.total_kunjungan)}</div>
                <div class="card-label">Total Kunjungan</div>
            </div>
            <div class="card" style="--card-accent:linear-gradient(90deg,#4caf82,#2e8a60)">
                <span class="card-icon">📖</span>
                <div class="card-value">${fmt(s.total_peminjaman)}</div>
                <div class="card-label">Total Peminjaman</div>
            </div>
            <div class="card" style="--card-accent:linear-gradient(90deg,#2e7aaa,#4a9eca)">
                <span class="card-icon">👥</span>
                <div class="card-value">${fmt(s.total_anggota)}</div>
                <div class="card-label">Total Anggota</div>
            </div>
            <div class="card" style="--card-accent:linear-gradient(90deg,#c8a84a,#e0c060)">
                <span class="card-icon">📚</span>
                <div class="card-value">${fmt(s.total_buku)}</div>
                <div class="card-label">Koleksi Buku</div>
            </div>
            <div class="card" style="--card-accent:linear-gradient(90deg,#4a9eca,#6db8e0)">
                <span class="card-icon">📅</span>
                <div class="card-value">${fmt(s.kunjungan_bulan_ini)}</div>
                <div class="card-label">Kunjungan Bulan Ini</div>
            </div>
            <div class="card" style="--card-accent:linear-gradient(90deg,#4caf82,#1a6090)">
                <span class="card-icon">⏳</span>
                <div class="card-value">${fmt(s.peminjaman_aktif)}</div>
                <div class="card-label">Peminjaman Aktif</div>
            </div>
        `;
    } catch(e) {
        document.getElementById('cards-summary').innerHTML =
            `<div class="loading">⚠️ Gagal memuat kartu: ${e.message}</div>`;
    }

    try {
        const d = await apiFetch('kunjungan_bulanan.php', { tahun });
        const multiTahun = d.some(x => x.tahun !== d[0]?.tahun);
        const labels = d.map(r => r.nama_bulan + (multiTahun ? ' ' + r.tahun : ''));
        makeChart('chart-kunjungan-overview', {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Total Kunjungan',
                    data: d.map(r => r.total),
                    borderColor: '#4a9eca',
                    backgroundColor: 'rgba(74,158,202,0.10)',
                    fill: true, tension: .4,
                    pointBackgroundColor: '#4a9eca',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                }]
            }
        });
        makeChart('chart-dist-overview', {
            type: 'doughnut',
            data: {
                labels: ['Anggota', 'Non-Anggota', 'Rombongan'],
                datasets: [{
                    data: [
                        d.reduce((s, r) => s + Number(r.anggota),     0),
                        d.reduce((s, r) => s + Number(r.non_anggota), 0),
                        d.reduce((s, r) => s + Number(r.rombongan),   0),
                    ],
                    backgroundColor: ['#4a9eca', '#4caf82', '#c8a84a'],
                    borderColor:     ['#4a9eca', '#4caf82', '#c8a84a'],
                    borderWidth: 2,
                    hoverOffset: 8,
                }]
            },
            options: { cutout: '65%' }
        });
    } catch(e) { console.error('chart kunjungan overview:', e); }

    try {
        const d = await apiFetch('peminjaman_bulanan.php', { tahun });
        const multiTahun = d.some(x => x.tahun !== d[0]?.tahun);
        const labels = d.map(r => r.nama_bulan + (multiTahun ? ' ' + r.tahun : ''));
        makeChart('chart-pinjam-overview', {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Total',     data: d.map(r => r.total_transaksi), backgroundColor: 'rgba(74,158,202,0.75)',  borderColor: '#4a9eca', borderWidth: 1, borderRadius: 6 },
                    { label: 'Terlambat', data: d.map(r => r.terlambat),       backgroundColor: 'rgba(224,120,120,0.75)', borderColor: '#e07878', borderWidth: 1, borderRadius: 6 },
                ]
            }
        });
    } catch(e) { console.error('chart pinjam overview:', e); }

    try {
        const d = await apiFetch('peak_day.php', { tahun });
        makeChart('chart-peakday-overview', {
            type: 'bar',
            data: {
                labels: d.map(r => r.nama_hari.trim()),
                datasets: [{ 
                    label: 'Rata-rata Kunjungan', 
                    data: d.map(r => r.rata_kunjungan),
                    backgroundColor: 'rgba(76,175,130,0.75)',
                    borderColor: '#4caf82',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            }
        });
    } catch(e) { console.error('peak day:', e); }
}