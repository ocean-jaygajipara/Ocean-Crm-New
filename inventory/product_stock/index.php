<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permission_helper.php';
require_once __DIR__ . '/../../includes/inventory_helper.php';
require_once __DIR__ . '/../../includes/master_helper.php';

requireLogin();
requireAccess('inventory', 'view');
ensureInventoryTables();

$pageTitle = 'Product Stock';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'product_stock';
require_once __DIR__ . '/../../includes/header.php';

$warehouses = getActiveMasterRows('warehouses', 'sort_order ASC, name ASC');
$categories = getActiveMasterRows('product_categories', 'sort_order ASC, name ASC');

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'updated' => 'Stock limits updated successfully.',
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
            <button type="button" class="crm-tool-btn is-active" id="stockFilterToggle" title="Filters" aria-expanded="true" aria-controls="stockFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
                <h1>Product Stock</h1>
                <p>Available stock by warehouse &amp; product</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="stockFilterCard">
        <form id="stockFilterForm" class="crm-filter-bar" autocomplete="off">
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
                        <label for="flt_q">Search</label>
                        <input type="text" id="flt_q" name="q" class="form-control" placeholder="Product / Code / Warehouse">
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="stockFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="productStockTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Warehouse Name</th>
                        <th>Product Category</th>
                        <th>Product Sub Category</th>
                        <th>Product Name</th>
                        <th>Product Code</th>
                        <th>Available Stock Qty</th>
                        <th>Min Stock</th>
                        <th>Max Stock</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>
<script>
    window.CRM_TOAST_MSG = <?php echo json_encode($toastMsg); ?>;
    window.PRODUCT_STOCK_AJAX_URL = <?php echo json_encode(app_url('inventory/product_stock/ajax_list.php')); ?>;
    window.INVENTORY_OPTIONS_URL = <?php echo json_encode(app_url('inventory/ajax_options.php')); ?>;
    window.PRODUCT_STOCK_CAN_EDIT = <?php echo canAccess('inventory', 'edit') ? 'true' : 'false'; ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/product_stock_list.js',
];
require_once __DIR__ . '/../../includes/footer.php';
