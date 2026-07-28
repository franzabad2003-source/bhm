<?php
$pageTitle = 'Maintenance Announcements';
$activePage = 'maintenance';
require __DIR__ . '/includes/layout_top.php';

$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_announcement'])) {
        $stmt = $pdo->prepare('INSERT INTO maintenance_announcements (title, message, posted_by) VALUES (?, ?, ?)');
        $stmt->execute([$_POST['title'], $_POST['message'], current_user()['name']]);
        log_audit($pdo, 'post_announcement', 'Posted maintenance announcement "' . $_POST['title'] . '"');
        $flash = 'Announcement posted — visible to all tenants now.';
    }
    if (isset($_POST['delete_announcement'])) {
        $pdo->prepare('DELETE FROM maintenance_announcements WHERE id = ?')->execute([$_POST['announcement_id']]);
        log_audit($pdo, 'delete_announcement', 'Deleted announcement #' . $_POST['announcement_id']);
        $flash = 'Announcement deleted.';
    }
}

$announcements = $pdo->query('SELECT * FROM maintenance_announcements ORDER BY created_at DESC')->fetchAll();
?>

<?php if ($flash): ?><p class="success-text"><?= e($flash) ?></p><?php endif; ?>

<div class="toolbar">
  <div></div>
  <button onclick="document.getElementById('addAnnouncementModal').style.display='flex'">+ Post Announcement</button>
</div>

<?php foreach ($announcements as $a): ?>
  <div class="card announcement-card">
    <h3><?= e($a['title']) ?></h3>
    <p><?= nl2br(e($a['message'])) ?></p>
    <p style="color:var(--text-soft); font-size:12px;">Posted by <?= e($a['posted_by']) ?> on <?= e($a['created_at']) ?></p>
    <form method="POST" style="margin:0;">
      <input type="hidden" name="announcement_id" value="<?= $a['id'] ?>">
      <button type="submit" name="delete_announcement" class="btn-danger" data-confirm="Delete this announcement?">Delete</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (empty($announcements)): ?><p class="empty-state">No announcements posted yet.</p><?php endif; ?>

<div class="modal-overlay" id="addAnnouncementModal" style="display:none;" onclick="if(event.target===this) this.style.display='none'">
  <div class="modal">
    <h3>Post Maintenance Announcement</h3>
    <form method="POST">
      <label>Title</label><input type="text" name="title" required>
      <label>Message</label><textarea name="message" required></textarea>
      <div class="modal-actions">
        <button type="button" onclick="document.getElementById('addAnnouncementModal').style.display='none'">Cancel</button>
        <button type="submit" name="add_announcement" class="btn-primary">Post</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
