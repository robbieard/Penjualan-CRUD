<?php
require_once 'config.php';
if (!isUser()) redirect('login.php');

$cart_id = intval($_POST['cart_id'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 1);

if ($cart_id > 0 && $quantity > 0) {
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    
    $conn->begin_transaction();
    
    $stmt = $conn->prepare("SELECT product_id FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $cart_item = $result->fetch_assoc();
        $product_id = $cart_item['product_id'];
        
        $stmt = $conn->prepare("SELECT stok FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        $final_qty = min($quantity, $product['stok']);
        
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $final_qty, $cart_id);
        $stmt->execute();
        
        $conn->commit();
        setFlashMessage('Keranjang diperbarui!', 'success');
    }
    
    $conn->close();
}

redirect('cart.php');
?>
