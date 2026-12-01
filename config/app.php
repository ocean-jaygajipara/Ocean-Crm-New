<?php
/**
 * App Config - Base URL for assets & links (no .env required)
 * Works automatically on: local XAMPP folder, live subdomain, subfolders
 */

require_once __DIR__ . '/company.php';
require_once __DIR__ . '/../includes/date_helper.php';

@date_default_timezone_set('Asia/Kolkata');

if (!function_exists('isProduction')) {
    function isProduction()
    {
        $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $hostOnly = preg_replace('/:\d+$/', '', $httpHost);
        if ($hostOnly === '' && PHP_OS_FAMILY === 'Windows') {
            return false;
        }
        return !in_array($hostOnly, ['localhost', '127.0.0.1'], true);
    }
}

if (!defined('APP_ENV')) {
    define('APP_ENV', isProduction() ? 'production' : 'local');
}

/**
 * Resolve APP_BASE once (pure PHP, works identically on local XAMPP & live domains/subfolders)
 */
if (!defined('APP_BASE')) {
    $base = null;

    $hostOnly = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($hostOnly === 'oceancrmnew-test.oceanhub.co.in') {
        $base = '';
    }

    $projRoot = realpath(dirname(__DIR__));
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

    if ($base === null && $projRoot && $docRoot) {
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
        $base = isProduction() ? '' : '/Ocean Crm New';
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
        define('APP_URL', isProduction() ? 'http://oceancrmnew-test.oceanhub.co.in' : 'http://localhost/Ocean%20Crm%20New');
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
