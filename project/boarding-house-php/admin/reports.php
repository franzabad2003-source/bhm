<?php
$pageTitle = 'Reports';
$activePage = 'reports';
require __DIR__ . '/includes/layout_top.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_report'])) {
    $pdo->prepare("UPDATE tenant_reports SET status = 'resolved' WHERE id = ?")->execute([$_POST['report_id']]);
    log_audit($pdo, 'resolve_report', 'Resolved report #' . $_POST['report_id']);
}

$reports = $pdo->query('
    SELECT tenant_reports.*, tenants.name AS tenant_name
    FROM tenant_reports JOIN tenants ON tenant_reports.tenant_id = tenants.id
    ORDER BY tenant_reports.created_at DESC
')->fetchAll();
?>

<div class="card">
  <h3>Tenant-Submitted Reports</h3>
  <table>
    <thead><tr><th>Tenant</th><th>Message</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($reports as $r): ?>
        <tr>
          <td><?= e($r['tenant_name']) ?></td>
          <td><?= e($r['message']) ?></td>
          <td><?= e($r['created_at']) ?></td>
          <td><?= badge($r['status']) ?></td>
          <td>
            <?php if ($r['status'] === 'open'): ?>
              <form method="POST" style="margin:0;">
                <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                <button type="submit" name="resolve_report">Mark Resolved</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($reports)): ?><tr><td colspan="5" class="empty-state">No reports submitted yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
