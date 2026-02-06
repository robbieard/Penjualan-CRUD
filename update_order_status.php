<?php

require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_dashboard.php');
}

$order_id = intval($_POST['order_id'] ?? 0);
$status = $_POST['status'] ?? '';

if ($order_id <= 0 || !in_array($status, ['pending', 'dikirim', 'selesai', 'batal_diminta', 'batal_disetujui'], true)) {
    setFlashMessage('Status tidak valid!', 'danger');
    redirect('admin_dashboard.php');
}

try {
    $conn = getDBConnection();


    $result = $conn->query("SHOW COLUMNS FROM orders LIKE 'status'");
    if ($result && ($col = $result->fetch_assoc())) {
        $type = strtolower((string)($col['Type'] ?? ''));
        if (strpos($type, "enum(") === 0) {
            $needAlter = false;
            foreach (['pending','dikirim','selesai','batal_diminta','batal_disetujui'] as $opt) {
                if (strpos($type, "'{$opt}'") === false) { $needAlter = true; break; }
            }
            if ($needAlter) {
                $conn->query("ALTER TABLE orders MODIFY status ENUM('pending','dikirim','selesai','batal_diminta','batal_disetujui') NOT NULL DEFAULT 'pending'");
            }
        }
    }
    if ($result) $result->free();


    $stmt = $conn->prepare("SELECT product_id, quantity, status FROM orders WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        setFlashMessage('Pesanan tidak ditemukan!', 'danger');
        redirect('admin_dashboard.php');
    }
    $order = $res->fetch_assoc();
    $stmt->close();

    $prev_status = (string)$order['status'];
    $product_id = (int)$order['product_id'];
    $qty = (int)$order['quantity'];

    $conn->begin_transaction();


    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $order_id);
    $okUpdate = $stmt->execute();

    
    $shouldRestock = ($status === 'batal_disetujui') && ($prev_status !== 'batal_disetujui');
    if ($shouldRestock && $okUpdate && $product_id > 0 && $qty > 0) {
        $stmt2 = $conn->prepare("UPDATE products SET stok = stok + ? WHERE id = ?");
        $stmt2->bind_param('ii', $qty, $product_id);
        $stmt2->execute();
        $stmt2->close();
    }

    if ($okUpdate) {
        $conn->commit();
        setFlashMessage('Status pesanan berhasil diperbarui!', 'success');
    } else {
        $conn->rollback();
        setFlashMessage('Gagal memperbarui status!', 'danger');
    }

} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php');
?>
