<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Team Members';
$msg = '';
$errors = [];
$teams = $pdo->query("SELECT id, name FROM cleanup_teams ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $pdo->prepare("INSERT INTO team_members (team_id, user_id, nic, contact_number, address) VALUES (:t,:u,:n,:c,:a)")
            ->execute([
                't' => (int)($_POST['team_id'] ?? 0),
                'u' => (int)($_POST['user_id'] ?? 0),
                'n' => trim($_POST['nic'] ?? ''),
                'c' => trim($_POST['contact_number'] ?? ''),
                'a' => trim($_POST['address'] ?? '')
            ]);
        $msg = 'Team member added.';
    } elseif ($action === 'update') {
        $pdo->prepare("UPDATE team_members SET team_id=:t, user_id=:u, nic=:n, contact_number=:c, address=:a WHERE id=:id")
            ->execute([
                't' => (int)($_POST['team_id'] ?? 0),
                'u' => (int)($_POST['user_id'] ?? 0),
                'n' => trim($_POST['nic'] ?? ''),
                'c' => trim($_POST['contact_number'] ?? ''),
                'a' => trim($_POST['address'] ?? ''),
                'id' => (int)($_POST['member_id'] ?? 0)
            ]);
        $msg = 'Team member updated.';
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM team_members WHERE id = :id")->execute(['id' => (int)($_POST['member_id'] ?? 0)]);
        $msg = 'Team member deleted.';
    }
}

$rows = $pdo->query("
    SELECT tm.*, ct.name AS team_name, u.name AS user_name, u.email
    FROM team_members tm
    LEFT JOIN cleanup_teams ct ON ct.id = tm.team_id
    LEFT JOIN users u ON u.id = tm.user_id
    ORDER BY tm.id DESC
")->fetchAll();
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="text-success fw-bold mb-0">Team Members</h2>
      <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#memberModal">Add Member</button>
    </div>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-success"><tr><th>Name</th><th>Team</th><th>NIC</th><th>Contact</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e($r['user_name'] ?? '-') ?><div class="small text-muted"><?= e($r['email'] ?? '') ?></div></td>
                <td><?= e($r['team_name'] ?? '-') ?></td>
                <td><?= e($r['nic'] ?? '-') ?></td>
                <td><?= e($r['contact_number'] ?? '-') ?></td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editMember<?= (int)$r['id'] ?>">Edit</button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this member?')">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="member_id" value="<?= (int)$r['id'] ?>">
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

<div class="modal fade" id="memberModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Add Team Member</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="create">
          <select class="form-select mb-2" name="team_id" required><option value="">Select Team</option><?php foreach ($teams as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
          <select class="form-select mb-2" name="user_id" required><option value="">Select User</option><?php foreach ($pdo->query("SELECT id, name, email FROM users ORDER BY name ASC") as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['name'] . ' (' . $u['email'] . ')') ?></option><?php endforeach; ?></select>
          <input class="form-control mb-2" name="nic" placeholder="NIC">
          <input class="form-control mb-2" name="contact_number" placeholder="Contact number">
          <textarea class="form-control" name="address" placeholder="Address"></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
    </div>
  </div>
</div>

<?php foreach ($rows as $r): ?>
<div class="modal fade" id="editMember<?= (int)$r['id'] ?>">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Edit Team Member</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="member_id" value="<?= (int)$r['id'] ?>">
          <select class="form-select mb-2" name="team_id" required>
            <?php foreach ($teams as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= (int)$r['team_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select class="form-select mb-2" name="user_id" required>
            <?php foreach ($pdo->query("SELECT id, name, email FROM users ORDER BY name ASC") as $u): ?>
              <option value="<?= (int)$u['id'] ?>" <?= (int)$r['user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name'] . ' (' . $u['email'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
          <input class="form-control mb-2" name="nic" value="<?= e($r['nic'] ?? '') ?>" placeholder="NIC">
          <input class="form-control mb-2" name="contact_number" value="<?= e($r['contact_number'] ?? '') ?>" placeholder="Contact number">
          <textarea class="form-control" name="address" placeholder="Address"><?= e($r['address'] ?? '') ?></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
