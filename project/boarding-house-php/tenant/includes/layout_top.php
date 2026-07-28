<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_role('tenant');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — Tenant</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><div class="dot"></div><span>Boarding House</span></div>
    <nav>
      <a href="/tenant/dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">My Dashboard</a>
      <a href="/tenant/announcements.php" class="<?= $activePage === 'announcements' ? 'active' : '' ?>">Announcements</a>
      <a href="/tenant/report.php" class="<?= $activePage === 'report' ? 'active' : '' ?>">Report an Issue</a>
    </nav>
    <div class="role-tag">Tenant</div>
  </aside>
  <main class="main">
    <div class="topbar">
      <h2><?= e($pageTitle) ?></h2>
      <div class="user-actions">
        <span><?= e(current_user()['name']) ?></span>
        <a href="/auth/logout.php">Logout</a>
      </div>
    </div>
