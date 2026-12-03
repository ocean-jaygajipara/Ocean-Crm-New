<?php
/**
 * Ocean CRM — API core (helpers + router)
 *
 * Proper endpoints:
 *   POST /api/login
 *   GET|POST /api/logout
 *   POST /api/inquiry/add_edit
 *   GET|POST /api/inquiry/list
 *   GET|POST /api/product_category/list
 *   GET|POST /api/product_subcategory/list
 *   GET|POST /api/app-configuration
 *
 * Docs: API.txt
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Api-Token, Role, X-Role, X-User-Role, X-Requested-With');
header('Access-Control-Expose-Headers: Role');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/dbsync.php';
require_once __DIR__ . '/includes/permission_helper.php';
require_once __DIR__ . '/includes/api_response.php';

/* --------------------------------------------------------------------------
 * Helpers
 * -------------------------------------------------------------------------- */

function apiLoginRoleEnum()
{
    return ['admin', 'sales_person'];
}

/**
 * Common API JSON output via ApiResponse model.
 * status true  → success + message + data
 * status false → fail + message + data(null)
 */
function apiJson($status, $message, $data = null, $httpCode = 200, array $extra = [])
{
    ApiResponse::send($status, $message, $data, $httpCode, $extra);
}

function apiSuccess($message = 'OK', $data = null, $httpCode = 200, array $extra = [])
{
    ApiResponse::success($message, $data, $httpCode, $extra);
}

function apiFail($message = 'Failed.', $data = null, $httpCode = 400, array $extra = [])
{
    ApiResponse::fail($message, $data, $httpCode, $extra);
}

function apiReadInput()
{
    $data = [];
    if (!empty($_POST) && is_array($_POST)) {
        $data = $_POST;
    }
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $data = array_merge($data, $json);
        } else {
            $parsed = [];
            parse_str($raw, $parsed);
            if (is_array($parsed) && $parsed !== []) {
                $data = array_merge($data, $parsed);
            }
        }
    }
    if (!empty($_GET) && is_array($_GET)) {
        foreach ($_GET as $k => $v) {
            if ($k === 'action') {
                continue;
            }
            if (!array_key_exists($k, $data)) {
                $data[$k] = $v;
            }
        }
    }
    return $data;
}

function apiParam($data, $key, $default = '')
{
    if (!is_array($data) || !array_key_exists($key, $data)) {
        return $default;
    }
    $v = $data[$key];
    if (is_string($v)) {
        return trim($v);
    }
    if (is_numeric($v) || is_bool($v)) {
        return $v;
    }
    return $default;
}

function apiNormalizeUsername($username)
{
    $username = trim((string) $username);
    if ($username === '') {
        return '';
    }
    if (function_exists('mb_strtoupper')) {
        return mb_strtoupper($username, 'UTF-8');
    }
    return strtoupper($username);
}

function apiNormalizeLoginRole($role)
{
    $role = strtolower(trim((string) $role));
    $role = str_replace([' ', '-'], '_', $role);
    if ($role === 'salesperson' || $role === 'sales') {
        $role = 'sales_person';
    }
    return $role;
}

function apiMapUserToLoginRole(array $user, $roleName = '', $roleCode = '')
{
    $roleId = (int) ($user['role_id'] ?? 0);
    if ($roleId <= 0) {
        return 'admin';
    }
    $code = strtoupper(trim((string) $roleCode));
    $name = strtolower(trim((string) $roleName));
    if ($code === 'SALES' || strpos($name, 'sales') !== false) {
        return 'sales_person';
    }
    return 'sales_person';
}

function apiEnsureTokenTable($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    syncDatabase($conn, false);
}

