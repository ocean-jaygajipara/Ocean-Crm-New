<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permission_helper.php';
require_once __DIR__ . '/../../includes/inventory_helper.php';

requireLogin();
requireAccess('inventory', 'edit');
ensureInventoryTables();

$conn = getDBConnection();
$id = (int) ($_GET['id'] ?? 0);
$formError = '';

$res = $conn->query(
    "SELECT ps.*, w.name AS warehouse_name, p.name AS product_name, v.name AS variant_name
     FROM product_stock ps
     LEFT JOIN master_warehouses w ON w.id = ps.warehouse_id
     LEFT JOIN master_products p ON p.id = ps.product_id
     LEFT JOIN master_product_variants v ON v.id = ps.variant_id
     WHERE ps.id = {$id} AND ps.status = 'active'
     LIMIT 1"
);
$row = ($res && ($r = $res->fetch_assoc())) ? $r : null;
if (!$row) {
    header('Location: ' . app_url('inventory/product_stock/index.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = updateProductStockLimits($id, $_POST['min_stock'] ?? 0, $_POST['max_stock'] ?? 0);
    if (!empty($result['ok'])) {
        header('Location: ' . app_url('inventory/product_stock/index.php?msg=updated'));
        exit;
    }
    $formError = (string) ($result['error'] ?? 'Unable to save.');
    $row['min_stock'] = $_POST['min_stock'] ?? $row['min_stock'];
    $row['max_stock'] = $_POST['max_stock'] ?? $row['max_stock'];
}

$prodLabel = (string) ($row['product_name'] ?? '');
$varName = trim((string) ($row['variant_name'] ?? ''));
if ($varName !== '') {
    $prodLabel .= ' (' . $varName . ')';
}

$pageTitle = 'Edit Stock Limits';
$useSidebar = true;
$sidebarActive = 'product_stock';
require_once __DIR__ . '/../../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('inventory/product_stock/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Product Stock
        </a>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;">
                <i class="fa-solid fa-pen"></i>
            </div>
            <div>
                <h1>Edit Min / Max Stock</h1>
                <p><?php echo htmlspecialchars(($row['warehouse_name'] ?? '') . ' · ' . $prodLabel); ?></p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad" style="max-width:560px;">
        <?php if ($formError !== ''): ?>
        <div class="alert alert-danger" style="margin-bottom:16px;"><?php echo htmlspecialchars($formError); ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <div class="form-group">
                <label>Available Stock Qty</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars(inventoryFormatQty($row['qty'] ?? 0)); ?>" readonly>
            </div>
            <div class="crm-row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="min_stock">Min Stock</label>
                        <input type="number" step="0.001" min="0" id="min_stock" name="min_stock" class="form-control"
                               value="<?php echo htmlspecialchars((string) ($row['min_stock'] ?? '0')); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="max_stock">Max Stock</label>
                        <input type="number" step="0.001" min="0" id="max_stock" name="max_stock" class="form-control"
                               value="<?php echo htmlspecialchars((string) ($row['max_stock'] ?? '0')); ?>" required>
                    </div>
                </div>
            </div>
            <div class="form-actions" style="margin-top:12px;">
                <button type="submit" class="btn-primary"><i class="fa-solid fa-check"></i> Save</button>
                <a href="<?php echo app_url('inventory/product_stock/index.php'); ?>" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
