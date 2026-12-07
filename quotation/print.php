<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permission_helper.php';
require_once __DIR__ . '/../includes/quotation_helper.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/date_helper.php';

requireLogin();
ensureQuotationTables();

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

$items = getQuotationItems($id);
$company = getCompanySettings();
$companyName = (string) ($company['company_name'] ?? 'Ocean CRM');
$companyPhone = (string) ($company['phone'] ?? '');
$companyEmail = (string) ($company['email'] ?? '');
$companyAddress = (string) ($company['address'] ?? '');
$companyCity = (string) ($company['city'] ?? '');
$companyState = (string) ($company['state'] ?? '');
$companyPincode = (string) ($company['pincode'] ?? '');
$companyGstin = (string) ($company['gstin'] ?? '');
$companyWebsite = (string) ($company['website'] ?? '');
$letterhead = getCompanyLetterhead();
$logoPath = getCompanyLogo();

$companyAddr = array_filter([$companyAddress, $companyCity, $companyState, $companyPincode]);

function pv($v) { $v = trim((string) $v); return $v !== '' ? htmlspecialchars($v) : ''; }
function pd($d) { $d = trim((string) $d); return ($d && strtotime($d)) ? date('d-m-Y', strtotime($d)) : ''; }

$quotationNo = pv($row['quotation_no'] ?? '');
$quotationDate = pd($row['quotation_date'] ?? '');
$customerName = pv($row['customer_name'] ?? '');
$companyNameCust = pv($row['company_name'] ?? '');
$custPhone = pv($row['phone'] ?? '');
$custEmail = pv($row['email'] ?? '');
$custGstin = pv($row['gstin'] ?? '');
$billingAddr = pv($row['billing_address'] ?? '');
$shippingAddr = pv($row['shipping_address'] ?? '');
$transportBy = pv($row['transport_by'] ?? '');
$transporterDetail = pv($row['transporter_detail'] ?? '');
$subtotal = number_format((float) ($row['subtotal'] ?? 0), 2);
$taxTotal = number_format((float) ($row['tax_total'] ?? 0), 2);
$transportChargesVal = (float) ($row['transport_charges'] ?? 0);
$freightChargesVal = (float) ($row['freight_charges'] ?? 0);
$grandTotal = number_format((float) ($row['grand_total'] ?? 0), 2);

$gujaratStateId = 1;
$custStateId = (int) ($row['state_id'] ?? 0);
$isIGST = ($custStateId > 0 && $custStateId !== $gujaratStateId);

$headerDetails = trim((string) ($company['header_details'] ?? ''));
$footerDetails = trim((string) ($company['footer_details'] ?? ''));

$termsHtml = function_exists('sanitizeQuotationHtml')
    ? sanitizeQuotationHtml($row['terms_conditions'] ?? '')
    : trim((string) ($row['terms_conditions'] ?? ''));