function apiCreateToken($userId, $apiRole, $deviceDetails = '', $deviceToken = '')
{
    $conn = getDBConnection();
    apiEnsureTokenTable($conn);
    $userId = (int) $userId;
    $apiRole = apiNormalizeLoginRole($apiRole);
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30));
    $deviceDetails = function_exists('mb_substr')
        ? mb_substr(trim((string) $deviceDetails), 0, 255)
        : substr(trim((string) $deviceDetails), 0, 255);
    $deviceToken = function_exists('mb_substr')
        ? mb_substr(trim((string) $deviceToken), 0, 512)
        : substr(trim((string) $deviceToken), 0, 512);

    $del = $conn->prepare('DELETE FROM api_tokens WHERE user_id = ? AND api_role = ?');
    $del->bind_param('is', $userId, $apiRole);
    $del->execute();
    $del->close();

    $stmt = $conn->prepare(
        'INSERT INTO api_tokens (user_id, token, api_role, device_details, device_token, expires_at)
         VALUES (?,?,?,?,?,?)'
    );
    $stmt->bind_param('isssss', $userId, $token, $apiRole, $deviceDetails, $deviceToken, $expiresAt);
    $ok = $stmt->execute();
    $err = $stmt->error;
    $stmt->close();
    if (!$ok) {
        return ['ok' => false, 'token' => '', 'expires_at' => '', 'error' => $err];
    }
    return ['ok' => true, 'token' => $token, 'expires_at' => $expiresAt, 'error' => ''];
}

function apiGetBearerToken()
{
    $header = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = (string) $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['HTTP_X_API_TOKEN'])) {
        return trim((string) $_SERVER['HTTP_X_API_TOKEN']);
    }
    if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
        return trim($m[1]);
    }
    $input = apiReadInput();
    $t = apiParam($input, 'token', '');
    return is_string($t) ? trim($t) : '';
}

function apiGetRequestRole()
{
    $raw = '';
    if (!empty($_SERVER['HTTP_ROLE'])) {
        $raw = (string) $_SERVER['HTTP_ROLE'];
    } elseif (!empty($_SERVER['HTTP_X_ROLE'])) {
        $raw = (string) $_SERVER['HTTP_X_ROLE'];
    } elseif (!empty($_SERVER['HTTP_X_USER_ROLE'])) {
        $raw = (string) $_SERVER['HTTP_X_USER_ROLE'];
    }
    $raw = trim($raw);
    return $raw !== '' ? apiNormalizeLoginRole($raw) : '';
}

function apiAuthUser($required = true)
{
    $token = apiGetBearerToken();
    if ($token === '') {
        if ($required) {
            apiJson(false, 'Unauthorized. Token required.', null, 401);
        }
        return null;
    }
    $conn = getDBConnection();
    apiEnsureTokenTable($conn);
    $stmt = $conn->prepare(
        'SELECT t.id AS token_id, t.token, t.api_role, t.expires_at,
                u.id, u.username, u.full_name, u.employee_code, u.department_id, u.designation_id,
                u.role_id, u.employee_id, u.status
         FROM api_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.token = ? LIMIT 1'
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
        if ($required) {
            apiJson(false, 'Unauthorized. Invalid token.', null, 401);
        }
        return null;
    }
    if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) {
        if ($required) {
            apiJson(false, 'Unauthorized. Token expired.', null, 401);
        }
        return null;
    }

    $accountIsAdmin = ((int) ($row['role_id'] ?? 0) <= 0 && (int) ($row['employee_id'] ?? 0) <= 0);
    $accountRole = $accountIsAdmin ? 'admin' : 'sales_person';
    $hdrRole = apiGetRequestRole();
    if ($hdrRole !== '') {
        if (!in_array($hdrRole, apiLoginRoleEnum(), true)) {
            apiJson(false, 'Invalid role header. Allowed: admin, sales_person.', null, 422);
        }
        if ($hdrRole === 'admin' && !$accountIsAdmin) {
            apiJson(false, 'Access denied. Cannot use admin role on a sales_person account.', null, 403);
        }
    }
    $effectiveRole = ($hdrRole !== '' && $accountIsAdmin) ? $hdrRole : $accountRole;
    $row['_account_is_admin'] = $accountIsAdmin;
    $row['_effective_role'] = $effectiveRole;
    if (!headers_sent()) {
        header('Role: ' . $effectiveRole);
    }

    $tid = (int) $row['token_id'];
    $conn->query('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ' . $tid);

    return $row;
}

