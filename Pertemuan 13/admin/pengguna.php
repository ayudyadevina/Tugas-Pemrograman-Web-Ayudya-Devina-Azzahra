<?php
// Manajemen pengguna: daftar, cari, filter role, pagination, dan hapus. Khusus admin.
require_once __DIR__ . '/../includes/layout.php'; need('admin');

// Hapus akun di dalam transaksi. Mengembalikan pesan error atau null jika berhasil.
function hapus_pengguna($id) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $t = q('SELECT * FROM users WHERE id_user=? FOR UPDATE', [$id])->fetch();
        if (!$t) throw new Exception('Pengguna tidak ditemukan.');
        if ($id === (int)user()['id']) throw new Exception('Anda tidak dapat menghapus akun Anda sendiri.');
        if ($t['role'] === 'admin' && count(q("SELECT id_user FROM users WHERE role='admin' FOR UPDATE")->fetchAll()) <= 1)
            throw new Exception('Admin terakhir tidak boleh dihapus.');
        if (q('SELECT 1 FROM pendaftaran p JOIN siswa s USING(id_siswa) WHERE s.id_user=? LIMIT 1', [$id])->fetch())
            throw new Exception('Akun ini memiliki riwayat pendaftaran sehingga tidak dapat dihapus.');
        if (q('SELECT 1 FROM riwayat_status WHERE id_admin=? LIMIT 1', [$id])->fetch())
            throw new Exception('Akun ini pernah mengubah status pendaftaran. Penghapusan ditolak agar jejak audit tetap utuh.');
        q('DELETE FROM users WHERE id_user=?', [$id]);
        $pdo->commit();
    } catch (Exception $ex) { $pdo->rollBack(); return $ex->getMessage(); }
    log_aktivitas('HAPUS_USER', "Menghapus {$t['nama']} ({$t['email']}, {$t['role']})");
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // hapus hanya lewat POST + token CSRF (dicek di need())
    $err = hapus_pengguna((int)($_POST['id'] ?? 0));
    flash($err ? 'danger' : 'success', $err ?: 'Pengguna berhasil dihapus.');
    redirect('admin/pengguna.php');
}

// Pencarian (nama / email / ID), filter role, dan pagination 10 data per halaman
$cari = trim($_GET['q'] ?? ''); $role = $_GET['role'] ?? ''; if (!isset(ROLES[$role])) $role = '';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 10;
$w = '(nama LIKE ? OR email LIKE ? OR id_user = ?) AND (? = "" OR role = ?)';
$p = ["%$cari%", "%$cari%", ctype_digit($cari) ? (int)$cari : 0, $role, $role];
$total = (int)q("SELECT COUNT(*) FROM users WHERE $w", $p)->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$rows = q("SELECT * FROM users WHERE $w ORDER BY id_user DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p)->fetchAll();
$warna = ['admin' => 'danger', 'panitia' => 'info text-dark', 'verifikator' => 'warning text-dark', 'siswa' => 'secondary'];
layout_start('Manajemen pengguna', 'pengguna');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="fw-bold mb-0">Manajemen pengguna</h3>
  <a class="btn btn-primary" href="pengguna-form.php">+ Tambah pengguna</a>
</div>
<form class="row g-2 mb-2">
  <div class="col-md-6"><input class="form-control" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, email, atau ID"></div>
  <div class="col-md-4"><select class="form-select" name="role"><option value="">Semua role</option>
    <?php foreach (ROLES as $k => $l) echo '<option value="' . $k . '" ' . ($role === $k ? 'selected' : '') . '>' . e($l) . '</option>'; ?></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Cari</button></div>
</form>
<p class="text-muted small"><?= $total ?> pengguna ditemukan</p>
<div class="panel p-0 table-responsive"><table class="table mb-0 align-middle">
<thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $self = (int)$r['id_user'] === (int)user()['id']; ?>
<tr><td><?= $r['id_user'] ?></td>
<td><?= e($r['nama']) ?><?= $self ? ' <span class="text-muted small">(Anda)</span>' : '' ?></td>
<td><?= e($r['email']) ?></td>
<td><span class="badge rounded-pill bg-<?= $warna[$r['role']] ?? 'secondary' ?>"><?= e(ROLES[$r['role']] ?? $r['role']) ?></span></td>
<td><?= tgl($r['created_at']) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-primary" href="pengguna-form.php?id=<?= $r['id_user'] ?>">Ubah</a>
<?php if (!$self): ?><form method="post" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id_user'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="text-center text-muted">Tidak ada pengguna yang cocok.</td></tr>'; ?>
</tbody></table></div>
<?= paginasi($page, $pages, ['q' => $cari, 'role' => $role]) ?>
<?php layout_end();