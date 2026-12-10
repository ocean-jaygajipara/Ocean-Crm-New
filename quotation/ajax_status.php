<?php
/**
 * Quotation — quick sales status update from list (Sales Status master)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/quotation_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireLogin();
requireAccess('quotation', 'edit');
ensureQuotationTables();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'message' => 'Invalid method.'], 405);
}

$id = (int) ($_POST['id'] ?? 0);
$statusId = (int) ($_POST['status_id'] ?? 0);
$result = updateQuotationSalesStatus($id, $statusId, (int) ($_SESSION['user_id'] ?? 0));
if (empty($result['ok'])) {
    jsonResponse([
        'ok'      => false,
        'message' => (string) ($result['error'] ?? 'Update failed.'),
    ], 400);
}

jsonResponse([
    'ok'          => true,
    'message'     => 'Status updated.',
    'status_id'   => (int) ($result['status_id'] ?? $statusId),
    'status_name' => (string) ($result['status_name'] ?? ''),
    'next_url'    => (string) ($result['next_url'] ?? ''),
]);
