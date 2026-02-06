<?php
require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_dashboard.php?tab=riwayat');
}

$order_id = intval($_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    setFlashMessage('Pesanan tidak valid!', 'danger');
    redirect('admin_dashboard.php?tab=riwayat');
}

try {
    $conn = getDBConnection();

    
    $stmt = $conn->prepare("SELECT status FROM orders WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        setFlashMessage('Pesanan tidak ditemukan!', 'danger');
        redirect('admin_dashboard.php?tab=riwayat');
    }
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!in_array((string)$row['status'], ['selesai','batal_disetujui'], true)) {
        setFlashMessage('Pesanan belum final sehingga tidak bisa dihapus dari riwayat.', 'danger');
        redirect('admin_dashboard.php?tab=riwayat');
    }

    $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) setFlashMessage('Pesanan dihapus dari riwayat.', 'success');
    else setFlashMessage('Gagal menghapus pesanan.', 'danger');

} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php?tab=riwayat');
?>
