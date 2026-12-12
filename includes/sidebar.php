<?php
/**
 * CRM Sidebar — Dashboard / Users / Roles / Company Settings
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';
if (!function_exists('canAccess')) {
    require_once __DIR__ . '/permission_helper.php';
}

$sidebarActive = $sidebarActive ?? '';

if (!function_exists('getDashboardLogo')) {
    require_once __DIR__ . '/settings.php';
}
$sidebarLogoPath = function_exists('getLoginLogo') ? getLoginLogo() : getDashboardLogo();
if (function_exists('getDashboardLogo')) {
    $dashLogo = getDashboardLogo();
    if (function_exists('isCustomLogo') && isCustomLogo($sidebarLogoPath) === false && isCustomLogo($dashLogo)) {
        $sidebarLogoPath = $dashLogo;
    }
}
$sidebarLogoSrc = $sidebarLogoPath;
if ($sidebarLogoSrc && strpos($sidebarLogoSrc, 'http') !== 0 && strpos($sidebarLogoSrc, '/') !== 0) {
    $sidebarLogoSrc = app_url($sidebarLogoSrc);
}
$sidebarLogoFile = '';
if (!empty($sidebarLogoPath) && strpos((string) $sidebarLogoPath, 'http') !== 0) {
    $sidebarLogoFile = __DIR__ . '/../' . ltrim((string) $sidebarLogoPath, '/');
}
$sidebarLogoVer = (is_file($sidebarLogoFile) ? (int) @filemtime($sidebarLogoFile) : time());
if ($sidebarLogoSrc !== '') {
    $sidebarLogoSrc .= (strpos($sidebarLogoSrc, '?') === false ? '?' : '&') . 'v=' . $sidebarLogoVer;
}
$sidebarCompanyName = function_exists('getCompanyName') ? getCompanyName() : 'Ocean CRM';
$miniLogoPath = function_exists('getSidebarMiniLogo') ? getSidebarMiniLogo() : $sidebarLogoPath;
$miniLogoSrc = $miniLogoPath;
if ($miniLogoSrc && strpos($miniLogoSrc, 'http') !== 0 && strpos($miniLogoSrc, '/') !== 0) {
    $miniLogoSrc = app_url($miniLogoSrc);
}
$miniLogoFile = (!empty($miniLogoPath) && strpos((string) $miniLogoPath, 'http') !== 0)
    ? __DIR__ . '/../' . ltrim((string) $miniLogoPath, '/')
    : '';
$miniLogoVer = (is_file($miniLogoFile) ? (int) @filemtime($miniLogoFile) : time());
if ($miniLogoSrc !== '') {
    $miniLogoSrc .= (strpos($miniLogoSrc, '?') === false ? '?' : '&') . 'v=' . $miniLogoVer;
}
?>

<aside class="app-sidebar app-sidebar--styled" id="appSidebar" aria-label="Sidebar navigation">
    <div class="sidebar-top">
        <a href="<?php echo app_url('dashboard.php'); ?>" class="sidebar-logo-link" title="<?php echo htmlspecialchars($sidebarCompanyName); ?>">
            <img src="<?php echo htmlspecialchars($sidebarLogoSrc); ?>"
                 alt="<?php echo htmlspecialchars($sidebarCompanyName); ?>"
                 class="sidebar-logo-img"
                 onerror="this.src='<?php echo app_url('assets/images/ocean-crm-logo.png'); ?>?v=<?php echo time(); ?>'">
        </a>
        <a href="<?php echo app_url('dashboard.php'); ?>" class="sidebar-mini-logo-link" title="<?php echo htmlspecialchars($sidebarCompanyName); ?>">
            <img src="<?php echo htmlspecialchars($miniLogoSrc); ?>"
                 alt="<?php echo htmlspecialchars($sidebarCompanyName); ?>"
                 class="sidebar-mini-logo-img"
                 onerror="this.src='<?php echo app_url('assets/images/ocean-crm-logo.png'); ?>?v=<?php echo time(); ?>'">
        </a>
        <button type="button" class="sidebar-toggle" id="sidebarToggle" title="Hide / Show sidebar" aria-label="Toggle sidebar">
            <i class="fa-solid fa-angles-left"></i>
        </button>
    </div>

    <div class="sidebar-search-wrap">
        <label class="sidebar-search" for="sidebarMenuSearch">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search"
                   id="sidebarMenuSearch"
                   class="sidebar-search-input"
                   placeholder="Search menu…"
                   autocomplete="off"
                   spellcheck="false">
            <button type="button" class="sidebar-search-clear" id="sidebarMenuSearchClear" title="Clear" aria-label="Clear search" hidden>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </label>
        <div class="sidebar-search-empty" id="sidebarSearchEmpty" hidden>No menu items found</div>
    </div>

    <div class="sidebar-scroll" id="sidebarScroll">
        <div class="sidebar-section">
            <nav class="sidebar-nav">
                <a href="<?php echo app_url('dashboard.php'); ?>"
                   class="sidebar-link <?php echo $sidebarActive === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-gauge-high"></i><span>Dashboard</span>
                </a>
            </nav>
        </div>

        <?php
        $showMarketing = isAdmin() || canAccess('inquiry', 'view');
        $showCustomers = isAdmin() || canAccess('customers', 'view');
        $showSalesMgmt = isAdmin() || canAccess('quotation', 'view') || canAccess('sales_order', 'view') || canAccess('dispatch', 'view');
        $showInventory = isAdmin() || canAccess('inventory', 'view');
        $showProducts = isAdmin() || canAccess('masters', 'view');

        if (!function_exists('getMastersConfigByGroup')) {
            require_once __DIR__ . '/masters_config.php';
        }
        $sidebarProductMasters = $showProducts ? getMastersConfigByGroup('products') : [];
        $sidebarMasters = (isAdmin() || canAccess('masters', 'view')) ? getMastersConfigByGroup('general') : [];

        $openMarketing = in_array($sidebarActive, ['inquiry', 'followups', 'inquiry_statuses', 'follow_up_statuses', 'follow_up_reasons', 'inquiry_sources'], true);
        $openCustomers = in_array($sidebarActive, ['customers', 'customer_types'], true);
        $openSalesMgmt = in_array($sidebarActive, ['quotation', 'sales_order', 'dispatch', 'sales_statuses'], true);
        $openProducts  = in_array($sidebarActive, ['products_hub', 'product_categories', 'product_subcategories', 'product_tax', 'units', 'products'], true);
        $openInventory = in_array($sidebarActive, ['product_stock', 'product_stock_history'], true);
        $openMasters   = in_array($sidebarActive, ['hub', 'departments', 'designations', 'countries', 'states', 'cities', 'areas', 'terms_conditions', 'transport_by', 'transporter_details', 'warehouses'], true);
        $openIntegrations = (strpos((string) $sidebarActive, 'integrations_') === 0);
        $openTeamPerson = in_array($sidebarActive, ['staff_users', 'team_attendance', 'expense_categories', 'expense_subcategories', 'expenses', 'leave_types', 'leave_applications'], true);
        $openAdmin = in_array($sidebarActive, ['roles', 'settings', 'dbsync'], true);
        ?>

        <?php if ($showMarketing): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openMarketing ? 'is-open' : ''; ?>" data-accordion="marketing" data-default-open="<?php echo $openMarketing ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openMarketing ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-bullhorn"></i><span>Marketing</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('inquiry/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'inquiry' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-clipboard-question"></i><span>Inquiry</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('inquiry/followups.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'followups' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-clock-rotate-left"></i><span>Follow-Ups</span>
                        </a>
                    </li>
                    <?php if (isAdmin() || canAccess('masters', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('masters/inquiry_statuses/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'inquiry_statuses' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-tags"></i><span>Inquiry Status</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('masters/follow_up_statuses/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'follow_up_statuses' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-clock-rotate-left"></i><span>Follow Up Status</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('masters/follow_up_reasons/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'follow_up_reasons' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-comment-dots"></i><span>Follow Up Reason</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('masters/inquiry_sources/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'inquiry_sources' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-bullhorn"></i><span>Source of Inquiry</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showCustomers): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openCustomers ? 'is-open' : ''; ?>" data-accordion="customers" data-default-open="<?php echo $openCustomers ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openCustomers ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-users"></i><span>Customers</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('customers/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'customers' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-users"></i><span>Customers</span>
                        </a>
                    </li>
                    <?php if (isAdmin() || canAccess('masters', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('masters/customer_types/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'customer_types' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-tag"></i><span>Customer Type</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showSalesMgmt): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openSalesMgmt ? 'is-open' : ''; ?>" data-accordion="sales_mgmt" data-default-open="<?php echo $openSalesMgmt ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openSalesMgmt ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-file-invoice-dollar"></i><span>Sales Management</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('quotation/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'quotation' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-file-invoice-dollar"></i><span>Quotation</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('sales_order/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'sales_order' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-file-lines"></i><span>Sales Order</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('dispatch/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'dispatch' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-truck-fast"></i><span>Dispatch</span>
                        </a>
                    </li>
                    <?php if (isAdmin() || canAccess('masters', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('masters/sales_statuses/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'sales_statuses' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-chart-line"></i><span>Sales Status</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showProducts): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openProducts ? 'is-open' : ''; ?>" data-accordion="products" data-default-open="<?php echo $openProducts ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openProducts ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-cube"></i><span>Products</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <?php foreach ($sidebarProductMasters as $sm): if (!empty($sm['hide_in_sidebar'])) { continue; } ?>
                    <li>
                        <a href="<?php echo app_url('masters/' . $sm['folder'] . '/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === $sm['key'] ? 'active' : ''; ?>">
                            <i class="fa-solid <?php echo htmlspecialchars($sm['icon']); ?>"></i>
                            <span><?php echo htmlspecialchars($sm['singular']); ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showInventory): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openInventory ? 'is-open' : ''; ?>" data-accordion="inventory" data-default-open="<?php echo $openInventory ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openInventory ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('inventory/product_stock/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'product_stock' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-boxes-stacked"></i><span>Product Stock</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('inventory/product_stock_history/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'product_stock_history' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-clock-rotate-left"></i><span>Product Stock History</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isAdmin() || canAccess('masters', 'view')): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openMasters ? 'is-open' : ''; ?>" data-accordion="masters" data-default-open="<?php echo $openMasters ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openMasters ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-database"></i><span>Masters</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu sidebar-submenu-scroll">
                    <li>
                        <a href="<?php echo app_url('masters/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'hub' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-table-cells-large"></i><span>All Masters</span>
                        </a>
                    </li>
                    <?php foreach ($sidebarMasters as $sm): if (!empty($sm['hide_in_sidebar'])) { continue; } ?>
                    <li>
                        <a href="<?php echo app_url('masters/' . $sm['folder'] . '/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === $sm['key'] ? 'active' : ''; ?>">
                            <i class="fa-solid <?php echo htmlspecialchars($sm['icon']); ?>"></i>
                            <span><?php echo htmlspecialchars($sm['singular']); ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isAdmin() || canAccess('integrations', 'view')): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openIntegrations ? 'is-open' : ''; ?>" data-accordion="integrations" data-default-open="<?php echo $openIntegrations ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openIntegrations ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-plug"></i><span>Integrations</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('integrations/settings.php?platform=indiamart'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'integrations_indiamart' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-industry"></i><span>IndiaMart</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('integrations/settings.php?platform=tradeindia'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'integrations_tradeindia' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-globe"></i><span>TradeIndia</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('integrations/settings.php?platform=facebook'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'integrations_facebook' ? 'active' : ''; ?>">
                            <i class="fa-brands fa-facebook-f"></i><span>Facebook</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isAdmin() || canAccess('users', 'view') || canAccess('inquiry', 'view')): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openTeamPerson ? 'is-open' : ''; ?>" data-accordion="team_person" data-default-open="<?php echo $openTeamPerson ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openTeamPerson ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-users-gear"></i><span>Team Person</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <?php if (isAdmin() || canAccess('users', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('team_person/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'staff_users' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-users-gear"></i><span>Team Person</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?php echo app_url('attendance/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'team_attendance' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-check"></i><span>Team Attendance</span>
                        </a>
                    </li>
                    <?php if (isAdmin() || canAccess('masters', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('masters/expense_categories/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'expense_categories' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-wallet"></i><span>Expense Category</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('masters/expense_subcategories/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'expense_subcategories' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-sitemap"></i><span>Expense Sub Category</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?php echo app_url('expense/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'expenses' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-receipt"></i><span>Expense</span>
                        </a>
                    </li>
                    <?php if (isAdmin() || canAccess('masters', 'view')): ?>
                    <li>
                        <a href="<?php echo app_url('masters/leave_types/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'leave_types' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-minus"></i><span>Leave Type</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?php echo app_url('leave/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'leave_applications' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calendar-check"></i><span>Leave Application</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isAdmin()): ?>
        <div class="sidebar-section">
            <div class="sidebar-accordion <?php echo $openAdmin ? 'is-open' : ''; ?>" data-accordion="administration" data-default-open="<?php echo $openAdmin ? '1' : '0'; ?>">
                <button type="button" class="sidebar-acc-btn" aria-expanded="<?php echo $openAdmin ? 'true' : 'false'; ?>">
                    <span class="sidebar-acc-left"><i class="fa-solid fa-sliders"></i><span>Administration</span></span>
                    <i class="fa-solid fa-chevron-down sidebar-acc-caret"></i>
                </button>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="<?php echo app_url('roles/index.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'roles' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-shield"></i><span>Roles &amp; Access</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('company_settings.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'settings' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-building"></i><span>Company Settings</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo app_url('dbsync.php'); ?>"
                           class="sidebar-link sidebar-sublink <?php echo $sidebarActive === 'dbsync' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-database"></i><span>DB Sync</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</aside>
<button type="button" class="sidebar-fab" id="sidebarFab" title="Open menu" aria-label="Open sidebar menu">
    <i class="fa-solid fa-bars"></i>
</button>
