<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Dashboard Home';
$stats = [
    'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'complaints' => (int)$pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Pending'")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Completed'")->fetchColumn(),
];
?>
<div class="p-4">
    <h2 class="text-success fw-bold mb-3">Admin Overview</h2>
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Users</div><div class="display-6 fw-bold text-success"><?= $stats['users'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Complaints</div><div class="display-6 fw-bold text-success"><?= $stats['complaints'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Pending</div><div class="display-6 fw-bold text-success"><?= $stats['pending'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Completed</div><div class="display-6 fw-bold text-success"><?= $stats['completed'] ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold text-success">Split Scroll Layout</h5>
            <p class="mb-0 text-muted">
                The left menu scrolls independently, and this frame scrolls separately. Use the menu to load admin pages inside the iframe.
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
