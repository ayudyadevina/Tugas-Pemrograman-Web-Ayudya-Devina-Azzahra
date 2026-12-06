| Keterangan | Isi                  |
| ---------- | -------------------- |
| Nama       | Ayudya Devina Azzahra|
| NRP        | 5025251101           |
| Kelas      | Pemrograman Web B    |
| Tahun      | 2026                 |

# PPDB Online SMK Nusantara: Modul Manajemen Pengguna dan Role

Dokumen ini melanjutkan aplikasi **PPDB Online SMK Nusantara** dengan menambahkan modul **manajemen pengguna** dan **Role-Based Access Control (RBAC)** berdasarkan *Hands-On Lab Implementasi CRUD Manajemen Pengguna dan Role*. Admin dapat menambah, melihat, mengubah, dan menghapus akun pengguna, mencari dan memfilter pengguna berdasarkan role, serta memantau aktivitas melalui log. Seluruh halaman dibatasi sesuai hak akses role masing-masing. 
**Identitas pembuat:**

## 1. Tujuan

Modul ini dibuat untuk:

* menerapkan operasi CRUD (Create, Read, Update, Delete) pada data akun pengguna;
* menambah pembagian role dari dua menjadi empat, yaitu **admin**, **panitia**, **verifikator**, dan **siswa**;
* menerapkan Role-Based Access Control sehingga setiap halaman hanya dapat dibuka oleh role yang berhak;
* menyediakan pencarian, filter role, dan pagination pada daftar pengguna;
* menjaga integritas data melalui aturan penghapusan dan perubahan role yang aman;
* mencatat aktivitas penting pengguna dalam log sebagai jejak audit.

## 2. Konsep dan Pembagian Role

Pada versi sebelumnya aplikasi hanya mengenal admin dan siswa. Pekerjaan admin yang menumpuk dipecah menjadi dua peran staf: **panitia** yang memantau data, dan **verifikator** yang memeriksa berkas dan menentukan status pendaftaran. Dengan begitu, setiap orang hanya memegang hak akses sesuai tugasnya (*principle of least privilege*).

Matriks hak akses:

| Fitur                                        | Admin | Panitia        | Verifikator | Siswa |
| -------------------------------------------- | :---: | :------------: | :---------: | :---: |
| Dashboard admin, data siswa, jurusan, pengaturan | ✓ | –              | –           | –     |
| Melihat data pendaftar dan berkas            | ✓     | ✓ (hanya baca) | ✓           | –     |
| Mengubah status pendaftaran                  | ✓     | –              | ✓           | –     |
| Laporan                                      | ✓     | ✓              | –           | –     |
| Manajemen pengguna                           | ✓     | –              | –           | –     |
| Log aktivitas                                | ✓     | –              | –           | –     |
| Biodata, pendaftaran, upload berkas, status  | –     | –              | –           | ✓     |

Halaman awal setelah login juga menyesuaikan role: admin ke Dashboard Admin, panitia dan verifikator ke halaman Data Pendaftar, dan siswa ke Dashboard Siswa.

## 3. Fitur

### A. Manajemen Pengguna (Admin)

Halaman `admin/pengguna.php` menampilkan seluruh akun dalam tabel yang berisi ID, nama, email, role (dengan lencana warna), dan tanggal dibuat. Fitur yang tersedia:

* **Pencarian** berdasarkan nama, email, atau ID;
* **Filter role** (Semua role, Admin, Panitia, Verifikator, Siswa), dapat digabung dengan pencarian;
* **Pagination** sebanyak 10 data per halaman, dengan parameter pencarian tetap terbawa saat pindah halaman;
* tombol **Ubah** dan **Hapus** pada setiap baris, serta tombol **+ Tambah pengguna**.

**Tangkapan layar:**

![Gambar 1. Daftar pengguna](screenshots/pengguna-daftar.png)

*Gambar 1. Daftar pengguna dengan pencarian, filter role, dan pagination*

