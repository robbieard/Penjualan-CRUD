<?php
require_once 'config.php';

if (!isUser()) {
    setFlashMessage('Silakan login sebagai user.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('history.php');
}

$order_id = intval($_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    setFlashMessage('Pesanan tidak valid!', 'danger');
    redirect('history.php');
}

if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
    setFlashMessage('Bukti pembayaran wajib diupload!', 'danger');
    redirect('history.php');
}

$file = $_FILES['payment_proof'];
if (!isAllowedFile($file['name'])) {
    setFlashMessage('Format file tidak didukung!', 'danger');
    redirect('history.php');
}

$user_id = (int)$_SESSION['user_id'];

try {
    $conn = getDBConnection();

    if (dbTableExists($conn, 'orders')) {
        if (!dbColumnExists($conn, 'orders', 'payment_proof')) {
            $conn->query("ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL");
        }
    }

    $stmt = $conn->prepare("SELECT id, payment_method, user_id FROM orders WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        setFlashMessage('Pesanan tidak ditemukan!', 'danger');
        redirect('history.php');
    }

    $order = $result->fetch_assoc();
    $stmt->close();

    if ((int)$order['user_id'] !== $user_id) {
        setFlashMessage('Akses ditolak.', 'danger');
        redirect('history.php');
    }

    if (strtoupper((string)$order['payment_method']) !== 'TRANSFER') {
        setFlashMessage('Metode pembayaran pesanan ini bukan transfer.', 'danger');
        redirect('history.php');
    }

    $proof_dir = UPLOAD_FOLDER . 'payment_proofs/';
    if (!file_exists($proof_dir)) {
        mkdir($proof_dir, 0777, true);
    }

    $filename = generateUniqueFilename($file['name']);
    $upload_path = $proof_dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        setFlashMessage('Gagal upload bukti pembayaran!', 'danger');
        redirect('history.php');
    }

    $stmt = $conn->prepare("UPDATE orders SET payment_proof = ? WHERE id = ?");
    $stmt->bind_param('si', $filename, $order_id);
    $stmt->execute();
    $stmt->close();

    setFlashMessage('Bukti pembayaran berhasil diupload. Menunggu verifikasi admin.', 'success');

} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($conn)) $conn->close();
}

redirect('history.php');
?>
