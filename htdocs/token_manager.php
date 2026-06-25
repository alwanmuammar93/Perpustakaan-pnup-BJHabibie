<?php
// ============================================================
//  TOKEN_MANAGER.PHP — Halaman Manager Token
//  Lokasi: token_manager.php (root web)
//  Akses: hanya role 'manager'
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/token.php';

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

// ── Proses aksi reset ────────────────────────────────────────
$aksiPesan = '';
$aksiTipe  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi     = $_POST['aksi']     ?? '';
    $username = $_POST['username'] ?? '';

    if ($aksi === 'reset_one' && $username !== '') {
        if (resetTokenUser($username)) {
            $aksiPesan = "Token <strong>" . htmlspecialchars($username) . "</strong> berhasil direset ke 10.";
            $aksiTipe  = 'success';
        } else {
            $aksiPesan = "User <strong>" . htmlspecialchars($username) . "</strong> tidak ditemukan.";
            $aksiTipe  = 'error';
        }
    } elseif ($aksi === 'reset_all') {
        resetAllTokens();
        $aksiPesan = "Semua token berhasil direset ke 10.";
        $aksiTipe  = 'success';
    }
}

// ── Ambil data semua token ───────────────────────────────────
$allTokens = getAllTokenInfo();
$pageTitle = 'Token Manager';
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Token Manager — Dashboard Perpustakaan PNUP</title>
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

/* ── TOPBAR ── */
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

.topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.topbar-title {
    font-family: var(--font-head);
    font-size: 18px;
    color: var(--text);
}

.topbar-badge {
    background: rgba(155,127,232,.15);
    color: var(--purple);
    border: 1px solid rgba(155,127,232,.3);
    border-radius: 20px;
    padding: 2px 10px;
    font-size: 11px;
    font-weight: 600;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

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

.btn-ghost {
    background: transparent;
    color: var(--text-muted);
    border: 1px solid var(--border);
}
.btn-ghost:hover { background: var(--bg3); color: var(--text); }

.btn-logout {
    background: transparent;
    color: var(--red);
    border: 1px solid rgba(224,92,92,.3);
}
.btn-logout:hover { background: rgba(224,92,92,.1); }

.btn-primary {
    background: var(--primary);
    color: #0f1117;
}
.btn-primary:hover { background: var(--primary-lt); }

.btn-red {
    background: rgba(224,92,92,.12);
    color: var(--red);
    border: 1px solid rgba(224,92,92,.25);
}
.btn-red:hover { background: rgba(224,92,92,.22); }

.btn-green {
    background: rgba(76,175,130,.12);
    color: var(--green);
    border: 1px solid rgba(76,175,130,.25);
}
.btn-green:hover { background: rgba(76,175,130,.22); }

/* ── CONTENT ── */
.content {
    max-width: 900px;
    margin: 0 auto;
    padding: 32px 24px;
}

.section-title {
    font-family: var(--font-head);
    font-size: 20px;
    color: var(--text);
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-sub {
    font-size: 12px;
    color: var(--text-muted);
    margin-bottom: 24px;
}

/* ── ALERT ── */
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

/* ── STATS ROW ── */
.stats-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}

.stat-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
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

.stat-val {
    font-family: var(--font-head);
    font-size: 32px;
    line-height: 1;
    margin-bottom: 4px;
}

.stat-lbl {
    font-size: 11px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
}

/* ── USER TABLE ── */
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

/* Progress bar token */
.token-progress {
    display: flex;
    align-items: center;
    gap: 10px;
}

.token-bar-wrap {
    flex: 1;
    background: var(--bg3);
    border-radius: 20px;
    height: 6px;
    overflow: hidden;
    min-width: 80px;
}

.token-bar {
    height: 100%;
    border-radius: 20px;
    transition: width .4s ease;
}

.bar-full   { background: var(--green); }
.bar-mid    { background: var(--primary); }
.bar-low    { background: var(--orange); }
.bar-empty  { background: var(--red); animation: pulse-red 1s ease-in-out infinite; }

@keyframes pulse-red {
    0%, 100% { opacity: 1; }
    50%       { opacity: .4; }
}

.token-text {
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
    min-width: 42px;
    text-align: right;
}

.badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}
.badge-manager { background: rgba(155,127,232,.15); color: var(--purple); }
.badge-user    { background: rgba(92,158,224,.15);  color: var(--blue); }
.badge-ok      { background: rgba(76,175,130,.15);  color: var(--green); }
.badge-empty   { background: rgba(224,92,92,.15);   color: var(--red); }
.badge-low     { background: rgba(232,147,76,.15);  color: var(--orange); }

