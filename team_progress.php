<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!(hasRole('Cleanup Team Leader') || hasRole('Cleanup Team Member'))) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Progress';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $taskId = (int)($_POST['task_id'] ?? 0);
    $percent = (int)($_POST['progress_percent'] ?? 0);
    $note = trim($_POST['progress_note'] ?? '');
    $pdo->prepare("INSERT INTO task_progress (task_id, progress_percent, progress_note) VALUES (:t,:p,:n)")->execute(['t' => $taskId, 'p' => $percent, 'n' => $note]);
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $saved = uploadFiles([
            'name' => [$_FILES['image']['name']],
            'type' => [$_FILES['image']['type']],
            'tmp_name' => [$_FILES['image']['tmp_name']],
            'error' => [$_FILES['image']['error']],
            'size' => [$_FILES['image']['size']]
        ], 'tasks');
        foreach ($saved as $path) {
            if (strpos($path, 'Failed') === false && strpos($path, 'Error') === false) {
                $pdo->prepare("INSERT INTO task_images (task_id, image_path) VALUES (:t,:p)")->execute(['t' => $taskId, 'p' => $path]);
            }
        }
    }
    if ($percent >= 100) {
        $pdo->prepare("UPDATE tasks SET status='Completed' WHERE id = :id")->execute(['id' => $taskId]);
        $taskLookup = $pdo->prepare("SELECT complaint_id FROM tasks WHERE id = :id");
        $taskLookup->execute(['id' => $taskId]);
        $complaintId = (int)$taskLookup->fetchColumn();
        if ($complaintId > 0) {
            $pdo->prepare("UPDATE complaints SET status='Completed' WHERE id = :id")->execute(['id' => $complaintId]);
            $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, 'Completed', :uid, 'Cleanup completed.')")
                ->execute(['cid' => $complaintId, 'uid' => $_SESSION['user_id']]);
            $owner = $pdo->prepare("SELECT user_id, complaint_number FROM complaints WHERE id = :id");
            $owner->execute(['id' => $complaintId]);
            $ownerRow = $owner->fetch();
            if ($ownerRow) {
                createNotification((int)$ownerRow['user_id'], 'Task Completed', 'Cleanup completed for complaint #' . $ownerRow['complaint_number'] . '.');
            }
        }
    } else {
        $pdo->prepare("UPDATE tasks SET status='In Progress' WHERE id = :id")->execute(['id' => $taskId]);
        $taskLookup = $pdo->prepare("SELECT complaint_id FROM tasks WHERE id = :id");
        $taskLookup->execute(['id' => $taskId]);
        $complaintId = (int)$taskLookup->fetchColumn();
        if ($complaintId > 0) {
            $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, 'In Progress', :uid, :r)")
                ->execute(['cid' => $complaintId, 'uid' => $_SESSION['user_id'], 'r' => $note]);
        }
    }
    $msg = 'Progress saved.';
}
$rows = $pdo->query("SELECT t.id, t.status, t.priority, c.complaint_number, c.title FROM tasks t JOIN complaints c ON c.id = t.complaint_id ORDER BY t.id DESC")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Update Progress</h2>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead class="table-success"><tr><th>Task</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['complaint_number']) ?> - <?= e($r['title']) ?></td><td><?= e($r['status']) ?></td><td class="text-end"><button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#prog<?= (int)$r['id'] ?>">Update</button></td></tr><?php endforeach; ?></tbody></table></div></div>
    <?php foreach ($rows as $r): ?>
    <div class="modal fade" id="prog<?= (int)$r['id'] ?>"><div class="modal-dialog"><div class="modal-content"><form method="post" enctype="multipart/form-data"><div class="modal-header"><h5 class="modal-title">Progress Update</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>"><input type="hidden" name="task_id" value="<?= (int)$r['id'] ?>"><div class="mb-2"><label class="form-label">Progress</label><select class="form-select" name="progress_percent"><option value="0">0%</option><option value="25">25%</option><option value="50">50%</option><option value="75">75%</option><option value="100">100%</option></select></div><div class="mb-2"><label class="form-label">Note</label><textarea class="form-control" name="progress_note" rows="3"></textarea></div><div class="mb-2"><label class="form-label">Photo</label><input type="file" class="form-control" name="image" accept="image/*"></div></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div></form></div></div></div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
