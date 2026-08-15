<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!(hasRole('Cleanup Team Leader') || hasRole('Cleanup Team Member'))) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Completed Archive';
$rows = $pdo->query("SELECT t.id, c.complaint_number, c.title FROM tasks t JOIN complaints c ON c.id = t.complaint_id WHERE t.status='Completed' ORDER BY t.id DESC")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Completed Archive</h2>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead class="table-success"><tr><th>Task</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['complaint_number']) ?> - <?= e($r['title']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
