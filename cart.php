<?php

require_once 'config.php';

if (!isUser()) {
    setFlashMessage('Silakan login sebagai user.', 'danger');
    redirect('login.php');
}

$flash = getFlashMessage();


$conn = getDBConnection();
$has_promo_table = dbTableExists($conn, 'promo_products');
$user_id = $_SESSION['user_id'];

$cart_items = [];
$total_price = 0;

$sql = "
    SELECT ci.id as cart_id, ci.quantity, 
           p.id as product_id, p.nama, p.harga, p.gambar, p.stok";
if ($has_promo_table) {
    $sql .= ", pp.promo_price";
}
$sql .= "
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id";
if ($has_promo_table) {
    $sql .= "
    LEFT JOIN promo_products pp ON pp.product_id = p.id AND pp.is_active = 1";
}
$sql .= "
    WHERE ci.user_id = $user_id
    ORDER BY ci.created_at DESC
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
        $unit_price = (isset($row['promo_price']) && $row['promo_price'] !== null && $row['promo_price'] !== '') ? (float)$row['promo_price'] : (float)$row['harga'];
        $total_price += $unit_price * (int)$row['quantity'];
    }
}


$user_address = '';
$result = $conn->query("SELECT alamat FROM users WHERE id = $user_id");
if ($result && $row = $result->fetch_assoc()) {
    $user_address = $row['alamat'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - MitraTani</title>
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
                <a href="cart.php" class="active">🛒 Keranjang</a>
                <a href="history.php">📋 Riwayat</a>
                <a href="logout.php">Logout</a>
            </nav>
        </aside>

        <main class="admin-content">
        <div class="admin-topbar">
            <h2>Keranjang Belanja</h2>
            <div class="admin-topbar__actions">
                <a href="user_dashboard.php" class="btn btn-back btn-sm" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
                <button type="button" class="admin-nav-toggle" aria-label="Buka menu" data-admin-nav-toggle></button>
            </div>
        </div>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <p>Keranjang belanja kosong.</p>
                <a href="user_dashboard.php" class="btn btn-primary">Belanja Sekarang</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <?php
                            $unit_price = (isset($item['promo_price']) && $item['promo_price'] !== null && $item['promo_price'] !== '') ? (float)$item['promo_price'] : (float)$item['harga'];
                        ?>
                        <div class="cart-item">
                            <img src="/static/uploads/<?php echo htmlspecialchars($item['gambar']); ?>" alt="<?php echo htmlspecialchars($item['nama']); ?>">
                            <div class="cart-item-info">
                                <h4><?php echo htmlspecialchars($item['nama']); ?></h4>
                                <p class="price">Rp <?php echo number_format($unit_price, 0, ',', '.'); ?></p>
                                <p class="stock">Stok tersedia: <?php echo $item['stok']; ?></p>
                                
                                <form method="POST" action="update_cart.php" class="cart-item-form">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <div class="quantity-control">
                                        <label>Jumlah:</label>
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stok']; ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary">Update</button>
                                    </div>
                                </form>
                                
                                <form method="POST" action="remove_from_cart.php" style="display:inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus item ini?')">Hapus</button>
                                </form>
                            </div>
                            <div class="cart-item-total">
                                <p>Subtotal:</p>
                                <p class="subtotal-price">Rp <?php echo number_format($unit_price * $item['quantity'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <h3>Ringkasan Pesanan</h3>
                    <div class="summary-row">
                        <span>Total Items:</span>
                        <span><?php echo count($cart_items); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Harga:</span>
                        <span>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
                    </div>

                    <form method="POST" action="checkout.php" class="checkout-form">
                        <div class="form-group">
                            <label>Alamat Pengiriman:</label>
                            <textarea name="shipping_address" rows="3" required><?php echo htmlspecialchars($user_address); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Metode Pembayaran:</label>
                            <select name="payment_method" id="paymentMethod" required>
                                <option value="COD">COD (Cash on Delivery)</option>
                                <option value="TRANSFER">Transfer Bank (BCA)</option>
                            </select>

                            <div class="payment-note" id="transferNote" style="display:none;">
                                Transfer ke rekening BCA:
                                <span class="payment-note__number" id="bcaNumber" role="button" tabindex="0">626145380689</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Checkout</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        </main>
    </div>

    <script>
        (function () {
            const select = document.getElementById('paymentMethod');
            const note = document.getElementById('transferNote');
            const number = document.getElementById('bcaNumber');
            if (!select || !note) return;

            const sync = () => {
                note.style.display = (select.value === 'TRANSFER') ? 'block' : 'none';
            };
            select.addEventListener('change', sync);
            sync();

            if (number && navigator.clipboard) {
                const copy = async () => {
                    try {
                        await navigator.clipboard.writeText('626145380689');
                    } catch (e) {}
                };
                number.addEventListener('click', copy);
                number.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        copy();
                    }
                });
            }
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
