<?php
// ============================================================
//  KELOLA_KEY.PHP — Halaman Admin Kelola Kunci Akses
//  Lokasi: kelola_key.php (root web)
//  Akses: hanya role 'manager'
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/apikey.php';

// Paksa login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Paksa hanya manager
if (!isManager()) {
    header('Location: index.php');
    exit;
}

// ── Proses aksi POST ─────────────────────────────────────────
$aksiPesan = '';
$aksiTipe  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi     = $_POST['aksi']     ?? '';
    $username = $_POST['username'] ?? '';

    if ($aksi === 'toggle' && $username !== '') {
        $res = apikeyToggle($username);
        $aksiPesan = $res['pesan'];
        $aksiTipe  = $res['ok'] ? 'success' : 'error';

    } elseif ($aksi === 'reset_key' && $username !== '') {
        $res = apikeyRevoke($username);
        $aksiPesan = $res['pesan'];
        $aksiTipe  = $res['ok'] ? 'success' : 'error';

    } elseif ($aksi === 'set_cooldown') {
        $menit = (int) ($_POST['cooldown_menit'] ?? 10);
        $menit = max(1, min(60, $menit));
        apikeySetCooldown($menit);
        $aksiPesan = "Cooldown regenerasi berhasil diubah menjadi <strong>{$menit} menit</strong>.";
        $aksiTipe  = 'success';
    }
}

// ── Ambil data ───────────────────────────────────────────────
$allKeys   = apikeyGetAll();
$config    = apikeyGetConfig();
$pageTitle = 'Kelola Kunci Akses';

// ── Statistik ────────────────────────────────────────────────
$totalUser     = count($allKeys);
$totalAktif    = 0;
$totalNonaktif = 0;
$totalCooldown = 0;
foreach ($allKeys as $info) {
    if ($info['aktif'])          $totalAktif++;
    else                         $totalNonaktif++;
    if ($info['dalam_cooldown']) $totalCooldown++;
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Kunci Akses — Dashboard Perpustakaan PNUP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root, [data-theme="dark"] {
    --bg:         #0f1117;
    --bg2:        #16191f;
    --bg3:        #1e2229;
    --border:     #2a2f3a;
    --primary:    #c9a84c;
    --primary-lt: #e8c97a;
    --text:       #e8e4dc;
    --text-muted: #8a8f9c;
    --green:      #4caf82;
    --red:        #e05c5c;
    --orange:     #e8934c;
    --blue:       #5c9ee0;
    --purple:     #9b7fe8;
    --radius:     12px;
    --shadow:     0 4px 24px rgba(0,0,0,0.4);
    --font-head:  'Playfair Display', Georgia, serif;
    --font-body:  'DM Sans', system-ui, sans-serif;
}

[data-theme="light"] {
    --bg:         #f4f6fb;
    --bg2:        #ffffff;
    --bg3:        #eef0f5;
    --border:     #d4d8e2;
    --primary:    #b8922e;
    --primary-lt: #c9a84c;
    --text:       #1a1d24;
    --text-muted: #6b7280;
    --green:      #2d9e6b;
    --red:        #dc3545;
    --orange:     #d4722a;
    --blue:       #2f7fc0;
    --purple:     #7c5cbf;
    --shadow:     0 4px 24px rgba(0,0,0,0.08);
}

body {
    font-family: var(--font-body);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    font-size: 14px;
    line-height: 1.6;
}

.topbar {
    background: var(--bg2);
    border-bottom: 1px solid var(--border);
    padding: 14px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
    gap: 12px;
}

.topbar-left { display: flex; align-items: center; gap: 14px; }

.topbar-title {
    font-family: var(--font-head);
    font-size: 18px;
    color: var(--text);
}

.topbar-badge {
    background: rgba(92,158,224,.15);
    color: var(--blue);
    border: 1px solid rgba(92,158,224,.3);
    border-radius: 20px;
    padding: 2px 10px;
    font-size: 11px;
    font-weight: 600;
}

.topbar-right { display: flex; align-items: center; gap: 10px; }

.btn {
    padding: 7px 16px;
    border-radius: 8px;
    font-family: var(--font-body);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all .2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-ghost  { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
.btn-ghost:hover { background: var(--bg3); color: var(--text); }
.btn-logout { background: transparent; color: var(--red); border: 1px solid rgba(224,92,92,.3); }
.btn-logout:hover { background: rgba(224,92,92,.1); }
.btn-primary { background: var(--primary); color: #0f1117; }
.btn-primary:hover { background: var(--primary-lt); }
.btn-red    { background: rgba(224,92,92,.12); color: var(--red); border: 1px solid rgba(224,92,92,.25); font-size: 11px; padding: 5px 12px; }
.btn-red:hover { background: rgba(224,92,92,.22); }
.btn-orange { background: rgba(232,147,76,.12); color: var(--orange); border: 1px solid rgba(232,147,76,.25); font-size: 11px; padding: 5px 12px; }
.btn-orange:hover { background: rgba(232,147,76,.22); }
.btn-green  { background: rgba(76,175,130,.12); color: var(--green); border: 1px solid rgba(76,175,130,.25); font-size: 11px; padding: 5px 12px; }
.btn-green:hover { background: rgba(76,175,130,.22); }

.content { max-width: 960px; margin: 0 auto; padding: 32px 24px; }

.section-title {
    font-family: var(--font-head);
    font-size: 20px;
    color: var(--text);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-sub { font-size: 12px; color: var(--text-muted); margin-bottom: 24px; }

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.alert-success { background: rgba(76,175,130,.08);  border: 1px solid rgba(76,175,130,.25); color: var(--green); }
.alert-error   { background: rgba(224,92,92,.08);   border: 1px solid rgba(224,92,92,.25);  color: var(--red); }

.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}

.stat-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 18px 20px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--card-color, var(--primary));
}

.stat-val { font-family: var(--font-head); font-size: 30px; line-height: 1; margin-bottom: 4px; }
.stat-lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .06em; }

.box {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    margin-bottom: 24px;
}

.box-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px;
    border-bottom: 1px solid var(--border);
    background: var(--bg3);
}

