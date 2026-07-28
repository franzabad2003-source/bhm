<?php
$pageTitle = 'Tenants';
$activePage = 'tenants';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_tenant'])) {
        $roomId = $_POST['room_id'] ?: null;
        $stmt = $pdo->prepare(
            'INSERT INTO tenants (name, contact_number, email, emergency_contact, move_in_date, room_id) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$_POST['name'], $_POST['contact_number'], $_POST['email'], $_POST['emergency_contact'], $_POST['move_in_date'], $roomId]);
        if ($roomId) {
            $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")->execute([$roomId]);
        }
        log_audit($pdo, 'create_tenant', 'Added tenant "' . $_POST['name'] . '"');
        $flash = 'Tenant added.';
    }
    if (isset($_POST['move_out'])) {
        $tenantId = $_POST['tenant_id'];
        $stmt = $pdo->prepare('SELECT room_id FROM tenants WHERE id = ?');
        $stmt->execute([$tenantId]);
        $roomId = $stmt->fetchColumn();

        $pdo->prepare('UPDATE tenants SET move_out_date = CURDATE(), room_id = NULL WHERE id = ?')->execute([$tenantId]);
        if ($roomId) {
            $pdo->prepare("UPDATE rooms SET status = 'vacant' WHERE id = ?")->execute([$roomId]);
        }
        log_audit($pdo, 'move_out_tenant', 'Tenant #' . $tenantId . ' moved out');
        $flash = 'Tenant moved out; room is now vacant.';
    }
}

$tenants = $pdo->query('
    SELECT tenants.*, rooms.room_number
    FROM tenants LEFT JOIN rooms ON tenants.room_id = rooms.id
    ORDER BY tenants.name
')->fetchAll();

$vacantRooms = $pdo->query("
    SELECT rooms.*, properties.name AS property_name
    FROM rooms JOIN properties ON rooms.property_id = properties.id
    WHERE rooms.status = 'vacant'
")->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addTenantModal').style.display='flex'">+ Add Tenant</button>
</div>

<div class="card">
  <table>
    <thead><tr><th>Name</th><th>Contact</th><th>Email</th><th>Emergency #</th><th>Move-in</th><th>Room</th><th>Move-out</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($tenants as $t): ?>
        <tr>
          <td><?= e($t['name']) ?></td>
          <td><?= e($t['contact_number']) ?></td>
          <td><?= e($t['email']) ?></td>
          <td><?= e($t['emergency_contact']) ?></td>
          <td><?= e($t['move_in_date']) ?></td>
          <td><?= e($t['room_number'] ?? '—') ?></td>
          <td><?= e($t['move_out_date'] ?? '—') ?></td>
          <td>
            <?php if ($t['room_id']): ?>
              <form method="POST" style="margin:0;">
                <input type="hidden" name="tenant_id" value="<?= $t['id'] ?>">
                <button type="submit" name="move_out" data-confirm="Move out this tenant? The room will become vacant.">Move-out</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($tenants)): ?><tr><td colspan="8" class="empty-state">No tenants yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal-overlay" id="addTenantModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Add Tenant</h3>
    <form method="POST">
      <label>Name</label><input type="text" name="name" required>
      <label>Contact Number</label><input type="text" name="contact_number">
      <label>Email</label><input type="email" name="email">
      <label>Emergency Contact</label><input type="text" name="emergency_contact">
      <label>Move-in Date</label><input type="date" name="move_in_date">
      <label>Room Assigned</label>
      <select name="room_id">
        <option value="">Unassigned</option>
        <?php foreach ($vacantRooms as $r): ?>
          <option value="<?= $r['id'] ?>"><?= e($r['property_name']) ?> — <?= e($r['room_number']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addTenantModal').style.display='none'">Cancel</button>
        <button type="submit" name="add_tenant" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
