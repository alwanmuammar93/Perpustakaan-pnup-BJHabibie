<!-- ======= PAGE: TABEL KUNJUNGAN ======= -->
<div class="page" id="page-tabel_kunjungan">
    <div class="section-title">📋 Data Kunjungan Bulanan</div>
    <div class="gold-line"></div>

    <!-- TABEL DATA EXISTING -->
    <div class="table-box">
        <h3 style="display:flex;justify-content:space-between;align-items:center">
            <span>Rekap Kunjungan per Bulan</span>
            <button class="btn-refresh btn-sm" onclick="exportCSV('tabel-kunjungan-raw','kunjungan_bulanan')">⬇ Export CSV</button>
        </h3>
        <div id="tabel-kunjungan-raw">
            <div class="loading"><div class="spinner"></div> Memuat...</div>
        </div>
    </div>

    <!-- API EXPLORER -->
    <div style="margin-top:28px">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
            <div style="font-family:var(--font-head);font-size:18px;color:var(--text)">🔌 API Explorer</div>
            <div style="flex:1;height:1px;background:var(--border);margin-left:8px"></div>
            <span style="font-size:11px;color:var(--text-muted);background:var(--bg3);padding:3px 10px;border-radius:20px;border:1px solid var(--border)">Kunjungan Endpoints</span>
        </div>

        <!-- METHOD + URL BAR -->
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;margin-bottom:12px">
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <select id="kunjungan-api-method" onchange="onKunjunganMethodChange()" style="
                    background:var(--bg3);border:1px solid var(--border);color:#4caf82;
                    padding:8px 12px;border-radius:8px;font-family:var(--font-body);
                    font-size:13px;font-weight:600;cursor:pointer;outline:none;min-width:110px">
                    <option value="GET">GET</option>
                    <option value="POST">POST</option>
                    <option value="PUT">PUT</option>
                    <option value="DELETE">DELETE</option>
                </select>

                <select id="kunjungan-api-endpoint" onchange="onKunjunganEndpointChange()" style="
                    background:var(--bg3);border:1px solid var(--border);color:var(--text);
                    padding:8px 12px;border-radius:8px;font-family:var(--font-body);
                    font-size:13px;cursor:pointer;outline:none;flex:1;min-width:200px">
                    <option value="api/kunjungan_bulanan.php">api/kunjungan_bulanan.php</option>
                    <option value="api/kunjungan_harian.php">api/kunjungan_harian.php</option>
                    <option value="api/kunjungan_lokasi.php">api/kunjungan_lokasi.php</option>
                    <option value="api/kunjungan_kalender.php">api/kunjungan_kalender.php</option>
                </select>

                <button onclick="sendKunjunganApiRequest()" style="
                    background:var(--primary);color:#0f1117;border:none;
                    padding:8px 20px;border-radius:8px;font-family:var(--font-body);
                    font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;
                    transition:background .2s">
                    ▶ Send
                </button>
            </div>

            <!-- URL Preview -->
            <div style="margin-top:10px;display:flex;align-items:center;gap:8px">
                <span style="font-size:11px;color:var(--text-muted);white-space:nowrap">URL:</span>
                <code id="kunjungan-url-preview" style="
                    font-size:12px;color:var(--blue);background:var(--bg3);
                    padding:4px 10px;border-radius:6px;border:1px solid var(--border);
                    flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                    api/kunjungan_bulanan.php
                </code>
            </div>
        </div>

        <!-- PARAMS / BODY / HEADERS TABS -->
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:12px">
            <div style="display:flex;border-bottom:1px solid var(--border)">
                <button id="ktab-params" onclick="switchKunjunganTab('params')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:rgba(201,168,76,.08);color:var(--primary);border-bottom:2px solid var(--primary);
                    font-family:var(--font-body)">Params</button>
                <button id="ktab-body" onclick="switchKunjunganTab('body')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:transparent;color:var(--text-muted);border-bottom:2px solid transparent;
                    font-family:var(--font-body)">Body</button>
                <button id="ktab-headers" onclick="switchKunjunganTab('headers')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:transparent;color:var(--text-muted);border-bottom:2px solid transparent;
                    font-family:var(--font-body)">Headers</button>
            </div>

            <!-- Params panel -->
            <div id="kpanel-params" style="padding:16px 20px">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:.06em">Query Parameters</div>
                <div id="kunjungan-params-list" style="display:flex;flex-direction:column;gap:8px"></div>
                <button onclick="addKunjunganParam()" style="
                    margin-top:10px;background:transparent;border:1px dashed var(--border);
                    color:var(--text-muted);padding:6px 14px;border-radius:6px;
                    font-size:12px;cursor:pointer;font-family:var(--font-body)">
                    + Add Parameter
                </button>
            </div>

            <!-- Body panel -->
            <div id="kpanel-body" style="padding:16px 20px;display:none">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:.06em">Request Body (JSON)</div>
                <textarea id="kunjungan-body-input" placeholder='{"key": "value"}' style="
                    width:100%;min-height:120px;background:var(--bg3);border:1px solid var(--border);
                    color:var(--text);padding:12px;border-radius:8px;font-family:monospace;
                    font-size:12px;resize:vertical;outline:none;line-height:1.6"></textarea>
            </div>

            <!-- Headers panel -->
            <div id="kpanel-headers" style="padding:16px 20px;display:none">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:.06em">Request Headers</div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    <div style="display:flex;gap:8px">
                        <input value="Content-Type" readonly style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text-muted);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace">
                        <input value="application/json" readonly style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text-muted);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace">
                    </div>
                    <div style="display:flex;gap:8px">
                        <input value="Accept" readonly style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text-muted);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace">
                        <input value="application/json" readonly style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text-muted);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace">
                    </div>
                </div>
            </div>
        </div>

        <!-- RESPONSE -->
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 20px;border-bottom:1px solid var(--border);background:var(--bg3)">
                <span style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.06em">Response</span>
                <div style="display:flex;align-items:center;gap:12px">
                    <span id="kunjungan-status-badge" style="font-size:11px;display:none;padding:2px 10px;border-radius:20px;font-weight:600"></span>
                    <span id="kunjungan-time-badge" style="font-size:11px;color:var(--text-muted);display:none"></span>
                    <button onclick="copyKunjunganResponse()" id="kunjungan-copy-btn" style="
                        display:none;background:transparent;border:1px solid var(--border);
                        color:var(--text-muted);padding:4px 10px;border-radius:6px;
                        font-size:11px;cursor:pointer;font-family:var(--font-body)">Copy</button>
                </div>
            </div>
            <div id="kunjungan-response-body" style="
                padding:20px;min-height:120px;font-family:monospace;font-size:12px;
                color:var(--text-muted);line-height:1.7;max-height:400px;overflow-y:auto">
                <span style="font-style:italic">Tekan Send untuk melihat response...</span>
            </div>
        </div>
    </div>
