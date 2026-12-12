<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/customer_helper.php';
require_once __DIR__ . '/../includes/customer_followup_helper.php';
require_once __DIR__ . '/../includes/followup_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
ensureCustomerTables();

$action = trim((string) ($_POST['action'] ?? $_GET['action'] ?? ''));

if ($action === 'add') {
    requireAccess('customers', 'edit');
    $date = parseDateInput($_POST['follow_up_date'] ?? '');
    if ($date === '') {
        jsonResponse(['ok' => false, 'error' => 'Follow-up date is required.'], 400);
    }
    $id = addCustomerFollowUp([
        'customer_id'         => (int) ($_POST['customer_id'] ?? 0),
        'follow_up_date'      => $date,
        'follow_up_time'      => trim((string) ($_POST['follow_up_time'] ?? '')),
        'follow_up_status_id' => (int) ($_POST['follow_up_status_id'] ?? 0),
        'follow_up_reason_id' => (int) ($_POST['follow_up_reason_id'] ?? 0),
        'follow_up_through_id' => (int) ($_POST['follow_up_through_id'] ?? 0),
        'follow_up_through'   => trim((string) ($_POST['follow_up_through'] ?? '')),
        'follow_up_details'   => trim((string) ($_POST['follow_up_details'] ?? '')),
        'notes'               => trim((string) ($_POST['notes'] ?? '')),
        'created_by'          => (int) ($_SESSION['user_id'] ?? 0),
    ]);
    jsonResponse([
        'ok'      => $id > 0,
        'id'      => $id,
        'message' => $id > 0 ? 'Follow-up added.' : 'Could not add follow-up.',
    ], $id > 0 ? 200 : 500);
}

if ($action === 'list') {
    requireAccess('customers', 'view');
    $customerId = (int) ($_POST['customer_id'] ?? $_GET['customer_id'] ?? 0);
    $rows = getCustomerFollowUps($customerId, 100);
    $html = '';
    if (empty($rows)) {
        $html = '<p class="crm-view-empty">No follow-ups yet.</p>';
    } else {
        $html .= '<table class="fu-list-table"><thead><tr>'
            . '<th>Date / Time</th><th>Through</th><th>Status</th><th>Details</th><th>Response</th><th>By</th>'
            . '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $dt = '';
            if (!empty($r['follow_up_date']) && $r['follow_up_date'] !== '0000-00-00') {
                $dt = date('d-m-Y', strtotime($r['follow_up_date']));
                if (!empty($r['follow_up_time'])) {
                    $dt .= ' ' . date('h:i A', strtotime($r['follow_up_time']));
                }
            }
            $through = htmlspecialchars($r['through_name'] ?? '—');
            $status = function_exists('followUpStatusBadge') ? followUpStatusBadge((int) ($r['follow_up_status_id'] ?? 0)) : '—';
            $details = htmlspecialchars(mb_substr($r['follow_up_details'] ?? '', 0, 120));
            $resp = htmlspecialchars($r['response'] ?? '');
            $by = htmlspecialchars($r['created_by_name'] ?? '—');
            $respAt = '';
            if (!empty($r['response_at']) && $r['response_at'] !== '0000-00-00 00:00:00') {
                $respAt = '<div class="fu-resp-at">RD: ' . date('d-m-Y h:i A', strtotime($r['response_at'])) . '</div>';
            }
            $html .= '<tr>'
                . '<td>' . htmlspecialchars($dt) . '</td>'
                . '<td>' . $through . '</td>'
                . '<td>' . $status . '</td>'
                . '<td>' . ($details !== '' ? $details : '—') . '</td>'
                . '<td>' . ($resp !== '' ? $resp . $respAt : '—') . '</td>'
                . '<td>' . $by . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table>';
    }
    jsonResponse(['ok' => true, 'html' => $html, 'count' => count($rows)]);
}

if ($action === 'add_response') {
    requireAccess('customers', 'edit');
    $fuId = (int) ($_POST['id'] ?? 0);
    $customerId = (int) ($_POST['customer_id'] ?? 0);
    $response = trim((string) ($_POST['response'] ?? ''));
    $followUpAction = trim((string) ($_POST['follow_up_action'] ?? ''));
    $fuStatusId = (int) ($_POST['follow_up_status_id'] ?? 0);
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if ($fuId <= 0 || $response === '') {
        jsonResponse(['ok' => false, 'error' => 'Response is required.'], 400);
    }

    $ok = addCustomerFollowUpResponse($fuId, $customerId, $response, $followUpAction, $fuStatusId, $userId);
    jsonResponse([
        'ok' => (bool) $ok,
        'message' => $ok ? 'Response saved.' : 'Could not save response.',
        'follow_up_action' => $followUpAction,
        'follow_up_status_id' => $fuStatusId,
    ], $ok ? 200 : 500);
}

if ($action === 'update_status') {
    requireAccess('customers', 'edit');
    $fuId = (int) ($_POST['id'] ?? 0);
    $statusId = (int) ($_POST['follow_up_status_id'] ?? 0);
    if ($fuId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'Invalid follow-up.'], 400);
    }
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE customer_follow_ups SET follow_up_status_id = ?, updated_at = NOW() WHERE id = ? AND status = 'active'");
    $stmt->bind_param('ii', $statusId, $fuId);
    $ok = $stmt->execute();
    $stmt->close();
    jsonResponse([
        'ok' => $ok,
        'message' => $ok ? 'Status updated.' : 'Update failed.',
    ], $ok ? 200 : 500);
}

jsonResponse(['ok' => false, 'error' => 'Invalid action.'], 400);
