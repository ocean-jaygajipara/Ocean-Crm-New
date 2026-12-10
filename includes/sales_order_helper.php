<?php
/**
 * Sales Order helper — CRUD + items + list AJAX
 */

/**
 * Reuse quotation HTML sanitizer.
 */
if (!function_exists('sanitizeQuotationHtml')) {
    require_once __DIR__ . '/quotation_helper.php';
}

function ensureSalesOrderTables($conn = null)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!function_exists('syncDatabase')) {
        require_once __DIR__ . '/dbsync.php';
    }
    syncDatabase($conn, false);
}

function generateSalesOrderNo($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    ensureSalesOrderTables($conn);
    if (!function_exists('getSalesOrderNoPrefix')) {
        require_once __DIR__ . '/settings.php';
    }
    $code = getSalesOrderNoPrefix();
    $year = date('Y');
    $prefix = $code . '-' . $year . '-';
    $likeEsc = $conn->real_escape_string($prefix . '%');
    $res = $conn->query(
        "SELECT sales_order_no FROM sales_order WHERE sales_order_no LIKE '{$likeEsc}' ORDER BY id DESC LIMIT 1"
    );
    $last = ($res && ($r = $res->fetch_assoc())) ? $r : null;
    $next = 1;
    if ($last && preg_match('/(\d+)$/', (string) ($last['sales_order_no'] ?? ''), $m)) {
        $next = ((int) $m[1]) + 1;
    }
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

/**
 * Active customers for quotation dropdown.
 * @return array<int, array{label:string,name:string,company:string,phone:string,code:string}>
 */
function getSalesOrderCustomerOptions()
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    if (!function_exists('ensureCustomerTables')) {
        require_once __DIR__ . '/customer_helper.php';
    }
    ensureCustomerTables($conn);

    $out = [];
    $res = $conn->query(
        "SELECT c.id, c.customer_code, c.customer_name, c.company_name, c.contact_person, c.gstin,
                c.phone, c.whatsapp, c.email, c.address, c.billing_address, c.shipping_address,
                c.state_id, ci.name AS city_name, st.name AS state_name
         FROM customers c
         LEFT JOIN master_cities ci ON ci.id = c.city_id
         LEFT JOIN master_states st ON st.id = c.state_id
         WHERE c.status = 'active'
         ORDER BY c.customer_name ASC, c.id DESC
         LIMIT 5000"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $name = trim((string) ($row['customer_name'] ?? ''));
            $code = trim((string) ($row['customer_code'] ?? ''));
            $company = trim((string) ($row['company_name'] ?? ''));
            $contact = trim((string) ($row['contact_person'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            $whatsapp = trim((string) ($row['whatsapp'] ?? ''));
            if ($phone === '') {
                $phone = $whatsapp;
            }
            $locParts = array_filter([
                trim((string) ($row['city_name'] ?? '')),
                trim((string) ($row['state_name'] ?? '')),
            ]);
            $location = implode(', ', $locParts);
            $label = $name !== '' ? $name : ('#' . $id);
            if ($code !== '') {
                $label .= ' (' . $code . ')';
            }
            $out[$id] = [
                'label'            => $label,
                'name'             => $name,
                'company'          => $company,
                'contact'          => $contact,
                'gstin'            => trim((string) ($row['gstin'] ?? '')),
                'phone'            => $phone,
                'whatsapp'         => $whatsapp,
                'email'            => trim((string) ($row['email'] ?? '')),
                'address'          => trim((string) ($row['address'] ?? '')),
                'billing_address'  => trim((string) ($row['billing_address'] ?? '')),
                'shipping_address' => trim((string) ($row['shipping_address'] ?? '')),
                'location'         => $location,
                'code'             => $code,
                'state_id'         => (int) ($row['state_id'] ?? 0),
            ];
        }
    }
    return $out;
}

function getSalesOrderProductOptions()
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $out = [];

    // Build SELECT only from columns that exist (older DBs may miss hsn/gst/description)
    $cols = function_exists('dbTableColumns') ? dbTableColumns($conn, 'master_products') : [];
    if ($cols === []) {
        $cols = ['id', 'name', 'code', 'hsn', 'unit', 'price', 'gst_rate', 'description'];
    }
    $want = ['id', 'name', 'code', 'hsn', 'unit', 'price', 'gst_rate', 'description'];
    $select = [];
    foreach ($want as $c) {
        if (in_array($c, $cols, true)) {
            $select[] = '`' . $c . '`';
        }
    }
    if (!in_array('id', $cols, true) || !in_array('name', $cols, true)) {
        return $out;
    }

    $sql = 'SELECT ' . implode(', ', $select)
        . " FROM master_products WHERE status = 'active' ORDER BY name ASC";
    $res = $conn->query($sql);
    if (!$res) {
        // Fallback: minimal columns
        $res = $conn->query(
            "SELECT id, name, code FROM master_products WHERE status = 'active' ORDER BY name ASC"
        );
    }
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $label = (string) $row['name'];
            $code = trim((string) ($row['code'] ?? ''));
            if ($code !== '') {
                $label .= ' (' . $code . ')';
            }
            $out[(int) $row['id']] = [
                'label'       => $label,
                'name'        => (string) $row['name'],
                'hsn'         => trim((string) ($row['hsn'] ?? '')),
                'unit'        => trim((string) ($row['unit'] ?? '')),
                'price'       => (float) ($row['price'] ?? 0),
                'gst_rate'    => (float) ($row['gst_rate'] ?? 0),
                'description' => trim((string) ($row['description'] ?? '')),
                'variants'    => [],
            ];
        }
    }
    if ($out !== [] && function_exists('dbTableExists') && dbTableExists($conn, 'master_product_variants')) {
        $vRes = $conn->query(
            "SELECT id, product_id, name, code, price
             FROM master_product_variants
             WHERE status = 'active'
             ORDER BY sort_order ASC, id ASC"
        );
        if ($vRes) {
            while ($vr = $vRes->fetch_assoc()) {
                $pid = (int) ($vr['product_id'] ?? 0);
                if (!isset($out[$pid])) {
                    continue;
                }
                $out[$pid]['variants'][] = [
                    'id'    => (int) $vr['id'],
                    'name'  => trim((string) ($vr['name'] ?? '')),
                    'code'  => trim((string) ($vr['code'] ?? '')),
                    'price' => (float) ($vr['price'] ?? 0),
                ];
            }
        }
    }
    return $out;
}

