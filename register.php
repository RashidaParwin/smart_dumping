<?php
// register.php
// Citizen registration and Profile Editing page

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$isEditMode = isset($_GET['edit']) && isLoggedIn();
$pageTitle = $isEditMode ? 'Edit Profile' : 'Register Citizen';

$errors = [];
$success = '';

// If in edit mode, fetch existing user data
$userId = $_SESSION['user_id'] ?? null;
$userData = [];
if ($isEditMode && $userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $userData = $stmt->fetch();
    if (!$userData) {
        redirect(BASE_URL . 'index.php', 'User not found.', 'danger');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $nic = trim($_POST['nic'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Field Validation
        if (empty($name)) $errors[] = 'Full name is required.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        
        // Sri Lanka Phone Number format check
        if (!empty($phone) && !preg_match('/^(?:\+94|0)[1-9][0-9]{8}$/', $phone)) {
            $errors[] = 'Invalid phone number format. Use 0771234567 or +94771234567.';
        }
        
        // Sri Lanka NIC format check (9 digits + V/X or 12 digits)
        if (!empty($nic) && !preg_match('/^(?:[0-9]{9}[vVxX]|[0-9]{12})$/', $nic)) {
            $errors[] = 'Invalid Sri Lankan NIC number format.';
        }

        // Email Duplicate check
        if (empty($errors)) {
            if ($isEditMode) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
                $stmt->execute(['email' => $email, 'id' => $userId]);
            } else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $stmt->execute(['email' => $email]);
            }
            if ($stmt->fetch()) {
                $errors[] = 'This email address is already registered.';
            }
        }

        // Password Validation
        if (!$isEditMode) {
            if (empty($password)) {
                $errors[] = 'Password is required.';
            } elseif (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters.';
            }
            if ($password !== $confirmPassword) {
                $errors[] = 'Passwords do not match.';
            }
        } else {
            // Password change is optional during profile edit
           C
                }
            }
        }

        // Handle Profile Photo Upload
        $profilePhotoPath = $userData['profile_photo'] ?? null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $photo = $_FILES['profile_photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB
            
            if ($photo['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Error uploading photo.';
            } elseif ($photo['size'] > $maxSize) {
                $errors[] = 'Photo size must be less than 2MB.';
            } elseif (!in_array($photo['type'], $allowedTypes, true)) {
                $errors[] = 'Invalid photo format. Only JPG, PNG, and WEBP allowed.';
            } else {
                // Ensure upload folder exists
                $uploadDir = UPLOAD_DIR . 'profiles/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $ext = pathinfo($photo['name'], PATHINFO_EXTENSION);
                $fileName = 'profile_' . uniqid() . '.' . $ext;
                $dest = $uploadDir . $fileName;
                
                if (move_uploaded_file($photo['tmp_name'], $dest)) {
                    // Delete old photo if exists
                    if ($profilePhotoPath && file_exists(UPLOAD_DIR . $profilePhotoPath)) {
                        @unlink(UPLOAD_DIR . $profilePhotoPath);
                    }
                    $profilePhotoPath = 'profiles/' . $fileName;
                } else {
                    $errors[] = 'Failed to save profile photo.';
                }
            }
        }

        // Save Data
        if (empty($errors)) {
            if ($isEditMode) {
                // Update profile
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email, profile_photo = :photo, password_hash = :hash WHERE id = :id");
                    $params = ['name' => $name, 'email' => $email, 'photo' => $profilePhotoPath, 'hash' => $hash, 'id' => $userId];
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email, profile_photo = :photo WHERE id = :id");
                    $params = ['name' => $name, 'email' => $email, 'photo' => $profilePhotoPath, 'id' => $userId];
                }
                $stmt->execute($params);
                
                // Update local session data
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                // Save team_member NIC/Phone/Address if user is team leader or member
                $role = getUserRole();
                if ($role === 'Cleanup Team Member' || $role === 'Cleanup Team Leader') {
                    $stmtTeamMember = $pdo->prepare("UPDATE team_members SET nic = :nic, contact_number = :phone WHERE user_id = :uid");
                    $stmtTeamMember->execute(['nic' => $nic, 'phone' => $phone, 'uid' => $userId]);
                }

                logActivity($userId, 'edit_profile', 'Updated profile details');
                $success = 'Profile updated successfully!';
                
                // Reload profile data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->execute(['id' => $userId]);
                $userData = $stmt->fetch();
            } else {
                // Register new Citizen
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, profile_photo, is_active) VALUES (:name, :email, :hash, :photo, 1)");
                    $stmt->execute([
                        'name' => $name,
                        'email' => $email,
                        'hash' => $hash,
                        'photo' => $profilePhotoPath
                    ]);
                    $newUid = $pdo->lastInsertId();

                    // Get citizen role ID
                    $stmtRole = $pdo->prepare("SELECT id FROM roles WHERE name = 'Citizen'");
                    $stmtRole->execute();
                    $roleId = $stmtRole->fetchColumn();

                    // Assign role
                    $stmtUR = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
                    $stmtUR->execute(['uid' => $newUid, 'rid' => $roleId]);

                    $pdo->commit();
                    logActivity($newUid, 'register', 'Registered a new citizen account');
                    
                    // Auto login and redirect
                    $_SESSION['user_id'] = $newUid;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['roles'] = ['Citizen'];
                    
                    redirect(BASE_URL . 'citizen/dashboard.php', 'Account created successfully! Welcome to Waste Watch.', 'success');
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $errors[] = 'Failed to register account: ' . $ex->getMessage();
                }
            }
        }
    }
}
?>

