<?php
/**
 * Custom Roles & department-wise module permissions (Admin configures).
 */

require_once __DIR__ . '/permission_modules.php';
require_once __DIR__ . '/text_case.php';

function ensureRoleTables($conn = null)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!function_exists('syncDatabase')) {
        require_once __DIR__ . '/dbsync.php';
    }
    // Schema managed in includes/dbsync.php
    syncDatabase($conn, false);
    ensureSalesPersonDefaultPermissions($conn);
}

/**
 * Sales Person role: Inquiry + Customers only (no masters/users/roles)
 */
function ensureSalesPersonDefaultPermissions($conn = null)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    $res = $conn->query(
        "SELECT id FROM roles WHERE status = 'active' AND (code = 'SALES' OR name = 'Sales Person') ORDER BY id ASC LIMIT 1"
    );
    $row = $res ? $res->fetch_assoc() : null;
    if (!$row) {
        return;
    }
    $roleId = (int) $row['id'];
    // Keep Sales matrix aligned (Admin can still edit later on Roles page)
    $chk = $conn->query(
        'SELECT COUNT(*) AS c FROM role_permissions WHERE role_id = ' . $roleId
    );
    $count = $chk ? (int) ($chk->fetch_assoc()['c'] ?? 0) : 0;
    if ($count > 0) {
        // Ensure masters/users/roles stay off if only inquiry was seeded
        $hasMasters = $conn->query(
            "SELECT can_view FROM role_permissions
             WHERE role_id = {$roleId} AND module_key = 'masters' AND department_id = 0 LIMIT 1"
        );
        $m = $hasMasters ? $hasMasters->fetch_assoc() : null;
        if ($m && (int) ($m['can_view'] ?? 0) === 1) {
            return; // Admin customized — leave as-is
        }
        if ($count >= 5) {
            return;
        }
    }
    saveRolePermissionMatrix($roleId, 0, [
        'inquiry'   => ['view' => 1, 'add' => 1, 'edit' => 1, 'delete' => 1],
        'customers' => ['view' => 1, 'add' => 1, 'edit' => 1, 'delete' => 0],
        'masters'   => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0],
        'users'     => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0],
        'roles'     => ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0],
    ]);
}

/* ── Roles CRUD helpers ── */

function fetchRoles($activeOnly = false, $recordStatus = 'all')
{
    ensureRoleTables();
    $conn = getDBConnection();
    $sql = "SELECT r.*,
                   (SELECT COUNT(*) FROM users u
                    WHERE u.role_id = r.id AND u.status = 'active') AS user_count
            FROM roles r";
    $where = [];
    if ($activeOnly) {
        $where[] = "r.status = 'active'";
    } else {
        $recordStatus = strtolower(trim((string) $recordStatus));
        if ($recordStatus === 'active') {
            $where[] = "r.status = 'active'";
        } elseif ($recordStatus === 'deleted') {
            $where[] = "r.status = 'inactive'";
        }
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY r.name ASC';
    $rows = [];
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function getRoleById($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare('SELECT * FROM roles WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function saveRole(array $data, $id = 0)
{
    ensureRoleTables();
    $id = (int) $id;
    $name = trim((string) ($data['name'] ?? ''));
    $code = trim((string) ($data['code'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    if (!function_exists('dbNormalizeRecordStatus')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $status = dbNormalizeRecordStatus($data['status'] ?? 1);

    if ($name === '') {
        return ['ok' => false, 'error' => 'Role name is required.'];
    }

    $conn = getDBConnection();

    if ($id > 0) {
        $chk = $conn->prepare('SELECT id FROM roles WHERE name = ? AND id <> ? LIMIT 1');
        $chk->bind_param('si', $name, $id);
    } else {
        $chk = $conn->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
        $chk->bind_param('s', $name);
    }
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $chk->close();
        return ['ok' => false, 'error' => 'Role name already exists.'];
    }
    $chk->close();

    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $actorId = auditUserId();

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE roles SET name = ?, code = ?, description = ?, status = ?, updated_by = ? WHERE id = ?'
        );
        $stmt->bind_param('ssssii', $name, $code, $description, $status, $actorId, $id);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return ['ok' => false, 'error' => 'Could not update role.'];
        }
        return ['ok' => true, 'id' => $id];
    }

    $stmt = $conn->prepare(
        'INSERT INTO roles (name, code, description, status, created_by, updated_by)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssii', $name, $code, $description, $status, $actorId, $actorId);
    $ok = $stmt->execute();
    $newId = (int) $stmt->insert_id;
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not create role.'];
    }
    return ['ok' => true, 'id' => $newId];
}

function deleteRole($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid role.'];
    }
    ensureRoleTables();
    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $deletedBy = auditUserId();

    $stmt = $conn->prepare(
        "UPDATE roles SET status = 'inactive', deleted_at = NOW(), deleted_by = ?
         WHERE id = ? AND status = 'active'"
    );
    $stmt->bind_param('ii', $deletedBy, $id);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();

    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not delete role.'];
    }
    if ($n <= 0) {
        return ['ok' => false, 'error' => 'Role not found or already deleted.'];
    }
    return ['ok' => true];
}

function restoreRole($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid role.'];
    }
    ensureRoleTables();
    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $updatedBy = auditUserId();
    $stmt = $conn->prepare(
        "UPDATE roles SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = ?
         WHERE id = ? AND status = 'inactive'"
    );
    $stmt->bind_param('ii', $updatedBy, $id);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not restore role.'];
    }
    if ($n <= 0) {
        return ['ok' => false, 'error' => 'Role not found or already active.'];
    }
    return ['ok' => true];
}

/**
 * Load permission rows for role + department scope into module => flags map.
 *
 * @return array<string, array{view:int,add:int,edit:int,delete:int}>
 */
