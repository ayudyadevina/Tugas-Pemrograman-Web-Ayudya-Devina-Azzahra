<?php include "koneksi.php"; ?>
<html>
<head>
<title>Aplikasi CRUD Plus Upload Gambar dengan PHP</title>
</head>
<body>
<h1>Data Siswa</h1>
<a href="form_simpan.php">Tambah Data</a><br><br>
<table border="1" width="100%" cellpadding="6">
  <tr>
    <th>Foto</th>
    <th>NIS</th>
    <th>Nama</th>
    <th>Jenis Kelamin</th>
    <th>Telepon</th>
    <th>Alamat</th>
    <th colspan="2">Aksi</th>
  </tr>
  <?php
  $sql = $pdo->prepare("SELECT * FROM siswa");
  $sql->execute();

  while ($data = $sql->fetch()) {
    echo "<tr>";
    echo "<td><img src='images/" . e($data['foto']) . "' width='100' height='100'></td>";
    echo "<td>" . e($data['nis']) . "</td>";
    echo "<td>" . e($data['nama']) . "</td>";
    echo "<td>" . e($data['jenis_kelamin']) . "</td>";
    echo "<td>" . e($data['telp']) . "</td>";
    echo "<td>" . e($data['alamat']) . "</td>";
    echo "<td><a href='form_ubah.php?id=" . (int)$data['id'] . "'>Ubah</a></td>";
    echo "<td><a href='proses_hapus.php?id=" . (int)$data['id'] . "' onclick=\"return confirm('Hapus data ini?')\">Hapus</a></td>";
    echo "</tr>";
  }
  ?>
</table>
</body>
</html>