<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';

requireLogin();

$id = (int) ($_POST['id'] ?? 0);
$salesOrderId = (int) ($_POST['sales_order_id'] ?? 0);
if ($id > 0) {
    requireAccess('dispatch', 'edit');
} else {
    requireAccess('dispatch', 'add');
    if ($salesOrderId <= 0) {
        $_SESSION['flash_error'] = 'Dispatch only from Sales Order.';
        header('Location: ' . app_url('sales_order/index.php'));
        exit;
    }
}

$result = saveDispatch($_POST, $id);
if (!empty($result['ok'])) {
    $msg = $id > 0 ? 'updated' : 'added';
    header('Location: ' . app_url('dispatch/index.php?msg=' . $msg));
    exit;
}

$_SESSION['dispatch_form_error'] = (string) ($result['error'] ?? 'Unable to save.');
$_SESSION['dispatch_form_flash'] = $_POST;
$back = $id > 0
    ? app_url('dispatch/edit.php?id=' . $id)
    : app_url('dispatch/add.php?sales_order_id=' . (int) ($_POST['sales_order_id'] ?? 0));
header('Location: ' . $back);
exit;
