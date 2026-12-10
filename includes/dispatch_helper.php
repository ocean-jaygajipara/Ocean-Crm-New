<?php
/**
 * Dispatch helper — after Sales Order
 */

if (!function_exists('sanitizeQuotationHtml')) {
    require_once __DIR__ . '/quotation_helper.php';
}

function ensureDispatchTables($conn = null)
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

function generateDispatchNo($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    ensureDispatchTables($conn);
    $code = 'DIS';
    $year = date('Y');
    $prefix = $code . '-' . $year . '-';
    $likeEsc = $conn->real_escape_string($prefix . '%');
    $res = $conn->query(
        "SELECT dispatch_no FROM dispatch WHERE dispatch_no LIKE '{$likeEsc}' ORDER BY id DESC LIMIT 1"
    );
    $last = ($res && ($r = $res->fetch_assoc())) ? $r : null;
    $next = 1;
    if ($last && preg_match('/(\d+)$/', (string) ($last['dispatch_no'] ?? ''), $m)) {
        $next = ((int) $m[1]) + 1;
    }
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function getDispatchRow($id)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $res = $conn->query('SELECT * FROM dispatch WHERE id = ' . $id . ' LIMIT 1');
    return ($res && ($row = $res->fetch_assoc())) ? $row : null;
}

function getDispatchItems($dispatchId)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $dispatchId = (int) $dispatchId;
    $rows = [];
    if ($dispatchId <= 0) {
        return $rows;
    }
    $res = $conn->query(
        'SELECT * FROM dispatch_items WHERE dispatch_id = ' . $dispatchId . ' ORDER BY sort_order ASC, id ASC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Edit/Delete only while dispatch sales status is Pending.
 */
function isDispatchPendingStatus($salesStatusId)
{
    $salesStatusId = (int) $salesStatusId;
    if ($salesStatusId <= 0) {
        return true; // empty treated as Pending / editable
    }
    if (!function_exists('getSalesStatusRows')) {
        require_once __DIR__ . '/master_helper.php';
    }
    $rows = getSalesStatusRows('dispatch');
    $name = strtolower(trim((string) ($rows[$salesStatusId]['name'] ?? '')));
    return $name === '' || $name === 'pending';
}

/**
 * Already dispatched qty per sales_order_item_id (active dispatches only).
 * @return array<int,float> keyed by sales_order_item_id
 */
function getDispatchedQtyMapBySalesOrder($salesOrderId)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $salesOrderId = (int) $salesOrderId;
    $map = [];
    if ($salesOrderId <= 0 || !dbTableExists($conn, 'dispatch') || !dbTableExists($conn, 'dispatch_items')) {
        return $map;
    }
    $res = $conn->query(
        "SELECT di.sales_order_item_id, SUM(di.qty) AS dispatched_qty
         FROM dispatch_items di
         INNER JOIN dispatch d ON d.id = di.dispatch_id
         WHERE d.sales_order_id = {$salesOrderId}
           AND d.status = 'active'
           AND di.sales_order_item_id > 0
         GROUP BY di.sales_order_item_id"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $sid = (int) ($row['sales_order_item_id'] ?? 0);
            if ($sid > 0) {
                $map[$sid] = (float) ($row['dispatched_qty'] ?? 0);
            }
        }
    }
    return $map;
}

/**
 * SO dispatch progress: ordered / dispatched / remaining.
 * @return array{ordered:float,dispatched:float,remaining:float,is_full:bool,is_partial:bool,has_remaining:bool}
 */
function getSalesOrderDispatchProgress($salesOrderId)
{
    $salesOrderId = (int) $salesOrderId;
    $out = [
        'ordered' => 0.0,
        'dispatched' => 0.0,
        'remaining' => 0.0,
        'is_full' => false,
        'is_partial' => false,
        'has_remaining' => false,
    ];
    if ($salesOrderId <= 0) {
        return $out;
    }
    if (!function_exists('ensureSalesOrderTables')) {
        require_once __DIR__ . '/sales_order_helper.php';
    }
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $ordered = 0.0;
    $res = $conn->query(
        'SELECT COALESCE(SUM(qty), 0) AS total_qty FROM sales_order_items WHERE sales_order_id = ' . $salesOrderId
    );
    if ($res && ($r = $res->fetch_assoc())) {
        $ordered = (float) ($r['total_qty'] ?? 0);
    }
    $map = getDispatchedQtyMapBySalesOrder($salesOrderId);
    $dispatched = 0.0;
    foreach ($map as $q) {
        $dispatched += (float) $q;
    }
    // Round to avoid float dust
    $ordered = round($ordered, 3);
    $dispatched = round($dispatched, 3);
    $remaining = round(max(0, $ordered - $dispatched), 3);
    $out['ordered'] = $ordered;
    $out['dispatched'] = $dispatched;
    $out['remaining'] = $remaining;
    $out['has_remaining'] = $remaining > 0.0001;
    $out['is_full'] = $ordered > 0 && $remaining <= 0.0001;
    $out['is_partial'] = $dispatched > 0.0001 && $remaining > 0.0001;
    return $out;
}