function getSalesOrderRow($id)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $res = $conn->query('SELECT * FROM sales_order WHERE id = ' . $id . ' LIMIT 1');
    return ($res && ($row = $res->fetch_assoc())) ? $row : null;
}

function getSalesOrderItems($salesOrderId)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $salesOrderId = (int) $salesOrderId;
    $rows = [];
    if ($salesOrderId <= 0) {
        return $rows;
    }
    $res = $conn->query(
        'SELECT product_id, variant_id, product_name, hsn, unit, qty, rate, amount, gst_rate, tax_amount
         FROM sales_order_items
         WHERE sales_order_id = ' . $salesOrderId . '
         ORDER BY sort_order ASC, id ASC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                'product_id'   => (int) ($row['product_id'] ?? 0),
                'variant_id'   => (int) ($row['variant_id'] ?? 0),
                'product_name' => (string) ($row['product_name'] ?? ''),
                'hsn'          => (string) ($row['hsn'] ?? ''),
                'unit'         => (string) ($row['unit'] ?? ''),
                'qty'          => (float) ($row['qty'] ?? 1),
                'rate'         => (float) ($row['rate'] ?? 0),
                'amount'       => (float) ($row['amount'] ?? 0),
                'gst_rate'     => (float) ($row['gst_rate'] ?? 0),
                'tax_amount'   => (float) ($row['tax_amount'] ?? 0),
            ];
        }
    }
    return $rows;
}

/**
 * Edit only while sales order status is Pending.
 */
function isSalesOrderPendingStatus($salesStatusId)
{
    $salesStatusId = (int) $salesStatusId;
    if ($salesStatusId <= 0) {
        return true;
    }
    if (!function_exists('getSalesStatusRows')) {
        require_once __DIR__ . '/master_helper.php';
    }
    $rows = getSalesStatusRows('sales_order');
    $name = strtolower(trim((string) ($rows[$salesStatusId]['name'] ?? '')));
    return $name === '' || $name === 'pending';
}

