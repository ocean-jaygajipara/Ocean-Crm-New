<?php
/**
 * App Config - Base URL for assets & links
 * Works: local XAMPP folder, live subdomain, nested /employees /masters
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/company.php';
require_once __DIR__ . '/../includes/date_helper.php';

// Timezone
$tz = env('APP_TIMEZONE', 'Asia/Kolkata');
if ($tz) {
    @date_default_timezone_set($tz);
}

if (!defined('APP_ENV')) {
    define('APP_ENV', env('APP_ENV', 'local'));
}

/**
 * Resolve APP_BASE once (pure PHP, works identically on local XAMPP & live domains/subfolders)
 * Priority:
 *  1) Project root relative to DOCUMENT_ROOT (exact filesystem match)
 *  2) Auto-detect from SCRIPT_NAME (alias/symlink fallback)
 *  3) Optional .env APP_BASE_PATH (CLI fallback only)
 */
if (!defined('APP_BASE')) {
    $base = null;

    $projRoot = realpath(dirname(__DIR__));
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

    if ($projRoot && $docRoot) {
        $normProj = rtrim(str_replace('\\', '/', $projRoot), '/');
        $normDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
        if (strcasecmp($normProj, $normDoc) === 0) {
            $base = '';
        } elseif (stripos($normProj, $normDoc . '/') === 0) {
            $base = substr($normProj, strlen($normDoc));
        }
    }

    if ($base === null && !empty($_SERVER['SCRIPT_NAME'])) {
        $scriptDir = trim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/');
        $scriptFile = !empty($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;

        if ($projRoot && $scriptFile) {
            $normProj = rtrim(str_replace('\\', '/', $projRoot), '/');
            $normFile = str_replace('\\', '/', $scriptFile);
            if (stripos($normFile, $normProj . '/') === 0) {
                $relDir = trim(str_replace('\\', '/', dirname(substr($normFile, strlen($normProj) + 1))), '/.');
                if ($relDir === '') {
                    $base = $scriptDir !== '' ? '/' . $scriptDir : '';
                } elseif (strcasecmp($scriptDir, $relDir) === 0) {
                    $base = '';
                } elseif (strlen($scriptDir) > strlen($relDir) && strcasecmp(substr($scriptDir, -strlen($relDir) - 1), '/' . $relDir) === 0) {
                    $base = '/' . substr($scriptDir, 0, strlen($scriptDir) - strlen($relDir) - 1);
                }
            }
        }

        if ($base === null) {
            $scriptDirSlash = '/' . $scriptDir;
            $moduleRegex = '#^(.*?)/(?:masters(?:/[^/]+)?|inquiry|customers|users|roles|notifications|api|employees|contractor(?:/[^/]+)?|payroll(?:/[^/]+)?|hr|recruitment|leave|attendance|circulars|policies)$#';
            if (preg_match($moduleRegex, $scriptDirSlash, $m)) {
                $scriptDirSlash = $m[1] === '' ? '/' : $m[1];
            }
            $base = rtrim($scriptDirSlash, '/');
            if ($base === '' || $base === '\\' || $base === '.') {
                $base = '';
            }
        }
    }

    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', (string) env('APP_BASE_PATH', '')), '/');
        if ($base === '/' || $base === '\\' || $base === '.') {
            $base = '';
        }
    }

    define('APP_BASE', $base);
}

/**
 * Resolve current site base URL globally (auto-detects local vs live host + scheme)
 */
if (!defined('APP_URL')) {
    $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($httpHost !== '') {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );
        $scheme = $isHttps ? 'https' : 'http';
        $encodedBase = implode('/', array_map('rawurlencode', explode('/', ltrim(APP_BASE, '/'))));
        $basePath = $encodedBase !== '' ? '/' . $encodedBase : '';
        define('APP_URL', rtrim($scheme . '://' . $httpHost . $basePath, '/'));
    } else {
        define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));
    }
}

/**
 * Build app URL from project-relative path
 * Example: app_url('inquiry/index.php')
 */
function app_url($path = '')
{
    $path = ltrim((string) $path, '/');
    if (APP_BASE === '') {
        return '/' . $path;
    }
    return APP_BASE . '/' . $path;
}

/**
 * Absolute URL (for emails / notifications / QR)
 */
function app_full_url($path = '')
{
    $path = ltrim((string) $path, '/');
    if (APP_URL !== '') {
        return $path !== '' ? APP_URL . '/' . $path : APP_URL;
    }
    return app_url($path);
}
