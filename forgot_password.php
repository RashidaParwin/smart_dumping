<?php
// forgot_password.php
// Password recovery and verification code simulation

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Forgot Password';
$errors = [];
$simulatedAlert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $errors[] = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate simulated 6 digit verification code
                $code = rand(100000, 999999);
                $_SESSION['recovery_code'] = $code;
                $_SESSION['recovery_email'] = $email;
                $_SESSION['recovery_expiry'] = time() + (10 * 60); // 10 minutes validity
                
                // Show simulated code
                $simulatedAlert = "<strong>[Simulation Mode]</strong> An email has been sent to <strong>" . htmlspecialchars($email) . "</strong> with a password reset code.<br>Your verification code is: <strong class='fs-4 text-danger'>" . $code . "</strong>";
            } else {
                // Standard security practice is to show success even if the email doesn't exist,
                // but for a university project, letting the user know if the account is missing is helpful.
                $errors[] = 'This email address is not registered in our system.';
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
                    <div class="display-6 text-success fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Reset Password</div>
                    <p class="text-muted mt-2">Enter your email address to receive a recovery code</p>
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

                <?php if ($simulatedAlert): ?>
                    <div class="alert alert-info border-0 rounded-3 text-center mb-4">
                        <?= $simulatedAlert ?>
                        <div class="mt-3">
                            <a href="reset_password.php" class="btn btn-success btn-sm rounded-pill px-4 fw-bold">Proceed to Reset Page</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$simulatedAlert): ?>
                    <form method="post" action="">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <div class="form-floating mb-4">
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            <label for="email">Email Address</label>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill py-2 shadow-sm fw-bold">Send Recovery Code</button>
                    </form>
                <?php endif; ?>

                <div class="mt-4 text-center text-muted small">
                    Remember your credentials? <a href="login.php" class="text-success fw-semibold">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
