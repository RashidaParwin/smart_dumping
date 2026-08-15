<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Environmental Officer')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Officer Dashboard';
$counts = [
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Pending'")->fetchColumn(),
    'verified' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Verified'")->fetchColumn(),
    'assigned' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Assigned'")->fetchColumn(),
];
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Environmental Officer</h2>
    <div class="row g-3 mb-4">
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Pending</div><div class="display-6 fw-bold text-success"><?= $counts['pending'] ?></div></div></div></div>
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Verified</div><div class="display-6 fw-bold text-success"><?= $counts['verified'] ?></div></div></div></div>
      <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Assigned</div><div class="display-6 fw-bold text-success"><?= $counts['assigned'] ?></div></div></div></div>
    </div>
    <div class="card border-0 shadow-sm p-4">
      <a class="btn btn-success rounded-pill me-2" href="<?= BASE_URL ?>officer_verify_complaints.php">Verify Complaints</a>
      <a class="btn btn-outline-success rounded-pill me-2" href="<?= BASE_URL ?>officer_assign_tasks.php">Assign Tasks</a>
      <a class="btn btn-outline-secondary rounded-pill" href="<?= BASE_URL ?>officer_reports.php">Reports</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
