<?php
/**
 * AJAX — Add / List / Delete follow-ups for an inquiry
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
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
if (!$inq || (int) ($inq['status'] ?? 0) !== 1 || !canAccessInquiryRecord($inq)) {
    jsonResponse(['ok' => false, 'error' => 'Inquiry not found or access denied.'], 403);
}

if ($action === 'add') {
    requireAccess('inquiry', 'edit');

    $rawDate = trim((string) ($_POST['follow_up_date'] ?? ''));
    $date = $rawDate !== '' ? (parseDateInput($rawDate) ?: $rawDate) : '';
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        jsonResponse(['ok' => false, 'error' => 'Valid follow-up date is required.'], 400);
    }

    $companyName = trim((string) ($inq['company_name'] ?? ''));
    if ($companyName === '') {
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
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
        'company_name'         => $companyName,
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
    $html = '';
    if (empty($rows)) {
        $html = '<p class="crm-view-empty">No follow-ups yet.</p>';
    } else {
        $html .= '<div class="table-wrap"><table class="data-table" style="width:100%">';
        $html .= '<thead><tr><th>Date</th><th>Time</th><th>Inquiry Status</th><th>Follow-Up Status</th><th>Reason</th><th>Through</th><th>Details</th><th>By</th><th>Action</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $fDate = $r['follow_up_date'] !== null ? date('d-m-Y', strtotime($r['follow_up_date'])) : '—';
            $fTime = trim((string) ($r['follow_up_time'] ?? ''));
            $fTime = $fTime !== '' ? date('h:i A', strtotime($fTime)) : '—';
            $stId = (int) ($r['follow_up_status_id'] ?? 0);
            $stName = htmlspecialchars(trim((string) ($r['fu_status_name'] ?? ($fuStatuses[$stId] ?? ''))) ?: '—');
            $inqStId = (int) ($r['inquiry_status_id'] ?? 0);
            $inqStName = htmlspecialchars(trim((string) ($r['inq_status_name'] ?? ($inqStatuses[$inqStId] ?? ''))) ?: '—');
            $reasonName = htmlspecialchars(trim((string) ($r['reason_name'] ?? '')) ?: '—');
            $throughName = htmlspecialchars(trim((string) ($r['through_name'] ?? '')) ?: '—');
            $detailRaw = trim((string) ($r['follow_up_details'] ?? ''));
            if ($detailRaw === '') {
                $detailRaw = trim((string) ($r['notes'] ?? ''));
            }
            $details = htmlspecialchars($detailRaw !== '' ? $detailRaw : '—');
            $byName = htmlspecialchars(trim((string) ($r['created_by_name'] ?? '')) !== '' ? $r['created_by_name'] : '—');
            $fId = (int) $r['id'];
            $isPast = strtotime($r['follow_up_date']) < strtotime(date('Y-m-d'));
            $isToday = $r['follow_up_date'] === date('Y-m-d');
            $rowClass = $isToday ? ' class="fu-row-today"' : ($isPast ? ' class="fu-row-past"' : '');

            $html .= '<tr' . $rowClass . '>';
            $html .= '<td>' . htmlspecialchars($fDate) . ($isToday ? ' <span class="badge-today">Today</span>' : '') . '</td>';
            $html .= '<td>' . htmlspecialchars($fTime) . '</td>';
            $html .= '<td>' . $inqStName . '</td>';
            $html .= '<td>' . $stName . '</td>';
            $html .= '<td>' . $reasonName . '</td>';
            $html .= '<td>' . $throughName . '</td>';
            $html .= '<td>' . nl2br($details) . '</td>';
            $html .= '<td>' . $byName . '</td>';
            $html .= '<td><button type="button" class="btn-icon-sm btn-danger-sm js-fu-delete" data-id="' . $fId . '" title="Delete"><i class="fa-solid fa-trash"></i></button></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
    }
    jsonResponse(['ok' => true, 'html' => $html, 'count' => count($rows)]);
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