function apiRevokeToken($token)
{
    $token = trim((string) $token);
    if ($token === '') {
        return false;
    }
    $conn = getDBConnection();
    apiEnsureTokenTable($conn);
    $stmt = $conn->prepare('DELETE FROM api_tokens WHERE token = ?');
    $stmt->bind_param('s', $token);
    $ok = $stmt->execute();
    $n = (int) $stmt->affected_rows;
    $stmt->close();
    return $ok && $n > 0;
}

function apiLoadRoleMeta($roleId)
{
    $roleId = (int) $roleId;
    $name = '';
    $code = '';
    if ($roleId <= 0) {
        return [$name, $code];
    }
    $conn = getDBConnection();
    $rs = $conn->prepare("SELECT name, code FROM roles WHERE id = ? AND status = 'active' LIMIT 1");
    $rs->bind_param('i', $roleId);
    $rs->execute();
    $rr = $rs->get_result()->fetch_assoc();
    $rs->close();
    if ($rr) {
        $name = (string) ($rr['name'] ?? '');
        $code = strtoupper(trim((string) ($rr['code'] ?? '')));
    }
    return [$name, $code];
}

/**
 * DB users.status (1/0) → API label active|inactive
 */
function apiStatusLabel($status)
{
    if (is_string($status)) {
        $s = strtolower(trim($status));
        if ($s === 'active' || $s === '1' || $s === 'true' || $s === 'yes') {
            return 'active';
        }
        if ($s === 'inactive' || $s === 'deleted' || $s === '0' || $s === 'false' || $s === 'no') {
            return 'inactive';
        }
    }
    return function_exists('apiRecordStatusLabel')
        ? apiRecordStatusLabel($status)
        : (((int) $status) === 1 ? 'active' : 'inactive');
}

function apiUserPayload(array $user, $apiRole = '', $roleName = '', $roleCode = '')
{
    $apiRole = apiNormalizeLoginRole($apiRole);

    $empCode = '';
    if (array_key_exists('employee_code', $user)) {
        $empCode = (string) ($user['employee_code'] ?? '');
    }

    return [
        'id'             => (int) ($user['id'] ?? 0),
        'username'       => (string) ($user['username'] ?? ''),
        'full_name'      => (string) ($user['full_name'] ?? ''),
        'role'           => $apiRole,
        'department_id'  => (int) ($user['department_id'] ?? 0),
        'designation_id' => (int) ($user['designation_id'] ?? 0),
        'employee_id'    => (int) ($user['employee_id'] ?? 0),
        'employee_code'  => $empCode,
        // DB: 1/0  →  API: active/inactive
        'status'         => apiStatusLabel($user['status'] ?? 0),
    ];
}

function apiResolveAction()
{
    $action = strtolower(trim((string) ($_GET['action'] ?? $_POST['action'] ?? '')));
    if ($action !== '') {
        return $action;
    }
    $path = (string) ($_SERVER['PATH_INFO'] ?? '');
    $path = trim($path, '/');
    if ($path !== '') {
        $parts = explode('/', $path);
        if (count($parts) >= 2) {
            return strtolower(trim($parts[0] . '_' . $parts[1]));
        }
        return strtolower(trim((string) ($parts[0] ?? '')));
    }
    return '';
}

/**
 * Bootstrap web session from API token user so isAdmin/canAccess/saveInquiry work.
 */