function getRolePermissionMatrix($roleId, $departmentId = 0)
{
    $roleId = (int) $roleId;
    $departmentId = (int) $departmentId;
    $matrix = [];
    foreach (getPermissionModules() as $key => $mod) {
        $matrix[$key] = ['view' => 0, 'add' => 0, 'edit' => 0, 'delete' => 0];
    }
    if ($roleId <= 0) {
        return $matrix;
    }

    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT module_key, can_view, can_add, can_edit, can_delete
         FROM role_permissions
         WHERE role_id = ? AND department_id = ?'
    );
    $stmt->bind_param('ii', $roleId, $departmentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $key = (string) $row['module_key'];
        if (!isset($matrix[$key])) {
            continue;
        }
        $matrix[$key] = [
            'view'   => (int) $row['can_view'] ? 1 : 0,
            'add'    => (int) $row['can_add'] ? 1 : 0,
            'edit'   => (int) $row['can_edit'] ? 1 : 0,
            'delete' => (int) $row['can_delete'] ? 1 : 0,
        ];
    }
    $stmt->close();
    return $matrix;
}

/**
 * Replace permissions for one role + department scope.
 * $perms = [ module_key => ['view'=>0|1,'add'=>..., ...] ]
 */
function saveRolePermissionMatrix($roleId, $departmentId, array $perms)
{
    $roleId = (int) $roleId;
    $departmentId = (int) $departmentId;
    if ($roleId <= 0) {
        return ['ok' => false, 'error' => 'Invalid role.'];
    }
    if (!getRoleById($roleId)) {
        return ['ok' => false, 'error' => 'Role not found.'];
    }

    ensureRoleTables();
    $conn = getDBConnection();
    $conn->begin_transaction();
    try {
        $del = $conn->prepare('DELETE FROM role_permissions WHERE role_id = ? AND department_id = ?');
        $del->bind_param('ii', $roleId, $departmentId);
        $del->execute();
        $del->close();

        $ins = $conn->prepare(
            'INSERT INTO role_permissions
                (role_id, module_key, department_id, can_view, can_add, can_edit, can_delete)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (getPermissionModules() as $key => $mod) {
            $p = $perms[$key] ?? [];
            $v = !empty($p['view']) ? 1 : 0;
            $a = !empty($p['add']) ? 1 : 0;
            $e = !empty($p['edit']) ? 1 : 0;
            $d = !empty($p['delete']) ? 1 : 0;
            // Skip empty rows to keep table lean
            if ($v + $a + $e + $d === 0) {
                continue;
            }
            // Add/Edit/Delete imply View
            if (($a || $e || $d) && !$v) {
                $v = 1;
            }
            $ins->bind_param('isiiiii', $roleId, $key, $departmentId, $v, $a, $e, $d);
            $ins->execute();
        }
        $ins->close();
        $conn->commit();

        // Refresh session cache if current user has this role
        if (!empty($_SESSION['role_id']) && (int) $_SESSION['role_id'] === $roleId) {
            loadUserPermissionsIntoSession((int) $_SESSION['role_id'], true);
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/* ── Session permission cache ── */

/**
 * Load all permission rows for a role into $_SESSION['permissions'].
 * Structure: module => [ 'all' => flags, deptId => flags, ... ]
 * flags = ['view'=>bool,'add'=>bool,'edit'=>bool,'delete'=>bool]
 */
function loadUserPermissionsIntoSession($roleId, $force = false)
{
    $roleId = (int) $roleId;
    if (!$force && isset($_SESSION['permissions']) && (int) ($_SESSION['permissions_role_id'] ?? 0) === $roleId) {
        return;
    }

    $_SESSION['permissions'] = [];
    $_SESSION['permissions_role_id'] = $roleId;

    if ($roleId <= 0) {
        return;
    }

    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT module_key, department_id, can_view, can_add, can_edit, can_delete
         FROM role_permissions WHERE role_id = ?'
    );
    $stmt->bind_param('i', $roleId);
    $stmt->execute();
    $res = $stmt->get_result();
    $map = [];
    while ($row = $res->fetch_assoc()) {
        $mod = (string) $row['module_key'];
        $dept = (int) $row['department_id'];
        $flags = [
            'view'   => (int) $row['can_view'] === 1,
            'add'    => (int) $row['can_add'] === 1,
            'edit'   => (int) $row['can_edit'] === 1,
            'delete' => (int) $row['can_delete'] === 1,
        ];
        if (!isset($map[$mod])) {
            $map[$mod] = [];
        }
        if ($dept === 0) {
            $map[$mod]['all'] = $flags;
        } else {
            $map[$mod][$dept] = $flags;
        }
    }
    $stmt->close();
    $_SESSION['permissions'] = $map;
}

function clearPermissionSessionCache()
{
    unset($_SESSION['permissions'], $_SESSION['permissions_role_id'], $_SESSION['role_id']);
}

/**
 * Resolve flags for module + optional department.
 * Prefers exact department row; falls back to All Departments (dept 0).
 *
 * @return array{view:bool,add:bool,edit:bool,delete:bool}
 */
function resolvePermissionFlags($module, $departmentId = 0)
{
    $empty = ['view' => false, 'add' => false, 'edit' => false, 'delete' => false];
    $module = (string) $module;
    $departmentId = (int) $departmentId;

    $perms = $_SESSION['permissions'] ?? null;
    if (!is_array($perms) || !isset($perms[$module]) || !is_array($perms[$module])) {
        return $empty;
    }
    $modMap = $perms[$module];

    if ($departmentId > 0 && isset($modMap[$departmentId]) && is_array($modMap[$departmentId])) {
        return array_merge($empty, $modMap[$departmentId]);
    }
    if (isset($modMap['all']) && is_array($modMap['all'])) {
        return array_merge($empty, $modMap['all']);
    }
    // If checking "any dept" (0) and only specific depts exist, OR flags across depts
    if ($departmentId === 0) {
        $merged = $empty;
        foreach ($modMap as $k => $flags) {
            if ($k === 'all' || !is_array($flags)) {
                continue;
            }
            foreach (['view', 'add', 'edit', 'delete'] as $act) {
                if (!empty($flags[$act])) {
                    $merged[$act] = true;
                }
            }
        }
        return $merged;
    }
    return $empty;
}

/**
 * Admin always true. Non-admin needs custom role + matching permission.
 * Reloads permissions once per request so Admin permission changes apply without re-login.
 * DEPT_HEAD is hard-scoped to headed departments only.
 */
function canAccess($module, $action = 'view', $departmentId = 0)
{
    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (isAdmin()) {
        return true;
    }
    if (!isValidPermissionModule($module) || !isValidPermissionAction($action)) {
        return false;
    }
    if (empty($_SESSION['role_id'])) {
        return false;
    }

    static $permsLoadedFor = 0;
    $roleId = (int) $_SESSION['role_id'];
    if ($permsLoadedFor !== $roleId) {
        loadUserPermissionsIntoSession($roleId, true);
        $permsLoadedFor = $roleId;
        if (!function_exists('refreshHeadedDepartmentsSession')) {
            require_once __DIR__ . '/department_head_helper.php';
        }
        if (empty($_SESSION['role_code'])) {
            refreshHeadedDepartmentsSession();
        }
    }

    $departmentId = (int) $departmentId;
    $headed = $_SESSION['headed_department_ids'] ?? [];
    $isDeptHead = strtoupper((string) ($_SESSION['role_code'] ?? '')) === 'DEPT_HEAD';

    if ($isDeptHead) {
        if (!is_array($headed) || $headed === []) {
            return false;
        }
        if ($departmentId > 0 && !in_array($departmentId, array_map('intval', $headed), true)) {
            return false;
        }
        // Matrix stored as All (0) means "within headed depts"
        $flags = resolvePermissionFlags($module, 0);
        return !empty($flags[$action]);
    }

    $flags = resolvePermissionFlags($module, $departmentId);
    return !empty($flags[$action]);
}

function requireAccess($module, $action = 'view', $departmentId = 0)
{
    if (!function_exists('requireLogin')) {
        require_once __DIR__ . '/auth.php';
    }
    requireLogin();
    if (canAccess($module, $action, $departmentId)) {
        return;
    }
    require_once __DIR__ . '/../config/app.php';
    $dest = app_url('dashboard.php');
    header('Location: ' . $dest . '?msg=denied');
    exit;
}

/**
 * Department IDs the user may access for module+action.
 * Returns null = all departments (Admin or All-dept grant).
 * Returns [] = none. Returns int[] = specific.
 */
function allowedDepartmentsFor($module, $action = 'view')
{
    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (isAdmin()) {
        return null;
    }
    if (empty($_SESSION['role_id'])) {
        return [];
    }
    if (!isset($_SESSION['permissions']) || (int) ($_SESSION['permissions_role_id'] ?? 0) !== (int) $_SESSION['role_id']) {
        loadUserPermissionsIntoSession((int) $_SESSION['role_id'], true);
    }
    if (empty($_SESSION['role_code']) && function_exists('refreshHeadedDepartmentsSession')) {
        refreshHeadedDepartmentsSession();
    } elseif (empty($_SESSION['role_code'])) {
        require_once __DIR__ . '/department_head_helper.php';
        refreshHeadedDepartmentsSession();
    }

    $isDeptHead = strtoupper((string) ($_SESSION['role_code'] ?? '')) === 'DEPT_HEAD';
    $headed = array_map('intval', $_SESSION['headed_department_ids'] ?? []);

    if ($isDeptHead) {
        if ($headed === [] || !canAccess($module, $action, 0)) {
            return [];
        }
        return array_values(array_unique($headed));
    }

    $modMap = $_SESSION['permissions'][$module] ?? null;
    if (!is_array($modMap) || $modMap === []) {
        return [];
    }
    if (isset($modMap['all']) && !empty($modMap['all'][$action])) {
        return null;
    }
    $ids = [];
    foreach ($modMap as $k => $flags) {
        if ($k === 'all' || !is_array($flags)) {
            continue;
        }
        if (!empty($flags[$action])) {
            $ids[] = (int) $k;
        }
    }
    return array_values(array_unique($ids));
}

/**
 * Clamp a requested department filter to allowed set.
 * Returns 0 for "all allowed", or a single dept id, or -1 if none allowed.
 */
function clampDepartmentFilter($module, $requestedDeptId, $action = 'view')
{
    $requestedDeptId = (int) $requestedDeptId;
    $allowed = allowedDepartmentsFor($module, $action);
    if ($allowed === null) {
        return $requestedDeptId; // admin / all
    }
    if ($allowed === []) {
        return -1;
    }
    if ($requestedDeptId > 0) {
        return in_array($requestedDeptId, $allowed, true) ? $requestedDeptId : -1;
    }
    // "All" requested but user only has specific depts — keep 0 and let list filter use IN (...)
    return 0;
}

function getAllowedDepartmentIdsSql($module, $action = 'view')
{
    $allowed = allowedDepartmentsFor($module, $action);
    if ($allowed === null) {
        return null; // no SQL restriction
    }
    if ($allowed === []) {
        return '0'; // no match
    }
    return implode(',', array_map('intval', $allowed));
}

/* ── Team hierarchy (reports_to) ── */

/**
 * All user ids who report (directly or nested) to this manager.
 *
 * @return int[]
 */
function getUserSubordinateIds($managerId, $conn = null)
{
    $managerId = (int) $managerId;
    if ($managerId <= 0) {
        return [];
    }
    if ($conn === null) {
        $conn = getDBConnection();
    }
    $found = [];
    $queue = [$managerId];
    $guard = 0;
    while ($queue && $guard < 500) {
        $guard++;
        $parent = (int) array_shift($queue);
        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE reports_to = ? AND status = 'active'"
        );
        $stmt->bind_param('i', $parent);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $cid = (int) $row['id'];
            if ($cid <= 0 || isset($found[$cid]) || $cid === $managerId) {
                continue;
            }
            $found[$cid] = true;
            $queue[] = $cid;
        }
        $stmt->close();
    }
    return array_map('intval', array_keys($found));
}

/**
 * Data visibility scope for role users (Sales Person etc.).
 * Own created records only (created_by = self). Admin sees all.
 *
 * @return int[]
 */
function getInquiryScopeUserIds($userId = null)
{
    $uid = $userId !== null ? (int) $userId : (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return [];
    }
    return [$uid];
}

/**
 * Same own-data scope for customers / other modules.
 *
 * @return int[]
 */
function getOwnDataScopeUserIds($userId = null)
{
    return getInquiryScopeUserIds($userId);
}

/**
 * Dropdown options for Reports To (exclude self + own team to avoid cycles).
 *
 * @return array<int,string> id => label
 */
function getReportsToOptions($excludeUserId = 0)
{
    ensureRoleTables();
    $conn = getDBConnection();
    $excludeUserId = (int) $excludeUserId;
    $blocked = [];
    if ($excludeUserId > 0) {
        $blocked[$excludeUserId] = true;
        foreach (getUserSubordinateIds($excludeUserId, $conn) as $sid) {
            $blocked[$sid] = true;
        }
    }
    $out = [];
    $res = $conn->query(
        "SELECT id, full_name, username FROM users
         WHERE status = 'active'
         ORDER BY full_name ASC, username ASC"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            if (isset($blocked[$id])) {
                continue;
            }
            $name = trim((string) ($row['full_name'] ?? ''));
            $user = trim((string) ($row['username'] ?? ''));
            $label = $name !== '' ? $name : $user;
            if ($user !== '' && strcasecmp($name, $user) !== 0) {
                $label .= ' (' . $user . ')';
            }
            $out[$id] = $label;
        }
    }
    return $out;
}

