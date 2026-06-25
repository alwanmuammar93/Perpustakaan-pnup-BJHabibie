<?php
// ============================================================
//  AUTH.PHP — Session & Login Helper
//  Lokasi: includes/auth.php
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ── Cek apakah user sudah login ─────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['pnup_logged_in']) && $_SESSION['pnup_logged_in'] === true;
}
// ── Paksa login — redirect ke login.php kalau belum login ───
//  Simpan URL tujuan supaya setelah login langsung balik
function requireLogin(string $redirectTo = 'index.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['pnup_redirect'] = $redirectTo;
        header('Location: login.php');
        exit;
    }
}
// ── Logout — hapus session & redirect ───────────────────────
function doLogout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $p['path'], $p['domain'],
            $p['secure'], $p['httponly']
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}
// ── Ambil username yang sedang login ────────────────────────
function getLoggedInUser(): string {
    return $_SESSION['pnup_user'] ?? '';
}
// ── Ambil role yang sedang login ─────────────────────────────
// Role: 'manager' → bisa kelola token user lain
//       'user'    → token normal
function getLoggedInRole(): string {
    return $_SESSION['pnup_role'] ?? 'user';
}
// ── Cek apakah user yang login adalah manager ────────────────
function isManager(): bool {
    return getLoggedInRole() === 'manager';
}
// ── Proses logout kalau ada ?action=logout di URL ───────────
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    doLogout();
}