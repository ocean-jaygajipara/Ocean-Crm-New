<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';

requireLogin();
ensureSalesOrderTables();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    requireAccess('sales_order', 'edit');
    $existing = getSalesOrderRow($id);
    if (!$existing || !canAccessSalesOrderRecord($existing) || !dbIsStatusActive($existing['status'] ?? 0)) {
        header('Location: ' . app_url('sales_order/index.php'));
        exit;
    }
} else {
    requireAccess('sales_order', 'add');
}

$result = saveSalesOrder($_POST, $id, (int) ($_SESSION['user_id'] ?? 0));
if (!$result['ok']) {
    $_SESSION['sales_order_form_error'] = (string) ($result['error'] ?? 'Save failed.');
    $_SESSION['sales_order_form_flash'] = $_POST;
    if ($id > 0) {
        $redir = app_url('sales_order/edit.php?id=' . $id);
    } else {
        $quoId = (int) ($_POST['quotation_id'] ?? 0);
        $redir = $quoId > 0
            ? app_url('sales_order/add.php?quotation_id=' . $quoId)
            : app_url('sales_order/add.php');
    }
    header('Location: ' . $redir);
    exit;
}

$msg = $id > 0 ? 'updated' : 'added';
header('Location: ' . app_url('sales_order/index.php?msg=' . $msg));
exit;
