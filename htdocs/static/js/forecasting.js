// ============================================================
//  FORECASTING.JS — Seasonal Dummy Regression & Prediksi Kunjungan
//  UPGRADE: kalkulasi pindah ke api/forecasting.php (server-side)
//           JS hanya fetch hasil jadi lalu render
// ============================================================

// Konstanta global — tetap dipakai untuk chart peminjaman (client-side)
const BULAN_NAMA = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];

// Tetap dipertahankan — masih dipakai untuk prediksi peminjaman (client-side)
function linearRegression(x, y) {
    const n     = x.length;
    const sumX  = x.reduce((a, b) => a + b, 0);
    const sumY  = y.reduce((a, b) => a + b, 0);
    const sumXY = x.reduce((a, v, i) => a + v * y[i], 0);
    const sumX2 = x.reduce((a, v) => a + v * v, 0);
    const denom = n * sumX2 - sumX * sumX;
    const slope     = denom !== 0 ? (n * sumXY - sumX * sumY) / denom : 0;
    const intercept = (sumY - slope * sumX) / n;
    const yHat      = x.map(v => slope * v + intercept);
    const yMean     = sumY / n;
    const ssTot     = y.reduce((a, v) => a + (v - yMean) ** 2, 0);
    const ssRes     = y.reduce((a, v, i) => a + (v - yHat[i]) ** 2, 0);
    const r2        = ssTot === 0 ? 1 : 1 - ssRes / ssTot;
    return { slope, intercept, r2, yHat };
}

// Helper label bulan — tetap dipakai di chart peminjaman
function bulanLabel(bulan, tahun) {
    return BULAN_NAMA[Number(bulan) - 1] + ' ' + tahun;
}

