<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
// Sesuaikan dengan nama folder proyek di htdocs
define('BASE_URL', '/ppdb_smk');
const SCHOOL_ALAMAT = 'Jl. Pendidikan No. 123, Surabaya';
const SCHOOL_TELP = '(021) 1234 5678';
const SCHOOL_EMAIL = 'info@smknusantara.sch.id';
const JENIS_BERKAS = ['KK' => 'Kartu Keluarga (KK)', 'AKTA' => 'Akta kelahiran', 'RAPOR' => 'Rapor', 'FOTO' => 'Pas foto'];
const STATUS_LIST = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];
const ROLES = ['admin' => 'Admin', 'panitia' => 'Panitia', 'verifikator' => 'Verifikator', 'siswa' => 'Siswa'];
const STAFF = ['admin', 'panitia', 'verifikator'];   // role yang memakai halaman di folder admin/

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($p) { header('Location: ' . BASE_URL . '/' . $p); exit; }
function flash($t = null, $m = null) {
    if ($t) { $_SESSION['flash'] = [$t, $m]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); die('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
function user() { return $_SESSION['user'] ?? null; }
// Halaman awal setelah login, sesuai role
function home_for($role) {
    return ['admin' => 'admin/dashboard.php', 'siswa' => 'siswa/dashboard.php'][$role] ?? 'admin/pendaftaran.php';
}
function has_role(array $roles) { $u = user(); return $u && in_array($u['role'], $roles, true); }

// Baca ulang akun dari database di setiap request, sehingga perubahan role
// atau penghapusan akun oleh admin langsung berlaku tanpa menunggu logout.
function refresh_user() {
    $u = user(); if (!$u) return null;
    $row = q('SELECT id_user, nama, email, role FROM users WHERE id_user=?', [$u['id']])->fetch();
    if (!$row) { unset($_SESSION['user']); return null; }
    return $_SESSION['user'] = ['id' => $row['id_user'], 'nama' => $row['nama'], 'email' => $row['email'], 'role' => $row['role']];
}

// Halaman 403 "Akses ditolak"
function forbid() {
    http_response_code(403);
    require_once __DIR__ . '/layout.php';
    layout_start('Akses ditolak', '', true);
    echo '<div class="container py-5" style="max-width:560px"><div class="panel text-center">'
       . '<h1 class="fw-bold">403</h1><h4 class="fw-bold">Akses ditolak</h4>'
       . '<p class="text-muted">Role Anda (' . e(ROLES[user()['role']] ?? '-') . ') tidak memiliki izin untuk membuka halaman ini.</p>'
       . '<a class="btn btn-primary" href="' . BASE_URL . '/' . home_for(user()['role']) . '">Kembali ke halaman utama</a></div></div>';
    layout_end(); exit;
}

// Otorisasi berbasis role (RBAC). Contoh: need('admin') atau need(['admin', 'verifikator'])
function need($roles) {
    if (!user()) redirect('login.php');
    $u = refresh_user();
    if (!$u) redirect('login.php');              // akun sudah dihapus
    if (!in_array($u['role'], (array)$roles, true)) forbid();
    csrf_check();
}

// Catat aktivitas penting (login, logout, kelola pengguna, ubah status)
function log_aktivitas($aksi, $detail = '') {
    $u = user();
    q('INSERT INTO activity_logs (id_user,nama,aksi,detail,ip) VALUES (?,?,?,?,?)',
    [$u['id'] ?? null, $u['nama'] ?? '', $aksi, mb_substr($detail, 0, 255), $_SERVER['REMOTE_ADDR'] ?? '']);
}

// Tautan halaman (pagination) untuk tabel
function paginasi($page, $pages, $params = []) {
    if ($pages <= 1) return '';
    $item = fn($n, $label, $cls = '') => '<li class="page-item ' . $cls . '"><a class="page-link" href="?' . e(http_build_query($params + ['page' => $n])) . '">' . $label . '</a></li>';
    $h = '<nav><ul class="pagination pagination-sm mt-3 flex-wrap">' . $item(max(1, $page - 1), '&laquo;', $page === 1 ? 'disabled' : '');
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) $h .= $item($i, $i, $i === $page ? 'active' : '');
    return $h . $item(min($pages, $page + 1), '&raquo;', $page === $pages ? 'disabled' : '') . '</ul></nav>';
}
function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function setting($k) { return q('SELECT nilai FROM pengaturan WHERE kunci=?', [$k])->fetchColumn(); }
function tgl($d) { return $d ? date('d-m-Y', strtotime($d)) : '-'; }
function badge($s) {
    $c = ['Menunggu' => 'warning text-dark', 'Diverifikasi' => 'info text-dark', 'Diterima' => 'success', 'Ditolak' => 'danger'][$s] ?? 'secondary';
    return "<span class='badge rounded-pill bg-$c'>" . e($s) . '</span>';
}
function siswa_saya() { return q('SELECT * FROM siswa WHERE id_user=?', [user()['id']])->fetch(); }
function pendaftaran_saya($idSiswa) {
    return q('SELECT p.*, j.nama_jurusan, j.kode_jurusan FROM pendaftaran p JOIN jurusan j USING(id_jurusan)
              WHERE p.id_siswa=? AND p.tahun_ajaran=?', [$idSiswa, setting('tahun_ajaran')])->fetch();
}
function jml_diterima($idJurusan) {
    return (int)q("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan=? AND status='Diterima' AND tahun_ajaran=?",
                  [$idJurusan, setting('tahun_ajaran')])->fetchColumn();
}
// Ubah status + catat riwayat dalam satu transaksi. Mengembalikan pesan error atau null.
function ubah_status($id, $baru, $catatan, $idAdmin) {
    global $pdo;
    if (!in_array($baru, STATUS_LIST, true)) return 'Status tidak valid.';
    $pdo->beginTransaction();
    try {
        $p = q('SELECT * FROM pendaftaran WHERE id_pendaftaran=? FOR UPDATE', [$id])->fetch();
        if (!$p) throw new Exception('Pendaftaran tidak ditemukan.');
        if ($p['status'] === $baru) throw new Exception('Status sudah ' . $baru . '.');
        if ($baru === 'Diterima') {
            if ($p['status'] !== 'Diverifikasi') throw new Exception('Verifikasi pendaftaran terlebih dahulu sebelum menerima.');
            $j = q('SELECT kuota, kode_jurusan FROM jurusan WHERE id_jurusan=?', [$p['id_jurusan']])->fetch();
            if (jml_diterima($p['id_jurusan']) >= $j['kuota']) throw new Exception('Kuota ' . $j['kode_jurusan'] . ' sudah penuh.');
        }
        q('UPDATE pendaftaran SET status=?, catatan=? WHERE id_pendaftaran=?', [$baru, $catatan, $id]);
        q('INSERT INTO riwayat_status (id_pendaftaran,status_sebelumnya,status_baru,catatan,id_admin) VALUES (?,?,?,?,?)',
          [$id, $p['status'], $baru, $catatan, $idAdmin]);
        $pdo->commit();
        return null;
    } catch (Exception $ex) { $pdo->rollBack(); return $ex->getMessage(); }
}
