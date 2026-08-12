<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
if (isset($_SESSION['user_id'])) {
    log_aktivitas($pdo, 'User logout dari sistem', $_SESSION['user_id']);
}
$_SESSION = [];
session_destroy();
header('Location: ' . base_url('login.php'));
exit;
