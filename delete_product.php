<?php

require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_dashboard.php');
}

$product_id = intval($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    setFlashMessage('Produk tidak valid!', 'danger');
    redirect('admin_dashboard.php');
}

try {
    $conn = getDBConnection();
    
  
    $stmt = $conn->prepare("SELECT gambar FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setFlashMessage('Produk tidak ditemukan!', 'danger');
        redirect('admin_dashboard.php');
    }
    
    $product = $result->fetch_assoc();
    
   
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
     
        $image_path = UPLOAD_FOLDER . $product['gambar'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
        setFlashMessage('Produk berhasil dihapus!', 'success');
    } else {
        setFlashMessage('Gagal menghapus produk!', 'danger');
    }
    
} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php');
?>