$remarksHtml = function_exists('sanitizeQuotationHtml')
    ? sanitizeQuotationHtml($row['remarks'] ?? '')
    : trim((string) ($row['remarks'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation - <?php echo $quotationNo; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #0F172A; line-height: 1.5; background: #fff;
            -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; color-adjust: exact !important; }
        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
            @page { margin: 8mm 10mm; }
        }
        .print-actions { text-align: center; padding: 10px; background: #0F172A; border-bottom: 3px solid #e08a0a; }
        .print-actions button { padding: 8px 28px; font-size: 14px; font-weight: 600; cursor: pointer;
            border: none; border-radius: 6px; margin: 0 6px; }
        .btn-print { background: #e08a0a; color: #fff; }
        .btn-print:hover { background: #c77708; }
        .btn-close { background: #475569; color: #fff; }

        .quo-print { max-width: 800px; margin: 0 auto; padding: 16px 24px; }

        /* Header */
        .quo-header { display: flex; justify-content: space-between; align-items: center;
            border-bottom: 3px solid #e08a0a; padding-bottom: 12px; margin-bottom: 6px; }
        .quo-header-left { flex: 1; }
        .quo-company-name { font-size: 24px; font-weight: 800; color: #0F172A; margin-bottom: 2px; }
        .quo-company-info { font-size: 11px; color: #475569; line-height: 1.6; }
        .quo-header-right { text-align: right; }
        .quo-header-right img { max-height: 64px; max-width: 150px; }

        /* Letterhead */
        .quo-letterhead { text-align: center; margin-bottom: 6px; }
        .quo-letterhead img { max-width: 100%; max-height: 120px; }

        /* Title banner */
        .quo-title-bar { background: #0F172A; color: #fff; text-align: center; padding: 8px 0;
            font-size: 16px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase;
            margin-bottom: 12px; border-radius: 4px; }

        /* Meta boxes */
        .quo-meta-row { display: flex; gap: 12px; margin-bottom: 12px; }
        .quo-meta-box { flex: 1; border: 1.5px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; text-align: center; }
        .quo-meta-label { font-size: 9px; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: 0.5px; }
        .quo-meta-value { font-size: 14px; font-weight: 700; color: #0F172A; margin-top: 2px; }
        .quo-meta-box.is-total { border-color: #e08a0a; background: #FFF6E8; }
        .quo-meta-box.is-total .quo-meta-value { color: #c77708; font-size: 15px; }

        /* Info boxes */
        .quo-info-row { display: flex; gap: 12px; margin-bottom: 12px; }
        .quo-info-box { flex: 1; border: 1.5px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; }
        .quo-info-box-title { font-size: 10px; font-weight: 700; color: #e08a0a; text-transform: uppercase;
            letter-spacing: 0.5px; margin-bottom: 6px; border-bottom: 1.5px solid #FFF6E8; padding-bottom: 4px; }
        .quo-info-line { font-size: 12px; margin-bottom: 2px; }
        .quo-info-line strong { font-weight: 600; color: #334155; min-width: 76px; display: inline-block; }

        /* Addresses */
        .quo-addr-row { display: flex; gap: 12px; margin-bottom: 12px; }
        .quo-addr-box { flex: 1; border: 1.5px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; background: #FAFBFC; }
        .quo-addr-title { font-size: 10px; font-weight: 700; color: #e08a0a; text-transform: uppercase;
            letter-spacing: 0.5px; margin-bottom: 4px; }
        .quo-addr-text { font-size: 12px; white-space: pre-line; color: #334155; }

        /* Items table */
        .quo-items-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        .quo-items-table th { background: #0F172A; color: #fff; font-size: 10px; font-weight: 700;
            text-transform: uppercase; padding: 7px 8px; text-align: left; letter-spacing: 0.3px; }
        .quo-items-table th:first-child { border-radius: 4px 0 0 0; }
        .quo-items-table th:last-child { border-radius: 0 4px 0 0; }
        .quo-items-table td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-size: 12px; }
        .quo-items-table tbody tr:nth-child(even) { background: #FAFBFC; }
        .quo-items-table .text-right { text-align: right; }
        .quo-items-table .text-center { text-align: center; }

        /* Totals */
        .quo-totals { width: 320px; margin-left: auto; margin-bottom: 14px; border: 1.5px solid #e2e8f0; border-radius: 6px; overflow: hidden; }
        .quo-totals table { width: 100%; border-collapse: collapse; }
        .quo-totals td { padding: 6px 12px; font-size: 12px; border-bottom: 1px solid #f1f5f9; }
        .quo-totals .lbl { text-align: right; color: #475569; font-weight: 600; }
        .quo-totals .val { text-align: right; color: #0F172A; font-weight: 600; width: 120px; }
        .quo-totals .grand { background: #0F172A; }
        .quo-totals .grand .lbl { color: #e08a0a; font-size: 13px; font-weight: 700; border: 0; }
        .quo-totals .grand .val { color: #fff; font-size: 13px; font-weight: 700; border: 0; }

        /* Sections */
        .quo-section { margin-bottom: 12px; }
        .quo-section-title { font-size: 11px; font-weight: 700; color: #0F172A; text-transform: uppercase;
            border-bottom: 2px solid #e08a0a; padding-bottom: 3px; margin-bottom: 6px; letter-spacing: 0.3px; display: inline-block; }
        .quo-section-body { font-size: 12px; line-height: 1.6; }
        .quo-section-body p { margin: 0 0 4px; }
        .quo-section-body ul, .quo-section-body ol { margin: 0 0 4px 18px; }
        .quo-section-body table { border-collapse: collapse; width: 100%; }
        .quo-section-body td, .quo-section-body th { border: 1px solid #e2e8f0; padding: 4px 6px; }

        /* Footer */
        .quo-footer { margin-top: 24px; display: flex; justify-content: space-between; align-items: flex-end;
            border-top: 1px solid #e2e8f0; padding-top: 10px; }
        .quo-footer-left { font-size: 10px; color: #94a3b8; }
        .quo-sign-box { text-align: center; min-width: 200px; }
        .quo-sign-line { border-top: 1px solid #0F172A; margin-top: 44px; padding-top: 4px;
            font-size: 10px; color: #475569; font-weight: 600; }
    </style>
</head>
<body>
    <div class="no-print print-actions">
        <button class="btn-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
        <button class="btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="quo-print">
        <?php if ($letterhead): ?>
            <div class="quo-letterhead">
                <img src="<?php echo app_url($letterhead); ?>" alt="Letterhead">
            </div>
        <?php else: ?>
            <div class="quo-header">
                <div class="quo-header-left">
                    <div class="quo-company-name"><?php echo htmlspecialchars($companyName); ?></div>
                    <div class="quo-company-info">
                        <?php if ($headerDetails): ?>
                            <?php echo nl2br(htmlspecialchars($headerDetails)); ?>
                        <?php else: ?>
                            <?php if ($companyAddr): echo htmlspecialchars(implode(', ', $companyAddr)); echo '<br>'; endif; ?>
                            <?php if ($companyPhone): ?>Phone: <?php echo htmlspecialchars($companyPhone); ?><br><?php endif; ?>
                            <?php if ($companyEmail): ?>Email: <?php echo htmlspecialchars($companyEmail); ?><br><?php endif; ?>
                            <?php if ($companyGstin): ?>GSTIN: <?php echo htmlspecialchars($companyGstin); ?><br><?php endif; ?>
                            <?php if ($companyWebsite): ?><?php echo htmlspecialchars($companyWebsite); ?><?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($logoPath): ?>
                <div class="quo-header-right">
                    <img src="<?php echo app_url($logoPath); ?>" alt="Logo">
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="quo-title-bar">Quotation</div>

        <div class="quo-meta-row">
            <div class="quo-meta-box">
                <div class="quo-meta-label">Quotation No</div>
                <div class="quo-meta-value"><?php echo $quotationNo; ?></div>
            </div>
            <div class="quo-meta-box">
                <div class="quo-meta-label">Date</div>
                <div class="quo-meta-value"><?php echo $quotationDate; ?></div>
            </div>
            <div class="quo-meta-box is-total">
                <div class="quo-meta-label">Grand Total</div>
                <div class="quo-meta-value">₹ <?php echo $grandTotal; ?></div>
            </div>
        </div>

        <div class="quo-info-row">
            <div class="quo-info-box">
                <div class="quo-info-box-title">Customer Details</div>
                <?php if ($customerName): ?><div class="quo-info-line"><strong>Name:</strong> <?php echo $customerName; ?></div><?php endif; ?>
                <?php if ($companyNameCust): ?><div class="quo-info-line"><strong>Company:</strong> <?php echo $companyNameCust; ?></div><?php endif; ?>
                <?php if ($custPhone): ?><div class="quo-info-line"><strong>Phone:</strong> <?php echo $custPhone; ?></div><?php endif; ?>
                <?php if ($custEmail): ?><div class="quo-info-line"><strong>Email:</strong> <?php echo $custEmail; ?></div><?php endif; ?>
                <?php if ($custGstin): ?><div class="quo-info-line"><strong>GSTIN:</strong> <?php echo $custGstin; ?></div><?php endif; ?>
            </div>
            <div class="quo-info-box">
                <div class="quo-info-box-title">Delivery Details</div>
                <?php if ($transportBy): ?><div class="quo-info-line"><strong>Transport:</strong> <?php echo $transportBy; ?></div><?php endif; ?>
                <?php if ($transporterDetail): ?><div class="quo-info-line"><strong>Transporter:</strong> <?php echo $transporterDetail; ?></div><?php endif; ?>
                <?php if (!$transportBy && !$transporterDetail): ?><div class="quo-info-line" style="color:#94a3b8;">—</div><?php endif; ?>
            </div>
        </div>

        <?php if ($billingAddr || $shippingAddr): ?>
        <div class="quo-addr-row">
            <?php if ($billingAddr): ?>
            <div class="quo-addr-box">
                <div class="quo-addr-title">Billing Address</div>
                <div class="quo-addr-text"><?php echo nl2br($billingAddr); ?></div>
            </div>
            <?php endif; ?>
            <?php if ($shippingAddr): ?>
            <div class="quo-addr-box">
                <div class="quo-addr-title">Shipping Address</div>
                <div class="quo-addr-text"><?php echo nl2br($shippingAddr); ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($items): ?>
        <table class="quo-items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:35px;">Sr.</th>
                    <th>Product</th>
                    <th>HSN</th>
                    <th>Unit</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Rate (₹)</th>
                    <th class="text-right">GST %</th>
                    <?php if ($isIGST): ?>
                        <th class="text-right">IGST (₹)</th>
                    <?php else: ?>
                        <th class="text-right">CGST (₹)</th>
                        <th class="text-right">SGST (₹)</th>
                    <?php endif; ?>
                    <th class="text-right">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it):
                    $itemTax = (float) ($it['tax_amount'] ?? 0);
                ?>
                <tr>
                    <td class="text-center"><?php echo $i + 1; ?></td>
                    <td><?php echo pv($it['product_name'] ?? ''); ?></td>
                    <td><?php echo pv($it['hsn'] ?? ''); ?></td>
                    <td><?php echo pv($it['unit'] ?? ''); ?></td>
                    <td class="text-right"><?php echo number_format((float) ($it['qty'] ?? 0), 2); ?></td>
                    <td class="text-right"><?php echo number_format((float) ($it['rate'] ?? 0), 2); ?></td>
                    <td class="text-right"><?php echo number_format((float) ($it['gst_rate'] ?? 0), 2); ?></td>
                    <?php if ($isIGST): ?>
                        <td class="text-right"><?php echo number_format($itemTax, 2); ?></td>
                    <?php else: ?>
                        <td class="text-right"><?php echo number_format($itemTax / 2, 2); ?></td>
                        <td class="text-right"><?php echo number_format($itemTax / 2, 2); ?></td>
                    <?php endif; ?>
                    <td class="text-right"><strong><?php echo number_format((float) ($it['amount'] ?? 0), 2); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="quo-totals">
            <table>
                <tr><td class="lbl">Subtotal</td><td class="val">₹ <?php echo $subtotal; ?></td></tr>
                <tr><td class="lbl">Tax Total</td><td class="val">₹ <?php echo $taxTotal; ?></td></tr>
                <?php if ($transportChargesVal > 0): ?>
                <tr><td class="lbl">Transport Charges</td><td class="val">₹ <?php echo number_format($transportChargesVal, 2); ?></td></tr>
                <?php endif; ?>
                <?php if ($freightChargesVal > 0): ?>
                <tr><td class="lbl">Freight Charges</td><td class="val">₹ <?php echo number_format($freightChargesVal, 2); ?></td></tr>
                <?php endif; ?>
                <tr class="grand"><td class="lbl">Grand Total</td><td class="val">₹ <?php echo $grandTotal; ?></td></tr>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($termsHtml): ?>
        <div class="quo-section">
            <div class="quo-section-title">Terms &amp; Conditions</div>
            <div class="quo-section-body"><?php echo $termsHtml; ?></div>
        </div>
        <?php endif; ?>

        <?php if ($remarksHtml): ?>
        <div class="quo-section">
            <div class="quo-section-title">Remarks</div>
            <div class="quo-section-body"><?php echo $remarksHtml; ?></div>
        </div>
        <?php endif; ?>

        <?php if ($footerDetails): ?>
        <div class="quo-section">
            <div class="quo-section-title">Company Details</div>
            <div class="quo-section-body"><?php echo nl2br(htmlspecialchars($footerDetails)); ?></div>
        </div>
        <?php endif; ?>

        <div class="quo-footer">
            <div class="quo-footer-left">
                Generated on <?php echo date('d-m-Y h:i A'); ?>
            </div>
            <div class="quo-sign-box">
                <div class="quo-sign-line">Authorized Signature</div>
            </div>
        </div>
    </div>

    <script>
    window.onafterprint = function () { /* optional: auto-close after print */ };
    </script>
</body>
</html>
