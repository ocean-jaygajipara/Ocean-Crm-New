<?php
/**
 * Role Permissions Matrix — module × View/Add/Edit/Delete for a department scope (Admin)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';

requireAdmin();
ensureRoleTables();

$roleId = (int) ($_GET['role_id'] ?? 0);
$departmentId = 0;
$roles = fetchRoles(true);
$role = $roleId > 0 ? getRoleById($roleId) : null;

if ($roleId > 0 && !$role) {
    header('Location: ' . app_url('roles/index.php?msg=error&err=' . rawurlencode('Role not found.')));
    exit;
}

$modules = getPermissionModules();
$actions = getPermissionActions();
$matrix = $roleId > 0 ? getRolePermissionMatrix($roleId, $departmentId) : [];

$pageTitle = 'Role Permissions';
$useSidebar = true;
$sidebarMode = 'workspace';
$sidebarActive = 'roles';
$extraCss = ['https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css'];
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
    'assets/js/role_permissions.js',
];

require_once __DIR__ . '/../includes/header.php';

$toast = '';
$toastType = 'success';
if (isset($_GET['msg'])) {
    $map = [
        'added' => 'Role created — set permissions below.',
        'perms' => 'Permissions saved for this role & department.',
        'error' => (string) ($_GET['err'] ?? 'Something went wrong.'),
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
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0F766E;">
                    <i class="fa-solid fa-key"></i>
                </div>
                <div>
                    <h1>Set Permissions</h1>
                    <p>Choose role, then tick View / Add / Edit / Delete / Personal Data / All Data per module</p>
                </div>
            </div>
        </div>

        <form method="GET" class="employee-form register-filters" id="permFilterForm">
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label for="permRoleId">Role <span class="req">*</span></label>
                    <select name="role_id" id="permRoleId" class="form-control js-select2" required onchange="this.form.submit()">
                        <option value="">Select Role</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?php echo (int) $r['id']; ?>" <?php echo $roleId === (int) $r['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($r['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <?php if ($roleId > 0 && $role): ?>
    <div class="form-page-card perm-matrix-card" style="margin-top:14px;">
        <form method="POST" action="<?php echo app_url('roles/permissions_save.php'); ?>" id="permMatrixForm">
            <input type="hidden" name="role_id" value="<?php echo $roleId; ?>">
            <input type="hidden" name="department_id" value="<?php echo $departmentId; ?>">

            <div class="flex-between" style="margin-bottom:12px;flex-wrap:wrap;gap:8px;">
                <div>
                    <strong><?php echo htmlspecialchars($role['name']); ?></strong>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn-secondary btn-sm" id="permSelectAll">Select All</button>
                    <button type="button" class="btn-secondary btn-sm" id="permClearAll">Clear All</button>
                </div>
            </div>

            <?php
            $webModDescriptions = [
                'inquiry'   => 'View, create, update & transfer inquiries',
                'customers' => 'Customer directory & contact details',
                'masters'   => 'Manage departments, products & statuses',
                'users'     => 'Staff login accounts & user profiles',
                'roles'     => 'Roles & access matrix configuration',
            ];
            $scopeActions = ['personal_data', 'all_data'];
            ?>
            <div class="table-wrap perm-matrix-wrap">
                <table class="data-table perm-matrix-table" id="permMatrixTable">
                    <thead>
                        <tr>
                            <th style="min-width:210px;">Module</th>
                            <?php foreach ($actions as $actKey => $actLabel): ?>
                                <?php $isScope = in_array($actKey, $scopeActions, true); ?>
                                <th class="text-center<?php echo $isScope ? ' perm-col-scope' : ''; ?>" style="width:110px;">
                                    <label class="perm-col-toggle">
                                        <input type="checkbox" class="perm-col-all" data-action="<?php echo htmlspecialchars($actKey); ?>" title="Toggle column">
                                        <span><?php echo htmlspecialchars($actLabel); ?></span>
                                    </label>
                                </th>
                            <?php endforeach; ?>
                            <th class="text-center perm-col-all-hdr" style="width:76px;">All</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modules as $modKey => $mod): ?>
                            <?php $flags = $matrix[$modKey] ?? ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0, 'personal_data' => 0, 'all_data' => 0]; ?>
                            <tr data-module="<?php echo htmlspecialchars($modKey); ?>">
                                <td>
                                    <div class="perm-mod-cell">
                                        <span class="perm-mod-icon">
                                            <i class="fa-solid <?php echo htmlspecialchars($mod['icon']); ?>"></i>
                                        </span>
                                        <div class="perm-mod-info">
                                            <strong><?php echo htmlspecialchars($mod['label']); ?></strong>
                                            <small><?php echo htmlspecialchars($webModDescriptions[$modKey] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <?php foreach ($actions as $actKey => $actLabel): ?>
                                    <?php $isScope = in_array($actKey, $scopeActions, true); ?>
                                    <td class="text-center<?php echo $isScope ? ' perm-cell-scope' : ''; ?>">
                                        <input type="checkbox"
                                               class="perm-check"
                                               name="perms[<?php echo htmlspecialchars($modKey); ?>][<?php echo htmlspecialchars($actKey); ?>]"
                                               value="1"
                                               data-action="<?php echo htmlspecialchars($actKey); ?>"
                                               <?php echo !empty($flags[$actKey]) ? 'checked' : ''; ?>>
                                    </td>
                                <?php endforeach; ?>
                                <td class="text-center perm-cell-all">
                                    <input type="checkbox" class="perm-row-all" title="Toggle row">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="perm-matrix-legend">
                <span><span class="perm-legend-dot" style="background:#f59e0b;"></span>Module Rights (View / Add / Edit / Delete)</span>
                <span><span class="perm-legend-dot" style="background:#2563eb;"></span>Data Scope (Personal Data / All Data)</span>
                <span><span class="perm-legend-dot" style="background:#0f766e;"></span>Row All</span>
            </div>

            <div class="form-actions sticky-actions" style="margin-top:16px;">
                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save Permissions
                </button>
                <a href="<?php echo app_url('roles/index.php'); ?>" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="form-page-card" style="margin-top:14px;">
        <p class="text-muted" style="text-align:center;padding:24px;">Select a role to configure permissions.</p>
    </div>
    <?php endif; ?>
</main>

<?php if ($toast !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof toastr !== 'undefined') {
        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3500 };
        toastr.<?php echo $toastType === 'error' ? 'error' : 'success'; ?>('<?php echo addslashes($toast); ?>');
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