<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-lg rounded-3">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <div class="display-6 text-success fw-bold"><i class="bi bi-person-bounding-box me-2"></i><?= $pageTitle ?></div>
                    <p class="text-muted mt-2">Manage your account information and credentials</p>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 rounded-3">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success border-0 rounded-3 text-center small fw-semibold">
                        <i class="bi bi-check-circle-fill me-2"></i><?= $success ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <!-- Profile Photo Preview -->
                    <div class="text-center mb-4">
                        <?php if ($isEditMode && $userData['profile_photo']): ?>
                            <img src="<?= BASE_URL . 'uploads/' . e($userData['profile_photo']) ?>" class="rounded-circle shadow-sm border" style="width: 100px; height: 100px; object-fit: cover;" alt="Avatar">
                        <?php else: ?>
                            <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 100px; height: 100px;">
                                <i class="bi bi-person-fill text-secondary fs-1"></i>
                            </div>
                        <?php endif; ?>
                        <div class="mt-2">
                            <label for="profile_photo" class="form-label btn btn-outline-success btn-sm rounded-pill px-3 py-1">
                                <i class="bi bi-upload me-1"></i> Upload Photo
                            </label>
                            <input type="file" id="profile_photo" name="profile_photo" class="d-none" accept="image/*">
                        </div>
                    </div>

                    <!-- Full Name -->
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="name" name="name" placeholder="John Doe" required value="<?= htmlspecialchars($_POST['name'] ?? $userData['name'] ?? '') ?>">
                        <label for="name">Full Name</label>
                    </div>

                    <!-- Email Address -->
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? $userData['email'] ?? '') ?>">
                        <label for="email">Email Address</label>
                    </div>

                    <!-- Phone Number (Optional for Citizen, but recommended) -->
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="phone" name="phone" placeholder="0771234567" value="<?= htmlspecialchars($_POST['phone'] ?? $userData['phone'] ?? '') ?>">
                        <label for="phone">Phone Number</label>
                    </div>

                    <!-- NIC (Optional for Citizen, required for teams) -->
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="nic" name="nic" placeholder="941234567V" value="<?= htmlspecialchars($_POST['nic'] ?? $userData['nic'] ?? '') ?>">
                        <label for="nic">National Identity Card (NIC)</label>
                    </div>

                    <!-- Password Fields -->
                    <hr class="my-4 text-muted">
                    <div class="text-muted small mb-3">
                        <?= $isEditMode ? 'Leave password blank if you do not wish to change it.' : 'Please choose a strong password.' ?>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" <?= !$isEditMode ? 'required' : '' ?>>
                        <label for="password"><?= $isEditMode ? 'New Password' : 'Password' ?></label>
                    </div>

                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" <?= !$isEditMode ? 'required' : '' ?>>
                        <label for="confirm_password"><?= $isEditMode ? 'Confirm New Password' : 'Confirm Password' ?></label>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill py-2 shadow-sm fw-bold">
                        <?= $isEditMode ? 'Save Profile Changes' : 'Register & Create Account' ?>
                    </button>
                </form>

                <?php if (!$isEditMode): ?>
                    <div class="mt-4 text-center text-muted small">
                        Already have an account? <a href="login.php" class="text-success fw-semibold">Log In here</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
