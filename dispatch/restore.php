<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';

requireLogin();
requireAccess('dispatch', 'delete');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$result = restoreDispatch($id);
$ok = !empty($result['ok']);
$isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($isAjax) {
    jsonResponse([
        'ok' => $ok,
        'message' => $ok
            ? (string) ($result['message'] ?? 'Dispatch restored.')
            : (string) ($result['error'] ?? $result['message'] ?? 'Restore failed.'),
    ], $ok ? 200 : 400);
}
header('Location: ' . app_url('dispatch/index.php?msg=' . ($ok ? 'restored' : '')));
exit;
