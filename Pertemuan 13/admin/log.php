<?php
// Riwayat aktivitas pengguna (login, logout, kelola akun, ubah status). Khusus admin.
require_once __DIR__ . '/../includes/layout.php'; need('admin');
$cari = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['page'] ?? 1)); $per = 15;
$w = '(nama LIKE ? OR aksi LIKE ? OR detail LIKE ?)'; $p = ["%$cari%", "%$cari%", "%$cari%"];
$total = (int)q("SELECT COUNT(*) FROM activity_logs WHERE $w", $p)->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$rows = q("SELECT * FROM activity_logs WHERE $w ORDER BY id_log DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p)->fetchAll();
layout_start('Log aktivitas', 'log');
?>
<h3 class="fw-bold mb-3">Log aktivitas</h3>
<form class="d-flex gap-2 mb-2"><input class="form-control" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, aksi, atau detail"><button class="btn btn-primary">Cari</button></form>
<p class="text-muted small"><?= $total ?> aktivitas tercatat</p>
<div class="panel p-0 table-responsive"><table class="table mb-0 align-middle">
<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="text-nowrap"><?= e(date('d-m-Y H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['nama']) ?></td>
<td><span class="badge bg-secondary"><?= e($r['aksi']) ?></span></td><td><?= e($r['detail']) ?></td><td class="text-muted small"><?= e($r['ip']) ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="text-center text-muted">Belum ada aktivitas.</td></tr>'; ?>
</tbody></table></div>
<?= paginasi($page, $pages, ['q' => $cari]) ?>
<?php layout_end();