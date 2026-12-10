<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permission_helper.php';
require_once __DIR__ . '/../../includes/inventory_helper.php';
require_once __DIR__ . '/../../includes/master_helper.php';
require_once __DIR__ . '/../../includes/date_helper.php';

requireLogin();
requireAccess('inventory', 'add');
ensureInventoryTables();

$warehouses = getActiveMasterRows('warehouses', 'sort_order ASC, name ASC');
$categories = getActiveMasterRows('product_categories', 'sort_order ASC, name ASC');
$products = getActiveMasterRows('products', 'name ASC');

$formError = '';
$flash = [
    'warehouse_id' => (int) ($_GET['warehouse_id'] ?? 0),
    'product_category_id' => 0,
    'product_subcategory_id' => 0,
    'product_id' => 0,
    'quantity' => '',
    'entry_date' => date('Y-m-d'),
    'remark' => '',
];

$saveAndNext = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saveAndNext = isset($_POST['save_next']);
    $flash['warehouse_id'] = (int) ($_POST['warehouse_id'] ?? 0);
    $flash['product_category_id'] = (int) ($_POST['product_category_id'] ?? 0);
    $flash['product_subcategory_id'] = (int) ($_POST['product_subcategory_id'] ?? 0);
    $flash['product_id'] = (int) ($_POST['product_id'] ?? 0);
    $flash['quantity'] = trim((string) ($_POST['quantity'] ?? ''));
    $flash['entry_date'] = normalizeDatePost($_POST['entry_date'] ?? date('Y-m-d'));
    $flash['remark'] = trim((string) ($_POST['remark'] ?? ''));

    if ($flash['entry_date'] === '') {
        $flash['entry_date'] = date('Y-m-d');
    }

    // Product select → auto fill category / subcategory from master_products
    if ($flash['product_id'] > 0 && ($flash['product_category_id'] <= 0 || $flash['product_subcategory_id'] <= 0)) {
        $conn = getDBConnection();
        $pres = $conn->query(
            'SELECT product_category_id, product_subcategory_id
             FROM master_products
             WHERE id = ' . (int) $flash['product_id'] . " AND status = 'active' LIMIT 1"
        );
        if ($pres && ($prow = $pres->fetch_assoc())) {
            if ($flash['product_category_id'] <= 0) {
                $flash['product_category_id'] = (int) ($prow['product_category_id'] ?? 0);
            }
            if ($flash['product_subcategory_id'] <= 0) {
                $flash['product_subcategory_id'] = (int) ($prow['product_subcategory_id'] ?? 0);
            }
        }
    }

    if ($flash['warehouse_id'] <= 0) {
        $formError = 'Warehouse is required.';
    } elseif ($flash['product_id'] <= 0) {
        $formError = 'Product is required.';
    } elseif ($flash['product_category_id'] <= 0) {
        $formError = 'Product Category is required.';
    } elseif ($flash['product_subcategory_id'] <= 0) {
        $formError = 'Product Sub Category is required.';
    } elseif ((float) $flash['quantity'] <= 0) {
        $formError = 'Quantity is required.';
    } else {
        $qty = (float) $flash['quantity'];
        $result = saveProductStockHistory([
            'warehouse_id' => $flash['warehouse_id'],
            'product_id' => $flash['product_id'],
            'variant_id' => 0,
            'credit' => $qty,
            'debit' => 0,
            'entry_date' => $flash['entry_date'],
            'remark' => $flash['remark'],
        ]);
        if (!empty($result['ok'])) {
            if ($saveAndNext) {
                header('Location: ' . app_url('inventory/product_stock_history/add.php?msg=added'));
                exit;
            }
            header('Location: ' . app_url('inventory/product_stock_history/index.php?msg=added'));
            exit;
        }
        $formError = (string) ($result['error'] ?? 'Unable to save stock entry.');
    }
}

$toastMsg = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'added') {
    $toastMsg = 'Stock entry saved. Add next entry.';
}

$productOptionsJson = [];
foreach ($products as $p) {
    $pLabel = (string) ($p['name'] ?? '');
    $pCode = trim((string) ($p['code'] ?? ''));
    if ($pCode !== '') {
        $pLabel .= ' [' . $pCode . ']';
    }
    $productOptionsJson[] = [
        'id' => (int) $p['id'],
        'name' => $pLabel,
        'category_id' => (int) ($p['product_category_id'] ?? 0),
        'subcategory_id' => (int) ($p['product_subcategory_id'] ?? 0),
    ];
}

