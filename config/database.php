<?php
/**
 * Database Connection & Request Lifecycle Helpers
 * Credentials & Local/Live switch are defined in: config/config.php
 *
 * Pattern (smooth AJAX + pages):
 *  - Open once per request via getDBConnection()
 *  - Reuse everywhere in the same request (never open/close mid-request)
 *  - Close on jsonResponse / apiJson / shutdown
 */

require_once __DIR__ . '/config.php';

/**
 * Request-scoped connection store
 * @return mysqli|null
 */
function &dbConnectionRef()
{
    static $conn = null;
    return $conn;
}

/**
 * Whether this request already verified the live connection with ping
 */
function &dbConnectionPingedRef()
{
    static $pinged = false;
    return $pinged;
}

/**
 * Register one-time shutdown closer
 */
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
 * Mid-request: always reuse. Dead link: one ping/reconnect then reuse.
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
        if (function_exists('isProduction') && isProduction()) {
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

/**
 * Close shared connection (end of request / before JSON exit).
 * Safe to call multiple times. Do NOT call mid-request between queries.
 */
function closeDBConnection()
{
    $conn = &dbConnectionRef();
    $pinged = &dbConnectionPingedRef();
    if ($conn instanceof mysqli) {
        try {
            @$conn->close();
        } catch (Throwable $e) {
            // ignore already-closed
        }
    }
    $conn = null;
    $pinged = false;
}

/**
 * Is this an AJAX / JSON API request?
 */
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

/**
 * Send JSON, close DB, and exit (use for all AJAX endpoints)
 */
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

/**
 * Redirect after closing DB (pages / form posts)
 */
function dbRedirect($url)
{
    closeDBConnection();
    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit;
}
