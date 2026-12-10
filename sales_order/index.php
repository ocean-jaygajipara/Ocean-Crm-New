<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireLogin();
requireAccess('sales_order', 'view');
ensureSalesOrderTables();

$canAdd = canAccess('sales_order', 'add');
$canDelete = canAccess('sales_order', 'delete');
$salesStatusOpts = getSalesStatusList('sales_order');

$pageTitle = 'Sales Order';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'sales_order';
require_once __DIR__ . '/../includes/header.php';

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'added'    => 'Sales Order added successfully.',
        'updated'  => 'Sales Order updated successfully.',
        'deleted'  => 'Sales Order deleted successfully.',
        'restored' => 'Sales Order restored successfully.',
    ];
    $toastMsg = $map[$_GET['msg']] ?? '';
}
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button" class="crm-tool-btn" id="salesOrderFilterToggle" title="Filters" aria-expanded="false" aria-controls="salesOrderFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="salesOrderSettingsMenu">
                <button type="button" class="crm-tool-btn" id="salesOrderSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="salesOrderExportExcel" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="salesOrderPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <?php if ($canAdd): ?>
            <a href="<?php echo app_url('sales_order/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Sales Order
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <h1>Sales Order</h1>
                <p>Sales orders with product items &amp; totals</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="salesOrderFilterCard" hidden>
        <form id="salesOrderFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_q">Search</label>
                        <input type="text" id="flt_q" name="q" class="form-control" placeholder="No / Name / Phone / Email">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_sales_status_id">Status</label>
                        <select id="flt_sales_status_id" name="sales_status_id" class="form-control">
                            <option value="">All Status</option>
                            <?php foreach ($salesStatusOpts as $st): ?>
                            <option value="<?php echo (int) ($st['id'] ?? 0); ?>"><?php echo htmlspecialchars((string) ($st['name'] ?? '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="salesOrderFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="salesOrderTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Sales Order No</th>
                        <th>Date</th>
                        <th>Quotation No</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>
<script>
    window.CRM_TOAST_MSG = <?php echo json_encode($toastMsg); ?>;
    window.CRM_TOAST_MAP = {
        added: 'Sales Order added successfully.',
        updated: 'Sales Order updated successfully.',
        deleted: 'Sales Order deleted successfully.',
        restored: 'Sales Order restored successfully.'
    };
    window.SO_AJAX_URL = <?php echo json_encode(app_url('sales_order/ajax_list.php')); ?>;
    window.SO_STATUS_URL = <?php echo json_encode(app_url('sales_order/ajax_status.php')); ?>;
    window.SO_CAN_EDIT = <?php echo canAccess('sales_order', 'edit') ? 'true' : 'false'; ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/sales_order_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
