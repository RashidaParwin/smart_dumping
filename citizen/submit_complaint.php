<?php
// citizen/submit_complaint.php
// Citizen report submit page with Leaflet map, auto-geolocation, dynamic priority and duplicates check

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login and role check
requireLogin();
if (!hasRole('Citizen')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Citizen role required.', 'danger');
}

$pageTitle = 'Report Dumping Spot';
$errors = [];
$success = '';

// Fetch waste categories
$categories = $pdo->query("SELECT * FROM waste_categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = (int)($_POST['waste_category_id'] ?? 0);
        $address = trim($_POST['address'] ?? '');
        $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : 0.0;
        $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : 0.0;
        
        // Validations
        if (empty($title)) $errors[] = 'Please enter a title.';
        if (empty($description)) $errors[] = 'Please enter a description.';
        if ($categoryId <= 0) $errors[] = 'Please select a waste category.';
        if (empty($address)) $errors[] = 'Please enter or search for the location address.';
        if ($latitude === 0.0 || $longitude === 0.0) $errors[] = 'Please pin the location coordinates on the map.';

        // Image validation
        $uploadedImagesCount = 0;
        if (isset($_FILES['images'])) {
            foreach ($_FILES['images']['name'] as $idx => $name) {
                if ($_FILES['images']['error'][$idx] !== UPLOAD_ERR_NO_FILE) {
                    $uploadedImagesCount++;
                }
            }
        }
        if ($uploadedImagesCount === 0) {
            $errors[] = 'Please upload at least one photo as evidence.';
        }

        if (empty($errors)) {
            // Compute automatic priority level
            $priority = calculateAutoPriority($latitude, $longitude, $categoryId);
            
            // Check for duplicate nearby (within 100m)
            $duplicate = detectDuplicateComplaint($latitude, $longitude);
            $isDuplicate = $duplicate ? 1 : 0;
            $parentComplaintId = $duplicate ? $duplicate['id'] : null;

            // Generate Unique Complaint Number
            $complaintNumber = 'CMP' . date('Ymd') . rand(1000, 9999);

            $pdo->beginTransaction();
            try {
                // Save Complaint
                $stmt = $pdo->prepare("
                    INSERT INTO complaints 
                    (complaint_number, user_id, title, description, waste_category_id, address, latitude, longitude, status, priority) 
                    VALUES (:num, :uid, :title, :desc, :cat, :addr, :lat, :lng, 'Pending', :priority)
                ");
                $stmt->execute([
                    'num' => $complaintNumber,
                    'uid' => $_SESSION['user_id'],
                    'title' => $title,
                    'desc' => $description,
                    'cat' => $categoryId,
                    'addr' => $address,
                    'lat' => $latitude,
                    'lng' => $longitude,
                    'priority' => $priority
                ]);
                $complaintId = $pdo->lastInsertId();

                // If duplicate, link it (we can custom handle this if we want, or flag it)
                if ($isDuplicate) {
                    // Update complaint status to flag it as duplicate or link it
                    // The DB has `complaints` structure. If we want, we can log in remarks or update parent.
                    // Let's log in status history that it's flagged as potential duplicate.
                }

                // Save Images
                if (isset($_FILES['images'])) {
                    $savedImages = uploadFiles($_FILES['images'], 'complaints');
                    foreach ($savedImages as $img) {
                        if (strpos($img, 'Error') === false && strpos($img, 'Failed') === false) {
                            $stmtImg = $pdo->prepare("INSERT INTO complaint_images (complaint_id, image_path) VALUES (:cid, :path)");
                            $stmtImg->execute(['cid' => $complaintId, 'path' => $img]);
                        } else {
                            // Collect image errors
                            $errors[] = $img;
                        }
                    }
                }

                // If image upload failed, rollback
                if (!empty($errors)) {
                    throw new Exception("File upload failed.");
                }

                // Log initial complaint status history
                $stmtHist = $pdo->prepare("INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (:cid, 'Pending', :uid, 'Complaint submitted by citizen.')");
                $stmtHist->execute([
                    'cid' => $complaintId,
                    'uid' => $_SESSION['user_id']
                ]);
                
                // Log activity
                logActivity($_SESSION['user_id'], 'citizen_report_dumping', "Reported dumping spot #$complaintNumber");

                // Notify all Environmental Officers
                $stmtOff = $pdo->query("
                    SELECT u.id FROM users u 
                    JOIN user_roles ur ON u.id = ur.user_id 
                    JOIN roles r ON ur.role_id = r.id 
                    WHERE r.name = 'Environmental Officer'
                ");
                $officers = $stmtOff->fetchAll(PDO::FETCH_COLUMN);
                foreach ($officers as $officerId) {
                    createNotification($officerId, 'New Complaint', "New dumping spot #$complaintNumber reported at $address. Priority: $priority.");
                }

                $pdo->commit();
                redirect(BASE_URL . 'citizen/dashboard.php', "Dumping spot #$complaintNumber reported successfully! It has been automatically classified as $priority priority.", 'success');
            } catch (Exception $ex) {
                $pdo->rollBack();
                if (empty($errors)) {
                    $errors[] = 'Failed to submit report: ' . $ex->getMessage();
                }
            }
        }
    }
}
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    </div>
    
    <!-- Main Content -->
    <div class="col-lg-9">
        <h2 class="text-success fw-bold"><i class="bi bi-pin-map-fill me-2"></i>Report Illegal Dumping Spot</h2>
        <p class="text-muted">Capture GPS location, upload photo evidence, and describe the waste type to request a cleanup crew.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3">
                <ul class="mb-0 small">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Duplicate Warning Alert Box (Toggled by JS AJAX) -->
        <div id="duplicateWarning" class="alert alert-warning border-0 shadow-sm rounded-3 d-none align-items-center mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div>
                <strong class="d-block">Possible Duplicate Detected!</strong>
                A similar active report exists near this location (Complaint Number: <strong id="dup_number"></strong>). Our officers will review and link them if duplicate.
            </div>
        </div>

        <form method="post" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            <input type="hidden" id="latitude" name="latitude" value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">

            <div class="row g-4">
                <!-- Left Side: Form Details -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-3 p-4">
                        <div class="mb-3">
                            <label for="title" class="form-label fw-bold">Title / Brief Heading</label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="e.g. Pile of plastics on sidewalk" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="waste_category_id" class="form-label fw-bold">Waste Type</label>
                            <select class="form-select" id="waste_category_id" name="waste_category_id" required onchange="updateCalculatedPriority()">
                                <option value="">Select Waste Type</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (isset($_POST['waste_category_id']) && (int)$_POST['waste_category_id'] === (int)$cat['id']) ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label fw-bold">Location Address / Land Mark</label>
                            <input type="text" class="form-control" id="address" name="address" placeholder="e.g. Near Royal College gate, Colombo 7" required value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">Detailed Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe the size, access, and hazards of the dump site..." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Evidence (Upload Multiple Photos)</label>
                            <input type="file" class="form-control" name="images[]" multiple accept="image/*" required>
                            <div class="form-text small">Upload clear pictures of the waste pile to assist verification.</div>
                        </div>

                        <!-- Real-time Priority Preview -->
                        <div class="card bg-light border-0 rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold text-muted small">Calculated Priority:</span>
                                <span id="priority_badge" class="badge bg-secondary px-3 py-2 rounded-pill fw-bold text-uppercase">Low</span>
                            </div>
                            <div class="form-text small mt-1 text-muted">
                                Priority is automatically calculated based on proximity to public institutions (schools, hospitals, temples) and toxic waste elements.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Interactive Leaflet Map Pinning -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-3 p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <label class="form-label fw-bold mb-0">Pin Spot Location on Map</label>
                            <button type="button" class="btn btn-outline-success btn-sm rounded-pill" onclick="detectUserLocation()">
                                <i class="bi bi-geo-fill me-1"></i> Detect Location
                            </button>
                        </div>
                        
                        <!-- Map container -->
                        <div id="map" class="rounded-3 flex-grow-1 border shadow-inner mb-3" style="min-height: 380px;"></div>
                        
                        <div class="small text-muted mb-0">
                            <i class="bi bi-info-circle me-1"></i> Click anywhere on the map to place a pin. The latitude and longitude will be fetched automatically.
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12 text-end">
                    <a href="<?= BASE_URL ?>citizen/dashboard.php" class="btn btn-secondary rounded-pill px-4 py-2 me-2">Cancel</a>
                    <button type="submit" class="btn btn-success btn-lg rounded-pill px-5 py-2 fw-bold shadow-sm">
                        <i class="bi bi-send-check me-2"></i> Submit Complaint
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let map;
let marker;

document.addEventListener("DOMContentLoaded", function () {
    // Initial coordinates (Colombo center)
    let initLat = <?= DEFAULT_LAT ?>;
    let initLng = <?= DEFAULT_LNG ?>;
    let initZoom = <?= DEFAULT_ZOOM ?>;

    // Initialize Leaflet Map
    map = L.map('map').setView([initLat, initLng], initZoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Click handler to pin location
    map.on('click', function (e) {
        setMarker(e.latlng.lat, e.latlng.lng);
    });
});

function setMarker(lat, lng) {
    if (marker) {
        marker.setLatLng([lat, lng]);
    } else {
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', function (e) {
            let position = marker.getLatLng();
            updateCoords(position.lat, position.lng);
        });
    }
    updateCoords(lat, lng);
}

