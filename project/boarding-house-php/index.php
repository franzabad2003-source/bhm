<?php
require_once __DIR__ . '/includes/session.php';

$user = current_user();
if (!$user) {
    header('Location: /auth/login.php');
} elseif ($user['role'] === 'admin') {
    header('Location: /admin/dashboard.php');
} else {
    header('Location: /tenant/dashboard.php');
}
exit;
