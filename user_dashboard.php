<?php

require_once 'config.php';

$flash = getFlashMessage();


$conn = getDBConnection();
$has_promo_table = dbTableExists($conn, 'promo_products');
$products = [];
$sql = "SELECT p.id, p.nama, p.harga, p.gambar, p.deskripsi, p.stok, p.kategori, p.subkategori";
if ($has_promo_table) {
    $sql .= ", pp.promo_price";
}
$sql .= " FROM products p";
if ($has_promo_table) {
    $sql .= " LEFT JOIN promo_products pp ON pp.product_id = p.id AND pp.is_active = 1";
}
$sql .= " WHERE p.stok > 0 ORDER BY p.kategori ASC, p.id DESC";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$conn->close();

$promo_products = [];
if ($has_promo_table) {
    foreach ($products as $p) {
        if (isset($p['promo_price']) && $p['promo_price'] !== null && $p['promo_price'] !== '') {
            $promo_products[] = $p;
        }
    }
}

$products_by_category = [];
foreach ($products as $p) {
    $cat = trim($p['kategori'] ?? 'produk');
    if ($cat === '') $cat = 'produk';
    if (!isset($products_by_category[$cat])) $products_by_category[$cat] = [];
    $products_by_category[$cat][] = $p;
}

$banner_images = glob(__DIR__ . '/assets/image/tani*.{jpg,jpeg,png,webp}', GLOB_BRACE);
$banner_urls = [];
if ($banner_images) {
    foreach ($banner_images as $path) {
        $banner_urls[] = '/assets/image/' . basename($path);
    }
}
if (empty($banner_urls)) {
    $banner_urls[] = '/assets/image/tani.jpg';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - MitraTani</title>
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
                <div class="admin-sidebar__brand-title">User</div>
            </div>

            <nav class="admin-sidebar__menu">
                <a href="user_dashboard.php" class="active">Produk</a>
                <?php if (isLoggedIn() && isUser()): ?>
                    <a href="cart.php">🛒 Keranjang</a>
                    <a href="history.php">📋 Riwayat</a>
                    <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="signup.php">Daftar</a>
                <?php endif; ?>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Dashboard User</h2>
            <div class="admin-topbar__actions">
                <a href="index.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
            <?php if (isLoggedIn() && isUser()): ?>
                <div class="admin-topbar__meta">Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <?php endif; ?>
        </div>
        <section class="hero-banner hero-banner--full" data-carousel>
            <div class="hero-banner__viewport">
                <div class="hero-banner__track" data-carousel-track>
                    <?php foreach ($banner_urls as $banner): ?>
                        <div class="hero-banner__slide" data-carousel-slide>
                            <img
                                class="hero-banner__image"
                                src="<?php echo htmlspecialchars($banner); ?>"
                                alt="MitraTani"
                                loading="lazy"
                            >
                            <div class="hero-banner__overlay" aria-hidden="true"></div>
                            <div class="hero-banner__caption">
                                <div class="hero-banner__title">MitraTani</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="hero-banner__dots" data-carousel-dots aria-label="Navigasi slide"></div>
            </div>
        </section>


        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($promo_products)): ?>
            <section class="dashboard-section">
                <div class="section-header">
                    <h3>Promo</h3>
                </div>

                <div class="products-grid products-grid--lux products-grid--compact">
                    <?php foreach ($promo_products as $product): ?>
                        <?php
                            $effective = isset($product['promo_price']) ? (float)$product['promo_price'] : (float)$product['harga'];
                            $original = (float)$product['harga'];
                        ?>
                        <div
                            class="product-card product-card--lux product-card--compact"
                            role="button"
                            tabindex="0"
                            data-product-modal-open
                            data-product-id="<?php echo (int)$product['id']; ?>"
                            data-product-can-buy="<?php echo (isLoggedIn() && isUser()) ? '1' : '0'; ?>"
                            data-product-name="<?php echo htmlspecialchars($product['nama']); ?>"
                            data-product-price="Rp <?php echo number_format($effective, 0, ',', '.'); ?>"
                            data-product-original-price="Rp <?php echo number_format($original, 0, ',', '.'); ?>"
                            data-product-stock="<?php echo (int)$product['stok']; ?>"
                            data-product-category="<?php echo htmlspecialchars($product['kategori'] ?? ''); ?>"
                            data-product-subcategory="<?php echo htmlspecialchars($product['subkategori'] ?? ''); ?>"
                            data-product-image="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>"
                            data-product-description="<?php echo htmlspecialchars($product['deskripsi'] ?? ''); ?>"
                        >
                            <img src="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['nama']); ?>"
                                 loading="lazy"
                                 onerror="this.src='static/images/placeholder.jpg'">
                            <div class="product-info">
                                <div class="product-badges"><span class="badge badge-promo">DISKON</span></div>
                                <h4><?php echo htmlspecialchars($product['nama']); ?></h4>
                                <p class="product-price">
                                    <span class="price-current">Rp <?php echo number_format($effective, 0, ',', '.'); ?></span>
                                    <span class="price-original">Rp <?php echo number_format($original, 0, ',', '.'); ?></span>
                                </p>
                                <p class="product-stock">Stok: <?php echo $product['stok']; ?></p>
                                <p class="product-desc"><?php echo htmlspecialchars(substr($product['deskripsi'], 0, 100)); ?>...</p>

                                <?php if (isLoggedIn() && isUser()): ?>
                                    <form method="POST" action="add_to_cart.php" class="add-to-cart-form" data-product-form>
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <div class="quantity-selector">
                                            <label>Jumlah:</label>
                                            <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stok']; ?>" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-block">+ Keranjang</button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-primary btn-block" data-product-form>Login untuk beli</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php foreach ($products_by_category as $category => $items): ?>
            <section class="dashboard-section">
                <div class="section-header">
                    <h3><?php echo htmlspecialchars(ucfirst($category)); ?></h3>
                </div>

                <div class="products-grid products-grid--lux products-grid--compact">
                    <?php foreach ($items as $product): ?>
                        <?php
                            $effective = (isset($product['promo_price']) && $product['promo_price'] !== null && $product['promo_price'] !== '') ? (float)$product['promo_price'] : (float)$product['harga'];
                            $original = (float)$product['harga'];
                            $hasPromo = (isset($product['promo_price']) && $product['promo_price'] !== null && $product['promo_price'] !== '');
                        ?>
                        <div
                            class="product-card product-card--lux product-card--compact"
                            role="button"
                            tabindex="0"
                            data-product-modal-open
                            data-product-id="<?php echo (int)$product['id']; ?>"
                            data-product-can-buy="<?php echo (isLoggedIn() && isUser()) ? '1' : '0'; ?>"
                            data-product-name="<?php echo htmlspecialchars($product['nama']); ?>"
                            data-product-price="Rp <?php echo number_format($effective, 0, ',', '.'); ?>"
                            data-product-original-price="<?php echo $hasPromo ? ('Rp ' . number_format($original, 0, ',', '.')) : ''; ?>"
                            data-product-stock="<?php echo (int)$product['stok']; ?>"
                            data-product-category="<?php echo htmlspecialchars($product['kategori'] ?? ''); ?>"
                            data-product-subcategory="<?php echo htmlspecialchars($product['subkategori'] ?? ''); ?>"
                            data-product-image="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>"
                            data-product-description="<?php echo htmlspecialchars($product['deskripsi'] ?? ''); ?>"
                        >
                            <img src="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['nama']); ?>"
                                 loading="lazy"
                                 onerror="this.src='static/images/placeholder.jpg'">
                            <div class="product-info">
                                <?php if ($hasPromo): ?>
                                    <div class="product-badges"><span class="badge badge-promo">DISKON</span></div>
                                <?php endif; ?>
                                <h4><?php echo htmlspecialchars($product['nama']); ?></h4>
                                <?php if ($hasPromo): ?>
                                    <p class="product-price">
                                        <span class="price-current">Rp <?php echo number_format($effective, 0, ',', '.'); ?></span>
                                        <span class="price-original">Rp <?php echo number_format($original, 0, ',', '.'); ?></span>
                                    </p>
                                <?php else: ?>
                                    <p class="product-price">Rp <?php echo number_format($original, 0, ',', '.'); ?></p>
                                <?php endif; ?>
                                <p class="product-stock">Stok: <?php echo $product['stok']; ?></p>
                                <p class="product-desc"><?php echo htmlspecialchars(substr($product['deskripsi'], 0, 100)); ?>...</p>

                                <?php if (isLoggedIn() && isUser()): ?>
                                    <form method="POST" action="add_to_cart.php" class="add-to-cart-form" data-product-form>
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <div class="quantity-selector">
                                            <label>Jumlah:</label>
                                            <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stok']; ?>" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-block">+ Keranjang</button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-primary btn-block" data-product-form>Login untuk beli</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <?php if (empty($products)): ?>
            <p>Belum ada produk tersedia.</p>
        <?php endif; ?>
        </main>
    </div>

    <div id="productDetailModal" class="modal" aria-hidden="true">
        <div class="modal-content modal-content--product">
            <span class="modal-close" data-product-modal-close>&times;</span>
            <div class="product-modal">
                <div class="product-modal__media">
                    <img id="productModalImage" src="" alt="Product" onerror="this.src='static/images/placeholder.jpg'">
                </div>
                <div class="product-modal__body">
                    <h3 id="productModalName"></h3>
                    <p class="product-modal__meta">
                        <span id="productModalCategory"></span>
                        <span id="productModalStock"></span>
                    </p>
                    <p class="product-modal__price" id="productModalPrice"></p>
                    <p class="product-modal__desc" id="productModalDesc"></p>
                    <div id="productModalAction"></div>
                </div>
            </div>
        </div>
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
