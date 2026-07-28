<?php
$pageTitle = 'Billing';
$activePage = 'billing';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_bill'])) {
    $rent = (float)$_POST['rent_amount'];
    $water = (float)$_POST['water_amount'];
    $electric = (float)$_POST['electric_amount'];
    $wifi = (float)$_POST['wifi_amount'];
    $total = $rent + $water + $electric + $wifi;

    $stmt = $pdo->prepare('SELECT id FROM leases WHERE tenant_id = ? AND status = "active" ORDER BY id DESC LIMIT 1');
    $stmt->execute([$_POST['tenant_id']]);
    $leaseId = $stmt->fetchColumn() ?: null;

    $insert = $pdo->prepare('
        INSERT INTO bills (tenant_id, lease_id, billing_month, rent_amount, water_amount, electric_amount, wifi_amount, total_amount, due_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "unpaid")
    ');
    $insert->execute([$_POST['tenant_id'], $leaseId, $_POST['billing_month'], $rent, $water, $electric, $wifi, $total, $_POST['due_date']]);
    log_audit($pdo, 'generate_bill', 'Generated bill for tenant #' . $_POST['tenant_id'] . ', ' . $_POST['billing_month']);
    $flash = 'Bill generated.';
}

$bills = $pdo->query('
    SELECT bills.*, tenants.name AS tenant_name
    FROM bills JOIN tenants ON bills.tenant_id = tenants.id
    ORDER BY bills.due_date DESC
')->fetchAll();

$tenants = $pdo->query('SELECT * FROM tenants ORDER BY name')->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('genBillModal').style.display='flex'">+ Generate Bill</button>
</div>

<div class="card">
  <table>
    <thead><tr><th>Tenant</th><th>Month</th><th>Rent</th><th>Water</th><th>Electric</th><th>WiFi</th><th>Total</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($bills as $b): ?>
        <tr id="bill-row-<?= $b['id'] ?>">
          <td><?= e($b['tenant_name']) ?></td>
          <td><?= e($b['billing_month']) ?></td>
          <td><?= money($b['rent_amount']) ?></td>
          <td><?= money($b['water_amount']) ?></td>
          <td><?= money($b['electric_amount']) ?></td>
          <td><?= money($b['wifi_amount']) ?></td>
          <td><strong><?= money($b['total_amount']) ?></strong></td>
          <td><?= e($b['due_date']) ?></td>
          <td class="bill-status-cell"><?= badge($b['status']) ?></td>
          <td class="bill-action-cell">
            <?php if ($b['status'] === 'unpaid'): ?>
              <button onclick="markBillPaid(<?= $b['id'] ?>, document.getElementById('bill-row-<?= $b['id'] ?>'))">Mark Paid</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($bills)): ?><tr><td colspan="10" class="empty-state">No bills yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <p style="color:var(--text-soft); font-size:12.5px; margin-top:14px;">Marking a bill "Paid" automatically generates the next billing cycle, due 30 days later — no need to create it manually.</p>
</div>

<div class="modal-overlay" id="genBillModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Generate Bill</h3>
    <form method="POST">
      <label>Tenant</label>
      <select name="tenant_id" required><?php foreach ($tenants as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
      <label>Billing Month (e.g. August 2026)</label><input type="text" name="billing_month" required>
      <label>Rent Amount</label><input type="number" step="0.01" name="rent_amount" value="0" required>
      <label>Water</label><input type="number" step="0.01" name="water_amount" value="0" required>
      <label>Electric</label><input type="number" step="0.01" name="electric_amount" value="0" required>
      <label>WiFi</label><input type="number" step="0.01" name="wifi_amount" value="0" required>
      <label>Due Date</label><input type="date" name="due_date" required>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('genBillModal').style.display='none'">Cancel</button>
        <button type="submit" name="generate_bill" class="btn-primary">Generate</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
