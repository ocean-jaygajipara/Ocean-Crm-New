<?php
/**
 * ============================================================================
 *  OCEAN CRM — CORE CONFIG
 * ============================================================================
 *  SITE_MODE = 0 → local | 1 → live
 *  (no .env / env.php — badlo ahiya j)
 * ============================================================================
 */

if (defined('CRM_CORE_LOADED')) {
    return;
}
define('CRM_CORE_LOADED', true);

/* --------------------------------------------------------------------------
 * App + site URLs
 * -------------------------------------------------------------------------- */

define('APP_NAME', 'Ocean CRM');

define('SITE_LOCAL_URL', 'http://localhost/Ocean Crm New/');
define('SITE_LIVE_URL', 'https://oceancrm.oceanhub.co.in/');

// 0 = local | 1 = live
define('SITE_MODE', 0);

@date_default_timezone_set('Asia/Kolkata');

/* --------------------------------------------------------------------------
 * Mode-based SITE_URL + DB
 * -------------------------------------------------------------------------- */

if ((int) SITE_MODE === 0) {
    define('SITE_URL', SITE_LOCAL_URL);

    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'ocean_crm_new');
    define('DB_PERSISTENT', true);
} else {
    define('SITE_URL', SITE_LIVE_URL);

    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_USER', 'LIVE_DB_USER');
    define('DB_PASS', 'LIVE_DB_PASS');
    define('DB_NAME', 'LIVE_DB_NAME');
    define('DB_PERSISTENT', true);
}

/* Backward-compatible flags used across CRM */
if (!defined('IS_LIVE')) {
    define('IS_LIVE', (int) SITE_MODE === 1 ? 1 : 0);
}
if (!defined('APP_ENV')) {
    define('APP_ENV', IS_LIVE === 1 ? 'production' : 'local');
}

if (!function_exists('isProduction')) {
    function isProduction()
    {
        return IS_LIVE === 1 || strtolower((string) APP_ENV) === 'production';
    }
}

if (!function_exists('isLocalEnv')) {
    function isLocalEnv()
    {
        return !isProduction();
    }
}

/* --------------------------------------------------------------------------
 * URL helpers — base path from SITE_URL (fallback: request detect)
 * -------------------------------------------------------------------------- */

if (!function_exists('crmNormalizeAppBase')) {
    function crmNormalizeAppBase($base)
    {
        $base = trim(str_replace('\\', '/', (string) $base));
        if ($base === '' || $base === '/') {
            return '';
        }
        if ($base[0] !== '/') {
            $base = '/' . $base;
        }
        return rtrim($base, '/');
    }
}

if (!function_exists('crmDetectAppBaseFromFs')) {
    function crmDetectAppBaseFromFs()
    {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $projRoot = realpath(dirname(__DIR__));
        if ($docRoot === false || $projRoot === false) {
            return '';
        }
        $docRoot = str_replace('\\', '/', $docRoot);
        $projRoot = str_replace('\\', '/', $projRoot);
        if (stripos($projRoot, $docRoot) !== 0) {
            return '';
        }
        return crmNormalizeAppBase(substr($projRoot, strlen($docRoot)));
    }
}

if (!function_exists('crmDetectAppBaseFromRequest')) {
    function crmDetectAppBaseFromRequest()
    {
        $projRoot = realpath(dirname(__DIR__));
        $scriptFile = isset($_SERVER['SCRIPT_FILENAME'])
            ? realpath((string) $_SERVER['SCRIPT_FILENAME'])
            : false;
        $scriptName = rawurldecode(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));

        if ($projRoot !== false && $scriptFile !== false && $scriptName !== '') {
            $projRoot = str_replace('\\', '/', $projRoot);
            $scriptFile = str_replace('\\', '/', $scriptFile);
            if (stripos($scriptFile, $projRoot) === 0) {
                $relInProject = '/' . ltrim(substr($scriptFile, strlen($projRoot)), '/');
                $len = strlen($relInProject);
                if ($len > 0 && strlen($scriptName) >= $len
                    && substr($scriptName, -$len) === $relInProject
                ) {
                    return crmNormalizeAppBase(substr($scriptName, 0, -$len));
                }
            }
        }

        return crmDetectAppBaseFromFs();
    }
}

if (!function_exists('crmEncodeUrlPath')) {
    function crmEncodeUrlPath($path)
    {
        $path = (string) $path;
        $query = '';
        $hash = '';
        if (($h = strpos($path, '#')) !== false) {
            $hash = substr($path, $h);
            $path = substr($path, 0, $h);
        }
        if (($q = strpos($path, '?')) !== false) {
            $query = substr($path, $q);
            $path = substr($path, 0, $q);
        }
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '') {
            return $query . $hash;
        }
        $parts = explode('/', $path);
        $encoded = [];
        foreach ($parts as $part) {
            $encoded[] = (rawurldecode($part) !== $part) ? $part : rawurlencode($part);
        }
        return implode('/', $encoded) . $query . $hash;
    }
}

if (!function_exists('crmBaseFromSiteUrl')) {
    function crmBaseFromSiteUrl($siteUrl)
    {
        $path = (string) (parse_url((string) $siteUrl, PHP_URL_PATH) ?? '');
        return crmNormalizeAppBase($path);
    }
}

if (!defined('APP_BASE')) {
    $fromSite = crmBaseFromSiteUrl(SITE_URL);
    define('APP_BASE', $fromSite !== '' ? $fromSite : crmDetectAppBaseFromRequest());
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', APP_BASE === '' ? '' : '/' . crmEncodeUrlPath(ltrim(APP_BASE, '/')));
}

if (!defined('APP_URL')) {
    // Prefer configured SITE_URL; fall back to request host + base
    $configured = rtrim((string) SITE_URL, '/');
    if ($configured !== '') {
        define('APP_URL', $configured);
    } else {
        $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($httpHost !== '') {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            );
            $scheme = $isHttps ? 'https' : 'http';
            define('APP_URL', rtrim($scheme . '://' . $httpHost . APP_BASE_URL, '/'));
        } else {
            define('APP_URL', rtrim('http://localhost' . APP_BASE_URL, '/'));
        }
    }
}

if (!function_exists('app_url')) {
    function app_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        $suffix = $path === '' ? '' : '/' . crmEncodeUrlPath($path);
        if (APP_BASE_URL === '') {
            return $suffix === '' ? '/' : $suffix;
        }
        return APP_BASE_URL . $suffix;
    }
}

if (!function_exists('app_full_url')) {
    function app_full_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        if ($path === '') {
            return APP_URL;
        }
        return rtrim(APP_URL, '/') . '/' . crmEncodeUrlPath($path);
    }
}

/* --------------------------------------------------------------------------
 * MySQLi helpers
 * -------------------------------------------------------------------------- */

if (!function_exists('dbConnectionRef')) {
    /** @return mysqli|null */
    function &dbConnectionRef()
    {
        static $conn = null;
        return $conn;
    }
}

if (!function_exists('dbConnectionPingedRef')) {
    function &dbConnectionPingedRef()
    {
        static $pinged = false;
        return $pinged;
    }
}

if (!function_exists('dbRegisterShutdownClose')) {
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
}

if (!function_exists('getDBConnection')) {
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
}

if (!function_exists('closeDBConnection')) {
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
}

if (!function_exists('isAjaxRequest')) {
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
}

if (!function_exists('jsonResponse')) {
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
}

if (!function_exists('dbRedirect')) {
    function dbRedirect($url)
    {
        closeDBConnection();
        if (!headers_sent()) {
            header('Location: ' . $url);
        }
        exit;
    }
}
