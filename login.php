<?php

require_once 'config.php';


if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin_dashboard.php');
    } else {
        redirect('user_dashboard.php');
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MitraTani</title>
    <link rel="stylesheet" href="/static/css/style.css">
</head>
<body>
    <div class="admin-shell" id="adminShell">
        <div class="admin-overlay" data-admin-overlay></div>
        <aside class="admin-sidebar">
            <div class="admin-sidebar__brand">
                <a href="index.php" class="brand-logo" aria-label="MitraTani">
                    <span class="brand-logo__icon">🌾</span>
                </a>
                <div class="admin-sidebar__brand-title">Login</div>
            </div>

            <nav class="admin-sidebar__menu">
                <a href="index.php">Beranda</a>
                <a href="signup.php">Daftar</a>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Login</h2>
            <div class="admin-topbar__actions">
                <a href="index.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
        </div>
        <div class="auth-container">
            <div class="auth-card auth-card--lux">
                <div class="auth-header">
                    <h1>Masuk ke Akun</h1>
                    <p>Silakan login untuk mulai belanja</p>
                </div>
                
                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <?php echo htmlspecialchars($flash['message']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="auth.php" class="auth-form">
                    <div class="form-group">
                        <label for="nama">Nama:</label>
                        <input type="text" id="nama" name="nama" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Login</button>
                </form>

                <div class="auth-footer">
                    <p>Belum punya akun? <a href="signup.php">Daftar disini</a></p>
                </div>
            </div>
        </div>
        </main>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 MitraTani. Platform E-Commerce Produk Pertanian.</p>
        </div>
    </footer>

    <script src="/static/js/script.js"></script>
    <script>
        (function () {
            const shell = document.getElementById('adminShell');
            const toggle = document.querySelector('[data-admin-nav-toggle]');
            const overlay = document.querySelector('[data-admin-overlay]');
            if (!shell || !toggle || !overlay) return;

            const close = () => shell.classList.remove('admin-shell--nav-open');
            const open = () => shell.classList.add('admin-shell--nav-open');

            toggle.addEventListener('click', function () {
                if (shell.classList.contains('admin-shell--nav-open')) close();
                else open();
            });
            overlay.addEventListener('click', close);
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') close();
            });
        })();
    </script>
</body>
</html>
