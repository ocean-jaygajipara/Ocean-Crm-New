<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
ensureExpenseLeaveTables();

$ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
        exit;
    }
    header('Location: ' . app_url('leave/index.php'));
    exit;
}

$userId = (int) ($_POST['user_id'] ?? 0);
if ($userId <= 0) {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
}

$leaveTypeId = (int) ($_POST['leave_type_id'] ?? 0);
$dayType = strtolower(trim((string) ($_POST['leave_day_type'] ?? 'full_day')));
if (!in_array($dayType, ['full_day', 'half_day'], true)) {
    $dayType = 'full_day';
}

function parseLeaveDateTimeInput($rawDt, $fallbackDate, $fallbackTime)
{
    $rawDt = trim((string) $rawDt);
    if ($rawDt !== '') {
        $dt = DateTime::createFromFormat('d-m-Y h:i A', $rawDt)
            ?: DateTime::createFromFormat('d-m-Y H:i', $rawDt)
            ?: DateTime::createFromFormat('Y-m-d H:i:s', $rawDt)
            ?: DateTime::createFromFormat('Y-m-d H:i', $rawDt);
        if ($dt instanceof DateTime) {
            return [$dt->format('Y-m-d'), $dt->format('H:i')];
        }
        $ts = strtotime($rawDt);
        if ($ts !== false) {
            return [date('Y-m-d', $ts), date('H:i', $ts)];
        }
    }
    $d = trim((string) $fallbackDate);
    if ($d !== '' && preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $d, $m)) {
        $d = $m[3] . '-' . $m[2] . '-' . $m[1];
    }
    return [$d, trim((string) $fallbackTime)];
}

list($fromDate, $fromTime) = parseLeaveDateTimeInput($_POST['from_datetime'] ?? '', $_POST['from_date'] ?? '', $_POST['from_time'] ?? '');
list($toDate, $toTime) = parseLeaveDateTimeInput($_POST['to_datetime'] ?? '', $_POST['to_date'] ?? '', $_POST['to_time'] ?? '');
if ($dayType === 'full_day') {
    $fromTime = '';
    $toTime = '';
}
if ($toDate === '') {
    $toDate = $fromDate;
}
$reason = trim((string) ($_POST['reason'] ?? ''));
$approvalStatus = strtolower(trim((string) ($_POST['approval_status'] ?? 'pending')));
if (!in_array($approvalStatus, ['pending', 'approved', 'rejected'], true)) {
    $approvalStatus = 'pending';
}

$attachment = '';
if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../uploads/leaves/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    if (in_array($ext, $allowed, true)) {
        $fname = 'leave_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . $fname)) {
            $attachment = 'uploads/leaves/' . $fname;
        }
    }
}

$editId = (int) ($_POST['id'] ?? 0);
if ($editId > 0) {
    if ($leaveTypeId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Please fill all required fields.']);
        exit;
    }
    if ($toDate < $fromDate) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'To Date cannot be before From Date.']);
        exit;
    }
    $days = ($dayType === 'half_day' && $fromDate === $toDate)
        ? 0.5
        : (float) (floor((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1);

    $conn = getDBConnection();
    $adminId = (int) ($_SESSION['user_id'] ?? 0);
    $sets = [
        "user_id = {$userId}",
        "leave_type_id = {$leaveTypeId}",
        "leave_day_type = '" . $conn->real_escape_string($dayType) . "'",
        "from_date = '" . $conn->real_escape_string($fromDate) . "'",
        "from_time = " . ($fromTime !== '' ? "'" . $conn->real_escape_string($fromTime) . "'" : 'NULL'),
        "to_date = '" . $conn->real_escape_string($toDate) . "'",
        "to_time = " . ($toTime !== '' ? "'" . $conn->real_escape_string($toTime) . "'" : 'NULL'),
        "total_days = " . number_format($days, 1, '.', ''),
        "reason = '" . $conn->real_escape_string($reason) . "'",
        "approval_status = '" . $conn->real_escape_string($approvalStatus) . "'",
        "updated_by = {$adminId}",
    ];
    if ($attachment !== '') {
        $sets[] = "attachment = '" . $conn->real_escape_string($attachment) . "'";
    } elseif (!empty($_POST['remove_attachment']) && $_POST['remove_attachment'] === '1') {
        $sets[] = "attachment = ''";
    }
    $pendingCond = isAdmin() ? '' : " AND approval_status = 'pending'";
    $ok = $conn->query("UPDATE leave_applications SET " . implode(', ', $sets) . " WHERE id = {$editId} AND status = 'active'{$pendingCond}");
    $result = ['ok' => (bool) $ok, 'id' => $editId];
    $msg = $ok ? 'Leave application updated successfully.' : 'Failed to update.';
    $redirect = app_url('leave/index.php?msg=updated');
} else {
    $result = saveLeaveApplicationRecord($userId, [
        'leave_type_id'   => $leaveTypeId,
        'leave_day_type'  => $dayType,
        'from_date'       => $fromDate,
        'from_time'       => $fromTime,
        'to_date'         => $toDate,
        'to_time'         => $toTime,
        'reason'          => $reason,
        'attachment'      => $attachment,
        'approval_status' => $approvalStatus,
        'created_by'      => (int) ($_SESSION['user_id'] ?? $userId),
    ], 'web');
    $msg = $result['ok'] ? 'Leave application added successfully.' : ($result['error'] ?? 'Failed to save.');
    $redirect = app_url('leave/index.php?msg=added');
}

if ($ajax) {
    header('Content-Type: application/json');
    echo json_encode([
        'ok'       => $result['ok'],
        'id'       => $result['id'] ?? 0,
        'message'  => $msg,
        'redirect' => $redirect,
    ]);
    exit;
}

if ($result['ok']) {
    header('Location: ' . $redirect);
    exit;
}
die(htmlspecialchars($msg) . ' <a href="javascript:history.back()">Go Back</a>');

