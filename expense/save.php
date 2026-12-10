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
    header('Location: ' . app_url('expense/index.php'));
    exit;
}

$userId = (int) ($_POST['user_id'] ?? 0);
if ($userId <= 0) {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
}

$expDate = trim((string) ($_POST['expense_date'] ?? ''));
if ($expDate !== '' && preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $expDate, $m)) {
    $expDate = $m[3] . '-' . $m[2] . '-' . $m[1];
}

$attachment = '';
if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../uploads/expenses/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
    if (in_array($ext, $allowed, true)) {
        $fname = 'exp_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . $fname)) {
            $attachment = 'uploads/expenses/' . $fname;
        }
    }
}

$data = [
    'expense_date' => $expDate,
    'expense_category_id' => (int) ($_POST['expense_category_id'] ?? 0),
    'expense_subcategory_id' => (int) ($_POST['expense_subcategory_id'] ?? 0),
    'title' => trim((string) ($_POST['description'] ?? '')),
    'amount' => (float) ($_POST['amount'] ?? 0),
    'description' => trim((string) ($_POST['description'] ?? '')),
    'attachment' => $attachment,
];

// Validate amount against subcategory limits
$subCatId = (int) $data['expense_subcategory_id'];
$reqAmount = (float) $data['amount'];
if ($subCatId > 0 && $reqAmount > 0) {
    $conn = getDBConnection();
    $subRow = $conn->query("SELECT expense_type, min_amount, max_amount, fix_amount FROM master_expense_subcategories WHERE id = {$subCatId} AND status = 'active' LIMIT 1");
    $sub = $subRow ? $subRow->fetch_assoc() : null;
    if ($sub) {
        $type = strtolower(trim($sub['expense_type'] ?? 'general'));
        if ($type === 'general') {
            $min = (float) ($sub['min_amount'] ?? 0);
            $max = (float) ($sub['max_amount'] ?? 0);
            if ($min > 0 && $reqAmount < $min) {
                $err = 'Amount must be at least ₹' . number_format($min, 2);
                if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => $err]); exit; }
                die(htmlspecialchars($err) . ' <a href="javascript:history.back()">Go Back</a>');
            }
            if ($max > 0 && $reqAmount > $max) {
                $err = 'Amount cannot exceed ₹' . number_format($max, 2);
                if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => $err]); exit; }
                die(htmlspecialchars($err) . ' <a href="javascript:history.back()">Go Back</a>');
            }
        } elseif ($type === 'food') {
            $fix = (float) ($sub['fix_amount'] ?? 0);
            if ($fix > 0 && $reqAmount > $fix) {
                $err = 'Amount cannot exceed fixed amount ₹' . number_format($fix, 2);
                if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => $err]); exit; }
                die(htmlspecialchars($err) . ' <a href="javascript:history.back()">Go Back</a>');
            }
        }
    }
}

$editId = (int) ($_POST['id'] ?? 0);
if ($editId > 0) {
    $conn = getDBConnection();
    $sets = [
        "user_id = {$userId}",
        "expense_date = '" . $conn->real_escape_string($data['expense_date']) . "'",
        "expense_category_id = " . (int) $data['expense_category_id'],
        "expense_subcategory_id = " . (int) $data['expense_subcategory_id'],
        "title = '" . $conn->real_escape_string($data['title']) . "'",
        "amount = " . number_format((float) $data['amount'], 2, '.', ''),
        "description = '" . $conn->real_escape_string($data['description']) . "'",
        "updated_by = " . (int) ($_SESSION['user_id'] ?? 0),
    ];
    if ($attachment !== '') {
        $sets[] = "attachment = '" . $conn->real_escape_string($attachment) . "'";
    } elseif (!empty($_POST['remove_attachment']) && $_POST['remove_attachment'] === '1') {
        $sets[] = "attachment = ''";
    }
    $ok = $conn->query("UPDATE expenses SET " . implode(', ', $sets) . " WHERE id = {$editId} AND status = 'active' AND approval_status = 'pending'");
    $result = ['ok' => (bool) $ok, 'id' => $editId];
    $msg = $ok ? 'Expense updated successfully.' : 'Failed to update.';
    $redirect = app_url('expense/index.php?msg=updated');
} else {
    $result = saveExpenseRecord($userId, $data, 'web');
    $msg = $result['ok'] ? 'Expense added successfully.' : ($result['error'] ?? 'Failed to save.');
    $redirect = app_url('expense/index.php?msg=added');
}

if ($ajax) {
    header('Content-Type: application/json');
    echo json_encode([
        'ok' => $result['ok'],
        'message' => $msg,
        'id' => $result['id'] ?? 0,
        'redirect' => $redirect,
    ]);
    exit;
}

if ($result['ok']) {
    header('Location: ' . $redirect);
} else {
    die(htmlspecialchars($msg) . ' <a href="javascript:history.back()">Go Back</a>');
}
exit;
