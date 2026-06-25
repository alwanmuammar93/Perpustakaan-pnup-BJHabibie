// ============================================================
//  PAGES.JS — Load per Page: Kunjungan, Peminjaman, Anggota,
//             Kalender, Tabel Kunjungan, Tabel Peminjaman
// ============================================================

// ── PAGE: KUNJUNGAN ─────────────────────────────────────────
async function loadKunjungan(tahun) {
    try {
        const d = await apiFetch('kunjungan_bulanan.php', { tahun });
        const multiTahun = d.some(x => x.tahun !== d[0]?.tahun);
        const labels = d.map(r => r.nama_bulan + (multiTahun ? ' ' + r.tahun : ''));
        makeChart('chart-kunjungan-detail', {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Anggota',     data: d.map(r => r.anggota),     borderColor: COLORS.gold,  fill: false, tension: .4 },
                    { label: 'Non-Anggota', data: d.map(r => r.non_anggota), borderColor: COLORS.blue,  fill: false, tension: .4 },
                    { label: 'Rombongan',   data: d.map(r => r.rombongan),   borderColor: COLORS.green, fill: false, tension: .4 },
                ]
            }
        });
    } catch(e) { console.error(e); }

    try {
        const d = await apiFetch('peak_day.php', { tahun });
        makeChart('chart-peakday-detail', {
            type: 'radar',
            data: {
                labels: d.map(r => r.nama_hari.trim()),
                datasets: [{ label: 'Rata Kunjungan', data: d.map(r => r.rata_kunjungan),
                    borderColor: COLORS.gold, backgroundColor: 'rgba(201,168,76,.15)',
                    pointBackgroundColor: COLORS.gold }]
            },
            options: { scales: { r: {
                ticks: { color: '#8a8f9c' },
                grid:  { color: '#2a2f3a' },
                pointLabels: { color: '#e8e4dc' }
            } } }
        });
    } catch(e) { console.error(e); }

    try {
        const d = await apiFetch('kunjungan_lokasi.php', { tahun });
        makeChart('chart-lokasi-detail', {
            type: 'bar',
            data: {
                labels: d.map(r => r.nama_ruang),
                datasets: [{ label: 'Total Kunjungan', data: d.map(r => r.total),
                    backgroundColor: d.map((_, i) =>
                        [COLORS.gold, COLORS.blue, COLORS.green, COLORS.purple, COLORS.red][i % 5] + 'bb') }]
            },
            options: { indexAxis: 'y' }
        });
    } catch(e) { console.error(e); }

    try {
        const d = await apiFetch('kunjungan_kalender.php', { tahun });
        makeChart('chart-kalender-detail', {
            type: 'bar',
            data: {
                labels: d.map(r => r.kategori),
                datasets: [{ label: 'Rata-rata Kunjungan', data: d.map(r => r.rata_kunjungan),
                    backgroundColor: [COLORS.red, COLORS.gold, COLORS.purple, COLORS.blue, COLORS.green]
                        .map(c => c + 'cc') }]
            }
        });
    } catch(e) { console.error(e); }
}