/* ── Staff users helpers ── */

function fetchStaffUsers($recordStatus = 'active', array $filters = [])
{
    ensureRoleTables();
    $conn = getDBConnection();
    $recordStatus = strtolower(trim((string) $recordStatus));
    if (!in_array($recordStatus, ['active', 'inactive', 'not_deleted', 'deleted', 'all'], true)) {
        $recordStatus = 'active';
    }

    $where = ['(u.employee_id IS NULL OR u.employee_id = 0)'];
    $types = '';
    $params = [];

    if ($recordStatus === 'active') {
        $where[] = "u.status = 'active' AND u.deleted_at IS NULL";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "u.status = 'inactive' AND u.deleted_at IS NULL";
    } elseif ($recordStatus === 'not_deleted') {
        $where[] = 'u.deleted_at IS NULL';
    } elseif ($recordStatus === 'deleted') {
        $where[] = 'u.deleted_at IS NOT NULL';
    }

    $deptId = (int) ($filters['department_id'] ?? 0);
    if ($deptId > 0) {
        $where[] = 'u.department_id = ?';
        $types .= 'i';
        $params[] = $deptId;
    }

    $desigId = (int) ($filters['designation_id'] ?? 0);
    if ($desigId > 0) {
        $where[] = 'u.designation_id = ?';
        $types .= 'i';
        $params[] = $desigId;
    }

    $roleFilter = trim((string) ($filters['role_id'] ?? ''));
    if ($roleFilter === 'admin') {
        $where[] = '(u.role_id IS NULL OR u.role_id = 0)';
    } elseif ($roleFilter !== '' && ctype_digit($roleFilter) && (int) $roleFilter > 0) {
        $where[] = 'u.role_id = ?';
        $types .= 'i';
        $params[] = (int) $roleFilter;
    }

    $reportsToFilter = trim((string) ($filters['reports_to'] ?? ''));
    if ($reportsToFilter === 'none') {
        $where[] = '(u.reports_to IS NULL OR u.reports_to = 0)';
    } elseif ($reportsToFilter !== '' && ctype_digit($reportsToFilter) && (int) $reportsToFilter > 0) {
        $where[] = 'u.reports_to = ?';
        $types .= 'i';
        $params[] = (int) $reportsToFilter;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.full_name LIKE ? OR u.employee_code LIKE ? OR u.username LIKE ? OR r.name LIKE ? OR d.name LIKE ? OR ds.name LIKE ? OR m.full_name LIKE ?)';
        $types .= 'sssssss';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    $sql = "SELECT u.id, u.username, u.full_name, u.employee_code, u.department_id, u.designation_id, u.role_id,
                   u.reports_to, u.status, u.deleted_at, u.employee_id,
                   r.name AS role_name, d.name AS department_name, ds.name AS designation_name,
                   m.full_name AS reports_to_name, m.username AS reports_to_username
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN master_departments d ON d.id = u.department_id
            LEFT JOIN master_designations ds ON ds.id = u.designation_id
            LEFT JOIN users m ON m.id = u.reports_to
            WHERE " . implode(' AND ', $where) . "
            ORDER BY (u.role_id IS NULL OR u.role_id = 0) DESC, u.full_name ASC";

    $rows = [];
    if ($types !== '') {
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            $stmt->close();
        }
    } else {
        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
    }
    return $rows;
}