function updateCoords(lat, lng) {
    document.getElementById('latitude').value = lat.toFixed(7);
    document.getElementById('longitude').value = lng.toFixed(7);
    
    // Fire dynamic duplicate check and priority updates
    checkDuplicateAJAX(lat, lng);
    updateCalculatedPriority();
}

function detectUserLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (position) {
            let lat = position.coords.latitude;
            let lng = position.coords.longitude;
            map.setView([lat, lng], 15);
            setMarker(lat, lng);
        }, function (error) {
            alert("Error detecting location: " + error.message);
        });
    } else {
        alert("Geolocation is not supported by your browser.");
    }
}

function checkDuplicateAJAX(lat, lng) {
    $.getJSON(`<?= BASE_URL ?>ajax/complaints.php?action=check_duplicate&lat=${lat}&lng=${lng}`, function (data) {
        let warningBox = document.getElementById('duplicateWarning');
        if (data.duplicate) {
            document.getElementById('dup_number').textContent = data.complaint_number;
            warningBox.classList.remove('d-none');
            warningBox.classList.add('d-flex');
        } else {
            warningBox.classList.remove('d-flex');
            warningBox.classList.add('d-none');
        }
    });
}

function updateCalculatedPriority() {
    let lat = document.getElementById('latitude').value;
    let lng = document.getElementById('longitude').value;
    let categoryId = document.getElementById('waste_category_id').value;
    
    if (lat && lng && categoryId) {
        $.getJSON(`<?= BASE_URL ?>ajax/complaints.php?action=calculate_priority&lat=${lat}&lng=${lng}&category_id=${categoryId}`, function (data) {
            if (data.success) {
                let badge = document.getElementById('priority_badge');
                badge.textContent = data.priority;
                
                // Color badges based on priority
                badge.className = 'badge px-3 py-2 rounded-pill fw-bold text-uppercase ';
                if (data.priority.toLowerCase() === 'critical') {
                    badge.classList.add('bg-danger', 'text-white');
                } else if (data.priority.toLowerCase() === 'high') {
                    badge.classList.add('bg-warning', 'text-dark');
                } else if (data.priority.toLowerCase() === 'medium') {
                    badge.classList.add('bg-info', 'text-dark');
                } else {
                    badge.classList.add('bg-secondary', 'text-white');
                }
            }
        });
    }
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