// ── PAGE: PEMINJAMAN ────────────────────────────────────────
async function loadPeminjaman(tahun) {
    try {
        const d = await apiFetch('peminjaman_bulanan.php', { tahun });
        const multiTahun = d.some(x => x.tahun !== d[0]?.tahun);
        const labels = d.map(r => r.nama_bulan + (multiTahun ? ' ' + r.tahun : ''));
        makeChart('chart-pinjam-detail', {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Total Transaksi', data: d.map(r => r.total_transaksi),
                        borderColor: COLORS.blue, fill: true, backgroundColor: 'rgba(92,158,224,.1)', tension: .4 },
                    { label: 'Terlambat', data: d.map(r => r.terlambat),
                        borderColor: COLORS.red,  fill: true, backgroundColor: 'rgba(224,92,92,.1)',  tension: .4 },
                ]
            }
        });

        const aktif  = d.reduce((s, r) => s + (Number(r.total_transaksi) - Number(r.terlambat)), 0);
        const lambat = d.reduce((s, r) => s + Number(r.terlambat), 0);
        makeChart('chart-status-kembali', {
            type: 'doughnut',
            data: {
                labels: ['Selesai/Aktif', 'Terlambat'],
                datasets: [{ data: [aktif, lambat], backgroundColor: [COLORS.green, COLORS.red] }]
            },
            options: { cutout: '60%' }
        });
    } catch(e) { console.error('peminjaman charts:', e); }

    try {
        const b = await apiFetch('buku_terpopuler.php', { limit: 10, tahun });
        let html = '<table class="tbl"><thead><tr><th>#</th><th>Judul</th><th>Penerbit</th><th>Subjek / DDC</th><th>Dipinjam</th></tr></thead><tbody>';
        b.forEach((r, i) => {
            html += `<tr>
                <td>${i + 1}</td>
                <td>${r.judul}</td>
                <td>${r.penerbit || '-'}</td>
                <td><span class="badge badge-blue">${r.kode_ddc || '-'}</span> ${r.subjek || '-'}</td>
                <td><span class="badge badge-gold">${fmt(r.jumlah_pinjam)}×</span></td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-buku-populer').innerHTML = html;
    } catch(e) {
        document.getElementById('tabel-buku-populer').innerHTML =
            `<div class="loading">⚠️ ${e.message}</div>`;
    }
}

// ── PAGE: ANGGOTA ───────────────────────────────────────────
async function loadAnggota() {
    try {
        const d = await apiFetch('anggota.php', { tipe: 'distribusi' });
        let mahasiswa = 0, dosen = 0, total = 0;
        d.forEach(r => {
            total += Number(r.jumlah);
            if (r.jenis_anggota === 'Mahasiswa')   mahasiswa = Number(r.jumlah);
            if (r.jenis_anggota === 'Dosen/Staff') dosen     = Number(r.jumlah);
        });
        document.getElementById('val-mahasiswa').textContent     = fmt(mahasiswa);
        document.getElementById('val-dosen').textContent         = fmt(dosen);
        document.getElementById('val-total-anggota').textContent = fmt(total);

        makeChart('chart-anggota-dist', {
            type: 'doughnut',
            data: {
                labels: d.map(r => r.jenis_anggota),
                datasets: [{ data: d.map(r => r.jumlah),
                    backgroundColor: [COLORS.gold, COLORS.blue, COLORS.green].map(c => c + 'cc'),
                    borderWidth: 2, borderColor: '#1e2229' }]
            },
            options: { cutout: '60%' }
        });
    } catch(e) { console.error('distribusi anggota:', e); }

    try {
        const d = await apiFetch('anggota.php', { tipe: 'daftar', limit: 200 });
        let html = '<table class="tbl"><thead><tr><th>#</th><th>No. Anggota</th><th>Nama</th><th>Jenis</th></tr></thead><tbody>';
        d.forEach((r, i) => {
            const badge = r.jenis_anggota === 'Mahasiswa' ? 'badge-gold' : 'badge-blue';
            html += `<tr>
                <td>${i + 1}</td>
                <td><code style="font-size:11px">${r.no_anggota}</code></td>
                <td>${r.nama_anggota}</td>
                <td><span class="badge ${badge}">${r.jenis_anggota}</span></td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-anggota').innerHTML = html;
    } catch(e) {
        document.getElementById('tabel-anggota').innerHTML =
            `<div class="loading">⚠️ ${e.message}</div>`;
    }
}

// ── PAGE: KALENDER ──────────────────────────────────────────
async function loadKalender(tahun) {
    try {
        const d = await apiFetch('kunjungan_kalender.php', { tahun });
        makeChart('chart-kalender-full', {
            type: 'bar',
            data: {
                labels: d.map(r => r.kategori),
                datasets: [{
                    label: 'Rata-rata Kunjungan',
                    data: d.map(r => r.rata_kunjungan),
                    backgroundColor: [COLORS.red, COLORS.gold, COLORS.purple, COLORS.blue, COLORS.green]
                        .map(c => c + 'cc')
                }]
            }
        });

        const badgeMap = {
            'UTS': 'badge-red', 'UAS': 'badge-gold',
            'Weekend & Libur': 'badge-purple', 'Hari Libur': 'badge-blue',
            'Liburan Akademik': 'badge-green', 'Perkuliahan': 'badge-blue', 'Lainnya': 'badge-blue'
        };
        let html = '<table class="tbl"><thead><tr><th>Kategori</th><th>Jumlah Hari</th><th>Rata Kunjungan</th><th>Total</th></tr></thead><tbody>';
        d.forEach(r => {
            const badge = badgeMap[r.kategori] || 'badge-blue';
            html += `<tr>
                <td><span class="badge ${badge}">${r.kategori}</span></td>
                <td>${r.jumlah_hari}</td>
                <td>${fmt(r.rata_kunjungan)}</td>
                <td>${fmt(r.total_kunjungan)}</td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-kalender').innerHTML = html;
    } catch(e) {
        document.getElementById('tabel-kalender').innerHTML =
            `<div class="loading">⚠️ ${e.message}</div>`;
    }
}

// ── PAGE: TABEL KUNJUNGAN ───────────────────────────────────
async function loadTabelKunjungan(tahun) {
    try {
        const d = await apiFetch('kunjungan_bulanan.php', { tahun });
        let html = '<table class="tbl"><thead><tr><th>Tahun</th><th>Bulan</th><th>Anggota</th><th>Non-Anggota</th><th>Rombongan</th><th>Total</th></tr></thead><tbody>';
        d.forEach(r => {
            html += `<tr>
                <td>${r.tahun}</td><td>${r.nama_bulan}</td>
                <td>${fmt(r.anggota)}</td><td>${fmt(r.non_anggota)}</td>
                <td>${fmt(r.rombongan)}</td><td><strong>${fmt(r.total)}</strong></td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-kunjungan-raw').innerHTML = html;
    } catch(e) {
        document.getElementById('tabel-kunjungan-raw').innerHTML =
            `<div class="loading">⚠️ ${e.message}</div>`;
    }
}

// ── PAGE: TABEL PEMINJAMAN ──────────────────────────────────
async function loadTabelPeminjaman(tahun) {
    try {
        const d = await apiFetch('peminjaman_bulanan.php', { tahun });
        let html = '<table class="tbl"><thead><tr><th>Tahun</th><th>Bulan</th><th>Total Transaksi</th><th>Terlambat</th><th>Rata Hari Terlambat</th></tr></thead><tbody>';
        d.forEach(r => {
            html += `<tr>
                <td>${r.tahun}</td><td>${r.nama_bulan}</td>
                <td>${fmt(r.total_transaksi)}</td>
                <td><span class="badge badge-red">${fmt(r.terlambat)}</span></td>
                <td>${r.rata_terlambat ? Number(r.rata_terlambat).toFixed(1) + ' hari' : '-'}</td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-peminjaman-raw').innerHTML = html;
    } catch(e) {
        document.getElementById('tabel-peminjaman-raw').innerHTML =
            `<div class="loading">⚠️ ${e.message}</div>`;
    }
}