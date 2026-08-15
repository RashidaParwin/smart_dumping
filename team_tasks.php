<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!(hasRole('Cleanup Team Leader') || hasRole('Cleanup Team Member'))) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Assigned Tasks';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $taskId = (int)$_POST['task_id'];
    $newStatus = $_POST['status'];
    $pdo->prepare("UPDATE tasks SET status = :s WHERE id = :id")->execute(['s' => $newStatus, 'id' => $taskId]);
    $complaintId = $pdo->prepare("SELECT complaint_id FROM tasks WHERE id = :id");
    $complaintId->execute(['id' => $taskId]);
    $cid = (int)$complaintId->fetchColumn();
    if ($cid > 0) {
        $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, :st, :uid, 'Task status updated by cleanup team.')")
            ->execute(['cid' => $cid, 'st' => $newStatus, 'uid' => $_SESSION['user_id']]);
    }
}
$rows = $pdo->query("SELECT t.*, c.complaint_number, c.title, ct.name AS team_name FROM tasks t JOIN complaints c ON c.id = t.complaint_id JOIN cleanup_teams ct ON ct.id = t.team_id ORDER BY t.id DESC")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Assigned Tasks</h2>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead class="table-success"><tr><th>Task</th><th>Team</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['complaint_number']) ?> - <?= e($r['title']) ?></td><td><?= e($r['team_name']) ?></td><td><?= e($r['status']) ?></td><td class="text-end"><form method="post" class="d-inline"><input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>"><input type="hidden" name="task_id" value="<?= (int)$r['id'] ?>"><select class="form-select form-select-sm d-inline-block w-auto me-1" name="status"><option value="Accepted">Accepted</option><option value="In Progress">In Progress</option><option value="Completed">Completed</option><option value="Cancelled">Cancelled</option></select><button class="btn btn-sm btn-outline-success">Update</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
