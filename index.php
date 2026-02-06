<?php

require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MitraTani - Platform Jual Beli Produk Pertanian</title>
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
                <div class="admin-sidebar__brand-title">MitraTani</div>
            </div>

            <nav class="admin-sidebar__menu">
                <a href="index.php" class="active">Beranda</a>
                <a href="user_dashboard.php">Produk</a>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin_dashboard.php">Dashboard Admin</a>
                    <?php else: ?>
                        <a href="cart.php">🛒 Keranjang</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Daftar</a>
                <?php endif; ?>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>MitraTani - Platform Jual Beli Produk Pertanian</h2>
            <div class="admin-topbar__actions">
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
        </div>
        <section class="hero hero--landing">
            <div class="hero-inner">
                <div class="hero-copy">
                    <div class="hero-kicker">Dari petani ke pembeli, lebih mudah.</div>
                    <h2>MitraTani</h2>
                    <p>Temukan produk pertanian berkualitas untuk kebutuhan harian, usaha, hingga reseller. Tampilannya sederhana, prosesnya cepat, dan harga tetap masuk akal.</p>

                    <?php if (!isLoggedIn()): ?>
                        <div class="cta-buttons">
                            <a href="user_dashboard.php" class="btn btn-primary">Lihat Produk</a>
                            <a href="login.php" class="btn btn-secondary">Login untuk Beli</a>
                        </div>
                    <?php elseif (isUser()): ?>
                        <div class="cta-buttons">
                            <a href="user_dashboard.php" class="btn btn-primary">Lihat Produk</a>
                        </div>
                    <?php else: ?>
                        <div class="cta-buttons">
                            <a href="admin_dashboard.php" class="btn btn-primary">Kelola Produk</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="hero-panel">
                    <div class="hero-stats">
                        <div class="hero-stat">
                            <div class="hero-stat__value">Segar</div>
                            <div class="hero-stat__label">pilihan produk & kualitas</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat__value">Jelas</div>
                            <div class="hero-stat__label">harga, stok, dan detail produk</div>
                        </div>
                        <div class="hero-stat">
                            <div class="hero-stat__value">Praktis</div>
                            <div class="hero-stat__label">keranjang, checkout, riwayat</div>
                        </div>
                    </div>

                    <div class="hero-steps">
                        <div class="hero-steps__title">Cara belanja</div>
                        <div class="hero-steps__grid">
                            <div class="hero-step"><span>1</span> Pilih produk</div>
                            <div class="hero-step"><span>2</span> Masukkan keranjang</div>
                            <div class="hero-step"><span>3</span> Checkout & bayar</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="features">
            <h3>Kenapa Memilih MitraTani?</h3>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">🌱</div>
                    <h4>Produk Berkualitas</h4>
                    <p>Produk pertanian segar dan berkualitas tinggi</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚚</div>
                    <h4>Pengiriman Cepat</h4>
                    <p>Sistem pengiriman yang cepat dan terpercaya</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💰</div>
                    <h4>Harga Terjangkau</h4>
                    <p>Harga kompetitif langsung dari petani</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h4>Transaksi Aman</h4>
                    <p>Sistem pembayaran yang aman dan terpercaya</p>
                </div>
            </div>
        </section>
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
