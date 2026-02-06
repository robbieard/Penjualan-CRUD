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

if ($product_id <= 0 || empty($nama) || $harga <= 0 || $stok < 0) {
    setFlashMessage('Data produk tidak valid!', 'danger');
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
    
    $current_product = $result->fetch_assoc();
    $gambar_filename = $current_product['gambar'];
    

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['gambar'];
        
        if (!isAllowedFile($file['name'])) {
            setFlashMessage('Format file tidak didukung!', 'danger');
            redirect('edit_product.php?id=' . $product_id);
        }
        
        $new_filename = optimizeAndSaveUpload($file['tmp_name'], $file['name'], UPLOAD_FOLDER, 1280, 80, 82);
        if ($new_filename) {
          
            $old_image_path = UPLOAD_FOLDER . $gambar_filename;
            if (file_exists($old_image_path)) {
                @unlink($old_image_path);
            }
            $gambar_filename = $new_filename;
        } else {
            setFlashMessage('Gagal memproses gambar baru!', 'danger');
            redirect('edit_product.php?id=' . $product_id);
        }
    }
    
   
    $stmt = $conn->prepare("UPDATE products SET nama = ?, harga = ?, gambar = ?, deskripsi = ?, stok = ?, kategori = ?, subkategori = ? WHERE id = ?");
    $stmt->bind_param("sdssissi", $nama, $harga, $gambar_filename, $deskripsi, $stok, $kategori, $subkategori, $product_id);
    
    if ($stmt->execute()) {
        setFlashMessage('Produk berhasil diperbarui!', 'success');
    } else {
        setFlashMessage('Gagal memperbarui produk!', 'danger');
    }
    
} catch (Exception $e) {
    setFlashMessage('Terjadi kesalahan sistem!', 'danger');
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($conn)) $conn->close();
}

redirect('admin_dashboard.php');
?>
