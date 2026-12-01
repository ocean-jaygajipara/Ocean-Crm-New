<?php
/**
 * Follow-Ups — All follow-ups list
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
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

// Fetch follow-up statuses for filter
$fuStatuses = getActiveMasterRows('follow_up_statuses', 'sort_order ASC, name ASC');

// Filter params
$filterStatus = trim($_GET['status'] ?? 'upcoming');
$filterFuStatusId = (int) ($_GET['fu_status_id'] ?? 0);

$today = date('Y-m-d');

$where = ['f.status = 1', 'i.status = 1'];
$params = [];
$types = '';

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

$sql = "SELECT f.*, i.inquiry_no, i.customer_name, i.company_name AS inq_company_name, i.assign_to,
               u.full_name AS created_by_name,
               au.full_name AS assign_to_name,
               fs.name AS fu_status_name,
               ins.name AS inq_status_name,
               fr.name AS reason_name,
               COALESCE(NULLIF(f.follow_up_through, ''), ft.name) AS through_name
        FROM inquiry_follow_ups f
        JOIN inquiries i ON i.id = f.inquiry_id
        LEFT JOIN users u ON u.id = f.created_by
        LEFT JOIN users au ON au.id = i.assign_to
        LEFT JOIN master_follow_up_statuses fs ON fs.id = f.follow_up_status_id AND fs.status = 1
        LEFT JOIN master_inquiry_statuses ins ON ins.id = f.inquiry_status_id AND ins.status = 1
        LEFT JOIN master_follow_up_reasons fr ON fr.id = f.follow_up_reason_id AND fr.status = 1
        LEFT JOIN master_follow_up_through ft ON ft.id = f.follow_up_through_id AND ft.status = 1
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
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <div>
            <h1 style="margin:0;font-size:1.35rem;font-weight:700;color:var(--color-heading,#1e293b);">
                <i class="fa-solid fa-clock-rotate-left" style="color:var(--color-primary,#2563eb);margin-right:8px;"></i>Follow-Ups
            </h1>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" style="margin-bottom:16px;">
        <form method="get" class="crm-filter-bar" autocomplete="off">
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
                    <a href="<?php echo app_url('inquiry/followups.php'); ?>" class="btn-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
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
                        <th>Assigned To</th>
                        <th>Created By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $idx => $r):
                        $fuDate = $r['follow_up_date'] ?? '';
                        $isToday = ($fuDate === $today);
                        $isOverdue = ($fuDate !== '' && $fuDate < $today);
                        $rowClass = $isToday ? 'fu-row-today' : ($isOverdue ? 'fu-row-overdue' : '');
                        $compShow = trim((string) ($r['company_name'] ?? ''));
                        if ($compShow === '') {
                            $compShow = trim((string) ($r['inq_company_name'] ?? ''));
                        }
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
                        <td><?php echo htmlspecialchars($r['assign_to_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($r['created_by_name'] ?? '—'); ?></td>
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
window.MASTER_TOAST_MSG = '';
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