function apiBootstrapSession(array $userRow)
{
    if (!function_exists('isLoggedIn')) {
        require_once __DIR__ . '/includes/auth.php';
    }
    $uid = (int) ($userRow['id'] ?? 0);
    if ($uid <= 0) {
        return;
    }
    $_SESSION['user_id'] = $uid;
    $_SESSION['username'] = (string) ($userRow['username'] ?? '');
    $_SESSION['full_name'] = (string) ($userRow['full_name'] ?? '');
    $_SESSION['role_id'] = (int) ($userRow['role_id'] ?? 0);
    $_SESSION['employee_id'] = (int) ($userRow['employee_id'] ?? 0);
    $_SESSION['department_id'] = (int) ($userRow['department_id'] ?? 0);
    $_SESSION['designation_id'] = (int) ($userRow['designation_id'] ?? 0);

    if (function_exists('syncSessionAccessFromDb')) {
        // allow sync to run for this request
        // syncSessionAccessFromDb uses static $synced — call only if needed
    }
    if (function_exists('deriveUserType')) {
        $_SESSION['role'] = deriveUserType([
            'role_id'     => (int) ($userRow['role_id'] ?? 0),
            'employee_id' => (int) ($userRow['employee_id'] ?? 0),
        ]);
    }

    $roleId = (int) ($userRow['role_id'] ?? 0);
    $roleName = '';
    $roleCode = '';
    if ($roleId > 0) {
        list($roleName, $roleCode) = apiLoadRoleMeta($roleId);
        if (function_exists('loadUserPermissionsIntoSession')) {
            loadUserPermissionsIntoSession($roleId, true);
        }
    } else {
        $roleName = 'Admin';
        $roleCode = 'ADMIN';
        $_SESSION['permissions'] = [];
        $_SESSION['permissions_role_id'] = 0;
    }
    $_SESSION['role_name'] = $roleName;
    $_SESSION['role_code'] = $roleCode;
}

/**
 * Normalize product lines from JSON for saveInquiryProducts().
 * Accepts either:
 *   product_id[] + qty[] + line_requirements[]
 *   OR products: [{ product_id, qty, requirements }]
 */
function apiNormalizeInquiryInput(array $input)
{
    if (isset($input['products']) && is_string($input['products'])) {
        $decodedProducts = json_decode($input['products'], true);
        if (is_array($decodedProducts)) {
            $input['products'] = $decodedProducts;
        }
    }
    if (isset($input['products']) && is_array($input['products'])) {
        $pids = [];
        $qtys = [];
        $reqs = [];
        foreach ($input['products'] as $p) {
            if (!is_array($p)) {
                continue;
            }
            $pids[] = (int) ($p['product_id'] ?? 0);
            $qtys[] = $p['qty'] ?? 1;
            $reqs[] = (string) ($p['requirements'] ?? ($p['line_requirements'] ?? ''));
        }
        $input['product_id'] = $pids;
        $input['qty'] = $qtys;
        $input['line_requirements'] = $reqs;
    }
    return $input;
}

function apiInquiryPayload($inquiryId)
{
    $inquiryId = (int) $inquiryId;
    if ($inquiryId <= 0 || !function_exists('getInquiryRow')) {
        return null;
    }
    $row = getInquiryRow($inquiryId);
    if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
        return null;
    }
    $products = function_exists('getInquiryProducts') ? getInquiryProducts($inquiryId) : [];
    $attachment = trim((string) ($row['attachment'] ?? ''));
    return [
        'id'                  => (int) ($row['id'] ?? 0),
        'inquiry_no'          => (string) ($row['inquiry_no'] ?? ''),
        'inquiry_date'        => (string) ($row['inquiry_date'] ?? ''),
        'customer_name'       => (string) ($row['customer_name'] ?? ''),
        'company_name'        => (string) ($row['company_name'] ?? ''),
        'email'               => (string) ($row['email'] ?? ''),
        'phone'               => (string) ($row['phone'] ?? ''),
        'whatsapp'            => (string) ($row['whatsapp'] ?? ''),
        'country_id'          => (int) ($row['country_id'] ?? 0),
        'state_id'            => (int) ($row['state_id'] ?? 0),
        'city_id'             => (int) ($row['city_id'] ?? 0),
        'area_id'             => (int) ($row['area_id'] ?? 0),
        'address'             => (string) ($row['address'] ?? ''),
        'requirement_details' => (string) ($row['requirement_details'] ?? ''),
        'attachment_url'      => function_exists('inquiryAttachmentUrl') ? inquiryAttachmentUrl($attachment) : '',
        'inquiry_status_id'   => (int) ($row['inquiry_status_id'] ?? 0),
        'follow_up_status_id' => (int) ($row['follow_up_status_id'] ?? 0),
        'inquiry_source_id'   => (int) ($row['inquiry_source_id'] ?? 0),
        'follow_up_date'      => (string) ($row['follow_up_date'] ?? ''),
        'created_by'          => (int) ($row['created_by'] ?? 0),
        'assign_to'           => (int) ($row['assign_to'] ?? 0),
        'customer_id'         => (int) ($row['customer_id'] ?? 0),
        'products'            => $products,
    ];
}

