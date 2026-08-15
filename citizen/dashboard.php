<?php
// citizen/dashboard.php
// Citizen Overview Dashboard

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login & role check
requireLogin();
if (!hasRole('Citizen')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Citizen role required.', 'danger');
}

$pageTitle = 'Citizen Dashboard';
$citizenId = $_SESSION['user_id'];

// Get statistics
$stats = [
    'total' => 0,
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0
];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = :uid");
$stmt->execute(['uid' => $citizenId]);
$stats['total'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = :uid AND status = 'Pending'");
$stmt->execute(['uid' => $citizenId]);
$stats['pending'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = :uid AND status IN ('Verified', 'Assigned', 'In Progress')");
$stmt->execute(['uid' => $citizenId]);
$stats['in_progress'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = :uid AND status = 'Completed'");
$stmt->execute(['uid' => $citizenId]);
$stats['completed'] = (int)$stmt->fetchColumn();

// Fetch recent 5 complaints
$stmtCmp = $pdo->prepare("
    SELECT c.*, wc.name AS category_name
    FROM complaints c
    LEFT JOIN waste_categories wc ON c.waste_category_id = wc.id
    WHERE c.user_id = :uid
    ORDER BY c.id DESC
    LIMIT 5
");
$stmtCmp->execute(['uid' => $citizenId]);
$recentComplaints = $stmtCmp->fetchAll();

// Fetch announcements
$stmtAnn = $pdo->query("SELECT * FROM announcements WHERE publish_date <= CURDATE() AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY id DESC LIMIT 2");
$announcements = $stmtAnn->fetchAll();
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    </div>
    
    <!-- Main Content -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-success fw-bold"><?= $lang['welcome_back'] ?>, <?= e($_SESSION['user_name']) ?>!</h2>
                <p class="text-muted">Thank you for helping keep Sri Lanka clean and green.</p>
            </div>
            <a href="<?= BASE_URL ?>citizen/submit_complaint.php" class="btn btn-success btn-lg rounded-pill px-4 shadow-sm fw-bold">
                <i class="bi bi-plus-circle me-1"></i> <?= $lang['nav_submit_complaint'] ?>
            </a>
        </div>

        <!-- Announcements Banner -->
        <?php if (!empty($announcements)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <?php foreach ($announcements as $ann): ?>
                        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-start mb-2" role="alert">
                            <i class="bi bi-megaphone-fill text-success fs-4 me-3 mt-1"></i>
                            <div>
                                <h6 class="fw-bold mb-1 text-success"><?= e($ann['title']) ?></h6>
                                <p class="mb-0 small text-dark"><?= e($ann['description']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white text-center">
                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="bi bi-file-earmark-text-fill text-success fs-4"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-0"><?= $stats['total'] ?></h2>
                    <span class="text-muted small fw-semibold"><?= $lang['total_complaints'] ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white text-center">
                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="bi bi-clock-history text-secondary fs-4"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-0"><?= $stats['pending'] ?></h2>
                    <span class="text-muted small fw-semibold"><?= $lang['pending_complaints'] ?></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white text-center">
                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="bi bi-gear-fill text-primary fs-4"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-0"><?= $stats['in_progress'] ?></h2>
                    <span class="text-muted small fw-semibold">In Progress</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white text-center">
                    <div class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                        <i class="bi bi-check-circle-fill text-success fs-4"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-0"><?= $stats['completed'] ?></h2>
                    <span class="text-muted small fw-semibold"><?= $lang['completed_complaints'] ?></span>
                </div>
            </div>
        </div>

        <!-- Recent Complaints Section -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-success"><i class="bi bi-card-list me-2"></i>My Recent Reports</h5>
                <a href="<?= BASE_URL ?>citizen/my_complaints.php" class="btn btn-outline-success btn-sm rounded-pill px-3">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3"><?= $lang['lbl_complaint_no'] ?></th>
                            <th class="py-3">Title</th>
                            <th class="py-3">Waste Category</th>
                            <th class="py-3">Date Reported</th>
                            <th class="py-3">Priority</th>
                            <th class="py-3">Status</th>
                            <th class="py-3 text-end px-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentComplaints)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-folder-x fs-1 d-block mb-2"></i> You have not reported any dumping spots yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentComplaints as $c): ?>
                                <tr>
                                    <td class="px-4 fw-bold text-success">#<?= e($c['complaint_number']) ?></td>
                                    <td>
                                        <div class="text-dark fw-semibold"><?= e($c['title']) ?></div>
                                        <div class="text-muted small"><i class="bi bi-geo-alt-fill me-1"></i><?= e($c['address']) ?></div>
                                    </td>
                                    <td><?= e($c['category_name']) ?></td>
                                    <td class="small text-muted"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                    <td>
                                        <span class="badge <?= getPriorityBadgeClass($c['priority']) ?> px-2 py-1 rounded-pill small">
                                            <?= e($c['priority']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= getStatusBadgeClass($c['status']) ?> px-3 py-2 rounded-pill small">
                                            <?= e($lang['status_' . strtolower(str_replace(' ', '_', $c['status']))] ?? $c['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end px-4">
                                        <a href="<?= BASE_URL ?>citizen/my_complaints.php?id=<?= $c['id'] ?>" class="btn btn-outline-success btn-sm rounded-pill">
                                            <i class="bi bi-eye-fill"></i> Track
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
