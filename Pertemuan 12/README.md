# CRUD Data Siswa dengan Upload Pas Foto

**CRUD Data Siswa dengan Upload Pas Foto** adalah aplikasi web sederhana untuk mengelola data siswa baru yang dilengkapi fitur unggah pas foto. Pengguna dapat menambah, melihat, mengubah, dan menghapus data siswa, sedangkan foto yang diunggah disimpan pada folder server dan namanya dicatat pada database. Aplikasi ini dibuat sebagai tugas mata kuliah **Pemrograman Web** dengan PHP (PDO) sebagai lapisan logika dan MySQL sebagai lapisan data.

## 1. Tujuan

Aplikasi ini dibuat untuk:

* menerapkan operasi CRUD (Create, Read, Update, Delete) pada database MySQL menggunakan PHP dan PDO;
* melengkapi biodata siswa dengan pas foto ukuran 3 x 4 yang diunggah melalui formulir Tambah Siswa;
* mempelajari proses unggah berkas di PHP, mulai dari `enctype="multipart/form-data"`, `$_FILES`, hingga `move_uploaded_file()`;
* menerapkan validasi berkas unggahan (tipe, ukuran, dan penamaan ulang file);
* menjaga konsistensi data dengan menghapus file foto lama saat foto diganti atau data dihapus.

## 2. Konsep

Konsep aplikasi ini adalah pengelolaan data yang sederhana dan mudah dipahami. Setiap siswa memiliki NIS, nama, jenis kelamin, nomor telepon, alamat, dan satu pas foto. Foto tidak disimpan di dalam database, melainkan di folder `images/`, sedangkan database hanya menyimpan nama filenya. Cara ini membuat database tetap ringan dan foto mudah ditampilkan kembali melalui tag `<img>`.

Nama file foto dibuat unik dengan menggabungkan tanggal dan jam unggah, ditambah kode acak, sehingga dua siswa yang mengunggah file bernama sama tidak akan saling menimpa.

## 3. Fitur Aplikasi

### A. Halaman Data Siswa (Read)

Halaman `index.php` menampilkan seluruh data siswa dalam bentuk tabel, lengkap dengan foto, NIS, nama, jenis kelamin, telepon, alamat, serta tautan **Ubah** dan **Hapus**. Data diambil dengan query `SELECT * FROM siswa` menggunakan PDO. Tautan **Tambah Data** tersedia di atas tabel.

**Tangkapan layar:**

![Gambar 1. Halaman data siswa](screenshots/index.png)

*Gambar 1. Halaman data siswa beserta foto*

### B. Tambah Data Siswa (Create)

Formulir pada `form_simpan.php` berisi kolom NIS, nama, jenis kelamin (radio button), telepon, alamat, dan foto. Data dikirim ke `proses_simpan.php` yang mengunggah foto lebih dahulu, kemudian menyimpan data ke tabel `siswa`. Jika penyimpanan ke database gagal, file foto yang sudah terunggah dihapus kembali agar folder tidak berisi file yatim.

Aturan pada formulir tambah data:

| Kolom         | Aturan                                                |
| ------------- | ----------------------------------------------------- |
| NIS           | Wajib diisi, maksimal 11 karakter                     |
| Nama          | Wajib diisi, maksimal 50 karakter                     |
| Jenis kelamin | Wajib dipilih (Laki-laki atau Perempuan)              |
| Telepon       | Wajib diisi, maksimal 15 karakter                     |
| Alamat        | Wajib diisi                                           |
| Foto          | Wajib diisi, format JPG atau PNG, maksimal 2 MB       |

Validasi isian dilakukan di sisi klien melalui atribut HTML5 (`required`, `maxlength`, `accept`), sedangkan validasi foto dilakukan di sisi server.

**Tangkapan layar:**

![Gambar 2. Formulir tambah data](screenshots/form-simpan.png)

*Gambar 2. Formulir Tambah Data Siswa*

![Gambar 3. Pesan kesalahan upload](screenshots/error-upload.png)

*Gambar 3. Pesan kesalahan saat format atau ukuran foto tidak sesuai*

### C. Ubah Data Siswa (Update)