/* --------------------------------------------------------------------------
 * Router
 * -------------------------------------------------------------------------- */

$action = apiResolveAction();
$input = apiReadInput();

if ($action === '' || $action === 'help' || $action === 'docs') {
    apiJson(true, 'Ocean CRM API', [
        'endpoints' => [
            'login'              => app_url('api/login'),
            'logout'             => app_url('api/logout'),
            'inquiry_add_edit'         => app_url('api/inquiry/add_edit'),
            'inquiry_list'             => app_url('api/inquiry/list'),
            'product_category_list'    => app_url('api/product_category/list'),
            'product_subcategory_list' => app_url('api/product_subcategory/list'),
            'app_configuration'        => app_url('api/app-configuration'),
        ],
        'docs' => 'API.txt',
    ]);
}

/* ---- APP CONFIGURATION (GET or POST, Public) ---- */
if ($action === 'app_configuration' || $action === 'app-configuration') {
    require_once __DIR__ . '/includes/app_config_helper.php';
    $clientVersion = (string) apiParam($input, 'app_version', apiParam($input, 'version', ''));
    $cfg = getAppConfiguration($clientVersion);
    apiJson(true, 'App configuration retrieved successfully.', $cfg);
}

/* ---- LOGIN (POST) ---- */
if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        apiJson(false, 'Method not allowed. Use POST.', null, 405);
    }

    $username = apiNormalizeUsername(apiParam($input, 'username', ''));
    $password = (string) apiParam($input, 'password', '');
    $deviceDetails = (string) apiParam(
        $input,
        'device_details',
        apiParam($input, 'device_info', apiParam($input, 'device', ''))
    );
    $deviceToken = (string) apiParam($input, 'device_token', '');

    if ($username === '' || $password === '') {
        apiJson(false, 'username and password are required.', [
            'required' => ['username', 'password'],
        ], 422);
    }

    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        "SELECT id, username, password, full_name, employee_code, department_id, designation_id, role_id, employee_id, status
         FROM users WHERE username = ? AND status = 'active' LIMIT 1"
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || (string) ($user['password'] ?? '') !== $password) {
        apiJson(false, 'Invalid username or password.', null, 401);
    }

    list($roleName, $roleCode) = apiLoadRoleMeta((int) ($user['role_id'] ?? 0));
    $role = apiMapUserToLoginRole($user, $roleName, $roleCode);

    $tok = apiCreateToken((int) $user['id'], $role, $deviceDetails, $deviceToken);
    if (empty($tok['ok'])) {
        apiJson(false, 'Login OK but failed to create token.', [
            'error' => (string) ($tok['error'] ?? ''),
        ], 500);
    }

    if (!headers_sent()) {
        header('Role: ' . $role);
    }
    apiJson(
        true,
        'Login successful.',
        apiUserPayload($user, $role, $roleName, $roleCode),
        200,
        [
            'token' => $tok['token'],
        ]
    );
}