function saveSalesOrderItems($salesOrderId, array $data, $userId = 0)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $salesOrderId = (int) $salesOrderId;
    $userId = (int) $userId;
    if ($salesOrderId <= 0) {
        return 0.0;
    }

    $conn->query('DELETE FROM sales_order_items WHERE sales_order_id = ' . $salesOrderId);

    $productIds = $data['product_id'] ?? [];
    $variantIds = $data['variant_id'] ?? [];
    $hsns = $data['hsn'] ?? [];
    $units = $data['unit'] ?? [];
    $qtys = $data['qty'] ?? [];
    $rates = $data['rate'] ?? [];
    if (!is_array($productIds)) {
        $productIds = [];
    }

    $productMap = getSalesOrderProductOptions();
    $custStateId = 0;
    $quoRow = getSalesOrderRow($salesOrderId);
    if ($quoRow) {
        $custStateId = (int) ($quoRow['state_id'] ?? 0);
    }
    $applyGst = !isset($data['apply_gst']) || (string) $data['apply_gst'] === '1';
    $taxEnabled = $applyGst;

    $subtotal = 0.0;
    $taxTotal = 0.0;
    $sort = 0;
    foreach ($productIds as $i => $pid) {
        $pid = (int) $pid;
        if ($pid <= 0) {
            continue;
        }
        $vid = isset($variantIds[$i]) ? (int) $variantIds[$i] : 0;
        $variantRow = null;
        if ($vid > 0 && isset($productMap[$pid]['variants'])) {
            foreach ($productMap[$pid]['variants'] as $vr) {
                if ((int) $vr['id'] === $vid) {
                    $variantRow = $vr;
                    break;
                }
            }
        }
        $qty = isset($qtys[$i]) ? (float) $qtys[$i] : 1;
        if ($qty <= 0) {
            $qty = 1;
        }
        $rate = isset($rates[$i]) ? (float) $rates[$i] : 0;
        if ($rate < 0) {
            $rate = 0;
        }
        if ($rate <= 0) {
            if ($variantRow !== null && (float) ($variantRow['price'] ?? 0) > 0) {
                $rate = (float) $variantRow['price'];
            } elseif (isset($productMap[$pid])) {
                $rate = (float) ($productMap[$pid]['price'] ?? 0);
            }
        }
        $amount = round($qty * $rate, 2);
        $subtotal += $amount;
        $gstRate = isset($productMap[$pid]) ? (float) ($productMap[$pid]['gst_rate'] ?? 0) : 0;
        $taxAmount = ($taxEnabled && $gstRate > 0) ? round($amount * $gstRate / 100, 2) : 0;
        $taxTotal += $taxAmount;
        $pName = isset($productMap[$pid]) ? (string) $productMap[$pid]['name'] : '';
        if ($variantRow !== null && $variantRow['name'] !== '') {
            $pName .= ' — ' . $variantRow['name'];
        }
        $hsn = isset($hsns[$i]) ? trim((string) $hsns[$i]) : '';
        if ($hsn === '' && isset($productMap[$pid])) {
            $hsn = (string) ($productMap[$pid]['hsn'] ?? '');
        }
        $unit = isset($units[$i]) ? trim((string) $units[$i]) : '';
        if ($unit === '' && isset($productMap[$pid])) {
            $unit = (string) ($productMap[$pid]['unit'] ?? '');
        }
        $conn->query(
            'INSERT INTO sales_order_items
             (sales_order_id, product_id, variant_id, product_name, hsn, unit, qty, rate, amount, gst_rate, tax_amount, sort_order, created_by, updated_by)
             VALUES ('
            . $salesOrderId . ', ' . $pid . ', ' . $vid . ', \'' . $conn->real_escape_string($pName) . '\', \''
            . $conn->real_escape_string($hsn) . '\', \''
            . $conn->real_escape_string($unit) . '\', '
            . number_format($qty, 2, '.', '') . ', '
            . number_format($rate, 2, '.', '') . ', '
            . number_format($amount, 2, '.', '') . ', '
            . number_format($gstRate, 2, '.', '') . ', '
            . number_format($taxAmount, 2, '.', '') . ', '
            . (int) $sort . ', ' . $userId . ', ' . $userId . ')'
        );
        $sort++;
    }

    $transportCharges = 0.0;
    $freightCharges = 0.0;
    if ($quoRow) {
        $transportCharges = (float) ($quoRow['transport_charges'] ?? 0);
        $freightCharges = (float) ($quoRow['freight_charges'] ?? 0);
    }
    $grandTotal = round($subtotal + $taxTotal + $transportCharges + $freightCharges, 2);
    $conn->query(
        'UPDATE sales_order SET subtotal = ' . number_format($subtotal, 2, '.', '')
        . ', tax_total = ' . number_format($taxTotal, 2, '.', '')
        . ', grand_total = ' . number_format($grandTotal, 2, '.', '')
        . ', updated_by = ' . $userId
        . ' WHERE id = ' . $salesOrderId
    );

    return $subtotal;
}

function softDeleteSalesOrder($id)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $id = (int) $id;
    $deletedBy = auditUserId();
    $ok = $conn->query(
        "UPDATE sales_order
         SET status = 'inactive', deleted_at = NOW(), deleted_by = " . (int) $deletedBy . "
         WHERE id = " . (int) $id . " AND status = 'active'"
    );
    return $ok && (int) $conn->affected_rows > 0;
}

function restoreSalesOrder($id)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $id = (int) $id;
    $updatedBy = auditUserId();
    $ok = $conn->query(
        "UPDATE sales_order
         SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = " . (int) $updatedBy . "
         WHERE id = " . (int) $id . " AND status = 'inactive'"
    );
    return $ok && (int) $conn->affected_rows > 0;
}

function canAccessSalesOrderRecord(array $row)
{
    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (isAdmin()) {
        return true;
    }
    if (function_exists('canAccess') && canAccess('sales_order', 'all_data')) {
        return true;
    }
    if (function_exists('canAccess') && !canAccess('sales_order', 'personal_data')) {
        return false;
    }
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return false;
    }
    return (int) ($row['created_by'] ?? 0) === $uid;
}

/**
 * Prefill sales order form from an active quotation (Convert Quotation → SO).
 *
 * @return array{row:array,items:array,quotation_no:string}|null
 */
function getSalesOrderPrefillFromQuotation($quotationId)
{
    if (!function_exists('getQuotationRow')) {
        require_once __DIR__ . '/quotation_helper.php';
    }
    $quotationId = (int) $quotationId;
    if ($quotationId <= 0) {
        return null;
    }
    $q = getQuotationRow($quotationId);
    if (!$q || !dbIsStatusActive($q['status'] ?? 0)) {
        return null;
    }
    if (function_exists('canAccessQuotationRecord') && !canAccessQuotationRecord($q)) {
        return null;
    }

    $items = getQuotationItems($quotationId);
    $row = [
        'id'                  => 0,
        'sales_order_no'      => '',
        'sales_order_date'    => date('Y-m-d'),
        'inquiry_id'          => (int) ($q['inquiry_id'] ?? 0),
        'quotation_id'        => $quotationId,
        'customer_id'         => (int) ($q['customer_id'] ?? 0),
        'gstin'               => (string) ($q['gstin'] ?? ''),
        'apply_gst'           => (string) ((int) ($q['apply_gst'] ?? 1)),
        'billing_address'     => (string) ($q['billing_address'] ?? ''),
        'shipping_address'    => (string) ($q['shipping_address'] ?? ''),
        'transport_by'        => (string) ($q['transport_by'] ?? ''),
        'transporter_detail'  => (string) ($q['transporter_detail'] ?? ''),
        'transport_charges'   => (float) ($q['transport_charges'] ?? 0),
        'freight_charges'     => (float) ($q['freight_charges'] ?? 0),
        'terms_conditions'    => (string) ($q['terms_conditions'] ?? ''),
        'remarks'             => (string) ($q['remarks'] ?? ''),
        'tax_total'           => (float) ($q['tax_total'] ?? 0),
        'grand_total'         => (float) ($q['grand_total'] ?? 0),
    ];

    $soItems = [];
    foreach ($items as $it) {
        $soItems[] = [
            'product_id'   => (int) ($it['product_id'] ?? 0),
            'variant_id'   => (int) ($it['variant_id'] ?? 0),
            'product_name' => (string) ($it['product_name'] ?? ''),
            'hsn'          => (string) ($it['hsn'] ?? ''),
            'unit'         => (string) ($it['unit'] ?? ''),
            'qty'          => (float) ($it['qty'] ?? 1),
            'rate'         => (float) ($it['rate'] ?? 0),
            'amount'       => (float) ($it['amount'] ?? 0),
            'gst_rate'     => (float) ($it['gst_rate'] ?? 0),
            'tax_amount'   => (float) ($it['tax_amount'] ?? 0),
        ];
    }

    return [
        'row'           => $row,
        'items'         => $soItems,
        'quotation_no'  => (string) ($q['quotation_no'] ?? ''),
    ];
}

