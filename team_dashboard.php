<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!(hasRole('Cleanup Team Leader') || hasRole('Cleanup Team Member'))) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Team Dashboard';
$team = $pdo->prepare("SELECT ct.* FROM cleanup_teams ct LEFT JOIN team_members tm ON tm.team_id = ct.id WHERE ct.leader_id = :uid1 OR tm.user_id = :uid2 LIMIT 1");
$team->execute([
    'uid1' => $_SESSION['user_id'],
    'uid2' => $_SESSION['user_id']
]);
$teamRow = $team->fetch();
$taskCount = (int)$pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$progressCount = (int)$pdo->query("SELECT COUNT(*) FROM task_progress")->fetchColumn();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Team Dashboard</h2>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Assigned Tasks</div><div class="display-6 fw-bold text-success"><?= $taskCount ?></div></div></div></div>
      <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Progress Updates</div><div class="display-6 fw-bold text-success"><?= $progressCount ?></div></div></div></div>
    </div>
    <div class="alert alert-success">Team: <?= e($teamRow['name'] ?? 'Not assigned yet') ?></div>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-success rounded-pill" href="<?= BASE_URL ?>team_tasks.php">View Tasks</a>
      <a class="btn btn-outline-success rounded-pill" href="<?= BASE_URL ?>team_progress.php">Update Progress</a>
      <a class="btn btn-outline-secondary rounded-pill" href="<?= BASE_URL ?>team_completed.php">Completed Archive</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
