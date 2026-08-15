<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Environmental Officer')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Officer Reports';
$rows = $pdo->query("SELECT status, COUNT(*) c FROM complaints GROUP BY status")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Environmental Reports</h2>
    <div class="card border-0 shadow-sm"><div class="card-body"><canvas id="statusChart" height="120"></canvas></div></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: { labels: <?= json_encode(array_map(function($r){ return $r['status']; }, $rows)) ?>, datasets: [{ data: <?= json_encode(array_map(function($r){ return (int)$r['c']; }, $rows)) ?> }] }
  });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