.box-header h3 {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
}

.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }

.tbl th {
    text-align: left;
    padding: 10px 20px;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
    background: var(--bg3);
}

.tbl td {
    padding: 14px 20px;
    border-top: 1px solid var(--border);
    color: var(--text);
    vertical-align: middle;
}

.tbl tr:hover td { background: rgba(255,255,255,.02); }

.key-display {
    font-family: monospace;
    font-size: 12px;
    color: var(--blue);
    background: var(--bg3);
    padding: 4px 8px;
    border-radius: 6px;
    border: 1px solid var(--border);
    word-break: break-all;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.key-display.inactive { color: var(--red); text-decoration: line-through; opacity: .7; }

.key-copy-btn {
    background: transparent;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    font-size: 12px;
    padding: 2px 4px;
    border-radius: 4px;
    transition: color .15s;
    flex-shrink: 0;
}
.key-copy-btn:hover { color: var(--primary); }

.badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 500; }
.badge-green  { background: rgba(76,175,130,.15);  color: var(--green); }
.badge-red    { background: rgba(224,92,92,.15);   color: var(--red); }
.badge-orange { background: rgba(232,147,76,.15);  color: var(--orange); }
.badge-blue   { background: rgba(92,158,224,.15);  color: var(--blue); }

.cooldown-badge {
    font-size: 11px;
    color: var(--orange);
    background: rgba(232,147,76,.08);
    border: 1px solid rgba(232,147,76,.2);
    border-radius: 20px;
    padding: 2px 8px;
    display: inline-block;
}

.setting-box {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 24px;
    margin-bottom: 24px;
}

