<!-- ======= PAGE: PEMINJAMAN BUKU ======= -->
<div class="page" id="page-peminjaman">
    <div class="section-title">📖 Peminjaman Buku</div>
    <div class="gold-line"></div>

    <!-- CHART: Tren Peminjaman -->
    <div class="chart-box" style="margin-bottom:20px">
        <h3>📈 Tren Peminjaman Bulanan</h3>
        <canvas id="chart-pinjam-detail"></canvas>
    </div>

    <!-- CHART: Status Kembali -->
    <div class="chart-box" style="margin-bottom:20px">
        <h3>🔄 Status Pengembalian</h3>
        <canvas id="chart-status-kembali"></canvas>
    </div>

    <!-- TABEL: Buku Terpopuler -->
    <div class="table-box" style="margin-bottom:28px">
        <h3>🏆 Buku Terpopuler</h3>
        <div id="tabel-buku-populer">
            <div class="loading"><div class="spinner"></div> Memuat...</div>
        </div>
    </div>
</div>

<!-- ======= PAGE: TABEL PEMINJAMAN ======= -->
<div class="page" id="page-tabel_peminjaman">
    <div class="section-title">📋 Data Peminjaman Bulanan</div>
    <div class="gold-line"></div>

    <!-- TABEL DATA EXISTING -->
    <div class="table-box">
        <h3 style="display:flex;justify-content:space-between;align-items:center">
            <span>Rekap Peminjaman per Bulan</span>
            <button class="btn-refresh btn-sm" onclick="exportCSV('tabel-peminjaman-raw','peminjaman_bulanan')">⬇ Export CSV</button>
        </h3>
        <div id="tabel-peminjaman-raw">
            <div class="loading"><div class="spinner"></div> Memuat...</div>
        </div>
    </div>

    <!-- API EXPLORER -->
    <div style="margin-top:28px">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
            <div style="font-family:var(--font-head);font-size:18px;color:var(--text)">🔌 API Explorer</div>
            <div style="flex:1;height:1px;background:var(--border);margin-left:8px"></div>
            <span style="font-size:11px;color:var(--text-muted);background:var(--bg3);padding:3px 10px;border-radius:20px;border:1px solid var(--border)">Peminjaman Endpoints</span>
        </div>

        <!-- METHOD + URL BAR -->
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;margin-bottom:12px">
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <select id="peminjaman-api-method" onchange="onPeminjamanMethodChange()" style="
                    background:var(--bg3);border:1px solid var(--border);color:#4caf82;
                    padding:8px 12px;border-radius:8px;font-family:var(--font-body);
                    font-size:13px;font-weight:600;cursor:pointer;outline:none;min-width:110px">
                    <option value="GET">GET</option>
                    <option value="POST">POST</option>
                    <option value="PUT">PUT</option>
                    <option value="DELETE">DELETE</option>
                </select>

                <select id="peminjaman-api-endpoint" onchange="onPeminjamanEndpointChange()" style="
                    background:var(--bg3);border:1px solid var(--border);color:var(--text);
                    padding:8px 12px;border-radius:8px;font-family:var(--font-body);
                    font-size:13px;cursor:pointer;outline:none;flex:1;min-width:200px">
                    <option value="api/peminjaman_bulanan.php">api/peminjaman_bulanan.php</option>
                    <option value="api/peminjaman_harian.php">api/peminjaman_harian.php</option>
                    <option value="api/peminjaman_buku.php">api/peminjaman_buku.php</option>
                    <option value="api/peminjaman_anggota.php">api/peminjaman_anggota.php</option>
                </select>

                <button onclick="sendPeminjamanApiRequest()" style="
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
                <code id="peminjaman-url-preview" style="
                    font-size:12px;color:var(--blue);background:var(--bg3);
                    padding:4px 10px;border-radius:6px;border:1px solid var(--border);
                    flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                    api/peminjaman_bulanan.php
                </code>
            </div>
        </div>

        <!-- PARAMS / BODY / HEADERS TABS -->
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:12px">
            <div style="display:flex;border-bottom:1px solid var(--border)">
                <button id="ptab-params" onclick="switchPeminjamanTab('params')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:rgba(201,168,76,.08);color:var(--primary);border-bottom:2px solid var(--primary);
                    font-family:var(--font-body)">Params</button>
                <button id="ptab-body" onclick="switchPeminjamanTab('body')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:transparent;color:var(--text-muted);border-bottom:2px solid transparent;
                    font-family:var(--font-body)">Body</button>
                <button id="ptab-headers" onclick="switchPeminjamanTab('headers')" style="
                    padding:10px 18px;font-size:12px;font-weight:600;border:none;cursor:pointer;
                    background:transparent;color:var(--text-muted);border-bottom:2px solid transparent;
                    font-family:var(--font-body)">Headers</button>
            </div>

            <!-- Params panel -->
            <div id="ppanel-params" style="padding:16px 20px">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:.06em">Query Parameters</div>
                <div id="peminjaman-params-list" style="display:flex;flex-direction:column;gap:8px"></div>
                <button onclick="addPeminjamanParam()" style="
                    margin-top:10px;background:transparent;border:1px dashed var(--border);
                    color:var(--text-muted);padding:6px 14px;border-radius:6px;
                    font-size:12px;cursor:pointer;font-family:var(--font-body)">
                    + Add Parameter
                </button>
            </div>

            <!-- Body panel -->
            <div id="ppanel-body" style="padding:16px 20px;display:none">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:10px;text-transform:uppercase;letter-spacing:.06em">Request Body (JSON)</div>
                <textarea id="peminjaman-body-input" placeholder='{"key": "value"}' style="
                    width:100%;min-height:120px;background:var(--bg3);border:1px solid var(--border);
                    color:var(--text);padding:12px;border-radius:8px;font-family:monospace;
                    font-size:12px;resize:vertical;outline:none;line-height:1.6"></textarea>
            </div>

            <!-- Headers panel -->
            <div id="ppanel-headers" style="padding:16px 20px;display:none">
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
                    <span id="peminjaman-status-badge" style="font-size:11px;display:none;padding:2px 10px;border-radius:20px;font-weight:600"></span>
                    <span id="peminjaman-time-badge" style="font-size:11px;color:var(--text-muted);display:none"></span>
                    <button onclick="copyPeminjamanResponse()" id="peminjaman-copy-btn" style="
                        display:none;background:transparent;border:1px solid var(--border);
                        color:var(--text-muted);padding:4px 10px;border-radius:6px;
                        font-size:11px;cursor:pointer;font-family:var(--font-body)">Copy</button>
                </div>
            </div>
            <div id="peminjaman-response-body" style="
                padding:20px;min-height:120px;font-family:monospace;font-size:12px;
                color:var(--text-muted);line-height:1.7;max-height:400px;overflow-y:auto">
                <span style="font-style:italic">Tekan Send untuk melihat response...</span>
            </div>
        </div>
    </div>
