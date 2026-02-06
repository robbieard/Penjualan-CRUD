<?php

require_once 'config.php';


if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

$flash = getFlashMessage();

$tab = $_GET['tab'] ?? 'barang';
$allowed_tabs = ['barang', 'pesanan', 'users', 'riwayat', 'konten'];
if (!in_array($tab, $allowed_tabs, true)) $tab = 'barang';

$css_path = __DIR__ . '/static/css/style.css';
$css_ver = file_exists($css_path) ? filemtime($css_path) : time();

// Fetch data
$conn = getDBConnection();

if (dbTableExists($conn, 'orders')) {
    if (!dbColumnExists($conn, 'orders', 'payment_proof')) {
        $conn->query("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL");
    }
}

$has_promo_table = dbTableExists($conn, 'promo_products');


$products = [];
$result = $conn->query("SELECT id, nama, harga, gambar, deskripsi, stok FROM products ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}


$stats = [
    'total_users' => 0,
    'total_products' => 0,
    'sales_month' => 0,
    'active_orders' => 0
];

$result = $conn->query("SELECT COUNT(*) as c FROM users");
if ($result && $row = $result->fetch_assoc()) {
    $stats['total_users'] = $row['c'];
}

$result = $conn->query("SELECT COUNT(*) as c FROM products");
if ($result && $row = $result->fetch_assoc()) {
    $stats['total_products'] = $row['c'];
}

$result = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status IN ('pending','dikirim','batal_diminta')");
if ($result && $row = $result->fetch_assoc()) {
    $stats['active_orders'] = $row['c'];
}

$result = $conn->query("
    SELECT COALESCE(SUM(total_price), 0) AS total
    FROM orders
    WHERE YEAR(created_at) = YEAR(CURRENT_DATE())
      AND MONTH(created_at) = MONTH(CURRENT_DATE())
      AND status = 'selesai'
");
if ($result && $row = $result->fetch_assoc()) {
    $stats['sales_month'] = $row['total'];
}


$orders = [];
$result = $conn->query("
    SELECT o.id, o.quantity, o.total_price, o.status, o.payment_method, o.payment_proof, o.shipping_address, o.created_at,
           u.nama as user_name, p.nama as product_name, p.gambar as product_image
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN products p ON o.product_id = p.id
    WHERE o.status IN ('pending','dikirim','batal_diminta')
    ORDER BY o.created_at DESC
    LIMIT 20
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$users = [];
$result = $conn->query("SELECT id, nama, no_telp, email, alamat, role, created_at FROM users ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

$orders_all = [];
$result = $conn->query("
    SELECT o.id, o.quantity, o.total_price, o.status, o.payment_method, o.payment_proof, o.shipping_address, o.created_at,
           u.nama as user_name, u.email as user_email, p.nama as product_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN products p ON o.product_id = p.id
    WHERE o.status IN ('selesai','batal_disetujui')
    ORDER BY o.created_at DESC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders_all[] = $row;
    }
}

$promo_rows = [];
if ($has_promo_table) {
    $result = $conn->query("
        SELECT p.id, p.nama, p.harga, p.gambar, p.stok, pp.promo_price, pp.is_active
        FROM products p
        LEFT JOIN promo_products pp ON pp.product_id = p.id
        ORDER BY p.id DESC
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $promo_rows[] = $row;
        }
    }
} else {
    $result = $conn->query("SELECT id, nama, harga, gambar, stok FROM products ORDER BY id DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $promo_rows[] = $row;
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MitraTani</title>
    <link rel="stylesheet" href="/static/css/style.css?v=<?php echo $css_ver; ?>">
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
                <a href="admin_dashboard.php?tab=barang" class="<?php echo $tab === 'barang' ? 'active' : ''; ?>">Kelola Barang</a>
                <a href="admin_dashboard.php?tab=pesanan" class="<?php echo $tab === 'pesanan' ? 'active' : ''; ?>">Kelola Pesanan</a>
                <a href="admin_dashboard.php?tab=users" class="<?php echo $tab === 'users' ? 'active' : ''; ?>">Kelola Data User</a>
                <a href="admin_dashboard.php?tab=riwayat" class="<?php echo $tab === 'riwayat' ? 'active' : ''; ?>">Riwayat Pesanan</a>
                <a href="admin_dashboard.php?tab=konten" class="<?php echo $tab === 'konten' ? 'active' : ''; ?>">Kelola Konten Website</a>
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Dashboard Admin</h2>
            <div class="admin-topbar__actions">
                <a href="index.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
            <div class="admin-topbar__meta">Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'barang'): ?>
            <section class="dashboard-section">
                <div class="section-header">
                    <h3>Kelola Produk</h3>
                    <button onclick="showAddProductModal()" class="btn btn-primary">+ Tambah Produk</button>
                </div>

                <div class="products-grid products-grid--lux products-grid--compact">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card product-card--lux product-card--compact">
                            <img src="/static/uploads/<?php echo htmlspecialchars($product['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['nama']); ?>"
                                 loading="lazy"
                                 onerror="this.src='static/images/placeholder.jpg'">
                            <div class="product-info">
                                <h4><?php echo htmlspecialchars($product['nama']); ?></h4>
                                <p class="product-price">Rp <?php echo number_format($product['harga'], 0, ',', '.'); ?></p>
                                <p class="product-stock">Stok: <?php echo $product['stok']; ?></p>
                                <p class="product-desc"><?php echo htmlspecialchars(substr($product['deskripsi'], 0, 100)); ?>...</p>
                                <div class="product-actions">
                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="delete_product.php" style="display:inline;" onsubmit="return confirm('Yakin hapus produk ini?');">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📦</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_products']; ?></h3>
                            <p>Total Produk</p>
                        </div>
                    </div>
                </div>
            </section>
        <?php elseif ($tab === 'pesanan'): ?>
            <section class="dashboard-section">
                <h3>Kelola Pesanan</h3>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">🚚</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['active_orders']; ?></h3>
                            <p>Pesanan Aktif</p>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table--stack">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Produk</th>
                                <th>Pembeli</th>
                                <th>Jumlah</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td data-label="ID">#<?php echo $order['id']; ?></td>
                                    <td data-label="Produk"><?php echo htmlspecialchars($order['product_name']); ?></td>
                                    <td data-label="Pembeli"><?php echo htmlspecialchars($order['user_name']); ?></td>
                                    <td data-label="Jumlah"><?php echo $order['quantity']; ?></td>
                                    <td data-label="Total">Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></td>
                                    <td data-label="Pembayaran"><?php echo $order['payment_method']; ?></td>
                                    <td data-label="Bukti">
                                        <?php if (strtoupper((string)$order['payment_method']) === 'TRANSFER' && !empty($order['payment_proof'])): ?>
                                            <a class="proof-link" href="/static/uploads/payment_proofs/<?php echo htmlspecialchars($order['payment_proof']); ?>" target="_blank" rel="noopener">Lihat</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge badge-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Tanggal"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                    <td data-label="Aksi">
                                        <form method="POST" action="update_order_status.php" style="display:inline;">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="form-select-sm">
                                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="dikirim" <?php echo $order['status'] == 'dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                                                <option value="selesai" <?php echo $order['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                                <option value="batal_diminta" <?php echo $order['status'] == 'batal_diminta' ? 'selected' : ''; ?>>Batal (Diminta)</option>
                                                <option value="batal_disetujui" <?php echo $order['status'] == 'batal_disetujui' ? 'selected' : ''; ?>>Batal (Disetujui)</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif ($tab === 'users'): ?>
            <section class="dashboard-section">
                <h3>Kelola Data User</h3>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total_users']; ?></h3>
                            <p>Total User</p>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table--stack">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>No. Telp</th>
                                <th>Alamat</th>
                                <th>Role</th>
                                <th>Daftar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td data-label="ID">#<?php echo (int)$u['id']; ?></td>
                                    <td data-label="Nama"><?php echo htmlspecialchars($u['nama']); ?></td>
                                    <td data-label="Email"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td data-label="No. Telp"><?php echo htmlspecialchars($u['no_telp']); ?></td>
                                    <td data-label="Alamat"><?php echo htmlspecialchars($u['alamat'] ?? '-'); ?></td>
                                    <td data-label="Role"><?php echo htmlspecialchars($u['role']); ?></td>
                                    <td data-label="Daftar"><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif ($tab === 'riwayat'): ?>
            <section class="dashboard-section">
                <h3>Riwayat Pesanan (Semua)</h3>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-info">
                            <h3>Rp <?php echo number_format($stats['sales_month'], 0, ',', '.'); ?></h3>
                            <p>Penjualan Bulan Ini</p>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table--stack">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Produk</th>
                                <th>Pembeli</th>
                                <th>Email</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders_all as $o): ?>
                                <tr>
                                    <td data-label="ID">#<?php echo (int)$o['id']; ?></td>
                                    <td data-label="Produk"><?php echo htmlspecialchars($o['product_name']); ?></td>
                                    <td data-label="Pembeli"><?php echo htmlspecialchars($o['user_name']); ?></td>
                                    <td data-label="Email"><?php echo htmlspecialchars($o['user_email']); ?></td>
                                    <td data-label="Qty"><?php echo (int)$o['quantity']; ?></td>
                                    <td data-label="Total">Rp <?php echo number_format($o['total_price'], 0, ',', '.'); ?></td>
                                    <td data-label="Pembayaran"><?php echo htmlspecialchars($o['payment_method']); ?></td>
                                    <td data-label="Bukti">
                                        <?php if (strtoupper((string)$o['payment_method']) === 'TRANSFER' && !empty($o['payment_proof'])): ?>
                                            <a class="proof-link" href="/static/uploads/payment_proofs/<?php echo htmlspecialchars($o['payment_proof']); ?>" target="_blank" rel="noopener">Lihat</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge badge-<?php echo $o['status']; ?>">
                                            <?php echo ucfirst($o['status']); ?>
                                        </span>
                                    </td>
                                    <td data-label="Tanggal"><?php echo date('d/m/Y', strtotime($o['created_at'])); ?></td>
                                    <td data-label="Aksi">
                                        <form method="POST" action="admin_order_delete.php" style="display:inline;" onsubmit="return confirm('Hapus pesanan ini dari riwayat?');">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$o['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="dashboard-section">
                <h3>Kelola Konten Website (Promo/Diskon)</h3>

                <div class="table-responsive">
                    <table class="table table--stack">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga Asli</th>
                                <th>Harga Promo</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($promo_rows as $p): ?>
                                <?php $promoFormId = 'promoForm' . (int)$p['id']; ?>
                                <tr>
                                    <td data-label="Produk"><?php echo htmlspecialchars($p['nama']); ?></td>
                                    <td data-label="Harga Asli">Rp <?php echo number_format($p['harga'], 0, ',', '.'); ?></td>
                                    <td data-label="Harga Promo">
                                        <input type="number" name="promo_price" form="<?php echo $promoFormId; ?>" step="0.01" min="0" value="<?php echo htmlspecialchars($p['promo_price'] ?? ''); ?>" style="width: 160px;">
                                    </td>
                                    <td data-label="Status">
                                        <select name="is_active" form="<?php echo $promoFormId; ?>" class="form-select-sm">
                                            <option value="0" <?php echo (isset($p['is_active']) && (int)$p['is_active'] === 0) ? 'selected' : ''; ?>>Nonaktif</option>
                                            <option value="1" <?php echo (!isset($p['is_active']) || (int)$p['is_active'] === 1) ? 'selected' : ''; ?>>Aktif</option>
                                        </select>
                                    </td>
                                    <td data-label="Aksi">
                                        <form id="<?php echo $promoFormId; ?>" method="POST" action="promo_save.php" style="display:inline;">
                                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                            <div class="table-actions">
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                                <a href="promo_delete.php?product_id=<?php echo (int)$p['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus promo produk ini?');">Hapus</a>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        </main>
    </div>


    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeAddProductModal()">&times;</span>
            <h3>Tambah Produk Baru</h3>
            <form method="POST" action="add_product.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Produk:</label>
                    <input type="text" name="nama" required>
                </div>

                <div class="form-group">
                    <label>Kategori:</label>
                    <select name="kategori" id="adminAddKategori" required>
                        <option value="bibit">Bibit</option>
                        <option value="pupuk">Pupuk</option>
                        <option value="pestisida">Pestisida</option>
                        <option value="alat pertanian">Alat Pertanian</option>
                    </select>
                </div>

                <div class="form-group" id="adminAddSubkategoriWrap" style="display:none;">
                    <label>Subkategori Pestisida:</label>
                    <select name="subkategori" id="adminAddSubkategori">
                        <option value="herbisida">Herbisida</option>
                        <option value="fungisida">Fungisida</option>
                        <option value="insektisida">Insektisida</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga:</label>
                    <input type="number" name="harga" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Stok:</label>
                    <input type="number" name="stok" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi:</label>
                    <textarea name="deskripsi" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>Gambar Produk:</label>
                    <input type="file" name="gambar" accept="image/*" required>
                </div>
                <button type="submit" class="btn btn-primary">Tambah Produk</button>
            </form>
        </div>
    </div>

    <script src="/static/js/dashboard.js"></script>
    <script>
        function showAddProductModal() {
            document.getElementById('addProductModal').style.display = 'block';
        }
        function closeAddProductModal() {
            document.getElementById('addProductModal').style.display = 'none';
        }
    </script>
    <script>
        (function () {
            const kategori = document.getElementById('adminAddKategori');
            const subWrap = document.getElementById('adminAddSubkategoriWrap');
            const subSelect = document.getElementById('adminAddSubkategori');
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
</body>
</html>