function getStaffUserById($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        "SELECT id, username, password, full_name, employee_code, department_id, role_id, reports_to,
                designation_id, country_id, state_id, city_id, area_id, address, status, employee_id
         FROM users
         WHERE id = ? AND (employee_id IS NULL OR employee_id = 0)
         LIMIT 1"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function saveStaffUser(array $data, $id = 0)
{
    ensureRoleTables();
    $id = (int) $id;
    $username = forceDetailUpper($data['username'] ?? '');
    $fullName = forceDetailUpper($data['full_name'] ?? '');
    $employeeCode = forceDetailUpper($data['employee_code'] ?? '');
    $password = (string) ($data['password'] ?? '');
    $departmentId = (int) ($data['department_id'] ?? 0);
    $departmentId = $departmentId > 0 ? $departmentId : null;
    $roleId = (int) ($data['role_id'] ?? 0);
    $roleId = $roleId > 0 ? $roleId : null;
    if ($roleId !== null) {
        $roleRow = getRoleById($roleId);
        if (!$roleRow || !dbIsStatusActive($roleRow['status'] ?? 0)) {
            return ['ok' => false, 'error' => 'Select a valid role.'];
        }
    }
    $reportsTo = (int) ($data['reports_to'] ?? 0);
    if ($reportsTo < 0) {
        $reportsTo = 0;
    }
    $designationId = (int) ($data['designation_id'] ?? 0);
    if ($designationId < 0) {
        $designationId = 0;
    }
    $countryId = (int) ($data['country_id'] ?? 0);
    $stateId = (int) ($data['state_id'] ?? 0);
    $cityId = (int) ($data['city_id'] ?? 0);
    $areaId = (int) ($data['area_id'] ?? 0);
    $address = trim((string) ($data['address'] ?? ''));
    if (function_exists('forceDetailUpper') && $address !== '') {
        // keep address as typed (mixed case allowed)
    }
    if (mb_strlen($address) > 255) {
        $address = mb_substr($address, 0, 255);
    }
    if ($countryId < 0) {
        $countryId = 0;
    }
    if ($stateId < 0) {
        $stateId = 0;
    }
    if ($cityId < 0) {
        $cityId = 0;
    }
    if ($areaId < 0) {
        $areaId = 0;
    }
    if (!function_exists('dbNormalizeRecordStatus')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $status = dbNormalizeRecordStatus($data['status'] ?? 1);

    if ($username === '' || $fullName === '') {
        return ['ok' => false, 'error' => 'Username and full name are required.'];
    }
    if ($id <= 0 && $password === '') {
        return ['ok' => false, 'error' => 'Password is required for new users.'];
    }

    if (!function_exists('isEmployeeCodeAuto')) {
        require_once __DIR__ . '/settings.php';
    }
    $empCodeAuto = isEmployeeCodeAuto();

    $conn = getDBConnection();

    if ($empCodeAuto) {
        if ($id > 0) {
            $keep = $conn->prepare('SELECT employee_code FROM users WHERE id = ? LIMIT 1');
            $keep->bind_param('i', $id);
            $keep->execute();
            $keepRow = $keep->get_result()->fetch_assoc();
            $keep->close();
            $employeeCode = forceDetailUpper($keepRow['employee_code'] ?? '');
            if ($employeeCode === '') {
                $employeeCode = generateStaffEmployeeCode($conn);
            }
        } else {
            $employeeCode = generateStaffEmployeeCode($conn);
        }
    } else {
        if ($employeeCode === '') {
            return ['ok' => false, 'error' => 'Employee code is required.'];
        }
    }

    if ($id > 0) {
        $chk = $conn->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $chk->bind_param('si', $username, $id);
    } else {
        $chk = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $chk->bind_param('s', $username);
    }
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $chk->close();
        return ['ok' => false, 'error' => 'Username already exists.'];
    }
    $chk->close();

    if ($employeeCode !== '') {
        if ($id > 0) {
            $codeChk = $conn->prepare(
                'SELECT id FROM users WHERE employee_code = ? AND id <> ? LIMIT 1'
            );
            $codeChk->bind_param('si', $employeeCode, $id);
        } else {
            $codeChk = $conn->prepare(
                'SELECT id FROM users WHERE employee_code = ? LIMIT 1'
            );
            $codeChk->bind_param('s', $employeeCode);
        }
        $codeChk->execute();
        if ($codeChk->get_result()->fetch_assoc()) {
            $codeChk->close();
            return ['ok' => false, 'error' => 'Employee code already exists.'];
        }
        $codeChk->close();
    }

    // Prevent reporting to self or to own subordinate (cycle)
    if ($reportsTo > 0) {
        if ($id > 0 && $reportsTo === $id) {
            return ['ok' => false, 'error' => 'User cannot report to themselves.'];
        }
        if ($id > 0) {
            $subs = getUserSubordinateIds($id, $conn);
            if (in_array($reportsTo, $subs, true)) {
                return ['ok' => false, 'error' => 'Cannot report to a team member under this user.'];
            }
        }
        $mgr = $conn->prepare(
            "SELECT id FROM users WHERE id = ? AND status = 'active' LIMIT 1"
        );
        $mgr->bind_param('i', $reportsTo);
        $mgr->execute();
        $mgrOk = (bool) $mgr->get_result()->fetch_assoc();
        $mgr->close();
        if (!$mgrOk) {
            return ['ok' => false, 'error' => 'Invalid Reports To user.'];
        }
    }

    // mysqli bind_param does not send SQL NULL for type "i" reliably — use 0 sentinel then NULLIF
    $deptBind = $departmentId === null ? 0 : (int) $departmentId;
    $roleBind = $roleId === null ? 0 : (int) $roleId;
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $actorId = auditUserId();

    if ($id > 0) {
        if ($password !== '') {
            $stmt = $conn->prepare(
                'UPDATE users SET username = ?, password = ?, full_name = ?, employee_code = NULLIF(?, \'\'),
                 department_id = NULLIF(?, 0), role_id = NULLIF(?, 0), reports_to = ?, designation_id = ?,
                 country_id = ?, state_id = ?, city_id = ?, area_id = ?, address = NULLIF(?, \'\'),
                 status = ?, updated_by = ?
                 WHERE id = ? AND (employee_id IS NULL OR employee_id = 0)'
            );
            $stmt->bind_param(
                'ssssiiiiiiiissii',
                $username,
                $password,
                $fullName,
                $employeeCode,
                $deptBind,
                $roleBind,
                $reportsTo,
                $designationId,
                $countryId,
                $stateId,
                $cityId,
                $areaId,
                $address,
                $status,
                $actorId,
                $id
            );
        } else {
            $stmt = $conn->prepare(
                'UPDATE users SET username = ?, full_name = ?, employee_code = NULLIF(?, \'\'),
                 department_id = NULLIF(?, 0), role_id = NULLIF(?, 0), reports_to = ?, designation_id = ?,
                 country_id = ?, state_id = ?, city_id = ?, area_id = ?, address = NULLIF(?, \'\'),
                 status = ?, updated_by = ?
                 WHERE id = ? AND (employee_id IS NULL OR employee_id = 0)'
            );
            $stmt->bind_param(
                'sssiiiiiiiissii',
                $username,
                $fullName,
                $employeeCode,
                $deptBind,
                $roleBind,
                $reportsTo,
                $designationId,
                $countryId,
                $stateId,
                $cityId,
                $areaId,
                $address,
                $status,
                $actorId,
                $id
            );
        }
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return ['ok' => false, 'error' => 'Could not update user.'];
        }
        return ['ok' => true, 'id' => $id];
    }

    $stmt = $conn->prepare(
        'INSERT INTO users (username, password, full_name, employee_code, department_id, role_id, reports_to,
          designation_id, country_id, state_id, city_id, area_id, address, status, created_by, updated_by)
         VALUES (?, ?, ?, NULLIF(?, \'\'), NULLIF(?, 0), NULLIF(?, 0), ?, ?, ?, ?, ?, ?, NULLIF(?, \'\'), ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssiiiiiiiissii',
        $username,
        $password,
        $fullName,
        $employeeCode,
        $deptBind,
        $roleBind,
        $reportsTo,
        $designationId,
        $countryId,
        $stateId,
        $cityId,
        $areaId,
        $address,
        $status,
        $actorId,
        $actorId
    );
    $ok = $stmt->execute();
    $newId = (int) $stmt->insert_id;
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not create user.'];
    }
    return ['ok' => true, 'id' => $newId];
}

function deleteStaffUser($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }
    if (!empty($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $id) {
        return ['ok' => false, 'error' => 'You cannot delete your own account.'];
    }
    $user = getStaffUserById($id);
    if (!$user) {
        return ['ok' => false, 'error' => 'User not found.'];
    }
    if ((int) ($user['role_id'] ?? 0) <= 0) {
        // Prevent deleting last admin (no role_id = full access)
        $conn = getDBConnection();
        $c = 0;
        $res = $conn->query(
            "SELECT COUNT(*) AS c FROM users
             WHERE status = 'active' AND (role_id IS NULL OR role_id = 0)
               AND (employee_id IS NULL OR employee_id = 0)"
        );
        if ($res) {
            $c = (int) ($res->fetch_assoc()['c'] ?? 0);
        }
        if ($c <= 1) {
            return ['ok' => false, 'error' => 'Cannot delete the last active Admin.'];
        }
    }

    if (!empty($user['deleted_at'])) {
        return ['ok' => false, 'error' => 'User already deleted.'];
    }

    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $deletedBy = auditUserId();
    $stmt = $conn->prepare(
        "UPDATE users SET status = 'inactive', deleted_at = NOW(), deleted_by = ?
         WHERE id = ? AND deleted_at IS NULL AND (employee_id IS NULL OR employee_id = 0)"
    );
    $stmt->bind_param('ii', $deletedBy, $id);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    if (!$ok || $n <= 0) {
        return ['ok' => false, 'error' => 'Could not delete user.'];
    }
    return ['ok' => true];
}

/**
 * Toggle staff user Active / Inactive without soft-deleting (keeps Edit & Delete actions).
 */
function updateStaffUserStatus($id, $targetStatus)
{
    $id = (int) $id;
    $targetStatus = strtolower(trim((string) $targetStatus));
    if ($id <= 0 || !in_array($targetStatus, ['active', 'inactive'], true)) {
        return ['ok' => false, 'error' => 'Invalid request parameters.'];
    }
    $user = getStaffUserById($id);
    if (!$user) {
        return ['ok' => false, 'error' => 'User not found.'];
    }
    if (!empty($user['deleted_at'])) {
        return ['ok' => false, 'error' => 'Restore deleted user first.'];
    }
    if ($targetStatus === 'inactive') {
        if (!empty($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $id) {
            return ['ok' => false, 'error' => 'You cannot deactivate your own account.'];
        }
        if ((int) ($user['role_id'] ?? 0) <= 0) {
            $conn = getDBConnection();
            $c = 0;
            $res = $conn->query(
                "SELECT COUNT(*) AS c FROM users
                 WHERE status = 'active' AND deleted_at IS NULL AND (role_id IS NULL OR role_id = 0)
                   AND (employee_id IS NULL OR employee_id = 0)"
            );
            if ($res) {
                $c = (int) ($res->fetch_assoc()['c'] ?? 0);
            }
            if ($c <= 1) {
                return ['ok' => false, 'error' => 'Cannot deactivate the last active Admin.'];
            }
        }
    }

    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $updatedBy = auditUserId();
    $stmt = $conn->prepare(
        "UPDATE users SET status = ?, deleted_at = NULL, deleted_by = 0, updated_by = ?
         WHERE id = ? AND deleted_at IS NULL AND (employee_id IS NULL OR employee_id = 0)"
    );
    $stmt->bind_param('sii', $targetStatus, $updatedBy, $id);
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not update user status.'];
    }
    return ['ok' => true, 'status' => $targetStatus];
}

function restoreStaffUser($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }
    $user = getStaffUserById($id);
    if (!$user) {
        return ['ok' => false, 'error' => 'User not found.'];
    }
    if (dbIsStatusActive($user['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'User already active.'];
    }
    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $updatedBy = auditUserId();
    $stmt = $conn->prepare(
        "UPDATE users SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = ?
         WHERE id = ? AND status = 'inactive' AND (employee_id IS NULL OR employee_id = 0)"
    );
    $stmt->bind_param('ii', $updatedBy, $id);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    if (!$ok || $n <= 0) {
        return ['ok' => false, 'error' => 'Could not restore user.'];
    }
    return ['ok' => true];
}

/* ── Employee portal login assignment ── */

/**
 * Active employees for assign dropdown (code + name + dept).
 */
function fetchEmployeesForRoleAssign($departmentId = 0)
{
    if (!function_exists('ensureEmployeesTable')) {
        require_once __DIR__ . '/employee_helper.php';
    }
    ensureEmployeesTable();
    ensureRoleTables();
    $conn = getDBConnection();
    $departmentId = (int) $departmentId;
    $sql = "SELECT e.id, e.employee_code, e.employee_name, e.department_id, d.name AS department_name,
                   u.id AS portal_user_id, u.username AS portal_username, u.role_id, r.name AS role_name
            FROM employees e
            LEFT JOIN master_departments d ON d.id = e.department_id
            LEFT JOIN users u ON u.employee_id = e.id AND u.employee_id > 0
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE e.status = 'active'
              AND (e.date_of_exit IS NULL OR e.date_of_exit = '' OR e.date_of_exit = '0000-00-00' OR e.date_of_exit > CURDATE())";
    if ($departmentId > 0) {
        $sql .= ' AND e.department_id = ' . $departmentId;
    }
    $sql .= ' ORDER BY e.employee_name ASC';
    $rows = [];
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Users with role=employee (portal logins) for a role or all.
 */
function fetchEmployeePortalAssignments($roleId = 0)
{
    ensureRoleTables();
    $conn = getDBConnection();
    $roleId = (int) $roleId;
    $sql = "SELECT u.id, u.username, u.password, u.full_name, u.role_id, u.employee_id, u.department_id, u.status,
                   r.name AS role_name, e.employee_code, e.employee_name, d.name AS department_name
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN employees e ON e.id = u.employee_id
            LEFT JOIN master_departments d ON d.id = COALESCE(u.department_id, e.department_id)
            WHERE u.employee_id > 0";
    if ($roleId > 0) {
        $sql .= ' AND u.role_id = ' . $roleId;
    }
    $sql .= ' ORDER BY u.full_name ASC';
    $rows = [];
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function getEmployeePortalUserById($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        "SELECT u.*, e.employee_code, e.employee_name, e.department_id AS emp_department_id, r.name AS role_name
         FROM users u
         LEFT JOIN employees e ON e.id = u.employee_id
         LEFT JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.employee_id > 0 LIMIT 1"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Portal login row for one employee (username + plain password for Admin display).
 */
function getEmployeePortalLoginByEmployeeId($employeeId)
{
    $employeeId = (int) $employeeId;
    if ($employeeId <= 0) {
        return null;
    }
    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        "SELECT u.id, u.username, u.password, u.full_name, u.status, u.role_id, u.employee_id,
                r.name AS role_name, r.code AS role_code
         FROM users u
         LEFT JOIN roles r ON r.id = u.role_id
         WHERE u.employee_id = ? AND u.employee_id > 0
         ORDER BY u.id DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $employeeId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * All active employees with portal Login ID + Password (Admin visibility).
 * Employees without login still appear with empty username/password.
 *
 * @return array<int,array>
 */
function fetchAllEmployeePortalCredentials($departmentId = 0)
{
    if (!function_exists('ensureEmployeesTable')) {
        require_once __DIR__ . '/employee_helper.php';
    }
    ensureEmployeesTable();
    ensureRoleTables();
    $conn = getDBConnection();
    $departmentId = (int) $departmentId;
    $sql = "SELECT e.id AS employee_id, e.employee_code, e.employee_name, e.designation, e.department_id,
                   d.name AS department_name,
                   u.id AS portal_user_id, u.username AS login_id, u.password AS login_password,
                   u.status AS login_status, r.name AS role_name, r.code AS role_code
            FROM employees e
            LEFT JOIN master_departments d ON d.id = e.department_id
            LEFT JOIN users u ON u.employee_id = e.id AND u.employee_id > 0
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE e.status = 'active'
              AND (e.date_of_exit IS NULL OR e.date_of_exit = '' OR e.date_of_exit = '0000-00-00' OR e.date_of_exit > CURDATE())";
    if ($departmentId > 0) {
        $sql .= ' AND e.department_id = ' . $departmentId;
    }
    $sql .= ' ORDER BY d.name ASC, e.employee_code ASC';
    $rows = [];
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Create / update employee portal login + assign custom role.
 * $data: employee_id, role_id, username, password, status, user_id (optional for edit)
 */
function assignEmployeePortalLogin(array $data)
{
    ensureRoleTables();
    if (!function_exists('getEmployeeById')) {
        require_once __DIR__ . '/employee_helper.php';
    }

    $userId = (int) ($data['user_id'] ?? 0);
    $employeeId = (int) ($data['employee_id'] ?? 0);
    $roleId = (int) ($data['role_id'] ?? 0);
    $username = forceDetailUpper($data['username'] ?? '');
    $password = (string) ($data['password'] ?? '');
    if (!function_exists('dbNormalizeRecordStatus')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $status = dbNormalizeRecordStatus($data['status'] ?? 1);

    if ($employeeId <= 0) {
        return ['ok' => false, 'error' => 'Select an employee.'];
    }
    if ($roleId <= 0 || !getRoleById($roleId)) {
        return ['ok' => false, 'error' => 'Select a valid custom role.'];
    }
    if ($username === '') {
        return ['ok' => false, 'error' => 'Username is required.'];
    }

    $emp = getEmployeeById($employeeId);
    if (!$emp || !dbIsStatusActive($emp['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Employee not found or inactive.'];
    }
    $fullName = forceDetailUpper($emp['employee_name'] ?? '');
    $departmentId = (int) ($emp['department_id'] ?? 0);
    $deptBind = $departmentId > 0 ? $departmentId : 0;

    $conn = getDBConnection();

    // Resolve existing portal login for this employee FIRST (update path)
    if ($userId <= 0) {
        $find = $conn->prepare(
            "SELECT id FROM users WHERE employee_id = ? AND employee_id > 0 LIMIT 1"
        );
        $find->bind_param('i', $employeeId);
        $find->execute();
        $found = $find->get_result()->fetch_assoc();
        $find->close();
        if ($found) {
            $userId = (int) $found['id'];
        }
    } else {
        // Ensure edit target is this employee's portal user
        $chkOwn = $conn->prepare(
            "SELECT id, employee_id FROM users WHERE id = ? AND employee_id > 0 LIMIT 1"
        );
        $chkOwn->bind_param('i', $userId);
        $chkOwn->execute();
        $own = $chkOwn->get_result()->fetch_assoc();
        $chkOwn->close();
        if (!$own) {
            return ['ok' => false, 'error' => 'Employee login not found.'];
        }
        if ((int) ($own['employee_id'] ?? 0) !== $employeeId) {
            return ['ok' => false, 'error' => 'Login does not match selected employee.'];
        }
    }

    // If username already exists on another row belonging to SAME employee, use that row
    $uChk = $conn->prepare(
        'SELECT id, employee_id FROM users WHERE username = ? LIMIT 1'
    );
    $uChk->bind_param('s', $username);
    $uChk->execute();
    $uRow = $uChk->get_result()->fetch_assoc();
    $uChk->close();
    if ($uRow) {
        $uRowId = (int) $uRow['id'];
        $uEmpId = (int) ($uRow['employee_id'] ?? 0);
        if ($userId > 0 && $uRowId === $userId) {
            // same record — OK
        } elseif ($uEmpId > 0 && $uEmpId === $employeeId) {
            $userId = $uRowId;
        } else {
            return ['ok' => false, 'error' => 'Username already exists.'];
        }
    }

    // Another portal login for same employee with different id?
    if ($userId > 0) {
        $dup = $conn->prepare(
            "SELECT id FROM users WHERE employee_id = ? AND employee_id > 0 AND id <> ? LIMIT 1"
        );
        $dup->bind_param('ii', $employeeId, $userId);
        $dup->execute();
        $dupRow = $dup->get_result()->fetch_assoc();
        $dup->close();
        if ($dupRow) {
            return ['ok' => false, 'error' => 'This employee already has a portal login.'];
        }
    }

    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $actorId = auditUserId();

    if ($userId > 0) {
        if ($password !== '') {
            $stmt = $conn->prepare(
                'UPDATE users SET username = ?, password = ?, full_name = ?,
                 department_id = NULLIF(?, 0), role_id = ?, employee_id = ?, status = ?, updated_by = ?
                 WHERE id = ? AND employee_id > 0'
            );
            $stmt->bind_param(
                'sssiiiisi',
                $username,
                $password,
                $fullName,
                $deptBind,
                $roleId,
                $employeeId,
                $status,
                $actorId,
                $userId
            );
        } else {
            $stmt = $conn->prepare(
                'UPDATE users SET username = ?, full_name = ?,
                 department_id = NULLIF(?, 0), role_id = ?, employee_id = ?, status = ?, updated_by = ?
                 WHERE id = ? AND employee_id > 0'
            );
            $stmt->bind_param(
                'ssiiiisi',
                $username,
                $fullName,
                $deptBind,
                $roleId,
                $employeeId,
                $status,
                $actorId,
                $userId
            );
        }
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return ['ok' => false, 'error' => 'Could not update employee login.'];
        }
        syncDepartmentHeadFromRoleAssignment($employeeId, $roleId);
        return ['ok' => true, 'id' => $userId, 'updated' => true];
    }

    if ($password === '') {
        return ['ok' => false, 'error' => 'Password is required for new login.'];
    }

    $stmt = $conn->prepare(
        'INSERT INTO users (username, password, full_name, department_id, role_id, employee_id, status, created_by, updated_by)
         VALUES (?, ?, ?, NULLIF(?, 0), ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'sssiiiisi',
        $username,
        $password,
        $fullName,
        $deptBind,
        $roleId,
        $employeeId,
        $status,
        $actorId,
        $actorId
    );
    $ok = $stmt->execute();
    $newId = (int) $stmt->insert_id;
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'error' => 'Could not create employee login.'];
    }
    syncDepartmentHeadFromRoleAssignment($employeeId, $roleId);
    return ['ok' => true, 'id' => $newId, 'updated' => false];
}

/**
 * When Dept Head role is assigned, register employee as that department's head (matrix).
 * When role is changed away from Dept Head, clear their headed departments.
 */
function syncDepartmentHeadFromRoleAssignment($employeeId, $roleId)
{
    $employeeId = (int) $employeeId;
    $roleId = (int) $roleId;
    if ($employeeId <= 0) {
        return;
    }
    if (!function_exists('setDepartmentHead')) {
        require_once __DIR__ . '/department_head_helper.php';
    }
    if (!function_exists('getEmployeeById')) {
        require_once __DIR__ . '/employee_helper.php';
    }

    $code = strtoupper((string) (getRoleCodeById($roleId) ?? ''));
    if ($code !== 'DEPT_HEAD') {
        foreach (getHeadedDepartmentIds($employeeId) as $deptId) {
            clearDepartmentHead((int) $deptId);
        }
        return;
    }

    $emp = getEmployeeById($employeeId);
    $deptId = (int) ($emp['department_id'] ?? 0);
    if ($deptId <= 0) {
        return;
    }
    setDepartmentHead($deptId, $employeeId, (int) ($_SESSION['user_id'] ?? 0));
}

function revokeEmployeePortalLogin($userId)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'Invalid user.'];
    }
    $user = getEmployeePortalUserById($userId);
    if (!$user) {
        return ['ok' => false, 'error' => 'Employee login not found.'];
    }
    $employeeId = (int) ($user['employee_id'] ?? 0);
    if ($employeeId > 0) {
        if (!function_exists('getHeadedDepartmentIds')) {
            require_once __DIR__ . '/department_head_helper.php';
        }
        foreach (getHeadedDepartmentIds($employeeId) as $deptId) {
            clearDepartmentHead((int) $deptId);
        }
    }
    $conn = getDBConnection();
    if (!function_exists('auditUserId')) {
        require_once __DIR__ . '/dbsync.php';
    }
    $deletedBy = auditUserId();
    $stmt = $conn->prepare(
        "UPDATE users SET status = 'inactive', deleted_at = NOW(), deleted_by = ?
         WHERE id = ? AND employee_id > 0 AND status = 'active'"
    );
    $stmt->bind_param('ii', $deletedBy, $userId);
    $ok = $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    return ($ok && $n > 0) ? ['ok' => true] : ['ok' => false, 'error' => 'Could not revoke login.'];
}