/**
 * Can create another dispatch for this SO? (remaining qty > 0)
 */
function salesOrderCanCreateDispatch($salesOrderId)
{
    $progress = getSalesOrderDispatchProgress($salesOrderId);
    return !empty($progress['has_remaining']);
}

/**
 * Prefill dispatch form from Sales Order — only remaining qty lines.
 */
function getDispatchPrefillFromSalesOrder($salesOrderId)
{
    if (!function_exists('getSalesOrderRow')) {
        require_once __DIR__ . '/sales_order_helper.php';
    }
    $so = getSalesOrderRow($salesOrderId);
    if (!$so || !dbIsStatusActive($so['status'] ?? 0)) {
        return null;
    }
    $conn = getDBConnection();
    ensureSalesOrderTables($conn);
    $dispatchedMap = getDispatchedQtyMapBySalesOrder($salesOrderId);
    $items = [];
    $res = $conn->query(
        'SELECT id, product_id, variant_id, product_name, hsn, unit, qty, rate, amount
         FROM sales_order_items
         WHERE sales_order_id = ' . (int) $salesOrderId . '
         ORDER BY sort_order ASC, id ASC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $soItemId = (int) ($row['id'] ?? 0);
            $orderedQty = (float) ($row['qty'] ?? 0);
            $already = (float) ($dispatchedMap[$soItemId] ?? 0);
            $remaining = round(max(0, $orderedQty - $already), 3);
            if ($remaining <= 0.0001) {
                continue;
            }
            $rate = (float) ($row['rate'] ?? 0);
            $items[] = [
                'sales_order_item_id' => $soItemId,
                'product_id' => (int) ($row['product_id'] ?? 0),
                'variant_id' => (int) ($row['variant_id'] ?? 0),
                'product_name' => (string) ($row['product_name'] ?? ''),
                'hsn' => (string) ($row['hsn'] ?? ''),
                'unit' => (string) ($row['unit'] ?? ''),
                'ordered_qty' => $orderedQty,
                'dispatched_qty' => $already,
                'qty' => $remaining,
                'remaining_qty' => $remaining,
                'rate' => $rate,
                'amount' => round($remaining * $rate, 2),
            ];
        }
    }

    $row = [
        'dispatch_no' => '',
        'dispatch_date' => date('Y-m-d'),
        'expected_dispatch_date' => '',
        'sales_order_id' => (int) ($so['id'] ?? 0),
        'inquiry_id' => (int) ($so['inquiry_id'] ?? 0),
        'quotation_id' => (int) ($so['quotation_id'] ?? 0),
        'customer_id' => (int) ($so['customer_id'] ?? 0),
        'customer_name' => (string) ($so['customer_name'] ?? ''),
        'company_name' => (string) ($so['company_name'] ?? ''),
        'gstin' => (string) ($so['gstin'] ?? ''),
        'email' => (string) ($so['email'] ?? ''),
        'phone' => (string) ($so['phone'] ?? ''),
        'whatsapp' => (string) ($so['whatsapp'] ?? ''),
        'country_id' => (int) ($so['country_id'] ?? 0),
        'state_id' => (int) ($so['state_id'] ?? 0),
        'city_id' => (int) ($so['city_id'] ?? 0),
        'area_id' => (int) ($so['area_id'] ?? 0),
        'address' => (string) ($so['address'] ?? ''),
        'billing_address' => (string) ($so['billing_address'] ?? ''),
        'shipping_address' => (string) ($so['shipping_address'] ?? ''),
        'transport_by' => (string) ($so['transport_by'] ?? ''),
        'transporter_detail' => (string) ($so['transporter_detail'] ?? ''),
        'warehouse_id' => 0,
        'remarks' => '',
    ];

    return [
        'row' => $row,
        'items' => $items,
        'sales_order_no' => (string) ($so['sales_order_no'] ?? ''),
        'progress' => getSalesOrderDispatchProgress($salesOrderId),
    ];
}

/**
 * Set SO status from dispatch qty progress:
 * none → Create Dispatch | partial → Partially Dispatch | full → Full Dispatch
 */
function markSalesOrderCreateDispatched($salesOrderId, $userId = 0)
{
    $salesOrderId = (int) $salesOrderId;
    if ($salesOrderId <= 0) {
        return false;
    }
    if (!function_exists('getSalesStatusIdByName')) {
        require_once __DIR__ . '/master_helper.php';
    }
    $progress = getSalesOrderDispatchProgress($salesOrderId);
    if (!empty($progress['is_full'])) {
        $statusId = getSalesStatusIdByName('sales_order', 'Full Dispatch');
    } elseif (!empty($progress['is_partial']) || (float) ($progress['dispatched'] ?? 0) > 0.0001) {
        $statusId = getSalesStatusIdByName('sales_order', 'Partially Dispatch');
    } else {
        $statusId = getSalesStatusIdByName('sales_order', 'Create Dispatch');
    }
    if ($statusId <= 0) {
        $statusId = getSalesStatusIdByName('sales_order', 'Create Dispatch');
    }
    if ($statusId <= 0) {
        return false;
    }
    $conn = getDBConnection();
    if (!function_exists('ensureSalesOrderTables')) {
        require_once __DIR__ . '/sales_order_helper.php';
    }
    ensureSalesOrderTables($conn);
    $userId = (int) $userId;
    if ($userId <= 0) {
        $userId = function_exists('auditUserId') ? auditUserId() : 0;
    }
    return (bool) $conn->query(
        'UPDATE sales_order SET sales_status_id = ' . $statusId
        . ', updated_by = ' . $userId
        . ' WHERE id = ' . $salesOrderId
        . " AND status = 'active'"
    );
}

