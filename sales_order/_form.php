<?php
/** @var array $row */
/** @var bool $isEdit */
/** @var array $productOptions */
/** @var array $customerOptions */
/** @var array $salesOrderItems */
/** @var string $formError */

if (!isset($row) || !is_array($row)) {
    $row = [];
}
$isEdit = !empty($isEdit);
$productOptions = $productOptions ?? [];
$customerOptions = $customerOptions ?? [];
$salesOrderItems = $salesOrderItems ?? [];
$formError = $formError ?? '';

if (!function_exists('isSalesOrderNoAuto')) {
    require_once __DIR__ . '/../includes/settings.php';
}
$autoNo = isSalesOrderNoAuto();
$salesOrderNo = (string) ($row['sales_order_no'] ?? '');
if ($salesOrderNo === '' && !$isEdit && $autoNo) {
    $salesOrderNo = generateSalesOrderNo();
}

$qDate = (string) ($row['sales_order_date'] ?? date('Y-m-d'));
if ($qDate !== '' && strtotime($qDate)) {
    $qDate = date('Y-m-d', strtotime($qDate));
}
$selectedCustomerId = (int) ($row['customer_id'] ?? 0);
$salesOrderItems = array_values(array_filter($salesOrderItems, static function ($it) {
    return (int) ($it['product_id'] ?? 0) > 0;
}));

