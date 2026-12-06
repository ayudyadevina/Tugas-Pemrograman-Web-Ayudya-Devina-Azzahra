<?php
require_once __DIR__ . '/../includes/layout.php'; need('admin');
$id = (int)($_GET['id'] ?? 0); $old = null;
if ($id) {
    $old = q('SELECT * FROM users WHERE id_user=?', [$id])->fetch();
    if (!$old) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('admin/pengguna.php'); }
}
$v = ['nama' => $old['nama'] ?? '', 'email' => $old['email'] ?? '', 'role' => $old['role'] ?? 'siswa'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = ['nama' => trim($_POST['nama'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'role' => $_POST['role'] ?? ''];
    $pw = $_POST['password'] ?? '';
    if ($v['nama'] === '' || mb_strlen($v['nama']) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $err[] = 'Format email tidak valid.';
    elseif (q('SELECT 1 FROM users WHERE email=? AND id_user<>?', [$v['email'], $id])->fetch()) $err[] = 'Email sudah dipakai pengguna lain.';
    if (!isset(ROLES[$v['role']])) $err[] = 'Role tidak valid.';
    if (($id === 0 || $pw !== '') && mb_strlen($pw) < 8) $err[] = 'Password minimal 8 karakter' . ($id ? ' (kosongkan jika tidak ingin mengubahnya).' : '.');
    if ($id && isset(ROLES[$v['role']]) && $v['role'] !== $old['role']) {
        if ($id === (int)user()['id']) $err[] = 'Anda tidak dapat mengubah role akun Anda sendiri.';
        if ($old['role'] === 'siswa' && q('SELECT 1 FROM pendaftaran p JOIN siswa s USING(id_siswa) WHERE s.id_user=? LIMIT 1', [$id])->fetch())
            $err[] = 'Role siswa yang sudah memiliki pendaftaran tidak dapat diubah.';
    }
    if (!$err) {
        try {
            if ($id) {                                    // UPDATE: password opsional, kosong = hash lama dipertahankan
                $set = 'nama=?, email=?, role=?'; $par = [$v['nama'], $v['email'], $v['role']];
                if ($pw !== '') { $set .= ', password=?'; $par[] = password_hash($pw, PASSWORD_DEFAULT); }
                q("UPDATE users SET $set WHERE id_user=?", array_merge($par, [$id]));
                log_aktivitas('UBAH_USER', "Mengubah {$v['nama']} ({$v['email']})"
                    . ($v['role'] !== $old['role'] ? ", role {$old['role']} → {$v['role']}" : '') . ($pw !== '' ? ', password diganti' : ''));
                flash('success', 'Data pengguna diperbarui.');
            } else {                                      // INSERT
                q('INSERT INTO users (nama,email,password,role) VALUES (?,?,?,?)', [$v['nama'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), $v['role']]);
                log_aktivitas('TAMBAH_USER', "Menambah {$v['nama']} ({$v['email']}, {$v['role']})");
                flash('success', 'Pengguna berhasil ditambahkan.');
            }
            redirect('admin/pengguna.php');
        } catch (PDOException $ex) { $err[] = 'Email sudah dipakai pengguna lain.'; }
    }
}
layout_start($id ? 'Ubah pengguna' : 'Tambah pengguna', 'pengguna');
?>
<h3 class="fw-bold mb-3"><?= $id ? 'Ubah pengguna' : 'Tambah pengguna' ?></h3>
<div class="panel" style="max-width:560px">
<?php foreach ($err as $x) echo '<div class="alert alert-danger py-2">' . e($x) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
  <label class="form-label">Nama lengkap</label>
  <input class="form-control" name="nama" value="<?= e($v['nama']) ?>" maxlength="100" required>
  <label class="form-label mt-3">Email</label>
  <input class="form-control" type="email" name="email" value="<?= e($v['email']) ?>" maxlength="120" required>
  <label class="form-label mt-3">Role</label>
  <select class="form-select" name="role"><?php foreach (ROLES as $k => $l) echo '<option value="' . $k . '" ' . ($v['role'] === $k ? 'selected' : '') . '>' . e($l) . '</option>'; ?></select>
  <div class="form-text">Akun siswa mengisi biodata sendiri setelah login.</div>
  <label class="form-label mt-3">Password</label>
  <input class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
  <div class="form-text"><?= $id ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' ?></div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-primary" href="pengguna.php">Batal</a></div>
</form></div>
<?php layout_end();