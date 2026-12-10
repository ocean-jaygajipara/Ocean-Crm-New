<?php
/**
 * Inventory helper — product stock + stock history
 */

function ensureInventoryTables($conn = null)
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
    if (!function_exists('ensureWarehouseDefaults')) {
        require_once __DIR__ . '/master_helper.php';
    }
    if (function_exists('ensureWarehouseDefaults')) {
        ensureWarehouseDefaults($conn);
    }
    repairProductStockHistoryBalances($conn);
}

/**
 * One-time / idempotent: quantity column = closing balance after each movement.
 */
function repairProductStockHistoryBalances($conn = null)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!dbTableExists($conn, 'product_stock_history')) {
        return;
    }
    // Stamp so we do not rewrite on every request after first fix in this PHP process;
    // still safe to recompute whenever called once per request lifecycle above.
    $keysRes = $conn->query(
        "SELECT DISTINCT warehouse_id, product_id, variant_id
         FROM product_stock_history
         WHERE status = 'active'
         ORDER BY warehouse_id, product_id, variant_id"
    );
    if (!$keysRes) {
        return;
    }
    while ($key = $keysRes->fetch_assoc()) {
        $wid = (int) ($key['warehouse_id'] ?? 0);
        $pid = (int) ($key['product_id'] ?? 0);
        $vid = (int) ($key['variant_id'] ?? 0);
        $hist = $conn->query(
            "SELECT id, credit, debit FROM product_stock_history
             WHERE warehouse_id = {$wid} AND product_id = {$pid} AND variant_id = {$vid}
               AND status = 'active'
             ORDER BY entry_date ASC, id ASC"
        );
        if (!$hist) {
            continue;
        }
        $balance = 0.0;
        while ($h = $hist->fetch_assoc()) {
            $balance += (float) ($h['credit'] ?? 0) - (float) ($h['debit'] ?? 0);
            if ($balance < 0) {
                $balance = 0.0;
            }
            $balSql = number_format($balance, 3, '.', '');
            $conn->query(
                'UPDATE product_stock_history
                 SET quantity = ' . $balSql . '
                 WHERE id = ' . (int) $h['id']
            );
        }
    }
}

function inventoryFormatQty($qty)
{
    $n = (float) $qty;
    if (abs($n - round($n)) < 0.00001) {
        return (string) (int) round($n);
    }
    return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
}

/**
 * Qty badge by min/max:
 * qty > max → green | qty < min → red | else → orange
 */
function inventoryStockQtyBadgeHtml($qty, $minStock, $maxStock)
{
    $qty = (float) $qty;
    $minStock = (float) $minStock;
    $maxStock = (float) $maxStock;
    $label = inventoryFormatQty($qty);

    if ($maxStock > 0 && $qty > $maxStock) {
        $bg = '#16a34a';
        $title = 'Above max stock';
    } elseif ($qty < $minStock) {
        $bg = '#dc2626';
        $title = 'Below min stock';
    } else {
        $bg = '#ea580c';
        $title = 'Within min–max range';
    }

    return '<span class="crm-stock-qty-badge" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"'
        . ' style="display:inline-block;min-width:42px;padding:3px 10px;border-radius:999px;'
        . 'background:' . $bg . ';color:#fff;font-weight:700;font-size:12px;text-align:center;">'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
        . '</span>';
}

