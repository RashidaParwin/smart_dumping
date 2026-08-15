<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['complaints' => [], 'users' => [], 'teams' => []]);
    exit;
}

$like = '%' . $q . '%';

$stmt = $pdo->prepare("SELECT id, complaint_number, title, address FROM complaints WHERE title LIKE :q OR complaint_number LIKE :q2 OR address LIKE :q3 LIMIT 5");
$stmt->execute(['q' => $like, 'q2' => $like, 'q3' => $like]);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE name LIKE :q OR email LIKE :q2 LIMIT 5");
$stmt->execute(['q' => $like, 'q2' => $like]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT id, name FROM cleanup_teams WHERE name LIKE :q LIMIT 5");
$stmt->execute(['q' => $like]);
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'complaints' => $complaints,
    'users' => $users,
    'teams' => $teams
]);