function saveDispatch(array $data, $id = 0, $userId = 0)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    if (!function_exists('parseDateInput') && file_exists(__DIR__ . '/date_helper.php')) {
        require_once __DIR__ . '/date_helper.php';
    }
    if (!function_exists('getDefaultSalesStatusId')) {
        require_once __DIR__ . '/master_helper.php';
    }

    $id = (int) $id;
    $userId = (int) $userId;
    $actingUserId = $userId > 0 ? $userId : (function_exists('auditUserId') ? auditUserId() : 0);
    $isCreate = ($id <= 0);

    if (!$isCreate) {
        $existingLock = getDispatchRow($id);
        if (!$existingLock || !dbIsStatusActive($existingLock['status'] ?? 0)) {
            return ['ok' => false, 'error' => 'Dispatch not found.', 'id' => $id];
        }
        if (!isDispatchPendingStatus((int) ($existingLock['sales_status_id'] ?? 0))) {
            return ['ok' => false, 'error' => 'Only Pending dispatches can be edited.', 'id' => $id];
        }
    }

    $dispatchNo = trim((string) ($data['dispatch_no'] ?? ''));
    $rawDate = trim((string) ($data['dispatch_date'] ?? ''));
    $dispatchDate = $rawDate;
    if ($rawDate !== '' && function_exists('parseDateInput')) {
        $parsed = parseDateInput($rawDate);
        if ($parsed) {
            $dispatchDate = $parsed;
        }
    }
    if ($dispatchDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dispatchDate)) {
        $dispatchDate = date('Y-m-d');
    }

    $rawExp = trim((string) ($data['expected_dispatch_date'] ?? ''));
    $expectedDate = '';
    if ($rawExp !== '' && function_exists('parseDateInput')) {
        $parsedExp = parseDateInput($rawExp);
        if ($parsedExp) {
            $expectedDate = $parsedExp;
        }
    } elseif ($rawExp !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawExp)) {
        $expectedDate = $rawExp;
    }

    $salesOrderId = (int) ($data['sales_order_id'] ?? 0);
    $warehouseId = (int) ($data['warehouse_id'] ?? 0);
    $transportBy = trim((string) ($data['transport_by'] ?? ''));
    $transporterDetail = trim((string) ($data['transporter_detail'] ?? ''));
    $remarks = sanitizeQuotationHtml($data['remarks'] ?? '');

    if ($salesOrderId <= 0) {
        return ['ok' => false, 'error' => 'Sales Order is required.', 'id' => $id];
    }
    if ($warehouseId <= 0) {
        return ['ok' => false, 'error' => 'Warehouse is required.', 'id' => $id];
    }

    if (!function_exists('getSalesOrderRow')) {
        require_once __DIR__ . '/sales_order_helper.php';
    }
    $so = getSalesOrderRow($salesOrderId);
    if (!$so || !dbIsStatusActive($so['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Sales Order not found or inactive.', 'id' => $id];
    }

    if ($isCreate) {
        // Prefer form-shown number when free (blocks double-submit creating 2 dispatches)
        $needGenerate = ($dispatchNo === '');
        if (!$needGenerate) {
            $chk = $conn->query(
                "SELECT id FROM dispatch WHERE dispatch_no = '" . $conn->real_escape_string($dispatchNo) . "' LIMIT 1"
            );
            if ($chk && $chk->fetch_assoc()) {
                $needGenerate = true;
            }
        }
        if ($needGenerate) {
            $dispatchNo = generateDispatchNo($conn);
        }
    } elseif ($dispatchNo === '') {
        $existing = getDispatchRow($id);
        $dispatchNo = (string) ($existing['dispatch_no'] ?? '');
        if ($dispatchNo === '') {
            $dispatchNo = generateDispatchNo($conn);
        }
    }

    $dup = $conn->query(
        "SELECT id FROM dispatch WHERE dispatch_no = '" . $conn->real_escape_string($dispatchNo) . "'"
        . ($id > 0 ? ' AND id <> ' . $id : '')
        . ' LIMIT 1'
    );
    if ($dup && $dup->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Dispatch No already exists.', 'id' => $id];
    }

    // Items
    $productIds = $data['product_id'] ?? [];
    $variantIds = $data['variant_id'] ?? [];
    $names = $data['product_name'] ?? [];
    $hsns = $data['hsn'] ?? [];
    $units = $data['unit'] ?? [];
    $qtys = $data['qty'] ?? [];
    $rates = $data['rate'] ?? [];
    $soItemIds = $data['sales_order_item_id'] ?? [];
    if (!is_array($productIds)) {
        $productIds = [];
    }

    // Remaining qty map (exclude current dispatch items when editing)
    $dispatchedMap = getDispatchedQtyMapBySalesOrder($salesOrderId);
    if ($id > 0) {
        $curRes = $conn->query(
            'SELECT sales_order_item_id, qty FROM dispatch_items WHERE dispatch_id = ' . $id
        );
        if ($curRes) {
            while ($cr = $curRes->fetch_assoc()) {
                $sid = (int) ($cr['sales_order_item_id'] ?? 0);
                if ($sid > 0 && isset($dispatchedMap[$sid])) {
                    $dispatchedMap[$sid] = max(0, (float) $dispatchedMap[$sid] - (float) ($cr['qty'] ?? 0));
                }
            }
        }
    }
    $orderedMap = [];
    $ordRes = $conn->query(
        'SELECT id, qty, product_name FROM sales_order_items WHERE sales_order_id = ' . $salesOrderId
    );
    if ($ordRes) {
        while ($or = $ordRes->fetch_assoc()) {
            $orderedMap[(int) $or['id']] = [
                'qty' => (float) ($or['qty'] ?? 0),
                'name' => (string) ($or['product_name'] ?? ''),
            ];
        }
    }

    $lineItems = [];
    $n = count($productIds);
    for ($i = 0; $i < $n; $i++) {
        $pid = (int) ($productIds[$i] ?? 0);
        $qty = (float) ($qtys[$i] ?? 0);
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }
        $soItemId = (int) ($soItemIds[$i] ?? 0);
        if ($soItemId > 0 && isset($orderedMap[$soItemId])) {
            $orderedQty = (float) $orderedMap[$soItemId]['qty'];
            $already = (float) ($dispatchedMap[$soItemId] ?? 0);
            $remaining = round(max(0, $orderedQty - $already), 3);
            if ($qty > $remaining + 0.0001) {
                $pname = $orderedMap[$soItemId]['name'] !== '' ? $orderedMap[$soItemId]['name'] : ('Item #' . $soItemId);
                return [
                    'ok' => false,
                    'error' => $pname . ': max remaining qty is ' . rtrim(rtrim(number_format($remaining, 3, '.', ''), '0'), '.'),
                    'id' => $id,
                ];
            }
        }
        $rate = (float) ($rates[$i] ?? 0);
        $lineItems[] = [
            'sales_order_item_id' => $soItemId,
            'product_id' => $pid,
            'variant_id' => (int) ($variantIds[$i] ?? 0),
            'product_name' => trim((string) ($names[$i] ?? '')),
            'hsn' => trim((string) ($hsns[$i] ?? '')),
            'unit' => trim((string) ($units[$i] ?? '')),
            'qty' => $qty,
            'rate' => $rate,
            'amount' => round($qty * $rate, 2),
        ];
    }
    if ($lineItems === []) {
        return ['ok' => false, 'error' => 'Please add at least one product with quantity.', 'id' => $id];
    }

    // Create: block dispatch that would make warehouse stock negative (toast-friendly message)
    if ($isCreate) {
        if (!function_exists('getWarehouseProductStockMap')) {
            require_once __DIR__ . '/inventory_helper.php';
        }
        $needByKey = [];
        $nameByKey = [];
        $pairs = [];
        foreach ($lineItems as $li) {
            $pid = (int) ($li['product_id'] ?? 0);
            $vid = (int) ($li['variant_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $key = $pid . ':' . $vid;
            $needByKey[$key] = ($needByKey[$key] ?? 0) + (float) ($li['qty'] ?? 0);
            if (!isset($nameByKey[$key])) {
                $nameByKey[$key] = trim((string) ($li['product_name'] ?? '')) !== ''
                    ? (string) $li['product_name']
                    : ('Product #' . $pid);
            }
            $pairs[] = ['product_id' => $pid, 'variant_id' => $vid];
        }
        $stockMap = getWarehouseProductStockMap($warehouseId, $pairs);
        foreach ($needByKey as $key => $needQty) {
            if ($needQty <= 0) {
                continue;
            }
            $avail = (float) ($stockMap[$key] ?? 0);
            if ($needQty > $avail + 0.0001) {
                $label = $nameByKey[$key] ?? $key;
                $fmt = static function ($n) {
                    return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
                };
                return [
                    'ok' => false,
                    'error' => $label . ': stock insufficient. Available ' . $fmt($avail)
                        . ', dispatch ' . $fmt($needQty) . ' — stock cannot go negative.',
                    'id' => $id,
                ];
            }
        }
    }

    $inquiryId = (int) ($so['inquiry_id'] ?? 0);
    $quotationId = (int) ($so['quotation_id'] ?? 0);
    $customerId = (int) ($so['customer_id'] ?? 0);
    $customerName = (string) ($so['customer_name'] ?? '');
    $companyName = (string) ($so['company_name'] ?? '');
    $gstin = (string) ($so['gstin'] ?? '');
    $email = (string) ($so['email'] ?? '');
    $phone = (string) ($so['phone'] ?? '');
    $whatsapp = (string) ($so['whatsapp'] ?? '');
    $countryId = (int) ($so['country_id'] ?? 0);
    $stateId = (int) ($so['state_id'] ?? 0);
    $cityId = (int) ($so['city_id'] ?? 0);
    $areaId = (int) ($so['area_id'] ?? 0);
    $address = (string) ($so['address'] ?? '');
    $billingAddress = (string) ($so['billing_address'] ?? '');
    $shippingAddress = (string) ($so['shipping_address'] ?? '');

    $defaultStatusId = getDefaultSalesStatusId('dispatch');
    $expSql = $expectedDate !== ''
        ? "'" . $conn->real_escape_string($expectedDate) . "'"
        : 'NULL';

    $conn->begin_transaction();
    try {
        if ($id > 0) {
            $ok = $conn->query(
                "UPDATE dispatch SET
                    dispatch_no = '" . $conn->real_escape_string($dispatchNo) . "',
                    dispatch_date = '" . $conn->real_escape_string($dispatchDate) . "',
                    expected_dispatch_date = {$expSql},
                    sales_order_id = {$salesOrderId},
                    transport_by = '" . $conn->real_escape_string($transportBy) . "',
                    transporter_detail = '" . $conn->real_escape_string($transporterDetail) . "',
                    warehouse_id = {$warehouseId},
                    remarks = '" . $conn->real_escape_string($remarks) . "',
                    updated_by = {$actingUserId}
                 WHERE id = {$id}"
            );
            if (!$ok) {
                throw new Exception('Failed to update dispatch.');
            }
            $conn->query('DELETE FROM dispatch_items WHERE dispatch_id = ' . $id);
        } else {
            $ok = $conn->query(
                "INSERT INTO dispatch
                 (dispatch_no, dispatch_date, expected_dispatch_date, sales_order_id, inquiry_id, quotation_id,
                  customer_id, customer_name, company_name, gstin, email, phone, whatsapp,
                  country_id, state_id, city_id, area_id, address, billing_address, shipping_address,
                  transport_by, transporter_detail, warehouse_id, remarks, sales_status_id,
                  status, created_by, updated_by)
                 VALUES (
                    '" . $conn->real_escape_string($dispatchNo) . "',
                    '" . $conn->real_escape_string($dispatchDate) . "',
                    {$expSql},
                    {$salesOrderId}, {$inquiryId}, {$quotationId},
                    {$customerId},
                    '" . $conn->real_escape_string($customerName) . "',
                    '" . $conn->real_escape_string($companyName) . "',
                    '" . $conn->real_escape_string($gstin) . "',
                    '" . $conn->real_escape_string($email) . "',
                    '" . $conn->real_escape_string($phone) . "',
                    '" . $conn->real_escape_string($whatsapp) . "',
                    {$countryId}, {$stateId}, {$cityId}, {$areaId},
                    '" . $conn->real_escape_string($address) . "',
                    '" . $conn->real_escape_string($billingAddress) . "',
                    '" . $conn->real_escape_string($shippingAddress) . "',
                    '" . $conn->real_escape_string($transportBy) . "',
                    '" . $conn->real_escape_string($transporterDetail) . "',
                    {$warehouseId},
                    '" . $conn->real_escape_string($remarks) . "',
                    " . (int) $defaultStatusId . ",
                    'active', {$actingUserId}, {$actingUserId}
                 )"
            );
            if (!$ok) {
                throw new Exception('Failed to create dispatch.');
            }
            $id = (int) $conn->insert_id;
        }

        $sort = 0;
        foreach ($lineItems as $li) {
            $sort++;
            $ins = $conn->query(
                "INSERT INTO dispatch_items
                 (dispatch_id, sales_order_item_id, product_id, variant_id, product_name, hsn, unit, qty, rate, amount, sort_order, created_by, updated_by)
                 VALUES (
                    {$id},
                    " . (int) $li['sales_order_item_id'] . ',
                    ' . (int) $li['product_id'] . ',
                    ' . (int) $li['variant_id'] . ",
                    '" . $conn->real_escape_string($li['product_name']) . "',
                    '" . $conn->real_escape_string($li['hsn']) . "',
                    '" . $conn->real_escape_string($li['unit']) . "',
                    " . number_format($li['qty'], 2, '.', '') . ',
                    ' . number_format($li['rate'], 2, '.', '') . ',
                    ' . number_format($li['amount'], 2, '.', '') . ",
                    {$sort}, {$actingUserId}, {$actingUserId}
                 )"
            );
            if (!$ins) {
                throw new Exception('Failed to save dispatch items.');
            }
        }

        // Stock debit on create only
        if ($isCreate) {
            if (!function_exists('saveProductStockHistory')) {
                require_once __DIR__ . '/inventory_helper.php';
            }
            foreach ($lineItems as $li) {
                $stockRes = saveProductStockHistory([
                    'warehouse_id' => $warehouseId,
                    'product_id' => (int) $li['product_id'],
                    'variant_id' => (int) $li['variant_id'],
                    'credit' => 0,
                    'debit' => (float) $li['qty'],
                    'entry_date' => $dispatchDate,
                    'remark' => 'Dispatch ' . $dispatchNo,
                    'in_transaction' => true,
                ]);
                if (empty($stockRes['ok'])) {
                    throw new Exception((string) ($stockRes['error'] ?? 'Stock update failed.'));
                }
            }
            markSalesOrderCreateDispatched($salesOrderId, $actingUserId);
        }

        $conn->commit();
        return [
            'ok' => true,
            'id' => $id,
            'dispatch_no' => $dispatchNo,
            'error' => '',
        ];
    } catch (Exception $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage(), 'id' => $id];
    }
}

