<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Admin Dashboard';
$cards = [
    ['label' => 'Total Users', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()],
    ['label' => 'Total Complaints', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn()],
    ['label' => 'Pending Complaints', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Pending'")->fetchColumn()],
    ['label' => 'Verified Complaints', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Verified'")->fetchColumn()],
    ['label' => 'Completed Complaints', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Completed'")->fetchColumn()],
    ['label' => 'Active Teams', 'value' => (int)$pdo->query("SELECT COUNT(*) FROM cleanup_teams")->fetchColumn()],
];
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%b') AS m, COUNT(*) AS c FROM complaints GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY MIN(created_at) DESC LIMIT 6")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/../includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-4">System Overview</h2>
    <div class="row g-3 mb-4">
      <?php foreach ($cards as $card): ?>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small"><?= e($card['label']) ?></div><div class="display-6 fw-bold text-success"><?= $card['value'] ?></div></div></div></div>
      <?php endforeach; ?>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 fw-bold text-success">Monthly Complaints</div>
      <div class="card-body"><canvas id="monthlyChart" height="110"></canvas></div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_map(function($r){ return $r['m']; }, $monthly)) ?>,
      datasets: [{ label: 'Complaints', data: <?= json_encode(array_map(function($r){ return (int)$r['c']; }, $monthly)) ?>, backgroundColor: '#198754' }]
    }
  });
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
