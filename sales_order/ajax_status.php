<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';

requireLogin();
requireAccess('sales_order', 'edit');

$id = (int) ($_POST['id'] ?? 0);
$statusId = (int) ($_POST['status_id'] ?? 0);
$result = updateSalesOrderSalesStatus($id, $statusId);
jsonResponse($result, !empty($result['ok']) ? 200 : 400);
