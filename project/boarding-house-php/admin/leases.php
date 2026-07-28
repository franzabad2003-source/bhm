<?php
$pageTitle = 'Leases';
$activePage = 'leases';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_lease'])) {
        $stmt = $pdo->prepare(
            "INSERT INTO leases (tenant_id, room_id, start_date, end_date, monthly_rent, deposit, status) VALUES (?, ?, ?, ?, ?, ?, 'active')"
        );
        $stmt->execute([$_POST['tenant_id'], $_POST['room_id'], $_POST['start_date'], $_POST['end_date'], $_POST['monthly_rent'], $_POST['deposit']]);
        log_audit($pdo, 'create_lease', 'Created lease for tenant #' . $_POST['tenant_id']);
        $flash = 'Lease created.';
    }
    if (isset($_POST['update_status'])) {
        $pdo->prepare('UPDATE leases SET status = ? WHERE id = ?')->execute([$_POST['status'], $_POST['lease_id']]);
        log_audit($pdo, 'update_lease_status', 'Lease #' . $_POST['lease_id'] . ' set to ' . $_POST['status']);
        $flash = 'Lease status updated.';
    }
}

$leases = $pdo->query("
    SELECT leases.*, tenants.name AS tenant_name, rooms.room_number
    FROM leases
    JOIN tenants ON leases.tenant_id = tenants.id
    JOIN rooms ON leases.room_id = rooms.id
    ORDER BY leases.end_date ASC
")->fetchAll();

$tenants = $pdo->query('SELECT * FROM tenants ORDER BY name')->fetchAll();
$rooms = $pdo->query("
    SELECT rooms.*, properties.name AS property_name FROM rooms
    JOIN properties ON rooms.property_id = properties.id
")->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<?php if (!empty($leaseNotifs)): ?>
<div class="card">
  <h3>⚠ Leases Expiring Within 30 Days</h3>
  <?php foreach ($leaseNotifs as $l): ?>
    <div class="notif-item"><strong><?= e($l['tenant_name']) ?></strong> (Room <?= e($l['room_number']) ?>) — ends <span class="due-highlight"><?= e($l['end_date']) ?></span></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addLeaseModal').style.display='flex'">+ New Lease</button>
</div>

<div class="card">
  <table>
    <thead><tr><th>Tenant</th><th>Room</th><th>Start</th><th>End</th><th>Rent</th><th>Deposit</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($leases as $l): ?>
        <tr>
          <td><?= e($l['tenant_name']) ?></td>
          <td><?= e($l['room_number']) ?></td>
          <td><?= e($l['start_date']) ?></td>
          <td><?= e($l['end_date']) ?></td>
          <td><?= money($l['monthly_rent']) ?></td>
          <td><?= money($l['deposit']) ?></td>
          <td>
            <form method="POST" style="margin:0;">
              <input type="hidden" name="lease_id" value="<?= $l['id'] ?>">
              <select name="status" onchange="this.form.submit()">
                <?php foreach (['active','expired','terminated'] as $s): ?>
                  <option value="<?= $s ?>" <?= $s === $l['status'] ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
              <input type="hidden" name="update_status" value="1">
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($leases)): ?><tr><td colspan="7" class="empty-state">No leases yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal-overlay" id="addLeaseModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>New Lease</h3>
    <form method="POST">
      <label>Tenant</label>
      <select name="tenant_id" required><?php foreach ($tenants as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
      <label>Room</label>
      <select name="room_id" required><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['property_name']) ?> — <?= e($r['room_number']) ?></option><?php endforeach; ?></select>
      <label>Start Date</label><input type="date" name="start_date" required>
      <label>End Date</label><input type="date" name="end_date" required>
      <label>Monthly Rent</label><input type="number" step="0.01" name="monthly_rent" required>
      <label>Deposit</label><input type="number" step="0.01" name="deposit">
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addLeaseModal').style.display='none'">Cancel</button>
        <button type="submit" name="add_lease" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