/**
 * Latest active sales order linked to a quotation (if any).
 */
function getSalesOrderIdByQuotation($quotationId)
{
    $list = getSalesOrdersByQuotation($quotationId, true);
    return $list !== [] ? (int) ($list[0]['id'] ?? 0) : 0;
}

/**
 * Sales orders created from a quotation (conversion history).
 * Quotation items stay unchanged — SO edits never write back.
 *
 * @return list<array{id:int,sales_order_no:string,sales_order_date:string,grand_total:float,item_count:int,status:string}>
 */
function getSalesOrdersByQuotation($quotationId, $activeOnly = false)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $quotationId = (int) $quotationId;
    $out = [];
    if ($quotationId <= 0) {
        return $out;
    }
    $statusSql = $activeOnly ? " AND so.status = 'active'" : '';
    $res = $conn->query(
        "SELECT so.id, so.sales_order_no, so.sales_order_date, so.grand_total, so.status,
                (SELECT COUNT(*) FROM sales_order_items soi WHERE soi.sales_order_id = so.id) AS item_count
         FROM sales_order so
         WHERE so.quotation_id = " . $quotationId . $statusSql . "
         ORDER BY so.id DESC
         LIMIT 100"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = [
                'id'               => (int) ($row['id'] ?? 0),
                'sales_order_no'   => (string) ($row['sales_order_no'] ?? ''),
                'sales_order_date' => (string) ($row['sales_order_date'] ?? ''),
                'grand_total'      => (float) ($row['grand_total'] ?? 0),
                'item_count'       => (int) ($row['item_count'] ?? 0),
                'status'           => (string) ($row['status'] ?? ''),
            ];
        }
    }
    return $out;
}

