<?php
$host     = "localhost";
$username = "root";
$password = "";
$database = "mynotescode";

$pdo = new PDO(
    "mysql:host=$host;dbname=$database;charset=utf8mb4",
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Escape output supaya aman dari XSS
function e($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Return: nama file baru (sukses), null (tidak ada file), false (gagal, lihat $err)
function uploadFoto($f, &$err) {
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = "Upload gagal."; return false; }
    if ($f['size'] > 2 * 1024 * 1024) { $err = "Ukuran foto maksimal 2 MB."; return false; }

    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (!$info || !isset($allowed[$info[2]])) {
        $err = "Foto harus berformat JPG atau PNG.";
        return false;
    }

    $nama = date('dmYHis') . bin2hex(random_bytes(4)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/images/' . $nama)) {
        $err = "Gagal menyimpan foto.";
        return false;
    }
    return $nama;
}