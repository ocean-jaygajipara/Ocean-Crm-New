<?php
/**
 * ============================================================================
 *  OCEAN CRM — CORE CONFIG (URL + ENVIRONMENT + DATABASE)
 * ============================================================================
 *  All values come from .env file.
 *  Local .env  → local XAMPP values
 *  Live  .env  → live cPanel values
 *  Git push/pull works on BOTH without editing this file.
 * ============================================================================
 */

require_once __DIR__ . '/env.php';

// Timezone
$tz = env('APP_TIMEZONE', 'Asia/Kolkata');
if ($tz) {
    @date_default_timezone_set($tz);
}

if (!defined('APP_ENV')) {
    define('APP_ENV', env('APP_ENV', 'local'));
}

if (!function_exists('isProduction')) {
    function isProduction()
    {
        return strtolower((string) APP_ENV) === 'production';
    }
}

if (!defined('APP_BASE')) {
    define('APP_BASE', env('APP_BASE_PATH', ''));
}

// Database constants
if (!defined('DB_HOST')) {
    define('DB_HOST',       env('DB_HOST', 'localhost'));
    define('DB_PORT',       env('DB_PORT', '3306'));
    define('DB_USER',       env('DB_USER', 'root'));
    define('DB_PASS',       env('DB_PASS', ''));
    define('DB_NAME',       env('DB_NAME', 'ocean_crm_new'));
    define('DB_PERSISTENT', in_array(
        strtolower((string) env('DB_PERSISTENT', '0')),
        ['1', 'true', 'yes', 'on'],
        true
    ));
}

// Resolve full URL dynamically from browser scheme + host
if (!defined('APP_URL')) {
    $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($httpHost !== '') {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );
        $scheme      = $isHttps ? 'https' : 'http';
        $encodedBase = implode('/', array_map('rawurlencode', explode('/', ltrim(APP_BASE, '/'))));
        $baseSuffix  = $encodedBase !== '' ? '/' . $encodedBase : '';
        $resolvedUrl = rtrim($scheme . '://' . $httpHost . $baseSuffix, '/');
    } else {
        $resolvedUrl = rtrim((string) env('APP_URL', ''), '/');
    }
    define('APP_URL', $resolvedUrl);
}

if (!function_exists('app_url')) {
    /**
     * Root-relative URL helper
     * Live:  app_url('assets/css/style.css') → '/assets/css/style.css'
     * Local: app_url('assets/css/style.css') → '/Ocean Crm New/assets/css/style.css'
     */
    function app_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        if (APP_BASE === '') {
            return '/' . $path;
        }
        return APP_BASE . '/' . $path;
    }
}

if (!function_exists('app_full_url')) {
    function app_full_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        if (APP_URL !== '') {
            return $path !== '' ? APP_URL . '/' . $path : APP_URL;
        }
        return app_url($path);
    }
}