![Gambar 2. Hasil pencarian dan filter](screenshots/pengguna-filter.png)

*Gambar 2. Hasil pencarian dan filter role*

### B. Tambah dan Ubah Pengguna

Form tambah dan ubah menggunakan satu berkas, yaitu `admin/pengguna-form.php`. Tanpa parameter `id` form berfungsi untuk menambah akun, sedangkan dengan `?id=...` form terisi data lama untuk diubah. Saat mengubah, kolom password boleh dikosongkan agar password lama tetap dipakai.

Aturan validasi (dilakukan di sisi server, dengan atribut HTML5 sebagai bantuan di sisi klien):

| Kolom    | Aturan                                                                              |
| -------- | ----------------------------------------------------------------------------------- |
| Nama     | Wajib diisi, maksimal 100 karakter                                                  |
| Email    | Wajib diisi, format valid, maksimal 120 karakter, dan harus unik                    |
| Role     | Wajib salah satu dari admin, panitia, verifikator, atau siswa                       |
| Password | Wajib minimal 8 karakter saat menambah; saat mengubah boleh kosong (tidak diganti) |

Aturan tambahan saat mengubah role:

* admin tidak dapat mengubah role akunnya sendiri, supaya tidak terkunci dari sistem;
* siswa yang sudah memiliki pendaftaran tidak dapat diubah rolenya, supaya data pendaftaran tidak menjadi yatim.

Pesan kesalahan ditampilkan dalam kotak berwarna merah dan isian yang sudah benar tetap terisi kembali. Password disimpan sebagai hash dengan `password_hash()`.

**Tangkapan layar:**

![Gambar 3. Form tambah pengguna](screenshots/pengguna-tambah.png)

*Gambar 3. Form tambah pengguna*

![Gambar 4. Pesan validasi](screenshots/pengguna-error.png)

*Gambar 4. Pesan validasi pada form pengguna*

![Gambar 5. Form ubah pengguna](screenshots/pengguna-ubah.png)

*Gambar 5. Form ubah pengguna dengan data terisi*

### C. Hapus Pengguna

Penghapusan hanya dapat dilakukan melalui metode **POST** dengan token CSRF dan konfirmasi di browser, bukan melalui tautan biasa. Seluruh pemeriksaan dan penghapusan dijalankan dalam satu **transaksi database**. Penghapusan ditolak dengan pesan yang jelas jika:

| Kondisi                                              | Alasan                                            |
| ---------------------------------------------------- | ------------------------------------------------- |
| Akun yang dihapus adalah akun yang sedang dipakai    | Mencegah admin menghapus dirinya sendiri          |
| Akun adalah admin terakhir                           | Sistem harus selalu memiliki minimal satu admin   |
| Akun siswa sudah memiliki riwayat pendaftaran        | Menjaga integritas data pendaftaran               |
| Akun staf pernah mengubah status pendaftaran         | Menjaga jejak audit pada riwayat status           |

Akun siswa yang hanya memiliki biodata tanpa pendaftaran tetap dapat dihapus, dan biodatanya ikut terhapus otomatis (`ON DELETE CASCADE`).

**Tangkapan layar:**

![Gambar 6. Konfirmasi hapus](screenshots/pengguna-hapus.png)

*Gambar 6. Konfirmasi sebelum akun dihapus*

![Gambar 7. Hapus ditolak](screenshots/pengguna-hapus-ditolak.png)

*Gambar 7. Pesan saat penghapusan ditolak*

### D. Role-Based Access Control

Pembatasan akses dikerjakan oleh fungsi `need()` di `includes/functions.php`, yang dipanggil di awal setiap halaman terproteksi. Contohnya `need('admin')` hanya menerima admin, sedangkan `need(['admin', 'panitia', 'verifikator'])` menerima ketiga role staf. Alurnya:

