<?php
// includes/auth.php
// Core authentication helpers used across the application

require_once __DIR__ . '/../config/db.php';

/**
 * Check if a user is currently logged in.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/**
 * Retrieve the primary role of the logged‑in user.
 * Returns null if not logged in.
 */
function getUserRole(): ?string {
    if (!isLoggedIn()) {
        return null;
    }
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT r.name FROM roles r " .
        "JOIN user_roles ur ON r.id = ur.role_id " .
        "WHERE ur.user_id = :uid LIMIT 1"
    );
    $stmt->execute(['uid' => $_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    return $role ?: null;
}

/**
 * Retrieve all roles of the logged‑in user as an array.
 */
function getUserRoles(): array {
    if (!isLoggedIn()) {
        return [];
    }
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT r.name FROM roles r " .
        "JOIN user_roles ur ON r.id = ur.role_id " .
        "WHERE ur.user_id = :uid"
    );
    $stmt->execute(['uid' => $_SESSION['user_id']]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Enforce that a page can only be accessed by logged in users.
 * If the user is not logged in, they are redirected to login.php.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

/**
 * Check whether the current user possesses a given role.
 */
function hasRole(string $roleName): bool {
    $roles = getUserRoles();
    return in_array($roleName, $roles, true);
}

/**
 * Log a user activity to the activity_logs table.
 */
function logActivity(int $userId, string $action, string $details = ''): void {
    global $pdo;
    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs (user_id, action, ip_address) VALUES (:uid, :act, :ip)"
    );
    $stmt->execute([
        'uid' => $userId,
        'act' => $action,
        'ip'  => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ]);
}
?>
