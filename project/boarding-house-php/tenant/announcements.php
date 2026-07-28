<?php
$pageTitle = 'Announcements';
$activePage = 'announcements';
require __DIR__ . '/includes/layout_top.php';

$announcements = $pdo->query('SELECT * FROM maintenance_announcements ORDER BY created_at DESC')->fetchAll();
?>

<?php foreach ($announcements as $a): ?>
  <div class="card announcement-card">
    <h3><?= e($a['title']) ?></h3>
    <p><?= nl2br(e($a['message'])) ?></p>
    <p style="color:var(--text-soft); font-size:12px;">Posted by <?= e($a['posted_by']) ?> on <?= e($a['created_at']) ?></p>
  </div>
<?php endforeach; ?>
<?php if (empty($announcements)): ?><p class="empty-state">No announcements right now.</p><?php endif; ?>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
