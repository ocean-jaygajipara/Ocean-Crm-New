<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireLogin();
requireAccess('dispatch', 'view');
ensureDispatchTables();

$canDelete = canAccess('dispatch', 'delete');
$salesStatusOpts = getSalesStatusList('dispatch');

$pageTitle = 'Dispatch';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'dispatch';
require_once __DIR__ . '/../includes/header.php';

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'added'    => 'Dispatch added successfully.',
        'updated'  => 'Dispatch updated successfully.',
        'deleted'  => 'Dispatch deleted. Stock returned to warehouse.',
        'restored' => 'Dispatch restored successfully.',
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
            <button type="button" class="crm-tool-btn" id="dispatchFilterToggle" title="Filters" aria-expanded="false" aria-controls="dispatchFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0284c7;">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div>
                <h1>Dispatch</h1>
                <p>Dispatches can only be created from a Sales Order</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="dispatchFilterCard" hidden>
        <form id="dispatchFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_q">Search</label>
                        <input type="text" id="flt_q" name="q" class="form-control" placeholder="Dispatch / SO / Customer">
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
                    <button type="button" class="btn-secondary" id="dispatchFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="dispatchTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Dispatch No</th>
                        <th>Date</th>
                        <th>Sales Order</th>
                        <th>Customer</th>
                        <th>Warehouse</th>
                        <th>Qty</th>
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
    window.DISPATCH_AJAX_URL = <?php echo json_encode(app_url('dispatch/ajax_list.php')); ?>;
    window.DISPATCH_STATUS_URL = <?php echo json_encode(app_url('dispatch/ajax_status.php')); ?>;
    window.DISPATCH_CAN_EDIT = <?php echo canAccess('dispatch', 'edit') ? 'true' : 'false'; ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/dispatch_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
