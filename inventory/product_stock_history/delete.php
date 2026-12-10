<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permission_helper.php';
require_once __DIR__ . '/../../includes/inventory_helper.php';

requireLogin();
requireAccess('inventory', 'delete');
ensureInventoryTables();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$result = softDeleteProductStockHistory($id);
$ok = !empty($result['ok']);
$isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($isAjax) {
    jsonResponse([
        'ok' => $ok,
        'message' => $ok
            ? (string) ($result['message'] ?? 'Stock history soft-deleted. Stock reversed.')
            : (string) ($result['error'] ?? 'Unable to delete.'),
    ], $ok ? 200 : 400);
}

if ($ok) {
    header('Location: ' . app_url('inventory/product_stock_history/index.php?msg=deleted'));
    exit;
}

$_SESSION['flash_error'] = (string) ($result['error'] ?? 'Unable to delete.');
header('Location: ' . app_url('inventory/product_stock_history/index.php'));
exit;
