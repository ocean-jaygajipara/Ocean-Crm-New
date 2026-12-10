<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';

requireLogin();
requireAccess('dispatch', 'view');
ensureDispatchTables();

$id = (int) ($_GET['id'] ?? 0);
$row = getDispatchRow($id);
if (!$row) {
    header('Location: ' . app_url('dispatch/index.php'));
    exit;
}
$items = getDispatchItems($id);
$so = getSalesOrderRow((int) ($row['sales_order_id'] ?? 0));
$wh = getMasterRow('warehouses', (int) ($row['warehouse_id'] ?? 0));

$pageTitle = 'View Dispatch';
$useSidebar = true;
$sidebarActive = 'dispatch';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('dispatch/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dispatch
        </a>
        <?php if (canAccess('dispatch', 'edit') && dbIsStatusActive($row['status'] ?? 0)): ?>
        <a href="<?php echo app_url('dispatch/edit.php?id=' . $id); ?>" class="btn-primary">
            <i class="fa-solid fa-pen"></i> Edit
        </a>
        <?php endif; ?>
    </div>

    <div class="form-page-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0284c7;"><i class="fa-solid fa-truck-fast"></i></div>
                <div>
                    <h1><?php echo htmlspecialchars((string) $row['dispatch_no']); ?></h1>
                    <p><?php echo htmlspecialchars(formatDateDisplay($row['dispatch_date'] ?? '')); ?>
                        · <?php echo salesStatusBadgeHtml((int) ($row['sales_status_id'] ?? 0), 'dispatch'); ?></p>
                </div>
            </div>
        </div>

        <div class="form-grid form-grid-3" style="margin-bottom:18px;">
            <div><strong>Sales Order:</strong>
                <?php if ($so): ?>
                <a href="<?php echo app_url('sales_order/view.php?id=' . (int) $so['id']); ?>"><?php echo htmlspecialchars((string) $so['sales_order_no']); ?></a>
                <?php else: ?>—<?php endif; ?>
            </div>
            <div><strong>Warehouse:</strong> <?php echo htmlspecialchars((string) ($wh['name'] ?? '—')); ?></div>
            <div><strong>Expected:</strong> <?php echo htmlspecialchars(formatDateDisplay($row['expected_dispatch_date'] ?? '') ?: '—'); ?></div>
            <div><strong>Customer:</strong> <?php echo htmlspecialchars((string) ($row['customer_name'] ?? '—')); ?></div>
            <div><strong>Phone:</strong> <?php echo htmlspecialchars((string) ($row['phone'] ?? '—') ?: '—'); ?></div>
            <div><strong>Transport By:</strong> <?php echo htmlspecialchars((string) ($row['transport_by'] ?? '—') ?: '—'); ?></div>
            <div class="span-2"><strong>Transporter:</strong> <?php echo htmlspecialchars((string) ($row['transporter_detail'] ?? '—') ?: '—'); ?></div>
            <div class="full"><strong>Address:</strong> <?php echo htmlspecialchars((string) ($row['address'] ?? '—') ?: '—'); ?></div>
        </div>

        <div class="table-wrap">
            <table class="data-table" style="width:100%">
                <thead>
                    <tr><th>Product</th><th>Unit</th><th>Qty</th><th>Rate</th><th>Amount</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) ($it['product_name'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($it['unit'] ?? '—') ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float) ($it['qty'] ?? 0), 2)); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float) ($it['rate'] ?? 0), 2)); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float) ($it['amount'] ?? 0), 2)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (trim(strip_tags((string) ($row['remarks'] ?? ''))) !== ''): ?>
        <div style="margin-top:16px;">
            <strong>Remarks</strong>
            <div><?php echo $row['remarks']; ?></div>
        </div>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