</div>

<script>
// ── KUNJUNGAN API EXPLORER ────────────────────────────────────
var kunjunganParams = [];

var kunjunganEndpoints = {
    'api/kunjungan_bulanan.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "tanggal": "2026-05-21",\n  "jumlah_anggota": 100,\n  "jumlah_non_anggota": 20,\n  "jumlah_rombongan": 0,\n  "nama_ruang": "Ruang Baca Umum",\n  "nama_perpustakaan": "Perpustakaan Pusat"\n}',
            put:    '{\n  "kunjungan_id": 1,\n  "jumlah_anggota": 110,\n  "jumlah_non_anggota": 25\n}',
            delete: '{\n  "kunjungan_id": 1\n}'
        }
    },
    'api/kunjungan_harian.php': {
        get: [{ key: 'hari', value: '30', placeholder: 'Jumlah hari terakhir (default 30)' }],
        bodyTemplate: {
            post:   '{\n  "tanggal": "2026-05-21",\n  "jumlah_anggota": 80,\n  "jumlah_non_anggota": 15,\n  "jumlah_rombongan": 0\n}',
            put:    '{\n  "kunjungan_id": 1,\n  "jumlah_anggota": 90\n}',
            delete: '{\n  "kunjungan_id": 1\n}'
        }
    },
    'api/kunjungan_lokasi.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "nama_ruang": "Ruang Referensi",\n  "nama_perpustakaan": "Perpustakaan Pusat"\n}',
            put:    '{\n  "ruang_id": 1,\n  "nama_ruang": "Ruang Baca Umum Baru"\n}',
            delete: '{\n  "ruang_id": 1\n}'
        }
    },
    'api/kunjungan_kalender.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "tanggal": "2026-06-01",\n  "kategori": "UAS",\n  "keterangan": "Ujian Akhir Semester"\n}',
            put:    '{\n  "tanggal": "2026-06-01",\n  "kategori": "Perkuliahan",\n  "keterangan": "Perkuliahan Semester Genap"\n}',
            delete: '{\n  "waktu_id": 1\n}'
        }
    }
};

