<?php
/**
 * Team Attendance helper — web list + app check-in/out
 */

function ensureAttendanceTables($conn = null)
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

function attendanceStatusBadge($status)
{
    $s = strtolower(trim((string) $status));
    $map = [
        'present'  => ['Present', '#dcfce7', '#15803d'],
        'absent'   => ['Absent', '#fee2e2', '#b91c1c'],
        'half_day' => ['Half Day', '#fef3c7', '#b45309'],
        'late'     => ['Late', '#ffedd5', '#c2410c'],
        'on_leave' => ['On Leave', '#e0f2fe', '#0369a1'],
    ];
    $meta = $map[$s] ?? [ucwords(str_replace('_', ' ', $s ?: 'Present')), '#f1f5f9', '#475569'];
    return '<span class="inq-status-badge" style="background:' . $meta[1] . ';color:' . $meta[2] . ';">'
        . htmlspecialchars($meta[0]) . '</span>';
}

function markTeamAttendance($userId, array $data, $platform = 'app')
{
    $conn = getDBConnection();
    ensureAttendanceTables($conn);

    $userId = (int) $userId;
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }

    $type = strtolower(trim((string) ($data['type'] ?? $data['action_type'] ?? 'check_in')));
    if (!in_array($type, ['check_in', 'check_out', 'mark'], true)) {
        $type = 'check_in';
    }

    $dateRaw = trim((string) ($data['attendance_date'] ?? $data['date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRaw)) {
        $dateRaw = date('Y-m-d');
    }

    $attStatus = strtolower(trim((string) ($data['attendance_status'] ?? 'present')));
    if (!in_array($attStatus, ['present', 'absent', 'half_day', 'late', 'on_leave'], true)) {
        $attStatus = 'present';
    }

    $nowDt = date('Y-m-d H:i:s');
    $timeRaw = trim((string) ($data['time'] ?? ''));
    if ($timeRaw !== '' && strtotime($dateRaw . ' ' . $timeRaw)) {
        $nowDt = date('Y-m-d H:i:s', strtotime($dateRaw . ' ' . $timeRaw));
    }

    $lat = isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : (isset($data['lat']) && $data['lat'] !== '' ? (float) $data['lat'] : null);
    $lng = isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : (isset($data['lng']) && $data['lng'] !== '' ? (float) $data['lng'] : null);
    $addr = trim((string) ($data['address'] ?? ''));
    if (mb_strlen($addr) > 255) {
        $addr = mb_substr($addr, 0, 255);
    }
    $remarks = trim((string) ($data['remarks'] ?? ''));
    if (mb_strlen($remarks) > 500) {
        $remarks = mb_substr($remarks, 0, 500);
    }
    $platformEsc = $conn->real_escape_string(in_array($platform, ['app', 'web'], true) ? $platform : 'app');
    $dateEsc = $conn->real_escape_string($dateRaw);
    $statusEsc = $conn->real_escape_string($attStatus);
    $addrEsc = $conn->real_escape_string($addr);
    $remEsc = $conn->real_escape_string($remarks);
    $nowEsc = $conn->real_escape_string($nowDt);

    $latSql = $lat !== null ? number_format($lat, 7, '.', '') : 'NULL';
    $lngSql = $lng !== null ? number_format($lng, 7, '.', '') : 'NULL';

    $res = $conn->query("SELECT * FROM team_attendance WHERE user_id = {$userId} AND attendance_date = '{$dateEsc}' LIMIT 1");
    $existing = ($res && ($r = $res->fetch_assoc())) ? $r : null;

    if ($existing) {
        $id = (int) $existing['id'];
        $sets = [
            "status = 'active'",
            'deleted_at = NULL',
            'deleted_by = 0',
            "updated_by = {$userId}",
        ];
        if ($type === 'check_in') {
            $sets[] = "check_in_at = COALESCE(check_in_at, '{$nowEsc}')";
            $sets[] = "attendance_status = '{$statusEsc}'";
            if ($lat !== null) $sets[] = "check_in_lat = {$latSql}";
            if ($lng !== null) $sets[] = "check_in_lng = {$lngSql}";
            if ($addr !== '') $sets[] = "check_in_address = '{$addrEsc}'";
        } elseif ($type === 'check_out') {
            $sets[] = "check_out_at = '{$nowEsc}'";
            if ($lat !== null) $sets[] = "check_out_lat = {$latSql}";
            if ($lng !== null) $sets[] = "check_out_lng = {$lngSql}";
            if ($addr !== '') $sets[] = "check_out_address = '{$addrEsc}'";
        } else {
            $sets[] = "attendance_status = '{$statusEsc}'";
        }
        if ($remarks !== '') {
            $sets[] = "remarks = '{$remEsc}'";
        }
        $ok = $conn->query('UPDATE team_attendance SET ' . implode(', ', $sets) . " WHERE id = {$id}");
    } else {
        $inSql = ($type === 'check_in' || $type === 'mark') ? "'{$nowEsc}'" : 'NULL';
        $outSql = ($type === 'check_out') ? "'{$nowEsc}'" : 'NULL';
        $inLat = ($type === 'check_in') ? $latSql : 'NULL';
        $inLng = ($type === 'check_in') ? $lngSql : 'NULL';
        $inAddr = ($type === 'check_in' && $addr !== '') ? "'{$addrEsc}'" : 'NULL';
        $outLat = ($type === 'check_out') ? $latSql : 'NULL';
        $outLng = ($type === 'check_out') ? $lngSql : 'NULL';
        $outAddr = ($type === 'check_out' && $addr !== '') ? "'{$addrEsc}'" : 'NULL';

        $ok = $conn->query(
            "INSERT INTO team_attendance
             (user_id, attendance_date, attendance_status, check_in_at, check_out_at,
              check_in_lat, check_in_lng, check_in_address,
              check_out_lat, check_out_lng, check_out_address,
              remarks, platform, status, created_by, updated_by)
             VALUES
             ({$userId}, '{$dateEsc}', '{$statusEsc}', {$inSql}, {$outSql},
              {$inLat}, {$inLng}, {$inAddr},
              {$outLat}, {$outLng}, {$outAddr},
              '{$remEsc}', '{$platformEsc}', 'active', {$userId}, {$userId})"
        );
        $id = $ok ? (int) $conn->insert_id : 0;
    }

    if (!$ok) {
        return ['ok' => false, 'error' => 'Failed to save attendance: ' . $conn->error];
    }

    $rowRes = $conn->query("SELECT * FROM team_attendance WHERE id = {$id} LIMIT 1");
    $saved = ($rowRes && ($sr = $rowRes->fetch_assoc())) ? $sr : null;
    return ['ok' => true, 'id' => $id, 'row' => $saved];
}

function attendanceAjaxListJson()
{
    $conn = getDBConnection();
    ensureAttendanceTables($conn);

    $dateFrom = trim((string) ($_POST['date_from'] ?? ''));
    $dateTo = trim((string) ($_POST['date_to'] ?? ''));
    $filterUserId = (int) ($_POST['user_id'] ?? 0);
    $filterAttStatus = strtolower(trim((string) ($_POST['attendance_status'] ?? '')));
    $q = trim((string) ($_POST['q'] ?? ''));
    $recordStatus = function_exists('apiNormalizeRecordStatusFilter')
        ? apiNormalizeRecordStatusFilter($_POST['record_status'] ?? 'active')
        : 'active';

    $where = [];
    if ($recordStatus === 'active') {
        $where[] = "a.status = 'active'";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "a.status = 'inactive'";
    }

    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (!isAdmin()) {
        $uid = (int) ($_SESSION['user_id'] ?? 0);
        if (function_exists('getUserSubordinateIds')) {
            $subs = getUserSubordinateIds($uid, $conn);
            $allowed = array_unique(array_merge([$uid], array_map('intval', $subs)));
            $where[] = 'a.user_id IN (' . implode(',', $allowed) . ')';
        } else {
            $where[] = 'a.user_id = ' . $uid;
        }
    }

    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "a.attendance_date >= '" . $conn->real_escape_string($dateFrom) . "'";
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "a.attendance_date <= '" . $conn->real_escape_string($dateTo) . "'";
    }
    if ($filterUserId > 0) {
        $where[] = 'a.user_id = ' . $filterUserId;
    }
    if ($filterAttStatus !== '') {
        $where[] = "a.attendance_status = '" . $conn->real_escape_string($filterAttStatus) . "'";
    }
    if ($q !== '') {
        $like = $conn->real_escape_string('%' . $q . '%');
        $where[] = "(u.full_name LIKE '{$like}' OR u.username LIKE '{$like}' OR a.remarks LIKE '{$like}' OR a.attendance_status LIKE '{$like}')";
    }
    if ($where === []) {
        $where[] = '1=1';
    }

    $sql = "SELECT a.*,
                   COALESCE(NULLIF(TRIM(u.full_name), ''), NULLIF(TRIM(u.username), ''), CONCAT('#', a.user_id)) AS employee_name,
                   u.employee_code,
                   u.phone AS employee_phone
            FROM team_attendance a
            LEFT JOIN users u ON u.id = a.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.attendance_date DESC, a.id DESC
            LIMIT 1000";
    $res = $conn->query($sql);

    $data = [];
    $sr = 1;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $dateStr = !empty($row['attendance_date']) ? date('d-m-Y', strtotime($row['attendance_date'])) : '—';
            $empName = trim((string) ($row['employee_name'] ?? '—'));
            $empCode = trim((string) ($row['employee_code'] ?? ''));
            $empCell = htmlspecialchars($empName);
            if ($empCode !== '') {
                $empCell .= ' <span class="code-badge">' . htmlspecialchars($empCode) . '</span>';
            }
            $empPhone = trim((string) ($row['employee_phone'] ?? ''));
            $inStr = !empty($row['check_in_at']) ? date('h:i A', strtotime($row['check_in_at'])) : '—';
            $outStr = !empty($row['check_out_at']) ? date('h:i A', strtotime($row['check_out_at'])) : '—';
            $workingHrs = '—';
            if (!empty($row['check_in_at']) && !empty($row['check_out_at'])) {
                $inTime = strtotime($row['check_in_at']);
                $outTime = strtotime($row['check_out_at']);
                if ($outTime > $inTime) {
                    $diff = $outTime - $inTime;
                    $h = floor($diff / 3600);
                    $m = floor(($diff % 3600) / 60);
                    $workingHrs = $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm';
                }
            }
            $empHtml = '<div class="att-emp-cell">'
                . '<strong class="att-emp-name">' . htmlspecialchars($empName) . '</strong>';
            if ($empCode !== '') {
                $empHtml .= '<span class="code-badge">' . htmlspecialchars($empCode) . '</span>';
            }
            if ($empPhone !== '') {
                $empHtml .= '<span class="att-emp-phone"><i class="fa-solid fa-phone"></i> ' . htmlspecialchars($empPhone) . '</span>';
            }
            $empHtml .= '</div>';

            $data[] = [
                '<span class="crm-sr">' . ($sr++) . '</span>',
                htmlspecialchars($dateStr),
                $empHtml,
                attendanceStatusBadge($row['attendance_status'] ?? 'present'),
                htmlspecialchars($inStr),
                htmlspecialchars($outStr),
                '<span class="att-hrs">' . htmlspecialchars($workingHrs) . '</span>',
                '<button type="button" class="crm-action-item is-danger js-att-delete" data-id="' . (int) $row['id'] . '" data-name="' . htmlspecialchars($empName . ' — ' . $dateStr) . '" title="Delete"><i class="fa-solid fa-trash"></i></button>',
            ];
        }
    }

    return ['data' => $data];
}

