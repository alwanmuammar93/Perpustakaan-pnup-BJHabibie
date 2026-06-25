<?php
// ============================================================
//  INDEX.PHP — Dashboard Utama Perpustakaan PNUP
// ============================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

try {
    $summary   = getSummaryDashboard();
    $tahunList = getDaftarTahun();
    $dbOk      = true;
} catch (Exception $e) {
    $dbOk      = false;
    $summary   = [];
    $tahunList = [];
}

// ── Variabel untuk layout.php ────────────────────────────────
$pageTitle    = 'Overview Dashboard';
$activePage   = 'dashboard';
$tahunDefault = $tahunList[0] ?? (int)date('Y');
$showFilter   = true;
$showRefresh  = true;

// Status login dikirim ke JS
$isLoggedIn = isLoggedIn() ? 'true' : 'false';
$loginUrl   = 'login.php';

// Chart.js + CSS tambahan
$extraHeadHtml  = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>';
$extraHeadHtml .= '
<style>
.page        { display: none; }
.page.active { display: block; }
</style>';

// Mulai render shell
include __DIR__ . '/layout.php';
?>

<!-- ============================================================
     KONTEN SPA — semua .page di sini
     ============================================================ -->

<?php include __DIR__ . '/pages/page_dashboard.php'; ?>
<?php include __DIR__ . '/pages/page_kunjungan.php'; ?>
<?php include __DIR__ . '/pages/page_peminjaman.php'; ?>
<?php include __DIR__ . '/pages/page_anggota.php'; ?>
<?php include __DIR__ . '/pages/page_kalender.php'; ?>
<?php include __DIR__ . '/pages/page_forecasting.php'; ?>
<?php include __DIR__ . '/pages/page_olap_rollup.php'; ?>
<?php include __DIR__ . '/pages/page_olap_pivot.php'; ?>
<?php include __DIR__ . '/pages/page_olap_dice.php'; ?>
<?php include __DIR__ . '/pages/page_tabel_kunjungan.php'; ?>
<?php include __DIR__ . '/pages/page_tabel_peminjaman.php'; ?>

<!-- ============================================================
     AUTH STATE — dikirim dari PHP ke JS
     ============================================================ -->
<script>
const IS_LOGGED_IN    = <?= $isLoggedIn ?>;
const LOGIN_URL       = '<?= $loginUrl ?>';
const PROTECTED_PAGES = ['tabel_kunjungan', 'tabel_peminjaman'];
</script>

<!-- ============================================================
     JAVASCRIPT — urutan load wajib dijaga
     ============================================================ -->
<script src="static/js/utils.js"></script>
<script src="static/js/navigation.js"></script>
<script src="static/js/dashboard.js"></script>
<script src="static/js/pages.js"></script>
<script src="static/js/forecasting.js?v=4"></script>
<script src="static/js/olap.js?v=2"></script>
<script src="static/js/export.js"></script>

<!-- ============================================================
     INIT
     ============================================================ -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    initOlapDropdowns();
    initDiceRuang();
    loadDashboard(getTahun());
});
</script>

<?php include __DIR__ . '/layout_end.php'; ?>