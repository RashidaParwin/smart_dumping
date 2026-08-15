<?php
// includes/functions.php
// Reusable utility functions for the Smart Dumping system

/**
 * Generate a CSRF token, store it in session, and return it.
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a CSRF token submitted with a form.
 */
function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Simple input sanitization for HTML output.
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Upload multiple files (images) for a given entity.
 * @param array $files The $_FILES['field'] array.
 * @param string $subDir Subdirectory under UPLOAD_DIR (e.g., 'complaints/')
 * @return array List of saved filenames or error strings.
 */
function uploadFiles(array $files, string $subDir): array {
    $saved = [];
    $uploadPath = rtrim(UPLOAD_DIR, '/\\') . '/' . trim($subDir, '/\\') . '/';
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    foreach ($files['name'] as $idx => $name) {
        $tmpName = $files['tmp_name'][$idx];
        $error   = $files['error'][$idx];
        $size    = $files['size'][$idx];
        $type    = $files['type'][$idx];
        if ($error !== UPLOAD_ERR_OK) {
            $saved[] = "Error uploading $name";
            continue;
        }
        // Validate size
        if ($size > MAX_UPLOAD_SIZE) {
            $saved[] = "File $name exceeds maximum size";
            continue;
        }
        // Validate image type
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($type, $allowed, true)) {
            $saved[] = "Invalid file type for $name";
            continue;
        }
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $uniqueName = uniqid('img_', true) . '.' . $ext;
        $dest = $uploadPath . $uniqueName;
        if (move_uploaded_file($tmpName, $dest)) {
            $saved[] = $subDir . $uniqueName; // store relative path for DB
        } else {
            $saved[] = "Failed to move $name";
        }
    }
    return $saved;
}

/**
 * Redirect helper with optional flash message.
 */
function redirect(string $url, string $msg = '', string $type = 'info'): void {
    if ($msg !== '') {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }
    header('Location: ' . $url);
    exit();
}

/**
 * Retrieve and clear flash message.
 */
function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $msg = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $msg;
    }
    return null;
}

/**
 * Check for duplicate complaints within a certain radius.
 * @param float $lat Latitude of the new complaint.
 * @param float $lng Longitude of the new complaint.
 * @param float $radiusKm Search radius in kilometers (default: 0.1 for 100 meters).
 * @return array|null The duplicate complaint record if found, otherwise null.
 */
function detectDuplicateComplaint(float $lat, float $lng, float $radiusKm = 0.1): ?array {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT id, complaint_number, title, address, status,
               (6371 * acos(
                   cos(radians(:lat)) * cos(radians(latitude)) *
                   cos(radians(longitude) - radians(:lng)) +
                   sin(radians(:lat)) * sin(radians(latitude))
               )) AS distance
        FROM complaints
        WHERE status != 'Completed' AND status != 'Rejected'
        HAVING distance < :radius
        ORDER BY distance ASC
        LIMIT 1
    ");
    $stmt->execute([
        'lat' => $lat,
        'lng' => $lng,
        'radius' => $radiusKm
    ]);
    $duplicate = $stmt->fetch();
    return $duplicate ?: null;
}

/**
 * Automatically calculate complaint priority based on waste type and proximity to key public sites.
 */
function calculateAutoPriority(float $lat, float $lng, int $wasteCategoryId): string {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT name FROM waste_categories WHERE id = :id");
    $stmt->execute(['id' => $wasteCategoryId]);
    $categoryName = $stmt->fetchColumn();
    
    $score = 0;
    switch ($categoryName) {
        case 'Medical Waste':
            $score += 50;
            break;
        case 'Industrial Waste':
            $score += 40;
            break;
        case 'Electronic Waste':
            $score += 30;
            break;
        case 'Plastic Waste':
            $score += 20;
            break;
        case 'Household Waste':
        case 'Organic Waste':
            $score += 15;
            break;
        default:
            $score += 10;
    }
    
    // Major hospitals, schools, and religious sites in Sri Lanka for distance checks
    $sensitiveSites = [
        ['name' => 'Colombo National Hospital', 'lat' => 6.9189, 'lng' => 79.8686, 'type' => 'hospital'],
        ['name' => 'Royal College Colombo', 'lat' => 6.9061, 'lng' => 79.8590, 'type' => 'school'],
        ['name' => 'Gangaramaya Temple', 'lat' => 6.9168, 'lng' => 79.8553, 'type' => 'religious'],
        ['name' => 'Kandy General Hospital', 'lat' => 7.2915, 'lng' => 80.6276, 'type' => 'hospital'],
        ['name' => 'Karapitiya Hospital Galle', 'lat' => 6.0642, 'lng' => 80.2242, 'type' => 'hospital'],
        ['name' => 'Ananda College Colombo', 'lat' => 6.9279, 'lng' => 79.8735, 'type' => 'school'],
        ['name' => 'Kelaniya Raja Maha Viharaya', 'lat' => 6.9625, 'lng' => 79.9164, 'type' => 'religious']
    ];
    
    foreach ($sensitiveSites as $site) {
        $theta = $lng - $site['lng'];
        $dist = sin(deg2rad($lat)) * sin(deg2rad($site['lat'])) + cos(deg2rad($lat)) * cos(deg2rad($site['lat'])) * cos(deg2rad($theta));
        // Clamp dist to [-1, 1] to avoid float precision issues with acos
        $dist = max(-1.0, min(1.0, $dist));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        $distKm = $miles * 1.609344;
        
        if ($distKm <= 0.3) { // Within 300 meters
            if ($site['type'] === 'hospital') {
                $score += 30 * (defined('WEIGHT_HOSPITAL') ? WEIGHT_HOSPITAL : 3.0);
            } elseif ($site['type'] === 'school') {
                $score += 20 * (defined('WEIGHT_SCHOOL') ? WEIGHT_SCHOOL : 2.0);
            } elseif ($site['type'] === 'religious') {
                $score += 15 * (defined('WEIGHT_RELIGIOUS') ? WEIGHT_RELIGIOUS : 1.5);
            }
        }
    }
    
    if ($score >= 70) {
        return 'Critical';
    } elseif ($score >= 45) {
        return 'High';
    } elseif ($score >= 25) {
        return 'Medium';
    } else {
        return 'Low';
    }
}

/**
 * Log a notification for a user.
 */
function createNotification(int $userId, string $type, string $message): void {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (:uid, :type, :msg)");
    $stmt->execute([
        'uid' => $userId,
        'type' => $type,
        'msg' => $message
    ]);
}

/**
 * Returns a Bootstrap badge class corresponding to the complaint priority.
 */
function getPriorityBadgeClass(string $priority): string {
    switch (strtolower($priority)) {
        case 'critical':
            return 'bg-danger text-white';
        case 'high':
            return 'bg-warning text-dark';
        case 'medium':
            return 'bg-info text-dark';
        case 'low':
        default:
            return 'bg-secondary text-white';
    }
}

/**
 * Returns a Bootstrap badge class corresponding to the complaint status.
 */
function getStatusBadgeClass(string $status): string {
    switch (strtolower($status)) {
        case 'completed':
            return 'bg-success text-white';
        case 'assigned':
        case 'in progress':
            return 'bg-primary text-white';
        case 'verified':
            return 'bg-info text-dark';
        case 'under review':
            return 'bg-warning text-dark';
        case 'rejected':
            return 'bg-danger text-white';
        case 'pending':
        default:
            return 'bg-secondary text-white';
    }
}
?>