function onKunjunganMethodChange() {
    var method   = document.getElementById('kunjungan-api-method').value;
    var endpoint = document.getElementById('kunjungan-api-endpoint').value;
    var colors   = { GET:'#4caf82', POST:'#5c9ee0', PUT:'#e8934c', DELETE:'#e05c5c' };
    document.getElementById('kunjungan-api-method').style.color = colors[method];
    if (method !== 'GET') {
        var tmpl = (kunjunganEndpoints[endpoint] && kunjunganEndpoints[endpoint].bodyTemplate && kunjunganEndpoints[endpoint].bodyTemplate[method.toLowerCase()]) || '{}';
        document.getElementById('kunjungan-body-input').value = tmpl;
        switchKunjunganTab('body');
    } else {
        switchKunjunganTab('params');
    }
    updateKunjunganUrlPreview();
}

function onKunjunganEndpointChange() {
    var endpoint = document.getElementById('kunjungan-api-endpoint').value;
    var method   = document.getElementById('kunjungan-api-method').value.toLowerCase();
    var cfg      = kunjunganEndpoints[endpoint];
    kunjunganParams = cfg && cfg.get ? cfg.get.map(function(p){ return { key: p.key, value: p.value, placeholder: p.placeholder }; }) : [];
    renderKunjunganParams();
    if (method !== 'get') {
        var tmpl = (cfg && cfg.bodyTemplate && cfg.bodyTemplate[method]) || '{}';
        document.getElementById('kunjungan-body-input').value = tmpl;
    }
    updateKunjunganUrlPreview();
}

function renderKunjunganParams() {
    var container = document.getElementById('kunjungan-params-list');
    if (!container) return;
    container.innerHTML = kunjunganParams.map(function(p, i) {
        return '<div style="display:flex;gap:8px;align-items:center">'
            + '<input value="' + p.key + '" placeholder="Key" oninput="kunjunganParams[' + i + '].key=this.value;updateKunjunganUrlPreview()" style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace;outline:none">'
            + '<input value="' + p.value + '" placeholder="' + (p.placeholder || 'Value') + '" oninput="kunjunganParams[' + i + '].value=this.value;updateKunjunganUrlPreview()" style="flex:2;background:var(--bg3);border:1px solid var(--border);color:var(--text);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace;outline:none">'
            + '<button onclick="removeKunjunganParam(' + i + ')" style="background:transparent;border:1px solid var(--border);color:var(--red);width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;flex-shrink:0">×</button>'
            + '</div>';
    }).join('');
    updateKunjunganUrlPreview();
}

function addKunjunganParam() {
    kunjunganParams.push({ key: '', value: '', placeholder: 'Value' });
    renderKunjunganParams();
}

function removeKunjunganParam(i) {
    kunjunganParams.splice(i, 1);
    renderKunjunganParams();
}

function updateKunjunganUrlPreview() {
    var endpoint = document.getElementById('kunjungan-api-endpoint') ? document.getElementById('kunjungan-api-endpoint').value : '';
    var method   = document.getElementById('kunjungan-api-method') ? document.getElementById('kunjungan-api-method').value : 'GET';
    var url = endpoint;
    if (method === 'GET') {
        var qs = kunjunganParams.filter(function(p){ return p.key && p.value; }).map(function(p){ return encodeURIComponent(p.key) + '=' + encodeURIComponent(p.value); }).join('&');
        if (qs) url += '?' + qs;
    } else if (method === 'PUT' || method === 'DELETE') {
        url += '?_method=' + method;
    }
    var el = document.getElementById('kunjungan-url-preview');
    if (el) el.textContent = url;
}

function switchKunjunganTab(tab) {
    ['params','body','headers'].forEach(function(t) {
        var btn   = document.getElementById('ktab-' + t);
        var panel = document.getElementById('kpanel-' + t);
        if (!btn || !panel) return;
        var active = t === tab;
        btn.style.background   = active ? 'rgba(201,168,76,.08)' : 'transparent';
        btn.style.color        = active ? 'var(--primary)' : 'var(--text-muted)';
        btn.style.borderBottom = active ? '2px solid var(--primary)' : '2px solid transparent';
        panel.style.display    = active ? 'block' : 'none';
    });
}