.setting-box h3 {
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.setting-box p { font-size: 12px; color: var(--text-muted); margin-bottom: 16px; }

.setting-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

.setting-input {
    background: var(--bg3);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 8px 12px;
    border-radius: 8px;
    font-family: var(--font-body);
    font-size: 13px;
    width: 100px;
    outline: none;
    transition: border-color .2s;
}
.setting-input:focus { border-color: var(--primary); }
.setting-label { font-size: 12px; color: var(--text-muted); }

.action-btns { display: flex; gap: 6px; flex-wrap: wrap; }

.refresh-info { font-size: 11px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }

.refresh-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: var(--green);
    animation: pulse-green 2s ease-in-out infinite;
}

@keyframes pulse-green {
    0%, 100% { opacity: 1; }
    50%       { opacity: .3; }
}

@media (max-width: 700px) {
    .stats-row { grid-template-columns: repeat(2, 1fr); }
    .topbar { padding: 12px 16px; }
    .content { padding: 20px 16px; }
}
</style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
    <div class="topbar-left">
        <span style="font-size:22px">🔑</span>
        <span class="topbar-title">Kelola Kunci Akses</span>
        <span class="topbar-badge">👑 Manager</span>
    </div>
    <div class="topbar-right">
        <div class="refresh-info">
            <div class="refresh-dot"></div>
            <span id="refresh-countdown">Auto-refresh 30s</span>
        </div>
        <a href="token_manager.php" class="btn btn-ghost">⚡ Token Manager</a>
        <a href="index.php" class="btn btn-ghost">← Dashboard</a>
        <span style="font-size:11px;color:var(--text-muted)">
            👤 <?= htmlspecialchars(getLoggedInUser()) ?>
        </span>
        <a href="index.php?action=logout" class="btn btn-logout">🔓 Logout</a>
    </div>
</header>

