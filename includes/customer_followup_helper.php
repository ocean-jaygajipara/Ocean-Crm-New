<?php
/**
 * Customer Follow-Up helper — CRUD for customer_follow_ups table
 */

function getCustomerFollowUps($customerId, $limit = 50)
{
    $conn = getDBConnection();
    $customerId = (int) $customerId;
    if ($customerId <= 0) {
        return [];
    }
    $res = $conn->query(
        "SELECT f.*,
                u.full_name AS created_by_name,
                fs.name AS fu_status_name,
                fr.name AS reason_name,
                COALESCE(NULLIF(f.follow_up_through, ''), ft.name) AS through_name
         FROM customer_follow_ups f
         LEFT JOIN users u ON u.id = f.created_by
         LEFT JOIN master_follow_up_statuses fs ON fs.id = f.follow_up_status_id AND fs.status = 'active'
         LEFT JOIN master_follow_up_reasons fr ON fr.id = f.follow_up_reason_id AND fr.status = 'active'
         LEFT JOIN master_follow_up_through ft ON ft.id = f.follow_up_through_id AND ft.status = 'active'
         WHERE f.customer_id = " . $customerId . " AND f.status = 'active'
         ORDER BY f.id DESC
         LIMIT " . max(1, (int) $limit)
    );
    $rows = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function addCustomerFollowUp(array $data)
{
    $conn = getDBConnection();
    $customerId = (int) ($data['customer_id'] ?? 0);
    $date = trim((string) ($data['follow_up_date'] ?? ''));
    if ($customerId <= 0 || $date === '') {
        return 0;
    }

    $time = trim((string) ($data['follow_up_time'] ?? ''));
    $statusId = (int) ($data['follow_up_status_id'] ?? 0);
    $reasonId = (int) ($data['follow_up_reason_id'] ?? 0);
    $throughId = (int) ($data['follow_up_through_id'] ?? 0);
    $throughOpts = function_exists('getFollowUpThroughOptions') ? getFollowUpThroughOptions() : [];
    $throughRaw = trim((string) ($data['follow_up_through'] ?? ''));
    $throughVal = isset($throughOpts[$throughRaw]) ? $throughOpts[$throughRaw] : '';
    $details = trim((string) ($data['follow_up_details'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));
    if ($details === '' && $notes !== '') {
        $details = $notes;
    } elseif ($notes === '' && $details !== '') {
        $notes = $details;
    }
    $createdBy = (int) ($data['created_by'] ?? 0);

    $timeSql = $time !== '' ? "'" . $conn->real_escape_string($time) . "'" : 'NULL';

    $sql = 'INSERT INTO customer_follow_ups
         (customer_id, follow_up_date, follow_up_time, follow_up_status_id,
          follow_up_reason_id, follow_up_through_id, follow_up_through, follow_up_details,
          notes, created_by, updated_by)
         VALUES ('
        . (int) $customerId . ", '"
        . $conn->real_escape_string($date) . "', "
        . $timeSql . ', '
        . (int) $statusId . ', '
        . (int) $reasonId . ', '
        . (int) $throughId . ", '"
        . $conn->real_escape_string($throughVal) . "', '"
        . $conn->real_escape_string($details) . "', '"
        . $conn->real_escape_string($notes) . "', "
        . (int) $createdBy . ', '
        . (int) $createdBy . ')';

    $ok = $conn->query($sql);
    $id = (int) $conn->insert_id;

    if ($ok && $id > 0 && $statusId > 0) {
        $conn->query('UPDATE customers SET follow_up_status_id = ' . (int) $statusId
            . ', updated_by = ' . (int) $createdBy
            . ' WHERE id = ' . (int) $customerId);
    }

    return $ok ? $id : 0;
}

function deleteCustomerFollowUp($id, $userId = 0)
{
    $conn = getDBConnection();
    $id = (int) $id;
    $userId = (int) $userId;
    if ($id <= 0) {
        return false;
    }
    $ok = $conn->query(
        "UPDATE customer_follow_ups
         SET status = 'inactive', deleted_at = NOW(), deleted_by = " . (int) $userId
        . ', updated_by = ' . (int) $userId . '
         WHERE id = ' . (int) $id . " AND status = 'active'"
    );
    return $ok && $conn->affected_rows > 0;
}

function addCustomerFollowUpResponse($fuId, $inquiryId, $response, $action, $statusId, $userId)
{
    $conn = getDBConnection();
    $fuId = (int) $fuId;
    $response = trim((string) $response);
    $action = trim((string) $action);
    $statusId = (int) $statusId;
    $userId = (int) $userId;

    if ($fuId <= 0 || $response === '') {
        return false;
    }

    $sets = [
        "response = '" . $conn->real_escape_string($response) . "'",
        'response_at = NOW()',
        'response_by = ' . $userId,
        'updated_by = ' . $userId,
    ];
    if ($action !== '') {
        $sets[] = "follow_up_action = '" . $conn->real_escape_string($action) . "'";
    }
    if ($statusId > 0) {
        $sets[] = 'follow_up_status_id = ' . $statusId;
    }

    $ok = $conn->query(
        'UPDATE customer_follow_ups SET ' . implode(', ', $sets)
        . " WHERE id = " . $fuId . " AND status = 'active'"
    );
    return $ok && $conn->affected_rows > 0;
}