Tautan **Ubah** membuka `form_ubah.php?id=...` yang sudah terisi data lama, termasuk pratinjau foto saat ini. Perubahan diproses oleh `proses_ubah.php` dengan dua kemungkinan:

* **Foto tidak diganti:** hanya data teks yang diperbarui, foto lama tetap dipakai.
* **Foto diganti:** foto baru diunggah, foto lama dihapus dari folder `images/`, lalu nama file baru disimpan ke database.

**Tangkapan layar:**

![Gambar 4. Formulir ubah data](screenshots/form-ubah.png)

*Gambar 4. Formulir Ubah Data Siswa dengan foto saat ini*

### D. Hapus Data Siswa (Delete)

Tautan **Hapus** memunculkan konfirmasi, lalu `proses_hapus.php` menghapus file foto dari folder `images/` dan baris data dari tabel `siswa`.

**Tangkapan layar:**

![Gambar 5. Konfirmasi hapus](screenshots/hapus.png)

*Gambar 5. Konfirmasi sebelum data dihapus*

### E. Keamanan

Langkah keamanan yang diterapkan:

* seluruh query memakai **prepared statements (PDO)** untuk mencegah SQL injection;
* seluruh data yang ditampilkan di-escape dengan `htmlspecialchars` melalui fungsi `e()` untuk mencegah XSS;
* tipe foto diperiksa dari isi file memakai `getimagesize()`, bukan hanya dari ekstensinya, sehingga file seperti `.php` yang diganti nama tidak lolos;
* ukuran foto dibatasi 2 MB;
* foto disimpan dengan nama acak yang dibuat server;
* parameter `id` dikonversi ke bilangan bulat (`(int)`) sebelum dipakai.

## 4. Alur Penggunaan

```text
Membuka Halaman Data Siswa (index.php)
          ↓
Klik "Tambah Data"
          ↓
Mengisi Formulir dan Memilih Foto (form_simpan.php)
          ↓
Foto Divalidasi dan Diunggah ke Folder images/ (proses_simpan.php)
          ↓
Data Disimpan ke Tabel siswa
          ↓
Kembali ke Halaman Data Siswa
          ↓
Ubah Data (form_ubah.php → proses_ubah.php)
atau Hapus Data (proses_hapus.php)
```

## 5. Struktur Halaman

| Halaman       | Berkas              | Fungsi                                            |
| ------------- | ------------------- | ------------------------------------------------- |
| Data siswa    | `index.php`         | Menampilkan seluruh data siswa dan fotonya        |
| Form tambah   | `form_simpan.php`   | Formulir input data siswa baru                    |
| Proses tambah | `proses_simpan.php` | Mengunggah foto dan menyimpan data ke database    |
| Form ubah     | `form_ubah.php`     | Formulir perubahan data yang sudah terisi         |
| Proses ubah   | `proses_ubah.php`   | Memperbarui data dan mengganti foto bila diperlukan |
| Proses hapus  | `proses_hapus.php`  | Menghapus data dan file foto                      |
| Koneksi       | `koneksi.php`       | Koneksi PDO dan fungsi bantu (`e()`, `uploadFoto()`) |

## 6. Struktur Database

Database bernama `mynotescode` memiliki satu tabel dengan mesin InnoDB dan karakter `utf8mb4`.

**Tabel `siswa`**

| Field         | Tipe                 | Keterangan                          |
| ------------- | -------------------- | ----------------------------------- |
| id            | INT(11) (PK, AI)     | ID siswa                            |
| nis           | VARCHAR(11)          | Nomor induk siswa                   |
| nama          | VARCHAR(50)          | Nama siswa                          |
| jenis_kelamin | VARCHAR(10)          | Laki-laki atau Perempuan            |
| telp          | VARCHAR(15)          | Nomor telepon                       |
| alamat        | TEXT                 | Alamat siswa                        |
| foto          | VARCHAR(200)         | Nama file foto pada folder `images/` |

Kode pembuatan tabel:

```sql
CREATE DATABASE IF NOT EXISTS mynotescode;
USE mynotescode;

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nis` varchar(11) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `jenis_kelamin` varchar(10) NOT NULL,
  `telp` varchar(15) NOT NULL,
  `alamat` text NOT NULL,
  `foto` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 7. Arsitektur Aplikasi

| Lapisan            | Teknologi              | Peran                                                                     |
| ------------------ | ---------------------- | ------------------------------------------------------------------------- |
| Presentation Layer | HTML                   | Formulir dan tabel data siswa                                             |
| Application Layer  | PHP                    | Pengolahan form, validasi dan unggah foto, serta logika CRUD              |
| Data Layer         | MySQL (PDO) dan folder `images/` | Penyimpanan data teks pada database dan file foto pada server   |

## 8. Struktur File

```text
crud_upload/
├── index.php             # tampil data siswa (Read)
├── form_simpan.php       # form tambah data
├── proses_simpan.php     # proses tambah data dan upload foto (Create)
├── form_ubah.php         # form ubah data
├── proses_ubah.php       # proses ubah data dan ganti foto (Update)
├── proses_hapus.php      # proses hapus data dan foto (Delete)
├── koneksi.php           # koneksi PDO dan fungsi bantu
├── images/               # tempat penyimpanan foto
└── screenshots/          # tangkapan layar untuk dokumentasi
```

## 9. Teknologi yang Digunakan

Aplikasi dikembangkan menggunakan:

* **HTML**: untuk struktur formulir dan tabel;
* **PHP**: untuk logika aplikasi, unggah berkas, dan CRUD;
* **MySQL dan PDO**: untuk penyimpanan data, dikelola melalui phpMyAdmin;
* **XAMPP (Apache dan MySQL)**: untuk menjalankan aplikasi di komputer lokal;
* **Visual Studio Code**: untuk penulisan kode.

## 10. Menjalankan Aplikasi

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`, klik tab **SQL**, tempel kode SQL pada bagian 6, lalu klik **Kirim**. Database `mynotescode` beserta tabel `siswa` akan terbentuk.
3. Salin folder `crud_upload` ke `C:\xampp\htdocs\`, lalu pastikan folder `images` ada di dalamnya.
4. Buka `koneksi.php` dan sesuaikan `$username` dan `$password` jika berbeda (secara bawaan `root` dan kosong).
5. Buka `http://localhost/crud_upload/` di browser.

## 11. Pengujian

Pengujian dilakukan secara manual. Kolom hasil diisi setelah setiap skenario dicoba.

| No | Pengujian                  | Kriteria Keberhasilan                                          | Hasil |
| -- | -------------------------- | -------------------------------------------------------------- | ----- |
| 1  | Tambah data dengan foto    | Data tampil di tabel dan file foto ada di folder `images/`     |       |
| 2  | Unggah file bukan gambar   | Ditolak dengan pesan "Foto harus berformat JPG atau PNG"       |       |
| 3  | Unggah foto lebih dari 2 MB | Ditolak dengan pesan ukuran maksimal 2 MB                     |       |
| 4  | Ubah data tanpa ganti foto | Data berubah, foto lama tetap tampil                           |       |
| 5  | Ubah data dengan foto baru | Foto baru tampil, file foto lama terhapus dari folder          |       |
| 6  | Hapus data                 | Baris hilang dari tabel dan file foto terhapus dari folder     |       |
| 7  | Jenis kelamin pada form ubah | Pilihan radio sesuai dengan data yang tersimpan              |       |

## 12. Dokumentasi

Aplikasi ini dijalankan secara lokal dan belum di-deploy ke hosting publik. Seluruh halaman didokumentasikan melalui tangkapan layar pada folder `screenshots/`.

Hal yang belum termasuk dalam ruang lingkup: login dan pembagian hak akses, pencarian dan pagination data, pengubahan ukuran foto otomatis menjadi 3 x 4, serta perlindungan token CSRF.

## 13. Kredit

* Materi dan studi kasus: blog Fajar Baskoro, *Membuat Upload Pas Foto Pelengkap Pendaftaran*.
* Referensi kode: mynotescode.com, *Cara Membuat CRUD Plus Upload Gambar dengan PHP dan MySQL*.