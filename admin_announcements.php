<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Announcements';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $pdo->prepare("INSERT INTO announcements (title, description, publish_date, expiry_date) VALUES (:t,:d,:p,:e)")
            ->execute([
                't' => trim($_POST['title'] ?? ''),
                'd' => trim($_POST['description'] ?? ''),
                'p' => $_POST['publish_date'] ?? date('Y-m-d'),
                'e' => ($_POST['expiry_date'] ?? '') !== '' ? $_POST['expiry_date'] : null
            ]);
        $msg = 'Announcement saved.';
    } elseif ($action === 'update') {
        $pdo->prepare("UPDATE announcements SET title=:t, description=:d, publish_date=:p, expiry_date=:e WHERE id=:id")
            ->execute([
                't' => trim($_POST['title'] ?? ''),
                'd' => trim($_POST['description'] ?? ''),
                'p' => $_POST['publish_date'] ?? date('Y-m-d'),
                'e' => ($_POST['expiry_date'] ?? '') !== '' ? $_POST['expiry_date'] : null,
                'id' => (int)$_POST['announcement_id']
            ]);
        $msg = 'Announcement updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM announcements WHERE id = :id")->execute(['id' => (int)$_POST['announcement_id']]);
        $msg = 'Announcement deleted.';
    }
}
$rows = $pdo->query("SELECT * FROM announcements ORDER BY id DESC")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="text-success fw-bold mb-0">Announcements</h2><button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#annModal">Add</button></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-success"><tr><th>Title</th><th>Publish</th><th>Expiry</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e($r['title']) ?></td>
              <td><?= e($r['publish_date']) ?></td>
              <td><?= e($r['expiry_date'] ?? '-') ?></td>
              <td class="text-end">
                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editAnn<?= (int)$r['id'] ?>">Edit</button>
                <form method="post" onsubmit="return confirm('Delete announcement?')">
                  <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="announcement_id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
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
<div class="modal fade" id="annModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Create Announcement</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="create">
          <input class="form-control mb-2" name="title" placeholder="Title" required>
          <textarea class="form-control mb-2" name="description" rows="4" placeholder="Description" required></textarea>
          <div class="row g-2">
            <div class="col-md-6"><input type="date" class="form-control" name="publish_date" value="<?= date('Y-m-d') ?>"></div>
            <div class="col-md-6"><input type="date" class="form-control" name="expiry_date"></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
</div>
</div>
</div>
<?php foreach ($rows as $r): ?>
<div class="modal fade" id="editAnn<?= (int)$r['id'] ?>">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Edit Announcement</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="announcement_id" value="<?= (int)$r['id'] ?>">
          <input class="form-control mb-2" name="title" value="<?= e($r['title']) ?>" required>
          <textarea class="form-control mb-2" name="description" rows="4" required><?= e($r['description']) ?></textarea>
          <div class="row g-2">
            <div class="col-md-6"><input type="date" class="form-control" name="publish_date" value="<?= e($r['publish_date']) ?>"></div>
            <div class="col-md-6"><input type="date" class="form-control" name="expiry_date" value="<?= e($r['expiry_date'] ?? '') ?>"></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