1. Jika belum login, pengguna dialihkan ke halaman login.
2. Data akun dibaca ulang dari database pada **setiap request**, sehingga perubahan role atau penghapusan akun oleh admin langsung berlaku tanpa menunggu pengguna logout.
3. Jika role tidak termasuk yang diizinkan, ditampilkan halaman **403 Akses ditolak**.
4. Untuk permintaan POST, token CSRF diperiksa.

Selain pembatasan halaman, tombol pada halaman yang dipakai bersama juga disesuaikan. Pada halaman detail pendaftar, panitia hanya melihat data tanpa tombol ubah status, sedangkan admin dan verifikator mendapat tombol Verifikasi, Terima, Tolak, dan Minta perbaikan. Permintaan ubah status dari panitia ditolak di server (403) meskipun dikirim secara manual. Akses berkas melalui `file.php` juga diperluas, sehingga ketiga role staf dapat membuka berkas pendaftar, sedangkan siswa hanya dapat membuka berkasnya sendiri.

**Tangkapan layar:**

![Gambar 8. Halaman 403](screenshots/akses-ditolak.png)

*Gambar 8. Halaman 403 saat role tidak berhak mengakses*

![Gambar 9. Menu panitia](screenshots/menu-panitia.png)

*Gambar 9. Menu samping untuk role panitia*

![Gambar 10. Detail pendaftar panitia](screenshots/detail-panitia.png)

*Gambar 10. Detail pendaftar sebagai panitia (hanya baca)*

![Gambar 11. Detail pendaftar verifikator](screenshots/detail-verifikator.png)

*Gambar 11. Detail pendaftar sebagai verifikator (dengan tombol verifikasi)*

### E. Log Aktivitas

Halaman `admin/log.php` menampilkan riwayat aktivitas berupa waktu, nama pengguna, aksi, detail, dan alamat IP, dengan pencarian dan pagination 15 data per halaman. Aktivitas yang dicatat:

| Aksi           | Dicatat saat                                      |
| -------------- | ------------------------------------------------- |
| `LOGIN`        | Pengguna berhasil masuk                           |
| `LOGOUT`       | Pengguna keluar                                   |
| `TAMBAH_USER`  | Admin menambah akun                               |
| `UBAH_USER`    | Admin mengubah akun (termasuk perubahan role dan penggantian password) |
| `HAPUS_USER`   | Admin menghapus akun                              |
| `UBAH_STATUS`  | Admin atau verifikator mengubah status pendaftaran |

Nama pengguna disimpan sebagai salinan pada setiap baris log dan tabel log sengaja tidak memakai foreign key, sehingga catatan tetap utuh meskipun akun pelakunya kemudian dihapus.

**Tangkapan layar:**

![Gambar 12. Log aktivitas](screenshots/log-aktivitas.png)

*Gambar 12. Halaman log aktivitas*

### F. Dashboard Admin

Dashboard admin ditambah kartu **Pengguna per role** yang menampilkan jumlah akun admin, panitia, verifikator, dan siswa.

**Tangkapan layar:**

![Gambar 13. Dashboard admin](screenshots/dashboard-admin.png)

*Gambar 13. Dashboard admin dengan statistik pengguna per role*

### G. Keamanan

Langkah keamanan pada modul ini:

* seluruh query memakai **prepared statements (PDO)** untuk mencegah SQL injection, termasuk pada pencarian;
* seluruh teks yang ditampilkan di-escape dengan `htmlspecialchars` untuk mencegah XSS;
* seluruh form yang mengubah data dilindungi **token CSRF**, dan penghapusan hanya melalui POST;
* password disimpan sebagai hash (`password_hash()`), dan password lama tidak pernah ditampilkan kembali pada form ubah;
* role dibaca ulang dari database di setiap request, sehingga sesi lama tidak dapat mempertahankan hak akses yang sudah dicabut;
* penghapusan dijalankan dalam transaksi dengan penguncian baris (`FOR UPDATE`) agar pemeriksaan "admin terakhir" tetap benar;
* nilai `role` pada filter dan form divalidasi terhadap daftar role yang diizinkan.

