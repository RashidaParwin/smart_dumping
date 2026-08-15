<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Print Report';
$rows = $pdo->query("SELECT complaint_number, title, status, priority, address, created_at FROM complaints ORDER BY id DESC")->fetchAll();
?>
<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="text-success fw-bold mb-0">Complaint Report</h2>
      <button class="btn btn-success rounded-pill" onclick="window.print()">Print</button>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead class="table-success">
          <tr><th>No.</th><th>Title</th><th>Status</th><th>Priority</th><th>Address</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['complaint_number']) ?></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['status']) ?></td>
              <td><?= e($r['priority']) ?></td>
              <td><?= e($r['address']) ?></td>
              <td><?= e($r['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
