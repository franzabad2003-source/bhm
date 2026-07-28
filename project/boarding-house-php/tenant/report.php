<?php
$pageTitle = 'Report an Issue';
$activePage = 'report';
require __DIR__ . '/includes/layout_top.php';

$tenantId = current_user()['tenant_id'];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    $stmt = $pdo->prepare('INSERT INTO tenant_reports (tenant_id, message) VALUES (?, ?)');
    $stmt->execute([$tenantId, $_POST['message']]);
    log_audit($pdo, 'submit_report', current_user()['name'] . ' submitted a report');
    $flash = 'Your report has been sent to the admin.';
}

$myReports = $pdo->prepare('SELECT * FROM tenant_reports WHERE tenant_id = ? ORDER BY created_at DESC');
$myReports->execute([$tenantId]);
$reports = $myReports->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="card">
  <h3>Submit a Report</h3>
  <form method="POST">
    <label>What's going on?</label>
    <textarea name="message" required placeholder="Describe the issue you'd like to report..."></textarea>
    <button type="submit" name="submit_report" class="btn-primary">Submit Report</button>
  </form>
</div>

<div class="card">
  <h3>Your Past Reports</h3>
  <table>
    <thead><tr><th>Message</th><th>Submitted</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($reports as $r): ?>
        <tr>
          <td><?= e($r['message']) ?></td>
          <td><?= e($r['created_at']) ?></td>
          <td><?= badge($r['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($reports)): ?><tr><td colspan="3" class="empty-state">You haven't submitted any reports yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
