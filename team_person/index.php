<?php
/**
 * Staff Users — list (Admin only)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbsync.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

requireAdmin();
ensureRoleTables();
ensureMasterTables();

$recordStatus = apiNormalizeRecordStatusFilter($_GET['record_status'] ?? 'all');
$filters = [
    'q'              => trim((string) ($_GET['q'] ?? '')),
    'department_id'  => (int) ($_GET['department_id'] ?? 0),
    'designation_id' => (int) ($_GET['designation_id'] ?? 0),
    'role_id'        => trim((string) ($_GET['role_id'] ?? '')),
    'reports_to'     => trim((string) ($_GET['reports_to'] ?? '')),
];
$rows = fetchStaffUsers($recordStatus, $filters);

$departments = getMasterSelectOptions('departments');
$designationsCascade = [];
foreach (getActiveMasterRows('designations', 'name ASC') as $r) {
    $designationsCascade[] = [
        'id'            => (int) ($r['id'] ?? 0),
        'name'          => (string) ($r['name'] ?? ''),
        'department_id' => (int) ($r['department_id'] ?? 0),
    ];
}
$roleOptions = fetchRoles(true, 'active');
$managerOptions = fetchStaffUsers('active');

$pageTitle = 'Team Person';
$useSidebar = true;
$sidebarMode = 'workspace';
$sidebarActive = 'staff_users';
$extraCss = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
];

require_once __DIR__ . '/../includes/header.php';

$toast = '';
$toastType = 'success';
if (isset($_GET['msg'])) {
    $map = [
        'added'    => 'Team person created.',
        'updated'  => 'Team person updated.',
        'deleted'   => 'Team person soft-deleted.',
        'restored'  => 'Team person restored.',
        'app_perms' => 'App rights / permissions saved.',
        'error'     => (string) ($_GET['err'] ?? 'Something went wrong.'),
    ];
    $toast = $map[$_GET['msg']] ?? '';
    if ($_GET['msg'] === 'error') {
        $toastType = 'error';
    }
}
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('roles/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Roles
        </a>
        <div class="toolbar-actions crm-list-tools">
            <button type="button"
                    class="crm-tool-btn"
                    id="userFilterToggle"
                    title="Filters"
                    aria-expanded="false"
                    aria-controls="userFilterCard">
                <i class="fa-solid fa-filter"></i>
            </button>
            <div class="crm-tool-dropdown" id="userSettingsMenu">
                <button type="button" class="crm-tool-btn" id="userSettingsBtn" title="Settings" aria-expanded="false" aria-haspopup="true">
                    <i class="fa-solid fa-gear"></i>
                </button>
                <div class="crm-tool-menu" role="menu" hidden>
                    <button type="button" class="crm-tool-menu-item" id="userExportExcel" role="menuitem">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="crm-tool-menu-item" id="userPrintBtn" role="menuitem">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>
            <a href="<?php echo app_url('team_person/add.php'); ?>" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Add Team Person
            </a>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#1D4ED8;">
                <i class="fa-solid fa-user-gear"></i>
            </div>
            <div>
                <h1>Team Person</h1>
                <p>Team hierarchy (Reports To) &middot; Admin always has full access</p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad crm-filter-card" id="userFilterCard" hidden>
        <form method="get" action="<?php echo htmlspecialchars(app_url('team_person/index.php')); ?>" id="userFilterForm" class="crm-filter-bar" autocomplete="off">
            <div class="crm-row">
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_q">Search</label>
                        <input type="text"
                               id="flt_q"
                               name="q"
                               class="form-control"
                               value="<?php echo htmlspecialchars($filters['q']); ?>"
                               placeholder="Name / Emp Code / Username">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_department_id">Department</label>
                        <select id="flt_department_id" name="department_id" class="form-control js-select2 js-user-filter">
                            <option value="">All</option>
                            <?php foreach ($departments as $did => $dname): ?>
                                <option value="<?php echo (int) $did; ?>" <?php echo $filters['department_id'] === (int) $did ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) $dname); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_designation_id">Designation</label>
                        <select id="flt_designation_id" name="designation_id" class="form-control js-select2 js-user-filter">
                            <option value="">All</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_role_id">Role</label>
                        <select id="flt_role_id" name="role_id" class="form-control js-select2 js-user-filter">
                            <option value="">All</option>
                            <option value="admin" <?php echo $filters['role_id'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            <?php foreach ($roleOptions as $r): ?>
                                <?php $rid = (int) ($r['id'] ?? 0); ?>
                                <option value="<?php echo $rid; ?>" <?php echo $filters['role_id'] === (string) $rid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) ($r['name'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_reports_to">Reports To</label>
                        <select id="flt_reports_to" name="reports_to" class="form-control js-select2 js-user-filter">
                            <option value="">All</option>
                            <option value="none" <?php echo $filters['reports_to'] === 'none' ? 'selected' : ''; ?>>None (Top Level)</option>
                            <?php foreach ($managerOptions as $mu): ?>
                                <?php $muId = (int) ($mu['id'] ?? 0); ?>
                                <option value="<?php echo $muId; ?>" <?php echo $filters['reports_to'] === (string) $muId ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) (($mu['full_name'] ?? '') !== '' ? $mu['full_name'] : ($mu['username'] ?? ''))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group crm-filter-item">
                        <label for="flt_record_status">Status</label>
                        <select id="flt_record_status" name="record_status" class="form-control js-select2">
                            <option value="all" <?php echo $recordStatus === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="active" <?php echo $recordStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $recordStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 crm-filter-actions">
                    <a href="<?php echo htmlspecialchars(app_url('team_person/index.php')); ?>" class="btn-secondary" id="userFilterReset">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="data-card data-card-pad crm-dt-shell">
        <div class="table-wrap crm-dt-wrap">
            <table class="display data-table crm-dt-table" id="usersTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Sr</th>
                        <th>Name</th>
                        <th>Emp. Code</th>
                        <th>Username</th>
                        <th>Department</th>
                        <th>Role</th>
                        <th>Reports To</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $i => $u): ?>
                        <?php
                        $uDeptId = (int) ($u['department_id'] ?? 0);
                        $uDesigId = (int) ($u['designation_id'] ?? 0);
                        $uRoleId = (int) ($u['role_id'] ?? 0);
                        $uRoleKey = $uRoleId <= 0 ? 'admin' : (string) $uRoleId;
                        $uReportsToId = (int) ($u['reports_to'] ?? 0);
                        $uReportsToKey = $uReportsToId <= 0 ? 'none' : (string) $uReportsToId;
                        $uSearchHaystack = strtolower(trim(implode(' ', [
                            (string) ($u['full_name'] ?? ''),
                            (string) ($u['employee_code'] ?? ''),
                            (string) ($u['username'] ?? ''),
                            (string) ($u['department_name'] ?? ''),
                            (string) ($u['designation_name'] ?? ''),
                            $uRoleId <= 0 ? 'Admin' : (string) ($u['role_name'] ?? ''),
                            (string) ($u['reports_to_name'] ?? ''),
                        ])));
                        $uNameDisplay = trim((string) (($u['full_name'] ?? '') !== '' ? $u['full_name'] : ($u['username'] ?? 'user')));
                        $uIsDeleted = !empty($u['deleted_at']);
                        $uIsActive = !$uIsDeleted && dbIsStatusActive($u['status'] ?? 0);
                        $uIsSelf = ((int) ($u['id'] ?? 0) === (int) ($_SESSION['user_id'] ?? 0));
                        ?>
                        <tr class="js-user-row"
                            data-id="<?php echo (int) ($u['id'] ?? 0); ?>"
                            data-name="<?php echo htmlspecialchars($uNameDisplay); ?>"
                            data-dept="<?php echo $uDeptId; ?>"
                            data-desig="<?php echo $uDesigId; ?>"
                            data-role="<?php echo htmlspecialchars($uRoleKey); ?>"
                            data-reports-to="<?php echo htmlspecialchars($uReportsToKey); ?>"
                            data-search="<?php echo htmlspecialchars($uSearchHaystack); ?>">
                            <td class="js-user-sr"><?php echo $i + 1; ?></td>
                            <td><strong><?php echo htmlspecialchars((string) ($u['full_name'] ?? '')); ?></strong></td>
                            <td><?php
                                $empCode = trim((string) ($u['employee_code'] ?? ''));
                                echo $empCode !== '' ? htmlspecialchars($empCode) : '<span class="text-muted">&mdash;</span>';
                            ?></td>
                            <td><?php echo htmlspecialchars((string) ($u['username'] ?? '')); ?></td>
                            <td>
                                <?php
                                $deptName = trim((string) ($u['department_name'] ?? ''));
                                $desigName = trim((string) ($u['designation_name'] ?? ''));
                                if ($deptName !== ''):
                                ?>
                                    <div><?php echo htmlspecialchars($deptName); ?></div>
                                    <?php if ($desigName !== ''): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($desigName); ?></small>
                                    <?php endif; ?>
                                <?php elseif ($desigName !== ''): ?>
                                    <?php echo htmlspecialchars($desigName); ?>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td><?php
                                if ($uRoleId <= 0) {
                                    echo 'Admin';
                                } elseif (!empty($u['role_name'])) {
                                    echo htmlspecialchars((string) $u['role_name']);
                                } else {
                                    echo '<span class="text-muted">&mdash;</span>';
                                }
                            ?></td>
                            <td>
                                <?php
                                $mgrName = trim((string) ($u['reports_to_name'] ?? ''));
                                echo $mgrName !== '' ? htmlspecialchars($mgrName) : '<span class="text-muted">&mdash;</span>';
                                ?>
                            </td>
                            <td class="crm-col-status">
                                <?php if ($uIsDeleted): ?>
                                    <span class="badge badge-muted">Inactive</span>
                                <?php elseif ($uIsSelf): ?>
                                    <span class="badge badge-success" title="You cannot change your own status">Active</span>
                                <?php else: ?>
                                    <?php $uCurStatus = $uIsActive ? 'active' : 'inactive'; ?>
                                    <div class="crm-action-menu crm-status-menu"
                                         data-id="<?php echo (int) ($u['id'] ?? 0); ?>"
                                         data-status="<?php echo $uCurStatus; ?>">
                                        <button type="button"
                                                class="crm-status-pill js-user-status-trigger <?php echo $uIsActive ? 'is-user-active' : 'is-user-inactive'; ?>"
                                                aria-haspopup="true"
                                                aria-expanded="false">
                                            <span class="js-user-status-label"><?php echo $uIsActive ? 'Active' : 'Inactive'; ?></span>
                                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                                        </button>
                                        <ul class="crm-action-dropdown crm-status-dropdown" role="menu" hidden>
                                            <li>
                                                <button type="button"
                                                        class="crm-action-item is-success js-user-status-opt<?php echo $uIsActive ? ' is-current' : ''; ?>"
                                                        data-status="active"
                                                        role="menuitem">
                                                    <i class="fa-solid fa-circle-check"></i>
                                                    <span>Active</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button"
                                                        class="crm-action-item is-danger js-user-status-opt<?php echo !$uIsActive ? ' is-current' : ''; ?>"
                                                        data-status="inactive"
                                                        role="menuitem">
                                                    <i class="fa-solid fa-circle-xmark"></i>
                                                    <span>Inactive</span>
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell js-user-actions">
                                <?php if (!$uIsDeleted): ?>
                                <a href="<?php echo app_url('team_person/app_permissions.php?role_id=' . ($uRoleId > 0 ? $uRoleId : 0) . '&user_id=' . (int) $u['id']); ?>"
                                   class="action-btn key" title="App Rights / Permission">
                                    <i class="fa-solid fa-key"></i>
                                </a>
                                <a href="<?php echo app_url('team_person/edit.php?id=' . (int) $u['id']); ?>"
                                   class="action-btn edit" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <?php if (!$uIsSelf): ?>
                                <a href="<?php echo app_url('team_person/delete.php?id=' . (int) $u['id']); ?>"
                                   class="action-btn delete btn-delete"
                                   data-name="<?php echo htmlspecialchars($uNameDisplay); ?>"
                                   title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                                <?php endif; ?>
                                <?php else: ?>
                                <a href="<?php echo app_url('team_person/restore.php?id=' . (int) $u['id']); ?>"
                                   class="action-btn restore btn-restore"
                                   data-name="<?php echo htmlspecialchars($uNameDisplay); ?>"
                                   title="Restore">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
window.USER_DESIGNATIONS_CASCADE = <?php echo json_encode($designationsCascade); ?>;
window.USER_SELECTED_DESIG = <?php echo (int) $filters['designation_id']; ?>;
window.USER_STATUS_URL = <?php echo json_encode(app_url('team_person/ajax_status.php')); ?>;
window.USER_EDIT_URL_BASE = <?php echo json_encode(app_url('team_person/edit.php?id=')); ?>;
window.USER_DELETE_URL_BASE = <?php echo json_encode(app_url('team_person/delete.php?id=')); ?>;
window.USER_RESTORE_URL_BASE = <?php echo json_encode(app_url('team_person/restore.php?id=')); ?>;
window.CRM_TOAST_MSG = <?php echo json_encode($toast); ?>;
window.CRM_TOAST_TYPE = <?php echo json_encode($toastType); ?>;
window.CRM_TOAST_MAP = {
    added: 'Staff user created.',
    updated: 'Staff user updated.',
    deleted: 'Staff user soft-deleted.',
    restored: 'Staff user restored.',
    app_perms: 'App rights / permissions saved.',
    error: 'Something went wrong.'
};
</script>

<?php
$extraJs = [
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/user_list.js',
];
require_once __DIR__ . '/../includes/footer.php';
