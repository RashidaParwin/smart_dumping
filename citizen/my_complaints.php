<?php
// citizen/my_complaints.php
// Citizen complaints list and tracking, before/after photos, progress timeline, and QR Code

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login and role check
requireLogin();
if (!hasRole('Citizen')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Citizen role required.', 'danger');
}

$pageTitle = 'Track Complaints';
$citizenId = $_SESSION['user_id'];
$viewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $deleteId = (int)($_POST['delete_id'] ?? 0);
    if ($deleteId > 0) {
        $stmtDelete = $pdo->prepare("SELECT id FROM complaints WHERE id = :id AND user_id = :uid AND status = 'Pending'");
        $stmtDelete->execute(['id' => $deleteId, 'uid' => $citizenId]);
        if ($stmtDelete->fetch()) {
            $pdo->prepare("DELETE FROM complaints WHERE id = :id AND user_id = :uid")->execute(['id' => $deleteId, 'uid' => $citizenId]);
            redirect(BASE_URL . 'citizen/my_complaints.php', 'Complaint deleted.', 'success');
        }
    }
}

// Detailed view of a single complaint
if ($viewId > 0) {
    // Fetch specific complaint details
    $stmt = $pdo->prepare("
        SELECT c.*, wc.name AS category_name, f.rating, f.comment
        FROM complaints c
        LEFT JOIN waste_categories wc ON c.waste_category_id = wc.id
        LEFT JOIN feedback f ON c.id = f.complaint_id AND f.user_id = :uid
        WHERE c.id = :id AND c.user_id = :uid
    ");
    $stmt->execute(['id' => $viewId, 'uid' => $citizenId]);
    $complaint = $stmt->fetch();

    if (!$complaint) {
        redirect(BASE_URL . 'citizen/my_complaints.php', 'Complaint not found or unauthorized access.', 'danger');
    }

    // Fetch images before cleanup
    $stmtImgBefore = $pdo->prepare("SELECT * FROM complaint_images WHERE complaint_id = :cid");
    $stmtImgBefore->execute(['cid' => $viewId]);
    $imagesBefore = $stmtImgBefore->fetchAll();

    // Fetch cleanup tasks details & after images
    $stmtTask = $pdo->prepare("
        SELECT t.id AS task_id, t.status AS task_status, t.due_date, ct.name AS team_name 
        FROM tasks t
        LEFT JOIN cleanup_teams ct ON t.team_id = ct.id
        WHERE t.complaint_id = :cid
    ");
    $stmtTask->execute(['cid' => $viewId]);
    $task = $stmtTask->fetch();

    $progressPercent = 0;
    $progressNote = 'Dumping spot reported, pending verification.';
    $imagesAfter = [];

    if ($task) {
        // Fetch progress details
        $stmtProg = $pdo->prepare("SELECT * FROM task_progress WHERE task_id = :tid ORDER BY id DESC LIMIT 1");
        $stmtProg->execute(['tid' => $task['task_id']]);
        $progRow = $stmtProg->fetch();
        if ($progRow) {
            $progressPercent = (int)$progRow['progress_percent'];
            $progressNote = $progRow['progress_note'];
        } else {
            // Task assigned but progress not updated yet
            $progressPercent = 10;
            $progressNote = 'Cleanup task assigned to team: ' . $task['team_name'];
        }

        // Fetch task completion images
        $stmtImgAfter = $pdo->prepare("SELECT * FROM task_images WHERE task_id = :tid");
        $stmtImgAfter->execute(['tid' => $task['task_id']]);
        $imagesAfter = $stmtImgAfter->fetchAll();
    } else {
        if ($complaint['status'] === 'Verified') {
            $progressPercent = 20;
            $progressNote = 'Complaint verified by Officer. Pending task assignment.';
        } elseif ($complaint['status'] === 'Rejected') {
            $progressPercent = 100;
            $progressNote = 'Complaint rejected. Remarks: Spot does not violate dumping regulations.';
        }
    }
    
    // Complete calculation if status is completed
    if ($complaint['status'] === 'Completed') {
        $progressPercent = 100;
    }
} else {
    // List view
    $statusFilter = trim($_GET['status'] ?? '');
    
    $whereClauses = ["user_id = :uid"];
    $params = ['uid' => $citizenId];

    if ($statusFilter !== '') {
        $whereClauses[] = "status = :status";
        $params['status'] = $statusFilter;
    }

    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
    $stmtList = $pdo->prepare("
        SELECT c.*, wc.name AS category_name
        FROM complaints c
        LEFT JOIN waste_categories wc ON c.waste_category_id = wc.id
        $whereSQL
        ORDER BY c.id DESC
    ");
    $stmtList->execute($params);
    $complaints = $stmtList->fetchAll();
}
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    </div>
    
    <!-- Main Content -->
    <div class="col-lg-9">
        <?php if ($viewId > 0): ?>
            <!-- SINGLE COMPLAINT DETAIL VIEW -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="text-success fw-bold"><i class="bi bi-geo-alt-fill me-2"></i>Track Spot #<?= e($complaint['complaint_number']) ?></h2>
                    <p class="text-muted">Live progression timeline and before/after verification logs</p>
                </div>
                <a href="<?= BASE_URL ?>citizen/my_complaints.php" class="btn btn-outline-success rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Back to List
                </a>
            </div>

            <div class="row g-4">
                <!-- Left: Progress Timeline and Details -->
                <div class="col-lg-8">
                    <!-- Progress Level Bar -->
                    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4 bg-white">
                        <h5 class="fw-bold text-success mb-3">Cleanup Progression: <?= $progressPercent ?>%</h5>
                        <div class="progress mb-3" style="height: 15px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: <?= $progressPercent ?>%;" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <p class="mb-0 text-muted small"><i class="bi bi-info-circle me-1"></i><strong>Latest Update:</strong> <?= e($progressNote) ?></p>
                    </div>

                    <!-- Side-by-Side Photo Comparison -->
                    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4 bg-white">
                        <h5 class="fw-bold text-success mb-3"><i class="bi bi-images me-2"></i>Before vs After Cleanup Comparison</h5>
                        
                        <div class="row g-3">
                            <div class="col-md-6 text-center">
                                <h6 class="fw-bold text-danger mb-2">Before Cleanup</h6>
                                <div class="border rounded-3 p-2 bg-light d-flex align-items-center justify-content-center" style="height: 200px; overflow:hidden;">
                                    <?php if (!empty($imagesBefore)): ?>
                                        <img src="<?= BASE_URL . 'uploads/' . e($imagesBefore[0]['image_path']) ?>" class="img-fluid rounded-3" style="max-height:100%; object-fit:cover;" alt="Before">
                                    <?php else: ?>
                                        <span class="text-muted">No Image</span>
                                    <?php 
                                    endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6 text-center">
                                <h6 class="fw-bold text-success mb-2">After Cleanup</h6>
                                <div class="border rounded-3 p-2 bg-light d-flex align-items-center justify-content-center" style="height: 200px; overflow:hidden;">
                                    <?php if ($complaint['status'] === 'Completed' && !empty($imagesAfter)): ?>
                                        <img src="<?= BASE_URL . 'uploads/' . e($imagesAfter[0]['image_path']) ?>" class="img-fluid rounded-3" style="max-height:100%; object-fit:cover;" alt="After">
                                    <?php else: ?>
                                        <div class="text-muted d-flex flex-column align-items-center">
                                            <i class="bi bi-hourglass-split fs-2 text-warning mb-2"></i>
                                            <span>Pending cleanup completion</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                        <h5 class="fw-bold text-success mb-3"><i class="bi bi-file-text me-2"></i>Report Details</h5>
                        <table class="table table-borderless align-middle">
                            <tr>
                                <th class="w-25 text-muted">Title</th>
                                <td><?= e($complaint['title']) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Waste Type</th>
                                <td><span class="badge bg-light text-success border px-2 py-1"><?= e($complaint['category_name']) ?></span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Priority</th>
                                <td><span class="badge <?= getPriorityBadgeClass($complaint['priority']) ?> px-2 py-1 rounded-pill"><?= e($complaint['priority']) ?></span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Address</th>
                                <td><?= e($complaint['address']) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">GPS Coordinates</th>
                                <td class="small font-monospace"><?= $complaint['latitude'] ?>, <?= $complaint['longitude'] ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Report Description</th>
                                <td><?= nl2br(e($complaint['description'])) ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Right: Map, QR code, and Feedback -->
                <div class="col-lg-4">
                    <!-- Map Preview -->
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-4">
                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-map-fill me-2"></i>Dumping Spot Location</h6>
                        <div id="trackMap" class="rounded-3 border" style="height: 180px;"></div>
                    </div>

                    <!-- QR Code -->
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white text-center mb-4">
                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-qr-code me-2"></i>Scan to Track Mobile</h6>
                        <div class="d-flex justify-content-center py-2">
                            <div id="qrcode"></div>
                        </div>
                        <div class="text-muted small mt-2">Scan code on your smartphone to view real-time progression.</div>
                    </div>

                    <!-- Feedback (Only if completed) -->
                    <?php if ($complaint['status'] === 'Completed'): ?>
                        <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                            <h5 class="fw-bold text-success mb-3"><i class="bi bi-star-fill me-2"></i>Citizen Feedback</h5>
                            
                            <?php if ($complaint['rating']): ?>
                                <div class="text-center mb-2">
                                    <div class="text-warning fs-3 mb-1">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi <?= $i <= $complaint['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-dark fw-semibold mb-0">You rated: <?= $complaint['rating'] ?> Stars</p>
                                </div>
                                <p class="text-muted small border-top pt-2 mt-2"><strong>Comment:</strong> <?= nl2br(e($complaint['comment'])) ?></p>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_URL ?>citizen/feedback.php">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="complaint_id" value="<?= $complaint['id'] ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Rate Cleanup Quality</label>
                                        <select class="form-select" name="rating" required>
                                            <option value="">Choose Stars</option>
                                            <option value="5">5 - Excellent Cleanup</option>
                                            <option value="4">4 - Good</option>
                                            <option value="3">3 - Satisfied</option>
                                            <option value="2">2 - Poor</option>
                                            <option value="1">1 - Highly Unsatisfied</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Leave Comment</label>
                                        <textarea class="form-control small" name="comment" rows="3" placeholder="Optional comments..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm w-100 rounded-pill fw-bold">Submit Review</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Single Track Map Init -->
            <script>
            document.addEventListener("DOMContentLoaded", function() {
                let lat = <?= $complaint['latitude'] ?>;
                let lng = <?= $complaint['longitude'] ?>;
                let map = L.map('trackMap', { zoomControl: false }).setView([lat, lng], 14);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                L.marker([lat, lng]).addTo(map)
                    .bindPopup("Dumping Spot").openPopup();

                // Generate QR Code in container
                // We construct the full domain link dynamically for the QR code
                let currentUrl = window.location.href;
                new QRCode(document.getElementById("qrcode"), {
                    text: currentUrl,
                    width: 120,
                    height: 120,
                    colorDark : "#198754",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
            });
            </script>

        <?php else: ?>
            <!-- LIST OF CITIZEN COMPLAINTS -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="text-success fw-bold"><i class="bi bi-list-task me-2"></i>My Reported Spots</h2>
                    <p class="text-muted">A full history of environmental issues reported by you</p>
                </div>
                <a href="<?= BASE_URL ?>citizen/submit_complaint.php" class="btn btn-success rounded-pill px-3 shadow-sm fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Report New Spot
                </a>
            </div>

            <!-- Filter Tabs -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-white">
                <form method="get" action="" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Filter by Status</label>
                        <select class="form-select" name="status" onchange="this.form.submit()">
                            <option value="">All Reports</option>
                            <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending Review</option>
                            <option value="Verified" <?= $statusFilter === 'Verified' ? 'selected' : '' ?>>Verified</option>
                            <option value="Assigned" <?= $statusFilter === 'Assigned' ? 'selected' : '' ?>>Task Assigned</option>
                            <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed / Cleaned</option>
                            <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th class="px-4 py-3">No.</th>
                                <th class="py-3">Title & Location</th>
                                <th class="py-3">Waste Type</th>
                                <th class="py-3">Priority</th>
                                <th class="py-3">Status</th>
                                <th class="py-3 text-end px-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($complaints)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x fs-1 d-block mb-2"></i> No complaints reported under this filter.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($complaints as $c): ?>
                                    <tr>
                                        <td class="px-4 fw-bold text-success">#<?= e($c['complaint_number']) ?></td>
                                        <td>
                                            <div class="text-dark fw-bold"><?= e($c['title']) ?></div>
                                            <div class="text-muted small"><i class="bi bi-geo-alt-fill me-1 text-success"></i><?= e($c['address']) ?></div>
                                        </td>
                                        <td><?= e($c['category_name']) ?></td>
                                        <td><span class="badge <?= getPriorityBadgeClass($c['priority']) ?> rounded-pill px-2 py-1"><?= e($c['priority']) ?></span></td>
                                        <td><span class="badge <?= getStatusBadgeClass($c['status']) ?> px-3 py-2 rounded-pill"><?= e($c['status']) ?></span></td>
                                        <td class="text-end px-4">
                                        <a href="?id=<?= $c['id'] ?>" class="btn btn-success btn-sm rounded-pill"><i class="bi bi-eye-fill me-1"></i>Track Spot</a>
                                        <?php if ($c['status'] === 'Pending'): ?>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this pending complaint?')">
                                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                                <input type="hidden" name="delete_id" value="<?= (int)$c['id'] ?>">
                                                <button class="btn btn-outline-danger btn-sm rounded-pill ms-1" type="submit">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
