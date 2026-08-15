<?php
// admin/users/index.php
// User Management: List, Search, Filter, Paginate, Create, Update, Delete

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Enforce admin permission
requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Administrator privileges required.', 'danger');
}

$pageTitle = 'User Management';
$errors = [];
$success = '';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and Filter variables
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

// Handle CRUD POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        
        // 1. CREATE USER
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $nic = trim($_POST['nic'] ?? '');
            $password = $_POST['password'] ?? '';
            $roleId = (int)($_POST['role_id'] ?? 0);
            
            if (empty($name)) $errors[] = 'Name is required.';
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
            if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
            if ($roleId <= 0) $errors[] = 'Please select a valid role.';

            // Check duplicate email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email is already registered.';
            }

            if (empty($errors)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, is_active) VALUES (:name, :email, :hash, 1)");
                    $stmt->execute(['name' => $name, 'email' => $email, 'hash' => $hash]);
                    $newUid = $pdo->lastInsertId();
                    
                    // Assign role
                    $stmtUR = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
                    $stmtUR->execute(['uid' => $newUid, 'rid' => $roleId]);

                    // If role is a cleanup team member, insert empty team member record
                    $stmtRoleName = $pdo->prepare("SELECT name FROM roles WHERE id = :rid");
                    $stmtRoleName->execute(['rid' => $roleId]);
                    $roleName = $stmtRoleName->fetchColumn();
                    if ($roleName === 'Cleanup Team Member' || $roleName === 'Cleanup Team Leader') {
                        $defaultTeamId = $pdo->query("SELECT id FROM cleanup_teams ORDER BY id ASC LIMIT 1")->fetchColumn();
                        if ($defaultTeamId) {
                            $stmtTM = $pdo->prepare("INSERT INTO team_members (team_id, user_id, nic, contact_number, address) VALUES (:tid, :uid, :nic, :phone, 'Sri Lanka')");
                            $stmtTM->execute(['tid' => $defaultTeamId, 'uid' => $newUid, 'nic' => $nic, 'phone' => $phone]);
                        }
                    }

                    $pdo->commit();
                    logActivity($_SESSION['user_id'], 'admin_create_user', "Created user ID: $newUid ($email)");
                    $success = 'User created successfully!';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = 'Failed to create user: ' . $e->getMessage();
                }
            }
        }
        
        // 2. UPDATE USER
        elseif ($action === 'edit') {
            $targetUid = (int)($_POST['user_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $roleId = (int)($_POST['role_id'] ?? 0);
            $status = (int)($_POST['is_active'] ?? 0);
            $password = $_POST['password'] ?? '';
            
            if (empty($name)) $errors[] = 'Name is required.';
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
            if ($roleId <= 0) $errors[] = 'Please select a valid role.';

            // Check duplicate email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
            $stmt->execute(['email' => $email, 'id' => $targetUid]);
            if ($stmt->fetch()) {
                $errors[] = 'Email is already registered by another user.';
            }

            if (empty($errors)) {
                $pdo->beginTransaction();
                try {
                    if (!empty($password)) {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email, password_hash = :hash, is_active = :status WHERE id = :id");
                        $stmt->execute(['name' => $name, 'email' => $email, 'hash' => $hash, 'status' => $status, 'id' => $targetUid]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email, is_active = :status WHERE id = :id");
                        $stmt->execute(['name' => $name, 'email' => $email, 'status' => $status, 'id' => $targetUid]);
                    }

                    // Update user role
                    $pdo->prepare("DELETE FROM user_roles WHERE user_id = :uid")->execute(['uid' => $targetUid]);
                    $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)")->execute(['uid' => $targetUid, 'rid' => $roleId]);

                    $pdo->commit();
                    logActivity($_SESSION['user_id'], 'admin_edit_user', "Updated user ID: $targetUid");
                    $success = 'User updated successfully!';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = 'Failed to update user: ' . $e->getMessage();
                }
            }
        }
        
        // 3. DELETE USER
        elseif ($action === 'delete') {
            $targetUid = (int)($_POST['user_id'] ?? 0);
            if ($targetUid === $_SESSION['user_id']) {
                $errors[] = 'You cannot delete your own admin account!';
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute(['id' => $targetUid]);
                logActivity($_SESSION['user_id'], 'admin_delete_user', "Deleted user ID: $targetUid");
                $success = 'User deleted successfully!';
            }
        }
    }
}

// Fetch Roles for forms
$rolesList = $pdo->query("SELECT * FROM roles ORDER BY name ASC")->fetchAll();

// Construct base query
$whereClauses = [];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(u.name LIKE :search OR u.email LIKE :search)";
    $params['search'] = "%$search%";
}
if ($roleFilter !== '') {
    $whereClauses[] = "r.name = :roleFilter";
    $params['roleFilter'] = $roleFilter;
}
if ($statusFilter !== '') {
    $whereClauses[] = "u.is_active = :statusFilter";
    $params['statusFilter'] = ($statusFilter === 'active' ? 1 : 0);
}

$whereSQL = '';
if (!empty($whereClauses)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
}

// Get total count for pagination
$countQuery = "
    SELECT COUNT(DISTINCT u.id) 
    FROM users u
    LEFT JOIN user_roles ur ON u.id = ur.user_id
    LEFT JOIN roles r ON ur.role_id = r.id
    $whereSQL
