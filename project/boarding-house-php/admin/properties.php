<?php
$pageTitle = 'Properties & Rooms';
$activePage = 'properties';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_property'])) {
        $stmt = $pdo->prepare('INSERT INTO properties (name, description) VALUES (?, ?)');
        $stmt->execute([$_POST['name'], $_POST['description']]);
        log_audit($pdo, 'create_property', 'Created property "' . $_POST['name'] . '"');
        $flash = 'Property added.';
    }
    if (isset($_POST['add_room'])) {
        $stmt = $pdo->prepare(
            'INSERT INTO rooms (property_id, room_number, floor, description, capacity, monthly_rent, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_POST['property_id'], $_POST['room_number'], $_POST['floor'],
            $_POST['room_description'], $_POST['capacity'], $_POST['monthly_rent'], $_POST['status']
        ]);
        log_audit($pdo, 'create_room', 'Created room ' . $_POST['room_number']);
        $flash = 'Room added.';
    }
    if (isset($_POST['update_room_status'])) {
        $stmt = $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ?');
        $stmt->execute([$_POST['status'], $_POST['room_id']]);
        log_audit($pdo, 'update_room', 'Updated room #' . $_POST['room_id'] . ' status to ' . $_POST['status']);
        $flash = 'Room status updated.';
    }
}

$properties = $pdo->query('SELECT * FROM properties ORDER BY name')->fetchAll();
$rooms = $pdo->query('
    SELECT rooms.*, properties.name AS property_name
    FROM rooms JOIN properties ON rooms.property_id = properties.id
    ORDER BY properties.name, rooms.room_number
')->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addPropertyModal').style.display='flex'">+ Add Property</button>
</div>

<div class="card">
  <h3>Properties</h3>
  <table>
    <thead><tr><th>Name</th><th>Description</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($properties as $p): ?>
        <tr>
          <td><?= e($p['name']) ?></td>
          <td><?= e($p['description']) ?></td>
          <td><button onclick="document.getElementById('addRoomModal-<?= $p['id'] ?>').style.display='flex'">+ Room</button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($properties)): ?><tr><td colspan="3" class="empty-state">No properties yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <h3>Rooms</h3>
  <table>
    <thead><tr><th>Property</th><th>Room #</th><th>Floor</th><th>Description</th><th>Capacity</th><th>Rent</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($rooms as $r): ?>
        <tr>
          <td><?= e($r['property_name']) ?></td>
          <td><?= e($r['room_number']) ?></td>
          <td><?= e($r['floor']) ?></td>
          <td><?= e($r['description']) ?></td>
          <td><?= e($r['capacity']) ?></td>
          <td><?= money($r['monthly_rent']) ?></td>
          <td>
            <form method="POST" style="display:flex; gap:6px; margin:0;">
              <input type="hidden" name="room_id" value="<?= $r['id'] ?>">
              <select name="status" onchange="this.form.submit()" style="margin:0;">
                <?php foreach (['vacant','occupied','reserved','maintenance'] as $s): ?>
                  <option value="<?= $s ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
              <input type="hidden" name="update_room_status" value="1">
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rooms)): ?><tr><td colspan="7" class="empty-state">No rooms yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Add Property Modal -->
<div class="modal-overlay" id="addPropertyModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Add Property</h3>
    <form method="POST">
      <label>Property Name</label><input type="text" name="name" required>
      <label>Description</label><textarea name="description"></textarea>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addPropertyModal').style.display='none'">Cancel</button>
        <button type="submit" name="add_property" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Room Modals (one per property) -->
<?php foreach ($properties as $p): ?>
<div class="modal-overlay" id="addRoomModal-<?= $p['id'] ?>" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Add Room to <?= e($p['name']) ?></h3>
    <form method="POST">
      <input type="hidden" name="property_id" value="<?= $p['id'] ?>">
      <label>Room Number</label><input type="text" name="room_number" required>
      <label>Floor</label><input type="number" name="floor" required>
      <label>Description</label><textarea name="room_description"></textarea>
      <label>Capacity</label><input type="number" name="capacity" required>
      <label>Monthly Rent</label><input type="number" step="0.01" name="monthly_rent" required>
      <label>Status</label>
      <select name="status">
        <?php foreach (['vacant','occupied','reserved','maintenance'] as $s): ?>
          <option value="<?= $s ?>"><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addRoomModal-<?= $p['id'] ?>').style.display='none'">Cancel</button>
        <button type="submit" name="add_room" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
