<?php
$pageTitle = 'Audit Logs';
$activePage = 'audit_logs';
require __DIR__ . '/includes/layout_top.php';

$logs = $pdo->query('SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 500')->fetchAll();
?>

<div class="card">
  <table>
    <thead><tr><th>User</th><th>Action</th><th>Details</th><th>Timestamp</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= e($l['user_name']) ?></td>
          <td><?= e($l['action']) ?></td>
          <td><?= e($l['details']) ?></td>
          <td><?= e($l['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?><tr><td colspan="4" class="empty-state">No activity yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