function softDeleteDispatch($id, $userId = 0)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $id = (int) $id;
    $userId = (int) $userId;
    if ($userId <= 0) {
        $userId = function_exists('auditUserId') ? auditUserId() : 0;
    }

    $row = getDispatchRow($id);
    if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Dispatch not found or already deleted.', 'message' => 'Delete failed.'];
    }
    if (!isDispatchPendingStatus((int) ($row['sales_status_id'] ?? 0))) {
        return [
            'ok' => false,
            'error' => 'Only Pending dispatches can be deleted.',
            'message' => 'Only Pending dispatches can be deleted.',
        ];
    }

    $warehouseId = (int) ($row['warehouse_id'] ?? 0);
    $dispatchNo = (string) ($row['dispatch_no'] ?? ('#' . $id));
    $salesOrderId = (int) ($row['sales_order_id'] ?? 0);
    $entryDate = (string) ($row['dispatch_date'] ?? date('Y-m-d'));
    if ($entryDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        $entryDate = date('Y-m-d');
    }
    $items = getDispatchItems($id);

    if (!function_exists('saveProductStockHistory')) {
        require_once __DIR__ . '/inventory_helper.php';
    }

    $now = date('Y-m-d H:i:s');
    $conn->begin_transaction();
    try {
        // Return stock (credit back what was debited on create)
        if ($warehouseId > 0) {
            foreach ($items as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                $qty = (float) ($it['qty'] ?? 0);
                if ($pid <= 0 || $qty <= 0) {
                    continue;
                }
                $stockRes = saveProductStockHistory([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $pid,
                    'variant_id' => (int) ($it['variant_id'] ?? 0),
                    'credit' => $qty,
                    'debit' => 0,
                    'entry_date' => $entryDate,
                    'remark' => 'Dispatch deleted — stock returned (' . $dispatchNo . ')',
                    'in_transaction' => true,
                ]);
                if (empty($stockRes['ok'])) {
                    throw new Exception((string) ($stockRes['error'] ?? 'Failed to return stock.'));
                }
            }
        }

        $ok = $conn->query(
            "UPDATE dispatch SET status = 'inactive', deleted_at = '" . $conn->real_escape_string($now) . "',
             deleted_by = {$userId}, updated_by = {$userId} WHERE id = {$id} AND status = 'active'"
        );
        if (!$ok) {
            throw new Exception('Failed to delete dispatch.');
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage(), 'message' => $e->getMessage()];
    }

    if ($salesOrderId > 0) {
        markSalesOrderCreateDispatched($salesOrderId, $userId);
    }

    return ['ok' => true, 'error' => '', 'message' => 'Dispatch deleted. Stock returned to warehouse.'];
}

