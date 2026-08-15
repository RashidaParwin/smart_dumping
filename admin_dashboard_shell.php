<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Admin Dashboard';
?>
<style>
    html, body { height: 100%; }
    body { overflow: hidden; }
    .admin-shell {
        height: calc(100vh - 72px);
        display: flex;
        gap: 1rem;
        overflow: hidden;
        padding: 1rem;
    }
    .admin-sidebar-pane {
        width: 290px;
        min-width: 290px;
        overflow-y: auto;
    }
    .admin-content-pane {
        flex: 1;
        overflow: hidden;
        min-width: 0;
    }
    .admin-content-pane iframe {
        width: 100%;
        height: 100%;
        border: 0;
        border-radius: 1rem;
        background: #fff;
    }
</style>

<div class="admin-shell">
    <aside class="admin-sidebar-pane">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-success text-white fw-bold rounded-top-4">Admin Menu</div>
            <div class="list-group list-group-flush">
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_dashboard_home.php">Dashboard Home</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin/users/index.php">User Management</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin/roles/index.php">Role Definitions</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin/teams/index.php">Cleanup Teams</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_team_members.php">Team Members</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_announcements.php">Announcements</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_settings.php">System Settings</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_logs.php">Activity Logs</a>
                <a class="list-group-item list-group-item-action" target="adminFrame" href="<?= BASE_URL ?>admin_reports.php">Reports</a>
            </div>
        </div>
    </aside>

    <main class="admin-content-pane">
        <iframe name="adminFrame" src="<?= BASE_URL ?>admin_dashboard_home.php"></iframe>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
