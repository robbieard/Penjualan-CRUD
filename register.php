<?php

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('signup.php');
}

$nama = trim($_POST['nama'] ?? '');
$no_telp = trim($_POST['no_telp'] ?? '');
$email = trim($_POST['email'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($nama) || empty($no_telp) || empty($email) || empty($password)) {
    setFlashMessage('Semua field harus diisi!', 'danger');
    redirect('signup.php');
}

try {
    $conn = getDBConnection();
    
  
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        setFlashMessage('Email sudah terdaftar!', 'danger');
        redirect('signup.php');
    }
    
    
    $stmt = $conn->prepare("INSERT INTO users (nama, no_telp, email, alamat, password, role) VALUES (?, ?, ?, ?, ?, 'user')");
    $stmt->bind_param("sssss", $nama, $no_telp, $email, $alamat, $password);
    
    if ($stmt->execute()) {
        setFlashMessage('Registrasi berhasil! Silakan login.', 'success');
        redirect('login.php');
    } else {
        setFlashMessage('Terjadi kesalahan saat registrasi!', 'danger');
        redirect('signup.php');
    }
    
} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
    redirect('signup.php');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}
?>