function restoreDispatch($id, $userId = 0)
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $id = (int) $id;
    $userId = (int) $userId;
    if ($userId <= 0) {
        $userId = function_exists('auditUserId') ? auditUserId() : 0;
    }

    $row = getDispatchRow($id);
    if (!$row || dbIsStatusActive($row['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Dispatch not found or already active.', 'message' => 'Restore failed.'];
    }

    $warehouseId = (int) ($row['warehouse_id'] ?? 0);
    $dispatchNo = (string) ($row['dispatch_no'] ?? ('#' . $id));
    $salesOrderId = (int) ($row['sales_order_id'] ?? 0);
    $entryDate = (string) ($row['dispatch_date'] ?? date('Y-m-d'));
    if ($entryDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        $entryDate = date('Y-m-d');
    }
    $items = getDispatchItems($id);

    if (!function_exists('saveProductStockHistory')) {
        require_once __DIR__ . '/inventory_helper.php';
    }

    $conn->begin_transaction();
    try {
        // Re-debit stock on restore
        if ($warehouseId > 0) {
            foreach ($items as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                $qty = (float) ($it['qty'] ?? 0);
                if ($pid <= 0 || $qty <= 0) {
                    continue;
                }
                $stockRes = saveProductStockHistory([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $pid,
                    'variant_id' => (int) ($it['variant_id'] ?? 0),
                    'credit' => 0,
                    'debit' => $qty,
                    'entry_date' => $entryDate,
                    'remark' => 'Dispatch restored — stock deducted (' . $dispatchNo . ')',
                    'in_transaction' => true,
                ]);
                if (empty($stockRes['ok'])) {
                    throw new Exception((string) ($stockRes['error'] ?? 'Insufficient stock to restore dispatch.'));
                }
            }
        }

        $ok = $conn->query(
            "UPDATE dispatch SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = {$userId}
             WHERE id = {$id}"
        );
        if (!$ok) {
            throw new Exception('Failed to restore dispatch.');
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage(), 'message' => $e->getMessage()];
    }

    if ($salesOrderId > 0) {
        markSalesOrderCreateDispatched($salesOrderId, $userId);
    }

    return ['ok' => true, 'error' => '', 'message' => 'Dispatch restored.'];
}

