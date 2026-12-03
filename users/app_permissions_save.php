<?php
/**
 * Save Role-wise Mobile App Rights / Permissions (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/app_permission_helper.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('users/index.php'));
    exit;
}

$roleId = (int) ($_POST['role_id'] ?? 0);
$userId = (int) ($_POST['user_id'] ?? 0);
$raw = $_POST['perms'] ?? [];
if (!is_array($raw)) {
    $raw = [];
}

$actions = array_keys(getAppPermissionActions());
$perms = [];
foreach (getAppPermissionModules() as $key => $mod) {
    $row = is_array($raw[$key] ?? null) ? $raw[$key] : [];
    $entry = [];
    foreach ($actions as $act) {
        $entry[$act] = !empty($row[$act]) ? 1 : 0;
    }
    $perms[$key] = $entry;
}

$result = saveAppRolePermissionMatrix($roleId, $perms);
$q = 'role_id=' . $roleId . ($userId > 0 ? '&user_id=' . $userId : '');
if (!$result['ok']) {
    header('Location: ' . app_url('users/app_permissions.php?' . $q . '&msg=error&err=' . rawurlencode($result['error'] ?? 'Save failed.')));
    exit;
}
header('Location: ' . app_url('users/index.php?msg=app_perms'));
exit;