/* ---- LOGOUT (GET or POST) ---- */
if ($action === 'logout') {
    $token = apiGetBearerToken();
    if ($token === '') {
        apiJson(false, 'token is required.', [
            'headers' => ['Authorization: Bearer <token>', 'X-Api-Token: <token>'],
            'body'    => ['token' => '<token>'],
        ], 422);
    }
    if (!apiRevokeToken($token)) {
        apiJson(false, 'Token not found or already logged out.', null, 404);
    }
    apiJson(true, 'Logout successful.', null);
}

/* ---- PRODUCT CATEGORY LIST (GET or POST) ---- */
if ($action === 'product_category_list' || $action === 'product_category/list') {
    $authUser = apiAuthUser(true);
    apiBootstrapSession($authUser);

    require_once __DIR__ . '/includes/product_api_helper.php';
    if (function_exists('ensureMasterTables')) {
        require_once __DIR__ . '/includes/master_helper.php';
        ensureMasterTables();
    }

    $result = productApiCategoryList($input);
    apiJson(true, 'Product category list fetched successfully.', $result['items'] ?? []);
}

/* ---- PRODUCT SUBCATEGORY LIST (GET or POST) ---- */
if ($action === 'product_subcategory_list' || $action === 'product_subcategory/list') {
    $authUser = apiAuthUser(true);
    apiBootstrapSession($authUser);

    require_once __DIR__ . '/includes/product_api_helper.php';
    if (function_exists('ensureMasterTables')) {
        require_once __DIR__ . '/includes/master_helper.php';
        ensureMasterTables();
    }

    $result = productApiSubcategoryList($input);
    apiJson(true, 'Product subcategory list fetched successfully.', $result['items'] ?? []);
}

/* ---- INQUIRY LIST (GET or POST) ---- */
if ($action === 'inquiry_list' || $action === 'inquiry/list') {
    $authUser = apiAuthUser(true);
    apiBootstrapSession($authUser);

    require_once __DIR__ . '/includes/inquiry_helper.php';
    ensureInquiryTables();

    $input['_api_role'] = (string) ($authUser['_effective_role'] ?? 'sales_person');
    $result = inquiryApiList($input);
    if (empty($result['ok'])) {
        apiJson(false, (string) ($result['error'] ?? 'List failed.'), null, (int) ($result['http'] ?? 403));
    }

    apiJson(true, 'Inquiry list fetched successfully.', [
        'total_count'        => (int) ($result['total_count'] ?? 0),
        'pagination'         => $result['pagination'] ?? [],
        'inquiry_statuses'   => $result['inquiry_statuses'] ?? [],
        'follow_up_statuses' => $result['follow_up_statuses'] ?? [],
        'source_of_inquiry'  => $result['source_of_inquiry'] ?? [],
        'items'              => $result['items'] ?? [],
    ]);
}