$pageTitle = 'Create Product Stock History';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'product_stock_history';
require_once __DIR__ . '/../../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <div class="crm-breadcrumb">
            <a href="<?php echo app_url('dashboard.php'); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo app_url('inventory/product_stock_history/index.php'); ?>">Product Stock History</a>
            <span>/</span>
            <span>Create Product Stock History</span>
        </div>
        <a href="<?php echo app_url('inventory/product_stock_history/index.php'); ?>" class="btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <div class="form-page-card master-form-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0369a1;">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div>
                    <h1>Create Product Stock History</h1>
                    <p>Add stock quantity for warehouse &amp; product</p>
                </div>
            </div>
        </div>

        <?php if ($formError !== ''): ?>
        <div class="alert alert-danger" style="margin:0 0 16px;"><?php echo htmlspecialchars($formError); ?></div>
        <?php endif; ?>

        <form method="POST" id="stockEntryForm" class="employee-form master-form" autocomplete="off">
            <div class="form-section">
                <div class="form-grid form-grid-3">
                    <div class="form-group">
                        <label for="warehouse_id">Warehouse <span class="req">*</span></label>
                        <select id="warehouse_id" name="warehouse_id" class="form-control" required>
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouses as $w): ?>
                            <option value="<?php echo (int) $w['id']; ?>" <?php echo ((int) $flash['warehouse_id'] === (int) $w['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($w['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="product_category_id">Product Category <span class="req">*</span></label>
                        <select id="product_category_id" name="product_category_id" class="form-control" required>
                            <option value="">Select Product Category</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int) $c['id']; ?>" <?php echo ((int) $flash['product_category_id'] === (int) $c['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="product_subcategory_id">Product Sub Category <span class="req">*</span></label>
                        <select id="product_subcategory_id" name="product_subcategory_id" class="form-control" required>
                            <option value="">Select Product Subcategory</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="product_id">Product <span class="req">*</span></label>
                        <select id="product_id" name="product_id" class="form-control" required>
                            <option value="">Select Product</option>
                            <?php foreach ($productOptionsJson as $p): ?>
                            <option value="<?php echo (int) $p['id']; ?>"
                                data-category-id="<?php echo (int) $p['category_id']; ?>"
                                data-subcategory-id="<?php echo (int) $p['subcategory_id']; ?>"
                                <?php echo ((int) $flash['product_id'] === (int) $p['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Quantity <span class="req">*</span></label>
                        <input type="number" step="0.001" min="0.001" id="quantity" name="quantity" class="form-control"
                               value="<?php echo htmlspecialchars($flash['quantity']); ?>" required placeholder="Enter Quantity">
                    </div>

                    <div class="form-group">
                        <label for="entry_date">Date <span class="req">*</span></label>
                        <input type="text" id="entry_date" name="entry_date" class="form-control js-date" required
                               value="<?php echo htmlspecialchars(dateInputValue($flash['entry_date'])); ?>"
                               placeholder="DD-MM-YYYY">
                    </div>

                    <div class="form-group full">
                        <label for="remark">Remark</label>
                        <textarea id="remark" name="remark" class="form-control" rows="3"
                                  placeholder="Enter Remark"><?php echo htmlspecialchars($flash['remark']); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="justify-content:center;gap:10px;">
                <button type="submit" name="submit" value="1" class="btn-primary" style="background:#16a34a;border-color:#16a34a;">
                    <i class="fa-solid fa-check"></i> Submit
                </button>
                <button type="submit" name="save_next" value="1" class="btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save &amp; Next
                </button>
                <a href="<?php echo app_url('inventory/product_stock_history/index.php'); ?>" class="btn-secondary" style="background:#dc2626;border-color:#dc2626;color:#fff;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</main>
<script>
    window.CRM_TOAST_MSG = <?php echo json_encode($toastMsg); ?>;
    window.INVENTORY_OPTIONS_URL = <?php echo json_encode(app_url('inventory/ajax_options.php')); ?>;
    window.STOCK_PRODUCTS = <?php echo json_encode($productOptionsJson); ?>;
    window.STOCK_FORM_PREFILL = <?php echo json_encode([
        'product_category_id' => (int) $flash['product_category_id'],
        'product_subcategory_id' => (int) $flash['product_subcategory_id'],
        'product_id' => (int) $flash['product_id'],
        'variant_id' => 0,
    ]); ?>;
</script>
<?php
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/product_stock_history_form.js',
];
require_once __DIR__ . '/../../includes/footer.php';
