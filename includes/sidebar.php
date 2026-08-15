<?php
// includes/sidebar.php
// Dynamic sidebar navigation based on user role

require_once __DIR__ . '/auth.php';
$role = getUserRole();
$currentScript = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
    <div class="card-header bg-success text-white py-3 border-0">
        <h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock-fill me-2"></i><?= $lang['nav_dashboard'] ?></h6>
    </div>
    <div class="list-group list-group-flush">
        <!-- Citizen Links -->
        <?php if ($role === 'Citizen'): ?>
            <a href="<?= BASE_URL ?>citizen/dashboard.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'dashboard.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-grid-fill me-2"></i><?= $lang['nav_dashboard'] ?>
            </a>
            <a href="<?= BASE_URL ?>citizen/submit_complaint.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'submit_complaint.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-plus-circle-fill me-2"></i><?= $lang['nav_submit_complaint'] ?>
            </a>
            <a href="<?= BASE_URL ?>citizen/my_complaints.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'my_complaints.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-card-list me-2"></i><?= $lang['nav_my_complaints'] ?>
            </a>
        <?php endif; ?>

        <!-- Environmental Officer Links -->
        <?php if ($role === 'Environmental Officer'): ?>
            <a href="<?= BASE_URL ?>officer_dashboard.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'officer_dashboard.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-grid-fill me-2"></i><?= $lang['nav_dashboard'] ?>
            </a>
            <a href="<?= BASE_URL ?>officer_verify_complaints.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'officer_verify_complaints.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-patch-check-fill me-2"></i>Verify Complaints
            </a>
            <a href="<?= BASE_URL ?>officer_assign_tasks.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'officer_assign_tasks.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-people-fill me-2"></i>Assign Cleanup Tasks
            </a>
            <a href="<?= BASE_URL ?>officer_reports.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'officer_reports.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Environmental Reports
            </a>
        <?php endif; ?>

        <!-- Super Administrator Links -->
        <?php if ($role === 'Super Administrator'): ?>
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'dashboard.php' && strpos($_SERVER['REQUEST_URI'], 'admin') !== false ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-speedometer2 me-2"></i>System Overview
            </a>
            <a href="<?= BASE_URL ?>admin/users/index.php" class="list-group-item list-group-item-action py-3 <?= strpos($_SERVER['REQUEST_URI'], 'users') !== false ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-people-fill me-2"></i>User Management
            </a>
            <a href="<?= BASE_URL ?>admin/roles/index.php" class="list-group-item list-group-item-action py-3 <?= strpos($_SERVER['REQUEST_URI'], 'roles') !== false ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-shield-lock-fill me-2"></i>Role Definitions
            </a>
            <a href="<?= BASE_URL ?>admin/teams/index.php" class="list-group-item list-group-item-action py-3 <?= strpos($_SERVER['REQUEST_URI'], 'teams') !== false ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-truck me-2"></i>Cleanup Teams
            </a>
            <a href="<?= BASE_URL ?>admin_team_members.php" class="list-group-item list-group-item-action py-3 <?= basename($_SERVER['SCRIPT_NAME']) === 'admin_team_members.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-people me-2"></i>Team Members
            </a>
            <a href="<?= BASE_URL ?>admin_announcements.php" class="list-group-item list-group-item-action py-3 <?= basename($_SERVER['SCRIPT_NAME']) === 'admin_announcements.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-megaphone-fill me-2"></i>Announcements
            </a>
            <a href="<?= BASE_URL ?>admin_settings.php" class="list-group-item list-group-item-action py-3 <?= basename($_SERVER['SCRIPT_NAME']) === 'admin_settings.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-sliders me-2"></i>System Settings
            </a>
            <a href="<?= BASE_URL ?>admin_logs.php" class="list-group-item list-group-item-action py-3 <?= basename($_SERVER['SCRIPT_NAME']) === 'admin_logs.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-journal-text me-2"></i>Activity Logs
            </a>
            <a href="<?= BASE_URL ?>admin_reports.php" class="list-group-item list-group-item-action py-3 <?= basename($_SERVER['SCRIPT_NAME']) === 'admin_reports.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Generate Reports
            </a>
        <?php endif; ?>

        <!-- Team Leader & Member Links -->
        <?php if ($role === 'Cleanup Team Leader' || $role === 'Cleanup Team Member'): ?>
            <a href="<?= BASE_URL ?>team_dashboard.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'team_dashboard.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-grid-fill me-2"></i><?= $lang['nav_dashboard'] ?>
            </a>
            <a href="<?= BASE_URL ?>team_tasks.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'team_tasks.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-list-task me-2"></i>Assigned Tasks
            </a>
            <a href="<?= BASE_URL ?>team_progress.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'team_progress.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-graph-up me-2"></i>Update Progress
            </a>
            <a href="<?= BASE_URL ?>team_completed.php" class="list-group-item list-group-item-action py-3 <?= $currentScript === 'team_completed.php' ? 'active bg-success border-success text-white' : '' ?>">
                <i class="bi bi-archive-fill me-2"></i>Cleanup Archive
            </a>
        <?php endif; ?>
    </div>
</div>