function saveSalesOrder(array $data, $id = 0, $userId = 0)
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    if (!function_exists('isSalesOrderNoAuto')) {
        require_once __DIR__ . '/settings.php';
    }
    if (!function_exists('parseDateInput') && file_exists(__DIR__ . '/date_helper.php')) {
        require_once __DIR__ . '/date_helper.php';
    }

    $id = (int) $id;
    $userId = (int) $userId;
    $actingUserId = $userId > 0 ? $userId : auditUserId();
    $isCreate = ($id <= 0);

    if (!$isCreate) {
        $existingLock = getSalesOrderRow($id);
        if (!$existingLock || !dbIsStatusActive($existingLock['status'] ?? 0)) {
            return ['ok' => false, 'error' => 'Sales Order not found.', 'id' => $id];
        }
        if (!isSalesOrderPendingStatus((int) ($existingLock['sales_status_id'] ?? 0))) {
            return ['ok' => false, 'error' => 'Only Pending sales orders can be edited.', 'id' => $id];
        }
    }

    $quotationNo = trim((string) ($data['sales_order_no'] ?? ''));
    $rawDate = trim((string) ($data['sales_order_date'] ?? ''));
    $quotationDate = $rawDate;
    if ($rawDate !== '' && function_exists('parseDateInput')) {
        $parsed = parseDateInput($rawDate);
        if ($parsed) {
            $quotationDate = $parsed;
        }
    }
    if ($quotationDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $quotationDate)) {
        $quotationDate = date('Y-m-d');
    }

    $inquiryId = (int) ($data['inquiry_id'] ?? 0);
    $quotationId = (int) ($data['quotation_id'] ?? 0);
    $customerId = (int) ($data['customer_id'] ?? 0);
    $transportBy = trim((string) ($data['transport_by'] ?? ''));
    $transporterDetail = trim((string) ($data['transporter_detail'] ?? ''));
    $transportCharges = round((float) ($data['transport_charges'] ?? 0), 2);
    $freightCharges = round((float) ($data['freight_charges'] ?? 0), 2);
    $termsConditions = sanitizeQuotationHtml($data['terms_conditions'] ?? '');
    $remarks = sanitizeQuotationHtml($data['remarks'] ?? '');

    if ($customerId <= 0) {
        return ['ok' => false, 'error' => 'Please select a Customer.', 'id' => $id];
    }

    if (!function_exists('getCustomerRow')) {
        require_once __DIR__ . '/customer_helper.php';
    }
    $cust = getCustomerRow($customerId);
    if (!$cust || !dbIsStatusActive($cust['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Selected customer not found or inactive.', 'id' => $id];
    }

    $customerName = trim((string) ($cust['customer_name'] ?? ''));
    if ($customerName === '') {
        return ['ok' => false, 'error' => 'Selected customer has no name.', 'id' => $id];
    }
    $companyName = trim((string) ($cust['company_name'] ?? ''));
    $gstin = strtoupper(trim((string) ($data['gstin'] ?? '')));
    if ($gstin === '' && $id <= 0) {
        $gstin = strtoupper(trim((string) ($cust['gstin'] ?? '')));
    }
    $applyGst = (!isset($data['apply_gst']) || (string) $data['apply_gst'] === '1') ? 1 : 0;
    $email = trim((string) ($cust['email'] ?? ''));
    $phone = trim((string) ($cust['phone'] ?? ''));
    $whatsapp = trim((string) ($cust['whatsapp'] ?? ''));
    $countryId = (int) ($cust['country_id'] ?? 0);
    $stateId = (int) ($cust['state_id'] ?? 0);
    $cityId = (int) ($cust['city_id'] ?? 0);
    $areaId = (int) ($cust['area_id'] ?? 0);
    $address = trim((string) ($cust['address'] ?? ''));
    $billingAddress = trim((string) ($data['billing_address'] ?? ''));
    $shippingAddress = trim((string) ($data['shipping_address'] ?? ''));
    if ($billingAddress === '' && $id <= 0) {
        $billingAddress = trim((string) ($cust['billing_address'] ?? ''));
        if ($billingAddress === '') {
            $billingAddress = $address;
        }
    }
    if ($shippingAddress === '' && $id <= 0) {
        $shippingAddress = trim((string) ($cust['shipping_address'] ?? ''));
        if ($shippingAddress === '') {
            $shippingAddress = $billingAddress !== '' ? $billingAddress : $address;
        }
    }
    if ($inquiryId <= 0) {
        $inquiryId = (int) ($cust['inquiry_id'] ?? 0);
    }

    $auto = isSalesOrderNoAuto();
    if ($id <= 0) {
        // Use form-shown number when free (blocks double-submit creating 2 SOs)
        $needGenerate = ($quotationNo === '');
        if (!$needGenerate) {
            $chk = $conn->query(
                "SELECT id FROM sales_order WHERE sales_order_no = '" . $conn->real_escape_string($quotationNo) . "' LIMIT 1"
            );
            if ($chk && $chk->fetch_assoc()) {
                $needGenerate = true;
            }
        }
        if ($needGenerate && ($auto || $quotationNo === '')) {
            $quotationNo = generateSalesOrderNo($conn);
        }
    } else {
        $existing = getSalesOrderRow($id);
        if (!$existing) {
            return ['ok' => false, 'error' => 'Sales Order not found.', 'id' => $id];
        }
        if ($auto) {
            $quotationNo = (string) ($existing['sales_order_no'] ?? $quotationNo);
        } elseif ($quotationNo === '') {
            $quotationNo = (string) ($existing['sales_order_no'] ?? '');
        }
    }

    if ($quotationNo === '') {
        return ['ok' => false, 'error' => 'Sales Order No is required.', 'id' => $id];
    }

    $dup = $conn->query(
        "SELECT id FROM sales_order WHERE sales_order_no = '" . $conn->real_escape_string($quotationNo) . "'"
        . ($id > 0 ? ' AND id <> ' . $id : '')
        . ' LIMIT 1'
    );
    if ($dup && $dup->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Sales Order No already exists.', 'id' => $id];
    }

    $productIds = $data['product_id'] ?? [];
    if (!is_array($productIds)) {
        $productIds = [];
    }
    $hasItems = false;
    foreach ($productIds as $pid) {
        if ((int) $pid > 0) { $hasItems = true; break; }
    }
    if (!$hasItems) {
        return ['ok' => false, 'error' => 'Please add at least one product item.', 'id' => $id];
    }

    if ($id > 0) {
        $ok = $conn->query(
            "UPDATE sales_order SET
                sales_order_no = '" . $conn->real_escape_string($quotationNo) . "',
                sales_order_date = '" . $conn->real_escape_string($quotationDate) . "',
                inquiry_id = " . $inquiryId . ",
                quotation_id = " . $quotationId . ",
                customer_id = " . $customerId . ",
                customer_name = '" . $conn->real_escape_string($customerName) . "',
                company_name = '" . $conn->real_escape_string($companyName) . "',
                gstin = '" . $conn->real_escape_string($gstin) . "',
                apply_gst = " . $applyGst . ",
                email = '" . $conn->real_escape_string($email) . "',
                phone = '" . $conn->real_escape_string($phone) . "',
                whatsapp = '" . $conn->real_escape_string($whatsapp) . "',
                country_id = " . $countryId . ",
                state_id = " . $stateId . ",
                city_id = " . $cityId . ",
                area_id = " . $areaId . ",
                address = '" . $conn->real_escape_string($address) . "',
                billing_address = '" . $conn->real_escape_string($billingAddress) . "',
                shipping_address = '" . $conn->real_escape_string($shippingAddress) . "',
                transport_by = '" . $conn->real_escape_string($transportBy) . "',
                transporter_detail = '" . $conn->real_escape_string($transporterDetail) . "',
                transport_charges = " . number_format($transportCharges, 2, '.', '') . ",
                freight_charges = " . number_format($freightCharges, 2, '.', '') . ",
                terms_conditions = '" . $conn->real_escape_string($termsConditions) . "',
                remarks = '" . $conn->real_escape_string($remarks) . "',
                updated_by = " . $actingUserId . "
             WHERE id = " . $id
        );
        if (!$ok) {
            return ['ok' => false, 'error' => 'Failed to update sales order.', 'id' => $id];
        }
    } else {
        if (!function_exists('getDefaultSalesStatusId')) {
            require_once __DIR__ . '/master_helper.php';
        }
        $defaultSoStatusId = (int) getDefaultSalesStatusId('sales_order');
        $ok = $conn->query(
            "INSERT INTO sales_order
             (sales_order_no, sales_order_date, inquiry_id, quotation_id, customer_id, customer_name, company_name, gstin, apply_gst,
              email, phone, whatsapp, country_id, state_id, city_id, area_id, address,
              billing_address, shipping_address, transport_by, transporter_detail,
              transport_charges, freight_charges, terms_conditions, remarks,
              subtotal, grand_total, sales_status_id, status, created_by, updated_by)
             VALUES (
                '" . $conn->real_escape_string($quotationNo) . "',
                '" . $conn->real_escape_string($quotationDate) . "',
                " . $inquiryId . ",
                " . $quotationId . ",
                " . $customerId . ",
                '" . $conn->real_escape_string($customerName) . "',
                '" . $conn->real_escape_string($companyName) . "',
                '" . $conn->real_escape_string($gstin) . "',
                " . $applyGst . ",
                '" . $conn->real_escape_string($email) . "',
                '" . $conn->real_escape_string($phone) . "',
                '" . $conn->real_escape_string($whatsapp) . "',
                " . $countryId . ",
                " . $stateId . ",
                " . $cityId . ",
                " . $areaId . ",
                '" . $conn->real_escape_string($address) . "',
                '" . $conn->real_escape_string($billingAddress) . "',
                '" . $conn->real_escape_string($shippingAddress) . "',
                '" . $conn->real_escape_string($transportBy) . "',
                '" . $conn->real_escape_string($transporterDetail) . "',
                " . number_format($transportCharges, 2, '.', '') . ",
                " . number_format($freightCharges, 2, '.', '') . ",
                '" . $conn->real_escape_string($termsConditions) . "',
                '" . $conn->real_escape_string($remarks) . "',
                0, 0, " . $defaultSoStatusId . ", 'active',
                " . $actingUserId . ",
                " . $actingUserId . "
             )"
        );
        if (!$ok) {
            return ['ok' => false, 'error' => 'Failed to create sales order.', 'id' => 0];
        }
        $id = (int) $conn->insert_id;
    }

    $total = saveSalesOrderItems($id, $data, $actingUserId);

    if ($gstin !== '' && $customerId > 0) {
        $conn->query(
            "UPDATE customers SET gstin = '" . $conn->real_escape_string($gstin) . "', updated_by = " . $actingUserId
            . ' WHERE id = ' . $customerId
        );
    }

    // First-time create from quotation → mark quotation Order Generated
    if ($isCreate && $quotationId > 0) {
        if (!function_exists('markQuotationOrderGenerated')) {
            require_once __DIR__ . '/quotation_helper.php';
        }
        markQuotationOrderGenerated($quotationId, $actingUserId);
    }

    return [
        'ok'          => true,
        'id'          => $id,
        'sales_order_no'=> $quotationNo,
        'grand_total' => $total,
    ];
}

