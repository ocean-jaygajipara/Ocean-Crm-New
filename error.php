<?php
/**
 * CRM error page (404 / generic)
 */
http_response_code(isset($_GET['code']) ? (int) $_GET['code'] : 404);

require_once __DIR__ . '/config/app.php';

$code = (int) ($_GET['code'] ?? http_response_code());
if ($code < 400 || $code > 599) {
    $code = 404;
}
http_response_code($code);

$messages = [
    403 => [
        'title' => 'Access Denied',
        'text'  => 'You do not have permission to view this page.',
    ],
    404 => [
        'title' => 'Page Not Found',
        'text'  => 'The page you are looking for does not exist or has been removed. Please check the URL or return to the dashboard.',
    ],
    500 => [
        'title' => 'Something Went Wrong',
        'text'  => 'An unexpected server error occurred. Please try again in a few moments.',
    ],
];
$pack = $messages[$code] ?? [
    'title' => 'Error',
    'text'  => 'We could not complete your request. Please try again.',
];

$companyName = 'Ocean CRM';
$logoSrc = app_url('assets/images/ocean-crm-logo.png');
try {
    if (function_exists('getCompanyName')) {
        require_once __DIR__ . '/includes/settings.php';
        $companyName = getCompanyName();
        if (function_exists('getLoginLogo')) {
            $logoSrc = (string) getLoginLogo();
            if ($logoSrc !== '' && strpos($logoSrc, 'http://') !== 0 && strpos($logoSrc, 'https://') !== 0) {
                $logoSrc = app_url(ltrim($logoSrc, '/'));
            }
        }
    }
} catch (Throwable $e) {
    // keep defaults
}

$loggedIn = false;
try {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $loggedIn = !empty($_SESSION['user_id']);
} catch (Throwable $e) {
    $loggedIn = false;
}

$homeUrl = $loggedIn ? app_url('dashboard.php') : app_url('index.php');
$homeLabel = $loggedIn ? 'Back to Dashboard' : 'Go to Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo (int) $code; ?> — <?php echo htmlspecialchars($pack['title']); ?> | <?php echo htmlspecialchars($companyName); ?></title>
    <link rel="icon" type="image/png" href="<?php echo app_url('assets/images/fav.png'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo app_url('assets/fonts/manrope/manrope.css'); ?>">
    <style>
        :root {
            --brand: #e08a0a;
            --brand-dark: #c77708;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --card: #ffffff;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Manrope, "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                radial-gradient(1200px 600px at 10% -10%, #fff3e0 0%, transparent 55%),
                radial-gradient(900px 500px at 100% 0%, #e0f2fe 0%, transparent 50%),
                linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .error-shell {
            width: 100%;
            max-width: 560px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
            overflow: hidden;
            animation: rise 0.45s ease both;
        }
        @keyframes rise {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .error-top {
            padding: 28px 28px 18px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .error-top img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            border-radius: 10px;
            background: #fff7ed;
        }
        .error-top strong {
            font-size: 16px;
            letter-spacing: -0.02em;
        }
        .error-body {
            padding: 34px 28px 28px;
            text-align: center;
        }
        .error-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 92px;
            height: 92px;
            border-radius: 24px;
            background: linear-gradient(145deg, #fff7ed, #ffedd5);
            color: var(--brand-dark);
            font-size: 34px;
            font-weight: 800;
            letter-spacing: -0.04em;
            margin-bottom: 18px;
            box-shadow: inset 0 0 0 1px rgba(224, 138, 10, 0.18);
        }
        .error-body h1 {
            margin: 0 0 10px;
            font-size: 26px;
            letter-spacing: -0.03em;
        }
        .error-body p {
            margin: 0 auto 8px;
            max-width: 420px;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.55;
        }
        .error-actions {
            margin-top: 26px;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-main, .btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 12px;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: 0.15s ease;
        }
        .btn-main {
            background: var(--brand);
            color: #fff;
            box-shadow: 0 10px 22px rgba(224, 138, 10, 0.28);
        }
        .btn-main:hover { background: var(--brand-dark); }
        .btn-ghost {
            background: #fff;
            color: var(--ink);
            border: 1px solid var(--line);
        }
        .btn-ghost:hover { background: #f8fafc; }
        .error-foot {
            padding: 14px 28px 18px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="error-shell">
        <div class="error-top">
            <img src="<?php echo htmlspecialchars($logoSrc); ?>"
                 alt="<?php echo htmlspecialchars($companyName); ?>"
                 onerror="this.src='<?php echo app_url('assets/images/ocean-crm-logo.png'); ?>'">
            <strong><?php echo htmlspecialchars($companyName); ?></strong>
        </div>
        <div class="error-body">
            <div class="error-code"><?php echo (int) $code; ?></div>
            <h1><?php echo htmlspecialchars($pack['title']); ?></h1>
            <p><?php echo htmlspecialchars($pack['text']); ?></p>
            <div class="error-actions">
                <a class="btn-main" href="<?php echo htmlspecialchars($homeUrl); ?>">
                    <i class="fa-solid fa-house"></i> <?php echo htmlspecialchars($homeLabel); ?>
                </a>
                <a class="btn-ghost" href="javascript:history.back()">
                    <i class="fa-solid fa-arrow-left"></i> Go Back
                </a>
            </div>
        </div>
        <div class="error-foot">Ocean CRM · Error <?php echo (int) $code; ?></div>
    </div>
</body>
</html>