/* ---- INQUIRY ADD / EDIT (POST) ---- */
if ($action === 'inquiry_add_edit' || $action === 'inquiry/add_edit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        apiJson(false, 'Method not allowed. Use POST.', null, 405);
    }

    $authUser = apiAuthUser(true);
    apiBootstrapSession($authUser);

    require_once __DIR__ . '/includes/inquiry_helper.php';
    ensureInquiryTables();

    $input = apiNormalizeInquiryInput($input);

    // ADD  : id null/empty/0  AND  (inquiry_no blank OR new number)
    // EDIT : id + inquiry_no  BANNE ek sathe required, same row match
    $rawId = array_key_exists('id', $input) ? $input['id'] : null;
    if ($rawId === null || $rawId === '' || $rawId === false) {
        $id = 0;
    } else {
        $id = (int) $rawId;
        if ($id < 0) {
            $id = 0;
        }
    }
    $inquiryNoIn = trim((string) ($input['inquiry_no'] ?? ''));
    $existing = null;
    $hasId = $id > 0;
    $hasNo = $inquiryNoIn !== '';

    // Edit mate banne ek sathe j — ek j hoy to error
    if ($hasId xor $hasNo) {
        apiJson(false, 'Edit mate id ane inquiry_no banne ek sathe moklva. Add mate banne khali / null rakho.', [
            'id'         => $hasId ? $id : null,
            'inquiry_no' => $hasNo ? $inquiryNoIn : null,
            'hint'       => [
                'add'  => ['id' => null, 'inquiry_no' => ''],
                'edit' => ['id' => 15, 'inquiry_no' => 'INQ-00015'],
            ],
        ], 422);
    }

    if ($hasId && $hasNo) {
        $existing = getInquiryRow($id);
        if (!$existing || !dbIsStatusActive($existing['status'] ?? 0)) {
            apiJson(false, 'Inquiry not found for given id.', [
                'id'         => $id,
                'inquiry_no' => $inquiryNoIn,
            ], 404);
        }
        $existingNo = trim((string) ($existing['inquiry_no'] ?? ''));
        if (strcasecmp($existingNo, $inquiryNoIn) !== 0) {
            apiJson(false, 'id ane inquiry_no same inquiry na nathi (match nathi thatu).', [
                'id'                  => $id,
                'inquiry_no'          => $inquiryNoIn,
                'expected_inquiry_no' => $existingNo,
            ], 422);
        }
    }

    $isEdit = $hasId && $hasNo && $existing !== null;
    $input['id'] = $id;
    if ($hasNo) {
        $input['inquiry_no'] = $inquiryNoIn;
    }
    $userId = (int) ($authUser['id'] ?? 0);
    if ($userId <= 0) {
        apiJson(false, 'Unauthorized. Invalid user on token.', null, 401);
    }

    $isApiAdmin = (($authUser['_effective_role'] ?? '') === 'admin');
    if ($isEdit) {
        if (!canAccess('inquiry', 'edit')) {
            apiJson(false, 'Access denied. inquiry/edit permission required.', null, 403);
        }
        $canEditOwnOrAssigned = $isApiAdmin
            || (int) ($existing['created_by'] ?? 0) === $userId
            || (int) ($existing['assign_to'] ?? 0) === $userId;
        if (!$canEditOwnOrAssigned) {
            apiJson(false, 'Access denied for this inquiry.', null, 403);
        }
        // Sales/app user cannot change created_by on update — only updated_by = login user
        if (!$isApiAdmin) {
            unset($input['created_by']);
        }
    } else {
        if (!canAccess('inquiry', 'add')) {
            apiJson(false, 'Access denied. inquiry/add permission required.', null, 403);
        }
        // App/API add → created_by hamesha login user (token) no id
        $input['created_by'] = $userId;
    }

    $attRes = inquiryPrepareAttachmentUpload(
        $input,
        $_FILES['attachment'] ?? null,
        $isEdit ? $existing : null
    );
    if (empty($attRes['ok'])) {
        apiJson(false, (string) ($attRes['error'] ?? 'Invalid attachment.'), null, 422);
    }
    if (!empty($attRes['has_change'])) {
        $input['attachment'] = (string) ($attRes['value'] ?? '');
    } else {
        unset($input['attachment']);
    }

    $result = saveInquiry($input, $id, $userId);
    if (empty($result['ok'])) {
        if (!empty($attRes['new_file'])) {
            inquiryDeleteAttachmentFile($attRes['new_file']);
        }
        apiJson(false, (string) ($result['error'] ?? 'Save failed.'), null, 422);
    }
    if (!empty($attRes['old_file'])) {
        inquiryDeleteAttachmentFile($attRes['old_file']);
    }

    $savedId = (int) ($result['id'] ?? $id);
    $payload = apiInquiryPayload($savedId);
    if (!is_array($payload)) {
        $payload = ['id' => $savedId];
    }
    apiJson(
        true,
        $isEdit ? 'Inquiry updated.' : 'Inquiry added.',
        $payload,
        200
    );
}

apiJson(false, 'Unknown action. See API.txt for endpoints.', [
    'action' => $action,
    'docs'   => 'API.txt',
], 404);
