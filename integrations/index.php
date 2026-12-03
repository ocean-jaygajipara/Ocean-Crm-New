<?php
/**
 * Third Party Integrations hub — IndiaMart / TradeIndia / Facebook
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dbsync.php';
require_once __DIR__ . '/../includes/third_party_helper.php';

requireLogin();
if (!isAdmin() && !canAccess('integrations', 'view')) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

$conn = getDBConnection();
syncDatabase($conn, false);

$catalog = thirdPartyCatalog();
thirdPartyEnsureCronToken($conn);

$pageTitle = 'Third Party Integrations';
$useSidebar = true;
$sidebarMode = 'workspace';
$sidebarActive = 'integrations';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0f766e;">
                    <i class="fa-solid fa-plug"></i>
                </div>
                <div>
                    <h1>Third Party Integrations</h1>
                    <p>Connect IndiaMart, TradeIndia and Facebook — leads become inquiries with source tag</p>
                </div>
            </div>
        </div>

        <div class="tp-grid">
            <?php foreach ($catalog as $key => $meta):
                $row = thirdPartyGetSettings($key, $conn);
                $on = !empty($row['is_enabled']);
                $auto = !empty($row['auto_import']);
                $last = trim((string) ($row['last_imported_at'] ?? ''));
                ?>
                <a class="tp-card" href="<?php echo app_url('integrations/settings.php?platform=' . urlencode($key)); ?>">
                    <div class="tp-card-icon" style="background:<?php echo htmlspecialchars($meta['color']); ?>;">
                        <i class="fa-solid <?php echo htmlspecialchars($meta['icon']); ?>"></i>
                    </div>
                    <div class="tp-card-body">
                        <h3><?php echo htmlspecialchars($meta['label']); ?></h3>
                        <p><?php echo htmlspecialchars($meta['blurb']); ?></p>
                        <div class="tp-meta">
                            <?php if (!empty($meta['coming_soon'])): ?>
                                <span class="tp-badge is-soon">Coming Soon</span>
                            <?php else: ?>
                                <span class="tp-badge <?php echo $on ? 'is-on' : 'is-off'; ?>">
                                    <?php echo $on ? 'Enabled' : 'Disabled'; ?>
                                </span>
                                <span class="tp-badge <?php echo $auto ? 'is-on' : 'is-off'; ?>">
                                    Auto <?php echo $auto ? 'ON' : 'OFF'; ?>
                                </span>
                                <span class="tp-mode"><?php echo strtoupper($meta['mode']); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($meta['coming_soon'])): ?>
                        <div class="tp-last">
                            Last sync: <?php echo $last !== '' ? htmlspecialchars($last) : 'Never'; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <i class="fa-solid fa-chevron-right tp-arrow"></i>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<style>
.tp-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.tp-card {
    display: flex;
    gap: 14px;
    align-items: flex-start;
    padding: 16px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    text-decoration: none;
    color: inherit;
    background: #fff;
    transition: border-color .15s ease, transform .15s ease;
}
.tp-card:hover {
    border-color: #fdba74;
    transform: translateY(-1px);
}
.tp-card-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    flex-shrink: 0;
}
.tp-card-body h3 {
    margin: 0 0 4px;
    font-size: 16px;
}
.tp-card-body p {
    margin: 0 0 10px;
    color: #64748b;
    font-size: 13px;
    line-height: 1.45;
}
.tp-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 8px;
}
.tp-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
}
.tp-badge.is-on { background: #ecfdf5; color: #047857; }
.tp-badge.is-off { background: #f1f5f9; color: #64748b; }
.tp-badge.is-soon { background: #eff6ff; color: #1d4ed8; }
.tp-mode {
    font-size: 11px;
    font-weight: 700;
    color: #334155;
    padding: 3px 8px;
    border-radius: 999px;
    background: #fff7ed;
}
.tp-last { font-size: 12px; color: #94a3b8; }
.tp-arrow { margin-left: auto; color: #cbd5e1; margin-top: 12px; }
@media (max-width: 980px) {
    .tp-grid { grid-template-columns: 1fr; }
}
</style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
