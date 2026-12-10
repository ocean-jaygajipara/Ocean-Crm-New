<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/sales_order_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
ensureSalesOrderTables();
ensureMasterTables();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}
requireAccess('sales_order', 'view');

$row = getSalesOrderRow($id);
if (!$row || !canAccessSalesOrderRecord($row)) {
    header('Location: ' . app_url('sales_order/index.php'));
    exit;
}

$isActive = dbIsStatusActive($row['status'] ?? 0);
$canEdit = $isActive && canAccess('sales_order', 'edit');
$items = getSalesOrderItems($id);
$inqNo = '';
$inqId = (int) ($row['inquiry_id'] ?? 0);
if ($inqId > 0 && function_exists('getInquiryRow')) {
    $inq = getInquiryRow($inqId);
    $inqNo = $inq ? (string) ($inq['inquiry_no'] ?? '') : '';
}
$quoId = (int) ($row['quotation_id'] ?? 0);
$quoNo = '';
if ($quoId > 0) {
    if (!function_exists('getQuotationRow')) {
        require_once __DIR__ . '/../includes/quotation_helper.php';
    }
    $quo = getQuotationRow($quoId);
    $quoNo = $quo ? (string) ($quo['quotation_no'] ?? '') : '';
}

function soViewVal($v)
{
    $v = trim((string) $v);
    return $v !== '' ? $v : '—';
}

function soViewDate($d)
{
    $d = trim((string) $d);
    if ($d === '' || !strtotime($d)) {
        return '—';
    }
    return date('d-m-Y', strtotime($d));
}

