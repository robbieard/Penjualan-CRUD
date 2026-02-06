<?php
require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_dashboard.php?tab=konten');
}

$product_id = intval($_POST['product_id'] ?? 0);
$promo_price_raw = trim($_POST['promo_price'] ?? '');
$is_active = intval($_POST['is_active'] ?? 0) === 1 ? 1 : 0;

if ($product_id <= 0) {
    setFlashMessage('Produk tidak valid!', 'danger');
    redirect('admin_dashboard.php?tab=konten');
}

$promo_price = null;
if ($promo_price_raw !== '') {
    $promo_price = floatval($promo_price_raw);
    if ($promo_price < 0) $promo_price = 0;
}

try {
    $conn = getDBConnection();

    if (!dbTableExists($conn, 'promo_products')) {
        $createSql = "CREATE TABLE promo_products (\n"
            . "  product_id INT(11) NOT NULL,\n"
            . "  promo_price DECIMAL(12,2) DEFAULT NULL,\n"
            . "  is_active TINYINT(1) NOT NULL DEFAULT 1,\n"
            . "  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,\n"
            . "  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n"
            . "  PRIMARY KEY (product_id)\n"
            . ") ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci";

        if (!$conn->query($createSql)) {
            setFlashMessage('Gagal membuat tabel promo_products!', 'danger');
            redirect('admin_dashboard.php?tab=konten');
        }
    }

    $stmt = $conn->prepare("REPLACE INTO promo_products (product_id, promo_price, is_active) VALUES (?, ?, ?)");
    $stmt->bind_param("idi", $product_id, $promo_price, $is_active);

    if ($stmt->execute()) {
        setFlashMessage('Promo berhasil disimpan!', 'success');
    } else {
        setFlashMessage('Gagal menyimpan promo!', 'danger');
    }

} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php?tab=konten');
?>
