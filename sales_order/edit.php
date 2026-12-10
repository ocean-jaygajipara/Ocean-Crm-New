<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/customer_helper.php';
require_once __DIR__ . '/../includes/settings.php';

requireLogin();
requireAccess('sales_order', 'edit');
ensureSalesOrderTables();
ensureCustomerTables();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}

$row = getSalesOrderRow($id);
if (!$row || !canAccessSalesOrderRecord($row) || !dbIsStatusActive($row['status'] ?? 0)) {
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}
if (!isSalesOrderPendingStatus((int) ($row['sales_status_id'] ?? 0))) {
    $_SESSION['flash_error'] = 'Only Pending sales orders can be edited.';
    header('Location: ' . app_url('sales_order/view.php?id=' . $id));
    exit;
}

$isEdit = true;
$formError = '';
if (!empty($_SESSION['sales_order_form_error'])) {
    $formError = (string) $_SESSION['sales_order_form_error'];
    unset($_SESSION['sales_order_form_error']);
}
$formFlash = [];
if (!empty($_SESSION['sales_order_form_flash']) && is_array($_SESSION['sales_order_form_flash'])) {
    $formFlash = $_SESSION['sales_order_form_flash'];
    unset($_SESSION['sales_order_form_flash']);
}

$salesOrderItems = getSalesOrderItems($id);

if ($formFlash !== []) {
    foreach ($formFlash as $k => $v) {
        if (in_array($k, ['id', 'product_id', 'hsn', 'unit', 'qty', 'rate', 'line_requirements'], true)) {
            continue;
        }
        $row[$k] = $v;
    }
    $flashPids = $formFlash['product_id'] ?? [];
    $flashHsns = $formFlash['hsn'] ?? [];
    $flashUnits = $formFlash['unit'] ?? [];
    $flashQtys = $formFlash['qty'] ?? [];
    $flashRates = $formFlash['rate'] ?? [];
    $flashReqs = $formFlash['line_requirements'] ?? [];
    if (is_array($flashPids) && $flashPids !== []) {
        $salesOrderItems = [];
        foreach ($flashPids as $i => $pid) {
            $qty = isset($flashQtys[$i]) ? (float) $flashQtys[$i] : 1;
            $rate = isset($flashRates[$i]) ? (float) $flashRates[$i] : 0;
            $salesOrderItems[] = [
                'product_id' => (int) $pid,
                'hsn' => isset($flashHsns[$i]) ? (string) $flashHsns[$i] : '',
                'unit' => isset($flashUnits[$i]) ? (string) $flashUnits[$i] : '',
                'qty' => $qty,
                'rate' => $rate,
                'amount' => round($qty * $rate, 2),
                'requirements' => isset($flashReqs[$i]) ? (string) $flashReqs[$i] : '',
            ];
        }
    }
}

$customerOptions = getSalesOrderCustomerOptions();
// Keep currently selected customer even if inactive
$selCid = (int) ($row['customer_id'] ?? 0);
if ($selCid > 0 && !isset($customerOptions[$selCid])) {
    $cust = getCustomerRow($selCid);
    if ($cust) {
        $name = trim((string) ($cust['customer_name'] ?? ''));
        $code = trim((string) ($cust['customer_code'] ?? ''));
        $label = ($name !== '' ? $name : ('#' . $selCid)) . ($code !== '' ? ' (' . $code . ')' : '') . ' [Inactive]';
        $customerOptions[$selCid] = [
            'label'   => $label,
            'name'    => $name,
            'company' => trim((string) ($cust['company_name'] ?? '')),
            'phone'   => trim((string) ($cust['phone'] ?? '')),
            'email'   => trim((string) ($cust['email'] ?? '')),
            'code'    => $code,
        ];
    }
}

$productOptions = getSalesOrderProductOptions();

$pageTitle = 'Edit Sales Order';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5.css',
];
$useSidebar = true;
$sidebarActive = 'sales_order';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('sales_order/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Sales Order
        </a>
        <a href="<?php echo app_url('sales_order/view.php?id=' . $id); ?>" class="btn-secondary">
            <i class="fa-solid fa-eye"></i> View
        </a>
    </div>
    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;"><i class="fa-solid fa-pen-to-square"></i></div>
            <div>
                <h1>Edit Sales Order</h1>
                <p><?php echo htmlspecialchars((string) ($row['sales_order_no'] ?? '')); ?></p>
            </div>
        </div>
    </div>
    <div class="data-card data-card-pad">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5.umd.js',
    'assets/js/sales_order_form.js',
];
require_once __DIR__ . '/../includes/footer.php';