function dispatchAjaxListJson()
{
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    if (!function_exists('getSalesStatusRows')) {
        require_once __DIR__ . '/master_helper.php';
    }

    $q = trim((string) ($_POST['q'] ?? ''));
    $salesStatusId = (int) ($_POST['sales_status_id'] ?? 0);
    $recordStatus = function_exists('apiNormalizeRecordStatusFilter')
        ? apiNormalizeRecordStatusFilter($_POST['record_status'] ?? 'active')
        : 'active';
    $canDelete = function_exists('canAccess') ? canAccess('dispatch', 'delete') : false;
    $canEdit = function_exists('canAccess') ? canAccess('dispatch', 'edit') : false;
    $canView = function_exists('canAccess') ? canAccess('dispatch', 'view') : false;
    if (!$canDelete && $recordStatus !== 'active') {
        $recordStatus = 'active';
    }

    $where = [];
    if ($recordStatus === 'active') {
        $where[] = "d.status = 'active'";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "d.status = 'inactive'";
    }
    if ($salesStatusId > 0) {
        $where[] = 'd.sales_status_id = ' . $salesStatusId;
    }

    if (!function_exists('isAdmin')) {
        require_once __DIR__ . '/auth.php';
    }
    if (!isAdmin()) {
        $hasAllData = function_exists('canAccess') && canAccess('dispatch', 'all_data');
        if (!$hasAllData) {
            $hasPersonalData = function_exists('canAccess') && canAccess('dispatch', 'personal_data');
            if ($hasPersonalData) {
                $uid = (int) ($_SESSION['user_id'] ?? 0);
                $where[] = 'd.created_by = ' . ($uid > 0 ? $uid : 0);
            } else {
                $where[] = '1=0';
            }
        }
    }

    if ($q !== '') {
        $likeEsc = $conn->real_escape_string('%' . $q . '%');
        $where[] = "(d.dispatch_no LIKE '{$likeEsc}' OR d.customer_name LIKE '{$likeEsc}' OR d.phone LIKE '{$likeEsc}' OR so.sales_order_no LIKE '{$likeEsc}')";
    }
    if ($where === []) {
        $where[] = '1=1';
    }

    $sql = "SELECT d.*, so.sales_order_no, w.name AS warehouse_name,
                   COALESCE((
                       SELECT SUM(di.qty) FROM dispatch_items di WHERE di.dispatch_id = d.id
                   ), 0) AS total_qty
            FROM dispatch d
            LEFT JOIN sales_order so ON so.id = d.sales_order_id
            LEFT JOIN master_warehouses w ON w.id = d.warehouse_id
            WHERE " . implode(' AND ', $where) . '
            ORDER BY d.id DESC
            LIMIT 1000';
    $res = $conn->query($sql);
    $data = [];
    $sr = 1;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) $row['id'];
            $isActive = dbIsStatusActive($row['status'] ?? 1);
            $label = $row['dispatch_no'] ?: ('#' . $id);
            $viewUrl = app_url('dispatch/view.php?id=' . $id);
            $editUrl = app_url('dispatch/edit.php?id=' . $id);
            $delUrl = app_url('dispatch/delete.php?id=' . $id);
            $restoreUrl = app_url('dispatch/restore.php?id=' . $id);
            $escLabel = htmlspecialchars((string) $label);

            $statusId = (int) ($row['sales_status_id'] ?? 0);
            $isPending = isDispatchPendingStatus($statusId);
            $menuItems = '';
            if ($canView) {
                $menuItems .= '<a href="' . htmlspecialchars($viewUrl) . '" class="crm-action-item" role="menuitem">'
                    . '<i class="fa-solid fa-eye"></i><span>View</span></a>';
            }
            if ($isActive && $canEdit && $isPending) {
                $menuItems .= '<a href="' . htmlspecialchars($editUrl) . '" class="crm-action-item" role="menuitem">'
                    . '<i class="fa-solid fa-pen"></i><span>Edit</span></a>';
            }
            if ($isActive && $canEdit) {
                $nextStatus = getNextSalesStatus('dispatch', $statusId);
                if ($nextStatus) {
                    $nextId = (int) ($nextStatus['id'] ?? 0);
                    $nextName = trim((string) ($nextStatus['name'] ?? ''));
                    $nextColor = (string) ($nextStatus['color'] ?? '');
                    $dotStyle = $nextColor !== ''
                        ? ' style="color:' . htmlspecialchars($nextColor) . ';"'
                        : '';
                    $labelNext = $nextName !== '' ? ('Change to ' . $nextName) : 'Next Status';
                    $menuItems .= '<span class="crm-action-sep" role="separator"></span>';
                    $menuItems .= '<button type="button" class="crm-action-item js-dispatch-set-status" role="menuitem"'
                        . ' data-id="' . $id . '"'
                        . ' data-status-id="' . $nextId . '">'
                        . '<i class="fa-solid fa-arrow-right"' . $dotStyle . '></i>'
                        . '<span>' . htmlspecialchars($labelNext) . '</span></button>';
                }
            }
            if ($isActive && $canDelete && $isPending) {
                $menuItems .= '<span class="crm-action-sep" role="separator"></span>';
                $menuItems .= '<a href="' . htmlspecialchars($delUrl) . '" class="crm-action-item is-danger btn-delete" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                    . '<i class="fa-solid fa-trash"></i><span>Delete</span></a>';
            }
            if (!$isActive && $canDelete) {
                $menuItems .= '<a href="' . htmlspecialchars($restoreUrl) . '" class="crm-action-item is-success btn-restore" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                    . '<i class="fa-solid fa-rotate-left"></i><span>Restore</span></a>';
            }

            $actions = $menuItems === ''
                ? '<span class="crm-cell-empty">—</span>'
                : '<div class="crm-action-menu">'
                    . '<button type="button" class="crm-action-dots" title="Actions" aria-label="Actions" aria-expanded="false" aria-haspopup="true">'
                    . '<i class="fa-solid fa-ellipsis-vertical"></i></button>'
                    . '<div class="crm-action-dropdown" role="menu" hidden>' . $menuItems . '</div></div>';

            $dDate = (string) ($row['dispatch_date'] ?? '');
            $dDateDisp = ($dDate !== '' && strtotime($dDate)) ? date('d-m-Y', strtotime($dDate)) : '—';
            $statusHtml = salesStatusBadgeHtml((int) ($row['sales_status_id'] ?? 0), 'dispatch');

            $soId = (int) ($row['sales_order_id'] ?? 0);
            $soNo = trim((string) ($row['sales_order_no'] ?? ''));
            $soHtml = $soId > 0
                ? '<a class="crm-link" href="' . htmlspecialchars(app_url('sales_order/view.php?id=' . $soId)) . '"><span class="code-badge">'
                    . htmlspecialchars($soNo !== '' ? $soNo : ('#' . $soId)) . '</span></a>'
                : '<span class="crm-cell-empty">—</span>';

            $totalQty = (float) ($row['total_qty'] ?? 0);
            $qtyLabel = rtrim(rtrim(number_format($totalQty, 3, '.', ''), '0'), '.');
            if ($qtyLabel === '') {
                $qtyLabel = '0';
            }

            $data[] = [
                '<span class="crm-sr">' . ($sr++) . '</span>',
                '<span class="code-badge">' . htmlspecialchars((string) $row['dispatch_no']) . '</span>',
                htmlspecialchars($dDateDisp),
                $soHtml,
                '<span class="crm-name-cell">' . htmlspecialchars((string) ($row['customer_name'] ?? '')) . '</span>',
                htmlspecialchars((string) ($row['warehouse_name'] ?? '—')),
                '<span class="crm-qty-cell">' . htmlspecialchars($qtyLabel) . '</span>',
                $statusHtml,
                $actions,
            ];
        }
    }

    return ['data' => $data];
}

