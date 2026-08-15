<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Public Map';
$rows = $pdo->query("SELECT complaint_number, title, address, latitude, longitude, priority, status FROM complaints WHERE status IN ('Completed','Verified','In Progress') ORDER BY created_at DESC")->fetchAll();
?>
<div class="card border-0 shadow-sm">
  <div class="card-header bg-white border-0 fw-bold text-success">Waste Hotspots and Cleanup Map</div>
  <div class="card-body">
    <div id="mapFull" style="height:75vh;" class="rounded border"></div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const map = L.map('mapFull').setView([<?= DEFAULT_LAT ?>, <?= DEFAULT_LNG ?>], <?= DEFAULT_ZOOM ?>);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
  <?php foreach ($rows as $r): ?>
  L.circleMarker([<?= (float)$r['latitude'] ?>, <?= (float)$r['longitude'] ?>], { radius: 8, color: '#198754' }).addTo(map)
    .bindPopup('<?= e($r['complaint_number']) ?> - <?= e($r['title']) ?>');
  <?php endforeach; ?>
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
