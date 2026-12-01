<?php
/**
 * Admin - Company Logo Setup
 * Login Logo + Dashboard Logo + Letterhead + Document Header / Footer details
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/settings.php';

requireLogin();

if (!isAdmin()) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$conn = getDBConnection();
ensureCompanySettingsSchema($conn);

$current = [
    'company_name'         => 'Ocean CRM',
    'login_logo'           => null,
    'dashboard_logo'       => null,
    'letterhead'           => null,
    'inquiry_no_prefix'    => 'INQ',
    'inquiry_no_mode'      => 'auto',
    'employee_code_prefix' => 'EMP',
    'employee_code_mode'   => 'auto',
    'customer_code_prefix' => 'CUST',
    'customer_code_mode'   => 'auto',
    'phone_max_length'     => 15,
    'header_details'       => '',
    'footer_details'       => '',
];

$applyCompanyRow = static function (array &$current, array $row) {
    $current['company_name']   = $row['company_name'];
    $current['login_logo']     = !empty($row['login_logo']) ? $row['login_logo'] : ($row['company_logo'] ?? null);
    $current['dashboard_logo'] = !empty($row['dashboard_logo']) ? $row['dashboard_logo'] : ($row['company_logo'] ?? null);
    $current['letterhead']     = !empty($row['letterhead']) ? $row['letterhead'] : null;
    $pfx = strtoupper(trim((string) ($row['inquiry_no_prefix'] ?? 'INQ')));
    $pfx = preg_replace('/[^A-Z0-9_-]/', '', $pfx);
    $current['inquiry_no_prefix'] = $pfx !== '' ? $pfx : 'INQ';
    $mode = strtolower(trim((string) ($row['inquiry_no_mode'] ?? 'auto')));
    $current['inquiry_no_mode'] = in_array($mode, ['auto', 'manual'], true) ? $mode : 'auto';
    $empPfx = strtoupper(trim((string) ($row['employee_code_prefix'] ?? 'EMP')));
    $empPfx = preg_replace('/[^A-Z0-9_-]/', '', $empPfx);
    $current['employee_code_prefix'] = $empPfx !== '' ? $empPfx : 'EMP';
    $empMode = strtolower(trim((string) ($row['employee_code_mode'] ?? 'auto')));
    $current['employee_code_mode'] = in_array($empMode, ['auto', 'manual'], true) ? $empMode : 'auto';
    $custPfx = strtoupper(trim((string) ($row['customer_code_prefix'] ?? 'CUST')));
    $custPfx = preg_replace('/[^A-Z0-9_-]/', '', $custPfx);
    $current['customer_code_prefix'] = $custPfx !== '' ? $custPfx : 'CUST';
    $custMode = strtolower(trim((string) ($row['customer_code_mode'] ?? 'auto')));
    $current['customer_code_mode'] = in_array($custMode, ['auto', 'manual'], true) ? $custMode : 'auto';
    $phoneMax = (int) ($row['phone_max_length'] ?? 15);
    if ($phoneMax < 5) {
        $phoneMax = 5;
    }
    if ($phoneMax > 40) {
        $phoneMax = 40;
    }
    $current['phone_max_length'] = $phoneMax;
    $current['header_details'] = (string) ($row['header_details'] ?? '');
    $current['footer_details'] = (string) ($row['footer_details'] ?? '');
};

$res = $conn->query(
    "SELECT company_name, login_logo, dashboard_logo, company_logo, letterhead,
            inquiry_no_prefix, inquiry_no_mode, employee_code_prefix, employee_code_mode,
            customer_code_prefix, customer_code_mode,
            phone_max_length, header_details, footer_details
     FROM company_settings WHERE id = 1 LIMIT 1"
);
if ($res && $row = $res->fetch_assoc()) {
    $applyCompanyRow($current, $row);
}

$message = '';
$messageType = '';

/**
 * Handle one image upload field (logo / letterhead)
 * $protectPath = other path that must not be deleted if shared
 */
