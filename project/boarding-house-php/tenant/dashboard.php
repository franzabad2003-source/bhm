<?php
$pageTitle = 'My Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/layout_top.php';

$tenantId = current_user()['tenant_id'];

$stmt = $pdo->prepare('
    SELECT tenants.*, rooms.room_number
    FROM tenants LEFT JOIN rooms ON tenants.room_id = rooms.id
    WHERE tenants.id = ?
');
$stmt->execute([$tenantId]);
$tenant = $stmt->fetch();

$billsStmt = $pdo->prepare("
    SELECT * FROM bills WHERE tenant_id = ? ORDER BY due_date DESC
");
$billsStmt->execute([$tenantId]);
$bills = $billsStmt->fetchAll();

$nextUnpaid = null;
foreach ($bills as $b) {
    if ($b['status'] === 'unpaid') { $nextUnpaid = $b; break; }
}
?>

<div class="stat-grid">
  <div class="stat-card"><div class="label">Tenant Name</div><div class="value" style="font-size:18px;"><?= e($tenant['name']) ?></div></div>
  <div class="stat-card"><div class="label">Room Assigned</div><div class="value" style="font-size:18px;"><?= e($tenant['room_number'] ?? '—') ?></div></div>
  <div class="stat-card">
    <div class="label">Next Due Date</div>
    <div class="value <?= $nextUnpaid ? 'due-highlight' : '' ?>" style="font-size:18px;">
      <?= $nextUnpaid ? e($nextUnpaid['due_date']) : '—' ?>
    </div>
  </div>
</div>

<div class="card">
  <h3>Billing History</h3>
  <table>
    <thead><tr><th>Month</th><th>Rent</th><th>Water</th><th>Electric</th><th>WiFi</th><th>Total</th><th>Due</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($bills as $b): ?>
        <tr>
          <td><?= e($b['billing_month']) ?></td>
          <td><?= money($b['rent_amount']) ?></td>
          <td><?= money($b['water_amount']) ?></td>
          <td><?= money($b['electric_amount']) ?></td>
          <td><?= money($b['wifi_amount']) ?></td>
          <td><strong><?= money($b['total_amount']) ?></strong></td>
          <td><?= e($b['due_date']) ?></td>
          <td><?= badge($b['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($bills)): ?><tr><td colspan="8" class="empty-state">No bills issued yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
