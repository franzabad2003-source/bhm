<?php
require_once __DIR__ . '/../includes/session.php';

if (current_user()) {
    log_audit($pdo, 'logout', current_user()['email'] . ' logged out');
}
$_SESSION = [];
session_destroy();
header('Location: /auth/login.php');
exit;
