<?php
// ajax/notifications.php
// AJAX endpoint for notification management
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'list':
        $stmt = $pdo->prepare("SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 20");
        $stmt->execute(['uid' => $userId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmt->execute(['uid' => $userId]);
        echo json_encode(['count' => (int)$stmt->fetchColumn()]);
        break;

    case 'mark_read':
        $id = (int)($_REQUEST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        echo json_encode(['success' => true]);
        break;

    case 'mark_all_read':
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
        $stmt->execute(['uid' => $userId]);
        echo json_encode(['success' => true]);
        break;

    case 'delete':
        $id = (int)($_REQUEST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