function updateSalesOrderSalesStatus($salesOrderId, $statusId, $userId = 0)
{
    $salesOrderId = (int) $salesOrderId;
    $statusId = (int) $statusId;
    if ($salesOrderId <= 0 || $statusId <= 0) {
        return ['ok' => false, 'error' => 'Invalid request.', 'message' => 'Invalid request.'];
    }
    if (!function_exists('getNextSalesStatus')) {
        require_once __DIR__ . '/master_helper.php';
    }
    $row = getSalesOrderRow($salesOrderId);
    if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Sales Order not found.', 'message' => 'Sales Order not found.'];
    }
    $currentId = (int) ($row['sales_status_id'] ?? 0);
    $next = getNextSalesStatus('sales_order', $currentId);
    if (!$next || (int) ($next['id'] ?? 0) !== $statusId) {
        return ['ok' => false, 'error' => 'Only the next status is allowed.', 'message' => 'Only the next status is allowed.'];
    }
    if (isSalesStatusCreateDispatchStep($next, 'sales_order')) {
        $nextUrl = '';
        if (function_exists('canAccess') && canAccess('dispatch', 'add')) {
            $nextUrl = app_url('dispatch/add.php?sales_order_id=' . $salesOrderId);
        }
        return [
            'ok' => true,
            'status_id' => $currentId,
            'status_name' => '',
            'next_url' => $nextUrl,
            'message' => 'Opening Dispatch…',
        ];
    }
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $userId = (int) $userId;
    if ($userId <= 0) {
        $userId = function_exists('auditUserId') ? auditUserId() : 0;
    }
    $ok = $conn->query(
        'UPDATE sales_order SET sales_status_id = ' . $statusId
        . ', updated_by = ' . $userId
        . ' WHERE id = ' . $salesOrderId
    );
    if (!$ok) {
        return ['ok' => false, 'error' => 'Failed to update status.', 'message' => 'Failed to update status.'];
    }
    return [
        'ok' => true,
        'message' => 'Status updated.',
        'status_id' => $statusId,
        'status_name' => (string) ($next['name'] ?? ''),
    ];
}

