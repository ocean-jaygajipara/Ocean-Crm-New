<?php
/**
 * Follow-Ups — All follow-ups list (Active / Deleted / All)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/followup_helper.php';

requireLogin();
requireAccess('inquiry', 'view');
ensureInquiryTables();

$pageTitle = 'Follow-Ups';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'followups';

require_once __DIR__ . '/../includes/header.php';

$conn = getDBConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$isAdm = isAdmin();
$canDelete = canAccess('inquiry', 'delete');

// Fetch follow-up statuses for filter
$fuStatuses = getActiveMasterRows('follow_up_statuses', 'sort_order ASC, name ASC');

// Filter params
$filterStatus = trim($_GET['status'] ?? 'upcoming');
$filterFuStatusId = (int) ($_GET['fu_status_id'] ?? 0);
$recordStatus = strtolower(trim((string) ($_GET['record_status'] ?? 'active')));
if ($recordStatus === 'inactive') {
    $recordStatus = 'deleted';
}
if (!in_array($recordStatus, ['active', 'deleted', 'all'], true)) {
    $recordStatus = 'active';
}
if (!$canDelete && $recordStatus !== 'active') {
    $recordStatus = 'active';
}

$today = date('Y-m-d');

$where = ["i.status = 'active'"];
$params = [];
$types = '';

if ($recordStatus === 'active') {
    $where[] = "f.status = 'active'";
} elseif ($recordStatus === 'deleted') {
    $where[] = "f.status = 'inactive'";
}
// 'all' → no follow-up status filter

if ($recordStatus !== 'deleted') {
    if ($filterStatus === 'upcoming') {
        $where[] = 'f.follow_up_date >= ?';
        $types .= 's';
        $params[] = $today;
    } elseif ($filterStatus === 'overdue') {
        $where[] = 'f.follow_up_date < ?';
        $types .= 's';
        $params[] = $today;
    } elseif ($filterStatus === 'today') {
        $where[] = 'f.follow_up_date = ?';
        $types .= 's';
        $params[] = $today;
    }
}

if ($filterFuStatusId > 0) {
    $where[] = 'f.follow_up_status_id = ?';
    $types .= 'i';
    $params[] = $filterFuStatusId;
}

if (!$isAdm) {
    $where[] = '(i.assign_to = ? OR i.created_by = ?)';
    $types .= 'ii';
    $params[] = $userId;
    $params[] = $userId;
}

$sql = "SELECT f.*, i.inquiry_no, i.customer_name, i.company_name AS inq_company_name,
               fs.name AS fu_status_name,
               ins.name AS inq_status_name,
               fr.name AS reason_name,
               COALESCE(NULLIF(f.follow_up_through, ''), ft.name) AS through_name
        FROM inquiry_follow_ups f
        JOIN inquiries i ON i.id = f.inquiry_id
        LEFT JOIN master_follow_up_statuses fs ON fs.id = f.follow_up_status_id AND fs.status = 'active'
        LEFT JOIN master_inquiry_statuses ins ON ins.id = f.inquiry_status_id AND ins.status = 'active'
        LEFT JOIN master_follow_up_reasons fr ON fr.id = f.follow_up_reason_id AND fr.status = 'active'
        LEFT JOIN master_follow_up_through ft ON ft.id = f.follow_up_through_id AND ft.status = 'active'
        WHERE " . implode(' AND ', $where) . "
        ORDER BY f.follow_up_date ASC, f.follow_up_time ASC, f.id DESC
        LIMIT 500";

$stmt = $conn->prepare($sql);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$msg = trim((string) ($_GET['msg'] ?? ''));
$toastMsg = '';
if ($msg === 'restored') {
    $toastMsg = 'Follow-up restored successfully.';
} elseif ($msg === 'error') {
    $toastMsg = 'Restore failed.';
}
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <div>
            <h1 style="margin:0;font-size:1.35rem;font-weight:700;color:var(--color-heading,#1e293b);">
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--color-primary,#2563eb);margin-right:8px;"></i>Follow-Ups
            </h1>
        </div>
    </div>

    <?php if ($canDelete): ?>
    <div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap;">
        <?php
        $rsFilters = ['active' => 'Active', 'deleted' => 'Deleted', 'all' => 'All'];
        foreach ($rsFilters as $rk => $rl):
            $qs = $_GET;
            $qs['record_status'] = $rk;
            $href = app_url('inquiry/followups.php?' . http_build_query($qs));
            $cls = $recordStatus === $rk ? 'btn-primary' : 'btn-secondary';
        ?>
            <a href="<?php echo htmlspecialchars($href); ?>" class="btn-sm <?php echo $cls; ?>"><?php echo htmlspecialchars($rl); ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="data-card data-card-pad crm-filter-card" style="margin-bottom:16px;">
        <form method="get" class="crm-filter-bar" autocomplete="off">
            <input type="hidden" name="record_status" value="<?php echo htmlspecialchars($recordStatus); ?>">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_status">Period</label>
                        <select id="flt_status" name="status" class="form-control">
                            <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="today" <?php echo $filterStatus === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="upcoming" <?php echo $filterStatus === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="overdue" <?php echo $filterStatus === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_fu_status_id">Follow-Up Status</label>
                        <select id="flt_fu_status_id" name="fu_status_id" class="form-control">
                            <option value="">All</option>
                            <?php foreach ($fuStatuses as $fs): ?>
                            <option value="<?php echo (int) $fs['id']; ?>" <?php echo $filterFuStatusId === (int) $fs['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($fs['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a href="<?php echo app_url('inquiry/followups.php?record_status=' . urlencode($recordStatus)); ?>" class="btn-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad">
        <div class="table-wrap">
            <table class="display data-table crm-dt-table nowrap" id="followupsTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Inquiry</th>
                        <th>Customer / Company</th>
                        <th>Inquiry Status</th>
                        <th>Follow-Up Status</th>
                        <th>Reason</th>
                        <th>Through</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $idx => $r):
                        $fuDate = $r['follow_up_date'] ?? '';
                        $isToday = ($fuDate === $today);
                        $isOverdue = ($fuDate !== '' && $fuDate < $today);
                        $rowClass = $isToday ? 'fu-row-today' : ($isOverdue ? 'fu-row-overdue' : '');
                        $compShow = trim((string) ($r['inq_company_name'] ?? ''));
                        $detShow = trim((string) ($r['follow_up_details'] ?? ''));
                        if ($detShow === '') {
                            $detShow = trim((string) ($r['notes'] ?? ''));
                        }
                    ?>
                    <tr class="<?php echo $rowClass; ?>">
                        <td class="text-center"><?php echo $idx + 1; ?></td>
                        <td><?php echo $fuDate !== '' ? date('d-m-Y', strtotime($fuDate)) : '—'; ?></td>
                        <td><?php echo !empty($r['follow_up_time']) ? date('h:i A', strtotime($r['follow_up_time'])) : '—'; ?></td>
                        <td>
                            <a href="<?php echo app_url('inquiry/view.php?id=' . (int) $r['inquiry_id']); ?>" class="crm-link">
                                <?php echo htmlspecialchars($r['inquiry_no'] ?? '#' . $r['inquiry_id']); ?>
                            </a>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($r['customer_name'] ?? '—'); ?>
                            <?php if ($compShow !== ''): ?>
                                <div style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($compShow); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars(trim((string) ($r['inq_status_name'] ?? '')) ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars(trim((string) ($r['fu_status_name'] ?? '')) ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars(trim((string) ($r['reason_name'] ?? '')) ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars(trim((string) ($r['through_name'] ?? '')) ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars($detShow !== '' ? mb_substr($detShow, 0, 80) : '—'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<style>
.fu-row-today { background: #fffbeb !important; }
.fu-row-overdue { background: #fef2f2 !important; opacity: 0.75; }
.crm-link { color: var(--color-primary, #2563eb); text-decoration: none; font-weight: 600; }
.crm-link:hover { text-decoration: underline; }
</style>
<script>
window.MASTER_TOAST_MSG = <?php echo json_encode($toastMsg); ?>;
</script>
<?php
$extraJs = [
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
];
require_once __DIR__ . '/../includes/footer.php';
?>
<script>
jQuery(function() {
    if (window.MASTER_TOAST_MSG && window.toastr) {
        toastr.success(window.MASTER_TOAST_MSG);
    }
    if (jQuery.fn.DataTable && document.getElementById('followupsTable')) {
        jQuery('#followupsTable').DataTable({
            paging: true,
            pageLength: 25,
            order: [[1, 'asc']],
            columnDefs: [{ orderable: false, targets: 0 }],
            language: {
                search: '', searchPlaceholder: 'Search...',
                lengthMenu: '_MENU_ per page',
                emptyTable: 'No follow-ups found',
                zeroRecords: 'No matching follow-ups'
            },
            dom: '<"crm-dt-toolbar"<"crm-dt-left"l><"crm-dt-right"f>>rt<"crm-dt-footer"<"crm-dt-info"i><"crm-dt-pager"p>>'
        });
    }
});
</script>
