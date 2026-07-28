<?php
$pageTitle = 'Visitor Logs';
$activePage = 'visitors';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_visitor'])) {
        $stmt = $pdo->prepare('INSERT INTO visitor_logs (visitor_name, tenant_id) VALUES (?, ?)');
        $stmt->execute([$_POST['visitor_name'], $_POST['tenant_id']]);
        log_audit($pdo, 'visitor_check_in', $_POST['visitor_name'] . ' checked in');
        $flash = 'Visitor logged.';
    }
    if (isset($_POST['check_out'])) {
        $pdo->prepare('UPDATE visitor_logs SET time_out = NOW() WHERE id = ?')->execute([$_POST['visitor_id']]);
        log_audit($pdo, 'visitor_check_out', 'Visitor #' . $_POST['visitor_id'] . ' checked out');
        $flash = 'Visitor checked out.';
    }
}

$visitors = $pdo->query('
    SELECT visitor_logs.*, tenants.name AS tenant_name
    FROM visitor_logs JOIN tenants ON visitor_logs.tenant_id = tenants.id
    ORDER BY visitor_logs.time_in DESC
')->fetchAll();

$tenants = $pdo->query('SELECT * FROM tenants ORDER BY name')->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addVisitorModal').style.display='flex'">+ Log Visitor</button>
</div>

<div class="card">
  <table>
    <thead><tr><th>Visitor Name</th><th>Visiting</th><th>Time In</th><th>Time Out</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($visitors as $v): ?>
        <tr>
          <td><?= e($v['visitor_name']) ?></td>
          <td><?= e($v['tenant_name']) ?></td>
          <td><?= e($v['time_in']) ?></td>
          <td><?= e($v['time_out'] ?? '—') ?></td>
          <td>
            <?php if (!$v['time_out']): ?>
              <form method="POST" style="margin:0;">
                <input type="hidden" name="visitor_id" value="<?= $v['id'] ?>">
                <button type="submit" name="check_out">Check-out</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($visitors)): ?><tr><td colspan="5" class="empty-state">No visitors logged yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal-overlay" id="addVisitorModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Log Visitor</h3>
    <form method="POST">
      <label>Visitor Name</label><input type="text" name="visitor_name" required>
      <label>Visiting Tenant</label>
      <select name="tenant_id" required><?php foreach ($tenants as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addVisitorModal').style.display='none'">Cancel</button>
        <button type="submit" name="add_visitor" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
