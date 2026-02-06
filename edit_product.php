<?php

require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    setFlashMessage('Produk tidak ditemukan!', 'danger');
    redirect('admin_dashboard.php');
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT id, nama, harga, gambar, deskripsi, stok, kategori, subkategori FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    setFlashMessage('Produk tidak ditemukan!', 'danger');
    redirect('admin_dashboard.php');
}

$product = $result->fetch_assoc();
$stmt->close();
$conn->close();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - MitraTani</title>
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
                <div class="admin-sidebar__brand-title">Admin</div>
            </div>

            <nav class="admin-sidebar__menu">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Edit Produk</h2>
            <div class="admin-topbar__actions">
                <a href="admin_dashboard.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
        </div>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="update_product.php" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                
                <div class="form-group">
                    <label>Nama Produk:</label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($product['nama']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Harga:</label>
                    <input type="number" name="harga" step="0.01" value="<?php echo $product['harga']; ?>" required>
                </div>

                <div class="form-group">
                    <label>Kategori:</label>
                    <select name="kategori" id="adminEditKategori" required>
                        <option value="bibit" <?php echo (isset($product['kategori']) && $product['kategori'] === 'bibit') ? 'selected' : ''; ?>>Bibit</option>
                        <option value="pupuk" <?php echo (isset($product['kategori']) && $product['kategori'] === 'pupuk') ? 'selected' : ''; ?>>Pupuk</option>
                        <option value="pestisida" <?php echo (isset($product['kategori']) && $product['kategori'] === 'pestisida') ? 'selected' : ''; ?>>Pestisida</option>
                        <option value="alat pertanian" <?php echo (isset($product['kategori']) && $product['kategori'] === 'alat pertanian') ? 'selected' : ''; ?>>Alat Pertanian</option>
                    </select>
                </div>

                <div class="form-group" id="adminEditSubkategoriWrap" style="display:none;">
                    <label>Subkategori Pestisida:</label>
                    <select name="subkategori" id="adminEditSubkategori">
                        <option value="" <?php echo empty($product['subkategori']) ? 'selected' : ''; ?>>-</option>
                        <option value="herbisida" <?php echo (isset($product['subkategori']) && $product['subkategori'] === 'herbisida') ? 'selected' : ''; ?>>Herbisida</option>
                        <option value="fungisida" <?php echo (isset($product['subkategori']) && $product['subkategori'] === 'fungisida') ? 'selected' : ''; ?>>Fungisida</option>
                        <option value="insektisida" <?php echo (isset($product['subkategori']) && $product['subkategori'] === 'insektisida') ? 'selected' : ''; ?>>Insektisida</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Stok:</label>
                    <input type="number" name="stok" value="<?php echo $product['stok']; ?>" required>
                </div>

                <div class="form-group">
                    <label>Deskripsi:</label>
                    <textarea name="deskripsi" rows="4" required><?php echo htmlspecialchars($product['deskripsi']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Gambar Saat Ini:</label>
                    <img src="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>" 
                         alt="Current Product" 
                         style="max-width: 200px; margin: 10px 0;">
                </div>

                <div class="form-group">
                    <label>Ganti Gambar (Opsional):</label>
                    <input type="file" name="gambar" accept="image/*">
                    <small>Kosongkan jika tidak ingin mengganti gambar</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="admin_dashboard.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
        </main>
    </div>

    <script>
        (function () {
            const kategori = document.getElementById('adminEditKategori');
            const subWrap = document.getElementById('adminEditSubkategoriWrap');
            const subSelect = document.getElementById('adminEditSubkategori');
            if (!kategori || !subWrap) return;

            const sync = () => {
                const isPestisida = (kategori.value || '').toLowerCase() === 'pestisida';
                subWrap.style.display = isPestisida ? 'flex' : 'none';
                if (!isPestisida && subSelect) subSelect.value = '';
            };

            kategori.addEventListener('change', sync);
            sync();
        })();
    </script>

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

    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 MitraTani. Platform E-Commerce Produk Pertanian.</p>
        </div>
    </footer>
</body>
</html>