</div>

<script>
// ── PEMINJAMAN API EXPLORER ────────────────────────────────────
var peminjamanParams = [];

var peminjamanEndpoints = {
    'api/peminjaman_bulanan.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "id_anggota": 1,\n  "id_buku": 10,\n  "tanggal_pinjam": "2026-05-21",\n  "tanggal_kembali": "2026-06-04",\n  "petugas": "admin"\n}',
            put:    '{\n  "peminjaman_id": 1,\n  "tanggal_kembali": "2026-06-10",\n  "status": "dikembalikan"\n}',
            delete: '{\n  "peminjaman_id": 1\n}'
        }
    },
    'api/peminjaman_harian.php': {
        get: [{ key: 'hari', value: '30', placeholder: 'Jumlah hari terakhir (default 30)' }],
        bodyTemplate: {
            post:   '{\n  "id_anggota": 2,\n  "id_buku": 5,\n  "tanggal_pinjam": "2026-05-21",\n  "tanggal_kembali": "2026-06-04"\n}',
            put:    '{\n  "peminjaman_id": 2,\n  "tanggal_kembali": "2026-06-07"\n}',
            delete: '{\n  "tanggal_pinjam": "2026-05-21"\n}'
        }
    },
    'api/peminjaman_buku.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "judul_buku": "Pemrograman Web Modern",\n  "pengarang": "Budi Santoso",\n  "isbn": "978-602-123-456-7",\n  "kategori": "Teknologi",\n  "stok": 5\n}',
            put:    '{\n  "id_buku": 1,\n  "judul_buku": "Pemrograman Web Modern Edisi 2",\n  "stok": 8\n}',
            delete: '{\n  "id_buku": 1\n}'
        }
    },
    'api/peminjaman_anggota.php': {
        get: [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }],
        bodyTemplate: {
            post:   '{\n  "nama": "Ahmad Fauzi",\n  "nim": "421022001",\n  "jurusan": "Teknik Informatika",\n  "email": "ahmad@pnup.ac.id",\n  "no_hp": "08123456789"\n}',
            put:    '{\n  "id_anggota": 1,\n  "email": "ahmad.fauzi@pnup.ac.id",\n  "no_hp": "08129999888"\n}',
            delete: '{\n  "id_anggota": 1\n}'
        }
    }
};