if (!function_exists('getActiveMasterRows')) {
    require_once __DIR__ . '/../includes/master_helper.php';
}
$termsTemplates = [];
foreach (getActiveMasterRows('terms_conditions', 'sort_order ASC, name ASC') as $tpl) {
    $termsTemplates[] = [
        'id' => (int) $tpl['id'],
        'name' => (string) ($tpl['name'] ?? ''),
        'content' => (string) ($tpl['content'] ?? ''),
    ];
}
$transportByOptions = [];
foreach (getActiveMasterRows('transport_by', 'sort_order ASC, name ASC') as $tpl) {
    $transportByOptions[] = [
        'id' => (int) $tpl['id'],
        'name' => (string) ($tpl['name'] ?? ''),
    ];
}
$transporterDetailOptions = [];
foreach (getActiveMasterRows('transporter_details', 'sort_order ASC, name ASC') as $tpl) {
    $transporterDetailOptions[] = [
        'id' => (int) $tpl['id'],
        'name' => (string) ($tpl['name'] ?? ''),
    ];
}
$formQuotationId = (int) ($row['quotation_id'] ?? 0);
$formQuotationNo = isset($fromQuotationNo) ? trim((string) $fromQuotationNo) : '';
if ($formQuotationId > 0 && $formQuotationNo === '') {
    if (!function_exists('getQuotationRow')) {
        require_once __DIR__ . '/../includes/quotation_helper.php';
    }
    $formQuo = getQuotationRow($formQuotationId);
    $formQuotationNo = $formQuo ? (string) ($formQuo['quotation_no'] ?? '') : '';
}
?>
<form method="post" action="<?php echo app_url('sales_order/save.php'); ?>" class="crm-form" id="salesOrderForm" autocomplete="off">
    <input type="hidden" name="id" value="<?php echo (int) ($row['id'] ?? 0); ?>">
    <input type="hidden" name="inquiry_id" id="inquiry_id" value="<?php echo (int) ($row['inquiry_id'] ?? 0); ?>">
    <input type="hidden" name="quotation_id" id="quotation_id" value="<?php echo (int) $formQuotationId; ?>">

    <?php if ($formError !== ''): ?>
        <div class="form-alert is-error" style="margin-bottom:14px;"><?php echo htmlspecialchars($formError); ?></div>
    <?php endif; ?>

    <?php if ($formQuotationId > 0): ?>
    <div class="so-from-quotation" style="margin-bottom:16px;padding:12px 14px;border:1px solid #99f6e4;border-left:4px solid #0f766e;border-radius:10px;background:#f0fdfa;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;">
            <span style="font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#0f766e;">
                <i class="fa-solid fa-link"></i> From Quotation
            </span>
            <a class="crm-link" href="<?php echo app_url('quotation/view.php?id=' . $formQuotationId); ?>" style="font-weight:700;">
                <?php echo htmlspecialchars($formQuotationNo !== '' ? $formQuotationNo : ('#' . $formQuotationId)); ?>
            </a>
            <span class="muted" style="font-size:12px;">
                Quotation history locked — item changes here do not update the quotation.
            </span>
        </div>
    </div>
    <?php endif; ?>

    <div class="crm-form-section">
        <h3 class="crm-form-section-title"><i class="fa-solid fa-file-invoice"></i> Sales Order Details</h3>
        <div class="crm-row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="sales_order_no">Sales Order No <?php if (!$autoNo): ?><span class="req">*</span><?php endif; ?></label>
                    <input type="text" id="sales_order_no" name="sales_order_no" class="form-control"
                           value="<?php echo htmlspecialchars($salesOrderNo); ?>"
                           <?php echo $autoNo ? 'readonly' : 'required'; ?>
                           placeholder="SO-YYYY-0001">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="sales_order_date">Sales Order Date <span class="req">*</span></label>
                    <input type="date" id="sales_order_date" name="sales_order_date" class="form-control" required
                           value="<?php echo htmlspecialchars($qDate); ?>">
                </div>
            </div>
            <?php if ($formQuotationId > 0): ?>
            <div class="col-md-3">
                <div class="form-group">
                    <label>Quotation No</label>
                    <div class="form-control" style="display:flex;align-items:center;min-height:38px;background:#f8fafc;">
                        <a class="crm-link" href="<?php echo app_url('quotation/view.php?id=' . $formQuotationId); ?>">
                            <?php echo htmlspecialchars($formQuotationNo !== '' ? $formQuotationNo : ('#' . $formQuotationId)); ?>
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="customer_id">Customer <span class="req">*</span></label>
            <?php else: ?>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="customer_id">Customer <span class="req">*</span></label>
            <?php endif; ?>
                    <select id="customer_id" name="customer_id" class="form-control js-select2" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customerOptions as $cid => $copt): ?>
                            <option value="<?php echo (int) $cid; ?>"
                                    data-code="<?php echo htmlspecialchars((string) ($copt['code'] ?? '')); ?>"
                                    data-name="<?php echo htmlspecialchars((string) ($copt['name'] ?? '')); ?>"
                                    data-company="<?php echo htmlspecialchars((string) ($copt['company'] ?? '')); ?>"
                                    data-contact="<?php echo htmlspecialchars((string) ($copt['contact'] ?? '')); ?>"
                                    data-gstin="<?php echo htmlspecialchars((string) ($copt['gstin'] ?? '')); ?>"
                                    data-phone="<?php echo htmlspecialchars((string) ($copt['phone'] ?? '')); ?>"
                                    data-whatsapp="<?php echo htmlspecialchars((string) ($copt['whatsapp'] ?? '')); ?>"
                                    data-email="<?php echo htmlspecialchars((string) ($copt['email'] ?? '')); ?>"
                                    data-address="<?php echo htmlspecialchars((string) ($copt['address'] ?? '')); ?>"
                                    data-billing="<?php echo htmlspecialchars((string) ($copt['billing_address'] ?? '')); ?>"
                                    data-shipping="<?php echo htmlspecialchars((string) ($copt['shipping_address'] ?? '')); ?>"
                                    data-location="<?php echo htmlspecialchars((string) ($copt['location'] ?? '')); ?>"
                                    data-state-id="<?php echo (int) ($copt['state_id'] ?? 0); ?>"
                                    <?php echo $selectedCustomerId === (int) $cid ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars((string) ($copt['label'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-12" id="soCustomerPreviewWrap" hidden>
                <div class="so-customer-preview" id="soCustomerPreview"></div>
            </div>
            <?php
            $applyGst = true;
            if (array_key_exists('apply_gst', $row)) {
                $applyGst = ((string) $row['apply_gst'] === '1');
            } elseif ($isEdit && !empty($salesOrderItems) && (float) ($row['tax_total'] ?? 0) <= 0) {
                $applyGst = false;
            }
            ?>
            <input type="hidden" name="apply_gst" id="apply_gst_hidden" value="0">
            <input type="checkbox" id="apply_gst" name="apply_gst" value="1" <?php echo $applyGst ? 'checked' : ''; ?> hidden aria-hidden="true">
            <input type="hidden" id="gstin" name="gstin" value="<?php echo htmlspecialchars((string) ($row['gstin'] ?? '')); ?>">
            <?php
            $curTransportBy = trim((string) ($row['transport_by'] ?? ''));
            $curTransporterDetail = trim((string) ($row['transporter_detail'] ?? ''));
            $transportByNames = array_map(static function ($o) {
                return (string) ($o['name'] ?? '');
            }, $transportByOptions);
            $transporterDetailNames = array_map(static function ($o) {
                return (string) ($o['name'] ?? '');
            }, $transporterDetailOptions);
            ?>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="transport_by">Transport By</label>
                    <select id="transport_by" name="transport_by" class="form-control js-select2 js-so-tags"
                            data-placeholder="Select or type transport by…">
                        <option value="">Select or type…</option>
                        <?php foreach ($transportByOptions as $opt):
                            $nm = (string) ($opt['name'] ?? '');
                            if ($nm === '') continue;
                            ?>
                            <option value="<?php echo htmlspecialchars($nm); ?>"
                                <?php echo $curTransportBy === $nm ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($nm); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($curTransportBy !== '' && !in_array($curTransportBy, $transportByNames, true)): ?>
                            <option value="<?php echo htmlspecialchars($curTransportBy); ?>" selected>
                                <?php echo htmlspecialchars($curTransportBy); ?>
                            </option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="transporter_detail">Transporter Detail</label>
                    <select id="transporter_detail" name="transporter_detail" class="form-control js-select2 js-so-tags"
                            data-placeholder="Select or type transporter…">
                        <option value="">Select or type…</option>
                        <?php foreach ($transporterDetailOptions as $opt):
                            $nm = (string) ($opt['name'] ?? '');
                            if ($nm === '') continue;
                            ?>
                            <option value="<?php echo htmlspecialchars($nm); ?>"
                                <?php echo $curTransporterDetail === $nm ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($nm); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($curTransporterDetail !== '' && !in_array($curTransporterDetail, $transporterDetailNames, true)): ?>
                            <option value="<?php echo htmlspecialchars($curTransporterDetail); ?>" selected>
                                <?php echo htmlspecialchars($curTransporterDetail); ?>
                            </option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="crm-form-section">
        <h3 class="crm-form-section-title"><i class="fa-solid fa-location-dot"></i> Address Details</h3>
        <?php
        $qBillVal = (string) ($row['billing_address'] ?? '');
        $qShipVal = (string) ($row['shipping_address'] ?? '');
        $qSameAsBilling = ($qBillVal !== '' && $qShipVal === $qBillVal);
        ?>
        <div class="crm-row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="billing_address">Billing Address</label>
                    <textarea id="billing_address" name="billing_address" class="form-control" rows="2"
                              placeholder="Billing address"><?php echo htmlspecialchars($qBillVal); ?></textarea>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group inq-wa-group">
                    <div class="inq-wa-label-row">
                        <label for="shipping_address">Shipping Address</label>
                        <label class="inq-same-phone-check" for="so_same_as_billing">
                            <input type="checkbox" id="so_same_as_billing" <?php echo $qSameAsBilling ? 'checked' : ''; ?>>
                            <span>Same as Billing Address</span>
                        </label>
                    </div>
                    <textarea id="shipping_address" name="shipping_address" class="form-control" rows="2"
                              placeholder="Shipping address"
                              <?php echo $qSameAsBilling ? 'readonly' : ''; ?>><?php echo htmlspecialchars($qShipVal); ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="crm-form-section">
        <div class="flex-between" style="align-items:center;margin-bottom:10px;">
            <h3 class="crm-form-section-title" style="margin:0;"><i class="fa-solid fa-boxes-stacked"></i> Items</h3>
        </div>
        <div class="so-pd-picker">
            <label for="soProductPicker">Add Product</label>
            <select id="soProductPicker" class="form-control js-select2"
                    data-placeholder="Search &amp; select product…">
                <option value="">Search &amp; select product…</option>
                <?php if (empty($productOptions)): ?>
                    <option value="" disabled>No active products found — add from Masters → Product</option>
                <?php else: ?>
                    <?php foreach ($productOptions as $opid => $op):
                        $variants = !empty($op['variants']) && is_array($op['variants']) ? $op['variants'] : [];
                        if ($variants !== []):
                            foreach ($variants as $v):
                                $vLabel = (string) ($op['name'] ?? '') . ' — ' . (string) ($v['name'] ?? '');
                                $vCode = trim((string) ($v['code'] ?? ''));
                                if ($vCode !== '') {
                                    $vLabel .= ' (' . $vCode . ')';
                                }
                                $vPrice = (float) ($v['price'] ?? 0);
                                if ($vPrice <= 0) {
                                    $vPrice = (float) ($op['price'] ?? 0);
                                }
                    ?>
                        <option value="<?php echo (int) $opid; ?>:<?php echo (int) $v['id']; ?>"
                                data-product-id="<?php echo (int) $opid; ?>"
                                data-variant-id="<?php echo (int) $v['id']; ?>"
                                data-hsn="<?php echo htmlspecialchars((string) ($op['hsn'] ?? '')); ?>"
                                data-unit="<?php echo htmlspecialchars((string) ($op['unit'] ?? '')); ?>"
                                data-price="<?php echo htmlspecialchars((string) $vPrice); ?>"
                                data-gst-rate="<?php echo htmlspecialchars((string) ($op['gst_rate'] ?? 0)); ?>"
                                data-description="<?php echo htmlspecialchars((string) ($op['description'] ?? '')); ?>">
                            <?php echo htmlspecialchars($vLabel); ?>
                        </option>
                    <?php
                            endforeach;
                        else:
                    ?>
                        <option value="<?php echo (int) $opid; ?>:0"
                                data-product-id="<?php echo (int) $opid; ?>"
                                data-variant-id="0"
                                data-hsn="<?php echo htmlspecialchars((string) ($op['hsn'] ?? '')); ?>"
                                data-unit="<?php echo htmlspecialchars((string) ($op['unit'] ?? '')); ?>"
                                data-price="<?php echo htmlspecialchars((string) ($op['price'] ?? 0)); ?>"
                                data-gst-rate="<?php echo htmlspecialchars((string) ($op['gst_rate'] ?? 0)); ?>"
                                data-description="<?php echo htmlspecialchars((string) ($op['description'] ?? '')); ?>">
                            <?php echo htmlspecialchars((string) ($op['label'] ?? '')); ?>
                        </option>
                    <?php
                        endif;
                    endforeach; ?>
                <?php endif; ?>
            </select>
            <small class="form-help"><?php echo count($productOptions); ?> product(s) available</small>
        </div>
        <div class="table-wrap">
            <table class="data-table so-items-table" id="soItemsTable">
                <thead>
                    <tr>
                        <th style="width:20%;">Product</th>
                        <th style="width:8%;">HSN</th>
                        <th style="width:7%;">Unit</th>
                        <th style="width:8%;">Qty</th>
                        <th style="width:10%;">Rate</th>
                        <th style="width:7%;">GST%</th>
                        <th style="width:10%;">Tax Amt</th>
                        <th style="width:10%;">Amount</th>
                        <th style="width:48px;"></th>
                    </tr>
                </thead>
                <tbody id="soItemsBody">
                    <tr class="so-empty-row" id="soItemsEmptyRow" <?php echo !empty($salesOrderItems) ? 'hidden' : ''; ?>>
                        <td colspan="8" style="text-align:center;color:#64748b;padding:16px;">
                            Select a product above to add it to the grid.
                        </td>
                    </tr>
                    <?php foreach ($salesOrderItems as $it):
                        $pid = (int) ($it['product_id'] ?? 0);
                        $qty = (float) ($it['qty'] ?? 1);
                        $rate = (float) ($it['rate'] ?? 0);
                        $amount = (float) ($it['amount'] ?? ($qty * $rate));
                        $prodLabel = (string) ($productOptions[$pid]['label'] ?? ($it['product_name'] ?? ('#' . $pid)));
                        $itemHsn = trim((string) ($it['hsn'] ?? ($productOptions[$pid]['hsn'] ?? '')));
                        $itemUnit = trim((string) ($it['unit'] ?? ($productOptions[$pid]['unit'] ?? '')));
                    ?>
                    <tr class="so-item-row">
                        <td>
                            <input type="hidden" name="product_id[]" value="<?php echo $pid; ?>">
                            <input type="hidden" name="variant_id[]" value="<?php echo (int) ($it['variant_id'] ?? 0); ?>">
                            <span class="so-prod-name"><?php echo htmlspecialchars(!empty($it['product_name']) ? (string) $it['product_name'] : $prodLabel); ?></span>
                        </td>
                        <td>
                            <input type="text" name="hsn[]" class="form-control so-hsn" maxlength="40" readonly
                                   value="<?php echo htmlspecialchars($itemHsn); ?>" placeholder="HSN">
                        </td>
                        <td>
                            <input type="text" name="unit[]" class="form-control so-unit" maxlength="40" readonly
                                   value="<?php echo htmlspecialchars($itemUnit); ?>" placeholder="Unit">
                        </td>
                        <td>
                            <input type="number" name="qty[]" class="form-control so-qty" min="0.01" step="0.01"
                                   value="<?php echo htmlspecialchars(rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') ?: '1'); ?>">
                        </td>
                        <td>
                            <input type="number" name="rate[]" class="form-control so-rate" min="0" step="0.01"
                                   value="<?php echo htmlspecialchars(number_format($rate, 2, '.', '')); ?>">
                        </td>
                        <?php
                            $itemGst = (float) ($it['gst_rate'] ?? ($productOptions[$pid]['gst_rate'] ?? 0));
                            $itemTax = (float) ($it['tax_amount'] ?? round($amount * $itemGst / 100, 2));
                        ?>
                        <td>
                            <input type="text" class="form-control so-gst-rate" readonly
                                   value="<?php echo number_format($itemGst, 2, '.', ''); ?>">
                        </td>
                        <td>
                            <input type="text" class="form-control so-tax-amount" readonly
                                   value="<?php echo number_format($itemTax, 2, '.', ''); ?>">
                        </td>
                        <td>
                            <input type="text" class="form-control so-amount" readonly
                                   value="<?php echo htmlspecialchars(number_format($amount, 2, '.', '')); ?>">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn-sm btn-danger so-remove-item" title="Remove">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="8" style="text-align:right;font-weight:700;">Subtotal</td>
                        <td><strong id="soSubtotal"><?php echo htmlspecialchars(number_format((float) ($row['subtotal'] ?? 0), 2)); ?></strong></td>
                    </tr>
                    <tr>
                        <td colspan="8" style="text-align:right;font-weight:700;">
                            GST Amount
                            <label class="inq-same-phone-check" for="apply_gst_foot" style="margin-left:10px;font-weight:400;">
                                <input type="checkbox" id="apply_gst_foot" <?php echo $applyGst ? 'checked' : ''; ?>>
                                <span>Apply GST</span>
                            </label>
                        </td>
                        <td><strong id="soTaxTotal"><?php echo htmlspecialchars(number_format((float) ($row['tax_total'] ?? 0), 2)); ?></strong></td>
                    </tr>
                    <tr>
                        <td colspan="8" style="text-align:right;font-weight:700;">Transport Charges</td>
                        <td><input type="number" step="0.01" min="0" name="transport_charges" id="soTransportCharges"
                                   class="form-control so-extra-charge" style="width:120px;"
                                   value="<?php echo number_format((float) ($row['transport_charges'] ?? 0), 2, '.', ''); ?>"></td>
                    </tr>
                    <tr>
                        <td colspan="8" style="text-align:right;font-weight:700;">Freight Charges</td>
                        <td><input type="number" step="0.01" min="0" name="freight_charges" id="soFreightCharges"
                                   class="form-control so-extra-charge" style="width:120px;"
                                   value="<?php echo number_format((float) ($row['freight_charges'] ?? 0), 2, '.', ''); ?>"></td>
                    </tr>
                    <tr>
                        <td colspan="8" style="text-align:right;font-weight:700;">Grand Total</td>
                        <td><strong id="soGrandTotal"><?php echo htmlspecialchars(number_format((float) ($row['grand_total'] ?? 0), 2)); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="crm-form-section">
        <h3 class="crm-form-section-title"><i class="fa-solid fa-note-sticky"></i> Remarks &amp; Terms</h3>
        <div class="crm-row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="terms_template">Terms &amp; Conditions</label>
                    <div class="so-tpl-row">
                        <select id="terms_template" class="form-control js-select2 js-so-tpl"
                                data-target="terms_conditions" data-placeholder="Select from master (optional)…">
                            <option value="">Select from master (optional)…</option>
                            <?php foreach ($termsTemplates as $tpl): ?>
                                <option value="<?php echo (int) $tpl['id']; ?>"><?php echo htmlspecialchars($tpl['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <small class="form-help">Optional: select a template to fill the editor below, or type manually.</small>
                    <textarea id="terms_conditions" name="terms_conditions" class="form-control js-ckeditor" rows="8"
                              placeholder="Payment, delivery, warranty terms &amp; conditions"><?php
                        echo str_ireplace('</textarea>', '&lt;/textarea&gt;', (string) ($row['terms_conditions'] ?? ''));
                    ?></textarea>
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <label for="remarks">Remarks</label>
                    <?php
                        $remarksVal = (string) ($row['remarks'] ?? '');
                        if (!$isEdit && $remarksVal === '') {
                            $uName = htmlspecialchars(getUserName());
                            $uPhone = '';
                            $uid = (int) ($_SESSION['user_id'] ?? 0);
                            if ($uid > 0) {
                                $connR = getDBConnection();
                                $rp = $connR->query('SELECT phone FROM users WHERE id = ' . $uid . ' LIMIT 1');
                                if ($rp && ($rpu = $rp->fetch_assoc())) { $uPhone = htmlspecialchars(trim((string) ($rpu['phone'] ?? ''))); }
                            }
                            $lines = [];
                            if ($uName && $uName !== 'User') { $lines[] = $uName; }
                            if ($uPhone) { $lines[] = $uPhone; }
                            if ($lines) { $remarksVal = '<p>' . implode('<br>', $lines) . '</p>'; }
                        }
                    ?>
                    <textarea id="remarks" name="remarks" class="form-control js-ckeditor" rows="6"
                              placeholder="Optional remarks"><?php
                        echo str_ireplace('</textarea>', '&lt;/textarea&gt;', $remarksVal);
                    ?></textarea>
                </div>
            </div>
        </div>
    </div>
    <script>
    window.SO_TERMS_TEMPLATES = <?php echo json_encode($termsTemplates, JSON_UNESCAPED_UNICODE); ?>;
    </script>

    <div class="form-actions" style="margin-top:18px;display:flex;gap:10px;justify-content:flex-end;">
        <a href="<?php echo app_url('sales_order/index.php'); ?>" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?php echo $isEdit ? 'Update Sales Order' : 'Save Sales Order'; ?>
        </button>
    </div>
</form>

<template id="soItemRowTpl">
    <tr class="so-item-row">
        <td>
            <input type="hidden" name="product_id[]" value="0">
            <input type="hidden" name="variant_id[]" value="0">
            <span class="so-prod-name"></span>
        </td>
        <td><input type="text" name="hsn[]" class="form-control so-hsn" maxlength="40" value="" placeholder="HSN" readonly></td>
        <td><input type="text" name="unit[]" class="form-control so-unit" maxlength="40" value="" placeholder="Unit" readonly></td>
        <td><input type="number" name="qty[]" class="form-control so-qty" min="0.01" step="0.01" value="1"></td>
        <td><input type="number" name="rate[]" class="form-control so-rate" min="0" step="0.01" value="0.00"></td>
        <td><input type="text" class="form-control so-gst-rate" readonly value="0.00"></td>
        <td><input type="text" class="form-control so-tax-amount" readonly value="0.00"></td>
        <td><input type="text" class="form-control so-amount" readonly value="0.00"></td>
        <td class="text-center">
            <button type="button" class="btn-sm btn-danger so-remove-item" title="Remove">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<style>
.so-customer-preview {
    padding: 12px 14px;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #0f766e;
    border-radius: 8px;
    background: #f8fafc;
    font-size: 13px;
    line-height: 1.5;
    color: #334155;
    margin-bottom: 12px;
}
.so-prev-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    margin-bottom: 6px;
}
.so-prev-head strong { color: #0f172a; font-size: 14px; }
.so-prev-badge {
    background: #e2e8f0;
    color: #1e293b;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}
.so-prev-company { color: #0f766e; font-weight: 500; }
.so-prev-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
    color: #475569;
}
.so-prev-item i { color: #64748b; margin-right: 4px; }
.crm-form .ck-editor { width: 100%; }
.crm-form .ck-editor__editable_inline {
    min-height: 160px;
    max-height: 420px;
    overflow-y: auto;
}
#terms_conditions + .ck-editor .ck-editor__editable_inline,
.ck-editor[aria-label*="Terms"] .ck-editor__editable_inline {
    min-height: 200px;
}
.so-tpl-row {
    margin-bottom: 10px;
    max-width: 420px;
}
.so-items-table .so-hsn,
.so-items-table .so-unit {
    background-color: #f1f5f9;
    color: #475569;
    border-color: #e2e8f0;
}
.so-pd-picker {
    margin-bottom: 14px;
    padding: 12px 14px;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #0f766e;
    border-radius: 10px;
    background: #f8fafc;
    scroll-margin-bottom: 96px;
}
.so-pd-picker label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #0f172a;
}
.so-pd-picker .select2-container {
    width: 100% !important;
}
.so-pd-picker .form-help {
    display: block;
    margin-top: 6px;
    color: #64748b;
}
.crm-form {
    padding-bottom: 24px;
}
</style>


