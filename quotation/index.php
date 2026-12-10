<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/quotation_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireLogin();
requireAccess('quotation', 'view');
ensureQuotationTables();

$canAdd = canAccess('quotation', 'add');
$canDelete = canAccess('quotation', 'delete');
$salesStatusOpts = getSalesStatusList('quotation');

$pageTitle = 'Quotation';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'quotation';
require_once __DIR__ . '/../includes/header.php';

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'added'    => 'Quotation added successfully.',
        'updated'  => 'Quotation updated successfully.',
        'deleted'  => 'Quotation deleted successfully.',
        'restored' => 'Quotation restored successfully.',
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
            <button type="button" class="crm-tool-btn" id="quotationFilterToggle" title="Filters" aria-expanded="false" aria-controls="quotationFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="quotationSettingsMenu">
                <button type="button" class="crm-tool-btn" id="quotationSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="quotationExportExcel" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="quotationPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <?php if ($canAdd): ?>
            <a href="<?php echo app_url('quotation/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Quotation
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
                <h1>Quotation</h1>
                <p>Quotes with product items &amp; totals</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="quotationFilterCard" hidden>
        <form id="quotationFilterForm" class="crm-filter-bar" autocomplete="off">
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
                    <button type="button" class="btn-secondary" id="quotationFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="quotationTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Quotation No</th>
                        <th>Date</th>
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
        added: 'Quotation added successfully.',
        updated: 'Quotation updated successfully.',
        deleted: 'Quotation deleted successfully.',
        restored: 'Quotation restored successfully.'
    };
    window.QUOTATION_AJAX_URL = <?php echo json_encode(app_url('quotation/ajax_list.php')); ?>;
    window.QUOTATION_STATUS_URL = <?php echo json_encode(app_url('quotation/ajax_status.php')); ?>;
    window.QUOTATION_CAN_EDIT = <?php echo canAccess('quotation', 'edit') ? 'true' : 'false'; ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/quotation_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
