<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
header('Content-Type: application/json; charset=utf-8');
if (!isAdmin() && !canAccess('leave', 'approve')) {
    echo json_encode(['ok' => false, 'message' => 'Permission denied.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Invalid request method.']);
    exit;
}
$id = (int) ($_POST['id'] ?? 0);
$status = trim((string) ($_POST['approval_status'] ?? ''));
$remarks = trim((string) ($_POST['remarks'] ?? ''));
if (strtolower($status) === 'rejected' && $remarks === '') {
    echo json_encode(['ok' => false, 'message' => 'Rejection reason is required.']);
    exit;
}
if (strtolower($status) === 'approved') {
    $remarks = '';
}
$ok = updateLeaveApproval($id, $status, $remarks, (int) ($_SESSION['user_id'] ?? 0));
echo json_encode([
    'ok' => $ok,
    'message' => $ok ? ('Leave application ' . strtolower($status) . ' successfully.') : 'Failed to update leave application.',
]);

