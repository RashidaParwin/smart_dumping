<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    header('Location: index.php');
    exit;
}

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="complaint_report.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Complaint No', 'Title', 'Status', 'Priority', 'Address', 'Created At']);
$rows = $pdo->query("SELECT complaint_number, title, status, priority, address, created_at FROM complaints ORDER BY id DESC")->fetchAll();
foreach ($rows as $r) {
    fputcsv($out, [$r['complaint_number'], $r['title'], $r['status'], $r['priority'], $r['address'], $r['created_at']]);
}
fclose($out);
exit;
