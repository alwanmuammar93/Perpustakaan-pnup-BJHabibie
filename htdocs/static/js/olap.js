// ============================================================
//  OLAP.JS — Roll Up, Pivot, Dice & Dropdown Init
// ============================================================

// ── INIT DROPDOWNS ──────────────────────────────────────────
async function initOlapDropdowns() {
    let tahunList = [];
    try {
        const r    = await fetch('api/daftar_tahun.php');
        const json = await r.json();
        tahunList  = Array.isArray(json.data) ? json.data : [];
    } catch(e) {
        document.querySelectorAll('#filter-tahun option').forEach(opt => {
            if (opt.value !== '0') tahunList.push(opt.value);
        });
    }

    ['rollup-tahun', 'pivot-tahun', 'dice-tahun'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        tahunList.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t; opt.textContent = t;
            el.appendChild(opt);
        });
    });
}

async function initDiceRuang() {
    try {
        const r    = await fetch('api/olap_dice.php?mode=list_ruang');
        const json = await r.json();
        const el   = document.getElementById('dice-ruang');
        if (!el) return;
        (json.data || []).forEach(row => {
            const opt = document.createElement('option');
            opt.value = row.nama_ruang; opt.textContent = row.nama_ruang;
            el.appendChild(opt);
        });
    } catch(e) { console.error('list_ruang:', e); }
}

// ── OLAP 1: ROLL UP / DRILL DOWN ────────────────────────────
async function loadOlapRollup() {
    const elLevel = document.getElementById('rollup-level');
    const elTahun = document.getElementById('rollup-tahun');
    const level   = elLevel ? elLevel.value : 'bulanan';
    const tahun   = elTahun ? elTahun.value : '0';

    document.getElementById('tabel-rollup').innerHTML =
        '<div class="loading"><div class="spinner"></div> Memuat...</div>';
    destroyChart('chart-rollup');

    try {
        const r    = await fetch(`api/olap_rollup.php?level=${level}&tahun=${tahun}`);
        const json = await r.json();
        if (json.status !== 'success') throw new Error(json.message);
        const d = json.data;

        if (!d.length) {
            document.getElementById('tabel-rollup').innerHTML =
                '<div class="loading">Tidak ada data untuk filter ini.</div>';
            return;
        }

        const labels = d.map(row => {
            if (level === 'tahunan') return String(row.tahun);
            if (level === 'harian')  return row.tanggal ? row.tanggal.slice(5) : '-';
            return (row.nama_bulan || '') + ' ' + (row.tahun || '');
        });

        makeChart('chart-rollup', {
            type: level === 'harian' ? 'line' : 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Total', data: d.map(r => r.total),
                        backgroundColor: COLORS.gold + 'bb', borderColor: COLORS.gold,
                        fill: level === 'harian', tension: .4 },
                    { label: 'Anggota', data: d.map(r => r.anggota),
                        backgroundColor: COLORS.blue + '88', borderColor: COLORS.blue,
                        fill: false, tension: .4 },
                    { label: 'Non-Anggota', data: d.map(r => r.non_anggota),
                        backgroundColor: COLORS.green + '88', borderColor: COLORS.green,
                        fill: false, tension: .4 },
                ]
            }
        });

        let html = '';
        if (level === 'tahunan') {
            html = '<table class="tbl"><thead><tr><th>Tahun</th><th>Anggota</th><th>Non-Anggota</th><th>Rombongan</th><th>Total</th></tr></thead><tbody>';
            d.forEach(row => {
                html += `<tr><td>${row.tahun}</td><td>${fmt(row.anggota)}</td>
                    <td>${fmt(row.non_anggota)}</td><td>${fmt(row.rombongan)}</td>
                    <td><strong>${fmt(row.total)}</strong></td></tr>`;
            });
        } else if (level === 'harian') {
            html = '<table class="tbl"><thead><tr><th>Tanggal</th><th>Anggota</th><th>Non-Anggota</th><th>Rombongan</th><th>Total</th></tr></thead><tbody>';
            d.forEach(row => {
                html += `<tr><td>${row.tanggal || '-'}</td><td>${fmt(row.anggota)}</td>
                    <td>${fmt(row.non_anggota)}</td><td>${fmt(row.rombongan)}</td>
                    <td><strong>${fmt(row.total)}</strong></td></tr>`;
            });
        } else {
            html = '<table class="tbl"><thead><tr><th>Tahun</th><th>Bulan</th><th>Anggota</th><th>Non-Anggota</th><th>Rombongan</th><th>Total</th></tr></thead><tbody>';
            d.forEach(row => {
                html += `<tr><td>${row.tahun}</td><td>${row.nama_bulan}</td>
                    <td>${fmt(row.anggota)}</td><td>${fmt(row.non_anggota)}</td>
                    <td>${fmt(row.rombongan)}</td><td><strong>${fmt(row.total)}</strong></td></tr>`;
            });
        }
        html += '</tbody></table>';
        document.getElementById('tabel-rollup').innerHTML = html;

    } catch(e) {
        document.getElementById('tabel-rollup').innerHTML =
            `<div class="loading">&#9888;&#65039; ${e.message}</div>`;
    }
}

