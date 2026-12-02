<?php
/**
 * Ocean CRM — Single API entry
 *
 * URL:  /api.php?action=login|me|logout
 * Docs: api.txt
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Api-Token, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/dbsync.php';
require_once __DIR__ . '/includes/permission_helper.php';

/* --------------------------------------------------------------------------
 * Helpers
 * -------------------------------------------------------------------------- */

function apiLoginRoleEnum()
{
    return ['admin', 'sales_person'];
}

function apiJson($status, $message, $data = null, $httpCode = 200, array $extra = [])
{
    http_response_code((int) $httpCode);
    $out = [
        'status'  => (bool) $status,
        'message' => (string) $message,
    ];
    foreach ($extra as $k => $v) {
        if ($k === 'status' || $k === 'ok' || $k === 'message' || $k === 'data') {
            continue;
        }
        $out[$k] = $v;
    }
    if ($data !== null) {
        $out['data'] = $data;
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (function_exists('closeDBConnection')) {
        closeDBConnection();
    }
    exit;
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

function apiCreateToken($userId, $apiRole, $deviceInfo = '')
{
    $conn = getDBConnection();
    apiEnsureTokenTable($conn);
    $userId = (int) $userId;
    $apiRole = apiNormalizeLoginRole($apiRole);
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30));
    $deviceInfo = function_exists('mb_substr')
        ? mb_substr(trim((string) $deviceInfo), 0, 255)
        : substr(trim((string) $deviceInfo), 0, 255);

    $del = $conn->prepare('DELETE FROM api_tokens WHERE user_id = ? AND api_role = ?');
    $del->bind_param('is', $userId, $apiRole);
    $del->execute();
    $del->close();

    $stmt = $conn->prepare(
        'INSERT INTO api_tokens (user_id, token, api_role, device_info, expires_at)
         VALUES (?,?,?,?,?)'
    );
    $stmt->bind_param('issss', $userId, $token, $apiRole, $deviceInfo, $expiresAt);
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

    if (!$row || (int) ($row['status'] ?? 0) !== 1) {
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
    $rs = $conn->prepare('SELECT name, code FROM roles WHERE id = ? AND status = 1 LIMIT 1');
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
        if ($s === 'inactive' || $s === '0' || $s === 'false' || $s === 'no') {
            return 'inactive';
        }
    }
    return ((int) $status) === 1 ? 'active' : 'inactive';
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
        return strtolower(trim((string) ($parts[0] ?? '')));
    }
    return '';
}

/* --------------------------------------------------------------------------
 * Router
 * -------------------------------------------------------------------------- */

$action = apiResolveAction();
$input = apiReadInput();

if ($action === '' || $action === 'help' || $action === 'docs') {
    apiJson(true, 'Ocean CRM API', [
        'endpoints' => ['login', 'me', 'logout'],
        'docs'      => 'api.txt',
        'usage'     => app_url('api.php') . '?action=login',
    ]);
}

/* ---- LOGIN (POST) ---- */
if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        apiJson(false, 'Method not allowed. Use POST.', null, 405);
    }

    $username = apiNormalizeUsername(apiParam($input, 'username', ''));
    $password = (string) apiParam($input, 'password', '');
    $role = apiNormalizeLoginRole(apiParam($input, 'role', ''));
    $device = (string) apiParam($input, 'device_info', apiParam($input, 'device', ''));

    if ($username === '' || $password === '') {
        apiJson(false, 'username and password are required.', [
            'required' => ['username', 'password', 'role'],
            'role'     => apiLoginRoleEnum(),
        ], 422);
    }

    $allowed = apiLoginRoleEnum();
    if ($role === '' || !in_array($role, $allowed, true)) {
        apiJson(false, 'Invalid role. Allowed: admin, sales_person.', [
            'role' => $allowed,
        ], 422);
    }

    ensureRoleTables();
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        'SELECT id, username, password, full_name, employee_code, department_id, designation_id, role_id, employee_id, status
         FROM users WHERE username = ? AND status = 1 LIMIT 1'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || (string) ($user['password'] ?? '') !== $password) {
        apiJson(false, 'Invalid username or password.', null, 401);
    }

    list($roleName, $roleCode) = apiLoadRoleMeta((int) ($user['role_id'] ?? 0));
    $mapped = apiMapUserToLoginRole($user, $roleName, $roleCode);
    if ($mapped !== $role) {
        apiJson(false, 'Selected role does not match this account.', [
            'expected' => $mapped,
            'got'      => $role,
        ], 403);
    }

    $tok = apiCreateToken((int) $user['id'], $role, $device);
    if (empty($tok['ok'])) {
        apiJson(false, 'Login OK but failed to create token.', [
            'error' => (string) ($tok['error'] ?? ''),
        ], 500);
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

/* ---- ME (GET or POST) ---- */
if ($action === 'me') {
    $row = apiAuthUser(true);
    $apiRole = apiNormalizeLoginRole($row['api_role'] ?? '');
    list($roleName, $roleCode) = apiLoadRoleMeta((int) ($row['role_id'] ?? 0));
    apiJson(true, 'OK', apiUserPayload($row, $apiRole, $roleName, $roleCode));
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

apiJson(false, 'Unknown action. Use login, me, or logout.', [
    'action' => $action,
    'docs'   => 'api.txt',
], 404);
