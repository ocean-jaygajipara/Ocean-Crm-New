<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/inventory_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
requireAccess('dispatch', 'add');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Invalid request.'], 405);
}

$warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
$productId = (int) ($_POST['product_id'] ?? 0);
$variantId = (int) ($_POST['variant_id'] ?? 0);
$qty = (float) ($_POST['quantity'] ?? 0);
$remark = trim((string) ($_POST['remark'] ?? ''));
$entryDate = normalizeDatePost($_POST['entry_date'] ?? date('Y-m-d'));
if ($entryDate === '') {
    $entryDate = date('Y-m-d');
}

if ($warehouseId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Warehouse is required.'], 400);
}
if ($productId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Product is required.'], 400);
}
if ($qty <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Quantity is required.'], 400);
}

if ($remark === '') {
    $remark = 'Added from Dispatch';
}

$result = saveProductStockHistory([
    'warehouse_id' => $warehouseId,
    'product_id' => $productId,
    'variant_id' => $variantId,
    'credit' => $qty,
    'debit' => 0,
    'entry_date' => $entryDate,
    'remark' => $remark,
]);

if (empty($result['ok'])) {
    jsonResponse([
        'ok' => false,
        'error' => (string) ($result['error'] ?? 'Unable to add stock.'),
    ], 400);
}

$stockMap = getWarehouseProductStockMap($warehouseId, [
    ['product_id' => $productId, 'variant_id' => $variantId],
]);
$key = $productId . ':' . $variantId;
$newQty = (float) ($stockMap[$key] ?? 0);

jsonResponse([
    'ok' => true,
    'error' => '',
    'qty' => $newQty,
    'label' => inventoryFormatQty($newQty),
    'message' => 'Stock added successfully.',
]);
