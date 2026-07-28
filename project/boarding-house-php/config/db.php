<?php
// Edit these four constants to match your MySQL setup.
define('DB_HOST', 'localhost');
define('DB_NAME', 'myproject_db');
define('DB_USER', 'root');
define('DB_PASS', 'Superhaki@0117');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// First-run seed: create a default admin if the users table is empty.
$count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count == 0) {
    $hash = password_hash('Admin123!', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')"
    );
    $stmt->execute(['System Admin', 'admin@boardinghouse.local', $hash]);
    error_log('Seeded default admin: admin@boardinghouse.local / Admin123! — change this immediately.');
}
