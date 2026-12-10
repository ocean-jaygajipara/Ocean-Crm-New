<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';

requireLogin();
requireAccess('dispatch', 'edit');
ensureDispatchTables();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = true;
$formError = '';
if (!empty($_SESSION['dispatch_form_error'])) {
    $formError = (string) $_SESSION['dispatch_form_error'];
    unset($_SESSION['dispatch_form_error']);
}

$row = getDispatchRow($id);
if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
    header('Location: ' . app_url('dispatch/index.php'));
    exit;
}
if (!isDispatchPendingStatus((int) ($row['sales_status_id'] ?? 0))) {
    $_SESSION['flash_error'] = 'Only Pending dispatches can be edited.';
    header('Location: ' . app_url('dispatch/view.php?id=' . $id));
    exit;
}
$dispatchItems = getDispatchItems($id);
$salesOrderNo = '';
$dispatchProgress = [];
$so = getSalesOrderRow((int) ($row['sales_order_id'] ?? 0));
if ($so) {
    $salesOrderNo = (string) ($so['sales_order_no'] ?? '');
    $dispatchProgress = getSalesOrderDispatchProgress((int) $so['id']);
    // Map ordered/done for edit display
    $map = getDispatchedQtyMapBySalesOrder((int) $so['id']);
    foreach ($dispatchItems as &$dit) {
        $sid = (int) ($dit['sales_order_item_id'] ?? 0);
        $thisQty = (float) ($dit['qty'] ?? 0);
        $doneAll = (float) ($map[$sid] ?? 0);
        // Ordered from SO item
        $ord = 0.0;
        $ores = getDBConnection()->query('SELECT qty FROM sales_order_items WHERE id = ' . $sid . ' LIMIT 1');
        if ($ores && ($orow = $ores->fetch_assoc())) {
            $ord = (float) ($orow['qty'] ?? 0);
        }
        $dit['ordered_qty'] = $ord;
        $dit['dispatched_qty'] = max(0, $doneAll - $thisQty); // others only
        $dit['remaining_qty'] = round(max(0, $ord - ($doneAll - $thisQty)), 3);
    }
    unset($dit);
}

$warehouses = getActiveMasterRows('warehouses', 'sort_order ASC, name ASC');
$transportByOpts = getActiveMasterRows('transport_by', 'sort_order ASC, name ASC');
$transporterOpts = getActiveMasterRows('transporter_details', 'sort_order ASC, name ASC');

$pageTitle = 'Edit Dispatch';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5.css',
];
$useSidebar = true;
$sidebarActive = 'dispatch';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_form.php';
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5.umd.js',
    'assets/js/dispatch_form.js',
];
require_once __DIR__ . '/../includes/footer.php';