function salesOrderAjaxListJson()
{
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    if (!function_exists('getNextSalesStatus')) {
        require_once __DIR__ . '/master_helper.php';
    }

    $q = trim((string) ($_POST['q'] ?? ''));
    $salesStatusId = (int) ($_POST['sales_status_id'] ?? 0);
    $recordStatus = apiNormalizeRecordStatusFilter($_POST['record_status'] ?? 'active');
    $canDelete = function_exists('canAccess') ? canAccess('sales_order', 'delete') : false;
    $canEdit = function_exists('canAccess') ? canAccess('sales_order', 'edit') : false;
    $canView = function_exists('canAccess') ? canAccess('sales_order', 'view') : false;
    $canDispatchAdd = function_exists('canAccess') ? canAccess('dispatch', 'add') : false;
    if (!$canDelete && $recordStatus !== 'active') {
        $recordStatus = 'active';
    }

    $where = [];
    if ($recordStatus === 'active') {
        $where[] = "q.status = 'active'";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "q.status = 'inactive'";
    }
    if ($salesStatusId > 0) {
        $where[] = 'q.sales_status_id = ' . $salesStatusId;
    }

    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (!isAdmin()) {
        $hasAllData = function_exists('canAccess') && canAccess('sales_order', 'all_data');
        if (!$hasAllData) {
            $hasPersonalData = function_exists('canAccess') && canAccess('sales_order', 'personal_data');
            if ($hasPersonalData) {
                $uid = (int) ($_SESSION['user_id'] ?? 0);
                $where[] = 'q.created_by = ' . ($uid > 0 ? $uid : 0);
            } else {
                $where[] = '1=0';
            }
        }
    }

    if ($q !== '') {
        $likeEsc = $conn->real_escape_string('%' . $q . '%');
        $where[] = "(q.sales_order_no LIKE '{$likeEsc}' OR q.customer_name LIKE '{$likeEsc}' OR q.company_name LIKE '{$likeEsc}' OR q.phone LIKE '{$likeEsc}' OR q.email LIKE '{$likeEsc}')";
    }
    if ($where === []) {
        $where[] = '1=1';
    }

    $sql = "SELECT q.*, i.inquiry_no, qt.quotation_no,
                   (SELECT COUNT(*) FROM sales_order_items qi WHERE qi.sales_order_id = q.id) AS item_count
            FROM sales_order q
            LEFT JOIN inquiries i ON i.id = q.inquiry_id
            LEFT JOIN quotation qt ON qt.id = q.quotation_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY q.id DESC
            LIMIT 1000";
    $res = $conn->query($sql);

    $data = [];
    $sr = 1;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $isActive = dbIsStatusActive($row['status'] ?? 1);
            $label = $row['sales_order_no'] ?: ('#' . $id);
            $viewUrl = app_url('sales_order/view.php?id=' . $id);
            $editUrl = app_url('sales_order/edit.php?id=' . $id);
            $delUrl = app_url('sales_order/delete.php?id=' . $id);
            $restoreUrl = app_url('sales_order/restore.php?id=' . $id);
            $escLabel = htmlspecialchars((string) $label);

            $statusId = (int) ($row['sales_status_id'] ?? 0);
            $isPending = isSalesOrderPendingStatus($statusId);
            $menuItems = '';
            if ($isActive && $canEdit && $isPending) {
                $menuItems .= '<a href="' . htmlspecialchars($editUrl) . '" class="crm-action-item" role="menuitem">'
                    . '<i class="fa-solid fa-pen"></i><span>Edit</span></a>';
            }
            if ($canView) {
                $menuItems .= '<a href="' . htmlspecialchars($viewUrl) . '" class="crm-action-item" role="menuitem">'
                    . '<i class="fa-solid fa-eye"></i><span>View</span></a>';
            }
            if ($isActive && $canEdit) {
                if (!function_exists('salesOrderCanCreateDispatch')) {
                    require_once __DIR__ . '/dispatch_helper.php';
                }
                $canMoreDispatch = $canDispatchAdd && salesOrderCanCreateDispatch($id);
                $isFull = isSalesStatusFullDispatch($statusId, 'sales_order');
                $isPartialOpen = isSalesStatusPartialDispatchOpen($statusId, 'sales_order');

                $nextStatus = getNextSalesStatus('sales_order', $statusId);
                $showedDispatch = false;
                if ($nextStatus) {
                    $nextId = (int) ($nextStatus['id'] ?? 0);
                    $nextName = trim((string) ($nextStatus['name'] ?? ''));
                    $nextColor = (string) ($nextStatus['color'] ?? '');
                    $dotStyle = $nextColor !== ''
                        ? ' style="color:' . htmlspecialchars($nextColor) . ';"'
                        : '';
                    $menuItems .= '<span class="crm-action-sep" role="separator"></span>';
                    if (isSalesStatusCreateDispatchStep($nextStatus, 'sales_order')) {
                        if ($canMoreDispatch) {
                            $dispUrl = app_url('dispatch/add.php?sales_order_id=' . $id);
                            $menuItems .= '<a href="' . htmlspecialchars($dispUrl) . '" class="crm-action-item" role="menuitem">'
                                . '<i class="fa-solid fa-truck-fast"' . $dotStyle . '></i>'
                                . '<span>Create Dispatch</span></a>';
                            $showedDispatch = true;
                        }
                    } elseif (
                        // Skip manual "Change to Full/Partial Dispatch" — system sets these
                        stripos($nextName, 'full dispatch') !== false
                        || stripos($nextName, 'partial') !== false
                    ) {
                        // no-op — status driven by dispatch qty
                    } else {
                        $labelNext = $nextName !== '' ? ('Change to ' . $nextName) : 'Next Status';
                        $menuItems .= '<button type="button" class="crm-action-item js-so-set-status" role="menuitem"'
                            . ' data-id="' . $id . '"'
                            . ' data-status-id="' . $nextId . '"'
                            . ' data-current="0">'
                            . '<i class="fa-solid fa-arrow-right"' . $dotStyle . '></i>'
                            . '<span>' . htmlspecialchars($labelNext) . '</span></button>';
                    }
                }
                // Partial: allow another Create Dispatch while remaining qty > 0
                if (!$showedDispatch && !$isFull && $isPartialOpen && $canMoreDispatch) {
                    $menuItems .= '<span class="crm-action-sep" role="separator"></span>';
                    $dispUrl = app_url('dispatch/add.php?sales_order_id=' . $id);
                    $menuItems .= '<a href="' . htmlspecialchars($dispUrl) . '" class="crm-action-item" role="menuitem">'
                        . '<i class="fa-solid fa-truck-fast" style="color:#9333EA;"></i>'
                        . '<span>Create Dispatch (Remaining)</span></a>';
                }
            }
            if ($isActive && $canDelete) {
                $menuItems .= '<span class="crm-action-sep" role="separator"></span>';
                $menuItems .= '<a href="' . htmlspecialchars($delUrl) . '" class="crm-action-item is-danger btn-delete" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                    . '<i class="fa-solid fa-trash"></i><span>Delete</span></a>';
            }
            if ($canView) {
                $printUrl = app_url('sales_order/print.php?id=' . $id);
                $menuItems .= '<a href="' . htmlspecialchars($printUrl) . '" class="crm-action-item" role="menuitem" target="_blank">'
                    . '<i class="fa-solid fa-print"></i><span>Print</span></a>';
            }
            if (!$isActive) {
                $menuItems .= '<span class="crm-action-item is-muted" role="menuitem">'
                    . '<i class="fa-solid fa-ban"></i><span>Inactive</span></span>';
                if ($canDelete) {
                    $menuItems .= '<a href="' . htmlspecialchars($restoreUrl) . '" class="crm-action-item is-success btn-restore" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                        . '<i class="fa-solid fa-rotate-left"></i><span>Restore</span></a>';
                }
            }

            if ($menuItems === '') {
                $actions = '<span class="crm-cell-empty">—</span>';
            } else {
                $actions = '<div class="crm-action-menu">'
                    . '<button type="button" class="crm-action-dots" title="Actions" aria-label="Actions" aria-expanded="false" aria-haspopup="true">'
                    . '<i class="fa-solid fa-ellipsis-vertical"></i></button>'
                    . '<div class="crm-action-dropdown" role="menu" hidden>' . $menuItems . '</div></div>';
            }

            $qDate = (string) ($row['sales_order_date'] ?? '');
            $qDateDisp = ($qDate !== '' && strtotime($qDate)) ? date('d-m-Y', strtotime($qDate)) : '—';
            $quoId = (int) ($row['quotation_id'] ?? 0);
            $quoNo = trim((string) ($row['quotation_no'] ?? ''));
            if ($quoId > 0 && $quoNo !== '') {
                $quoHtml = '<a class="crm-link" href="' . htmlspecialchars(app_url('quotation/view.php?id=' . $quoId)) . '">'
                    . '<span class="code-badge">' . htmlspecialchars($quoNo) . '</span></a>';
            } elseif ($quoId > 0) {
                $quoHtml = '<a class="crm-link" href="' . htmlspecialchars(app_url('quotation/view.php?id=' . $quoId)) . '">#' . $quoId . '</a>';
            } else {
                $quoHtml = '<span class="crm-cell-empty">—</span>';
            }

            $statusHtml = salesStatusBadgeHtml($statusId, 'sales_order');
            if (!function_exists('getSalesOrderDispatchProgress')) {
                require_once __DIR__ . '/dispatch_helper.php';
            }
            $prog = getSalesOrderDispatchProgress($id);
            if (!empty($prog['is_partial']) || (!empty($prog['is_full']) && (float) ($prog['dispatched'] ?? 0) > 0)) {
                $dDisp = rtrim(rtrim(number_format((float) $prog['dispatched'], 3, '.', ''), '0'), '.') ?: '0';
                $oDisp = rtrim(rtrim(number_format((float) $prog['ordered'], 3, '.', ''), '0'), '.') ?: '0';
                $statusHtml .= '<div style="font-size:11px;color:#64748b;margin-top:2px;">Qty ' . htmlspecialchars($dDisp . '/' . $oDisp) . '</div>';
            }

            $data[] = [
                '<span class="crm-sr">' . ($sr++) . '</span>',
                '<span class="code-badge">' . htmlspecialchars((string) $row['sales_order_no']) . '</span>',
                htmlspecialchars($qDateDisp),
                $quoHtml,
                '<span class="crm-name-cell">' . htmlspecialchars((string) ($row['customer_name'] ?? '')) . '</span>',
                '<strong>' . htmlspecialchars(number_format((float) ($row['grand_total'] ?? 0), 2)) . '</strong>',
                $statusHtml,
                $actions,
            ];
        }
    }

    return ['data' => $data];
}