<!-- CONTENT -->
<div class="content">

    <div class="section-title">🔑 Kelola Kunci Akses Pengguna</div>
    <div class="section-sub">
        Monitor, aktifkan/nonaktifkan, dan perbarui kunci akses semua akun petugas.
        Atur durasi cooldown regenerasi kunci.
    </div>

    <?php if ($aksiPesan): ?>
    <div class="alert alert-<?= $aksiTipe ?>">
        <?= $aksiTipe === 'success' ? '✅' : '⚠️' ?>
        <?= $aksiPesan ?>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card" style="--card-color:var(--blue)">
            <div class="stat-val" style="color:var(--blue)"><?= $totalUser ?></div>
            <div class="stat-lbl">Total Petugas</div>
        </div>
        <div class="stat-card" style="--card-color:var(--green)">
            <div class="stat-val" style="color:var(--green)"><?= $totalAktif ?></div>
            <div class="stat-lbl">Kunci Aktif</div>
        </div>
        <div class="stat-card" style="--card-color:var(--red)">
            <div class="stat-val" style="color:var(--red)"><?= $totalNonaktif ?></div>
            <div class="stat-lbl">Kunci Nonaktif</div>
        </div>
        <div class="stat-card" style="--card-color:var(--orange)">
            <div class="stat-val" style="color:var(--orange)"><?= $totalCooldown ?></div>
            <div class="stat-lbl">Dalam Cooldown</div>
        </div>
    </div>

    <!-- SETTING COOLDOWN -->
    <div class="setting-box">
        <h3>⏱️ Pengaturan Cooldown Regenerasi</h3>
        <p>
            Durasi cooldown yang harus ditunggu petugas setelah melakukan regenerasi kunci akses.
            Saat ini: <strong style="color:var(--primary)"><?= $config['cooldown_menit'] ?> menit</strong>.
        </p>
        <form method="POST" style="display:inline">
            <input type="hidden" name="aksi" value="set_cooldown">
            <div class="setting-row">
                <input type="number"
                       name="cooldown_menit"
                       class="setting-input"
                       value="<?= $config['cooldown_menit'] ?>"
                       min="1" max="60"
                       required>
                <span class="setting-label">menit (1–60)</span>
                <button type="submit" class="btn btn-primary" style="font-size:12px;padding:7px 16px">
                    💾 Simpan
                </button>
            </div>
        </form>
    </div>

    <!-- TABEL KUNCI AKSES -->
    <div class="box">
        <div class="box-header">
            <h3>Daftar Kunci Akses per Pengguna</h3>
        </div>
        <table class="tbl">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Kunci Akses</th>
                    <th>Status</th>
                    <th>Cooldown</th>
                    <th>Terakhir Diperbarui</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($allKeys)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">
                        Belum ada kunci akses terdaftar. Kunci akan muncul setelah petugas pertama kali login.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($allKeys as $uname => $info):
                    $aktif     = $info['aktif'];
                    $key       = $info['key'];
                    $cooldown  = $info['dalam_cooldown'];
                    $sisaDetik = $info['cooldown_sisa'];
                    $lastRegen = $info['last_regen'];
                    $menit     = (int) floor($sisaDetik / 60);
                    $detik     = (int) ($sisaDetik % 60);
                    $regenText = $lastRegen
                        ? date('d M Y H:i', $lastRegen)
                        : '—';
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($uname) ?></strong></td>
                    <td>
                        <div class="key-display <?= !$aktif ? 'inactive' : '' ?>">
                            <span><?= htmlspecialchars(substr($key, 0, 16)) ?>...</span>
                            <?php if ($aktif): ?>
                            <button class="key-copy-btn"
                                    onclick="copyKey(<?= htmlspecialchars(json_encode($key)) ?>, this)"
                                    title="Salin kunci akses">
                                📋
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($aktif): ?>
                            <span class="badge badge-green">✅ Aktif</span>
                        <?php else: ?>
                            <span class="badge badge-red">⛔ Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($cooldown): ?>
                            <span class="cooldown-badge"
                                  data-sisa="<?= $sisaDetik ?>">
                                ⏳ <?= $menit ?>m <?= $detik ?>d
                            </span>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12px;color:var(--text-muted)"><?= $regenText ?></td>
                    <td>
                        <div class="action-btns">
                            <!-- Toggle aktif/nonaktif -->
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> kunci akses <?= htmlspecialchars($uname) ?>?')">
                                <input type="hidden" name="aksi"     value="toggle">
                                <input type="hidden" name="username" value="<?= htmlspecialchars($uname) ?>">
                                <button type="submit" class="btn <?= $aktif ? 'btn-red' : 'btn-green' ?>">
                                    <?= $aktif ? '⛔ Nonaktifkan' : '✅ Aktifkan' ?>
                                </button>
                            </form>
                            <!-- Reset & generate ulang kunci -->
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Perbarui kunci akses <?= htmlspecialchars($uname) ?>? Kunci lama langsung tidak berlaku.')">
                                <input type="hidden" name="aksi"     value="reset_key">
                                <input type="hidden" name="username" value="<?= htmlspecialchars($uname) ?>">
                                <button type="submit" class="btn btn-orange">
                                    🔄 Perbarui Kunci
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div><!-- /content -->

<script>
function copyKey(key, btn) {
    navigator.clipboard.writeText(key).then(function() {
        var orig = btn.textContent;
        btn.textContent = '✅';
        setTimeout(function() { btn.textContent = orig; }, 1500);
    });
}

document.querySelectorAll('.cooldown-badge[data-sisa]').forEach(function(el) {
    var sisa = parseInt(el.getAttribute('data-sisa'), 10);
    var interval = setInterval(function() {
        sisa--;
        if (sisa <= 0) {
            clearInterval(interval);
            el.style.display = 'none';
            return;
        }
        var m = Math.floor(sisa / 60);
        var s = sisa % 60;
        el.textContent = '⏳ ' + m + 'm ' + s + 'd';
    }, 1000);
});

var refreshSisa = 30;
var refreshEl   = document.getElementById('refresh-countdown');
setInterval(function() {
    refreshSisa--;
    if (refreshEl) refreshEl.textContent = 'Auto-refresh ' + refreshSisa + 's';
    if (refreshSisa <= 0) location.reload();
}, 1000);

(function() {
    var saved = localStorage.getItem('pnup_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
})();
</script>

</body>
</html>