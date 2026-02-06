<?php

define('DB_HOST', 'sql310.infinityfree.com');
define('DB_USER', 'if0_40904365');
define('DB_PASS', 'vincxporaaa24');
define('DB_NAME', 'if0_40904365_tanisinta_db');
define('DB_CHARSET', 'utf8mb4');


function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset(DB_CHARSET);
    return $conn;
}


if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


define('UPLOAD_FOLDER', __DIR__ . '/static/uploads/');
define('ALLOWED_EXTENSIONS', ['png', 'jpg', 'jpeg', 'gif', 'webp']);


function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}


function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}


function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'user';
}


function redirect($url) {
    header("Location: $url");
    exit();
}


function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}


function isAllowedFile($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ALLOWED_EXTENSIONS);
}

function dbTableExists($conn, $tableName) {
    $tableName = trim((string)$tableName);
    if ($tableName === '') return false;

    $safe = $conn->real_escape_string($tableName);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    if (!$result) return false;
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
}

function dbColumnExists($conn, $tableName, $columnName) {
    $tableName = trim((string)$tableName);
    $columnName = trim((string)$columnName);
    if ($tableName === '' || $columnName === '') return false;

    $safeTable = $conn->real_escape_string($tableName);
    $safeCol = $conn->real_escape_string($columnName);
    $result = $conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    if (!$result) return false;
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
}


function generateUniqueFilename($originalFilename) {
    $ext = pathinfo($originalFilename, PATHINFO_EXTENSION);
    return uniqid() . '_' . time() . '.' . $ext;
}


function generateUniqueFilenameWithExt($ext) {
    $ext = strtolower(ltrim((string)$ext, '.'));
    if ($ext === '') $ext = 'jpg';
    return uniqid() . '_' . time() . '.' . $ext;
}

function hasTransparency($img) {
    if (!function_exists('imagecolortransparent')) return false;
    $index = imagecolortransparent($img);
    if ($index >= 0) return true;
    if (!function_exists('imagesx') || !function_exists('imagesy')) return false;
    $w = imagesx($img); $h = imagesy($img);
    for ($x = 0; $x < $w; $x++) {
        for ($y = 0; $y < $h; $y++) {
            $rgba = imagecolorat($img, $x, $y);
            if ((($rgba & 0x7F000000) >> 24) > 0) return true;
        }
    }
    return false;
}

function optimizeAndSaveUpload($tmpPath, $originalName, $targetDir, $maxDim = 1280, $qualityWebp = 80, $qualityJpeg = 82) {
    if (!file_exists($tmpPath) || !is_readable($tmpPath)) return null;
    if (!file_exists($targetDir)) @mkdir($targetDir, 0777, true);

    $info = @getimagesize($tmpPath);
    if ($info === false) return null;
    $mime = $info['mime'] ?? '';

    $create = null;
    switch ($mime) {
        case 'image/jpeg':
        case 'image/pjpeg':
            $create = 'imagecreatefromjpeg';
            break;
        case 'image/png':
            $create = 'imagecreatefrompng';
            break;
        case 'image/webp':
            $create = function_exists('imagecreatefromwebp') ? 'imagecreatefromwebp' : null;
            break;
        case 'image/gif':
            $create = 'imagecreatefromgif';
            break;
        default:
            return null;
    }
    if (!$create || !function_exists($create)) return null;

    $src = @$create($tmpPath);
    if (!$src) return null;

    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $scale = 1.0;
    if ($srcW > $maxDim || $srcH > $maxDim) {
        $scale = min($maxDim / max(1, $srcW), $maxDim / max(1, $srcH));
    }
    $dstW = max(1, (int)floor($srcW * $scale));
    $dstH = max(1, (int)floor($srcH * $scale));

    $dst = imagecreatetruecolor($dstW, $dstH);

    $transparent = false;
    if ($mime === 'image/png' || $mime === 'image/gif' || $mime === 'image/webp') {
        $transparent = hasTransparency($src);
    }

    if ($transparent) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transColour = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transColour);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

    $canWebp = function_exists('imagewebp');
    $saved = false;
    $filename = '';

    if ($canWebp) {
        $filename = generateUniqueFilenameWithExt('webp');
        $outPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $saved = @imagewebp($dst, $outPath, $qualityWebp);
        if ($saved) {
           
            if (function_exists('imagepalettetotruecolor')) @imagepalettetotruecolor($dst);
        }
    }

    if (!$saved) {
        if ($transparent && function_exists('imagepng')) {
            $filename = generateUniqueFilenameWithExt('png');
            $outPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
            
            $saved = @imagepng($dst, $outPath, 7);
        } else {
            $filename = generateUniqueFilenameWithExt('jpg');
            $outPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
            if (function_exists('imagejpeg')) {
                
                $saved = @imagejpeg($dst, $outPath, $qualityJpeg);
            }
        }
    }

    imagedestroy($src);
    imagedestroy($dst);

    return $saved ? $filename : null;
}


if (!file_exists(UPLOAD_FOLDER)) {
    mkdir(UPLOAD_FOLDER, 0777, true);
}
?>