## 4. Alur Penggunaan

Alur admin mengelola pengguna:

```text
Login sebagai Admin
          ↓
Membuka menu Manajemen pengguna
          ↓
Mencari / memfilter pengguna
          ↓
Tambah / Ubah akun (validasi server)
atau Hapus akun (cek aturan, transaksi)
          ↓
Perubahan tersimpan di tabel users
          ↓
Aktivitas tercatat di log
```

Alur pembatasan akses:

```text
Pengguna membuka sebuah halaman
          ↓
Sudah login? ── belum ──→ Halaman login
          ↓ sudah
Role dibaca ulang dari database
          ↓
Role diizinkan? ── tidak ──→ Halaman 403 Akses ditolak
          ↓ ya
Halaman ditampilkan sesuai hak akses
```

## 5. Struktur Halaman

Halaman baru:

| Halaman             | Berkas                      | Fungsi                                          |
| ------------------- | --------------------------- | ----------------------------------------------- |
| Manajemen pengguna  | `admin/pengguna.php`        | Daftar, pencarian, filter, pagination, hapus    |
| Form pengguna       | `admin/pengguna-form.php`   | Tambah dan ubah akun                            |
| Log aktivitas       | `admin/log.php`             | Riwayat aktivitas pengguna                      |

Berkas yang diubah:

| Berkas                    | Perubahan                                                                      |
| ------------------------- | ------------------------------------------------------------------------------ |
| `includes/functions.php`  | Konstanta role, `need()` menerima banyak role, `refresh_user()`, `forbid()`, `home_for()`, `has_role()`, `log_aktivitas()`, `paginasi()` |
| `includes/layout.php`     | Menu samping per role dan lencana role pada navbar                             |
| `login.php`, `logout.php` | Pengalihan sesuai role dan pencatatan log                                      |
| `file.php`                | Akses berkas untuk seluruh role staf                                           |
| `admin/pendaftaran.php`   | Dapat dibuka tiga role staf; tombol ubah status hanya untuk admin dan verifikator |
| `admin/laporan.php`       | Dapat dibuka admin dan panitia                                                 |
| `admin/dashboard.php`     | Kartu statistik pengguna per role                                              |

## 6. Struktur Database

Perubahan database dikerjakan melalui berkas `database/manajemen_user.sql` yang aman dijalankan berulang.

**Perubahan pada tabel `users`**

| Field | Sebelum                 | Sesudah                                          |
| ----- | ----------------------- | ------------------------------------------------ |
| role  | ENUM('admin','siswa')   | ENUM('admin','panitia','verifikator','siswa')    |

Kolom `nisn` dan `no_hp` tidak perlu diubah karena berada pada tabel `siswa`, bukan `users`, sehingga akun staf memang tidak memilikinya.

**Tabel baru `activity_logs`**

| Field      | Tipe                     | Keterangan                                      |
| ---------- | ------------------------ | ----------------------------------------------- |
| id_log     | BIGINT (PK, AI)          | ID log                                          |
| id_user    | INT, boleh kosong        | ID pelaku (tanpa foreign key)                   |
| nama       | VARCHAR(100)             | Salinan nama pelaku saat kejadian               |
| aksi       | VARCHAR(40)              | Jenis aktivitas, misalnya `LOGIN`               |
| detail     | VARCHAR(255)             | Keterangan aktivitas                            |
| ip         | VARCHAR(45)              | Alamat IP pengguna                              |
| created_at | DATETIME                 | Waktu kejadian                                  |

Relasi yang berkaitan dengan penghapusan akun:

```text
users (1) ──── (1) siswa (1) ────< (N) pendaftaran      siswa → pendaftaran: ON DELETE RESTRICT
  │
  └──── (id_admin) riwayat_status                       users → riwayat_status: ON DELETE SET NULL
  
activity_logs: berdiri sendiri (tanpa foreign key)
```