async function loadForecasting() {
    document.getElementById('tabel-forecast').innerHTML =
        '<div class="loading"><div class="spinner"></div> Menghitung...</div>';
    document.getElementById('info-akurasi').innerHTML =
        '<div class="loading"><div class="spinner"></div> Menghitung...</div>';

    // ── UPGRADE: fetch dari api/forecasting.php (seasonal dummy regression) ──
    let hasil = null;
    try {
        const r = await fetch('api/forecasting.php?bulan=3');
        hasil   = await r.json();
    } catch(e) {
        const msg = `<div class="loading">&#9888;&#65039; Gagal ambil data forecasting: ${e.message}</div>`;
        document.getElementById('tabel-forecast').innerHTML     = msg;
        document.getElementById('info-akurasi').innerHTML       = msg;
        document.getElementById('tabel-pola-musiman').innerHTML = msg;
        return;
    }

    // Tangani error dari API (misal data kurang dari 13 bulan)
    if (!hasil || hasil.error) {
        const msg = `<div class="loading">&#9888;&#65039; ${hasil?.error || 'Response tidak valid'}</div>`;
        document.getElementById('tabel-forecast').innerHTML     = msg;
        document.getElementById('info-akurasi').innerHTML       = msg;
        document.getElementById('tabel-pola-musiman').innerHTML = msg;
        return;
    }

    const { historis, prediksi, model } = hasil;

    // ── CHART: Historis + Fitted + Prediksi ──
    const nH = historis.length;
    const nP = prediksi.length;
    const allLabels = [
        ...historis.map(h => h.label),
        ...prediksi.map(p => p.label)
    ];

    makeChart('chart-forecast', {
        type: 'line',
        data: {
            labels: allLabels,
            datasets: [
                {
                    label: 'Data Historis',
                    data: [...historis.map(h => h.aktual), ...Array(nP).fill(null)],
                    borderColor: COLORS.gold,
                    backgroundColor: 'rgba(201,168,76,.12)',
                    fill: true, tension: .4,
                    pointBackgroundColor: COLORS.gold,
                    spanGaps: false
                },
                {
                    label: 'Model Fitted (Musiman)',
                    data: [...historis.map(h => h.fitted), ...Array(nP).fill(null)],
                    borderColor: COLORS.green,
                    borderDash: [5, 4],
                    fill: false, tension: .3,
                    pointRadius: 0, borderWidth: 1.5
                },
                {
                    label: 'Prediksi',
                    data: [...Array(nH).fill(null), ...prediksi.map(p => p.nilai)],
                    borderColor: COLORS.purple,
                    backgroundColor: 'rgba(155,127,232,.15)',
                    fill: true, tension: .3,
                    pointBackgroundColor: COLORS.purple,
                    pointRadius: 6,
                    borderDash: [4, 3]
                },
            ]
        }
    });

    // ── TABEL PREDIKSI: kolom Interval & Pola Semester ──
    let tblHtml = `<table class="tbl"><thead><tr>
        <th>Bulan</th>
        <th>Prediksi</th>
        <th>Interval</th>
        <th>Pola Semester</th>
        <th>Perubahan</th>
    </tr></thead><tbody>`;

    prediksi.forEach((p, i) => {
        const prev  = i === 0
            ? historis[historis.length - 1].aktual
            : prediksi[i - 1].nilai;
        const diff  = p.nilai - prev;
        const arrow = diff >= 0
            ? `<span style="color:${COLORS.green}">&#9650; +${fmt(diff)}</span>`
            : `<span style="color:${COLORS.red}">&#9660; ${fmt(Math.abs(diff))}</span>`;

        tblHtml += `<tr>
            <td><strong>${p.label}</strong></td>
            <td><span class="badge badge-gold">${fmt(p.nilai)}</span></td>
            <td style="font-size:11px;color:var(--text-muted)">
                ${fmt(p.interval_bawah)} &ndash; ${fmt(p.interval_atas)}
            </td>
            <td style="font-size:11px;color:var(--text-muted)">${p.pola}</td>
            <td>${arrow}</td>
        </tr>`;
    });
    tblHtml += '</tbody></table>';
    document.getElementById('tabel-forecast').innerHTML = tblHtml;

    // ── INFO AKURASI: R², RMSE, MAE, nama metode ──
    const r2      = model.r2;
    const r2Pct   = model.r2_persen.toFixed(1);
    const r2Color = r2 >= 0.8 ? COLORS.green : r2 >= 0.5 ? COLORS.gold : COLORS.red;
    const r2Label = r2 >= 0.8 ? '&#10003; Model Baik' : r2 >= 0.5 ? '&#9888; Cukup Baik' : '&#10007; Model Lemah';

    document.getElementById('info-akurasi').innerHTML = `
        <div style="font-size:52px;font-family:var(--font-head);color:${r2Color};margin-bottom:8px;line-height:1">${r2Pct}%</div>
        <div style="color:${r2Color};font-weight:600;font-size:15px;margin-bottom:16px">${r2Label}</div>
        <div style="font-size:12px;color:var(--text-muted);max-width:320px;margin:0 auto;line-height:2;text-align:left;display:inline-block">
            <span style="color:var(--text)">Metode</span> = <strong style="color:var(--text)">Seasonal Dummy Regression</strong><br>
            <span style="color:var(--text)">R&#178;</span> = <strong style="color:${r2Color}">${model.r2.toFixed(4)}</strong><br>
            <span style="color:var(--text)">RMSE</span> = <strong>${fmt(model.rmse)}</strong> kunjungan<br>
            <span style="color:var(--text)">MAE</span> = <strong>${fmt(model.mae)}</strong> kunjungan<br>
            <span style="color:var(--text)">Data historis</span> = <strong>${model.n_data}</strong> bulan
        </div>`;

    // ── CHART FAKTOR MUSIMAN ──
    if (model.faktor_musiman) {
        const fLabels = Object.keys(model.faktor_musiman);
        const fValues = Object.values(model.faktor_musiman);
        const fMax    = Math.max(...fValues);

        destroyChart('chart-faktor-musiman');
        const ctxF = document.getElementById('chart-faktor-musiman');
        if (ctxF) {
            charts['chart-faktor-musiman'] = new Chart(ctxF, {
                type: 'bar',
                data: {
                    labels: fLabels,
                    datasets: [{
                        label: 'Faktor Musiman',
                        data: fValues,
                        backgroundColor: fValues.map(v =>
                            v >= 1.2 ? COLORS.green + 'cc' :
                            v >= 0.8 ? COLORS.gold  + 'cc' :
                                       COLORS.red   + 'cc'
                        ),
                        borderColor: fValues.map(v =>
                            v >= 1.2 ? COLORS.green :
                            v >= 0.8 ? COLORS.gold  :
                                       COLORS.red
                        ),
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // ← DIUBAH
                    plugins: {
                        legend: {
                            labels: { color: '#e8e4dc', font: { family: 'DM Sans', size: 12 } }
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => ` Faktor: ${ctx.raw.toFixed(2)} (${ctx.raw >= 1 ? '+' : ''}${((ctx.raw - 1) * 100).toFixed(0)}% vs rata-rata)`
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: '#8a8f9c', font: { size: 11 } },
                            grid:  { color: '#2a2f3a' }
                        },
                        y: {
                            min: 0,
                            max: Math.ceil((fMax + 0.2) * 10) / 10,
                            ticks: {
                                color: '#8a8f9c',
                                font:  { size: 11 },
                                stepSize: 0.2,
                            },
                            grid: { color: '#2a2f3a' }
                        }
                    }
                }
            });
        }
    }

    // ── TABEL POLA MUSIMAN ──
    if (model.faktor_musiman) {
        const POLA_MAP = {
            'Jan': 'Akhir sem. ganjil / UAS',
            'Feb': 'Awal sem. genap',
            'Mar': 'Awal sem. genap',
            'Apr': 'Semester genap aktif',
            'Mei': 'Semester genap aktif',
            'Jun': 'Semester genap aktif',
            'Jul': 'Libur semester',
            'Agt': 'Libur semester',
            'Sep': 'Awal sem. ganjil',
            'Okt': 'Awal sem. ganjil',
            'Nov': 'Semester ganjil aktif',
            'Des': 'Semester ganjil aktif',
        };
        let polaTbl = `<table class="tbl"><thead><tr>
            <th>Bulan</th><th>Faktor</th><th>Kategori</th><th>Periode Akademik</th>
        </tr></thead><tbody>`;

        Object.entries(model.faktor_musiman).forEach(([bln, faktor]) => {
            const kat = faktor >= 1.2
                ? `<span class="badge badge-green">Tinggi</span>`
                : faktor >= 0.8
                ? `<span class="badge badge-gold">Normal</span>`
                : `<span class="badge badge-red">Rendah</span>`;
            polaTbl += `<tr>
                <td><strong>${bln}</strong></td>
                <td>${faktor.toFixed(2)}</td>
                <td>${kat}</td>
                <td style="font-size:11px;color:var(--text-muted)">${POLA_MAP[bln] || '-'}</td>
            </tr>`;
        });
        polaTbl += '</tbody></table>';
        document.getElementById('tabel-pola-musiman').innerHTML = polaTbl;
    }

    // ── CHART PEMINJAMAN: tetap client-side ──
    try {
        const dp = await apiFetch('peminjaman_bulanan.php', {});
        if (dp && dp.length >= 2) {
            const np = dp.length;
            const xP = dp.map((_, i) => i + 1);
            const yP = dp.map(r => Number(r.total_transaksi));
            const { slope: sP, intercept: iP } = linearRegression(xP, yP);

            const predP = prediksi.map((p, i) => ({
                label: p.label,
                nilai: Math.max(0, Math.round(sP * (np + i + 1) + iP)),
            }));

            // Deduplikasi label peminjaman
            const labelMap = new Map();
            dp.forEach(r => {
                const key = bulanLabel(r.bulan, r.tahun);
                const val = Number(r.total_transaksi);
                labelMap.set(key, (labelMap.get(key) || 0) + val);
            });
            const dedupLabels = Array.from(labelMap.keys());
            const dedupValues = Array.from(labelMap.values());

            makeChart('chart-forecast-pinjam', {
                type: 'line',
                data: {
                    labels: [...dedupLabels, ...predP.map(p => p.label)],
                    datasets: [
                        {
                            label: 'Historis Peminjaman',
                            data: [...dedupValues, null, null, null],
                            borderColor: COLORS.blue,
                            backgroundColor: 'rgba(92,158,224,.1)',
                            fill: true, tension: .4,
                            pointBackgroundColor: COLORS.blue,
                            spanGaps: false
                        },
                        {
                            label: 'Prediksi Peminjaman',
                            data: [...Array(dedupLabels.length).fill(null), ...predP.map(p => p.nilai)],
                            borderColor: COLORS.purple,
                            borderDash: [4, 3],
                            backgroundColor: 'rgba(155,127,232,.1)',
                            fill: true, tension: .3,
                            pointBackgroundColor: COLORS.purple,
                            pointRadius: 5
                        }
                    ]
                }
            });
        }
    } catch(e) { console.error('forecast peminjaman:', e); }
}