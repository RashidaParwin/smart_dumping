<?php
// ajax/complaints.php
// AJAX endpoints for complaints duplicate check and priority calculation

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? '';

if ($action === 'check_duplicate') {
    $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0.0;
    $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 0.0;
    
    if ($lat !== 0.0 && $lng !== 0.0) {
        $duplicate = detectDuplicateComplaint($lat, $lng);
        if ($duplicate) {
            echo json_encode([
                'duplicate' => true,
                'complaint_number' => $duplicate['complaint_number'],
                'title' => $duplicate['title'],
                'address' => $duplicate['address'],
                'status' => $duplicate['status'],
                'distance_meters' => round($duplicate['distance'] * 1000)
            ]);
            exit();
        }
    }
    echo json_encode(['duplicate' => false]);
    exit();
}

elseif ($action === 'calculate_priority') {
    $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0.0;
    $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 0.0;
    $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    
    if ($lat !== 0.0 && $lng !== 0.0 && $categoryId > 0) {
        $priority = calculateAutoPriority($lat, $lng, $categoryId);
        echo json_encode([
            'success' => true,
            'priority' => $priority
        ]);
        exit();
    }
    echo json_encode(['success' => false, 'priority' => 'Low']);
    exit();
}

else {
    echo json_encode(['error' => 'Invalid action']);
    exit();
}
?>
