<?php
// Expects $pageTitle and $activePage to be set by the including page.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
require_role('admin');

$leaseNotifs = get_lease_notifications($pdo);
$billNotifs = get_bill_notifications($pdo);
$notifCount = count($leaseNotifs) + count($billNotifs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><div class="dot"></div><span>Boarding House</span></div>
    <nav>
      <a href="/admin/dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="/admin/properties.php" class="<?= $activePage === 'properties' ? 'active' : '' ?>">Properties & Rooms</a>
      <a href="/admin/tenants.php" class="<?= $activePage === 'tenants' ? 'active' : '' ?>">Tenants</a>
      <a href="/admin/leases.php" class="<?= $activePage === 'leases' ? 'active' : '' ?>">Leases</a>
      <a href="/admin/billing.php" class="<?= $activePage === 'billing' ? 'active' : '' ?>">Billing</a>
      <a href="/admin/maintenance.php" class="<?= $activePage === 'maintenance' ? 'active' : '' ?>">Maintenance</a>
      <a href="/admin/visitors.php" class="<?= $activePage === 'visitors' ? 'active' : '' ?>">Visitor Logs</a>
      <a href="/admin/reports.php" class="<?= $activePage === 'reports' ? 'active' : '' ?>">Reports</a>
      <a href="/admin/users.php" class="<?= $activePage === 'users' ? 'active' : '' ?>">User Accounts</a>
      <a href="/admin/audit_logs.php" class="<?= $activePage === 'audit_logs' ? 'active' : '' ?>">Audit Logs</a>
    </nav>
    <div class="role-tag">Admin</div>
  </aside>
  <main class="main">
    <div class="topbar">
      <h2><?= e($pageTitle) ?></h2>
      <div class="user-actions">
        <div class="bell-wrap">
          <button class="bell-btn" id="bellBtn">🔔<?php if ($notifCount > 0): ?><span class="bell-count"><?= $notifCount ?></span><?php endif; ?></button>
          <div class="bell-dropdown" id="bellDropdown">
            <?php foreach ($leaseNotifs as $l): ?>
              <div class="notif-item">Lease for <?= e($l['tenant_name']) ?> (Room <?= e($l['room_number']) ?>) ends <?= e($l['end_date']) ?></div>
            <?php endforeach; ?>
            <?php foreach ($billNotifs as $b): ?>
              <div class="notif-item">Bill of <?= money($b['total_amount']) ?> for <?= e($b['tenant_name']) ?> is due <?= e($b['due_date']) ?></div>
            <?php endforeach; ?>
            <?php if ($notifCount === 0): ?><div class="notif-item">No notifications right now.</div><?php endif; ?>
          </div>
        </div>
        <span><?= e(current_user()['name']) ?></span>
        <a href="/auth/logout.php">Logout</a>
      </div>
    </div>
