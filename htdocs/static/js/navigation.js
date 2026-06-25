// ============================================================
//  NAVIGATION.JS — SPA Routing & Page Switching
// ============================================================

let currentPage = 'dashboard';

const PAGE_TITLES = {
    dashboard:        'Overview Dashboard',
    kunjungan:        'Tren Kunjungan',
    peminjaman:       'Peminjaman Buku',
    anggota:          'Keanggotaan',
    kalender:         'Kalender Akademik',
    forecasting:      'Forecasting',
    olap_rollup:      'OLAP — Roll Up & Drill Down',
    olap_pivot:       'OLAP — Pivot / Cube',
    olap_dice:        'OLAP — Dice (Multi-Filter)',
    tabel_kunjungan:  'Tabel Kunjungan',
    tabel_peminjaman: 'Tabel Peminjaman',
};

document.addEventListener('click', e => {
    const navEl = e.target.closest('[data-page]');
    if (!navEl) return;
    e.preventDefault();
    showPage(navEl.dataset.page);
});

function showPage(name) {
    if (PROTECTED_PAGES.includes(name) && !IS_LOGGED_IN) {
        window.location.href = LOGIN_URL;
        return;
    }

    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    const pageEl = document.getElementById('page-' + name);
    if (!pageEl) return;
    pageEl.classList.add('active');
    currentPage = name;
    setTopbarTitle(PAGE_TITLES[name] || name);
    setActiveNav(name);

    const olapPages = ['olap_rollup', 'olap_pivot', 'olap_dice'];
    const topbar = document.querySelector('.topbar');
    if (topbar) topbar.style.display = olapPages.includes(name) ? 'none' : '';

    loadPage(name);
    if (window.innerWidth <= 900) closeSidebar();
}

function onTahunChange() { loadPage(currentPage); }
function refreshAll()    { loadPage(currentPage); }

function loadPage(name) {
    const t = getTahun();
    switch (name) {
        case 'dashboard':        loadDashboard(t);        break;
        case 'kunjungan':        loadKunjungan(t);        break;
        case 'peminjaman':       loadPeminjaman(t);       break;
        case 'anggota':          loadAnggota();           break;
        case 'kalender':         loadKalender(t);         break;
        case 'forecasting':      loadForecasting();       break;
        case 'olap_rollup':      loadOlapRollup();        break;
        case 'olap_pivot':       loadOlapPivot();         break;
        case 'olap_dice':        loadOlapDice();          break;
        case 'tabel_kunjungan':  loadTabelKunjungan(t);  break;
        case 'tabel_peminjaman': loadTabelPeminjaman(t); break;
    }
}