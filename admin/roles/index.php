<?php
// admin/roles/index.php
// Role definitions and role-based counts

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Enforce admin permission
requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Administrator privileges required.', 'danger');
}

$pageTitle = 'Role Definitions';
$errors = [];
$success = '';

// Fetch all roles and counts of users in each role
$stmt = $pdo->prepare("
    SELECT r.id, r.name, COUNT(ur.user_id) as user_count 
    FROM roles r
    LEFT JOIN user_roles ur ON r.id = ur.role_id
    GROUP BY r.id
    ORDER BY r.name ASC
");
$stmt->execute();
$roles = $stmt->fetchAll();

// Handle Create Role request (optional enhancement, but fully functional!)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create_role') {
            $roleName = trim($_POST['role_name'] ?? '');
            if (empty($roleName)) {
                $errors[] = 'Role name is required.';
            } else {
                $stmtCheck = $pdo->prepare("SELECT id FROM roles WHERE name = :name");
                $stmtCheck->execute(['name' => $roleName]);
                if ($stmtCheck->fetch()) {
                    $errors[] = 'A role with this name already exists.';
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO roles (name) VALUES (:name)");
                    $stmtIns->execute(['name' => $roleName]);
                    logActivity($_SESSION['user_id'], 'admin_create_role', "Created new role: $roleName");
                    $success = 'New role defined successfully!';
                    
                    // Reload roles
                    $stmt->execute();
                    $roles = $stmt->fetchAll();
                }
            }
        } elseif ($action === 'update_role') {
            $roleId = (int)($_POST['role_id'] ?? 0);
            $roleName = trim($_POST['role_name'] ?? '');
            if ($roleId <= 5) {
                $errors[] = 'Built-in roles cannot be renamed.';
            } elseif ($roleName === '') {
                $errors[] = 'Role name is required.';
            } else {
                $pdo->prepare("UPDATE roles SET name = :name WHERE id = :id")->execute(['name' => $roleName, 'id' => $roleId]);
                $success = 'Role updated successfully!';
                $stmt->execute();
                $roles = $stmt->fetchAll();
            }
        } elseif ($action === 'delete_role') {
            $roleId = (int)($_POST['role_id'] ?? 0);
            if ($roleId <= 5) {
                $errors[] = 'Built-in roles cannot be deleted.';
            } else {
                $hasUsers = $pdo->prepare("SELECT COUNT(*) FROM user_roles WHERE role_id = :id");
                $hasUsers->execute(['id' => $roleId]);
                if ((int)$hasUsers->fetchColumn() > 0) {
                    $errors[] = 'This role is still assigned to users.';
                } else {
                    $pdo->prepare("DELETE FROM roles WHERE id = :id")->execute(['id' => $roleId]);
                    $success = 'Role deleted successfully!';
                    $stmt->execute();
                    $roles = $stmt->fetchAll();
                }
            }
        }
    }
}
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    </div>
    
    <!-- Main Content -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-success fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Role-Based Access Control</h2>
                <p class="text-muted">Definitions and user mappings for system-level authorizations</p>
            </div>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                <i class="bi bi-plus-circle-fill me-1"></i> Add Custom Role
            </button>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0 small">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 text-center fw-bold">
                <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Side: Table of Roles -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-success">
                                <tr>
                                    <th class="px-4 py-3">Role ID</th>
                                    <th class="py-3">Role Name</th>
                                    <th class="py-3 text-center">Assigned Users</th>
                                    <th class="py-3 text-end px-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles as $r): ?>
                                    <tr>
                                        <td class="px-4 text-muted">#<?= $r['id'] ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($r['name']) ?></div>
                                            <div class="text-muted small">System Role</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold">
                                                <?= $r['user_count'] ?> users
                                            </span>
                                        </td>
                                        <td class="text-end px-4">
                                            <?php if ($r['id'] > 5): ?>
                                                <button class="btn btn-sm btn-outline-primary rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#editRole<?= $r['id'] ?>">Edit</button>
                                                <button class="btn btn-sm btn-outline-danger rounded-pill" data-bs-toggle="modal" data-bs-target="#deleteRole<?= $r['id'] ?>">Delete</button>
                                            <?php else: ?>
                                                <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>System Active</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Side: Details / System Summary -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                    <h5 class="fw-bold text-success mb-3"><i class="bi bi-info-circle-fill me-2"></i>Access Level Rule</h5>
                    <p class="small text-muted">This application utilizes Role-Based Access Control (RBAC) to enforce security partitions:</p>
                    <ul class="small text-muted ps-3">
                        <li class="mb-2"><strong>Super Administrator:</strong> Unrestricted access to database, system logs, settings, and user provisioning.</li>
                        <li class="mb-2"><strong>Environmental Officer:</strong> Responsible for verifying citizen dumping spot reports and assigning cleanup crews.</li>
                        <li class="mb-2"><strong>Citizen:</strong> Reports illegal dump spots with GPS pins and uploads before/after verification details.</li>
                        <li class="mb-2"><strong>Cleanup Teams:</strong> Responsible for carrying out waste collection tasks and updating progression levels.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CREATE ROLE MODAL -->
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-labelledby="createRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="createRoleModalLabel"><i class="bi bi-shield-plus me-2"></i>Define Custom Access Role</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="create_role">
                    
                    <div class="mb-3">
                        <label for="role_name" class="form-label">Role Name</label>
                        <input type="text" class="form-control" id="role_name" name="role_name" placeholder="e.g. Inspector" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">Define Role</button>
                </div>
            </form>
</div>
</div>
</div>

<?php foreach ($roles as $r): if ($r['id'] <= 5) continue; ?>
<div class="modal fade" id="editRole<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Edit Role</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="update_role">
                    <input type="hidden" name="role_id" value="<?= $r['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Role Name</label>
                        <input type="text" class="form-control" name="role_name" value="<?= e($r['name']) ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="deleteRole<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">Delete Role</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="delete_role">
                    <input type="hidden" name="role_id" value="<?= $r['id'] ?>">
                    <p>Delete custom role <strong><?= e($r['name']) ?></strong>?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
