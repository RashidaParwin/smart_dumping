<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Activity Logs';
$rows = $pdo->query("SELECT al.*, u.name AS user_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.id DESC LIMIT 100")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Activity Logs</h2>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-success"><tr><th>User</th><th>Action</th><th>IP</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr><td><?= e($r['user_name'] ?? 'System') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['ip_address'] ?? '-') ?></td><td><?= e($r['created_at']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
