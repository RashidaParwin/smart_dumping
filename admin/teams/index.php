<?php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Cleanup Teams';
$errors = [];
$success = '';
$teams = $pdo->query("
    SELECT ct.*, u.name AS leader_name, COUNT(tm.id) AS member_count
    FROM cleanup_teams ct
    LEFT JOIN users u ON u.id = ct.leader_id
    LEFT JOIN team_members tm ON tm.team_id = ct.id
    GROUP BY ct.id
    ORDER BY ct.id DESC
")->fetchAll();
$leaders = $pdo->query("SELECT u.id, u.name FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id WHERE r.name='Cleanup Team Leader'")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $leaderId = (int)($_POST['leader_id'] ?? 0);
            $contact = trim($_POST['contact_number'] ?? '');
            $vehicle = trim($_POST['vehicle_number'] ?? '');
            $address = trim($_POST['address'] ?? '');

            if ($name === '') {
                $errors[] = 'Team name is required.';
            } else {
                $pdo->prepare("INSERT INTO cleanup_teams (name, leader_id, contact_number, vehicle_number, address) VALUES (:n,:l,:c,:v,:a)")
                    ->execute(['n' => $name, 'l' => $leaderId ?: null, 'c' => $contact, 'v' => $vehicle, 'a' => $address]);
                $success = 'Team created successfully.';
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['team_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $leaderId = (int)($_POST['leader_id'] ?? 0);
            $contact = trim($_POST['contact_number'] ?? '');
            $vehicle = trim($_POST['vehicle_number'] ?? '');
            $address = trim($_POST['address'] ?? '');
            if ($id > 0 && $name !== '') {
                $pdo->prepare("UPDATE cleanup_teams SET name=:n, leader_id=:l, contact_number=:c, vehicle_number=:v, address=:a WHERE id=:id")
                    ->execute(['n' => $name, 'l' => $leaderId ?: null, 'c' => $contact, 'v' => $vehicle, 'a' => $address, 'id' => $id]);
                $success = 'Team updated successfully.';
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['team_id'] ?? 0);
            $pdo->prepare("DELETE FROM cleanup_teams WHERE id = :id")->execute(['id' => $id]);
            $success = 'Team deleted successfully.';
        }
    }

    $teams = $pdo->query("
        SELECT ct.*, u.name AS leader_name, COUNT(tm.id) AS member_count
        FROM cleanup_teams ct
        LEFT JOIN users u ON u.id = ct.leader_id
        LEFT JOIN team_members tm ON tm.team_id = ct.id
        GROUP BY ct.id
        ORDER BY ct.id DESC
    ")->fetchAll();
}
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/../../includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="text-success fw-bold mb-0">Cleanup Teams</h2>
      <button class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#teamModal">Add Team</button>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div><?php endif; ?>
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-success"><tr><th>Team</th><th>Leader</th><th>Contact</th><th>Vehicle</th><th>Members</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($teams as $t): ?>
              <tr>
                <td><?= e($t['name']) ?></td>
                <td><?= e($t['leader_name'] ?? '-') ?></td>
                <td><?= e($t['contact_number'] ?? '-') ?></td>
                <td><?= e($t['vehicle_number'] ?? '-') ?></td>
                <td><?= (int)$t['member_count'] ?></td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editTeam<?= (int)$t['id'] ?>">Edit</button>
                  <form method="post" onsubmit="return confirm('Delete this team?')">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="team_id" value="<?= (int)$t['id'] ?>">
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
<div class="modal fade" id="teamModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Create Team</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="create">
          <input class="form-control mb-2" name="name" placeholder="Team name" required>
          <select class="form-select mb-2" name="leader_id"><option value="">Select leader</option><?php foreach ($leaders as $l): ?><option value="<?= (int)$l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?></select>
          <input class="form-control mb-2" name="contact_number" placeholder="Contact number">
          <input class="form-control mb-2" name="vehicle_number" placeholder="Vehicle number">
          <textarea class="form-control" name="address" placeholder="Address"></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
</div>
</div>
</div>
<?php foreach ($teams as $t): ?>
<div class="modal fade" id="editTeam<?= (int)$t['id'] ?>">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header"><h5 class="modal-title">Edit Team</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="team_id" value="<?= (int)$t['id'] ?>">
          <input class="form-control mb-2" name="name" value="<?= e($t['name']) ?>" required>
          <select class="form-select mb-2" name="leader_id">
            <option value="">Select leader</option>
            <?php foreach ($leaders as $l): ?>
              <option value="<?= (int)$l['id'] ?>" <?= (int)$t['leader_id'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input class="form-control mb-2" name="contact_number" value="<?= e($t['contact_number'] ?? '') ?>" placeholder="Contact number">
          <input class="form-control mb-2" name="vehicle_number" value="<?= e($t['vehicle_number'] ?? '') ?>" placeholder="Vehicle number">
          <textarea class="form-control" name="address" placeholder="Address"><?= e($t['address'] ?? '') ?></textarea>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Save</button></div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