// ── sendKunjunganApiRequest ───────────────────────────────────
async function sendKunjunganApiRequest() {
    var method    = document.getElementById('kunjungan-api-method').value;
    var endpoint  = document.getElementById('kunjungan-api-endpoint').value;
    var resBody   = document.getElementById('kunjungan-response-body');
    var statBadge = document.getElementById('kunjungan-status-badge');
    var timeBadge = document.getElementById('kunjungan-time-badge');
    var copyBtn   = document.getElementById('kunjungan-copy-btn');

    var url = endpoint;

    if (method === 'GET') {
        var qs = kunjunganParams.filter(function(p){ return p.key && p.value; }).map(function(p){ return encodeURIComponent(p.key) + '=' + encodeURIComponent(p.value); }).join('&');
        if (qs) url += '?' + qs;
    } else if (method === 'PUT' || method === 'DELETE') {
        url += '?_method=' + method;
    }

    resBody.innerHTML = '<div style="display:flex;align-items:center;gap:8px;color:var(--text-muted)"><div class="spinner"></div> Sending request...</div>';
    statBadge.style.display = 'none';
    timeBadge.style.display = 'none';
    copyBtn.style.display   = 'none';

    var start = Date.now();
    try {
        var opts = { headers: { 'Accept': 'application/json' } };

        if (method === 'GET') {
            opts.method = 'GET';
        } else {
            opts.method = 'POST';
            var bodyRaw  = document.getElementById('kunjungan-body-input').value.trim();
            var formData = new FormData();
            formData.append('payload', bodyRaw || '{}');
            opts.body = formData;
        }

        var res  = await fetch(url, opts);
        var ms   = Date.now() - start;
        var text = await res.text();

        var isOk = res.status >= 200 && res.status < 300;
        statBadge.style.display    = 'inline-block';
        statBadge.style.background = isOk ? 'rgba(76,175,130,.15)' : 'rgba(224,92,92,.15)';
        statBadge.style.color      = isOk ? 'var(--green)' : 'var(--red)';
        statBadge.textContent      = res.status + ' ' + res.statusText;
        timeBadge.style.display    = 'inline-block';
        timeBadge.textContent      = ms + 'ms';

        try {
            var json = JSON.parse(text);
            resBody.innerHTML = '<pre style="margin:0;white-space:pre-wrap;word-break:break-all">' + kunjunganSyntaxHighlight(JSON.stringify(json, null, 2)) + '</pre>';

            // ── UPDATE TOKEN INDICATOR ────────────────────────
            // Sinkronkan indikator topbar dengan sisa token dari response
            if (json.token && typeof updateTokenUI === 'function') {
                updateTokenUI(json.token);
            }
            // ─────────────────────────────────────────────────

        } catch(ex) {
            resBody.innerHTML = '<pre style="margin:0;color:var(--red);white-space:pre-wrap">' + kunjunganEscapeHtml(text) + '</pre>';
        }

        copyBtn.style.display = 'inline-block';
        copyBtn.dataset.raw   = text;

    } catch(e) {
        var ms = Date.now() - start;
        statBadge.style.display    = 'inline-block';
        statBadge.style.background = 'rgba(224,92,92,.15)';
        statBadge.style.color      = 'var(--red)';
        statBadge.textContent      = 'Network Error';
        timeBadge.style.display    = 'inline-block';
        timeBadge.textContent      = ms + 'ms';
        resBody.innerHTML = '<pre style="margin:0;color:var(--red)">' + kunjunganEscapeHtml(e.message) + '</pre>';
    }
}

function copyKunjunganResponse() {
    var btn = document.getElementById('kunjungan-copy-btn');
    navigator.clipboard.writeText(btn.dataset.raw || '').then(function() {
        btn.textContent = 'Copied!';
        setTimeout(function(){ btn.textContent = 'Copy'; }, 1500);
    });
}

function kunjunganSyntaxHighlight(json) {
    return json
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function(match) {
            var cls = 'color:var(--purple)';
            if (/^"/.test(match)) cls = /:$/.test(match) ? 'color:var(--blue)' : 'color:var(--green)';
            else if (/true|false/.test(match)) cls = 'color:var(--primary)';
            else if (/null/.test(match)) cls = 'color:var(--red)';
            return '<span style="' + cls + '">' + match + '</span>';
        });
}

function kunjunganEscapeHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── INIT LANGSUNG TANPA DOMContentLoaded ─────────────────────
setTimeout(function() {
    kunjunganParams = [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }];
    renderKunjunganParams();
}, 0);
</script>