// ============================================================
//  UTILS.JS — Konstanta, Chart Helper, API Fetch, Format
// ============================================================

const charts = {};

// ── Warna tema pink (diupdate dari gold) ─────────────────────
const COLORS = {
    gold:   '#d4829a',
    green:  '#7ec8a0',
    blue:   '#8ab4e8',
    red:    '#e07878',
    purple: '#c4a0e8',
    muted:  '#9d8aaa',
};

// ── Baca CSS variable dari root secara dinamis ───────────────
// Dipanggil setiap kali makeChart — agar ikut tema dark/light
function getCSSVar(name) {
    return getComputedStyle(document.documentElement)
        .getPropertyValue(name).trim();
}

// ── Bangun CHART_DEFAULTS dinamis sesuai tema aktif ──────────
function buildChartDefaults() {
    const textMuted = getCSSVar('--text-muted') || '#9d8aaa';
    const border    = getCSSVar('--border')     || '#3d2f4a';
    const text      = getCSSVar('--text')       || '#f0e8f0';

    return {
        plugins: {
            legend: {
                labels: {
                    color: text,
                    font: { family: 'DM Sans', size: 12 },
                    padding: 16,
                    usePointStyle: true,
                    pointStyleWidth: 8,
                }
            }
        },
        scales: {
            x: {
                ticks: { color: textMuted, font: { size: 11 } },
                grid:  { color: border + '88' }
            },
            y: {
                ticks: { color: textMuted, font: { size: 11 } },
                grid:  { color: border + '88' }
            }
        }
    };
}

// ── Destroy chart lama sebelum buat baru ─────────────────────
function destroyChart(id) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
}

// ── Buat chart dengan defaults dinamis ───────────────────────
function makeChart(id, config) {
    destroyChart(id);
    const ctx = document.getElementById(id);
    if (!ctx) return;

    const CHART_DEFAULTS = buildChartDefaults();

    const merged = JSON.parse(JSON.stringify(config));
    if (!merged.options) merged.options = {};
    merged.options.responsive        = true;
    merged.options.maintainAspectRatio = true;

    if (merged.type !== 'pie' && merged.type !== 'doughnut') {
        merged.options.plugins = {
            ...CHART_DEFAULTS.plugins,
            ...(merged.options.plugins || {}),
            legend: {
                ...CHART_DEFAULTS.plugins.legend,
                ...((merged.options.plugins || {}).legend || {}),
                labels: {
                    ...CHART_DEFAULTS.plugins.legend.labels,
                    ...(((merged.options.plugins || {}).legend || {}).labels || {}),
                }
            }
        };
        merged.options.scales = {
            ...CHART_DEFAULTS.scales,
            ...(merged.options.scales || {}),
        };
    } else {
        merged.options.plugins = {
            ...CHART_DEFAULTS.plugins,
            ...(merged.options.plugins || {}),
            legend: {
                ...CHART_DEFAULTS.plugins.legend,
                ...((merged.options.plugins || {}).legend || {}),
                labels: {
                    ...CHART_DEFAULTS.plugins.legend.labels,
                    ...(((merged.options.plugins || {}).legend || {}).labels || {}),
                }
            }
        };
    }

    charts[id] = new Chart(ctx, merged);
}

// ── Re-render semua chart saat tema berubah ──────────────────
// Dipanggil otomatis dari toggleTheme() di layout.js
function refreshAllCharts() {
    // Kumpulkan semua ID chart yang aktif
    const ids = Object.keys(charts);
    // Simpan config lama lalu rebuild
    ids.forEach(id => {
        const ch = charts[id];
        if (!ch) return;
        // Update warna legend & grid langsung tanpa rebuild penuh
        const defaults = buildChartDefaults();
        const text      = defaults.plugins.legend.labels.color;
        const textMuted = getComputedStyle(document.documentElement)
                            .getPropertyValue('--text-muted').trim();
        const border    = getComputedStyle(document.documentElement)
                            .getPropertyValue('--border').trim();

        // Update legend label color
        if (ch.options.plugins?.legend?.labels) {
            ch.options.plugins.legend.labels.color = text;
        }
        // Update scale ticks & grid
        if (ch.options.scales?.x) {
            ch.options.scales.x.ticks.color = textMuted;
            ch.options.scales.x.grid.color  = border + '88';
        }
        if (ch.options.scales?.y) {
            ch.options.scales.y.ticks.color = textMuted;
            ch.options.scales.y.grid.color  = border + '88';
        }
        ch.update();
    });
}

// ── API Fetch ─────────────────────────────────────────────────
async function apiFetch(endpoint, params = {}) {
    const qs   = new URLSearchParams(params).toString();
    const url  = `api/${endpoint}${qs ? '?' + qs : ''}`;
    const r    = await fetch(url);
    const json = await r.json();
    if (json.status !== 'success') throw new Error(json.message || 'API error');
    return json.data;
}

// ── Format angka ─────────────────────────────────────────────
function fmt(n) {
    return Number(n).toLocaleString('id-ID');
}