function onPeminjamanMethodChange() {
    var method   = document.getElementById('peminjaman-api-method').value;
    var endpoint = document.getElementById('peminjaman-api-endpoint').value;
    var colors   = { GET:'#4caf82', POST:'#5c9ee0', PUT:'#e8934c', DELETE:'#e05c5c' };
    document.getElementById('peminjaman-api-method').style.color = colors[method];
    if (method !== 'GET') {
        var tmpl = (peminjamanEndpoints[endpoint] && peminjamanEndpoints[endpoint].bodyTemplate && peminjamanEndpoints[endpoint].bodyTemplate[method.toLowerCase()]) || '{}';
        document.getElementById('peminjaman-body-input').value = tmpl;
        switchPeminjamanTab('body');
    } else {
        switchPeminjamanTab('params');
    }
    updatePeminjamanUrlPreview();
}

function onPeminjamanEndpointChange() {
    var endpoint = document.getElementById('peminjaman-api-endpoint').value;
    var method   = document.getElementById('peminjaman-api-method').value.toLowerCase();
    var cfg      = peminjamanEndpoints[endpoint];
    peminjamanParams = cfg && cfg.get ? cfg.get.map(function(p){ return { key: p.key, value: p.value, placeholder: p.placeholder }; }) : [];
    renderPeminjamanParams();
    if (method !== 'get') {
        var tmpl = (cfg && cfg.bodyTemplate && cfg.bodyTemplate[method]) || '{}';
        document.getElementById('peminjaman-body-input').value = tmpl;
    }
    updatePeminjamanUrlPreview();
}

function renderPeminjamanParams() {
    var container = document.getElementById('peminjaman-params-list');
    if (!container) return;
    container.innerHTML = peminjamanParams.map(function(p, i) {
        return '<div style="display:flex;gap:8px;align-items:center">'
            + '<input value="' + p.key + '" placeholder="Key" oninput="peminjamanParams[' + i + '].key=this.value;updatePeminjamanUrlPreview()" style="flex:1;background:var(--bg3);border:1px solid var(--border);color:var(--text);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace;outline:none">'
            + '<input value="' + p.value + '" placeholder="' + (p.placeholder || 'Value') + '" oninput="peminjamanParams[' + i + '].value=this.value;updatePeminjamanUrlPreview()" style="flex:2;background:var(--bg3);border:1px solid var(--border);color:var(--text);padding:7px 10px;border-radius:6px;font-size:12px;font-family:monospace;outline:none">'
            + '<button onclick="removePeminjamanParam(' + i + ')" style="background:transparent;border:1px solid var(--border);color:var(--red);width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;flex-shrink:0">×</button>'
            + '</div>';
    }).join('');
    updatePeminjamanUrlPreview();
}

function addPeminjamanParam() {
    peminjamanParams.push({ key: '', value: '', placeholder: 'Value' });
    renderPeminjamanParams();
}

