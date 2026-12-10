<?php
/**
 * Expense & Leave Application helper — web lists, approval actions, and mobile app API
 */

function ensureExpenseLeaveTables($conn = null)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!function_exists('syncDatabase')) {
        require_once __DIR__ . '/dbsync.php';
    }
    syncDatabase($conn, false);
}

function approvalStatusBadge($status)
{
    $s = strtolower(trim((string) $status));
    $map = [
        'pending'  => ['Pending', '#fef3c7', '#b45309'],
        'approved' => ['Approved', '#dcfce7', '#15803d'],
        'rejected' => ['Rejected', '#fee2e2', '#b91c1c'],
    ];
    $meta = $map[$s] ?? [ucfirst($s ?: 'Pending'), '#f1f5f9', '#475569'];
    return '<span class="inq-status-badge" style="background:' . $meta[1] . ';color:' . $meta[2] . ';">'
        . htmlspecialchars($meta[0]) . '</span>';
}

function saveExpenseRecord($userId, array $data, $platform = 'app')
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);

    $userId = (int) $userId;
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }

    $expDate = trim((string) ($data['expense_date'] ?? $data['date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expDate)) {
        $expDate = date('Y-m-d');
    }
    $catId = (int) ($data['expense_category_id'] ?? 0);
    $subId = (int) ($data['expense_subcategory_id'] ?? 0);
    $title = trim((string) ($data['title'] ?? ''));
    $amount = (float) ($data['amount'] ?? 0);
    $desc = trim((string) ($data['description'] ?? ''));
    $attachment = trim((string) ($data['attachment'] ?? ''));

    if ($catId <= 0) {
        return ['ok' => false, 'error' => 'Expense Category is required.'];
    }
    if ($amount <= 0) {
        return ['ok' => false, 'error' => 'Amount must be greater than 0.'];
    }

    $plat = in_array($platform, ['app', 'web'], true) ? $platform : 'app';
    $ok = $conn->query(
        "INSERT INTO expenses
         (user_id, expense_date, expense_category_id, expense_subcategory_id, title, amount, description, attachment, approval_status, platform, status, created_by, updated_by)
         VALUES ("
        . $userId . ", '"
        . $conn->real_escape_string($expDate) . "', "
        . $catId . ', ' . $subId . ", '"
        . $conn->real_escape_string($title) . "', "
        . number_format($amount, 2, '.', '') . ", '"
        . $conn->real_escape_string($desc) . "', '"
        . $conn->real_escape_string($attachment) . "', 'pending', '"
        . $conn->real_escape_string($plat) . "', 'active', {$userId}, {$userId})"
    );
    if (!$ok) {
        return ['ok' => false, 'error' => 'Failed to save expense: ' . $conn->error];
    }
    $id = (int) $conn->insert_id;
    $rowRes = $conn->query("SELECT * FROM expenses WHERE id = {$id} LIMIT 1");
    $saved = ($rowRes && ($r = $rowRes->fetch_assoc())) ? $r : null;
    return ['ok' => true, 'id' => $id, 'row' => $saved];
}

function updateExpenseApproval($id, $approvalStatus, $remarks, $adminId, $passAmount = null)
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);
    $id = (int) $id;
    $adminId = (int) $adminId;
    $st = strtolower(trim((string) $approvalStatus));
    if ($id <= 0 || !in_array($st, ['pending', 'approved', 'rejected'], true)) {
        return false;
    }
    $remEsc = $conn->real_escape_string(trim((string) $remarks));
    $passAmountSql = ($st === 'approved' && $passAmount !== null)
        ? ", pass_amount = " . number_format((float) $passAmount, 2, '.', '')
        : '';
    $ok = $conn->query(
        "UPDATE expenses
         SET approval_status = '{$st}', approved_by = {$adminId}, approved_at = NOW(),
             approval_remarks = '{$remEsc}'{$passAmountSql}, updated_by = {$adminId}
         WHERE id = {$id} AND status = 'active'"
    );
    return $ok && (int) $conn->affected_rows >= 0;
}

