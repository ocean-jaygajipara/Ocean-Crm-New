<?php
/**
 * Inquiry — Save (add / update)
 * Normal form POST (no AJAX). Redirects back to list / form.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';

requireLogin();
ensureInquiryTables();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('inquiry/index.php'));
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id > 0) {
    requireAccess('inquiry', 'edit');
} else {
    requireAccess('inquiry', 'add');
}

$userId = (int) ($_SESSION['user_id'] ?? 0);

$uploadDir = __DIR__ . '/../storage/attachments/inquiry/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','pdf','doc','docx','xls','xlsx','csv','txt','zip','rar'];
    if (!in_array($ext, $allowed)) {
        $_SESSION['inquiry_form_error'] = 'Invalid file type. Allowed: ' . implode(', ', $allowed);
        $_SESSION['inquiry_form_flash'] = $_POST;
        $back = $id > 0 ? app_url('inquiry/edit.php?id=' . $id) : app_url('inquiry/add.php');
        header('Location: ' . $back);
        exit;
    }
    $newName = 'INQ_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . $newName)) {
        if ($id > 0) {
            $oldRow = function_exists('getInquiryRow') ? getInquiryRow($id) : null;
            $oldFile = trim((string) ($oldRow['attachment'] ?? ''));
            if ($oldFile !== '' && is_file($uploadDir . $oldFile)) {
                @unlink($uploadDir . $oldFile);
            }
        }
        $_POST['attachment'] = $newName;
    }
} elseif (!empty($_POST['remove_attachment']) && $id > 0) {
    $oldRow = function_exists('getInquiryRow') ? getInquiryRow($id) : null;
    $oldFile = trim((string) ($oldRow['attachment'] ?? ''));
    if ($oldFile !== '' && is_file($uploadDir . $oldFile)) {
        @unlink($uploadDir . $oldFile);
    }
    $_POST['attachment'] = '';
} else {
    unset($_POST['attachment']);
}

$result = saveInquiry($_POST, $id, $userId);
if (!empty($result['ok'])) {
    unset($_SESSION['inquiry_form_flash'], $_SESSION['inquiry_form_error']);
    $msg = $id > 0 ? 'updated' : 'added';
    header('Location: ' . app_url('inquiry/index.php?msg=' . $msg));
    exit;
}

$_SESSION['inquiry_form_error'] = (string) ($result['error'] ?? 'Save failed');
$_SESSION['inquiry_form_flash'] = $_POST;
$back = $id > 0
    ? app_url('inquiry/edit.php?id=' . $id)
    : app_url('inquiry/add.php');
header('Location: ' . $back);
exit;
