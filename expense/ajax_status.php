<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
header('Content-Type: application/json; charset=utf-8');
if (!isAdmin() && !canAccess('expense', 'approve')) {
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
$passAmount = isset($_POST['pass_amount']) && $_POST['pass_amount'] !== '' ? (float) $_POST['pass_amount'] : null;
$ok = updateExpenseApproval($id, $status, $remarks, (int) ($_SESSION['user_id'] ?? 0), $passAmount);
echo json_encode([
    'ok' => $ok,
    'message' => $ok ? ('Expense ' . strtolower($status) . ' successfully.') : 'Failed to update expense.',
]);

