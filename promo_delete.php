<?php
require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

$product_id = intval($_GET['product_id'] ?? 0);
if ($product_id <= 0) {
    redirect('admin_dashboard.php?tab=konten');
}

try {
    $conn = getDBConnection();

    if (dbTableExists($conn, 'promo_products')) {
        $stmt = $conn->prepare("DELETE FROM promo_products WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
    }

    setFlashMessage('Promo berhasil dihapus!', 'success');

} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php?tab=konten');
?>
