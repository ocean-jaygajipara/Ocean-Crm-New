<?php
/**
 * ============================================================================
 *  OCEAN CRM — CORE PHP GLOBAL CONFIG (URL + ENVIRONMENT + DATABASE)
 * ============================================================================
 *  IS_LIVE:
 *    0 = Local (XAMPP)
 *    1 = Live  (cPanel / Server)
 *
 *  Auto-detects localhost/127.0.0.1 as 0 (Local) and live domain as 1 (Live),
 *  so Git push/pull works on BOTH Local and Live without editing this file.
 *  (You can also hardcode 0 or 1 below if needed.)
 * ============================================================================
 */

@date_default_timezone_set('Asia/Kolkata');

if (!defined('LOCAL_HOSTS')) {
    define('LOCAL_HOSTS', ['localhost', '127.0.0.1']);
}

if (!defined('IS_LIVE')) {
    $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostOnly = preg_replace('/:\d+$/', '', $httpHost);
    $autoLive = ($hostOnly === '' && PHP_OS_FAMILY === 'Windows')
        ? 0
        : (in_array($hostOnly, LOCAL_HOSTS, true) ? 0 : 1);

    // 0 = Local | 1 = Live
    define('IS_LIVE', $autoLive);
}

if (!function_exists('isProduction')) {
    function isProduction()
    {
        return (int) IS_LIVE === 1;
    }
}

if (!defined('APP_ENV')) {
    define('APP_ENV', isProduction() ? 'production' : 'local');
}

if (!defined('APP_BASE')) {
    if ((int) IS_LIVE === 1) {
        // ======================= 1 = LIVE (cPanel / Server) =======================
        $siteConfig = [
            'base_path'     => '',                                       // Root domain = '' | Subfolder = '/crm'
            'url'           => 'http://oceancrmnew-test.oceanhub.co.in', // Live URL
            'db_host'       => 'localhost',
            'db_port'       => '3306',
            'db_user'       => 'jrosvllq_oceancrmnew-test',
            'db_pass'       => 'jiMm{X!Xf5FshZZB',
            'db_name'       => 'jrosvllq_oceancrmnew-test',
            'db_persistent' => false,
        ];
    } else {
        // =========================== 0 = LOCAL (XAMPP) ===========================
        $siteConfig = [
            'base_path'     => '/Ocean Crm New',                         // XAMPP htdocs folder
            'url'           => 'http://localhost/Ocean%20Crm%20New',     // Local URL
            'db_host'       => 'localhost',
            'db_port'       => '3306',
            'db_user'       => 'root',
            'db_pass'       => '',
            'db_name'       => 'ocean_crm_new',
            'db_persistent' => true,
        ];
    }

    // Resolve full URL dynamically from current browser scheme + host
    $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($httpHost !== '') {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );
        $scheme      = $isHttps ? 'https' : 'http';
        $encodedBase = implode('/', array_map('rawurlencode', explode('/', ltrim($siteConfig['base_path'], '/'))));
        $baseSuffix  = $encodedBase !== '' ? '/' . $encodedBase : '';
        $resolvedUrl = rtrim($scheme . '://' . $httpHost . $baseSuffix, '/');
    } else {
        $resolvedUrl = rtrim($siteConfig['url'], '/');
    }

    define('APP_BASE',      $siteConfig['base_path']);
    define('APP_URL',       $resolvedUrl);
    define('DB_HOST',       $siteConfig['db_host']);
    define('DB_PORT',       $siteConfig['db_port']);
    define('DB_USER',       $siteConfig['db_user']);
    define('DB_PASS',       $siteConfig['db_pass']);
    define('DB_NAME',       $siteConfig['db_name']);
    define('DB_PERSISTENT', $siteConfig['db_persistent']);
}

if (!function_exists('app_url')) {
    /**
     * Root-relative URL helper (fixes CSS/JS/links across root & subfolders)
     * Live:  app_url('assets/css/style.css') -> '/assets/css/style.css'
     * Local: app_url('assets/css/style.css') -> '/Ocean Crm New/assets/css/style.css'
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
    /**
     * Full absolute URL helper (for emails / notifications / QR)
     */
    function app_full_url($path = '')
    {
        $path = ltrim((string) $path, '/');
        if (APP_URL !== '') {
            return $path !== '' ? APP_URL . '/' . $path : APP_URL;
        }
        return app_url($path);
    }
}

