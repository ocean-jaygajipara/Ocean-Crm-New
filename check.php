<?php
/**
 * Simple live check — DNS / hosting / PHP
 * Open: http://oceancrmnew-test.oceanhub.co.in/check.php
 * Delete this file after testing.
 */
header('Content-Type: text/html; charset=utf-8');
$ok = true;
$host = $_SERVER['HTTP_HOST'] ?? '';
$uri = $_SERVER['REQUEST_URI'] ?? '';
$ip = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname());
$php = PHP_VERSION;
$time = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ocean CRM — Live Check</title>
  <style>
    body { font-family: Segoe UI, Arial, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; min-height: 100vh; display: grid; place-items: center; }
    .box { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 28px 32px; max-width: 480px; width: 90%; }
    h1 { margin: 0 0 8px; font-size: 22px; color: #38bdf8; }
    .ok { color: #4ade80; font-weight: 700; font-size: 18px; margin-bottom: 18px; }
    .row { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-top: 1px solid #334155; font-size: 14px; }
    .k { color: #94a3b8; }
    .v { color: #f8fafc; text-align: right; word-break: break-all; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Ocean CRM Live Check</h1>
    <div class="ok">OK — site reachable</div>
    <div class="row"><span class="k">Host</span><span class="v"><?php echo htmlspecialchars($host); ?></span></div>
    <div class="row"><span class="k">URL</span><span class="v"><?php echo htmlspecialchars($uri); ?></span></div>
    <div class="row"><span class="k">Server IP</span><span class="v"><?php echo htmlspecialchars((string) $ip); ?></span></div>
    <div class="row"><span class="k">PHP</span><span class="v"><?php echo htmlspecialchars($php); ?></span></div>
    <div class="row"><span class="k">Time</span><span class="v"><?php echo htmlspecialchars($time); ?></span></div>
  </div>
</body>
</html>
