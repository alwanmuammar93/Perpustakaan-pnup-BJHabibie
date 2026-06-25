<?php
// ============================================================
//  LOGIN.PHP — Halaman Login Perpustakaan PNUP
// ============================================================
session_start();

// Kalau sudah login, langsung redirect ke dashboard
if (isset($_SESSION['pnup_logged_in']) && $_SESSION['pnup_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

// ============================================================
//  DAFTAR AKUN
//  role: 'manager' → token selalu penuh, bisa kelola token user
//  role: 'user'    → token normal (10, berkurang tiap request)
// ============================================================
$accounts = [
    'admin' => [
        'password' => 'pnup2026',
        'role'     => 'manager',
    ],
    'petugas' => [
        'password' => 'pnup@user',
        'role'     => 'user',
    ],
];

$error = '';

// Proses form login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (isset($accounts[$username]) && $accounts[$username]['password'] === $password) {
        $_SESSION['pnup_logged_in']  = true;
        $_SESSION['pnup_user']       = $username;
        $_SESSION['pnup_role']       = $accounts[$username]['role'];
        $_SESSION['pnup_login_time'] = time();

        // Init token file untuk user ini saat pertama login
        require_once __DIR__ . '/includes/token.php';
        // _tokenInitUser dipanggil otomatis saat getTokenInfo()
        getTokenInfo();

        // Redirect ke halaman yang dituju, atau index
        $redirect = $_SESSION['pnup_redirect'] ?? 'index.php';
        unset($_SESSION['pnup_redirect']);
        header('Location: ' . $redirect);
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Dashboard Perpustakaan PNUP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:         #0f1117;
    --bg2:        #16191f;
    --bg3:        #1e2229;
    --border:     #2a2f3a;
    --primary:    #c9a84c;
    --primary-lt: #e8c97a;
    --text:       #e8e4dc;
    --text-muted: #8a8f9c;
    --red:        #e05c5c;
    --green:      #4caf82;
    --radius:     12px;
    --font-head:  'Playfair Display', Georgia, serif;
    --font-body:  'DM Sans', system-ui, sans-serif;
}

body {
    font-family: var(--font-body);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

body::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
        radial-gradient(ellipse 60% 50% at 20% 30%, rgba(201,168,76,.06) 0%, transparent 70%),
        radial-gradient(ellipse 50% 40% at 80% 70%, rgba(92,158,224,.04) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}

.login-wrap {
    width: 100%;
    max-width: 400px;
    position: relative;
    z-index: 1;
}

.login-header {
    text-align: center;
    margin-bottom: 32px;
}

.login-icon {
    font-size: 48px;
    display: block;
    margin-bottom: 12px;
    filter: drop-shadow(0 0 16px rgba(201,168,76,.3));
}

.login-header h1 {
    font-family: var(--font-head);
    font-size: 22px;
    color: var(--primary);
    line-height: 1.3;
    margin-bottom: 4px;
}

.login-header p { font-size: 12px; color: var(--text-muted); }

.login-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 32px;
    box-shadow: 0 8px 40px rgba(0,0,0,.4);
}

.login-card::before {
    content: '';
    display: block;
    height: 3px;
    background: linear-gradient(90deg, transparent, var(--primary), transparent);
    border-radius: var(--radius) var(--radius) 0 0;
    margin: -32px -32px 28px;
}

.form-group { margin-bottom: 18px; }

.form-group label {
    display: block;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .08em;
    margin-bottom: 7px;
}

.form-group input {
    width: 100%;
    background: var(--bg3);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 10px 14px;
    border-radius: 8px;
    font-family: var(--font-body);
    font-size: 14px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.form-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(201,168,76,.12);
}

.form-group input::placeholder { color: var(--text-muted); opacity: .6; }

.error-msg {
    background: rgba(224,92,92,.1);
    border: 1px solid rgba(224,92,92,.3);
    color: var(--red);
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 13px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-login {
    width: 100%;
    background: var(--primary);
    color: #0f1117;
    border: none;
    padding: 11px;
    border-radius: 8px;
    font-family: var(--font-body);
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s, transform .1s;
    letter-spacing: .02em;
    margin-top: 4px;
}

.btn-login:hover  { background: var(--primary-lt); }
.btn-login:active { transform: scale(.98); }

.login-note {
    margin-top: 20px;
    text-align: center;
    font-size: 11px;
    color: var(--text-muted);
    line-height: 1.7;
}

.login-note span { color: var(--primary); font-weight: 500; }

.login-footer {
    text-align: center;
    margin-top: 24px;
    font-size: 11px;
    color: var(--text-muted);
}

.login-footer a { color: var(--primary); text-decoration: none; }
.login-footer a:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="login-wrap">

    <div class="login-header">
        <span class="login-icon">📚</span>
        <h1>Perpustakaan PNUP</h1>
        <p>Data Warehouse Dashboard</p>
    </div>

    <div class="login-card">

        <div style="margin-bottom:20px">
            <div style="font-size:15px;font-weight:600;color:var(--text);margin-bottom:4px">
                🔒 Area Terbatas
            </div>
            <div style="font-size:12px;color:var(--text-muted)">
                Masukkan kredensial untuk mengakses data kunjungan &amp; peminjaman.
            </div>
        </div>

        <?php if ($error): ?>
        <div class="error-msg">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    autofocus
                    required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required>
            </div>

            <button type="submit" class="btn-login">Masuk →</button>
        </form>

        <div class="login-note">
            Hanya halaman <span>Tabel Kunjungan</span> &amp; <span>Tabel Peminjaman</span><br>
            yang memerlukan login.
        </div>
    </div>

    <div class="login-footer">
        <a href="index.php">← Kembali ke Dashboard</a>
        &nbsp;·&nbsp; PNUP &copy; <?= date('Y') ?>
    </div>

</div>

</body>
</html>