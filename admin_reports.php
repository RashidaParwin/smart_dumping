<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Reports';
$summary = [
    'total' => (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Completed'")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Pending'")->fetchColumn(),
];
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Reports</h2>
    <div class="row g-3 mb-4">
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total Complaints</div><div class="display-6 fw-bold text-success"><?= $summary['total'] ?></div></div></div></div>
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Completed</div><div class="display-6 fw-bold text-success"><?= $summary['completed'] ?></div></div></div></div>
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Pending</div><div class="display-6 fw-bold text-success"><?= $summary['pending'] ?></div></div></div></div>
    </div>
    <div class="card border-0 shadow-sm p-4">
      <p class="mb-2">Export actions can be linked here for PDF, Excel, and print output.</p>
      <div class="d-flex gap-2 flex-wrap">
        <a href="<?= BASE_URL ?>admin_reports_excel.php" class="btn btn-success rounded-pill">Excel Export</a>
        <a href="<?= BASE_URL ?>admin_reports_print.php" class="btn btn-outline-success rounded-pill">Print View</a>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