function removePeminjamanParam(i) {
    peminjamanParams.splice(i, 1);
    renderPeminjamanParams();
}

function updatePeminjamanUrlPreview() {
    var endpoint = document.getElementById('peminjaman-api-endpoint') ? document.getElementById('peminjaman-api-endpoint').value : '';
    var method   = document.getElementById('peminjaman-api-method') ? document.getElementById('peminjaman-api-method').value : 'GET';
    var url = endpoint;
    if (method === 'GET') {
        var qs = peminjamanParams.filter(function(p){ return p.key && p.value; }).map(function(p){ return encodeURIComponent(p.key) + '=' + encodeURIComponent(p.value); }).join('&');
        if (qs) url += '?' + qs;
    }
    var el = document.getElementById('peminjaman-url-preview');
    if (el) el.textContent = url;
}

function switchPeminjamanTab(tab) {
    ['params','body','headers'].forEach(function(t) {
        var btn   = document.getElementById('ptab-' + t);
        var panel = document.getElementById('ppanel-' + t);
        if (!btn || !panel) return;
        var active = t === tab;
        btn.style.background   = active ? 'rgba(201,168,76,.08)' : 'transparent';
        btn.style.color        = active ? 'var(--primary)' : 'var(--text-muted)';
        btn.style.borderBottom = active ? '2px solid var(--primary)' : '2px solid transparent';
        panel.style.display    = active ? 'block' : 'none';
    });
}

async function sendPeminjamanApiRequest() {
    var method    = document.getElementById('peminjaman-api-method').value;
    var endpoint  = document.getElementById('peminjaman-api-endpoint').value;
    var resBody   = document.getElementById('peminjaman-response-body');
    var statBadge = document.getElementById('peminjaman-status-badge');
    var timeBadge = document.getElementById('peminjaman-time-badge');
    var copyBtn   = document.getElementById('peminjaman-copy-btn');

    var url = endpoint;
    if (method === 'GET') {
        var qs = peminjamanParams.filter(function(p){ return p.key && p.value; }).map(function(p){ return encodeURIComponent(p.key) + '=' + encodeURIComponent(p.value); }).join('&');
        if (qs) url += '?' + qs;
    }

    resBody.innerHTML = '<div style="display:flex;align-items:center;gap:8px;color:var(--text-muted)"><div class="spinner"></div> Sending request...</div>';
    statBadge.style.display = 'none';
    timeBadge.style.display = 'none';
    copyBtn.style.display   = 'none';

    var start = Date.now();
    try {
        var opts = { method: method, headers: { 'Accept': 'application/json' } };
        if (method !== 'GET') {
            var bodyRaw = document.getElementById('peminjaman-body-input').value.trim();
            opts.headers['Content-Type'] = 'application/json';
            opts.body = bodyRaw || '{}';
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
            resBody.innerHTML = '<pre style="margin:0;white-space:pre-wrap;word-break:break-all">' + peminjamanSyntaxHighlight(JSON.stringify(json, null, 2)) + '</pre>';
        } catch(ex) {
            resBody.innerHTML = '<pre style="margin:0;color:var(--red);white-space:pre-wrap">' + peminjamanEscapeHtml(text) + '</pre>';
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
        resBody.innerHTML = '<pre style="margin:0;color:var(--red)">' + peminjamanEscapeHtml(e.message) + '</pre>';
    }
}

function copyPeminjamanResponse() {
    var btn = document.getElementById('peminjaman-copy-btn');
    navigator.clipboard.writeText(btn.dataset.raw || '').then(function() {
        btn.textContent = 'Copied!';
        setTimeout(function(){ btn.textContent = 'Copy'; }, 1500);
    });
}

function peminjamanSyntaxHighlight(json) {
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

function peminjamanEscapeHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── INIT LANGSUNG TANPA DOMContentLoaded ─────────────────────
setTimeout(function() {
    peminjamanParams = [{ key: 'tahun', value: '', placeholder: '2026 (kosong = semua)' }];
    renderPeminjamanParams();
}, 0);
</script>