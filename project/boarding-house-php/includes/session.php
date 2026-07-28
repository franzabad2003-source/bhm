<?php
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!current_user()) {
        header('Location: /auth/login.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if (current_user()['role'] !== $role) {
        header('Location: /auth/login.php');
        exit;
    }
}

function log_audit($pdo, $action, $details = '') {
    $user = current_user();
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$user['id'] ?? null, $user['name'] ?? 'system', $action, $details]);
}
