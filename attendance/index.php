<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/attendance_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('users', 'view') && !canAccess('inquiry', 'view')) {
    requireAccess('users', 'view');
}
ensureAttendanceTables();

$userOptions = fetchStaffUsers('active');
$pageTitle = 'Attendance';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'team_attendance';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button" class="crm-tool-btn" id="attFilterToggle" title="Filters" aria-expanded="false" aria-controls="attFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="attSettingsMenu">
                <button type="button" class="crm-tool-btn" id="attSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="attExportBtn" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="attPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#ea580c;"><i class="fa-solid fa-user-check"></i></div>
            <div>
                <h1>Attendance</h1>
                <p>Team attendance by date (synced from mobile app)</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="attFilterCard" hidden>
        <form id="attFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_date_from">From Date</label>
                        <input type="date" id="flt_date_from" name="date_from" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_date_to">To Date</label>
                        <input type="date" id="flt_date_to" name="date_to" class="form-control">
                    </div>
                </div>
                <?php if (isAdmin()): ?>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_user_id">Team Person</label>
                        <select id="flt_user_id" name="user_id" class="form-control js-select2">
                            <option value="">All</option>
                            <?php foreach ($userOptions as $u): ?>
                                <option value="<?php echo (int) $u['id']; ?>">
                                    <?php echo htmlspecialchars(trim((string) ($u['full_name'] ?: $u['username']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_att_status">Status</label>
                        <select id="flt_att_status" name="attendance_status" class="form-control js-select2">
                            <option value="">All</option>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="half_day">Half Day</option>
                            <option value="absent">Absent</option>
                            <option value="on_leave">On Leave</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="attFilterReset">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="attendanceTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Date</th>
                        <th>Team Person</th>
                        <th>Status</th>
                        <th>Punch In</th>
                        <th>Punch Out</th>
                        <th>Working Hours</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>
<script>
    window.ATTENDANCE_AJAX_URL = <?php echo json_encode(app_url('attendance/ajax_list.php')); ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/attendance_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
