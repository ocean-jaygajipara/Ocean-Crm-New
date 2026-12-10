<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/quotation_helper.php';
require_once __DIR__ . '/../includes/inquiry_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
ensureQuotationTables();
ensureMasterTables();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . app_url('quotation/index.php'));
    exit;
}
requireAccess('quotation', 'view');

$row = getQuotationRow($id);
if (!$row || !canAccessQuotationRecord($row)) {
    header('Location: ' . app_url('quotation/index.php'));
    exit;
}

$isActive = dbIsStatusActive($row['status'] ?? 0);
$canEdit = $isActive && canAccess('quotation', 'edit');
require_once __DIR__ . '/../includes/sales_order_helper.php';
require_once __DIR__ . '/../includes/master_helper.php';

$linkedSalesOrders = getSalesOrdersByQuotation($id);
$linkedSoId = $linkedSalesOrders !== [] ? (int) ($linkedSalesOrders[0]['id'] ?? 0) : 0;
$items = getQuotationItems($id);
$inqNo = '';
$inqId = (int) ($row['inquiry_id'] ?? 0);
if ($inqId > 0 && function_exists('getInquiryRow')) {
    $inq = getInquiryRow($inqId);
    $inqNo = $inq ? (string) ($inq['inquiry_no'] ?? '') : '';
}

function quoViewVal($v)
{
    $v = trim((string) $v);
    return $v !== '' ? $v : '—';
}

function quoViewDate($d)
{
    $d = trim((string) $d);
    if ($d === '' || !strtotime($d)) {
        return '—';
    }
    return date('d-m-Y', strtotime($d));
}

$pageTitle = 'View Quotation';
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
    'https://cdn.jsdelivr.net/npm/ckeditor5@49.2.0/dist/browser/ckeditor5-content.css',
];
$useSidebar = true;
$sidebarActive = 'quotation';
require_once __DIR__ . '/../includes/header.php';
?>
<style>
.quo-html-content { line-height: 1.5; }
.quo-html-content p { margin: 0 0 .6em; }
.quo-html-content ul, .quo-html-content ol { margin: 0 0 .6em 1.2em; padding: 0; }
.quo-html-content table { border-collapse: collapse; width: 100%; margin-bottom: .6em; }
.quo-html-content td, .quo-html-content th { border: 1px solid #e2e8f0; padding: 6px 8px; }
</style>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <a href="<?php echo app_url('quotation/index.php'); ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Quotation
        </a>
        <div class="toolbar-actions">
            <?php if ($inqId > 0): ?>
            <a href="<?php echo app_url('inquiry/view.php?id=' . $inqId); ?>" class="btn-secondary">
                <i class="fa-solid fa-clipboard-question"></i> View Inquiry
            </a>
            <?php endif; ?>
            <a href="<?php echo app_url('quotation/print.php?id=' . $id); ?>" class="btn-secondary" target="_blank">
                <i class="fa-solid fa-print"></i> Print
            </a>
            <?php if ($linkedSoId > 0): ?>
            <a href="<?php echo app_url('sales_order/view.php?id=' . $linkedSoId); ?>" class="btn-secondary">
                <i class="fa-solid fa-eye"></i> View Sales Order
            </a>
            <?php endif; ?>
            <?php if ($canEdit): ?>
            <a href="<?php echo app_url('quotation/edit.php?id=' . $id); ?>" class="btn-primary">
                <i class="fa-solid fa-pen"></i> Edit
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="list-header">
        <div class="master-list-title">
            <div class="master-list-icon" style="background:#0f766e;"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <div>
                <h1>View Quotation</h1>
                <p><?php echo htmlspecialchars((string) ($row['quotation_no'] ?? '')); ?></p>
            </div>
        </div>
    </div>

    <div class="data-card data-card-pad">
        <?php if (!$isActive): ?>
            <div class="crm-view-banner is-deleted">This quotation is deleted.</div>
        <?php endif; ?>
        <?php if ($linkedSalesOrders !== []): ?>
            <div class="crm-view-banner" style="margin-bottom:14px;">
                This quotation is kept as history. Sales Order item changes do not update this quotation.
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
                <span class="crm-view-label">Quotation No</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(quoViewVal($row['quotation_no'] ?? '')); ?></span>
            </div>
            <div class="crm-view-item">
                <span class="crm-view-label">Date</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(quoViewDate($row['quotation_date'] ?? '')); ?></span>
            </div>
            <div class="crm-view-item">
                <span class="crm-view-label">Status</span>
                <span class="crm-view-value">
                    <?php
                    if (!function_exists('salesStatusBadgeHtml')) {
                        require_once __DIR__ . '/../includes/master_helper.php';
                    }
                    if (!function_exists('crmStatusBadgeHtml')) {
                        require_once __DIR__ . '/../includes/inquiry_helper.php';
                    }
                    $viewStatusId = (int) ($row['sales_status_id'] ?? 0);
                    if ($viewStatusId <= 0) {
                        $viewStatusId = getDefaultSalesStatusId('quotation');
                    }
                    echo salesStatusBadgeHtml($viewStatusId, 'quotation');
                    ?>
                </span>
            </div>
            <?php if ($inqId > 0 && $inqNo !== ''): ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Inquiry</span>
                <span class="crm-view-value">
                    <a class="crm-link" href="<?php echo app_url('inquiry/view.php?id=' . $inqId); ?>"><?php echo htmlspecialchars($inqNo); ?></a>
                </span>
            </div>
            <?php endif; ?>
            <div class="crm-view-item">
                <span class="crm-view-label">Customer</span>
                <span class="crm-view-value"><?php echo htmlspecialchars(quoViewVal($row['customer_name'] ?? '')); ?></span>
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
                <div class="crm-view-value ck-content quo-html-content"><?php echo $remarksHtml; ?></div>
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
                            <td><?php echo htmlspecialchars(quoViewVal($it['product_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(quoViewVal($it['hsn'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(quoViewVal($it['unit'] ?? '')); ?></td>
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

    <?php if ($linkedSalesOrders !== []): ?>
    <div class="data-card data-card-pad" style="margin-top:16px;">
        <h2 class="crm-view-section-title"><i class="fa-solid fa-clock-rotate-left"></i> Sales Order History</h2>
        <p class="crm-view-empty" style="margin-bottom:12px;">
            Converted sales orders linked to this quotation. Original quotation items above stay unchanged.
        </p>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sr.</th>
                        <th>Sales Order No</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($linkedSalesOrders as $i => $so): ?>
                    <?php
                        $soActive = dbIsStatusActive($so['status'] ?? 0);
                        $soDate = (string) ($so['sales_order_date'] ?? '');
                        $soDateDisp = ($soDate !== '' && strtotime($soDate)) ? date('d-m-Y', strtotime($soDate)) : '—';
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $i + 1; ?></td>
                        <td><span class="code-badge"><?php echo htmlspecialchars((string) ($so['sales_order_no'] ?? '')); ?></span></td>
                        <td><?php echo htmlspecialchars($soDateDisp); ?></td>
                        <td><span class="crm-badge"><?php echo (int) ($so['item_count'] ?? 0); ?></span></td>
                        <td><strong><?php echo htmlspecialchars(number_format((float) ($so['grand_total'] ?? 0), 2)); ?></strong></td>
                        <td><?php echo $soActive ? 'Active' : 'Inactive'; ?></td>
                        <td>
                            <a class="crm-link" href="<?php echo app_url('sales_order/view.php?id=' . (int) $so['id']); ?>">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</main>
<?php
$extraJs = ['https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js'];
require_once __DIR__ . '/../includes/footer.php';
