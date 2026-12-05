<html>
<head>
<title>Aplikasi CRUD dengan PHP</title>
</head>
<body>
<h1>Ubah Data Siswa</h1>

<?php
include "koneksi.php";

$id = (int)$_GET['id'];

$sql = $pdo->prepare("SELECT * FROM siswa WHERE id=:id");
$sql->bindParam(':id', $id);
$sql->execute();
$data = $sql->fetch();
if (!$data) die("Data tidak ditemukan.");
?>

<form method="post" action="proses_ubah.php?id=<?php echo $id; ?>" enctype="multipart/form-data">
<table cellpadding="8">
  <tr>
    <td>NIS</td>
    <td><input type="text" name="nis" maxlength="11" value="<?php echo e($data['nis']); ?>" required></td>
  </tr>
  <tr>
    <td>Nama</td>
    <td><input type="text" name="nama" maxlength="50" value="<?php echo e($data['nama']); ?>" required></td>
  </tr>
  <tr>
    <td>Jenis Kelamin</td>
    <td>
      <input type="radio" name="jenis_kelamin" value="Laki-laki" <?php if ($data['jenis_kelamin'] == "Laki-laki") echo "checked"; ?>> Laki-laki
      <input type="radio" name="jenis_kelamin" value="Perempuan" <?php if ($data['jenis_kelamin'] == "Perempuan") echo "checked"; ?>> Perempuan
    </td>
  </tr>
  <tr>
    <td>Telepon</td>
    <td><input type="text" name="telp" maxlength="15" value="<?php echo e($data['telp']); ?>" required></td>
  </tr>
  <tr>
    <td>Alamat</td>
    <td><textarea name="alamat" required><?php echo e($data['alamat']); ?></textarea></td>
  </tr>
  <tr>
    <td>Foto</td>
    <td>
      <img src="images/<?php echo e($data['foto']); ?>" width="90" height="120"><br>
      <input type="file" name="foto" accept="image/jpeg,image/png">
      <br><small>Kosongkan jika tidak ingin mengganti foto</small>
    </td>
  </tr>
</table>

<hr>
<input type="submit" value="Ubah">
<a href="index.php"><input type="button" value="Batal"></a>
</form>
</body>
</html>