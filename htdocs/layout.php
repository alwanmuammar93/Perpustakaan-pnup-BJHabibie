<?php
// ============================================================
//  LAYOUT.PHP — Shared Shell: Sidebar + Topbar + CSS
//  Dipanggil oleh index.php dan import.php
// ============================================================

$pageTitle    = $pageTitle    ?? APP_NAME;
$activePage   = $activePage   ?? '';
$dbOk         = $dbOk         ?? false;
$tahunList    = $tahunList    ?? [];
$tahunDefault = $tahunDefault ?? (int)date('Y');
$showFilter   = $showFilter   ?? true;
$showRefresh  = $showRefresh  ?? true;
$extraHeadHtml= $extraHeadHtml?? '';

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool { return false; }
    function getLoggedInUser(): string { return ''; }
}
$_layoutLoggedIn = isLoggedIn();
$_layoutUser     = getLoggedInUser();

// ── Ambil info token jika user sudah login ───────────────────
$_tokenInfo = null;
if ($_layoutLoggedIn) {
    $tokenFile = __DIR__ . '/includes/token.php';
    if (file_exists($tokenFile)) {
        require_once $tokenFile;
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_tokenInfo = getTokenInfo();
    }
}

// ── Ambil info API Key jika user adalah role 'user' (petugas) ─
$_apikeyInfo = null;
if ($_layoutLoggedIn) {
    $role = function_exists('getLoggedInRole') ? getLoggedInRole() : 'user';
    if ($role === 'user') {
        $apikeyFile = __DIR__ . '/includes/apikey.php';
        if (file_exists($apikeyFile)) {
            require_once $apikeyFile;
            $_apikeyInfo = apikeyGetInfo($_layoutUser);
        }
    }
}

// ── Ambil role untuk keperluan sidebar ───────────────────────
$_layoutRole = function_exists('getLoggedInRole') ? getLoggedInRole() : '';

$navItems = [
    ['dashboard',        '🏠', 'Overview',           'index.php',              'Analitik'],
    ['kunjungan',        '📊', 'Tren Kunjungan',      'index.php#kunjungan',    'Analitik'],
    ['peminjaman',       '📖', 'Peminjaman Buku',     'index.php#peminjaman',   'Analitik'],
    ['anggota',          '👥', 'Keanggotaan',         'index.php#anggota',      'Analitik'],
    ['kalender',         '🗓️', 'Kalender Akademik',   'index.php#kalender',     'Analitik'],
    ['forecasting',      '🔮', 'Forecasting',         'index.php#forecasting',  'Analitik'],
    ['olap_rollup',      '📉', 'Roll Up / Drill Down','index.php#olap_rollup',  'OLAP'],
    ['olap_pivot',       '🔀', 'Pivot / Cube',        'index.php#olap_pivot',   'OLAP'],
    ['olap_dice',        '🎲', 'Dice (Multi-Filter)', 'index.php#olap_dice',    'OLAP'],
    ['tabel_kunjungan',  '📋', 'Tabel Kunjungan',     'index.php#tabel_kunjungan',  'Data'],
    ['tabel_peminjaman', '📋', 'Tabel Peminjaman',    'index.php#tabel_peminjaman', 'Data'],
    ['import',           '⬆️', 'Import Data',         'import.php',             'Kelola'],
];

$protectedPages = ['tabel_kunjungan', 'tabel_peminjaman'];
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

<!-- ── CSS Utama ── -->
<link rel="stylesheet" href="static/css/main.css?v=3">

<!-- ── CSS tambahan: API Key modal + Admin nav ── -->
<style>
/* ===== API KEY INDICATOR ===== */
.apikey-indicator {
    display: flex;
    align-items: center;
    gap: 7px;
    background: rgba(74,158,202,0.08);
    border: 1px solid rgba(74,158,202,0.2);
    border-radius: 7px;
    padding: 5px 10px;
    font-size: 12px;
    font-family: var(--font-body);
    white-space: nowrap;
    cursor: pointer;
    position: relative;
    transition: border-color .2s;
}

