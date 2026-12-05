<html>
<head>
<title>Aplikasi CRUD dengan PHP</title>
</head>
<body>
<h1>Tambah Data Siswa</h1>
<form method="post" action="proses_simpan.php" enctype="multipart/form-data">
<table cellpadding="8">
  <tr>
    <td>NIS</td>
    <td><input type="text" name="nis" maxlength="11" required></td>
  </tr>
  <tr>
    <td>Nama</td>
    <td><input type="text" name="nama" maxlength="50" required></td>
  </tr>
  <tr>
    <td>Jenis Kelamin</td>
    <td>
      <input type="radio" name="jenis_kelamin" value="Laki-laki" required> Laki-laki
      <input type="radio" name="jenis_kelamin" value="Perempuan"> Perempuan
    </td>
  </tr>
  <tr>
    <td>Telepon</td>
    <td><input type="text" name="telp" maxlength="15" required></td>
  </tr>
  <tr>
    <td>Alamat</td>
    <td><textarea name="alamat" required></textarea></td>
  </tr>
  <tr>
    <td>Foto</td>
    <td><input type="file" name="foto" accept="image/jpeg,image/png" required></td>
  </tr>
</table>

<hr>
<input type="submit" value="Simpan">
<a href="index.php"><input type="button" value="Batal"></a>
</form>
</body>
</html>