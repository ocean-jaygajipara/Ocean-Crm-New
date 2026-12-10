<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permission_helper.php';
require_once __DIR__ . '/../../includes/inventory_helper.php';
require_once __DIR__ . '/../../includes/master_helper.php';

requireLogin();
requireAccess('inventory', 'view');
ensureInventoryTables();

$canAdd = canAccess('inventory', 'add');
$canDelete = canAccess('inventory', 'delete');

$pageTitle = 'Product Stock History';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'product_stock_history';
require_once __DIR__ . '/../../includes/header.php';

$warehouses = getActiveMasterRows('warehouses', 'sort_order ASC, name ASC');
$categories = getActiveMasterRows('product_categories', 'sort_order ASC, name ASC');

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'added'    => 'Stock history added successfully.',
        'deleted'  => 'Stock history soft-deleted. Stock reversed.',
        'restored' => 'Stock history restored successfully.',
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
            <button type="button" class="crm-tool-btn" id="stockHistFilterToggle" title="Filters" aria-expanded="false" aria-controls="stockHistFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <?php if ($canAdd): ?>
            <a href="<?php echo app_url('inventory/product_stock_history/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Stock Entry
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0369a1;">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <h1>Product Stock History</h1>
                <p>Credit / debit movements by warehouse</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="stockHistFilterCard" hidden>
        <form id="stockHistFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_warehouse_id">Warehouse</label>
                        <select id="flt_warehouse_id" name="warehouse_id" class="form-control">
                            <option value="">All Warehouses</option>
                            <?php foreach ($warehouses as $w): ?>
                            <option value="<?php echo (int) $w['id']; ?>"><?php echo htmlspecialchars($w['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_product_category_id">Product Category</label>
                        <select id="flt_product_category_id" name="product_category_id" class="form-control">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int) $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_product_subcategory_id">Product Sub Category</label>
                        <select id="flt_product_subcategory_id" name="product_subcategory_id" class="form-control">
                            <option value="">All Sub Categories</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_product_id">Product</label>
                        <select id="flt_product_id" name="product_id" class="form-control">
                            <option value="">All Products</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_date_from">Date From</label>
                        <input type="date" id="flt_date_from" name="date_from" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_date_to">Date To</label>
                        <input type="date" id="flt_date_to" name="date_to" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_q">Search</label>
                        <input type="text" id="flt_q" name="q" class="form-control" placeholder="Product / Remark">
                    </div>
                </div>
                <?php if ($canDelete): ?>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_record_status">Status</label>
                        <select id="flt_record_status" name="record_status" class="form-control">
                            <option value="all">All</option>
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="stockHistFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="productStockHistoryTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Warehouse</th>
                        <th>Product Category</th>
                        <th>Product Sub Category</th>
                        <th>Product (Variant)</th>
                        <th>Quantity</th>
                        <th>Credit</th>
                        <th>Debit</th>
                        <th>Date</th>
                        <th>Remark</th>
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
    window.STOCK_HISTORY_AJAX_URL = <?php echo json_encode(app_url('inventory/product_stock_history/ajax_list.php')); ?>;
    window.INVENTORY_OPTIONS_URL = <?php echo json_encode(app_url('inventory/ajax_options.php')); ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/product_stock_history_list.js',
];
require_once __DIR__ . '/../../includes/footer.php';