.apikey-indicator:hover { border-color: rgba(74,158,202,.5); }
.apikey-indicator.inactive { border-color: rgba(224,120,120,.4); color: var(--red); }

.apikey-key-text {
    font-family: monospace;
    font-size: 11px;
    color: var(--blue);
    max-width: 110px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.apikey-indicator.inactive .apikey-key-text { color: var(--red); }

/* ===== API KEY MODAL ===== */
.apikey-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.65);
    z-index: 300;
    align-items: center;
    justify-content: center;
}

.apikey-modal-overlay.show {
    display: flex;
}

.apikey-modal {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 28px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 8px 40px rgba(0,0,0,.55);
    position: relative;
}

/* Strip aksen atas modal — biru institusional */
.apikey-modal::before {
    content: '';
    display: block;
    height: 3px;
    background: linear-gradient(90deg, #1a6090, #4a9eca, #4caf82);
    border-radius: var(--radius) var(--radius) 0 0;
    margin: -28px -28px 24px;
}

.apikey-modal-title {
    font-family: var(--font-head);
    font-size: 17px;
    color: var(--text);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.apikey-modal-sub {
    font-size: 12px;
    color: var(--text-muted);
    margin-bottom: 20px;
    line-height: 1.6;
}

.apikey-modal-close {
    position: absolute;
    top: 16px;
    right: 16px;
    background: transparent;
    border: none;
    color: var(--text-muted);
    font-size: 18px;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    transition: background .15s;
}

.apikey-modal-close:hover { background: var(--bg3); color: var(--text); }

.apikey-key-box {
    background: var(--bg3);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 16px;
}

.apikey-key-full {
    font-family: monospace;
    font-size: 13px;
    color: var(--blue);
    word-break: break-all;
    flex: 1;
}

.apikey-key-full.inactive { color: var(--red); text-decoration: line-through; }

.apikey-copy-btn {
    background: var(--grad-primary);
    color: #fff;
    border: none;
    padding: 5px 12px;
    border-radius: 6px;
    font-family: var(--font-body);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: opacity .2s;
    flex-shrink: 0;
}

.apikey-copy-btn:hover { opacity: .85; }
.apikey-copy-btn:disabled { background: var(--border); color: var(--text-muted); cursor: not-allowed; opacity: 1; }

.apikey-usage-box {
    background: rgba(74,158,202,.06);
    border: 1px solid rgba(74,158,202,.2);
    border-left: 3px solid var(--blue);
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 12px;
    color: var(--text-muted);
    margin-bottom: 16px;
    line-height: 1.8;
}

.apikey-usage-box code {
    background: var(--bg3);
    color: var(--blue);
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 11px;
    word-break: break-all;
}

.apikey-inactive-alert {
    background: rgba(224,120,120,.08);
    border: 1px solid rgba(224,120,120,.25);
    border-left: 3px solid var(--red);
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 12px;
    color: var(--red);
    margin-bottom: 16px;
    display: none;
}

.apikey-inactive-alert.show { display: block; }

.apikey-regen-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.apikey-regen-btn {
    background: rgba(74,158,202,.1);
    color: var(--blue);
    border: 1px solid rgba(74,158,202,.3);
    padding: 7px 16px;
    border-radius: 7px;
    font-family: var(--font-body);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s;
    white-space: nowrap;
}

.apikey-regen-btn:hover { background: rgba(74,158,202,.2); }
.apikey-regen-btn:disabled {
    background: var(--bg3);
    color: var(--text-muted);
    border-color: var(--border);
    cursor: not-allowed;
}

.apikey-cooldown-text {
    font-size: 11px;
    color: var(--orange);
    display: none;
}

.apikey-cooldown-text.show { display: block; }

/* ===== ADMIN NAV ITEMS ===== */
.nav-item.nav-admin {
    color: rgba(139,126,200,0.7);
}
.nav-item.nav-admin:hover {
    background: rgba(139,126,200,.08);
    color: var(--purple);
    padding-left: 16px;
}
.nav-item.active.nav-admin {
    background: rgba(139,126,200,.12);
    color: var(--purple);
    border-left-color: var(--purple);
}
</style>

<?= $extraHeadHtml ?>

</head>
<body>

<div class="wrapper">

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">

    <!-- Logo / Identitas Institusi -->
    <div class="sidebar-logo">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <img src="static/img/logo-pnup.png" 
     alt="Logo PNUP" 
     style="width:38px;height:38px;object-fit:contain;border-radius:6px;">
            <div>
                <div class="logo-badge">PNUP · Library</div>
                <h1 style="margin-top:3px;">Perpustakaan<br>PNUP</h1>
            </div>
        </div>
        <!-- Garis pemisah tipis dekoratif -->
        <div style="height:1px;background:linear-gradient(90deg,rgba(74,158,202,0.3),rgba(76,175,130,0.2),transparent);margin-bottom:10px;"></div>
        <p style="display:flex;align-items:center;gap:6px;">
            <span style="display:inline-block;width:5px;height:5px;border-radius:50%;background:#4caf82;box-shadow:0 0 5px #4caf82;flex-shrink:0;"></span>
            Data Warehouse Dashboard
        </p>
    </div>

    <nav id="sidebar-nav">
        <?php
        $currentSection = '';
        foreach ($navItems as [$id, $icon, $label, $href, $section]):
            if ($section !== $currentSection):
                $currentSection = $section;
        ?>
        <div class="nav-section">
            <span class="nav-label"><?= htmlspecialchars($section) ?></span>
        <?php endif; ?>

        <?php
            $isActive    = ($activePage === $id);
            $extraClass  = ($section === 'Kelola') ? ' nav-kelola' : '';
            $isProtected = in_array($id, $protectedPages);
            if ($isProtected) {
                $extraClass .= ' nav-protected';
                if ($_layoutLoggedIn) $extraClass .= ' nav-unlocked';
            }
            $isSPA    = ($id !== 'import' && str_starts_with($href, 'index.php'));
            $dataAttr = $isSPA ? ' data-page="' . $id . '"' : '';
        ?>
            <a href="<?= htmlspecialchars($href) ?>"
               class="nav-item<?= $isActive ? ' active' : '' ?><?= $extraClass ?>"
               id="nav-<?= $id ?>"
               <?= $dataAttr ?>>
                <span class="icon"><?= $icon ?></span>
                <?= htmlspecialchars($label) ?>
                <?php if ($isProtected): ?>
                    <?php if ($_layoutLoggedIn): ?>
                        <span class="lock-icon" title="Sudah login">🔓</span>
                    <?php else: ?>
                        <span class="lock-icon" title="Perlu login">🔒</span>
                    <?php endif; ?>
                <?php endif; ?>
            </a>

        <?php if ($id === 'tabel_peminjaman' || $id === 'import'): ?>
        </div><!-- /nav-section -->
        <?php endif; ?>

        <?php endforeach; ?>

        <?php
        // ── Menu Admin — hanya tampil jika login sebagai manager ──
        if ($_layoutLoggedIn && $_layoutRole === 'manager'):
        ?>
        <div class="nav-section">
            <span class="nav-label">Admin</span>
            <a href="token_manager.php"
               class="nav-item nav-admin<?= ($activePage === 'token_manager') ? ' active' : '' ?>">
                <span class="icon">⚡</span>
                Token Manager
            </a>
            <a href="kelola_key.php"
               class="nav-item nav-admin<?= ($activePage === 'kelola_key') ? ' active' : '' ?>">
                <span class="icon">🔑</span>
                Kelola API Key
            </a>
        </div>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <div class="db-status">
            <div class="db-dot <?= $dbOk ? 'ok' : 'err' ?>"></div>
            <span><?= $dbOk ? 'Supabase Terhubung' : 'Koneksi Gagal' ?></span>
        </div>

        <!-- ===== THEME TOGGLE ===== -->
        <div class="theme-toggle">
            <span class="theme-icon" id="theme-icon">🌙</span>
            <span class="theme-toggle-label" id="theme-label">Mode Gelap</span>
            <label class="theme-switch">
                <input type="checkbox" id="theme-checkbox" onchange="toggleTheme()">
                <div class="theme-switch-track">
                    <div class="theme-switch-thumb"></div>
                </div>
            </label>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;">
            <span>PNUP &copy; <?= date('Y') ?></span>
            <span style="font-size:10px;opacity:.4;letter-spacing:.06em;text-transform:uppercase;">v3.0</span>
        </div>
    </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- ===== MAIN ===== -->
<div class="main">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">☰</button>
            <span class="topbar-title" id="topbar-title"><?= htmlspecialchars($pageTitle) ?></span>
        </div>

        <div class="topbar-right">
            <?php if ($showFilter && !empty($tahunList)): ?>
            <div class="filter-group">
                <label for="filter-tahun">Tahun</label>
                <select class="filter-select" id="filter-tahun" onchange="onTahunChange()">
                    <option value="0">Semua</option>
                    <?php foreach ($tahunList as $t): ?>
                    <option value="<?= (int)$t ?>"
                        <?= ((int)$t === (int)$tahunDefault) ? 'selected' : '' ?>>
                        <?= (int)$t ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if ($showRefresh && $activePage !== 'import'): ?>
            <button class="btn-refresh" onclick="refreshAll()">↻ Refresh</button>
            <?php endif; ?>

            <?php if ($activePage === 'import'): ?>
            <a href="index.php" class="btn-topbar-ghost">← Dashboard</a>
            <?php else: ?>
            <a href="import.php" class="btn-topbar-ghost">⬆️ Import</a>
            <?php endif; ?>

            <?php if ($_layoutLoggedIn && $_tokenInfo !== null): ?>
            <?php
                $sisa  = $_tokenInfo['sisa'];
                $maks  = $_tokenInfo['maks'];
                $habis = $_tokenInfo['habis'];
                $pct   = $maks > 0 ? round(($sisa / $maks) * 100) : 0;

                if ($habis)         $tkClass = 'token-empty';
                elseif ($sisa <= 3) $tkClass = 'token-low';
                elseif ($sisa <= 6) $tkClass = 'token-mid';
                else                $tkClass = 'token-full';

                if ($habis)         $tkIcon = '🚫';
                elseif ($sisa <= 3) $tkIcon = '⚠️';
                else                $tkIcon = '⚡';

                if ($habis && $_tokenInfo['reset_in'] !== null) {
                    $ri    = $_tokenInfo['reset_in'];
                    $menit = (int) floor($ri / 60);
                    $detik = (int) ($ri % 60);
                    $resetText = "Isi ulang dalam: <strong>{$menit}m {$detik}d</strong>";
                } else {
                    $resetText = "Gunakan untuk POST / PUT / DELETE";
                }
            ?>
            <div class="token-indicator <?= $tkClass ?>" id="token-indicator" title="Token API">
                <span><?= $tkIcon ?></span>
                <span class="token-label-text">Token</span>
                <span id="token-count"><strong><?= $sisa ?></strong>/<?= $maks ?></span>
                <div class="token-bar-wrap">
                    <div class="token-bar" id="token-bar" style="width:<?= $pct ?>%"></div>
                </div>
                <div class="token-tooltip">
                    <div>Sisa token: <strong><?= $sisa ?>/<?= $maks ?></strong></div>
                    <div><?= $resetText ?></div>
                    <div style="margin-top:4px;font-size:10px;opacity:.7">
                        Setiap request HTTP mengurangi 1 token.<br>
                        Token penuh kembali setelah 1 jam saat habis.
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php
            // ── API KEY INDICATOR — hanya untuk role 'user' (petugas) ──
            if ($_layoutLoggedIn && $_apikeyInfo !== null):
                $akAktif     = $_apikeyInfo['aktif'];
                $akKey       = $_apikeyInfo['key'];
                $akKeyMasked = substr($akKey, 0, 10) . '...';
                $akCooldown  = $_apikeyInfo['dalam_cooldown'];
                $akSisaDetik = $_apikeyInfo['cooldown_sisa'];
                $akMenit     = (int) floor($akSisaDetik / 60);
                $akDetik     = (int) ($akSisaDetik % 60);
            ?>
            <div class="apikey-indicator <?= !$akAktif ? 'inactive' : '' ?>"
                 onclick="showApikeyModal()"
                 title="<?= $akAktif ? 'Klik untuk lihat API Key Anda' : 'API Key dinonaktifkan admin' ?>">
                <span>🔑</span>
                <span class="apikey-key-text"><?= htmlspecialchars($akKeyMasked) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($_layoutLoggedIn): ?>
            <span style="font-size:11px;color:var(--text-muted);padding:0 4px">
                👤 <?= htmlspecialchars($_layoutUser) ?>
            </span>
            <a href="index.php?action=logout" class="btn-logout">🔓 Logout</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- CONTENT -->
    <div class="content">

<!-- ── JS: layout.js wajib load PERTAMA sebelum JS lain ── -->
<script src="static/js/layout.js?v=2"></script>

<?php if ($_layoutLoggedIn && $_apikeyInfo !== null): ?>
<!-- ── API KEY MODAL ── -->
<div class="apikey-modal-overlay" id="apikey-modal-overlay" onclick="hideApikeyModal(event)">
    <div class="apikey-modal" onclick="event.stopPropagation()">
        <button class="apikey-modal-close" onclick="hideApikeyModal()">✕</button>

        <div class="apikey-modal-title">🔑 API Key Anda</div>
        <div class="apikey-modal-sub">
            Gunakan key ini untuk mengakses endpoint API dari luar web.<br>
            Sertakan sebagai query string: <code style="font-size:11px;background:var(--bg3);color:var(--blue);padding:1px 6px;border-radius:4px">?api_key=YOUR_KEY</code>
        </div>

        <?php if (!$akAktif): ?>
        <div class="apikey-inactive-alert show">
            ⛔ API Key Anda dinonaktifkan oleh admin. Hubungi admin untuk mengaktifkan kembali.
        </div>
        <?php endif; ?>

        <!-- Key box -->
        <div class="apikey-key-box">
            <span class="apikey-key-full <?= !$akAktif ? 'inactive' : '' ?>"
                  id="apikey-key-full">
                <?= htmlspecialchars($akKey) ?>
            </span>
            <button class="apikey-copy-btn"
                    id="apikey-copy-btn"
                    onclick="copyApiKey()"
                    <?= !$akAktif ? 'disabled' : '' ?>>
                📋 Copy
            </button>
        </div>

        <!-- Contoh penggunaan -->
        <?php if ($akAktif): ?>
        <div class="apikey-usage-box">
            <div style="font-size:11px;font-weight:600;color:var(--text-muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em">Contoh Penggunaan</div>
            <div><?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? '') ?>/api/kunjungan_bulanan.php?<strong>api_key=<?= htmlspecialchars($akKey) ?></strong></div>
        </div>
        <?php endif; ?>

        <!-- Regenerasi -->
        <div class="apikey-regen-wrap">
            <div>
                <div style="font-size:12px;color:var(--text-muted)">
                    Regenerasi key baru jika key lama bocor.
                    Cooldown: <strong style="color:var(--text)"><?= $_apikeyInfo['cooldown_menit'] ?> menit</strong> setelah regenerasi.
                </div>
                <div class="apikey-cooldown-text <?= $akCooldown ? 'show' : '' ?>"
                     id="apikey-cooldown-text">
                    ⏳ Cooldown: <span id="apikey-cooldown-timer"><?= $akMenit ?>m <?= $akDetik ?>d</span>
                </div>
            </div>
            <button class="apikey-regen-btn"
                    id="apikey-regen-btn"
                    onclick="regenApiKey()"
                    <?= ($akCooldown || !$akAktif) ? 'disabled' : '' ?>>
                🔄 Regenerasi Key
            </button>
        </div>
    </div>
</div>

<script>
// ── Data API Key dari PHP ke JS ───────────────────────────────
var _apikeyData = {
    key:           <?= json_encode($akKey) ?>,
    aktif:         <?= $akAktif ? 'true' : 'false' ?>,
    dalamCooldown: <?= $akCooldown ? 'true' : 'false' ?>,
    cooldownSisa:  <?= (int) $akSisaDetik ?>,
};

// ── Buka modal ────────────────────────────────────────────────
function showApikeyModal() {
    document.getElementById('apikey-modal-overlay').classList.add('show');
}

// ── Tutup modal ───────────────────────────────────────────────
function hideApikeyModal(e) {
    if (e && e.target !== document.getElementById('apikey-modal-overlay')) return;
    document.getElementById('apikey-modal-overlay').classList.remove('show');
}

// ── Copy API Key ke clipboard ─────────────────────────────────
function copyApiKey() {
    var key = document.getElementById('apikey-key-full').textContent.trim();
    navigator.clipboard.writeText(key).then(function() {
        var btn = document.getElementById('apikey-copy-btn');
        btn.textContent = '✅ Copied!';
        setTimeout(function() { btn.textContent = '📋 Copy'; }, 1800);
    });
}

// ── Regenerasi API Key via fetch ──────────────────────────────
async function regenApiKey() {
    var btn = document.getElementById('apikey-regen-btn');
    btn.disabled = true;
    btn.textContent = '⏳ Memproses...';

    try {
        var fd = new FormData();
        fd.append('payload', JSON.stringify({ aksi: 'regen' }));
        var res  = await fetch('api/apikey_action.php', { method: 'POST', body: fd });
        var data = await res.json();

        if (data.ok) {
            document.getElementById('apikey-key-full').textContent = data.key;
            _apikeyData.key        = data.key;
            _apikeyData.cooldownSisa = data.cooldown_sisa || 0;

            var ind = document.querySelector('.apikey-key-text');
            if (ind) ind.textContent = data.key.substring(0, 10) + '...';

            _apikeyData.dalamCooldown = true;
            startApikeyCountdown(data.cooldown_sisa || 600);

            btn.textContent = '✅ Berhasil!';
            setTimeout(function() { btn.textContent = '🔄 Regenerasi Key'; }, 2000);
        } else {
            alert(data.pesan || 'Gagal regenerasi. Coba lagi.');
            btn.disabled    = false;
            btn.textContent = '🔄 Regenerasi Key';
        }
    } catch(e) {
        alert('Network error. Coba lagi.');
        btn.disabled    = false;
        btn.textContent = '🔄 Regenerasi Key';
    }
}

// ── Countdown cooldown ────────────────────────────────────────
function startApikeyCountdown(detikSisa) {
    var timerEl   = document.getElementById('apikey-cooldown-text');
    var timerSpan = document.getElementById('apikey-cooldown-timer');
    var regenBtn  = document.getElementById('apikey-regen-btn');

    if (timerEl) timerEl.classList.add('show');
    if (regenBtn) regenBtn.disabled = true;

    var interval = setInterval(function() {
        detikSisa--;
        if (detikSisa <= 0) {
            clearInterval(interval);
            if (timerEl)  timerEl.classList.remove('show');
            if (regenBtn) {
                regenBtn.disabled    = false;
                regenBtn.textContent = '🔄 Regenerasi Key';
            }
            return;
        }
        var m = Math.floor(detikSisa / 60);
        var s = detikSisa % 60;
        if (timerSpan) timerSpan.textContent = m + 'm ' + s + 'd';
    }, 1000);
}

// ── Auto-start countdown jika masih dalam cooldown saat load ──
if (_apikeyData.dalamCooldown && _apikeyData.cooldownSisa > 0) {
    startApikeyCountdown(_apikeyData.cooldownSisa);
}
</script>
<?php endif; ?>