// ── OLAP 2: PIVOT / CUBE ─────────────────────────────────────
// FIX: cols tidak dikembalikan API — gunakan hardcoded sesuai struktur matrix
async function loadOlapPivot() {
    const elTahun = document.getElementById('pivot-tahun');
    const tahun   = elTahun ? elTahun.value : '0';

    const elTabel = document.getElementById('tabel-pivot');
    if (!elTabel) return;

    elTabel.innerHTML =
        '<div class="loading"><div class="spinner"></div> Memuat...</div>';
    destroyChart('chart-pivot-heatmap');

    try {
        const r    = await fetch(`api/olap_pivot.php?tahun=${tahun}`);
        const json = await r.json();
        if (json.status !== 'success') throw new Error(json.message);

        const rows   = json.data.rows;
        const matrix = json.data.matrix;
        const totals = json.data.totals;

        // FIX: cols hardcoded — API hanya return rows/matrix/totals
        const cols = ['Anggota', 'Non-Anggota', 'Rombongan'];

        if (!rows || !rows.length) {
            elTabel.innerHTML =
                '<div class="loading">Tidak ada data untuk filter ini.</div>';
            return;
        }

        // ── Grouped Bar Chart ──
        makeChart('chart-pivot-heatmap', {
            type: 'bar',
            data: {
                labels: rows,
                datasets: [
                    {
                        label: 'Anggota',
                        data: matrix.map(row => row[0]),
                        backgroundColor: COLORS.gold + 'cc',
                        borderColor: COLORS.gold,
                        borderWidth: 1
                    },
                    {
                        label: 'Non-Anggota',
                        data: matrix.map(row => row[1]),
                        backgroundColor: COLORS.blue + 'cc',
                        borderColor: COLORS.blue,
                        borderWidth: 1
                    },
                    {
                        label: 'Rombongan',
                        data: matrix.map(row => row[2]),
                        backgroundColor: COLORS.green + 'cc',
                        borderColor: COLORS.green,
                        borderWidth: 1
                    }
                ]
            },
            options: {
                plugins: { legend: { position: 'top' } }
            }
        });

        // ── Heatmap helper ──
        const allVals = matrix.flat().filter(v => v > 0);
        const maxVal  = allVals.length ? Math.max(...allVals) : 1;

        const heatColors = [
            'rgba(201,168,76,',
            'rgba(59,130,246,',
            'rgba(34,197,94,'
        ];
        const heatBg = (val, ci) => {
            if (!val) return '';
            const alpha = (0.08 + (val / maxVal) * 0.55).toFixed(2);
            return `background:${heatColors[ci]}${alpha});`;
        };

        // ── Tabel Pivot ──
        let html = '<table class="pivot-tbl"><thead><tr><th>Bulan</th>';
        cols.forEach(c => { html += `<th>${c}</th>`; });
        html += '<th>Total</th></tr></thead><tbody>';

        rows.forEach((row, ri) => {
            html += `<tr><td class="rl">${row}</td>`;
            matrix[ri].forEach((val, ci) => {
                html += `<td style="${heatBg(val, ci)}">${val ? fmt(val) : '&mdash;'}</td>`;
            });
            html += `<td class="tr">${fmt(totals.per_baris[ri])}</td></tr>`;
        });

        html += '<tr><td class="rl tr">Total</td>';
        totals.per_kolom.forEach(v => { html += `<td class="tr">${fmt(v)}</td>`; });
        html += `<td class="gt">${fmt(totals.grand)}</td></tr>`;
        html += '</tbody></table>';

        elTabel.innerHTML = html;

    } catch(e) {
        if (elTabel) elTabel.innerHTML =
            `<div class="loading">&#9888;&#65039; ${e.message}</div>`;
    }
}

