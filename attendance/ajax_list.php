<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/attendance_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('users', 'view') && !canAccess('inquiry', 'view')) {
    requireAccess('users', 'view');
}
ensureAttendanceTables();

header('Content-Type: application/json; charset=utf-8');

$action = trim((string) ($_POST['action'] ?? ''));
if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && isAdmin()) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE team_attendance SET status = 'inactive', deleted_at = NOW(), deleted_by = ? WHERE id = ?");
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        $stmt->bind_param('ii', $uid, $id);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Attendance record deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    }
    exit;
}

echo json_encode(attendanceAjaxListJson());

