<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/inventory_helper.php';

requireLogin();
requireAccess('dispatch', 'add');

$warehouseId = (int) ($_GET['warehouse_id'] ?? $_POST['warehouse_id'] ?? 0);
$raw = $_GET['items'] ?? $_POST['items'] ?? '[]';
if (is_string($raw)) {
    $decoded = json_decode($raw, true);
} else {
    $decoded = $raw;
}
if (!is_array($decoded)) {
    $decoded = [];
}

$pairs = [];
foreach ($decoded as $it) {
    if (!is_array($it)) {
        continue;
    }
    $pid = (int) ($it['product_id'] ?? 0);
    if ($pid <= 0) {
        continue;
    }
    $pairs[] = [
        'product_id' => $pid,
        'variant_id' => (int) ($it['variant_id'] ?? 0),
    ];
}

$stock = getWarehouseProductStockMap($warehouseId, $pairs);
$out = [];
foreach ($stock as $key => $qty) {
    $out[$key] = [
        'qty' => (float) $qty,
        'label' => inventoryFormatQty($qty),
    ];
}

jsonResponse([
    'ok' => true,
    'warehouse_id' => $warehouseId,
    'stock' => $out,
]);
