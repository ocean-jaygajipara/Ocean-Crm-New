<?php
/**
 * AJAX — Add / List / Delete follow-ups for an inquiry
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/followup_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();

$action = trim((string) ($_POST['action'] ?? $_GET['action'] ?? ''));
$inquiryId = (int) ($_POST['inquiry_id'] ?? $_GET['inquiry_id'] ?? 0);

if ($inquiryId <= 0) {
    jsonResponse(['ok' => false, 'error' => 'Invalid inquiry.'], 400);
}

ensureInquiryTables();

$inq = getInquiryRow($inquiryId);
if (!$inq || !dbIsStatusActive($inq['status'] ?? 0) || !canAccessInquiryRecord($inq)) {
    jsonResponse(['ok' => false, 'error' => 'Inquiry not found or access denied.'], 403);
}

if ($action === 'add') {
    requireAccess('inquiry', 'edit');

    $rawDate = trim((string) ($_POST['follow_up_date'] ?? ''));
    $date = $rawDate !== '' ? (parseDateInput($rawDate) ?: $rawDate) : '';
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        jsonResponse(['ok' => false, 'error' => 'Valid follow-up date is required.'], 400);
    }

    $followUpDetails = trim((string) ($_POST['follow_up_details'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    if ($followUpDetails === '' && $notes !== '') {
        $followUpDetails = $notes;
    } elseif ($notes === '' && $followUpDetails !== '') {
        $notes = $followUpDetails;
    }

    $id = addFollowUp([
        'inquiry_id'           => $inquiryId,
        'follow_up_date'       => $date,
        'follow_up_time'       => trim((string) ($_POST['follow_up_time'] ?? '')),
        'follow_up_status_id'  => (int) ($_POST['follow_up_status_id'] ?? 0),
        'follow_up_reason_id'  => (int) ($_POST['follow_up_reason_id'] ?? 0),
        'follow_up_through_id' => (int) ($_POST['follow_up_through_id'] ?? 0),
        'follow_up_through'    => trim((string) ($_POST['follow_up_through'] ?? '')),
        'follow_up_details'    => $followUpDetails,
        'inquiry_status_id'    => (int) ($_POST['inquiry_status_id'] ?? 0),
        'notes'                => $notes,
        'created_by'           => (int) ($_SESSION['user_id'] ?? 0),
    ]);

    if ($id > 0) {
        if (!function_exists('notifyFollowUpAdded')) {
            require_once __DIR__ . '/../includes/notification_helper.php';
        }
        notifyFollowUpAdded(
            $inq,
            $date,
            trim((string) ($_POST['follow_up_time'] ?? '')),
            (int) ($_SESSION['user_id'] ?? 0),
            trim((string) ($_POST['follow_up_through'] ?? ''))
        );
        jsonResponse([
            'ok'      => true,
            'id'      => $id,
            'message' => 'Follow-up added successfully.',
        ]);
    }
    jsonResponse(['ok' => false, 'error' => 'Failed to add follow-up.'], 500);
}

if ($action === 'list') {
    requireAccess('inquiry', 'view');
    $fuStatuses = getFollowUpStatuses();
    $inqStatuses = getInquiryStatuses();
    $rows = getFollowUps($inquiryId);
    $canEdit = canAccess('inquiry', 'edit');
    $html = '';
    if (empty($rows)) {
        $html = '<p class="crm-view-empty">No follow-ups yet.</p>';
    } else {
        $html .= '<div class="table-wrap"><table class="data-table" style="width:100%">';
        $html .= '<thead><tr><th>No.</th><th>Response</th><th>Date Details</th><th>Sales Person Name</th><th>Through - Description</th><th>Followup Status</th></tr></thead><tbody>';
        $sr = 0;
        foreach ($rows as $r) {
            $sr++;
            $fId = (int) $r['id'];
            $fDate = $r['follow_up_date'] !== null ? date('d-m-Y', strtotime($r['follow_up_date'])) : '—';
            $fTime = trim((string) ($r['follow_up_time'] ?? ''));
            $fTimeDisplay = $fTime !== '' ? date('h:i A', strtotime($fTime)) : '';
            $dateDetails = $fDate . ($fTimeDisplay !== '' ? ' ' . $fTimeDisplay : '');

            $byName = htmlspecialchars(trim((string) ($r['created_by_name'] ?? '')) !== '' ? $r['created_by_name'] : '—');
            $throughName = htmlspecialchars(trim((string) ($r['through_name'] ?? '')) ?: '');
            $detailRaw = trim((string) ($r['follow_up_details'] ?? ''));
            if ($detailRaw === '') {
                $detailRaw = trim((string) ($r['notes'] ?? ''));
            }
            $throughDesc = $throughName;
            if ($detailRaw !== '') {
                $throughDesc .= ($throughDesc !== '' ? ': ' : '') . htmlspecialchars($detailRaw);
            }
            if ($throughDesc === '') {
                $throughDesc = '—';
            }

            $stId = (int) ($r['follow_up_status_id'] ?? 0);
            $stName = trim((string) ($r['fu_status_name'] ?? ($fuStatuses[$stId] ?? '')));

            $responseText = trim((string) ($r['response'] ?? ''));
            $hasResponse = $responseText !== '';

            $responseCell = '';
            if ($hasResponse) {
                $responseCell = '<span class="badge badge-primary fu-response-badge">Response</span>'
                    . '<div class="fu-response-text">' . htmlspecialchars($responseText) . '</div>';
                if (!empty($r['response_at'])) {
                    $responseCell .= '<div class="fu-response-date">' . date('d-m-Y h:i A', strtotime($r['response_at'])) . '</div>';
                }
            }

            $statusCell = '';
            if ($hasResponse) {
                $statusCell = '<span class="badge badge-success"><i class="fa-solid fa-check"></i> Close</span>';
            } elseif ($canEdit) {
                $statusLabel = htmlspecialchars($stName ?: 'Pending');
                $statusCell = '<button type="button" class="btn-sm btn-danger js-fu-close" data-id="' . $fId . '">' . $statusLabel . '</button>';
            } else {
                $statusCell = htmlspecialchars($stName ?: '—');
            }

            $html .= '<tr>';
            $html .= '<td class="text-center">' . $sr . '</td>';
            $html .= '<td>' . ($responseCell ?: '<span class="crm-cell-empty">—</span>') . '</td>';
            $html .= '<td>' . htmlspecialchars($dateDetails) . '</td>';
            $html .= '<td>' . $byName . '</td>';
            $html .= '<td>' . $throughDesc . '</td>';
            $html .= '<td class="text-center">' . $statusCell . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
    }
    jsonResponse(['ok' => true, 'html' => $html, 'count' => count($rows)]);
}

if ($action === 'add_response') {
    requireAccess('inquiry', 'edit');
    $fuId = (int) ($_POST['id'] ?? 0);
    if ($fuId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'Invalid follow-up.'], 400);
    }
    $response = trim((string) ($_POST['response'] ?? ''));
    if ($response === '') {
        jsonResponse(['ok' => false, 'error' => 'Response is required.'], 400);
    }
    $followUpAction = trim((string) ($_POST['follow_up_action'] ?? ''));
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'UPDATE inquiry_follow_ups SET response = ?, follow_up_action = ?, response_at = NOW(), response_by = ?, updated_by = ? WHERE id = ? AND inquiry_id = ?'
    );
    $stmt->bind_param('ssiiii', $response, $followUpAction, $userId, $userId, $fuId, $inquiryId);
    $ok = $stmt->execute();
    $stmt->close();

    jsonResponse([
        'ok' => (bool) $ok,
        'message' => 'Response saved.',
        'follow_up_action' => $followUpAction,
    ]);
}

if ($action === 'delete') {
    requireAccess('inquiry', 'edit');
    $fuId = (int) ($_POST['id'] ?? 0);
    if ($fuId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'Invalid follow-up.'], 400);
    }
    $ok = deleteFollowUp($fuId, (int) ($_SESSION['user_id'] ?? 0));
    jsonResponse(['ok' => (bool) $ok]);
}

jsonResponse(['ok' => false, 'error' => 'Invalid action.'], 400);
