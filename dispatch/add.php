<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
requireAccess('dispatch', 'add');
ensureDispatchTables();

$id = 0;
$isEdit = false;
$formError = '';
if (!empty($_SESSION['dispatch_form_error'])) {
    $formError = (string) $_SESSION['dispatch_form_error'];
    unset($_SESSION['dispatch_form_error']);
}
$formFlash = [];
if (!empty($_SESSION['dispatch_form_flash']) && is_array($_SESSION['dispatch_form_flash'])) {
    $formFlash = $_SESSION['dispatch_form_flash'];
    unset($_SESSION['dispatch_form_flash']);
}

$row = [
    'id' => 0,
    'dispatch_no' => '',
    'dispatch_date' => date('Y-m-d'),
    'expected_dispatch_date' => '',
    'sales_order_id' => (int) ($_GET['sales_order_id'] ?? 0),
    'transport_by' => '',
    'transporter_detail' => '',
    'warehouse_id' => 0,
    'remarks' => '',
    'customer_name' => '',
    'company_name' => '',
    'phone' => '',
    'address' => '',
    'billing_address' => '',
    'shipping_address' => '',
    'state_id' => 0,
];
$dispatchItems = [];
$salesOrderNo = '';

$soId = (int) $row['sales_order_id'];
if ($soId <= 0) {
    $_SESSION['flash_error'] = 'Dispatches can only be created from a Sales Order. Use Create Dispatch on the Sales Order list.';
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}

$prefill = getDispatchPrefillFromSalesOrder($soId);
if (!$prefill) {
    $_SESSION['flash_error'] = 'Sales Order not found or inactive.';
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}
$row = array_merge($row, $prefill['row']);
$dispatchItems = $prefill['items'];
$salesOrderNo = (string) ($prefill['sales_order_no'] ?? '');
$dispatchProgress = $prefill['progress'] ?? getSalesOrderDispatchProgress($soId);
if ($salesOrderNo === '') {
    $_SESSION['flash_error'] = 'Sales Order not found.';
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}
if ($dispatchItems === []) {
    $_SESSION['flash_error'] = 'This Sales Order is already fully dispatched — no remaining quantity.';
    header('Location: ' . app_url('sales_order/view.php?id=' . $soId));
    exit;
}

if ($formFlash !== []) {
    foreach (['dispatch_date', 'expected_dispatch_date', 'transport_by', 'transporter_detail', 'warehouse_id', 'remarks'] as $k) {
        if (isset($formFlash[$k])) {
            $row[$k] = $formFlash[$k];
        }
    }
}

$warehouses = getActiveMasterRows('warehouses', 'sort_order ASC, name ASC');
$transportByOpts = getActiveMasterRows('transport_by', 'sort_order ASC, name ASC');
$transporterOpts = getActiveMasterRows('transporter_details', 'sort_order ASC, name ASC');

$pageTitle = 'Create Dispatch';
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
