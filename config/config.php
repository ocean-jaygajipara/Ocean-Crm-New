<?php
/**
 * ============================================================================
 *  OCEAN CRM — CORE CONFIG (URL + ENVIRONMENT)
 * ============================================================================
 *  Same pattern as HRMS:
 *    env.php      → loads .env + env() + isProduction()
 *    database.php → DB_* + getDBConnection()
 *    config.php   → APP_BASE / APP_URL + app_url()
 *
 *  Local .env  → APP_ENV=local,  APP_BASE_PATH=/Ocean Crm New
 *  Live  .env  → APP_ENV=production, APP_BASE_PATH=
 *  Code stays the same on both.
 * ============================================================================
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/database.php';

// Timezone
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
    if (array_key_exists('APP_BASE_PATH', $_ENV) || getenv('APP_BASE_PATH') !== false) {
        $base = crmNormalizeAppBase(env('APP_BASE_PATH', ''));
    } elseif (isProduction()) {
        $base = '';
    } else {
        $base = '';
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $projRoot = realpath(dirname(__DIR__));
        if ($docRoot !== false && $projRoot !== false) {
            $docRoot = str_replace('\\', '/', $docRoot);
            $projRoot = str_replace('\\', '/', $projRoot);
            if (stripos($projRoot, $docRoot) === 0) {
                $rel = substr($projRoot, strlen($docRoot));
                $base = crmNormalizeAppBase($rel);
            }
        }
        if ($base === '') {
            $base = '/Ocean Crm New';
        }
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
     * Root-relative URL for <head>, links, assets
     * Local: /Ocean%20Crm%20New/dashboard.php
     * Live:  /dashboard.php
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
    /**
     * Absolute URL (notifications / emails / browser Notification icon)
     */
    function app_full_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        if ($path === '') {
            return APP_URL;
        }
        return rtrim(APP_URL, '/') . '/' . crmEncodeUrlPath($path);
    }
}
