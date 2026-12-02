<?php
/**
 * ============================================================================
 *  OCEAN CRM — CORE CONFIG (URL + ENVIRONMENT)
 * ============================================================================
 *  Site URL / folder path is NOT hard-coded.
 *  Path is taken from the current request + project location:
 *    Local:  http://localhost/Ocean Crm New/...  → base /Ocean Crm New
 *    Live:   https://domain/inquiry/...          → base /inquiry
 *    Live:   https://domain/...                  → base ""
 *
 *  Optional .env override only: APP_BASE_PATH / APP_URL
 *  (leave them unset for auto path)
 * ============================================================================
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/database.php';

$tz = env('APP_TIMEZONE', 'Asia/Kolkata');
if ($tz) {
    @date_default_timezone_set($tz);
}

if (!defined('APP_ENV')) {
    define('APP_ENV', strtolower(trim((string) env('APP_ENV', 'local'))) ?: 'local');
}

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
        $rel = substr($projRoot, strlen($docRoot));
        return crmNormalizeAppBase($rel);
    }
}

if (!function_exists('crmDetectAppBaseFromRequest')) {
    /**
     * Best source: compare SCRIPT_FILENAME (disk) with SCRIPT_NAME (URL)
     * → exact public base path for this site URL (no hard-coded folder name).
     */
    function crmDetectAppBaseFromRequest()
    {
        $projRoot = realpath(dirname(__DIR__));
        $scriptFile = isset($_SERVER['SCRIPT_FILENAME'])
            ? realpath((string) $_SERVER['SCRIPT_FILENAME'])
            : false;
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptName = rawurldecode($scriptName);

        if ($projRoot !== false && $scriptFile !== false && $scriptName !== '') {
            $projRoot = str_replace('\\', '/', $projRoot);
            $scriptFile = str_replace('\\', '/', $scriptFile);
            if (stripos($scriptFile, $projRoot) === 0) {
                $relInProject = substr($scriptFile, strlen($projRoot));
                $relInProject = '/' . ltrim(str_replace('\\', '/', $relInProject), '/');
                // SCRIPT_NAME ends with project-relative path → prefix = APP_BASE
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

if (!defined('APP_BASE')) {
    // Optional manual override only — otherwise take path from site URL / disk
    if (array_key_exists('APP_BASE_PATH', $_ENV) || getenv('APP_BASE_PATH') !== false) {
        $base = crmNormalizeAppBase(env('APP_BASE_PATH', ''));
    } else {
        $base = crmDetectAppBaseFromRequest();
    }
    define('APP_BASE', $base);
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', APP_BASE === '' ? '' : '/' . crmEncodeUrlPath(ltrim(APP_BASE, '/')));
}

if (!defined('APP_URL')) {
    $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $envUrl = rtrim((string) env('APP_URL', ''), '/');
    if ($httpHost !== '') {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );
        $scheme = $isHttps ? 'https' : 'http';
        define('APP_URL', rtrim($scheme . '://' . $httpHost . APP_BASE_URL, '/'));
    } elseif ($envUrl !== '') {
        define('APP_URL', $envUrl);
    } else {
        define('APP_URL', rtrim('http://localhost' . APP_BASE_URL, '/'));
    }
}

if (!function_exists('app_url')) {
    /**
     * Head / links / assets — path always from detected site base
     */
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
