<?php
/** @var array $row */
/** @var array $dispatchItems */
/** @var string $salesOrderNo */
/** @var bool $isEdit */
/** @var string $formError */
/** @var array $warehouses */
/** @var array $transportByOpts */
/** @var array $transporterOpts */

$stateName = '—';
if (!empty($row['state_id']) && function_exists('getMasterRow')) {
    $st = getMasterRow('states', (int) $row['state_id']);
    if ($st) {
        $stateName = (string) ($st['name'] ?? '—');
    }
}

$dispatchNo = (string) ($row['dispatch_no'] ?? '');
if ($dispatchNo === '' && empty($isEdit)) {
    $dispatchNo = generateDispatchNo();
}
?>
<main class="dashboard-main">
    <div class="page-toolbar flex-between">
        <div class="crm-breadcrumb">
            <a href="<?php echo app_url('dashboard.php'); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo app_url('dispatch/index.php'); ?>">Dispatch</a>
            <span>/</span>
            <span><?php echo $isEdit ? 'Edit Dispatch' : 'Create Dispatch'; ?></span>
        </div>
        <a href="<?php echo app_url('dispatch/index.php'); ?>" class="btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <div class="form-page-card master-form-card">
        <div class="form-page-header">
            <div class="master-list-title">
                <div class="master-list-icon" style="background:#0284c7;">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <h1><?php echo $isEdit ? 'Edit Dispatch' : 'Create Dispatch'; ?></h1>
                    <p>Dispatch after Sales Order</p>
                </div>
            </div>
        </div>

        <?php if ($formError !== ''): ?>
        <div class="alert alert-danger" style="margin:0 0 16px;"><?php echo htmlspecialchars($formError); ?></div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.toastr) {
                toastr.error(<?php echo json_encode($formError, JSON_UNESCAPED_UNICODE); ?>);
            }
        });
        </script>
        <?php endif; ?>

        <?php if (!$isEdit && $salesOrderNo !== ''): ?>
        <div class="alert" style="margin:0 0 16px;background:#ecfeff;border:1px solid #a5f3fc;color:#155e75;">
            <strong>From Sales Order:</strong> <?php echo htmlspecialchars($salesOrderNo); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo app_url('dispatch/save.php'); ?>" id="dispatchForm" class="employee-form master-form" autocomplete="off"
              data-stock-url="<?php echo htmlspecialchars(app_url('dispatch/ajax_stock.php'), ENT_QUOTES, 'UTF-8'); ?>"
              data-add-stock-url="<?php echo htmlspecialchars(app_url('dispatch/ajax_add_stock.php'), ENT_QUOTES, 'UTF-8'); ?>"
              data-today="<?php echo htmlspecialchars(dateInputValue(date('Y-m-d')), ENT_QUOTES, 'UTF-8'); ?>"
              data-is-create="<?php echo empty($isEdit) ? '1' : '0'; ?>">
            <input type="hidden" name="id" value="<?php echo (int) ($row['id'] ?? 0); ?>">
            <input type="hidden" name="sales_order_id" value="<?php echo (int) ($row['sales_order_id'] ?? 0); ?>">

            <div class="form-section">
                <h3><i class="fa-solid fa-clipboard-list"></i> Dispatch Details</h3>
                <div class="form-grid form-grid-3">
                    <div class="form-group">
                        <label for="dispatch_no">Dispatch No <span class="req">*</span></label>
                        <input type="text" id="dispatch_no" name="dispatch_no" class="form-control" readonly
                               value="<?php echo htmlspecialchars($dispatchNo); ?>"
                               placeholder="Auto">
                    </div>
                    <div class="form-group">
                        <label>Sales Order No <span class="req">*</span></label>
                        <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($salesOrderNo); ?>">
                    </div>
                    <div class="form-group">
                        <label for="dispatch_date">Dispatch Date <span class="req">*</span></label>
                        <input type="text" id="dispatch_date" name="dispatch_date" class="form-control js-date" required
                               value="<?php echo htmlspecialchars(dateInputValue($row['dispatch_date'] ?? date('Y-m-d'))); ?>"
                               placeholder="DD-MM-YYYY">
                    </div>
                    <div class="form-group">
                        <label for="expected_dispatch_date">Expected Dispatch Date</label>
                        <input type="text" id="expected_dispatch_date" name="expected_dispatch_date" class="form-control js-date"
                               value="<?php echo htmlspecialchars(dateInputValue($row['expected_dispatch_date'] ?? '')); ?>"
                               placeholder="DD-MM-YYYY">
                    </div>
                    <div class="form-group">
                        <label for="transport_by">Transport By</label>
                        <select id="transport_by" name="transport_by" class="form-control js-select2-tags">
                            <option value="">Select Transport By</option>
                            <?php
                            $tbVal = (string) ($row['transport_by'] ?? '');
                            $tbFound = false;
                            foreach ($transportByOpts as $opt):
                                $nm = (string) ($opt['name'] ?? '');
                                $sel = ($tbVal !== '' && strcasecmp($tbVal, $nm) === 0);
                                if ($sel) { $tbFound = true; }
                            ?>
                            <option value="<?php echo htmlspecialchars($nm); ?>" <?php echo $sel ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($nm); ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($tbVal !== '' && !$tbFound): ?>
                            <option value="<?php echo htmlspecialchars($tbVal); ?>" selected><?php echo htmlspecialchars($tbVal); ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transporter_detail">Transporter Detail</label>
                        <select id="transporter_detail" name="transporter_detail" class="form-control js-select2-tags">
                            <option value="">Select Transport Details</option>
                            <?php
                            $tdVal = (string) ($row['transporter_detail'] ?? '');
                            $tdFound = false;
                            foreach ($transporterOpts as $opt):
                                $nm = (string) ($opt['name'] ?? '');
                                $sel = ($tdVal !== '' && strcasecmp($tdVal, $nm) === 0);
                                if ($sel) { $tdFound = true; }
                            ?>
                            <option value="<?php echo htmlspecialchars($nm); ?>" <?php echo $sel ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($nm); ?>
                            </option>
                            <?php endforeach; ?>
                            <?php if ($tdVal !== '' && !$tdFound): ?>
                            <option value="<?php echo htmlspecialchars($tdVal); ?>" selected><?php echo htmlspecialchars($tdVal); ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="warehouse_id">Select Warehouse <span class="req">*</span></label>
                        <select id="warehouse_id" name="warehouse_id" class="form-control" required>
                            <option value="">Select Warehouse</option>
                            <?php foreach ($warehouses as $w): ?>
                            <option value="<?php echo (int) $w['id']; ?>" <?php echo ((int) ($row['warehouse_id'] ?? 0) === (int) $w['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($w['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3><i class="fa-solid fa-user"></i> Customer</h3>
                <div class="form-grid form-grid-3" style="gap:10px 18px;">
                    <div><strong>Customer:</strong> <?php echo htmlspecialchars((string) ($row['customer_name'] ?? '—')); ?></div>
                    <div><strong>Company:</strong> <?php echo htmlspecialchars((string) ($row['company_name'] ?? '—') ?: '—'); ?></div>
                    <div><strong>Phone:</strong> <?php echo htmlspecialchars((string) ($row['phone'] ?? '—') ?: '—'); ?></div>
                    <div class="span-2"><strong>Address:</strong> <?php echo htmlspecialchars((string) ($row['address'] ?? '—') ?: '—'); ?></div>
                    <div><strong>State:</strong> <?php echo htmlspecialchars($stateName); ?></div>
                    <div class="span-2"><strong>Billing Address:</strong> <?php echo nl2br(htmlspecialchars((string) ($row['billing_address'] ?? '') ?: '—')); ?></div>
                    <div class="span-2"><strong>Shipping Address:</strong> <?php echo nl2br(htmlspecialchars((string) ($row['shipping_address'] ?? '') ?: '—')); ?></div>
                </div>
            </div>

            <?php
            $whSelected = (int) ($row['warehouse_id'] ?? 0) > 0;
            $showProductsNow = !empty($isEdit) || $whSelected;
            ?>
            <div class="form-section" id="dispatchProductsSection" <?php echo $showProductsNow ? '' : 'hidden'; ?>>
                <h3><i class="fa-solid fa-boxes-stacked"></i> Products
                    <small style="font-weight:500;color:#64748b;margin-left:8px;">Partial dispatch — only remaining quantities are editable</small>
                </h3>
                <p id="dispatchWarehouseStockLabel" style="margin:0 0 10px;color:#0369a1;font-size:13px;" <?php echo $showProductsNow ? '' : 'hidden'; ?>>
                    Warehouse stock:
                    <strong id="dispatchWarehouseNameLabel"><?php
                        $whLabel = '—';
                        if ($whSelected) {
                            foreach ($warehouses as $w) {
                                if ((int) $w['id'] === (int) ($row['warehouse_id'] ?? 0)) {
                                    $whLabel = (string) ($w['name'] ?? '—');
                                    break;
                                }
                            }
                        }
                        echo htmlspecialchars($whLabel);
                    ?></strong>
                </p>
                <?php if (!empty($dispatchProgress) && (float) ($dispatchProgress['dispatched'] ?? 0) > 0): ?>
                <p style="margin:0 0 10px;color:#6b21a8;font-size:13px;">
                    Already dispatched: <strong><?php echo htmlspecialchars(rtrim(rtrim(number_format((float) $dispatchProgress['dispatched'], 3, '.', ''), '0'), '.')); ?></strong>
                    / Ordered: <strong><?php echo htmlspecialchars(rtrim(rtrim(number_format((float) $dispatchProgress['ordered'], 3, '.', ''), '0'), '.')); ?></strong>
                    · Remaining: <strong><?php echo htmlspecialchars(rtrim(rtrim(number_format((float) $dispatchProgress['remaining'], 3, '.', ''), '0'), '.')); ?></strong>
                </p>
                <?php endif; ?>
                <div class="table-wrap">
                    <table class="data-table" id="dispatchItemsTable" style="width:100%">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th style="width:70px;">Unit</th>
                                <th style="width:80px;">Ordered</th>
                                <th style="width:70px;">Done</th>
                                <th style="width:140px;">Current Stock</th>
                                <th style="width:110px;">Dispatch Qty</th>
                                <th style="width:100px;">Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($dispatchItems === []): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;color:#64748b;">No remaining qty — Sales Order fully dispatched.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($dispatchItems as $it): ?>
                            <?php
                                $orderedQty = (float) ($it['ordered_qty'] ?? $it['qty'] ?? 0);
                                $doneQty = (float) ($it['dispatched_qty'] ?? 0);
                                $remainQty = (float) ($it['remaining_qty'] ?? $it['qty'] ?? 0);
                                $fmt = static function ($n) {
                                    return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
                                };
                                $pid = (int) ($it['product_id'] ?? 0);
                                $vid = (int) ($it['variant_id'] ?? 0);
                            ?>
                            <tr class="js-dispatch-item-row"
                                data-product-id="<?php echo $pid; ?>"
                                data-variant-id="<?php echo $vid; ?>"
                                data-product-name="<?php echo htmlspecialchars((string) ($it['product_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <td>
                                    <input type="hidden" name="sales_order_item_id[]" value="<?php echo (int) ($it['sales_order_item_id'] ?? $it['id'] ?? 0); ?>">
                                    <input type="hidden" name="product_id[]" value="<?php echo $pid; ?>">
                                    <input type="hidden" name="variant_id[]" value="<?php echo $vid; ?>">
                                    <input type="hidden" name="product_name[]" value="<?php echo htmlspecialchars((string) ($it['product_name'] ?? '')); ?>">
                                    <input type="hidden" name="hsn[]" value="<?php echo htmlspecialchars((string) ($it['hsn'] ?? '')); ?>">
                                    <input type="hidden" name="unit[]" value="<?php echo htmlspecialchars((string) ($it['unit'] ?? '')); ?>">
                                    <input type="hidden" name="rate[]" value="<?php echo htmlspecialchars((string) ($it['rate'] ?? 0)); ?>">
                                    <?php echo htmlspecialchars((string) ($it['product_name'] ?? '—')); ?>
                                </td>
                                <td><?php echo htmlspecialchars((string) ($it['unit'] ?? '—') ?: '—'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($fmt($orderedQty)); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($fmt($doneQty)); ?></td>
                                <td class="text-center js-current-stock" data-stock="NaN">
                                    <div style="display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap;">
                                        <span class="js-stock-label" style="color:#94a3b8;">—</span>
                                        <button type="button" class="btn-secondary js-add-stock-btn" hidden
                                                style="padding:2px 8px;font-size:11px;line-height:1.3;"
                                                title="Add stock for this product">
                                            <i class="fa-solid fa-plus"></i> Add
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" max="<?php echo htmlspecialchars((string) $remainQty); ?>"
                                           name="qty[]" class="form-control js-dispatch-qty"
                                           value="<?php echo htmlspecialchars($fmt($remainQty)); ?>"
                                           <?php echo $showProductsNow ? 'required' : 'disabled'; ?>
                                           title="Max remaining: <?php echo htmlspecialchars($fmt($remainQty)); ?>">
                                </td>
                                <td><?php echo htmlspecialchars(number_format((float) ($it['rate'] ?? 0), 2)); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-section">
                <h3><i class="fa-solid fa-comment"></i> Remarks</h3>
                <div class="form-group full">
                    <textarea id="remarks" name="remarks" class="form-control js-ckeditor" rows="6"><?php
                        echo str_ireplace('</textarea>', '&lt;/textarea&gt;', (string) ($row['remarks'] ?? ''));
                    ?></textarea>
                </div>
            </div>

            <div class="form-actions" style="justify-content:center;gap:10px;">
                <button type="submit" class="btn-primary"><i class="fa-solid fa-check"></i> Submit</button>
                <a href="<?php echo app_url('dispatch/index.php'); ?>" class="btn-secondary">Back</a>
            </div>
        </form>
    </div>
</main>

<?php if (empty($isEdit)): ?>
<div class="confirm-modal is-brand" id="dispatchAddStockModal" hidden aria-hidden="true" role="dialog" aria-labelledby="dispatchAddStockTitle">
    <div class="confirm-modal-backdrop" data-close-add-stock></div>
    <div class="confirm-modal-box is-followup-modal" style="max-width:520px;">
        <div class="fu-modal-head">
            <div class="fu-modal-title-wrap">
                <div class="fu-modal-icon" style="background:#0369a1;"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div>
                    <h3 id="dispatchAddStockTitle">Add Stock</h3>
                    <p class="fu-modal-sub" id="dispatchAddStockSub">Warehouse product stock entry</p>
                </div>
            </div>
            <button type="button" class="fu-modal-close" data-close-add-stock aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="dispatchAddStockForm" autocomplete="off">
            <input type="hidden" name="warehouse_id" id="addStockWarehouseId" value="">
            <input type="hidden" name="product_id" id="addStockProductId" value="">
            <input type="hidden" name="variant_id" id="addStockVariantId" value="0">
            <div class="fu-modal-info" id="dispatchAddStockInfo"></div>
            <div class="fu-modal-grid" style="grid-template-columns:1fr 1fr;">
                <div class="form-group">
                    <label for="addStockQty">Quantity <span class="req">*</span></label>
                    <input type="number" step="0.001" min="0.001" id="addStockQty" name="quantity" class="form-control" required placeholder="Enter Quantity">
                </div>
                <div class="form-group">
                    <label for="addStockDate">Date <span class="req">*</span></label>
                    <input type="text" id="addStockDate" name="entry_date" class="form-control js-date" required placeholder="DD-MM-YYYY">
                </div>
                <div class="form-group fu-modal-span-2">
                    <label for="addStockRemark">Remark</label>
                    <textarea id="addStockRemark" name="remark" class="form-control" rows="2" placeholder="Enter Remark"></textarea>
                </div>
            </div>
            <div class="confirm-modal-actions fu-modal-actions">
                <button type="button" class="btn-secondary" data-close-add-stock>Cancel</button>
                <button type="submit" class="btn-primary" id="addStockSubmitBtn" style="background:#16a34a;border-color:#16a34a;">
                    <i class="fa-solid fa-check"></i> Add Stock
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
