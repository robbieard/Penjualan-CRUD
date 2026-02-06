<?php
require_once 'config.php';
if (!isUser()) redirect('login.php');

$cart_id = intval($_POST['cart_id'] ?? 0);

if ($cart_id > 0) {
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    
    $conn->close();
    setFlashMessage('Item dihapus dari keranjang!', 'success');
}

redirect('cart.php');
?>
