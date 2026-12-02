<?php
/**
 * Database Configuration
 * Values come from .env (local + live same code)
 * Defaults below = LOCAL XAMPP (used if .env key missing)
 *
 * Live hosting: set DB_* in server .env
 */

require_once __DIR__ . '/env.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', env('DB_HOST', 'localhost'));
    define('DB_PORT', env('DB_PORT', '3306'));
    define('DB_USER', env('DB_USER', 'root'));
    define('DB_PASS', env('DB_PASS', ''));
    define('DB_NAME', env('DB_NAME', 'ocean_crm_new'));
}
if (!defined('DB_PERSISTENT')) {
    define(
        'DB_PERSISTENT',
        in_array(strtolower((string) env('DB_PERSISTENT', '1')), ['1', 'true', 'yes', 'on'], true)
    );
}

/**
 * Request-scoped connection store
 * @return mysqli|null
 */
function &dbConnectionRef()
{
    static $conn = null;
    return $conn;
}

function &dbConnectionPingedRef()
{
    static $pinged = false;
    return $pinged;
}

function dbRegisterShutdownClose()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;
    register_shutdown_function(static function () {
        closeDBConnection();
    });
}

/**
 * Open / reuse shared MySQL connection for this request.
 */
function getDBConnection()
{
    dbRegisterShutdownClose();

    $conn = &dbConnectionRef();
    $pinged = &dbConnectionPingedRef();

    if ($conn instanceof mysqli) {
        if ($pinged) {
            return $conn;
        }
        $alive = false;
        try {
            $alive = @$conn->ping();
        } catch (Throwable $e) {
            $alive = false;
        }
        if ($alive) {
            $pinged = true;
            return $conn;
        }
        try {
            @$conn->close();
        } catch (Throwable $e) {
            // ignore
        }
        $conn = null;
        $pinged = false;
    }

    $port = (int) DB_PORT;
    $host = DB_HOST;
    if (DB_PERSISTENT && strpos($host, 'p:') !== 0) {
        $host = 'p:' . $host;
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli($host, DB_USER, DB_PASS, DB_NAME, $port > 0 ? $port : 3306);

    if ($mysqli->connect_error) {
        if (isProduction()) {
            die('Database connection failed. Please contact administrator.');
        }
        die('Database connection failed: ' . $mysqli->connect_error);
    }

    $mysqli->set_charset('utf8mb4');
    @$mysqli->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn = $mysqli;
    $pinged = true;
    return $conn;
}

function closeDBConnection()
{
    $conn = &dbConnectionRef();
    $pinged = &dbConnectionPingedRef();
    if ($conn instanceof mysqli) {
        try {
            @$conn->close();
        } catch (Throwable $e) {
            // ignore
        }
    }
    $conn = null;
    $pinged = false;
}

function isAjaxRequest()
{
    if (!empty($_POST['ajax']) || !empty($_GET['ajax'])) {
        return true;
    }
    $xrw = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    if ($xrw === 'xmlhttprequest') {
        return true;
    }
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    return strpos($accept, 'application/json') !== false;
}

function jsonResponse(array $payload, $httpCode = 200)
{
    if (!headers_sent()) {
        http_response_code((int) $httpCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    closeDBConnection();
    exit;
}

function dbRedirect($url)
{
    closeDBConnection();
    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit;
}

