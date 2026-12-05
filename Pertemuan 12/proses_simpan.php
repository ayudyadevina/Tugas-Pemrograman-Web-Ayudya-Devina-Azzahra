<?php
include "koneksi.php";

$nis           = $_POST['nis'];
$nama          = $_POST['nama'];
$jenis_kelamin = $_POST['jenis_kelamin'];
$telp          = $_POST['telp'];
$alamat        = $_POST['alamat'];

$err = "";
$fotobaru = uploadFoto($_FILES['foto'], $err);
if ($fotobaru === null) $err = "Foto wajib diisi.";

if ($fotobaru === false || $fotobaru === null) {
    echo "Maaf, " . e($err);
    echo "<br><a href='form_simpan.php'>Kembali Ke Form</a>";
    exit;
}

try {
    $sql = $pdo->prepare("INSERT INTO siswa(nis, nama, jenis_kelamin, telp, alamat, foto)
                        VALUES(:nis, :nama, :jk, :telp, :alamat, :foto)");
    $sql->bindParam(':nis', $nis);
    $sql->bindParam(':nama', $nama);
    $sql->bindParam(':jk', $jenis_kelamin);
    $sql->bindParam(':telp', $telp);
    $sql->bindParam(':alamat', $alamat);
    $sql->bindParam(':foto', $fotobaru);
    $sql->execute();

    header("location: index.php");
} catch (PDOException $ex) {
    unlink(__DIR__ . "/images/" . $fotobaru); // buang foto kalau simpan DB gagal
    echo "Maaf, terjadi kesalahan saat menyimpan data ke database.";
    echo "<br><a href='form_simpan.php'>Kembali Ke Form</a>";
}