function expenseAjaxListJson()
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);

    $dateFrom = trim((string) ($_POST['date_from'] ?? ''));
    $dateTo = trim((string) ($_POST['date_to'] ?? ''));
    $filterUserId = (int) ($_POST['user_id'] ?? 0);
    $filterCatId = (int) ($_POST['expense_category_id'] ?? 0);
    $filterApproval = strtolower(trim((string) ($_POST['approval_status'] ?? '')));

    $where = ["e.status = 'active'"];
    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    $isAdm = isAdmin();
    $canApproveExp = $isAdm || (function_exists('canAccess') && canAccess('expense', 'approve'));
    $canEditExp = $isAdm || (function_exists('canAccess') && canAccess('expense', 'edit'));
    $canDeleteExp = $isAdm || (function_exists('canAccess') && canAccess('expense', 'delete'));
    $canAllExp = $isAdm || (function_exists('canAccess') && canAccess('expense', 'all_data'));
    if (!$canAllExp) {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        if (function_exists('getUserSubordinateIds')) {
            $subs = getUserSubordinateIds($uid, $conn);
            $allowed = array_unique(array_merge([$uid], array_map('intval', $subs)));
            $where[] = 'e.user_id IN (' . implode(',', $allowed) . ')';
        } else {
            $where[] = 'e.user_id = ' . $uid;
        }
    }

    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "e.expense_date >= '" . $conn->real_escape_string($dateFrom) . "'";
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "e.expense_date <= '" . $conn->real_escape_string($dateTo) . "'";
    }
    if ($filterUserId > 0) {
        $where[] = 'e.user_id = ' . $filterUserId;
    }
    if ($filterCatId > 0) {
        $where[] = 'e.expense_category_id = ' . $filterCatId;
    }
    if ($filterApproval !== '') {
        $where[] = "e.approval_status = '" . $conn->real_escape_string($filterApproval) . "'";
    }

    $sql = "SELECT e.*,
                   COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(u.username), ''), CONCAT('#', e.user_id)) AS employee_name,
                   ec.name AS category_name,
                   es.name AS subcategory_name
            FROM expenses e
            LEFT JOIN users u ON u.id = e.user_id
            LEFT JOIN master_expense_categories ec ON ec.id = e.expense_category_id
            LEFT JOIN master_expense_subcategories es ON es.id = e.expense_subcategory_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.expense_date DESC, e.id DESC
            LIMIT 1000";
    $res = $conn->query($sql);

    $data = [];
    $sr = 1;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $dateStr = !empty($row['expense_date']) ? date('d-m-Y', strtotime($row['expense_date'])) : '—';
            $curApproval = strtolower((string) ($row['approval_status'] ?? 'pending'));

            $reqAmount = (float) ($row['amount'] ?? 0);
            $passRaw = $row['pass_amount'] ?? null;
            $passAmtHtml = ($curApproval === 'approved' && $passRaw !== null && $passRaw !== '')
                ? '<strong>₹ ' . htmlspecialchars(number_format((float) $passRaw, 2)) . '</strong>'
                : '<span class="crm-cell-empty">—</span>';
            $statusHtml = approvalStatusBadge($curApproval);
            if ($curApproval === 'rejected') {
                $rejectReason = trim((string) ($row['approval_remarks'] ?? ''));
                if ($rejectReason !== '') {
                    $statusHtml .= '<div class="exp-reject-reason"><span class="exp-reject-label">Reason :</span> '
                        . htmlspecialchars($rejectReason) . '</div>';
                }
            }
            $actions = '<span class="crm-cell-empty">—</span>';
            if ($curApproval === 'pending') {
                if ($canApproveExp) {
                    $statusHtml = '<div class="exp-status-dropdown">'
                        . '<button type="button" class="exp-status-btn is-pending" data-id="' . $id . '" data-amount="' . number_format($reqAmount, 2, '.', '') . '">'
                        . 'Pending <i class="fa-solid fa-chevron-down" style="font-size:10px;margin-left:4px;"></i></button>'
                        . '<div class="exp-status-menu" hidden>'
                        . '<button type="button" class="exp-status-opt js-exp-pass" data-id="' . $id . '" data-amount="' . number_format($reqAmount, 2, '.', '') . '">Pass</button>'
                        . '<button type="button" class="exp-status-opt js-exp-reject" data-id="' . $id . '">Reject</button>'
                        . '</div></div>';
                }
                $actBtns = '';
                if ($canEditExp) {
                    $actBtns .= '<a href="' . app_url('expense/add.php?id=' . $id) . '" class="action-btn edit" title="Edit"><i class="fa-solid fa-pen"></i></a>';
                }
                if ($canDeleteExp) {
                    $actBtns .= '<button type="button" class="action-btn delete js-exp-delete" data-id="' . $id . '" title="Delete"><i class="fa-solid fa-trash"></i></button>';
                }
                if ($actBtns !== '') {
                    $actions = '<div class="action-links">' . $actBtns . '</div>';
                }
            }

            $data[] = [
                '<span class="crm-sr">' . ($sr++) . '</span>',
                htmlspecialchars($dateStr),
                htmlspecialchars((string) ($row['employee_name'] ?? '—')),
                htmlspecialchars((string) (($row['category_name'] ?? '') !== '' ? $row['category_name'] : '—')),
                htmlspecialchars((string) (($row['subcategory_name'] ?? '') !== '' ? $row['subcategory_name'] : '—')),
                '<strong>₹ ' . htmlspecialchars(number_format($reqAmount, 2)) . '</strong>',
                $passAmtHtml,
                $statusHtml,
                $actions,
            ];
        }
    }
    return ['data' => $data];
}

