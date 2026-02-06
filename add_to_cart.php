<?php
// add_to_cart.php - Add to Cart Handler
require_once 'config.php';

if (!isUser()) {
    setFlashMessage('Silakan login sebagai user.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user_dashboard.php');
}

$product_id = intval($_POST['product_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 1);

if ($product_id <= 0 || $quantity <= 0) {
    setFlashMessage('Data tidak valid!', 'danger');
    redirect('user_dashboard.php');
}

try {
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    // Check stock
    $stmt = $conn->prepare("SELECT stok FROM products WHERE id = ? FOR UPDATE");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $conn->rollback();
        setFlashMessage('Produk tidak ditemukan!', 'danger');
        redirect('user_dashboard.php');
    }
    
    $product = $result->fetch_assoc();
    $stok = $product['stok'];
    
    if ($stok <= 0) {
        $conn->rollback();
        setFlashMessage('Stok habis!', 'danger');
        redirect('user_dashboard.php');
    }
    
    // Check if product already in cart
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing cart item
        $cart_item = $result->fetch_assoc();
        $new_qty = min($stok, $cart_item['quantity'] + $quantity);
        
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_qty, $cart_item['id']);
        $stmt->execute();
    } else {
        // Add new cart item
        $new_qty = min($stok, $quantity);
        
        $stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $user_id, $product_id, $new_qty);
        $stmt->execute();
    }
    
    $conn->commit();
    setFlashMessage('Produk ditambahkan ke keranjang!', 'success');
    
} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    setFlashMessage('Terjadi kesalahan!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('user_dashboard.php');
?>