Akun siswa yang sudah memiliki pendaftaran tidak dapat dihapus, sedangkan biodata siswa tanpa pendaftaran ikut terhapus bersama akunnya (`ON DELETE CASCADE`). Aturan di aplikasi memeriksa kondisi ini lebih dahulu sehingga pengguna mendapat pesan yang jelas, bukan error database.

## 7. Arsitektur 3 Tier

| Lapisan            | Teknologi                          | Peran pada modul ini                                                            |
| ------------------ | ---------------------------------- | ------------------------------------------------------------------------------- |
| Presentation Layer | HTML, CSS, Bootstrap 5, JavaScript | Tabel pengguna, form, lencana role, pagination, dan konfirmasi hapus            |
| Application Layer  | PHP                                | RBAC (`need()`), validasi, aturan bisnis penghapusan, log aktivitas             |
| Data Layer         | MySQL (PDO)                        | Tabel `users` dan `activity_logs` beserta relasinya                             |

## 8. Struktur File

Berkas bertanda `*` adalah berkas baru atau yang diubah pada modul ini.

```text
ppdb_smk/
├── index.php
├── login.php               * pengalihan sesuai role + log
├── register.php
├── logout.php              * log logout
├── file.php                * akses berkas role staf
├── database.sql
├── database/
│   └── manajemen_user.sql  * migrasi role dan tabel log
├── config/
│   └── database.php
├── includes/
│   ├── functions.php       * RBAC, log, pagination
│   └── layout.php          * menu per role
├── siswa/                  (tidak berubah)
├── admin/
│   ├── dashboard.php       * statistik pengguna per role
│   ├── siswa.php
│   ├── jurusan.php
│   ├── pendaftaran.php     * dibuka tiga role staf
│   ├── laporan.php         * dibuka admin dan panitia
│   ├── pengaturan.php
│   ├── pengguna.php        * baru
│   ├── pengguna-form.php   * baru
│   └── log.php             * baru
├── assets/
├── uploads/
└── screenshots/
```

## 9. Teknologi yang Digunakan

* **HTML, CSS, dan Bootstrap 5.3.3**: tampilan dan komponen responsif;
* **JavaScript**: konfirmasi hapus dan komponen bawaan Bootstrap;
* **PHP 8 dan PDO**: logika aplikasi, RBAC, dan akses database;
* **MySQL**: penyimpanan data, dikelola melalui phpMyAdmin;
* **XAMPP (Apache dan MySQL)**: menjalankan aplikasi di komputer lokal;
* **Visual Studio Code**: penulisan kode.

## 10. Menjalankan Aplikasi

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Pastikan folder `ppdb_smk` berada di `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin`, lalu klik tab **Impor** dan pilih berkas `database/manajemen_user.sql`. Jangan mengimpor ulang `database.sql` karena database sudah ada.
4. Buka `http://localhost/ppdb_smk/login.php`.

Akun untuk uji coba:

| Email                  | Password         | Role         | Halaman awal       |
| ---------------------- | ---------------- | ------------ | ------------------ |
| `admin@smk.id`         | `admin123`       | Admin        | Dashboard Admin    |
| `panitia@smk.id`       | `panitia123`     | Panitia      | Data Pendaftar     |
| `verifikator@smk.id`   | `verifikator123` | Verifikator  | Data Pendaftar     |
| `abelfergani@gmail.com`     | `abel123`   | Calon siswa  | Dashboard Siswa    |
| `eminaminah@gmail.com`     | `emina123`   | Calon siswa  | Dashboard Siswa    |
| `nawangramadhan@gmail.com`  | `nawang123`   | Calon siswa  | Dashboard Siswa    |

## 11. Pengujian

