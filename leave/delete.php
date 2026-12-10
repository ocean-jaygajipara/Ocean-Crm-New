<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('leave', 'delete')) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'message' => 'Unauthorized.']);
    exit;
}
ensureExpenseLeaveTables();

header('Content-Type: application/json; charset=utf-8');

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid leave application ID.']);
    exit;
}

$conn = getDBConnection();
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$ok = $conn->query("UPDATE leave_applications SET status = 'inactive', deleted_at = NOW(), deleted_by = {$adminId}, updated_by = {$adminId} WHERE id = {$id} AND status = 'active' AND approval_status = 'pending'");
echo json_encode([
    'ok'      => (bool) $ok,
    'message' => $ok ? 'Leave application deleted.' : 'Failed to delete.',
]);

