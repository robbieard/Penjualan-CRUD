<?php
require_once 'config.php';

if (!isUser()) {
    setFlashMessage('Silakan login sebagai user.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('cart.php');

$payment_method = $_POST['payment_method'] ?? 'COD';
$shipping_address = trim($_POST['shipping_address'] ?? '');

if (!in_array($payment_method, ['TRANSFER', 'COD'], true)) $payment_method = 'COD';

if (empty($shipping_address)) {
    setFlashMessage('Alamat pengiriman wajib diisi!', 'danger');
    redirect('cart.php');
}

try {
    $conn = getDBConnection();
    $has_promo_table = dbTableExists($conn, 'promo_products');

    if (dbTableExists($conn, 'orders')) {
        if (!dbColumnExists($conn, 'orders', 'payment_method')) {
            $conn->query("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(20) DEFAULT 'COD'");
        }

        $result = $conn->query("SHOW COLUMNS FROM orders LIKE 'payment_method'");
        if ($result && ($col = $result->fetch_assoc())) {
            $type = strtolower((string)($col['Type'] ?? ''));
            if (strpos($type, 'enum(') === 0 && strpos($type, "'TRANSFER'") === false) {
                $conn->query("ALTER TABLE orders MODIFY payment_method ENUM('COD','TRANSFER') DEFAULT 'COD'");
            }
        }
        if ($result) $result->free();
    }

    $conn->begin_transaction();
    
    $user_id = $_SESSION['user_id'];
    
  
    $result = $conn->query("SELECT product_id, quantity FROM cart_items WHERE user_id = $user_id");
    $cart_items = [];
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
    }
    
    if (empty($cart_items)) {
        $conn->rollback();
        setFlashMessage('Keranjang kosong!', 'danger');
        redirect('cart.php');
    }
    
   
    foreach ($cart_items as $item) {
        $product_id = $item['product_id'];
        $quantity = $item['quantity'];
        
        
        if ($has_promo_table) {
            $stmt = $conn->prepare("SELECT p.stok, p.harga, pp.promo_price FROM products p LEFT JOIN promo_products pp ON pp.product_id = p.id AND pp.is_active = 1 WHERE p.id = ? FOR UPDATE");
        } else {
            $stmt = $conn->prepare("SELECT stok, harga FROM products WHERE id = ? FOR UPDATE");
        }
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $conn->rollback();
            setFlashMessage('Ada produk yang sudah tidak tersedia!', 'danger');
            redirect('cart.php');
        }
        
        $product = $result->fetch_assoc();
        $stok = $product['stok'];
        $harga = $product['harga'];
        $effective_harga = (isset($product['promo_price']) && $product['promo_price'] !== null && $product['promo_price'] !== '') ? (float)$product['promo_price'] : (float)$harga;
        
        if ($stok < $quantity) {
            $conn->rollback();
            setFlashMessage('Stok tidak mencukupi untuk salah satu produk!', 'danger');
            redirect('cart.php');
        }
        
        $total_price = $effective_harga * $quantity;
        
      
        $stmt = $conn->prepare("INSERT INTO orders (user_id, product_id, quantity, total_price, status, payment_method, shipping_address) VALUES (?, ?, ?, ?, 'pending', ?, ?)");
        $stmt->bind_param("iiidss", $user_id, $product_id, $quantity, $total_price, $payment_method, $shipping_address);
        $stmt->execute();
        
        
        $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
        $stmt->bind_param("ii", $quantity, $product_id);
        $stmt->execute();
    }
    
    
    $conn->query("DELETE FROM cart_items WHERE user_id = $user_id");
    
    $conn->commit();
    setFlashMessage('Checkout berhasil! Pesanan dibuat.', 'success');
    
} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    setFlashMessage('Terjadi kesalahan saat checkout!', 'danger');
} finally {
    if (isset($conn)) $conn->close();
}

redirect('history.php');
?>
