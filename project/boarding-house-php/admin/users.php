<?php
$pageTitle = 'User Accounts';
$activePage = 'users';
require __DIR__ . '/includes/layout_top.php';

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_account'])) {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $existing->execute([$_POST['email']]);
        if ($existing->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, tenant_id) VALUES (?, ?, ?, ?, ?)');
            $tenantId = $_POST['role'] === 'tenant' ? $_POST['tenant_id'] : null;
            $stmt->execute([$_POST['name'], $_POST['email'], $hash, $_POST['role'], $tenantId]);

            if ($tenantId) {
                $newUserId = $pdo->lastInsertId();
                $pdo->prepare('UPDATE tenants SET user_id = ? WHERE id = ?')->execute([$newUserId, $tenantId]);
            }
            log_audit($pdo, 'create_user', 'Created ' . $_POST['role'] . ' account for ' . $_POST['email']);
            $flash = 'Account created. Share these credentials with the tenant directly — there is no self-signup.';
        }
    }
    if (isset($_POST['reset_password'])) {
        $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $_POST['user_id']]);
        log_audit($pdo, 'reset_user_password', 'Reset password for user #' . $_POST['user_id']);
        $flash = 'Password updated.';
    }
    if (isset($_POST['delete_user'])) {
        $stmt = $pdo->prepare('SELECT email FROM users WHERE id = ?');
        $stmt->execute([$_POST['user_id']]);
        $email = $stmt->fetchColumn();
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$_POST['user_id']]);
        log_audit($pdo, 'delete_user', 'Deleted user ' . $email);
        $flash = 'Account deleted.';
    }
}

$users = $pdo->query('SELECT * FROM users ORDER BY role, name')->fetchAll();
$tenantsWithoutAccount = $pdo->query('SELECT * FROM tenants WHERE user_id IS NULL ORDER BY name')->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error-text"><?= e($error) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addUserModal').style.display='flex'">+ Create Account</button>
</div>

<div class="card">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= badge($u['role']) ?></td>
          <td><?= e($u['created_at']) ?></td>
          <td style="display:flex; gap:6px;">
            <button onclick="document.getElementById('resetModal-<?= $u['id'] ?>').style.display='flex'">Reset Password</button>
            <?php if ($u['id'] !== current_user()['id']): ?>
              <form method="POST" style="margin:0;">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" name="delete_user" class="btn-danger" data-confirm="Delete this account?">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>

        <div class="modal-overlay" id="resetModal-<?= $u['id'] ?>" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
          <div class="modal">
            <h3>Reset Password for <?= e($u['name']) ?></h3>
            <form method="POST">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <label>New Password</label><input type="text" name="new_password" required>
              <p style="color:var(--text-soft); font-size:12.5px;">Share this new password with the account holder directly.</p>
              <div class="modal-actions">
                <button type="button" onclick="document.getElementById('resetModal-<?= $u['id'] ?>').style.display='none'">Cancel</button>
                <button type="submit" name="reset_password" class="btn-primary">Update</button>
              </div>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="modal-overlay" id="addUserModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Create Account</h3>
    <form method="POST" id="createUserForm">
      <label>Full Name</label><input type="text" name="name" required>
      <label>Email</label><input type="email" name="email" required>
      <label>Password</label><input type="text" name="password" required>
      <label>Role</label>
      <select name="role" id="roleSelect" onchange="document.getElementById('tenantLinkField').style.display = this.value === 'tenant' ? 'block' : 'none'">
        <option value="admin">Admin</option>
        <option value="tenant">Tenant</option>
      </select>
      <div id="tenantLinkField">
        <label>Link to Tenant Record</label>
        <select name="tenant_id">
          <?php foreach ($tenantsWithoutAccount as $t): ?>
            <option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <p style="color:var(--text-soft); font-size:12.5px;">There is no self-signup — provide this email and password to the tenant directly.</p>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addUserModal').style.display='none'">Cancel</button>
        <button type="submit" name="create_account" class="btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