/* ── RESET ALL BOX ── */
.danger-box {
    background: rgba(224,92,92,.04);
    border: 1px solid rgba(224,92,92,.2);
    border-radius: var(--radius);
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.danger-box-text h4 {
    font-size: 14px;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 4px;
}

.danger-box-text p {
    font-size: 12px;
    color: var(--text-muted);
}

/* ── COUNTDOWN ── */
.countdown {
    font-size: 11px;
    color: var(--red);
    margin-top: 3px;
    font-variant-numeric: tabular-nums;
}

/* ── AUTO REFRESH indicator ── */
.refresh-info {
    font-size: 11px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
}

.refresh-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--green);
    animation: pulse-green 2s ease-in-out infinite;
}

@keyframes pulse-green {
    0%, 100% { opacity: 1; }
    50%       { opacity: .3; }
}

@media (max-width: 600px) {
    .stats-row { grid-template-columns: 1fr; }
    .topbar { padding: 12px 16px; }
    .content { padding: 20px 16px; }
    .danger-box { flex-direction: column; align-items: flex-start; }
}
</style>
</head>
<body>

<?php
// ── Hitung statistik ─────────────────────────────────────────
$totalUser   = count($allTokens);
$tokenHabis  = 0;
$tokenRendah = 0;
foreach ($allTokens as $info) {
    if ($info['habis'])          $tokenHabis++;
    elseif ($info['sisa'] <= 3) $tokenRendah++;
}
?>

<!-- TOPBAR -->
<header class="topbar">
    <div class="topbar-left">
        <span style="font-size:22px">⚡</span>
        <span class="topbar-title">Token Manager</span>
        <span class="topbar-badge">👑 Manager</span>
    </div>
    <div class="topbar-right">
        <div class="refresh-info">
            <div class="refresh-dot"></div>
            <span id="refresh-countdown">Auto-refresh 30s</span>
        </div>
        <a href="kelola_key.php" class="btn btn-ghost" style="color:var(--blue);border-color:rgba(92,158,224,.3)">🔑 API Manager</a>
        <a href="index.php" class="btn btn-ghost">← Dashboard</a>
        <span style="font-size:11px;color:var(--text-muted)">
            👤 <?= htmlspecialchars(getLoggedInUser()) ?>
        </span>
        <a href="index.php?action=logout" class="btn btn-logout">🔓 Logout</a>
    </div>
</header>

