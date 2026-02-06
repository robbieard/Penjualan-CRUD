<?php
// auth.php - Login Processing
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$nama = trim($_POST['nama'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($nama) || empty($password)) {
    setFlashMessage('Nama dan password harus diisi!', 'danger');
    redirect('login.php');
}

try {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT id, nama, role, password FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setFlashMessage('Nama atau password tidak valid!', 'danger');
        redirect('login.php');
    }
    
    $user = $result->fetch_assoc();
    

    if ($user['password'] === $password) {
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
        
        
        if ($user['role'] === 'admin') {
            redirect('admin_dashboard.php');
        } else {
            redirect('user_dashboard.php');
        }
    } else {
        setFlashMessage('Nama atau password tidak valid!', 'danger');
        redirect('login.php');
    }
    
} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
    redirect('login.php');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>
