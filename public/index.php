<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Public Portal';

$stats = [
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Completed'")->fetchColumn(),
    'active' => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('Pending','Under Review','Verified','Assigned','In Progress')")->fetchColumn(),
    'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'teams' => (int)$pdo->query("SELECT COUNT(*) FROM cleanup_teams")->fetchColumn(),
];

$publicComplaints = $pdo->query("
    SELECT c.id, c.complaint_number, c.title, c.address, c.latitude, c.longitude, c.priority, c.status, c.created_at, wc.name AS category_name
    FROM complaints c
    LEFT JOIN waste_categories wc ON wc.id = c.waste_category_id
    WHERE c.status IN ('Completed','Verified','In Progress')
    ORDER BY c.created_at DESC
    LIMIT 8
")->fetchAll();

$announcements = $pdo->query("SELECT * FROM announcements WHERE publish_date <= CURDATE() AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY id DESC LIMIT 3")->fetchAll();
?>
<div class="row g-4">
  <div class="col-12">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-lg-5">
        <h1 class="fw-bold text-success mb-2"><?= e(SITE_NAME) ?></h1>
        <p class="text-muted mb-0">Public transparency portal for reporting and tracking illegal dumping cleanup in Sri Lanka.</p>
      </div>
    </div>
  </div>

  <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><h2 class="fw-bold text-success mb-0"><?= $stats['completed'] ?></h2><div class="text-muted small">Completed Cleanups</div></div></div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><h2 class="fw-bold text-success mb-0"><?= $stats['active'] ?></h2><div class="text-muted small">Active Complaints</div></div></div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><h2 class="fw-bold text-success mb-0"><?= $stats['users'] ?></h2><div class="text-muted small">Registered Users</div></div></div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><h2 class="fw-bold text-success mb-0"><?= $stats['teams'] ?></h2><div class="text-muted small">Cleanup Teams</div></div></div></div>

  <div class="col-lg-7">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white border-0 fw-bold text-success">Public Map</div>
      <div class="card-body">
        <div id="publicMap" style="height:420px;" class="rounded border"></div>
        <div class="mt-3">
          <a class="btn btn-success rounded-pill" href="<?= BASE_URL ?>public/map.php">Open Full Map</a>
          <a class="btn btn-outline-success rounded-pill ms-2" href="<?= BASE_URL ?>login.php">Login</a>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white border-0 fw-bold text-success">Announcements</div>
      <div class="list-group list-group-flush">
        <?php foreach ($announcements as $ann): ?>
          <div class="list-group-item">
            <div class="fw-semibold"><?= e($ann['title']) ?></div>
            <div class="small text-muted"><?= e($ann['description']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($announcements)): ?>
          <div class="list-group-item text-muted">No announcements published.</div>
        <?php endif; ?>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-0 fw-bold text-success">Recent Public Cases</div>
      <div class="list-group list-group-flush">
        <?php foreach ($publicComplaints as $c): ?>
          <div class="list-group-item">
            <div class="d-flex justify-content-between">
              <div class="fw-semibold"><?= e($c['title']) ?></div>
              <span class="badge <?= getStatusBadgeClass($c['status']) ?>"><?= e($c['status']) ?></span>
            </div>
            <div class="small text-muted"><?= e($c['address']) ?> | <?= e($c['category_name']) ?> | <?= e($c['priority']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($publicComplaints)): ?>
          <div class="list-group-item text-muted">No public cases yet.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const map = L.map('publicMap').setView([<?= DEFAULT_LAT ?>, <?= DEFAULT_LNG ?>], <?= DEFAULT_ZOOM ?>);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
  <?php foreach ($publicComplaints as $c): ?>
  L.marker([<?= (float)$c['latitude'] ?>, <?= (float)$c['longitude'] ?>]).addTo(map).bindPopup('<?= e($c['complaint_number']) ?> - <?= e($c['title']) ?>');
  <?php endforeach; ?>
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
