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

$user_id = (int)($_SESSION['user_id'] ?? 0);
if ($user_id <= 0) {
    setFlashMessage('Sesi tidak valid!', 'danger');
    redirect('history.php');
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


    $stmt = $conn->prepare("SELECT id, user_id, status FROM orders WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        setFlashMessage('Pesanan tidak ditemukan!', 'danger');
        redirect('history.php');
    }
    $order = $res->fetch_assoc();
    $stmt->close();

    if ((int)$order['user_id'] !== $user_id) {
        setFlashMessage('Akses ditolak.', 'danger');
        redirect('history.php');
    }

    $curr = (string)$order['status'];
    if (!in_array($curr, ['pending','dikirim'], true)) {
        setFlashMessage('Pesanan tidak dapat dibatalkan pada status saat ini.', 'danger');
        redirect('history.php');
    }

    $stmt = $conn->prepare("UPDATE orders SET status = 'batal_diminta' WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        setFlashMessage('Permintaan pembatalan diajukan. Menunggu konfirmasi admin.', 'success');
    } else {
        setFlashMessage('Gagal mengajukan pembatalan.', 'danger');
    }

} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($conn)) $conn->close();
}

redirect('history.php');
?>