$pageTitle = 'View Sales Order';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5-content.css',
];
$useSidebar = true;
$sidebarActive = 'sales_order';
require_once __DIR__ . '/../includes/header.php';
?>
<style>
.so-html-content { line-height: 1.5; }
.so-html-content p { margin: 0 0 .6em; }
.so-html-content ul, .so-html-content ol { margin: 0 0 .6em 1.2em; padding: 0; }
.so-html-content table { border-collapse: collapse; width: 100%; margin-bottom: .6em; }
.so-html-content td, .so-html-content th { border: 1px solid #e2e8f0; padding: 6px 8px; }
</style>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('sales_order/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Sales Order
        </a>
        <div class="toolbar-actions">
            <?php if ($inqId > 0): ?>
            <a href="<?php echo app_url('inquiry/view.php?id=' . $inqId); ?>" class="btn-secondary">
                <i class="fa-solid fa-clipboard-question"></i> View Inquiry
            </a>
            <?php endif; ?>
            <?php if ($quoId > 0): ?>
            <a href="<?php echo app_url('quotation/view.php?id=' . $quoId); ?>" class="btn-secondary">
                <i class="fa-solid fa-file-invoice"></i> View Quotation
            </a>
            <?php endif; ?>
            <a href="<?php echo app_url('sales_order/print.php?id=' . $id); ?>" class="btn-secondary" target="_blank">
                <i class="fa-solid fa-print"></i> Print
            </a>
            <?php if ($canEdit): ?>
            <a href="<?php echo app_url('sales_order/edit.php?id=' . $id); ?>" class="btn-primary">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <div>
                <h1>View Sales Order</h1>
                <p><?php echo htmlspecialchars((string) ($row['sales_order_no'] ?? '')); ?></p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad">
        <?php if (!$isActive): ?>
            <div class="crm-view-banner is-deleted">This sales order is deleted.</div>
        <?php endif; ?>
        <?php if ($quoId > 0): ?>
            <div class="crm-view-banner" style="margin-bottom:14px;">
                Created from Quotation
                <a class="crm-link" href="<?php echo app_url('quotation/view.php?id=' . $quoId); ?>">
                    <strong><?php echo htmlspecialchars($quoNo !== '' ? $quoNo : ('#' . $quoId)); ?></strong>
                </a>.
                Quotation items remain as original history.
            </div>
        <?php endif; ?>
        <?php
        $qPhone = trim((string) ($row['phone'] ?? ''));
        $qWhatsapp = trim((string) ($row['whatsapp'] ?? ''));
        $qEmail = trim((string) ($row['email'] ?? ''));
        $qGstin = trim((string) ($row['gstin'] ?? ''));
        $qCompany = trim((string) ($row['company_name'] ?? ''));
        $qBilling = trim((string) ($row['billing_address'] ?? ''));
        $qShipping = trim((string) ($row['shipping_address'] ?? ''));
        $qTransportBy = trim((string) ($row['transport_by'] ?? ''));
        $qTransporterDetail = trim((string) ($row['transporter_detail'] ?? ''));
        $termsHtml = function_exists('sanitizeQuotationHtml')
            ? sanitizeQuotationHtml($row['terms_conditions'] ?? '')
            : trim((string) ($row['terms_conditions'] ?? ''));
        $remarksHtml = function_exists('sanitizeQuotationHtml')
            ? sanitizeQuotationHtml($row['remarks'] ?? '')
            : trim((string) ($row['remarks'] ?? ''));
        ?>
        <div class="crm-view-grid">
            <div class="crm-view-item">
                <span class="crm-view-label">Sales Order No</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(soViewVal($row['sales_order_no'] ?? '')); ?></span>
            </div>
            <div class="crm-view-item">
                <span class="crm-view-label">Date</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(soViewDate($row['sales_order_date'] ?? '')); ?></span>
            </div>
            <?php if ($inqId > 0 && $inqNo !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Inquiry</span>
                <span class="crm-view-value">
                    <a class="crm-link" href="<?php echo app_url('inquiry/view.php?id=' . $inqId); ?>"><?php echo htmlspecialchars($inqNo); ?></a>
                </span>
            </div>
            <?php endif; ?>
            <?php if ($quoId > 0): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Quotation</span>
                <span class="crm-view-value">
                    <a class="crm-link" href="<?php echo app_url('quotation/view.php?id=' . $quoId); ?>"><?php echo htmlspecialchars($quoNo !== '' ? $quoNo : ('#' . $quoId)); ?></a>
                </span>
            </div>
            <?php endif; ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Customer</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(soViewVal($row['customer_name'] ?? '')); ?></span>
            </div>
            <?php if ($qCompany !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Company</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qCompany); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qGstin !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">GSTIN</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qGstin); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qPhone !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Phone</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qPhone); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qWhatsapp !== '' && $qWhatsapp !== $qPhone): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">WhatsApp</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qWhatsapp); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qEmail !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Email</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qEmail); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qBilling !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Billing Address</span>
                <span class="crm-view-value"><?php echo nl2br(htmlspecialchars($qBilling)); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qShipping !== '' && $qShipping !== $qBilling): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Shipping Address</span>
                <span class="crm-view-value"><?php echo nl2br(htmlspecialchars($qShipping)); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qTransportBy !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Transport By</span>
                <span class="crm-view-value"><?php echo htmlspecialchars($qTransportBy); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($qTransporterDetail !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Transporter Detail</span>
                <span class="crm-view-value"><?php echo nl2br(htmlspecialchars($qTransporterDetail)); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($remarksHtml !== ''): ?>
            <div class="crm-view-item crm-view-item-wide">
                <span class="crm-view-label">Remarks</span>
                <div class="crm-view-value ck-content so-html-content"><?php echo $remarksHtml; ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="data-card data-card-pad" style="margin-top:16px;">
        <h2 class="crm-view-section-title"><i class="fa-solid fa-boxes-stacked"></i> Items</h2>
        <?php if ($items === []): ?>
            <p class="crm-view-empty">No items.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sr.</th>
                            <th>Product</th>
                            <th>HSN</th>
                            <th>Unit</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>GST %</th>
                            <th>Tax Amt</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i => $it): ?>
                        <tr>
                            <td class="text-center"><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars(soViewVal($it['product_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(soViewVal($it['hsn'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(soViewVal($it['unit'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(number_format((float) ($it['qty'] ?? 0), 2)); ?></td>
                            <td><?php echo htmlspecialchars(number_format((float) ($it['rate'] ?? 0), 2)); ?></td>
                            <td><?php echo htmlspecialchars(number_format((float) ($it['gst_rate'] ?? 0), 2)); ?></td>
                            <td><?php echo htmlspecialchars(number_format((float) ($it['tax_amount'] ?? 0), 2)); ?></td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) ($it['amount'] ?? 0), 2)); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="8" style="text-align:right;font-weight:700;">Subtotal</td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) ($row['subtotal'] ?? 0), 2)); ?></strong></td>
                        </tr>
                        <tr>
                            <td colspan="8" style="text-align:right;font-weight:700;">Tax Total</td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) ($row['tax_total'] ?? 0), 2)); ?></strong></td>
                        </tr>
                        <?php if ((float) ($row['transport_charges'] ?? 0) > 0): ?>
                        <tr>
                            <td colspan="8" style="text-align:right;font-weight:700;">Transport Charges</td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) $row['transport_charges'], 2)); ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ((float) ($row['freight_charges'] ?? 0) > 0): ?>
                        <tr>
                            <td colspan="8" style="text-align:right;font-weight:700;">Freight Charges</td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) $row['freight_charges'], 2)); ?></strong></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="8" style="text-align:right;font-weight:700;">Grand Total</td>
                            <td><strong><?php echo htmlspecialchars(number_format((float) ($row['grand_total'] ?? 0), 2)); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
$extraJs = ['https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js'];
require_once __DIR__ . '/../includes/footer.php';