<!-- CONTENT -->
<div class="content">

    <div class="section-title">⚡ Kelola Token Pengguna</div>
    <div class="section-sub">
        Monitor dan reset token semua akun yang terdaftar. Token berkurang setiap POST/PUT/DELETE request.
    </div>

    <?php if ($aksiPesan): ?>
    <div class="alert alert-<?= $aksiTipe ?>">
        <?= $aksiTipe === 'success' ? '✅' : '⚠️' ?>
        <?= $aksiPesan ?>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card" style="--card-color: var(--blue)">
            <div class="stat-val" style="color:var(--blue)"><?= $totalUser ?></div>
            <div class="stat-lbl">Total Pengguna</div>
        </div>
        <div class="stat-card" style="--card-color: var(--orange)">
            <div class="stat-val" style="color:var(--orange)"><?= $tokenRendah ?></div>
            <div class="stat-lbl">Token Rendah (≤3)</div>
        </div>
        <div class="stat-card" style="--card-color: var(--red)">
            <div class="stat-val" style="color:var(--red)"><?= $tokenHabis ?></div>
            <div class="stat-lbl">Token Habis</div>
        </div>
    </div>

    <!-- TABEL USER TOKEN -->
    <div class="box">
        <div class="box-header">
            <h3>Status Token per Pengguna</h3>
        </div>
        <table class="tbl">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Sisa Token</th>
                    <th>Status</th>
                    <th>Reset Dalam</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($allTokens)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">
                        Belum ada pengguna yang tercatat. Token akan muncul setelah user pertama kali login.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($allTokens as $uname => $info):
                    $sisa  = $info['sisa'];
                    $maks  = $info['maks'];
                    $habis = $info['habis'];
                    $pct   = $maks > 0 ? round(($sisa / $maks) * 100) : 0;

                    if ($habis)        { $barClass = 'bar-empty'; $badgeClass = 'badge-empty'; $badgeText = '🚫 Habis'; }
                    elseif ($sisa <= 3) { $barClass = 'bar-low';   $badgeClass = 'badge-low';   $badgeText = '⚠️ Rendah'; }
                    elseif ($sisa <= 6) { $barClass = 'bar-mid';   $badgeClass = 'badge-ok';    $badgeText = '🟡 Sedang'; }
                    else                { $barClass = 'bar-full';  $badgeClass = 'badge-ok';    $badgeText = '✅ Aman'; }

                    // Hitung countdown reset
                    $resetText = '—';
                    $resetAttr = '';
                    if ($habis && $info['reset_in'] !== null) {
                        $ri    = (int) $info['reset_in'];
                        $menit = (int) floor($ri / 60);
                        $detik = (int) ($ri % 60);
                        $resetText = "{$menit}m {$detik}d";
                        $resetAttr = 'data-reset-in="' . $ri . '"';
                    }
                ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($uname) ?></strong>
                    </td>
                    <td>
                        <?php if ($uname === getLoggedInUser()): ?>
                            <span class="badge badge-manager">👑 Manager (Anda)</span>
                        <?php else: ?>
                            <span class="badge badge-user">👤 User</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="token-progress">
                            <div class="token-bar-wrap">
                                <div class="token-bar <?= $barClass ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                            <span class="token-text" style="color:<?= $habis ? 'var(--red)' : ($sisa <= 3 ? 'var(--orange)' : 'var(--green)') ?>">
                                <?= $sisa ?>/<?= $maks ?>
                            </span>
                        </div>
                    </td>
                    <td>
                        <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                    </td>
                    <td>
                        <?php if ($habis && $info['reset_in'] !== null): ?>
                            <div class="countdown" <?= $resetAttr ?> id="countdown-<?= htmlspecialchars($uname) ?>">
                                <?= $resetText ?>
                            </div>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline"
                              onsubmit="return confirm('Reset token <?= htmlspecialchars($uname) ?> ke 10?')">
                            <input type="hidden" name="aksi"     value="reset_one">
                            <input type="hidden" name="username" value="<?= htmlspecialchars($uname) ?>">
                            <button type="submit" class="btn btn-green" style="font-size:11px;padding:5px 12px">
                                ↺ Reset
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- RESET SEMUA -->
    <div class="danger-box">
        <div class="danger-box-text">
            <h4>🔄 Reset Semua Token</h4>
            <p>Reset token seluruh pengguna sekaligus menjadi 10. Gunakan dengan bijak.</p>
        </div>
        <form method="POST"
              onsubmit="return confirm('Reset token SEMUA pengguna ke 10? Aksi ini tidak bisa dibatalkan.')">
            <input type="hidden" name="aksi" value="reset_all">
            <button type="submit" class="btn btn-red">
                🔄 Reset Semua Token
            </button>
        </form>
    </div>

</div><!-- /content -->

<script>
// ── Auto refresh halaman setiap 30 detik ─────────────────────
var refreshSisa = 30;
var refreshEl   = document.getElementById('refresh-countdown');

setInterval(function() {
    refreshSisa--;
    if (refreshEl) refreshEl.textContent = 'Auto-refresh ' + refreshSisa + 's';
    if (refreshSisa <= 0) {
        location.reload();
    }
}, 1000);

// ── Countdown timer per user ─────────────────────────────────
// Update detik tersisa reset token tiap detik
document.querySelectorAll('.countdown[data-reset-in]').forEach(function(el) {
    var sisa = parseInt(el.getAttribute('data-reset-in'), 10);
    var interval = setInterval(function() {
        sisa--;
        if (sisa <= 0) {
            el.textContent = 'Sebentar lagi...';
            clearInterval(interval);
            setTimeout(function() { location.reload(); }, 2000);
            return;
        }
        var m = Math.floor(sisa / 60);
        var s = sisa % 60;
        el.textContent = m + 'm ' + s + 'd';
    }, 1000);
});

// ── Terapkan tema tersimpan ───────────────────────────────────
(function() {
    var saved = localStorage.getItem('pnup_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
})();
</script>

</body>
</html>