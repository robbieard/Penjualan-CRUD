<?php
// add_product.php - Add Product Handler
require_once 'config.php';

if (!isAdmin()) {
    setFlashMessage('Silakan login sebagai admin.', 'danger');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_dashboard.php');
}

$nama = trim($_POST['nama'] ?? '');
$harga = floatval($_POST['harga'] ?? 0);
$stok = intval($_POST['stok'] ?? 0);
$deskripsi = trim($_POST['deskripsi'] ?? '');

$kategori = strtolower(trim($_POST['kategori'] ?? 'produk'));
$subkategori = strtolower(trim($_POST['subkategori'] ?? ''));

$allowed_kategori = ['bibit', 'pupuk', 'pestisida', 'alat pertanian'];
$allowed_subkategori = ['herbisida', 'fungisida', 'insektisida'];

if (!in_array($kategori, $allowed_kategori, true)) {
    $kategori = 'produk';
}

if ($kategori !== 'pestisida') {
    $subkategori = '';
} else {
    if (!in_array($subkategori, $allowed_subkategori, true)) {
        $subkategori = '';
    }
}

if (empty($nama) || $harga <= 0 || $stok < 0) {
    setFlashMessage('Data produk tidak valid!', 'danger');
    redirect('admin_dashboard.php');
}

// Handle file upload
$gambar_filename = '';
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['gambar'];

    if (!isAllowedFile($file['name'])) {
        setFlashMessage('Format file tidak didukung!', 'danger');
        redirect('admin_dashboard.php');
    }

    $optimized = optimizeAndSaveUpload($file['tmp_name'], $file['name'], UPLOAD_FOLDER, 1280, 80, 82);
    if (!$optimized) {
        setFlashMessage('Gagal memproses gambar (format tidak didukung atau server GD tidak tersedia).', 'danger');
        redirect('admin_dashboard.php');
    }
    $gambar_filename = $optimized;
} else {
    setFlashMessage('Gambar produk wajib diupload!', 'danger');
    redirect('admin_dashboard.php');
}

try {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("INSERT INTO products (nama, harga, gambar, deskripsi, stok, kategori, subkategori) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sdssiss", $nama, $harga, $gambar_filename, $deskripsi, $stok, $kategori, $subkategori);
    
    if ($stmt->execute()) {
        setFlashMessage('Produk berhasil ditambahkan!', 'success');
    } else {
        setFlashMessage('Gagal menambahkan produk!', 'danger');
    }
    
} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php');
?>