function saveLeaveApplicationRecord($userId, array $data, $platform = 'app')
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);

    $userId = (int) $userId;
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }

    $leaveTypeId = (int) ($data['leave_type_id'] ?? 0);
    $dayType = strtolower(trim((string) ($data['leave_day_type'] ?? 'full_day')));
    if (!in_array($dayType, ['full_day', 'half_day'], true)) {
        $dayType = 'full_day';
    }
    $fromDate = trim((string) ($data['from_date'] ?? ''));
    $fromTime = trim((string) ($data['from_time'] ?? ''));
    $toDate = trim((string) ($data['to_date'] ?? $fromDate));
    $toTime = trim((string) ($data['to_time'] ?? ''));
    $reason = trim((string) ($data['reason'] ?? ''));
    $attachment = trim((string) ($data['attachment'] ?? ''));
    $approvalStatus = strtolower(trim((string) ($data['approval_status'] ?? 'pending')));
    if (!in_array($approvalStatus, ['pending', 'approved', 'rejected'], true)) {
        $approvalStatus = 'pending';
    }

    if ($leaveTypeId <= 0) {
        return ['ok' => false, 'error' => 'Leave Type is required.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
        return ['ok' => false, 'error' => 'Valid From Date and To Date (YYYY-MM-DD) are required.'];
    }
    if ($toDate < $fromDate) {
        return ['ok' => false, 'error' => 'To Date cannot be before From Date.'];
    }

    if (isset($data['total_days']) && (float) $data['total_days'] > 0) {
        $days = (float) $data['total_days'];
    } elseif ($dayType === 'half_day' && $fromDate === $toDate) {
        $days = 0.5;
    } else {
        $days = (float) (floor((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1);
    }

    $plat = in_array($platform, ['app', 'web'], true) ? $platform : 'app';
    $createdBy = (int) ($data['created_by'] ?? $userId);
    $ok = $conn->query(
        "INSERT INTO leave_applications
         (user_id, leave_type_id, leave_day_type, from_date, from_time, to_date, to_time, total_days, reason, attachment, approval_status, platform, status, created_by, updated_by)
         VALUES ("
        . $userId . ', ' . $leaveTypeId . ", '"
        . $conn->real_escape_string($dayType) . "', '"
        . $conn->real_escape_string($fromDate) . "', "
        . ($fromTime !== '' ? "'" . $conn->real_escape_string($fromTime) . "'" : 'NULL') . ", '"
        . $conn->real_escape_string($toDate) . "', "
        . ($toTime !== '' ? "'" . $conn->real_escape_string($toTime) . "'" : 'NULL') . ", "
        . number_format($days, 1, '.', '') . ", '"
        . $conn->real_escape_string($reason) . "', '"
        . $conn->real_escape_string($attachment) . "', '"
        . $conn->real_escape_string($approvalStatus) . "', '"
        . $conn->real_escape_string($plat) . "', 'active', {$createdBy}, {$createdBy})"
    );
    if (!$ok) {
        return ['ok' => false, 'error' => 'Failed to save leave application: ' . $conn->error];
    }
    $id = (int) $conn->insert_id;
    $rowRes = $conn->query("SELECT * FROM leave_applications WHERE id = {$id} LIMIT 1");
    $saved = ($rowRes && ($r = $rowRes->fetch_assoc())) ? $r : null;
    return ['ok' => true, 'id' => $id, 'row' => $saved];
}

function updateLeaveApproval($id, $approvalStatus, $remarks, $adminId)
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);
    $id = (int) $id;
    $adminId = (int) $adminId;
    $st = strtolower(trim((string) $approvalStatus));
    if ($id <= 0 || !in_array($st, ['pending', 'approved', 'rejected'], true)) {
        return false;
    }
    $remEsc = $conn->real_escape_string(trim((string) $remarks));
    $ok = $conn->query(
        "UPDATE leave_applications
         SET approval_status = '{$st}', approved_by = {$adminId}, approved_at = NOW(),
             approval_remarks = '{$remEsc}', updated_by = {$adminId}
         WHERE id = {$id} AND status = 'active'"
    );
    return $ok && (int) $conn->affected_rows >= 0;
}

function leaveAjaxListJson()
{
    $conn = getDBConnection();
    ensureExpenseLeaveTables($conn);

    $dateFrom = trim((string) ($_POST['date_from'] ?? ''));
    $dateTo = trim((string) ($_POST['date_to'] ?? ''));
    $filterUserId = (int) ($_POST['user_id'] ?? 0);
    $filterTypeId = (int) ($_POST['leave_type_id'] ?? 0);
    $filterApproval = strtolower(trim((string) ($_POST['approval_status'] ?? '')));

    $where = ["l.status = 'active'"];
    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    $isAdm = isAdmin();
    $canApproveLeave = $isAdm || (function_exists('canAccess') && canAccess('leave', 'approve'));
    $canEditLeave = $isAdm || (function_exists('canAccess') && canAccess('leave', 'edit'));
    $canDeleteLeave = $isAdm || (function_exists('canAccess') && canAccess('leave', 'delete'));
    $canAllLeave = $isAdm || (function_exists('canAccess') && canAccess('leave', 'all_data'));
    if (!$canAllLeave) {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        if (function_exists('getUserSubordinateIds')) {
            $subs = getUserSubordinateIds($uid, $conn);
            $allowed = array_unique(array_merge([$uid], array_map('intval', $subs)));
            $where[] = 'l.user_id IN (' . implode(',', $allowed) . ')';
        } else {
            $where[] = 'l.user_id = ' . $uid;
        }
    }

    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "l.from_date >= '" . $conn->real_escape_string($dateFrom) . "'";
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "l.to_date <= '" . $conn->real_escape_string($dateTo) . "'";
    }
    if ($filterUserId > 0) {
        $where[] = 'l.user_id = ' . $filterUserId;
    }
    if ($filterTypeId > 0) {
        $where[] = 'l.leave_type_id = ' . $filterTypeId;
    }
    if ($filterApproval !== '') {
        $where[] = "l.approval_status = '" . $conn->real_escape_string($filterApproval) . "'";
    }

    $sql = "SELECT l.*,
                   COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(u.username), ''), CONCAT('#', l.user_id)) AS employee_name,
                   lt.name AS leave_type_name
            FROM leave_applications l
            LEFT JOIN users u ON u.id = l.user_id
            LEFT JOIN master_leave_types lt ON lt.id = l.leave_type_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY l.from_date DESC, l.id DESC
            LIMIT 1000";
    $res = $conn->query($sql);

    $data = [];
    $sr = 1;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $fromStr = !empty($row['from_date']) ? date('d-m-Y', strtotime($row['from_date'])) : '—';
            if (!empty($row['from_time'])) {
                $fromStr .= ' ' . date('h:i A', strtotime($row['from_time']));
            }
            $toStr = !empty($row['to_date']) ? date('d-m-Y', strtotime($row['to_date'])) : '—';
            if (!empty($row['to_time'])) {
                $toStr .= ' ' . date('h:i A', strtotime($row['to_time']));
            }
            $curApproval = strtolower((string) ($row['approval_status'] ?? 'pending'));
            $dayType = strtolower((string) ($row['leave_day_type'] ?? 'full_day'));
            $daysLabel = rtrim(rtrim(number_format((float) ($row['total_days'] ?? 1), 1, '.', ''), '0'), '.') ?: '1';
            if ($dayType === 'half_day') {
                $daysLabel .= ' (Half)';
            }

            $statusHtml = approvalStatusBadge($curApproval);
            $rejectReasonText = '—';
            if ($curApproval === 'rejected') {
                $rejectReason = trim((string) ($row['approval_remarks'] ?? ''));
                if ($rejectReason !== '') {
                    $rejectReasonText = htmlspecialchars($rejectReason);
                }
            }
            $actions = '<span class="crm-cell-empty">—</span>';
            if ($curApproval === 'pending') {
                if ($canApproveLeave) {
                    $statusHtml = '<div class="exp-status-dropdown">'
                        . '<button type="button" class="exp-status-btn is-pending" data-id="' . $id . '">'
                        . 'Pending <i class="fa-solid fa-chevron-down" style="font-size:10px;margin-left:4px;"></i></button>'
                        . '<div class="exp-status-menu" hidden>'
                        . '<button type="button" class="exp-status-opt js-leave-pass" data-id="' . $id . '">Approve</button>'
                        . '<button type="button" class="exp-status-opt js-leave-reject" data-id="' . $id . '">Reject</button>'
                        . '</div></div>';
                }
                $actBtns = '';
                if ($canEditLeave) {
                    $actBtns .= '<a href="' . app_url('leave/add.php?id=' . $id) . '" class="action-btn edit" title="Edit"><i class="fa-solid fa-pen"></i></a>';
                }
                if ($canDeleteLeave) {
                    $actBtns .= '<button type="button" class="action-btn delete js-leave-delete" data-id="' . $id . '" title="Delete"><i class="fa-solid fa-trash"></i></button>';
                }
                if ($actBtns !== '') {
                    $actions = '<div class="action-links">' . $actBtns . '</div>';
                }
            }

            $data[] = [
                '<span class="crm-sr">' . ($sr++) . '</span>',
                htmlspecialchars((string) ($row['employee_name'] ?? '—')),
                htmlspecialchars((string) (($row['leave_type_name'] ?? '') !== '' ? $row['leave_type_name'] : '—')),
                htmlspecialchars($fromStr),
                htmlspecialchars($toStr),
                $rejectReasonText,
                $statusHtml,
                $actions,
            ];
        }
    }
    return ['data' => $data];
}