function updateDispatchSalesStatus($dispatchId, $statusId, $userId = 0)
{
    $dispatchId = (int) $dispatchId;
    $statusId = (int) $statusId;
    if ($dispatchId <= 0 || $statusId <= 0) {
        return ['ok' => false, 'error' => 'Invalid request.'];
    }
    if (!function_exists('getNextSalesStatus')) {
        require_once __DIR__ . '/master_helper.php';
    }
    $row = getDispatchRow($dispatchId);
    if (!$row || !dbIsStatusActive($row['status'] ?? 0)) {
        return ['ok' => false, 'error' => 'Dispatch not found.'];
    }
    $currentId = (int) ($row['sales_status_id'] ?? 0);
    $next = getNextSalesStatus('dispatch', $currentId);
    if (!$next || (int) ($next['id'] ?? 0) !== $statusId) {
        return ['ok' => false, 'error' => 'Only the next status is allowed.'];
    }
    $conn = getDBConnection();
    ensureDispatchTables($conn);
    $userId = (int) $userId;
    if ($userId <= 0) {
        $userId = function_exists('auditUserId') ? auditUserId() : 0;
    }
    $ok = $conn->query(
        'UPDATE dispatch SET sales_status_id = ' . $statusId . ', updated_by = ' . $userId
        . ' WHERE id = ' . $dispatchId
    );
    if (!$ok) {
        return ['ok' => false, 'error' => 'Failed to update status.'];
    }
    return [
        'ok' => true,
        'message' => 'Status updated.',
        'status_id' => $statusId,
        'status_name' => (string) ($next['name'] ?? ''),
    ];
}
