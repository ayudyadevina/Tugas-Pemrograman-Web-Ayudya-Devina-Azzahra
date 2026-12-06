<?php
require_once __DIR__ . '/includes/functions.php';
if (user()) log_aktivitas('LOGOUT', 'Keluar dari sistem');
$_SESSION = []; session_destroy();
header('Location: ' . BASE_URL . '/login.php'); exit;
