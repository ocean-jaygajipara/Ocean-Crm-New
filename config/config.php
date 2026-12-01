<?php
/**
 * ============================================================================
 *  OCEAN CRM — GLOBAL URL, ENVIRONMENT & DATABASE CONFIG
 * ============================================================================
 *  0 = Local (XAMPP)
 *  1 = Live (Server / cPanel)
 * ============================================================================
 */

@date_default_timezone_set('Asia/Kolkata');

if (!defined('IS_LIVE')) {
    define('IS_LIVE', 0); // 0 = Local (XAMPP) | 1 = Live (Server)
}

if (!function_exists('isProduction')) {
    /** Returns true when IS_LIVE is 1, false when 0 */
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
            'base_path'     => '/Ocean Crm New',                         // htdocs folder path
            'url'           => 'http://localhost/Ocean%20Crm%20New',     // Local URL
            'db_host'       => 'localhost',
            'db_port'       => '3306',
            'db_user'       => 'root',
            'db_pass'       => '',
            'db_name'       => 'ocean_crm_new',
            'db_persistent' => true,
        ];
    }

    // Build APP_URL dynamically from current browser scheme + host (fallback to $siteConfig['url'])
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
     * Build root-relative URL from project path
     * Example: app_url('assets/css/style.css') -> '/assets/css/style.css' (Live)
     *                                          -> '/Ocean Crm New/assets/css/style.css' (Local)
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
     * Build full absolute URL (for emails / notifications / QR)
     * Example: app_full_url('inquiry/index.php') -> 'http://oceancrmnew-test.oceanhub.co.in/inquiry/index.php'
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
