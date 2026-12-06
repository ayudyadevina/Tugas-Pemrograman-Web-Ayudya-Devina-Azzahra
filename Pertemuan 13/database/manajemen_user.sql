USE db_ppdb_smk;

-- 1. Tambah role panitia dan verifikator
ALTER TABLE users
  MODIFY role ENUM('admin','panitia','verifikator','siswa') NOT NULL DEFAULT 'siswa';

-- 2. Tabel log aktivitas (jejak audit; sengaja tanpa foreign key agar log tetap ada setelah akun dihapus)
CREATE TABLE IF NOT EXISTS activity_logs (
  id_log BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NULL,
  nama VARCHAR(100) NOT NULL DEFAULT '',
  aksi VARCHAR(40) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- 3. Akun contoh untuk uji hak akses
--    panitia@smk.id / panitia123   dan   verifikator@smk.id / verifikator123
INSERT IGNORE INTO users (nama, email, password, role) VALUES
 ('Panitia PPDB',     'panitia@smk.id',     '$2y$10$l0CUGT5wtBCM/9UxdwP.xe8imlBsMUt.5M8pOb4pM93G/.wSoz4ky', 'panitia'),
 ('Verifikator PPDB', 'verifikator@smk.id', '$2y$10$47bm0I3H.b8mcBzXUng6DOfXxvqIu3B7nnYZafk0K1sgbSqcMAnfa', 'verifikator');