function getOrCreateProductStockRow($conn, $warehouseId, $productId, $variantId = 0)
{
    $warehouseId = (int) $warehouseId;
    $productId = (int) $productId;
    $variantId = (int) $variantId;
    if ($warehouseId <= 0 || $productId <= 0) {
        return null;
    }
    $res = $conn->query(
        'SELECT * FROM product_stock
         WHERE warehouse_id = ' . $warehouseId . '
           AND product_id = ' . $productId . '
           AND variant_id = ' . $variantId . '
           AND status = \'active\'
         LIMIT 1'
    );
    if ($res && ($row = $res->fetch_assoc())) {
        return $row;
    }
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $ok = $conn->query(
        'INSERT INTO product_stock
            (warehouse_id, product_id, variant_id, qty, min_stock, max_stock, status, created_by, updated_by)
         VALUES
            (' . $warehouseId . ', ' . $productId . ', ' . $variantId . ", 0, 0, 0, 'active', {$uid}, {$uid})"
    );
    if (!$ok) {
        // Race on unique key — fetch again
        $res2 = $conn->query(
            'SELECT * FROM product_stock
             WHERE warehouse_id = ' . $warehouseId . '
               AND product_id = ' . $productId . '
               AND variant_id = ' . $variantId . '
             LIMIT 1'
        );
        return ($res2 && ($r2 = $res2->fetch_assoc())) ? $r2 : null;
    }
    $id = (int) $conn->insert_id;
    $res3 = $conn->query('SELECT * FROM product_stock WHERE id = ' . $id . ' LIMIT 1');
    return ($res3 && ($r3 = $res3->fetch_assoc())) ? $r3 : null;
}

/**
 * Current stock qty for warehouse + product(+variant) pairs.
 * Keys: "{product_id}:{variant_id}" => float qty (0 if no row).
 *
 * @param int $warehouseId
 * @param list<array{product_id:int,variant_id?:int}> $pairs
 * @return array<string,float>
 */
function getWarehouseProductStockMap($warehouseId, array $pairs)
{
    $warehouseId = (int) $warehouseId;
    $map = [];
    foreach ($pairs as $p) {
        $pid = (int) ($p['product_id'] ?? 0);
        $vid = (int) ($p['variant_id'] ?? 0);
        if ($pid <= 0) {
            continue;
        }
        $map[$pid . ':' . $vid] = 0.0;
    }
    if ($warehouseId <= 0 || $map === []) {
        return $map;
    }
    $conn = getDBConnection();
    ensureInventoryTables($conn);
    $productIds = [];
    foreach (array_keys($map) as $key) {
        $productIds[] = (int) explode(':', $key, 2)[0];
    }
    $productIds = array_values(array_unique(array_filter($productIds)));
    if ($productIds === []) {
        return $map;
    }
    $inList = implode(',', $productIds);
    $res = $conn->query(
        'SELECT product_id, variant_id, qty FROM product_stock
         WHERE warehouse_id = ' . $warehouseId . '
           AND product_id IN (' . $inList . ")
           AND status = 'active'"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $key = (int) ($row['product_id'] ?? 0) . ':' . (int) ($row['variant_id'] ?? 0);
            if (array_key_exists($key, $map)) {
                $map[$key] = (float) ($row['qty'] ?? 0);
            }
        }
    }
    return $map;
}

/**
 * Apply stock movement and insert history. Returns ['ok'=>bool,'error'=>string,'id'=>int]
 */
function saveProductStockHistory(array $input)
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);

    $warehouseId = (int) ($input['warehouse_id'] ?? 0);
    $productId = (int) ($input['product_id'] ?? 0);
    $variantId = (int) ($input['variant_id'] ?? 0);
    $credit = (float) ($input['credit'] ?? 0);
    $debit = (float) ($input['debit'] ?? 0);
    $entryDate = trim((string) ($input['entry_date'] ?? ''));
    $remark = trim((string) ($input['remark'] ?? ''));
    $minStock = isset($input['min_stock']) ? (float) $input['min_stock'] : null;
    $maxStock = isset($input['max_stock']) ? (float) $input['max_stock'] : null;

    if ($warehouseId <= 0) {
        return ['ok' => false, 'error' => 'Warehouse is required.', 'id' => 0];
    }
    if ($productId <= 0) {
        return ['ok' => false, 'error' => 'Product is required.', 'id' => 0];
    }
    if ($entryDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        $entryDate = date('Y-m-d');
    }
    if ($credit < 0) {
        $credit = 0;
    }
    if ($debit < 0) {
        $debit = 0;
    }
    if ($credit <= 0 && $debit <= 0) {
        return ['ok' => false, 'error' => 'Enter Credit or Debit quantity.', 'id' => 0];
    }
    if ($credit > 0 && $debit > 0) {
        return ['ok' => false, 'error' => 'Enter either Credit or Debit, not both.', 'id' => 0];
    }

    $stock = getOrCreateProductStockRow($conn, $warehouseId, $productId, $variantId);
    if (!$stock) {
        return ['ok' => false, 'error' => 'Unable to create stock row.', 'id' => 0];
    }

    $currentQty = (float) ($stock['qty'] ?? 0);
    $newQty = $currentQty + $credit - $debit;
    if ($newQty < 0) {
        return [
            'ok' => false,
            'error' => 'Insufficient stock. Available: ' . inventoryFormatQty($currentQty),
            'id' => 0,
        ];
    }

    // quantity = closing balance after this movement (not the credit/debit amount)
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $dateEsc = $conn->real_escape_string($entryDate);
    $remarkEsc = $conn->real_escape_string($remark);
    $qtySql = number_format($newQty, 3, '.', '');
    $creditSql = number_format($credit, 3, '.', '');
    $debitSql = number_format($debit, 3, '.', '');
    $newQtySql = number_format($newQty, 3, '.', '');

    $ownTx = empty($input['in_transaction']);
    if ($ownTx) {
        $conn->begin_transaction();
    }
    try {
        $ins = $conn->query(
            "INSERT INTO product_stock_history
                (warehouse_id, product_id, variant_id, quantity, credit, debit, entry_date, remark, status, created_by, updated_by)
             VALUES
                ({$warehouseId}, {$productId}, {$variantId}, {$qtySql}, {$creditSql}, {$debitSql},
                 '{$dateEsc}', '{$remarkEsc}', 'active', {$uid}, {$uid})"
        );
        if (!$ins) {
            throw new Exception('Failed to save stock history.');
        }
        $historyId = (int) $conn->insert_id;

        $extra = '';
        if ($minStock !== null) {
            $extra .= ', min_stock = ' . number_format(max(0, $minStock), 3, '.', '');
        }
        if ($maxStock !== null) {
            $extra .= ', max_stock = ' . number_format(max(0, $maxStock), 3, '.', '');
        }

        $upd = $conn->query(
            'UPDATE product_stock
             SET qty = ' . $newQtySql . ',
                 updated_by = ' . $uid . ',
                 status = \'active\',
                 deleted_at = NULL,
                 deleted_by = 0' . $extra . '
             WHERE id = ' . (int) $stock['id']
        );
        if (!$upd) {
            throw new Exception('Failed to update product stock.');
        }

        if ($ownTx) {
            $conn->commit();
        }
        return ['ok' => true, 'error' => '', 'id' => $historyId];
    } catch (Exception $e) {
        if ($ownTx) {
            $conn->rollback();
        }
        return ['ok' => false, 'error' => $e->getMessage(), 'id' => 0];
    }
}

