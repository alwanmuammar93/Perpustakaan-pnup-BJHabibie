// ============================================================
//  LAYOUT.JS — Shared JS: Sidebar + Theme + Token UI
//  Dipanggil oleh layout.php
// ============================================================

// ── Sidebar mobile ───────────────────────────────────────────
function toggleSidebar() {
    const sb   = document.getElementById('sidebar');
    const ov   = document.getElementById('sidebar-overlay');
    const open = sb.classList.toggle('open');
    ov.classList.toggle('show', open);
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebar-overlay').classList.remove('show');
}

// ── Active nav & topbar helpers ──────────────────────────────
function setActiveNav(pageId) {
    document.querySelectorAll('.nav-item').forEach(el => {
        el.classList.toggle('active', el.id === 'nav-' + pageId);
    });
}

function setTopbarTitle(title) {
    const el = document.getElementById('topbar-title');
    if (el) el.textContent = title;
}

// ── Stubs ────────────────────────────────────────────────────
function onTahunChange() {}
function refreshAll()    {}

function getTahun() {
    const el = document.getElementById('filter-tahun');
    return el ? el.value : '0';
}

// ── Theme Toggle ─────────────────────────────────────────────
function toggleTheme() {
    const html    = document.documentElement;
    const checkbox = document.getElementById('theme-checkbox');
    const icon    = document.getElementById('theme-icon');
    const label   = document.getElementById('theme-label');
    const isLight = checkbox.checked;

    html.setAttribute('data-theme', isLight ? 'light' : 'dark');
    icon.textContent  = isLight ? '☀️' : '🌙';
    label.textContent = isLight ? 'Mode Terang' : 'Mode Gelap';

    localStorage.setItem('pnup_theme', isLight ? 'light' : 'dark');

    // Re-render semua chart agar warna legend & grid ikut tema
    if (typeof refreshAllCharts === 'function') refreshAllCharts();
}

// ── Terapkan tema tersimpan saat load ────────────────────────
(function () {
    const saved   = localStorage.getItem('pnup_theme') || 'dark';
    const isLight = saved === 'light';
    document.documentElement.setAttribute('data-theme', saved);
    const checkbox = document.getElementById('theme-checkbox');
    const icon    = document.getElementById('theme-icon');
    const label   = document.getElementById('theme-label');
    if (checkbox) checkbox.checked    = isLight;
    if (icon)     icon.textContent    = isLight ? '☀️' : '🌙';
    if (label)    label.textContent   = isLight ? 'Mode Terang' : 'Mode Gelap';
})();

// ── Token indicator: update dari response JSON API ───────────
// Panggil fungsi ini setelah setiap request API berhasil
// agar indikator langsung sinkron tanpa reload halaman
// Contoh: updateTokenUI({ sisa: 7, maks: 10, habis: false, reset_in: null })
function updateTokenUI(info) {
    const el  = document.getElementById('token-indicator');
    const cnt = document.getElementById('token-count');
    const bar = document.getElementById('token-bar');
    if (!el || !info) return;

    const sisa  = info.sisa  ?? 0;
    const maks  = info.maks  ?? 10;
    const habis = info.habis ?? false;
    const pct   = maks > 0 ? Math.round((sisa / maks) * 100) : 0;

    // Update teks
    if (cnt) cnt.innerHTML = '<strong>' + sisa + '</strong>/' + maks;

    // Update progress bar
    if (bar) bar.style.width = pct + '%';

    // Update kelas warna
    el.classList.remove('token-full', 'token-mid', 'token-low', 'token-empty');
    if      (habis)     el.classList.add('token-empty');
    else if (sisa <= 3) el.classList.add('token-low');
    else if (sisa <= 6) el.classList.add('token-mid');
    else                el.classList.add('token-full');
}