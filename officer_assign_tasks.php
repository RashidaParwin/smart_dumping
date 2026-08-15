<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Environmental Officer')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Assign Tasks';
$msg = '';
$teams = $pdo->query("SELECT id, name FROM cleanup_teams ORDER BY name ASC")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $complaintId = (int)$_POST['complaint_id'];
    $teamId = (int)$_POST['team_id'];
    $pdo->prepare("INSERT INTO tasks (complaint_id, team_id, assigned_by, priority, due_date, status) VALUES (:cid, :tid, :aid, :p, :d, 'Assigned')")
        ->execute(['cid' => $complaintId, 'tid' => $teamId, 'aid' => $_SESSION['user_id'], 'p' => $_POST['priority'], 'd' => ($_POST['due_date'] ?? '') !== '' ? $_POST['due_date'] : null]);
    $pdo->prepare("UPDATE complaints SET status = 'Assigned' WHERE id = :id")->execute(['id' => $complaintId]);
    $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, 'Assigned', :uid, 'Complaint assigned to cleanup team.')")
        ->execute(['cid' => $complaintId, 'uid' => $_SESSION['user_id']]);
    $owner = $pdo->prepare("SELECT user_id, complaint_number FROM complaints WHERE id = :id");
    $owner->execute(['id' => $complaintId]);
    $ownerRow = $owner->fetch();
    if ($ownerRow) {
        createNotification((int)$ownerRow['user_id'], 'Complaint Assigned', 'Your complaint #' . $ownerRow['complaint_number'] . ' has been assigned to a cleanup team.');
    }
    $msg = 'Task assigned.';
}
$rows = $pdo->query("SELECT c.id, c.complaint_number, c.title, c.priority FROM complaints c WHERE c.status IN ('Verified','Assigned','In Progress') ORDER BY c.id DESC LIMIT 30")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Assign Cleanup Tasks</h2>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead class="table-success"><tr><th>Complaint</th><th>Priority</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['complaint_number']) ?> - <?= e($r['title']) ?></td><td><?= e($r['priority']) ?></td><td class="text-end"><button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#taskModal<?= (int)$r['id'] ?>">Assign</button></td></tr><?php endforeach; ?></tbody></table></div></div>
    <?php foreach ($rows as $r): ?>
    <div class="modal fade" id="taskModal<?= (int)$r['id'] ?>"><div class="modal-dialog"><div class="modal-content"><form method="post"><div class="modal-header"><h5 class="modal-title">Assign Task</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>"><input type="hidden" name="complaint_id" value="<?= (int)$r['id'] ?>"><div class="mb-2"><label class="form-label">Team</label><select class="form-select" name="team_id" required><?php foreach ($teams as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div><div class="mb-2"><label class="form-label">Priority</label><select class="form-select" name="priority"><option>Low</option><option>Medium</option><option>High</option><option>Critical</option></select></div><div class="mb-2"><label class="form-label">Due Date</label><input type="date" class="form-control" name="due_date"></div></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Assign</button></div></form></div></div></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