";
$stmtCount = $pdo->prepare($countQuery);
$stmtCount->execute($params);
$totalRows = (int)$stmtCount->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Fetch Paginated User List
$userQuery = "
    SELECT u.*, r.name AS role_name, r.id AS role_id
    FROM users u
    LEFT JOIN user_roles ur ON u.id = ur.user_id
    LEFT JOIN roles r ON ur.role_id = r.id
    $whereSQL
    GROUP BY u.id
    ORDER BY u.id DESC
    LIMIT $limit OFFSET $offset
";
$stmtUsers = $pdo->prepare($userQuery);
$stmtUsers->execute($params);
$users = $stmtUsers->fetchAll();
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
                <h2 class="text-success fw-bold"><i class="bi bi-people-fill me-2"></i>User Accounts Management</h2>
                <p class="text-muted">Create, modify, activate, or assign system roles to users</p>
            </div>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="bi bi-person-plus-fill me-1"></i> Add New User
            </button>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0">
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

        <!-- Search & Filter Controls -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 p-3">
            <form method="get" action="" class="row g-3">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control border-start-0" name="search" placeholder="Search by name or email..." value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="role">
                        <option value="">All Roles</option>
                        <?php foreach ($rolesList as $role): ?>
                            <option value="<?= e($role['name']) ?>" <?= $roleFilter === $role['name'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success w-100 rounded-pill"><i class="bi bi-funnel-fill me-1"></i>Filter</button>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-success">
                        <tr>
                            <th class="px-4 py-3">Photo</th>
                            <th class="py-3">Name / Email</th>
                            <th class="py-3">Role</th>
                            <th class="py-3">Status</th>
                            <th class="py-3">Registered</th>
                            <th class="py-3 text-end px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2"></i> No users found matching the filter criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="px-4">
                                        <?php if ($u['profile_photo']): ?>
                                            <img src="<?= BASE_URL . 'uploads/' . e($u['profile_photo']) ?>" class="rounded-circle border" style="width: 45px; height: 45px; object-fit: cover;" alt="Profile">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                                                <i class="bi bi-person-fill text-secondary"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= e($u['name']) ?></div>
                                        <div class="text-muted small"><?= e($u['email']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill"><i class="bi bi-shield-fill text-success me-1"></i><?= e($u['role_name'] ?: 'None') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($u['is_active']): ?>
                                            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td class="text-end px-4">
                                        <!-- Edit trigger button -->
                                        <button class="btn btn-outline-primary btn-sm rounded-pill me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editUserModal"
                                                onclick='loadUserData(<?= json_encode($u) ?>)'>
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <!-- Delete trigger button -->
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <button class="btn btn-outline-danger btn-sm rounded-pill" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteUserModal"
                                                    onclick="setDeleteUser(<?= $u['id'] ?>, '<?= e($u['name']) ?>')">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation" class="d-flex justify-content-center">
                <ul class="pagination pagination-success">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link rounded-pill px-3 me-1" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                            <a class="page-link rounded-circle px-3 mx-1" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link rounded-pill px-3 ms-1" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- CREATE USER MODAL -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="createUserModalLabel"><i class="bi bi-person-plus-fill me-2"></i>Create New User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label for="create_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="create_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="create_email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="create_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="create_phone" class="form-label">Phone Number (Optional)</label>
                        <input type="text" class="form-control" id="create_phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="create_nic" class="form-label">NIC (Optional)</label>
                        <input type="text" class="form-control" id="create_nic" name="nic">
                    </div>
                    <div class="mb-3">
                        <label for="create_role" class="form-label">System Role</label>
                        <select class="form-select" id="create_role" name="role_id" required>
                            <option value="">Select Role</option>
                            <?php foreach ($rolesList as $role): ?>
                                <option value="<?= $role['id'] ?>"><?= e($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="create_password" class="form-label">Temporary Password</label>
                        <input type="password" class="form-control" id="create_password" name="password" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="editUserModalLabel"><i class="bi bi-pencil-fill me-2"></i>Modify User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" id="edit_user_id" name="user_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_role" class="form-label">System Role</label>
                        <select class="form-select" id="edit_role" name="role_id" required>
                            <?php foreach ($rolesList as $role): ?>
                                <option value="<?= $role['id'] ?>"><?= e($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Account Status</label>
                        <select class="form-select" id="edit_status" name="is_active" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive / Suspended</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Change Password (Leave blank to keep current)</label>
                        <input type="password" class="form-control" id="edit_password" name="password" minlength="6">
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

<!-- DELETE USER CONFIRM MODAL -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="deleteUserModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Delete Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" id="delete_user_id" name="user_id">
                    <p>Are you sure you want to permanently delete the account for <strong id="delete_user_name" class="text-danger"></strong>?</p>
                    <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>This action cannot be undone and will delete all user assignments.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold">Delete Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadUserData(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_name').value = user.name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role_id;
    document.getElementById('edit_status').value = user.is_active;
}

function setDeleteUser(id, name) {
    document.getElementById('delete_user_id').value = id;
    document.getElementById('delete_user_name').textContent = name;
}
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
