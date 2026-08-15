<?php
// reset_password.php
// Reset password processing

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Reset Password';
$errors = [];
$success = '';

// Check if recovery session is active
if (empty($_SESSION['recovery_code']) || empty($_SESSION['recovery_email'])) {
    redirect(BASE_URL . 'forgot_password.php', 'Please request a recovery code first.', 'warning');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $submittedCode = trim($_POST['code'] ?? '');
        $newPassword = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($submittedCode) || empty($newPassword) || empty($confirmPassword)) {
            $errors[] = 'All fields are required.';
        } else {
            // Verify code and expiry
            if ((int)$submittedCode !== (int)$_SESSION['recovery_code']) {
                $errors[] = 'Invalid verification code.';
            } elseif (time() > $_SESSION['recovery_expiry']) {
                $errors[] = 'Verification code has expired. Please request a new one.';
            }

            // Verify password strength
            if (strlen($newPassword) < 6) {
                $errors[] = 'Password must be at least 6 characters.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Passwords do not match.';
            }

            if (empty($errors)) {
                // Update password in database
                $email = $_SESSION['recovery_email'];
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                
                $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE email = :email");
                $stmt->execute(['hash' => $hash, 'email' => $email]);
                
                // Get user ID for activity logging
                $stmtId = $pdo->prepare("SELECT id FROM users WHERE email = :email");
                $stmtId->execute(['email' => $email]);
                $uid = $stmtId->fetchColumn();

                if ($uid) {
                    logActivity($uid, 'reset_password', 'Updated password using recovery code');
                }

                // Clear recovery session variables
                unset($_SESSION['recovery_code']);
                unset($_SESSION['recovery_email']);
                unset($_SESSION['recovery_expiry']);

                redirect(BASE_URL . 'login.php', 'Your password has been reset successfully! Please log in.', 'success');
            }
        }
    }
}
?>

<div class="row justify-content-center my-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg rounded-3">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <div class="display-6 text-success fw-bold"><i class="bi bi-shield-check-fill me-2"></i>New Password</div>
                    <p class="text-muted mt-2">Enter the verification code and set your new password</p>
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

                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <!-- Code -->
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control text-center fs-5 fw-bold text-success" id="code" name="code" placeholder="123456" required autocomplete="off">
                        <label for="code">Verification Code</label>
                    </div>

                    <!-- Password -->
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" placeholder="New Password" required>
                        <label for="password">New Password</label>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm New Password" required>
                        <label for="confirm_password">Confirm New Password</label>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill py-2 shadow-sm fw-bold">Reset Password</button>
                </form>

                <div class="mt-4 text-center text-muted small">
                    Need a new code? <a href="forgot_password.php" class="text-success fw-semibold">Request code again</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
