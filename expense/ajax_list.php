<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('users', 'view') && !canAccess('inquiry', 'view')) {
    requireAccess('users', 'view');
}
ensureExpenseLeaveTables();

header('Content-Type: application/json; charset=utf-8');
echo json_encode(expenseAjaxListJson());

