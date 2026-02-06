<?php
require_once 'config.php';

if (!isUser()) {
    setFlashMessage('Silakan login sebagai user.', 'danger');
    redirect('login.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

if (dbTableExists($conn, 'orders')) {
    if (!dbColumnExists($conn, 'orders', 'payment_proof')) {
        $conn->query("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL");
    }
}

$orders = [];
$result = $conn->query("
    SELECT o.id, o.quantity, o.total_price, o.status, o.payment_method, o.payment_proof, o.shipping_address, o.created_at,
           p.nama as product_name, p.gambar as product_image, p.harga
    FROM orders o
    JOIN products p ON o.product_id = p.id
    WHERE o.user_id = $user_id
    ORDER BY o.created_at DESC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - MitraTani</title>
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
                <a href="user_dashboard.php">Produk</a>
                <a href="cart.php">🛒 Keranjang</a>
                <a href="history.php" class="active">📋 Riwayat</a>
                <a href="logout.php">Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Riwayat Pesanan</h2>
            <div class="admin-topbar__actions">
                <a href="user_dashboard.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <p>Belum ada riwayat pesanan.</p>
                <a href="user_dashboard.php" class="btn btn-primary">Belanja Sekarang</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <?php $unit_price = ($order['quantity'] > 0) ? ((float)$order['total_price'] / (int)$order['quantity']) : (float)$order['harga']; ?>
                    <div class="order-card">
                        <div class="order-header">
                            <span class="order-id">Pesanan #<?php echo $order['id']; ?></span>
                            <span class="badge badge-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="order-body">
                            <img src="/static/uploads/<?php echo htmlspecialchars($order['product_image']); ?>" alt="Product">
                            <div class="order-info">
                                <h4><?php echo htmlspecialchars($order['product_name']); ?></h4>
                                <p>Jumlah: <?php echo $order['quantity']; ?> × Rp <?php echo number_format($unit_price, 0, ',', '.'); ?></p>
                                <p><strong>Total: Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></strong></p>
                                <p>Pembayaran: <?php echo $order['payment_method']; ?></p>
                                <p>Alamat: <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                                <p class="order-date">Tanggal: <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>

                                <?php if (in_array($order['status'], ['pending','dikirim'])): ?>
                                    <div class="order-actions">
                                        <form method="POST" action="user_request_cancel.php" onsubmit="return confirm('Ajukan pembatalan untuk pesanan ini?');">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Ajukan Pembatalan</button>
                                        </form>
                                    </div>
                                <?php elseif ($order['status'] === 'batal_diminta'): ?>
                                    <div class="order-actions">
                                        <span class="badge badge-pending">Menunggu konfirmasi pembatalan admin</span>
                                    </div>
                                <?php endif; ?>

                                <?php if (strtoupper((string)$order['payment_method']) === 'TRANSFER'): ?>
                                    <?php if (!empty($order['payment_proof'])): ?>
                                        <div class="order-actions">
                                            <a class="btn btn-secondary btn-sm" href="/static/uploads/payment_proofs/<?php echo htmlspecialchars($order['payment_proof']); ?>" target="_blank" rel="noopener">Lihat Bukti Pembayaran</a>
                                        </div>
                                    <?php else: ?>
                                        <div class="order-actions">
                                            <form method="POST" action="upload_payment_proof.php" enctype="multipart/form-data">
                                                <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                                                <input type="file" name="payment_proof" accept="image/*" required>
                                                <button type="submit" class="btn btn-primary btn-sm">Lampirkan Bukti Pembayaran</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </main>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 MitraTani. Platform E-Commerce Produk Pertanian.</p>
        </div>
    </footer>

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
