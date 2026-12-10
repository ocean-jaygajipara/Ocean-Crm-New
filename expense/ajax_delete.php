<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
requireAdmin();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Invalid request method.']);
    exit;
}
$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid expense ID.']);
    exit;
}
$conn = getDBConnection();
$ok = $conn->query("UPDATE expenses SET status = 'deleted', updated_by = " . (int) ($_SESSION['user_id'] ?? 0) . " WHERE id = {$id} AND status = 'active' AND approval_status = 'pending'");
echo json_encode([
    'ok' => $ok && $conn->affected_rows > 0,
    'message' => ($ok && $conn->affected_rows > 0) ? 'Expense deleted.' : 'Failed to delete.',
]);
