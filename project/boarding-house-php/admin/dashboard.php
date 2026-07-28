<?php
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/layout_top.php';

$totalRooms = $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();
$vacantRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'vacant'")->fetchColumn();
?>

<div class="stat-grid">
  <div class="stat-card"><div class="label">Total Rooms</div><div class="value"><?= $totalRooms ?></div></div>
  <div class="stat-card"><div class="label">Occupied Rooms</div><div class="value"><?= $occupiedRooms ?></div></div>
  <div class="stat-card"><div class="label">Vacant Rooms</div><div class="value"><?= $vacantRooms ?></div></div>
</div>

<div class="card">
  <h3>Upcoming Lease Expirations & Due Bills</h3>
  <?php if (empty($leaseNotifs) && empty($billNotifs)): ?>
    <p class="empty-state">Nothing needs attention right now.</p>
  <?php else: ?>
    <?php foreach ($leaseNotifs as $l): ?>
      <div class="notif-item">Lease for <strong><?= e($l['tenant_name']) ?></strong> (Room <?= e($l['room_number']) ?>) ends <span class="due-highlight"><?= e($l['end_date']) ?></span></div>
    <?php endforeach; ?>
    <?php foreach ($billNotifs as $b): ?>
      <div class="notif-item">Bill of <?= money($b['total_amount']) ?> for <strong><?= e($b['tenant_name']) ?></strong> due <span class="due-highlight"><?= e($b['due_date']) ?></span></div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
