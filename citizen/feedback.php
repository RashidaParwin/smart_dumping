<?php
// citizen/feedback.php
// Submit rating and feedback for completed cleanups

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Enforce login and role check
requireLogin();
if (!hasRole('Citizen')) {
    redirect(BASE_URL . 'index.php', 'Access denied. Citizen role required.', 'danger');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        redirect(BASE_URL . 'citizen/my_complaints.php', 'Invalid CSRF token.', 'danger');
    }

    $complaintId = (int)($_POST['complaint_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $citizenId = $_SESSION['user_id'];

    if ($complaintId <= 0 || $rating < 1 || $rating > 5) {
        redirect(BASE_URL . 'citizen/my_complaints.php?id=' . $complaintId, 'Invalid feedback submission parameters.', 'danger');
    }

    // Verify complaint belongs to this user and is Completed
    $stmtCheck = $pdo->prepare("SELECT status FROM complaints WHERE id = :id AND user_id = :uid");
    $stmtCheck->execute(['id' => $complaintId, 'uid' => $citizenId]);
    $complaintStatus = $stmtCheck->fetchColumn();

    if (!$complaintStatus) {
        redirect(BASE_URL . 'citizen/my_complaints.php', 'Complaint not found or unauthorized access.', 'danger');
    }

    if ($complaintStatus !== 'Completed') {
        redirect(BASE_URL . 'citizen/my_complaints.php?id=' . $complaintId, 'You can only leave feedback on completed cleanups.', 'warning');
    }

    // Check if feedback already exists
    $stmtFeedCheck = $pdo->prepare("SELECT id FROM feedback WHERE complaint_id = :cid AND user_id = :uid");
    $stmtFeedCheck->execute(['cid' => $complaintId, 'uid' => $citizenId]);
    if ($stmtFeedCheck->fetch()) {
        redirect(BASE_URL . 'citizen/my_complaints.php?id=' . $complaintId, 'You have already submitted feedback for this cleanup.', 'warning');
    }

    // Insert Feedback
    try {
        $stmtIns = $pdo->prepare("INSERT INTO feedback (complaint_id, user_id, rating, comment) VALUES (:cid, :uid, :rating, :comment)");
        $stmtIns->execute([
            'cid' => $complaintId,
            'uid' => $citizenId,
            'rating' => $rating,
            'comment' => $comment
        ]);

        logActivity($citizenId, 'submit_feedback', "Submitted rating $rating stars for complaint ID $complaintId");
        redirect(BASE_URL . 'citizen/my_complaints.php?id=' . $complaintId, 'Thank you! Your feedback has been logged.', 'success');
    } catch (PDOException $e) {
        redirect(BASE_URL . 'citizen/my_complaints.php?id=' . $complaintId, 'Failed to save feedback: ' . $e->getMessage(), 'danger');
    }
} else {
    redirect(BASE_URL . 'citizen/my_complaints.php');
}
?>
