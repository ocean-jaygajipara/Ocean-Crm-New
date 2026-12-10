<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/customer_helper.php';
require_once __DIR__ . '/../includes/settings.php';

requireLogin();
requireAccess('sales_order', 'add');
ensureSalesOrderTables();
ensureCustomerTables();

$id = 0;
$isEdit = false;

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

$row = [
    'id' => 0,
    'sales_order_no' => '',
    'sales_order_date' => date('Y-m-d'),
    'inquiry_id' => (int) ($_GET['inquiry_id'] ?? 0),
    'quotation_id' => (int) ($_GET['quotation_id'] ?? 0),
    'customer_id' => (int) ($_GET['customer_id'] ?? 0),
    'transport_by' => '',
    'transporter_detail' => '',
    'terms_conditions' => '',
    'remarks' => '',
    'grand_total' => 0,
];

$salesOrderItems = [];
$fromQuotationNo = '';

// Prefill from Quotation (Convert Quotation → Sales Order)
$quoId = (int) $row['quotation_id'];
if ($quoId > 0) {
    $prefill = getSalesOrderPrefillFromQuotation($quoId);
    if ($prefill) {
        $row = array_merge($row, $prefill['row']);
        $salesOrderItems = $prefill['items'];
        $fromQuotationNo = (string) ($prefill['quotation_no'] ?? '');
    } else {
        $row['quotation_id'] = 0;
        if ($formError === '') {
            $formError = 'Quotation not found or you cannot convert it.';
        }
    }
}

// Prefill from inquiry → linked / converted customer (only if not from quotation)
$inqId = (int) $row['inquiry_id'];
if ($quoId <= 0 && $inqId > 0 && function_exists('getInquiryRow')) {
    $inq = getInquiryRow($inqId);
    if ($inq && dbIsStatusActive($inq['status'] ?? 0)) {
        $cid = (int) ($inq['customer_id'] ?? 0);
        if ($cid <= 0) {
            $conn = getDBConnection();
            $cres = $conn->query(
                'SELECT id FROM customers WHERE inquiry_id = ' . $inqId . " AND status = 'active' ORDER BY id DESC LIMIT 1"
            );
            if ($cres && ($crow = $cres->fetch_assoc())) {
                $cid = (int) ($crow['id'] ?? 0);
            }
        }
        if ($cid > 0) {
            $row['customer_id'] = $cid;
        }
        $row['remarks'] = (string) ($inq['requirement_details'] ?? '');
        $inqProducts = function_exists('getInquiryProducts') ? getInquiryProducts($inqId) : [];
        $opts = getSalesOrderProductOptions();
        foreach ($inqProducts as $ip) {
            $pid = (int) ($ip['product_id'] ?? 0);
            $rate = isset($opts[$pid]) ? (float) $opts[$pid]['price'] : 0;
            $qty = (float) ($ip['qty'] ?? 1);
            $salesOrderItems[] = [
                'product_id' => $pid,
                'hsn' => isset($opts[$pid]) ? (string) ($opts[$pid]['hsn'] ?? '') : '',
                'unit' => isset($opts[$pid]) ? (string) ($opts[$pid]['unit'] ?? '') : '',
                'qty' => $qty,
                'rate' => $rate,
                'amount' => round($qty * $rate, 2),
                'requirements' => (string) ($ip['requirements'] ?? ''),
            ];
        }
    }
}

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
$productOptions = getSalesOrderProductOptions();

$pageTitle = 'Add Sales Order';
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
    </div>
    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;"><i class="fa-solid fa-file-circle-plus"></i></div>
            <div>
                <h1>Add Sales Order</h1>
                <p><?php echo $fromQuotationNo !== ''
                    ? 'Converted from Quotation ' . htmlspecialchars($fromQuotationNo)
                    : 'Select customer &amp; add product items'; ?></p>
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