function handleLogoUpload($fileKey, $currentPath, $prefix, &$errorMsg, $protectPath = null)
{
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return $currentPath;
    }

    $file = $_FILES[$fileKey];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Upload failed. Please try again.';
        return $currentPath;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize = 2 * 1024 * 1024;

    if (!in_array($ext, $allowed, true)) {
        $errorMsg = 'Only JPG, PNG, GIF, WEBP, SVG files allowed.';
        return $currentPath;
    }

    if ($file['size'] > $maxSize) {
        $errorMsg = 'File size must be under 2 MB.';
        return $currentPath;
    }

    $uploadDir = __DIR__ . '/assets/uploads/logo';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newName = $prefix . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
    $dest = $uploadDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $errorMsg = 'Could not save uploaded file.';
        return $currentPath;
    }

    // Delete old file only if not still used by another field
    if (
        !empty($currentPath)
        && strpos($currentPath, 'assets/uploads/logo/') === 0
        && $currentPath !== $protectPath
    ) {
        $oldFull = __DIR__ . '/' . $currentPath;
        if (is_file($oldFull) && realpath($oldFull) !== realpath($dest)) {
            @unlink($oldFull);
        }
    }

    return 'assets/uploads/logo/' . $newName;
}

function removeUploadedLogo($path)
{
    if (!empty($path) && strpos($path, 'assets/uploads/logo/') === 0) {
        $full = __DIR__ . '/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $companyName = trim($_POST['company_name'] ?? '');
    $inquiryPrefix = strtoupper(trim((string) ($_POST['inquiry_no_prefix'] ?? 'INQ')));
    $inquiryPrefix = preg_replace('/[^A-Z0-9_-]/', '', $inquiryPrefix);
    if ($inquiryPrefix === '') {
        $inquiryPrefix = 'INQ';
    }
    $inquiryMode = strtolower(trim((string) ($_POST['inquiry_no_mode'] ?? 'auto')));
    if (!in_array($inquiryMode, ['auto', 'manual'], true)) {
        $inquiryMode = 'auto';
    }
    $employeeCodePrefix = strtoupper(trim((string) ($_POST['employee_code_prefix'] ?? 'EMP')));
    $employeeCodePrefix = preg_replace('/[^A-Z0-9_-]/', '', $employeeCodePrefix);
    if ($employeeCodePrefix === '') {
        $employeeCodePrefix = 'EMP';
    }
    $employeeCodeMode = strtolower(trim((string) ($_POST['employee_code_mode'] ?? 'auto')));
    if (!in_array($employeeCodeMode, ['auto', 'manual'], true)) {
        $employeeCodeMode = 'auto';
    }
    $customerCodePrefix = strtoupper(trim((string) ($_POST['customer_code_prefix'] ?? 'CUST')));
    $customerCodePrefix = preg_replace('/[^A-Z0-9_-]/', '', $customerCodePrefix);
    if ($customerCodePrefix === '') {
        $customerCodePrefix = 'CUST';
    }
    $customerCodeMode = strtolower(trim((string) ($_POST['customer_code_mode'] ?? 'auto')));
    if (!in_array($customerCodeMode, ['auto', 'manual'], true)) {
        $customerCodeMode = 'auto';
    }
    $phoneMaxLength = (int) ($_POST['phone_max_length'] ?? 15);
    if ($phoneMaxLength < 5) {
        $phoneMaxLength = 5;
    }
    if ($phoneMaxLength > 40) {
        $phoneMaxLength = 40;
    }
    $headerDetails = trim($_POST['header_details'] ?? '');
    $footerDetails = trim($_POST['footer_details'] ?? '');
    $removeLogin = isset($_POST['remove_login_logo']);
    $removeDash  = isset($_POST['remove_dashboard_logo']);
    $removeLetterhead = isset($_POST['remove_letterhead']);

    if ($companyName === '') {
        $message = 'Company name is required.';
        $messageType = 'error';
        $current['inquiry_no_prefix'] = $inquiryPrefix;
        $current['inquiry_no_mode'] = $inquiryMode;
        $current['employee_code_prefix'] = $employeeCodePrefix;
        $current['employee_code_mode'] = $employeeCodeMode;
        $current['customer_code_prefix'] = $customerCodePrefix;
        $current['customer_code_mode'] = $customerCodeMode;
        $current['phone_max_length'] = $phoneMaxLength;
        $current['header_details'] = $headerDetails;
        $current['footer_details'] = $footerDetails;
    } else {
        $loginLogo = $current['login_logo'];
        $dashLogo  = $current['dashboard_logo'];
        $letterhead = $current['letterhead'];
        $oldLogin  = $loginLogo;
        $oldDash   = $dashLogo;
        $oldLetterhead = $letterhead;
        $uploadError = '';

        if ($removeLogin) {
            $loginLogo = null;
        }
        if ($removeDash) {
            $dashLogo = null;
        }
        if ($removeLetterhead) {
            $letterhead = null;
        }

        $loginLogo = handleLogoUpload('login_logo', $loginLogo, 'login_logo', $uploadError, $dashLogo ?: $oldDash);
        if ($uploadError === '') {
            $dashLogo = handleLogoUpload('dashboard_logo', $dashLogo, 'dashboard_logo', $uploadError, $loginLogo ?: $oldLogin);
        }
        if ($uploadError === '') {
            $letterhead = handleLogoUpload('letterhead', $letterhead, 'letterhead', $uploadError, null);
        }

        if ($uploadError !== '') {
            $message = $uploadError;
            $messageType = 'error';
            $current['inquiry_no_prefix'] = $inquiryPrefix;
            $current['inquiry_no_mode'] = $inquiryMode;
            $current['employee_code_prefix'] = $employeeCodePrefix;
            $current['employee_code_mode'] = $employeeCodeMode;
            $current['customer_code_prefix'] = $customerCodePrefix;
            $current['customer_code_mode'] = $customerCodeMode;
            $current['phone_max_length'] = $phoneMaxLength;
            $current['header_details'] = $headerDetails;
            $current['footer_details'] = $footerDetails;
        } else {
            foreach ([$oldLogin, $oldDash, $oldLetterhead] as $oldPath) {
                if (
                    !empty($oldPath)
                    && $oldPath !== $loginLogo
                    && $oldPath !== $dashLogo
                    && $oldPath !== $letterhead
                    && strpos($oldPath, 'assets/uploads/logo/') === 0
                ) {
                    removeUploadedLogo($oldPath);
                }
            }

            $stmt = $conn->prepare(
                "UPDATE company_settings
                 SET company_name = ?,
                     login_logo = ?,
                     dashboard_logo = ?,
                     company_logo = ?,
                     letterhead = ?,
                     inquiry_no_prefix = ?,
                     inquiry_no_mode = ?,
                     employee_code_prefix = ?,
                     employee_code_mode = ?,
                     customer_code_prefix = ?,
                     customer_code_mode = ?,
                     phone_max_length = ?,
                     header_details = ?,
                     footer_details = ?
                 WHERE id = 1"
            );
            $legacy = $dashLogo;
            $stmt->bind_param(
                'sssssssssssiss',
                $companyName,
                $loginLogo,
                $dashLogo,
                $legacy,
                $letterhead,
                $inquiryPrefix,
                $inquiryMode,
                $employeeCodePrefix,
                $employeeCodeMode,
                $customerCodePrefix,
                $customerCodeMode,
                $phoneMaxLength,
                $headerDetails,
                $footerDetails
            );
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                header('Location: company_settings.php?saved=1');
                exit;
            }

            $message = 'Failed to save settings.';
            $messageType = 'error';
            $conn = getDBConnection();
            $current['inquiry_no_prefix'] = $inquiryPrefix;
            $current['inquiry_no_mode'] = $inquiryMode;
            $current['employee_code_prefix'] = $employeeCodePrefix;
            $current['employee_code_mode'] = $employeeCodeMode;
            $current['customer_code_prefix'] = $customerCodePrefix;
            $current['customer_code_mode'] = $customerCodeMode;
            $current['phone_max_length'] = $phoneMaxLength;
            $current['header_details'] = $headerDetails;
            $current['footer_details'] = $footerDetails;
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] == '1') {
    $message = 'Company settings saved successfully.';
    $messageType = 'success';
    $res = $conn->query(
        "SELECT company_name, login_logo, dashboard_logo, company_logo, letterhead,
                inquiry_no_prefix, inquiry_no_mode, employee_code_prefix, employee_code_mode,
                customer_code_prefix, customer_code_mode,
                phone_max_length, header_details, footer_details
         FROM company_settings WHERE id = 1 LIMIT 1"
    );
    if ($res && $row = $res->fetch_assoc()) {
        $applyCompanyRow($current, $row);
    }
}


$pageTitle = 'Company Settings';

$useSidebar = true;
$sidebarMode = 'employees';
$sidebarActive = 'settings';

require_once __DIR__ . '/includes/header.php';

$defaultLogo = 'assets/images/ocean-crm-logo.png';
$previewLogin = (!empty($current['login_logo']) && file_exists(__DIR__ . '/' . $current['login_logo']))
    ? $current['login_logo'] : $defaultLogo;
$previewDash = (!empty($current['dashboard_logo']) && file_exists(__DIR__ . '/' . $current['dashboard_logo']))
    ? $current['dashboard_logo'] : $defaultLogo;
$hasLetterhead = !empty($current['letterhead']) && file_exists(__DIR__ . '/' . $current['letterhead']);
$previewLetterhead = $hasLetterhead ? $current['letterhead'] : '';
?>

<main class="dashboard-main">
    <div class="page-toolbar">
        <a href="dashboard.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="settings-layout settings-layout-wide">
        <div class="settings-card">
            <div class="settings-card-header">
                <i class="fa-solid fa-image"></i>
                <div>
                    <h2>Company Logo Setup</h2>
                    <p>Login / Dashboard logos, letterhead + document header &amp; footer for all PDF prints.</p>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fa-solid <?php echo $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="settings-form">
                <div class="form-group">
                    <label for="company_name">Company Name</label>
                    <input type="text" id="company_name" name="company_name" class="form-control"
                           value="<?php echo htmlspecialchars($current['company_name'] ?? 'Ocean CRM'); ?>" required>
                </div>

                <div class="crm-row" style="margin-bottom:8px;">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="inquiry_no_prefix">Inquiry No Prefix</label>
                            <input type="text" id="inquiry_no_prefix" name="inquiry_no_prefix" class="form-control"
                                   maxlength="20" style="text-transform:uppercase;"
                                   value="<?php echo htmlspecialchars($current['inquiry_no_prefix'] ?? 'INQ'); ?>"
                                   placeholder="INQ">
                            <small class="form-help">
                                Example (auto): <strong><?php echo htmlspecialchars(($current['inquiry_no_prefix'] ?? 'INQ') . '-' . date('Y') . '-0001'); ?></strong>
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="inquiry_no_mode">Inquiry No Mode</label>
                            <select id="inquiry_no_mode" name="inquiry_no_mode" class="form-control js-select2">
                                <?php $inqMode = (string) ($current['inquiry_no_mode'] ?? 'auto'); ?>
                                <option value="auto" <?php echo $inqMode === 'auto' ? 'selected' : ''; ?>>Auto Generate</option>
                                <option value="manual" <?php echo $inqMode === 'manual' ? 'selected' : ''; ?>>Manual</option>
                            </select>
                            <small class="form-help">
                                <strong>Auto Generate</strong> — the system creates the Inquiry No (read-only on the form).<br>
                                <strong>Manual</strong> — the user enters the Inquiry No on the add/edit form.
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="phone_max_length">Phone Max Length</label>
                            <input type="number" id="phone_max_length" name="phone_max_length" class="form-control"
                                   min="5" max="40" step="1"
                                   value="<?php echo (int) ($current['phone_max_length'] ?? 15); ?>">
                            <small class="form-help">
                                Maximum characters allowed for inquiry phone numbers (5–40).<br>
                                Allowed characters: digits and <strong>+ - ( ) . / space</strong> only.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="crm-row" style="margin-bottom:8px;">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="employee_code_prefix">Employee Code Prefix</label>
                            <input type="text" id="employee_code_prefix" name="employee_code_prefix" class="form-control"
                                   maxlength="20" style="text-transform:uppercase;"
                                   value="<?php echo htmlspecialchars($current['employee_code_prefix'] ?? 'EMP'); ?>"
                                   placeholder="EMP">
                            <small class="form-help">
                                Example (auto): <strong><?php echo htmlspecialchars(($current['employee_code_prefix'] ?? 'EMP') . '0001'); ?></strong>
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="employee_code_mode">Employee Code Mode</label>
                            <select id="employee_code_mode" name="employee_code_mode" class="form-control js-select2">
                                <?php $empMode = (string) ($current['employee_code_mode'] ?? 'auto'); ?>
                                <option value="auto" <?php echo $empMode === 'auto' ? 'selected' : ''; ?>>Auto Generate</option>
                                <option value="manual" <?php echo $empMode === 'manual' ? 'selected' : ''; ?>>Manual</option>
                            </select>
                            <small class="form-help">
                                <strong>Auto Generate</strong> — system creates Employee Code on Staff User form.<br>
                                <strong>Manual</strong> — user enters Employee Code on add/edit form.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="crm-row" style="margin-bottom:8px;">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="customer_code_prefix">Customer Code Prefix</label>
                            <input type="text" id="customer_code_prefix" name="customer_code_prefix" class="form-control"
                                   maxlength="20" style="text-transform:uppercase;"
                                   value="<?php echo htmlspecialchars($current['customer_code_prefix'] ?? 'CUST'); ?>"
                                   placeholder="CUST">
                            <small class="form-help">
                                Example (auto): <strong><?php echo htmlspecialchars(($current['customer_code_prefix'] ?? 'CUST') . '-' . date('Y') . '-0001'); ?></strong>
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="customer_code_mode">Customer Code Mode</label>
                            <select id="customer_code_mode" name="customer_code_mode" class="form-control js-select2">
                                <?php $custMode = (string) ($current['customer_code_mode'] ?? 'auto'); ?>
                                <option value="auto" <?php echo $custMode === 'auto' ? 'selected' : ''; ?>>Auto Generate</option>
                                <option value="manual" <?php echo $custMode === 'manual' ? 'selected' : ''; ?>>Manual</option>
                            </select>
                            <small class="form-help">
                                <strong>Auto Generate</strong> — system creates Customer Code on Customer form.<br>
                                <strong>Manual</strong> — user enters Customer Code on add/edit form.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="logo-split-grid">
                    <!-- LOGIN LOGO -->
                    <div class="logo-split-box">
                        <div class="logo-split-title">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            <div>
                                <strong>Login Page Logo</strong>
                                <span>Shown on login / sign-in screen</span>
                            </div>
                        </div>

                        <div class="logo-mini-preview">
                            <img src="<?php echo htmlspecialchars($previewLogin); ?>?v=<?php echo time(); ?>" alt="Login Logo">
                        </div>

                        <div class="form-group">
                            <label for="login_logo">Upload Login Logo</label>
                            <input type="file" id="login_logo" name="login_logo" class="form-control"
                                   accept=".jpg,.jpeg,.png,.gif,.webp,.svg,image/*">
                            <small class="form-help">JPG, PNG, GIF, WEBP, SVG — Max 2 MB</small>
                        </div>

                        <div class="form-group checkbox-group">
                            <label>
                                <input type="checkbox" name="remove_login_logo" value="1">
                                Remove login logo (use default)
                            </label>
                        </div>
                    </div>

                    <!-- DASHBOARD LOGO -->
                    <div class="logo-split-box">
                        <div class="logo-split-title">
                            <i class="fa-solid fa-gauge-high"></i>
                            <div>
                                <strong>Dashboard Logo</strong>
                                <span>Shown in top header after login</span>
                            </div>
                        </div>

                        <div class="logo-mini-preview">
                            <img src="<?php echo htmlspecialchars($previewDash); ?>?v=<?php echo time(); ?>" alt="Dashboard Logo">
                        </div>

                        <div class="form-group">
                            <label for="dashboard_logo">Upload Dashboard Logo</label>
                            <input type="file" id="dashboard_logo" name="dashboard_logo" class="form-control"
                                   accept=".jpg,.jpeg,.png,.gif,.webp,.svg,image/*">
                            <small class="form-help">JPG, PNG, GIF, WEBP, SVG — Max 2 MB</small>
                        </div>

                        <div class="form-group checkbox-group">
                            <label>
                                <input type="checkbox" name="remove_dashboard_logo" value="1">
                                Remove dashboard logo (use default)
                            </label>
                        </div>
                    </div>
                </div>

                <!-- LETTERHEAD -->
                <div class="logo-split-box" style="margin-top:16px;">
                    <div class="logo-split-title">
                        <i class="fa-solid fa-file-image"></i>
                        <div>
                            <strong>Letterhead</strong>
                            <span>Used on letters / PDF print documents</span>
                        </div>
                    </div>

                    <div class="logo-mini-preview logo-mini-preview--letterhead">
                        <?php if ($hasLetterhead): ?>
                            <img src="<?php echo htmlspecialchars($previewLetterhead); ?>?v=<?php echo time(); ?>" alt="Letterhead">
                        <?php else: ?>
                            <div class="doc-preview-text muted" style="padding:18px;text-align:center;">No letterhead uploaded</div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="letterhead">Upload Letterhead</label>
                        <input type="file" id="letterhead" name="letterhead" class="form-control"
                               accept=".jpg,.jpeg,.png,.gif,.webp,.svg,image/*">
                        <small class="form-help">JPG, PNG, GIF, WEBP, SVG — Max 2 MB</small>
                    </div>

                    <?php if ($hasLetterhead): ?>
                    <div class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="remove_letterhead" value="1">
                            Remove letterhead
                        </label>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="doc-brand-block">
                    <div class="logo-split-title" style="margin-bottom:14px;">
                        <i class="fa-solid fa-file-lines"></i>
                        <div>
                            <strong>Document Header &amp; Footer</strong>
                            <span>Used on Offer Letter, Application PDF and other print documents</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="header_details">Header Details</label>
                        <textarea id="header_details" name="header_details" class="form-control" rows="5"
                                  placeholder="e.g.&#10;Plot / Address line&#10;City, State, PIN&#10;Phone · Email · GSTIN"><?php echo htmlspecialchars($current['header_details'] ?? ''); ?></textarea>
                        <small class="form-help">Appears under company name + logo at the top of every document PDF.</small>
                    </div>

                    <div class="form-group">
                        <label for="footer_details">Footer Details</label>
                        <textarea id="footer_details" name="footer_details" class="form-control" rows="4"
                                  placeholder="e.g.&#10;Registered Office: …&#10;CIN / GST / Website"><?php echo htmlspecialchars($current['footer_details'] ?? ''); ?></textarea>
                        <small class="form-help">Appears at the bottom of every document PDF.</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Save Settings
                    </button>
                    <a href="dashboard.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <div class="settings-card preview-card">
            <h3>Quick Preview</h3>

            <div class="dual-preview">
                <div>
                    <p class="preview-label">Login Logo</p>
                    <div class="logo-preview-box">
                        <img src="<?php echo htmlspecialchars($previewLogin); ?>?v=<?php echo time(); ?>"
                             alt="Login Logo" class="logo-preview-img">
                    </div>
                </div>
                <div>
                    <p class="preview-label">Dashboard Logo</p>
                    <div class="logo-preview-box">
                        <img src="<?php echo htmlspecialchars($previewDash); ?>?v=<?php echo time(); ?>"
                             alt="Dashboard Logo" class="logo-preview-img">
                    </div>
                </div>
            </div>

            <p class="preview-label" style="margin-top:14px;">Letterhead</p>
            <div class="logo-preview-box logo-preview-box--letterhead">
                <?php if ($hasLetterhead): ?>
                    <img src="<?php echo htmlspecialchars($previewLetterhead); ?>?v=<?php echo time(); ?>"
                         alt="Letterhead" class="logo-preview-img">
                <?php else: ?>
                    <div class="doc-preview-text muted" style="padding:20px;text-align:center;">Not uploaded</div>
                <?php endif; ?>
            </div>

            <p class="preview-name"><?php echo htmlspecialchars($current['company_name'] ?? 'Ocean CRM'); ?></p>

            <div class="doc-preview-sample">
                <p class="preview-label">Document header</p>
                <div class="doc-preview-box">
                    <strong><?php echo htmlspecialchars($current['company_name'] ?? 'Ocean CRM'); ?></strong>
                    <?php if (trim((string) ($current['header_details'] ?? '')) !== ''): ?>
                        <div class="doc-preview-text"><?php echo nl2br(htmlspecialchars($current['header_details'])); ?></div>
                    <?php else: ?>
                        <div class="doc-preview-text muted">Header details not set yet.</div>
                    <?php endif; ?>
                </div>
                <p class="preview-label" style="margin-top:12px;">Document footer</p>
                <div class="doc-preview-box">
                    <?php if (trim((string) ($current['footer_details'] ?? '')) !== ''): ?>
                        <div class="doc-preview-text"><?php echo nl2br(htmlspecialchars($current['footer_details'])); ?></div>
                    <?php else: ?>
                        <div class="doc-preview-text muted">Footer details not set yet.</div>
                    <?php endif; ?>
                </div>
            </div>

            <p class="form-help">Logo watermark + letterhead + this header/footer apply on PDF print pages.</p>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