// ── OLAP 3: DICE ─────────────────────────────────────────────
async function loadOlapDice() {
    const elTahun = document.getElementById('dice-tahun');
    const elBulan = document.getElementById('dice-bulan');
    const elJenis = document.getElementById('dice-jenis');
    const elRuang = document.getElementById('dice-ruang');
    const tahun   = elTahun ? elTahun.value : '0';
    const bulan   = elBulan ? elBulan.value : '0';
    const jenis   = elJenis ? elJenis.value : '';
    const ruang   = elRuang ? elRuang.value : '';

    document.getElementById('tabel-dice').innerHTML =
        '<div class="loading"><div class="spinner"></div> Memuat...</div>';
    document.getElementById('dice-meta').innerHTML = '';
    destroyChart('chart-dice');

    try {
        const params = new URLSearchParams({ tahun, bulan, jenis_anggota: jenis, nama_ruang: ruang });
        const r    = await fetch(`api/olap_dice.php?${params}`);
        const json = await r.json();
        if (json.status !== 'success') throw new Error(json.message);

        const d = json.data, meta = json.meta;
        const filterStr = (meta.filter_aktif || []).join(' &nbsp;|&nbsp; ');
        document.getElementById('dice-meta').innerHTML = `
            <div class="dice-meta">
                <span>&#127922; <strong>${meta.keterangan || 'Dice'}</strong></span>
                <span>Filter aktif: <strong>${filterStr}</strong></span>
                <span>Total record: <strong>${fmt(meta.total_record)}</strong></span>
            </div>`;

        if (!d.length) {
            document.getElementById('tabel-dice').innerHTML =
                '<div class="loading">Tidak ada data untuk kombinasi filter ini.</div>';
            return;
        }

        const palette = [COLORS.gold, COLORS.blue, COLORS.green, COLORS.purple, COLORS.red];

        if (d.length === 1) {
            const row        = d[0];
            const anggota    = Number(row.anggota);
            const nonAnggota = Number(row.non_anggota);
            const rombongan  = Number(row.rombongan);
            const totalVal   = Number(row.total);

            makeChart('chart-dice', {
                type: 'doughnut',
                data: {
                    labels: ['Anggota', 'Non-Anggota', 'Rombongan'],
                    datasets: [{
                        data: [anggota, nonAnggota, rombongan],
                        backgroundColor: [COLORS.gold + 'cc', COLORS.blue + 'cc', COLORS.green + 'cc'],
                        borderWidth: 2,
                        borderColor: '#1e2229'
                    }]
                },
                options: {
                    cutout: '60%',
                    plugins: { legend: { position: 'bottom' } }
                }
            });

        } else {
            const ruangList = [...new Set(d.map(r => r.nama_ruang))];
            const allLabels = d.map(r => (r.nama_bulan || '') + ' ' + (r.tahun || ''));

            let datasets;
            if (ruangList.length === 1) {
                datasets = [
                    { label: 'Anggota',     data: d.map(r => Number(r.anggota)),     backgroundColor: COLORS.gold  + 'cc', borderColor: COLORS.gold,  borderWidth: 1 },
                    { label: 'Non-Anggota', data: d.map(r => Number(r.non_anggota)), backgroundColor: COLORS.blue  + 'cc', borderColor: COLORS.blue,  borderWidth: 1 },
                    { label: 'Rombongan',   data: d.map(r => Number(r.rombongan)),   backgroundColor: COLORS.green + 'cc', borderColor: COLORS.green, borderWidth: 1 },
                ];
            } else {
                const uniqueLabels = [...new Set(allLabels)];
                const ruangMap = {};
                d.forEach(row => {
                    if (!ruangMap[row.nama_ruang]) ruangMap[row.nama_ruang] = {};
                    ruangMap[row.nama_ruang][(row.nama_bulan || '') + ' ' + (row.tahun || '')] = row.total;
                });
                datasets = Object.entries(ruangMap).map(([nama, valMap], i) => ({
                    label: nama,
                    data: uniqueLabels.map(lbl => valMap[lbl] || 0),
                    backgroundColor: palette[i % palette.length] + 'cc',
                    borderColor:     palette[i % palette.length],
                    borderWidth: 1,
                }));
            }

            makeChart('chart-dice', {
                type: 'bar',
                data: { labels: allLabels, datasets },
                options: {
                    plugins: { legend: { position: 'top' } }
                }
            });
        }

        let html = '<table class="tbl"><thead><tr>'
            + '<th>Tahun</th><th>Bulan</th><th>Ruang</th>'
            + '<th>Anggota</th><th>Non-Anggota</th><th>Rombongan</th><th>Total</th>'
            + '</tr></thead><tbody>';
        d.forEach(row => {
            html += `<tr>
                <td>${row.tahun}</td>
                <td>${row.nama_bulan}</td>
                <td><span class="badge badge-purple">${row.nama_ruang}</span></td>
                <td>${fmt(row.anggota)}</td>
                <td>${fmt(row.non_anggota)}</td>
                <td>${fmt(row.rombongan)}</td>
                <td><strong>${fmt(row.total)}</strong></td>
            </tr>`;
        });
        html += '</tbody></table>';
        document.getElementById('tabel-dice').innerHTML = html;

    } catch(e) {
        document.getElementById('tabel-dice').innerHTML =
            `<div class="loading">&#9888;&#65039; ${e.message}</div>`;
    }
}