<?php
/**
 * Products Hub — catalog masters (separate from general Masters)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/masters_config.php';

requireAccess('masters', 'view');
ensureMasterTables();
$masters = array_filter(getMastersConfigByGroup('products'), static function ($m) {
    return empty($m['hide_in_sidebar']);
});

$useSidebar = true;
$sidebarActive = 'products_hub';
$pageTitle = 'Products';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="dashboard-title-block">
        <h1>PRODUCTS</h1>
        <p>PRODUCT CATALOG</p>
    </div>

    <section class="module-section">
        <div class="section-heading">
            <i class="fa-solid fa-cubes"></i>
            <span>PRODUCT MASTERS</span>
        </div>
        <div class="module-grid masters-hub-grid">
            <?php foreach ($masters as $m): ?>
                <a href="<?php echo app_url('masters/' . $m['folder'] . '/index.php'); ?>" class="module-card master-hub-card">
                    <div class="module-icon" style="background-color: <?php echo htmlspecialchars($m['color']); ?>;">
                        <i class="fa-solid <?php echo htmlspecialchars($m['icon']); ?>"></i>
                    </div>
                    <div class="module-label"><?php echo htmlspecialchars($m['title']); ?></div>
                    <div class="module-meta">Add · Edit · Delete</div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
