<?php
include "koneksi.php";

$id            = (int)$_GET['id'];
$nis           = $_POST['nis'];
$nama          = $_POST['nama'];
$jenis_kelamin = $_POST['jenis_kelamin'];
$telp          = $_POST['telp'];
$alamat        = $_POST['alamat'];

$err = "";
$fotobaru = uploadFoto($_FILES['foto'], $err);

if ($fotobaru === false) {
    echo "Maaf, " . e($err);
    echo "<br><a href='form_ubah.php?id=$id'>Kembali Ke Form</a>";
    exit;
}

try {
    if ($fotobaru === null) {
        // Tidak ganti foto
        $sql = $pdo->prepare("UPDATE siswa SET nis=:nis, nama=:nama, jenis_kelamin=:jk,
                              telp=:telp, alamat=:alamat WHERE id=:id");
    } else {
        // Ganti foto: hapus foto lama dulu
        $cek = $pdo->prepare("SELECT foto FROM siswa WHERE id=:id");
        $cek->bindParam(':id', $id);
        $cek->execute();
        $lama = $cek->fetch();
        if ($lama && is_file("images/" . $lama['foto'])) {
            unlink("images/" . $lama['foto']);
        }

        $sql = $pdo->prepare("UPDATE siswa SET nis=:nis, nama=:nama, jenis_kelamin=:jk,
                              telp=:telp, alamat=:alamat, foto=:foto WHERE id=:id");
        $sql->bindParam(':foto', $fotobaru);
    }

    $sql->bindParam(':nis', $nis);
    $sql->bindParam(':nama', $nama);
    $sql->bindParam(':jk', $jenis_kelamin);
    $sql->bindParam(':telp', $telp);
    $sql->bindParam(':alamat', $alamat);
    $sql->bindParam(':id', $id);
    $sql->execute();

    header("location: index.php");
} catch (PDOException $ex) {
    echo "Maaf, terjadi kesalahan saat menyimpan data ke database.";
    echo "<br><a href='form_ubah.php?id=$id'>Kembali Ke Form</a>";
}