<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Environmental Officer')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Verify Complaints';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $id = (int)($_POST['complaint_id'] ?? 0);
    $status = $_POST['status'] ?? 'Under Review';
    $remarks = trim($_POST['remarks'] ?? '');
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE complaints SET status = :s WHERE id = :id")->execute(['s' => $status, 'id' => $id]);
    $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, :st, :uid, :r)")
        ->execute(['cid' => $id, 'st' => $status, 'uid' => $_SESSION['user_id'], 'r' => $remarks]);
    $pdo->prepare("INSERT INTO officer_verifications (complaint_id, officer_id, verification_date, remarks) VALUES (:cid, :oid, CURDATE(), :r)")
        ->execute(['cid' => $id, 'oid' => $_SESSION['user_id'], 'r' => $remarks]);
    $owner = $pdo->prepare("SELECT user_id, complaint_number FROM complaints WHERE id = :id");
    $owner->execute(['id' => $id]);
    $ownerRow = $owner->fetch();
    if ($ownerRow) {
        createNotification((int)$ownerRow['user_id'], 'Complaint Updated', 'Your complaint #' . $ownerRow['complaint_number'] . ' is now ' . $status . '.');
    }
    $pdo->commit();
    $msg = 'Complaint updated.';
}
$rows = $pdo->query("SELECT c.*, u.name AS citizen_name FROM complaints c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.id DESC LIMIT 30")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">Verify Complaints</h2>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-success"><tr><th>No.</th><th>Title</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e($r['complaint_number']) ?></td>
                <td><?= e($r['title']) ?><div class="small text-muted"><?= e($r['citizen_name']) ?></div></td>
                <td><?= e($r['status']) ?></td>
                <td class="text-end">
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="complaint_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="status" value="Verified">
                    <input type="hidden" name="remarks" value="Verified by officer">
                    <button class="btn btn-sm btn-outline-success">Verify</button>
                  </form>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="complaint_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="status" value="Rejected">
                    <input type="hidden" name="remarks" value="Rejected by officer">
                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                  </form>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="complaint_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="status" value="Under Review">
                    <input type="hidden" name="remarks" value="More information requested">
                    <button class="btn btn-sm btn-outline-secondary">Need Info</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
