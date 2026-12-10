<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/expense_leave_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('users', 'view') && !canAccess('inquiry', 'view')) {
    requireAccess('users', 'view');
}
ensureExpenseLeaveTables();

$userOptions = fetchStaffUsers('active');
$leaveTypeOptions = getMasterSelectOptions('leave_types');

$pageTitle = 'Leave Application';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'leave_applications';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button" class="crm-tool-btn" id="leaveFilterToggle" title="Filters" aria-expanded="false" aria-controls="leaveFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="leaveSettingsMenu">
                <button type="button" class="crm-tool-btn" id="leaveSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="leaveExportBtn" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="leavePrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <a href="<?php echo app_url('leave/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Leave Application
            </a>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#7c3aed;"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <h1>Leave Application</h1>
                <p>Team leave requests</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="leaveFilterCard" hidden>
        <form id="leaveFilterForm" class="crm-filter-bar" autocomplete="off">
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
                        <label for="flt_leave_type_id">Leave Type</label>
                        <select id="flt_leave_type_id" name="leave_type_id" class="form-control js-select2">
                            <option value="">All</option>
                            <?php foreach ($leaveTypeOptions as $ltId => $ltName): ?>
                                <option value="<?php echo (int) $ltId; ?>"><?php echo htmlspecialchars((string) $ltName); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_approval">Approval Status</label>
                        <select id="flt_approval" name="approval_status" class="form-control js-select2">
                            <option value="">All</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="leaveFilterReset">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="leaveTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Team Person</th>
                        <th>Leave Type</th>
                        <th>From Date</th>
                        <th>To Date</th>
                        <th>Reject Reason</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>

<!-- Reject modal (reason required) -->
<div class="modal-overlay" id="leaveRejectModal" hidden>
    <div class="modal-box">
        <div class="modal-header">
            <h3>Reject Leave</h3>
            <button type="button" class="modal-close" id="leaveRejectClose">&times;</button>
        </div>
        <form id="leaveRejectForm">
            <input type="hidden" id="leaveRejectId">
            <div class="form-group">
                <label for="leaveRejectReason">Reject Reason <span class="required">*</span></label>
                <textarea id="leaveRejectReason" class="form-control" rows="3" placeholder="Enter reject reason" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" id="leaveRejectCancel">Cancel</button>
                <button type="submit" class="btn-primary" style="background:#dc2626;border-color:#dc2626;">Reject</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.LEAVE_AJAX_URL = <?php echo json_encode(app_url('leave/ajax_list.php')); ?>;
    window.LEAVE_STATUS_URL = <?php echo json_encode(app_url('leave/ajax_status.php')); ?>;
    window.LEAVE_DELETE_URL = <?php echo json_encode(app_url('leave/delete.php')); ?>;
    window.CRM_TOAST_MAP = {
        added: 'Leave application added successfully.',
        updated: 'Leave application updated successfully.',
        deleted: 'Leave application deleted successfully.'
    };
</script>
<style>
.modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.45);z-index:9999;display:flex;align-items:center;justify-content:center;}
.modal-overlay[hidden]{display:none;}
.modal-box{background:#fff;border-radius:8px;padding:24px;width:100%;max-width:460px;position:relative;box-shadow:0 8px 32px rgba(0,0,0,.18);}
.modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;}
.modal-header h3{font-size:18px;font-weight:600;margin:0;color:#0f172a;}
.modal-close{background:none;border:none;font-size:22px;cursor:pointer;color:#64748b;line-height:1;}
.modal-footer{display:flex;gap:10px;justify-content:flex-end;margin-top:16px;}
.exp-status-dropdown{position:relative;display:inline-block;}
.exp-status-btn{border:none;border-radius:6px;padding:5px 14px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px;}
.exp-status-btn.is-pending{background:#fef3c7;color:#b45309;}
.exp-status-menu{position:absolute;top:100%;left:0;z-index:50;background:#fff;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,.14);min-width:120px;overflow:hidden;margin-top:4px;}
.exp-status-menu[hidden]{display:none;}
.exp-status-opt{display:block;width:100%;border:none;background:none;padding:10px 16px;text-align:left;font-size:14px;cursor:pointer;color:#334155;}
.exp-status-opt:hover{background:#f1f5f9;}
</style>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/leave_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