| No | Pengujian                                      | Kriteria Keberhasilan                                              | Hasil |
| -- | ---------------------------------------------- | ------------------------------------------------------------------ | ----- |
| 1  | Tambah pengguna                                | Akun tersimpan dengan password ter-hash dan muncul di daftar       |    ✅  |
| 2  | Validasi form pengguna                         | Password kurang dari 8 karakter, email ganda, email tidak valid, dan nama kosong ditolak dengan pesan |     ✅  |
| 3  | Ubah pengguna tanpa mengisi password           | Nama dan role berubah, password lama tetap berlaku                 |     ✅  |
| 4  | Ubah pengguna dengan password baru             | Login dengan password baru berhasil                                |     ✅  |
| 5  | Pencarian pengguna                             | Pencarian nama, email, dan ID menampilkan data yang sesuai         |      ✅ |
| 6  | Filter role                                    | Hanya pengguna dengan role terpilih yang tampil                    |    ✅   |
| 7  | Pagination                                     | Data dibagi 10 per halaman dan pencarian tetap terbawa             |  ✅     |
| 8  | Hapus pengguna tanpa riwayat                   | Akun terhapus dari daftar dan dari database                        |     ✅  |
| 9  | Hapus akun sendiri                             | Ditolak dengan pesan                                               |   ✅    |
| 10 | Hapus akun siswa yang sudah mendaftar          | Ditolak dengan pesan                                               |   ✅    |
| 11 | Hapus akun staf yang pernah mengubah status    | Ditolak dengan pesan                                               |    ✅   |
| 12 | Admin mengubah role akunnya sendiri            | Ditolak dengan pesan                                               |  ✅     |
| 13 | Login tiap role                                | Admin, panitia, verifikator, dan siswa masuk ke halaman awal yang sesuai | ✅  |
| 14 | Panitia membuka halaman pengguna, log, dan dashboard | Muncul halaman 403                                           |    ✅   |
| 15 | Panitia melihat detail pendaftar               | Data tampil tanpa tombol ubah status                               |    ✅   |
| 16 | Verifikator mengubah status pendaftaran        | Status berubah dan tercatat di riwayat status                      |   ✅    |
| 17 | Verifikator membuka halaman pengguna           | Muncul halaman 403                                                 |     ✅  |
| 18 | Siswa membuka halaman admin lewat URL          | Muncul halaman 403                                                 |  ✅     |
| 19 | Siswa membuka berkas milik siswa lain          | Ditolak (403)                                                      |    ✅   |
| 20 | Pengguna yang belum login membuka halaman terproteksi | Dialihkan ke halaman login                                  |   ✅    |
| 21 | Admin mengubah role pengguna yang sedang login | Request berikutnya pengguna itu langsung mengikuti role baru       |    ✅   |
| 22 | Hapus akun tanpa token CSRF                    | Permintaan ditolak                                                 |    ✅   |
| 23 | Log aktivitas                                  | Login, logout, tambah, ubah, hapus, dan ubah status tercatat       |    ✅   |
| 24 | Input mengandung tag HTML atau karakter SQL    | Tampil sebagai teks biasa dan tidak merusak query                  |    ✅   |

## 12. Dokumentasi

Aplikasi ini dijalankan secara lokal dan belum di-deploy ke hosting publik. Seluruh halaman didokumentasikan melalui tangkapan layar pada folder `screenshots/`, sedangkan perubahan database disimpan pada berkas `database/manajemen_user.sql`.

Hal yang belum termasuk dalam ruang lingkup: pengaturan hak akses yang dapat diubah lewat antarmuka (saat ini hak akses ditetapkan pada kode), fitur lupa dan reset password, pembatasan percobaan login, ekspor log ke CSV atau PDF, serta autentikasi dua langkah.

## 13. Kredit

* Rancangan dan spesifikasi sistem: dokumen *Product Requirements Document PPDB Online SMK Nusantara* pada mata kuliah Web Back End.
* Materi modul: *Hands-On Lab Implementasi CRUD Manajemen Pengguna dan Role*.
* Referensi: blog Fajar Baskoro, *PHP - Manajemen User*, dan blog *Pertemuan 13* (kinkkucinggarong.blogspot.com).
* Framework: Bootstrap 5.3.3.