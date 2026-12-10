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
$catOptions = getMasterSelectOptions('expense_categories');

$pageTitle = 'Expense';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'expenses';

require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button" class="crm-tool-btn" id="expFilterToggle" title="Filters" aria-expanded="false" aria-controls="expFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="expSettingsMenu">
                <button type="button" class="crm-tool-btn" id="expSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="expExportBtn" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="expPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <a href="<?php echo app_url('expense/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Expense
            </a>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0d9488;"><i class="fa-solid fa-receipt"></i></div>
            <div>
                <h1>Expense</h1>
                <p>Team expenses submitted from app</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="expFilterCard" hidden>
        <form id="expFilterForm" class="crm-filter-bar" autocomplete="off">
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
                        <label for="flt_cat_id">Expense Category</label>
                        <select id="flt_cat_id" name="expense_category_id" class="form-control js-select2">
                            <option value="">All</option>
                            <?php foreach ($catOptions as $cid => $cname): ?>
                                <option value="<?php echo (int) $cid; ?>"><?php echo htmlspecialchars((string) $cname); ?></option>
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
                    <button type="button" class="btn-secondary" id="expFilterReset">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="expenseTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Date</th>
                        <th>Team Person</th>
                        <th>Category</th>
                        <th>Sub Category</th>
                        <th>Req. Amt.</th>
                        <th>Pass Amt.</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>

<!-- Pass Modal -->
<div class="modal-overlay" id="expPassModal" hidden>
    <div class="modal-box">
        <button type="button" class="modal-close" id="expPassClose">&times;</button>
        <h3 class="modal-title">Update Status</h3>
        <form id="expPassForm" autocomplete="off">
            <input type="hidden" name="id" id="expPassId">
            <div class="form-group" style="margin:16px 0;">
                <label>Pass Amount</label>
                <input type="number" name="pass_amount" id="expPassAmount" class="form-control" step="0.01" min="0" placeholder="Enter amount" required>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:20px;">
                <button type="button" class="btn-secondary" id="expPassCancel">Close</button>
                <button type="submit" class="btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="expRejectModal" hidden>
    <div class="modal-box">
        <button type="button" class="modal-close" id="expRejectClose">&times;</button>
        <h3 class="modal-title">Update Status</h3>
        <form id="expRejectForm" autocomplete="off">
            <input type="hidden" name="id" id="expRejectId">
            <div class="form-group" style="margin:16px 0;">
                <label>Reason</label>
                <textarea name="remarks" id="expRejectReason" class="form-control" rows="4" placeholder="Enter reason" required></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:20px;">
                <button type="button" class="btn-secondary" id="expRejectCancel">Close</button>
                <button type="submit" class="btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.45);z-index:9999;display:flex;align-items:center;justify-content:center;}
.modal-overlay[hidden]{display:none;}
.modal-box{background:#fff;border-radius:8px;padding:24px;width:100%;max-width:460px;position:relative;box-shadow:0 8px 32px rgba(0,0,0,.18);}
.modal-close{position:absolute;top:12px;right:14px;background:none;border:none;font-size:22px;cursor:pointer;color:#64748b;line-height:1;}
.modal-title{font-size:18px;font-weight:600;margin:0 0 4px;color:#0f172a;}
.exp-status-dropdown{position:relative;display:inline-block;}
.exp-status-btn{border:none;border-radius:6px;padding:5px 14px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px;}
.exp-status-btn.is-pending{background:#fef3c7;color:#b45309;}
.exp-status-menu{position:absolute;top:100%;left:0;z-index:50;background:#fff;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,.14);min-width:120px;overflow:hidden;margin-top:4px;}
.exp-status-menu[hidden]{display:none;}
.exp-status-opt{display:block;width:100%;border:none;background:none;padding:10px 16px;text-align:left;font-size:14px;cursor:pointer;color:#334155;}
.exp-status-opt:hover{background:#f1f5f9;}
</style>

<script>
    window.EXPENSE_AJAX_URL = <?php echo json_encode(app_url('expense/ajax_list.php')); ?>;
    window.EXPENSE_STATUS_URL = <?php echo json_encode(app_url('expense/ajax_status.php')); ?>;
    window.EXPENSE_DELETE_URL = <?php echo json_encode(app_url('expense/ajax_delete.php')); ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/expense_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
