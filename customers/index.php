<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/customer_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/followup_helper.php';

requireLogin();
requireAccess('customers', 'view');
ensureCustomerTables();
ensureMasterTables();

$canAdd = canAccess('customers', 'add');
$canDelete = canAccess('customers', 'delete');

$pageTitle = 'Customers';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];
$useSidebar = true;
$sidebarActive = 'customers';
require_once __DIR__ . '/../includes/header.php';

$toastMsg = '';
if (isset($_GET['msg'])) {
    $map = [
        'added' => 'Customer added successfully.',
        'updated' => 'Customer updated successfully.',
        'deleted' => 'Customer deleted successfully.',
        'restored' => 'Customer restored successfully.',
        'converted' => 'Inquiry converted to customer successfully.',
        'already_customer' => 'This inquiry was already converted to a customer.',
    ];
    $toastMsg = $map[$_GET['msg']] ?? '';
}

$countries = getMasterSelectOptions('countries');
$customerTypes = getCustomerTypeOptions();
$canEdit = canAccess('customers', 'edit');
$fuStatuses = getActiveMasterRows('follow_up_statuses', 'sort_order ASC, name ASC');
$fuReasons = getActiveMasterRows('follow_up_reasons', 'sort_order ASC, name ASC');
$fuThroughRows = getActiveMasterRows('follow_up_through', 'sort_order ASC, name ASC');
$fuStatusOptions = function_exists('getFollowUpStatuses') ? getFollowUpStatuses() : [];
$fuThroughOptions = function_exists('getFollowUpThroughOptions') ? getFollowUpThroughOptions() : [];
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button" class="crm-tool-btn" id="customerFilterToggle" title="Filters" aria-expanded="false" aria-controls="customerFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="customerSettingsMenu">
                <button type="button" class="crm-tool-btn" id="customerSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="customerExportExcel" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="customerPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <?php if ($canAdd): ?>
            <a href="<?php echo app_url('customers/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Customer
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#e08a0a;">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h1>Customers</h1>
                <p>Customer master &amp; converted inquiries</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="customerFilterCard" hidden>
        <form id="customerFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_q">Search</label>
                        <input type="text" id="flt_q" name="q" class="form-control" placeholder="No / Name / Phone / Email">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_customer_type_id">Customer Type</label>
                        <select id="flt_customer_type_id" name="customer_type_id" class="form-control js-select2">
                            <option value="">All</option>
                            <?php foreach ($customerTypes as $k => $v): ?>
                                <option value="<?php echo (int) $k; ?>"><?php echo htmlspecialchars($v); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_country_id">Country</label>
                        <select id="flt_country_id" name="country_id" class="form-control js-select2">
                            <option value="">All</option>
                            <?php foreach ($countries as $oid => $olabel): ?>
                                <option value="<?php echo (int) $oid; ?>"><?php echo htmlspecialchars((string) $olabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_state_id">State</label>
                        <select id="flt_state_id" name="state_id" class="form-control js-select2"></select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_city_id">City</label>
                        <select id="flt_city_id" name="city_id" class="form-control js-select2"></select>
                    </div>
                </div>
                <?php if ($canDelete): ?>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_record_status">Status</label>
                        <select id="flt_record_status" name="record_status" class="form-control js-select2">
                            <option value="all">All</option>
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3 crm-filter-actions">
                    <button type="button" class="btn-secondary" id="customerFilterReset"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table id="customerTable" class="display data-table crm-dt-table" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Customer Code</th>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Company</th>
                        <th>Phone / City</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</main>

<?php if ($canEdit): ?>
<!-- Add Follow-Up Modal -->
<div class="confirm-modal is-brand" id="custFollowupModal" hidden aria-hidden="true" role="dialog">
    <div class="confirm-modal-backdrop" data-close-cust-fu></div>
    <div class="confirm-modal-box is-followup-modal" style="max-width:650px;">
        <div class="fu-modal-head">
            <div class="fu-modal-title-wrap">
                <div class="fu-modal-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div><h3>Add Follow-Up</h3></div>
            </div>
            <button type="button" class="fu-modal-close" data-close-cust-fu aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="fu-modal-info" id="custFuInfo"></div>
        <form id="custFollowupForm" autocomplete="off" style="padding:16px;">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="customer_id" id="custFuCustomerId" value="0">
            <div class="crm-row">
                <div class="col-md-6">
                    <div class="form-group"><label>Date <span class="req">*</span></label>
                        <input type="date" name="follow_up_date" required value="<?php echo date('d-m-Y'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group"><label>Time</label>
                        <input type="time" name="follow_up_time" value="<?php echo date('H:i'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group"><label>Follow-Up Status</label>
                        <select name="follow_up_status_id" class="form-control">
                            <option value="0">Select</option>
                            <?php foreach ($fuStatuses as $fs): ?>
                            <option value="<?php echo (int) $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group"><label>Reason</label>
                        <select name="follow_up_reason_id" class="form-control">
                            <option value="0">Select</option>
                            <?php foreach ($fuReasons as $fr): ?>
                            <option value="<?php echo (int) $fr['id']; ?>"><?php echo htmlspecialchars($fr['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group"><label>Through</label>
                        <select name="follow_up_through" class="form-control">
                            <option value="">Select</option>
                            <?php foreach ($fuThroughOptions as $ftKey => $ftName): ?>
                            <option value="<?php echo htmlspecialchars((string) $ftKey); ?>"><?php echo htmlspecialchars($ftName); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="form-group"><label>Details</label>
                        <input type="text" name="follow_up_details" class="form-control" placeholder="Follow-up details..." maxlength="1000">
                    </div>
                </div>
            </div>
            <div class="confirm-modal-actions fu-modal-actions">
                <button type="button" class="btn-secondary" data-close-cust-fu>Close</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-plus"></i> Add Follow-Up</button>
            </div>
        </form>
    </div>
</div>

<!-- Follow-Up List Modal -->
<div class="confirm-modal is-brand" id="custFuListModal" hidden aria-hidden="true" role="dialog">
    <div class="confirm-modal-backdrop" data-close-cust-fulist></div>
    <div class="confirm-modal-box is-followup-modal" style="max-width:900px;">
        <div class="fu-modal-head">
            <div class="fu-modal-title-wrap">
                <div class="fu-modal-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div><h3 id="custFuListTitle">Follow-Up History</h3></div>
            </div>
            <button type="button" class="fu-modal-close" data-close-cust-fulist aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="fu-modal-info" id="custFuListInfo"></div>
        <div id="custFuListContent" style="padding:16px;max-height:60vh;overflow-y:auto;">
            <p class="crm-view-empty">Loading...</p>
        </div>
        <div class="confirm-modal-actions fu-modal-actions">
            <button type="button" class="btn-secondary" data-close-cust-fulist>Close</button>
            <button type="button" class="btn-primary" id="custFuListAddBtn"><i class="fa-solid fa-plus"></i> Add Follow-Up</button>
        </div>
    </div>
</div>

<!-- Response Modal -->
<div class="confirm-modal is-brand" id="custFuResponseModal" hidden aria-hidden="true" role="dialog">
    <div class="confirm-modal-backdrop" data-close-cust-resp></div>
    <div class="confirm-modal-box is-followup-modal" style="max-width:650px;">
        <div class="fu-modal-head">
            <div class="fu-modal-title-wrap">
                <div class="fu-modal-icon"><i class="fa-solid fa-reply"></i></div>
                <div><h3>Add Followup Response</h3></div>
            </div>
            <button type="button" class="fu-modal-close" data-close-cust-resp aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="fu-modal-info" id="custRespInfo"></div>
        <form id="custResponseForm" autocomplete="off" style="padding:16px;">
            <input type="hidden" name="action" value="add_response">
            <input type="hidden" name="customer_id" id="custRespCustomerId" value="0">
            <input type="hidden" name="id" id="custRespFuId" value="0">
            <div class="form-group">
                <label>Response <span class="req">*</span></label>
                <textarea name="response" class="form-control" rows="4" required placeholder="Response"></textarea>
            </div>
            <div class="form-group">
                <label>Follow-up Action</label>
                <select name="follow_up_action" id="custRespAction" class="form-control">
                    <option value="">Follow-up Action</option>
                    <option value="Next Follow-up">Next Follow-up</option>
                    <option value="End Follow up">End Follow up</option>
                </select>
            </div>
            <div class="form-group" id="custRespStatusWrap" hidden>
                <label>Follow-Up Status <span class="req">*</span></label>
                <select name="follow_up_status_id" id="custRespStatus" class="form-control">
                    <option value="0">Select Status</option>
                    <?php foreach ($fuStatusOptions as $sid => $sname): ?>
                    <option value="<?php echo (int) $sid; ?>"><?php echo htmlspecialchars((string) $sname); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="confirm-modal-actions fu-modal-actions">
                <button type="button" class="btn-secondary" data-close-cust-resp>Close</button>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
    window.CRM_TOAST_MSG = <?php echo json_encode($toastMsg); ?>;
    window.CRM_TOAST_MAP = {
        added: 'Customer added successfully.',
        updated: 'Customer updated successfully.',
        deleted: 'Customer deleted successfully.',
        restored: 'Customer restored successfully.',
        converted: 'Inquiry converted to customer successfully.',
        already_customer: 'This inquiry was already converted to a customer.'
    };
    window.CUSTOMER_TOAST_MSG = window.CRM_TOAST_MSG;
    window.CUSTOMER_AJAX_URL = <?php echo json_encode(app_url('customers/ajax_list.php')); ?>;
    window.CUSTOMER_FOLLOWUP_URL = <?php echo json_encode(app_url('customers/ajax_followup.php')); ?>;
    window.LOCATION_OPTIONS_URL = <?php echo json_encode(app_url('api/location/options.php')); ?>;
</script>
<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/location_cascade.js',
    'assets/js/customer_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