function updateProductStockLimits($stockId, $minStock, $maxStock)
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);
    $stockId = (int) $stockId;
    if ($stockId <= 0) {
        return ['ok' => false, 'error' => 'Invalid stock record.'];
    }
    $minStock = max(0, (float) $minStock);
    $maxStock = max(0, (float) $maxStock);
    if ($maxStock > 0 && $minStock > $maxStock) {
        return ['ok' => false, 'error' => 'Min stock cannot be greater than Max stock.'];
    }
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $ok = $conn->query(
        'UPDATE product_stock
         SET min_stock = ' . number_format($minStock, 3, '.', '') . ',
             max_stock = ' . number_format($maxStock, 3, '.', '') . ',
             updated_by = ' . $uid . "
         WHERE id = {$stockId} AND status = 'active'"
    );
    if (!$ok || $conn->affected_rows < 0) {
        return ['ok' => false, 'error' => 'Unable to update stock limits.'];
    }
    return ['ok' => true, 'error' => ''];
}

function softDeleteProductStockHistory($id)
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid history record.'];
    }
    $res = $conn->query(
        "SELECT * FROM product_stock_history WHERE id = {$id} AND status = 'active' LIMIT 1"
    );
    $row = ($res && ($r = $res->fetch_assoc())) ? $r : null;
    if (!$row) {
        return ['ok' => false, 'error' => 'History record not found.'];
    }

    $credit = (float) ($row['credit'] ?? 0);
    $debit = (float) ($row['debit'] ?? 0);
    $stock = getOrCreateProductStockRow(
        $conn,
        (int) $row['warehouse_id'],
        (int) $row['product_id'],
        (int) $row['variant_id']
    );
    if (!$stock) {
        return ['ok' => false, 'error' => 'Stock row not found.'];
    }

    // Reverse the movement
    $currentQty = (float) ($stock['qty'] ?? 0);
    $newQty = $currentQty - $credit + $debit;
    if ($newQty < 0) {
        return [
            'ok' => false,
            'error' => 'Cannot delete: reversing would make stock negative.',
        ];
    }

    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $nowEsc = $conn->real_escape_string($now);
    $conn->begin_transaction();
    try {
        $conn->query(
            "UPDATE product_stock_history
             SET status = 'inactive', deleted_at = '{$nowEsc}', deleted_by = {$uid}, updated_by = {$uid}
             WHERE id = {$id}"
        );
        $conn->query(
            'UPDATE product_stock
             SET qty = ' . number_format($newQty, 3, '.', '') . ", updated_by = {$uid}
             WHERE id = " . (int) $stock['id']
        );
        $conn->commit();
        return ['ok' => true, 'error' => '', 'message' => 'Stock history soft-deleted. Stock reversed.'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function restoreProductStockHistory($id)
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);
    $id = (int) $id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Invalid history record.'];
    }
    $res = $conn->query(
        "SELECT * FROM product_stock_history WHERE id = {$id} AND status = 'inactive' LIMIT 1"
    );
    $row = ($res && ($r = $res->fetch_assoc())) ? $r : null;
    if (!$row) {
        return ['ok' => false, 'error' => 'History record not found or already active.'];
    }

    $credit = (float) ($row['credit'] ?? 0);
    $debit = (float) ($row['debit'] ?? 0);
    $stock = getOrCreateProductStockRow(
        $conn,
        (int) $row['warehouse_id'],
        (int) $row['product_id'],
        (int) $row['variant_id']
    );
    if (!$stock) {
        return ['ok' => false, 'error' => 'Stock row not found.'];
    }

    // Re-apply original movement
    $currentQty = (float) ($stock['qty'] ?? 0);
    $newQty = $currentQty + $credit - $debit;
    if ($newQty < 0) {
        return [
            'ok' => false,
            'error' => 'Cannot restore: stock would become negative.',
        ];
    }

    $uid = (int) ($_SESSION['user_id'] ?? 0);
    $conn->begin_transaction();
    try {
        $conn->query(
            "UPDATE product_stock_history
             SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = {$uid}
             WHERE id = {$id}"
        );
        $conn->query(
            'UPDATE product_stock
             SET qty = ' . number_format($newQty, 3, '.', '') . ", updated_by = {$uid}
             WHERE id = " . (int) $stock['id']
        );
        $conn->commit();
        return ['ok' => true, 'error' => '', 'message' => 'Stock history restored.'];
    } catch (Exception $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function productStockAjaxListJson()
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);

    $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
    $categoryId = (int) ($_POST['product_category_id'] ?? 0);
    $subcategoryId = (int) ($_POST['product_subcategory_id'] ?? 0);
    $productId = (int) ($_POST['product_id'] ?? 0);
    $q = trim((string) ($_POST['q'] ?? ''));

    $where = ["ps.status = 'active'"];
    if ($warehouseId > 0) {
        $where[] = 'ps.warehouse_id = ' . $warehouseId;
    }
    if ($categoryId > 0) {
        $where[] = 'p.product_category_id = ' . $categoryId;
    }
    if ($subcategoryId > 0) {
        $where[] = 'p.product_subcategory_id = ' . $subcategoryId;
    }
    if ($productId > 0) {
        $where[] = 'ps.product_id = ' . $productId;
    }
    if ($q !== '') {
        $likeEsc = $conn->real_escape_string('%' . $q . '%');
        $where[] = "(p.name LIKE '{$likeEsc}' OR p.code LIKE '{$likeEsc}' OR v.name LIKE '{$likeEsc}' OR v.code LIKE '{$likeEsc}' OR w.name LIKE '{$likeEsc}')";
    }

    $sql = "SELECT ps.id, ps.qty, ps.min_stock, ps.max_stock, ps.warehouse_id, ps.product_id, ps.variant_id,
                   w.name AS warehouse_name,
                   c.name AS category_name,
                   sc.name AS subcategory_name,
                   p.name AS product_name,
                   p.code AS product_code,
                   v.name AS variant_name,
                   v.code AS variant_code
            FROM product_stock ps
            LEFT JOIN master_warehouses w ON w.id = ps.warehouse_id
            LEFT JOIN master_products p ON p.id = ps.product_id
            LEFT JOIN master_product_categories c ON c.id = p.product_category_id
            LEFT JOIN master_product_subcategories sc ON sc.id = p.product_subcategory_id
            LEFT JOIN master_product_variants v ON v.id = ps.variant_id
            WHERE " . implode(' AND ', $where) . '
            ORDER BY w.name ASC, p.name ASC, v.name ASC
            LIMIT 2000';

    $res = $conn->query($sql);
    $data = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $prodLabel = (string) ($row['product_name'] ?? '');
            $varName = trim((string) ($row['variant_name'] ?? ''));
            if ($varName !== '') {
                $prodLabel .= ' (' . $varName . ')';
            }
            $code = trim((string) ($row['variant_code'] ?? ''));
            if ($code === '') {
                $code = trim((string) ($row['product_code'] ?? ''));
            }
            $data[] = [
                'warehouse_name' => htmlspecialchars((string) ($row['warehouse_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'category_name' => htmlspecialchars((string) ($row['category_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'subcategory_name' => htmlspecialchars((string) ($row['subcategory_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'product_name' => htmlspecialchars($prodLabel !== '' ? $prodLabel : '—', ENT_QUOTES, 'UTF-8'),
                'product_code' => htmlspecialchars($code !== '' ? $code : '—', ENT_QUOTES, 'UTF-8'),
                'qty' => inventoryStockQtyBadgeHtml(
                    $row['qty'] ?? 0,
                    $row['min_stock'] ?? 0,
                    $row['max_stock'] ?? 0
                ),
                'min_stock' => inventoryFormatQty($row['min_stock'] ?? 0),
                'max_stock' => inventoryFormatQty($row['max_stock'] ?? 0),
            ];
        }
    }

    return ['data' => $data];
}

function productStockHistoryAjaxListJson()
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);

    $warehouseId = (int) ($_POST['warehouse_id'] ?? 0);
    $categoryId = (int) ($_POST['product_category_id'] ?? 0);
    $subcategoryId = (int) ($_POST['product_subcategory_id'] ?? 0);
    $productId = (int) ($_POST['product_id'] ?? 0);
    $dateFrom = trim((string) ($_POST['date_from'] ?? ''));
    $dateTo = trim((string) ($_POST['date_to'] ?? ''));
    $q = trim((string) ($_POST['q'] ?? ''));
    $recordStatus = 'active';
    if (function_exists('apiNormalizeRecordStatusFilter')) {
        $recordStatus = apiNormalizeRecordStatusFilter($_POST['record_status'] ?? 'active');
    }
    $canDelete = function_exists('canAccess') && canAccess('inventory', 'delete');
    if (!$canDelete && $recordStatus !== 'active') {
        $recordStatus = 'active';
    }

    $where = [];
    if ($recordStatus === 'active') {
        $where[] = "h.status = 'active'";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "h.status = 'inactive'";
    }

    if ($warehouseId > 0) {
        $where[] = 'h.warehouse_id = ' . $warehouseId;
    }
    if ($categoryId > 0) {
        $where[] = 'p.product_category_id = ' . $categoryId;
    }
    if ($subcategoryId > 0) {
        $where[] = 'p.product_subcategory_id = ' . $subcategoryId;
    }
    if ($productId > 0) {
        $where[] = 'h.product_id = ' . $productId;
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = "h.entry_date >= '" . $conn->real_escape_string($dateFrom) . "'";
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = "h.entry_date <= '" . $conn->real_escape_string($dateTo) . "'";
    }
    if ($q !== '') {
        $likeEsc = $conn->real_escape_string('%' . $q . '%');
        $where[] = "(p.name LIKE '{$likeEsc}' OR p.code LIKE '{$likeEsc}' OR v.name LIKE '{$likeEsc}' OR h.remark LIKE '{$likeEsc}' OR w.name LIKE '{$likeEsc}')";
    }
    if ($where === []) {
        $where[] = '1=1';
    }

    $sql = "SELECT h.*,
                   w.name AS warehouse_name,
                   c.name AS category_name,
                   sc.name AS subcategory_name,
                   p.name AS product_name,
                   v.name AS variant_name
            FROM product_stock_history h
            LEFT JOIN master_warehouses w ON w.id = h.warehouse_id
            LEFT JOIN master_products p ON p.id = h.product_id
            LEFT JOIN master_product_categories c ON c.id = p.product_category_id
            LEFT JOIN master_product_subcategories sc ON sc.id = p.product_subcategory_id
            LEFT JOIN master_product_variants v ON v.id = h.variant_id
            WHERE " . implode(' AND ', $where) . '
            ORDER BY h.entry_date DESC, h.id DESC
            LIMIT 2000';

    $res = $conn->query($sql);
    $data = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $prodLabel = (string) ($row['product_name'] ?? '');
            $varName = trim((string) ($row['variant_name'] ?? ''));
            if ($varName !== '') {
                $prodLabel .= ' (' . $varName . ')';
            }
            $id = (int) ($row['id'] ?? 0);
            $isActive = (($row['status'] ?? '') === 'active');
            $label = trim($prodLabel !== '' ? $prodLabel : ('#' . $id));
            $escLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            $delUrl = app_url('inventory/product_stock_history/delete.php?id=' . $id);
            $restoreUrl = app_url('inventory/product_stock_history/restore.php?id=' . $id);
            $menuItems = '';
            if ($canDelete && $isActive) {
                $menuItems .= '<a href="' . htmlspecialchars($delUrl, ENT_QUOTES, 'UTF-8') . '" class="crm-action-item is-danger btn-delete" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                    . '<i class="fa-solid fa-trash"></i><span>Delete</span></a>';
            }
            if ($canDelete && !$isActive) {
                $menuItems .= '<a href="' . htmlspecialchars($restoreUrl, ENT_QUOTES, 'UTF-8') . '" class="crm-action-item is-success btn-restore" data-ajax="1" data-name="' . $escLabel . '" role="menuitem">'
                    . '<i class="fa-solid fa-rotate-left"></i><span>Restore</span></a>';
            }
            $actions = $menuItems === ''
                ? '<span class="crm-cell-empty">—</span>'
                : '<div class="crm-action-menu">'
                    . '<button type="button" class="crm-action-dots" title="Actions" aria-label="Actions" aria-expanded="false" aria-haspopup="true">'
                    . '<i class="fa-solid fa-ellipsis-vertical"></i></button>'
                    . '<div class="crm-action-dropdown" role="menu" hidden>' . $menuItems . '</div></div>';

            $entryDate = (string) ($row['entry_date'] ?? '');
            if ($entryDate !== '') {
                if (!function_exists('formatDateDisplay')) {
                    require_once __DIR__ . '/date_helper.php';
                }
                $entryDate = formatDateDisplay($entryDate);
            }

            $remarkRaw = trim((string) ($row['remark'] ?? ''));
            $remarkLower = strtolower($remarkRaw);
            $isReturned = (strpos($remarkLower, 'stock returned') !== false)
                || (strpos($remarkLower, 'dispatch deleted') !== false)
                || (
                    strpos($remarkLower, 'returned') !== false
                    && strpos($remarkLower, 'dispatch') !== false
                );

            $rowClass = 'crm-dt-row';
            if (!$isActive) {
                $rowClass .= ' is-stock-deleted';
            } elseif ($isReturned) {
                $rowClass .= ' is-stock-reversed';
            }

            $remarkHtml = htmlspecialchars($remarkRaw !== '' ? $remarkRaw : '—', ENT_QUOTES, 'UTF-8');
            if (!$isActive) {
                $remarkHtml = '<span class="crm-stock-tag is-deleted">Deleted</span> ' . $remarkHtml;
            } elseif ($isReturned) {
                $remarkHtml = '<span class="crm-stock-tag is-returned">Returned</span> ' . $remarkHtml;
            }

            $data[] = [
                'DT_RowClass' => $rowClass,
                'warehouse_name' => htmlspecialchars((string) ($row['warehouse_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'category_name' => htmlspecialchars((string) ($row['category_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'subcategory_name' => htmlspecialchars((string) ($row['subcategory_name'] ?? '—'), ENT_QUOTES, 'UTF-8'),
                'product_name' => htmlspecialchars($prodLabel !== '' ? $prodLabel : '—', ENT_QUOTES, 'UTF-8'),
                'quantity' => inventoryFormatQty($row['quantity'] ?? 0),
                'credit' => inventoryFormatQty($row['credit'] ?? 0),
                'debit' => inventoryFormatQty($row['debit'] ?? 0),
                'entry_date' => htmlspecialchars($entryDate !== '' ? $entryDate : '—', ENT_QUOTES, 'UTF-8'),
                'remark' => $remarkHtml,
                'action' => $actions,
            ];
        }
    }

    return ['data' => $data];
}

function inventoryAjaxOptionsJson()
{
    $conn = getDBConnection();
    ensureInventoryTables($conn);
    if (!function_exists('getActiveMasterRows')) {
        require_once __DIR__ . '/master_helper.php';
    }

    $type = trim((string) ($_GET['type'] ?? $_POST['type'] ?? ''));
    $parentId = (int) ($_GET['parent_id'] ?? $_POST['parent_id'] ?? 0);
    $items = [];

    if ($type === 'subcategory') {
        $rows = getActiveMasterOptionsByParent('product_subcategories', 'product_category_id', $parentId, 'name ASC');
        foreach ($rows as $r) {
            $items[] = ['id' => (int) $r['id'], 'name' => (string) $r['name']];
        }
    } elseif ($type === 'product') {
        $where = ["status = 'active'"];
        if ($parentId > 0) {
            // parent can be subcategory or category depending on flag
            $parentKey = trim((string) ($_GET['parent_key'] ?? $_POST['parent_key'] ?? 'product_subcategory_id'));
            if ($parentKey === 'product_category_id') {
                $where[] = 'product_category_id = ' . $parentId;
            } else {
                $where[] = 'product_subcategory_id = ' . $parentId;
            }
        }
        $catId = (int) ($_GET['category_id'] ?? $_POST['category_id'] ?? 0);
        $subId = (int) ($_GET['subcategory_id'] ?? $_POST['subcategory_id'] ?? 0);
        if ($catId > 0) {
            $where[] = 'product_category_id = ' . $catId;
        }
        if ($subId > 0) {
            $where[] = 'product_subcategory_id = ' . $subId;
        }
        $res = $conn->query(
            'SELECT id, name, code FROM master_products WHERE ' . implode(' AND ', $where) . ' ORDER BY name ASC LIMIT 500'
        );
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $label = (string) ($r['name'] ?? '');
                $code = trim((string) ($r['code'] ?? ''));
                if ($code !== '') {
                    $label .= ' (' . $code . ')';
                }
                $items[] = ['id' => (int) $r['id'], 'name' => $label];
            }
        }
    } elseif ($type === 'variant') {
        $res = $conn->query(
            "SELECT id, name, code FROM master_product_variants
             WHERE status = 'active' AND product_id = " . max(0, $parentId) . '
             ORDER BY sort_order ASC, name ASC LIMIT 200'
        );
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $label = (string) ($r['name'] ?? '');
                $code = trim((string) ($r['code'] ?? ''));
                if ($code !== '') {
                    $label .= ' (' . $code . ')';
                }
                $items[] = ['id' => (int) $r['id'], 'name' => $label];
            }
        }
    }

    return ['ok' => true, 'items' => $items];
}
