<?php
/**
 * Ocean CRM — Product Category / Subcategory API helpers
 * (add_edit cascade flow: category → subcategory)
 */

/**
 * Product category list
 * @return array{ok:bool,error:string,http:int,items:array}
 */
function productApiCategoryList(array $input = [])
{
    $conn = getDBConnection();
    if (function_exists('ensureMasterTables')) {
        ensureMasterTables($conn);
    }

    $search = trim((string) ($input['search'] ?? ($input['q'] ?? '')));
    $status = strtolower(trim((string) ($input['status'] ?? 'active')));
    if (!in_array($status, ['active', 'deleted', 'all'], true)) {
        $status = 'active';
    }

    $where = [];
    $types = '';
    $params = [];

    if ($status === 'active') {
        $where[] = 'c.status = 1';
    } elseif ($status === 'deleted') {
        $where[] = 'c.status = 0';
    }
    if ($search !== '') {
        $where[] = 'c.name LIKE ?';
        $types .= 's';
        $params[] = '%' . $search . '%';
    }
    if ($where === []) {
        $where[] = '1=1';
    }
    $whereSql = implode(' AND ', $where);

    $sql = 'SELECT c.id, c.name, c.sort_order, c.status
            FROM master_product_categories c
            WHERE ' . $whereSql . '
            ORDER BY c.sort_order ASC, c.name ASC';

    if ($types !== '') {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($sql);
        $stmt = null;
    }

    $items = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = [
                'id'         => (int) ($row['id'] ?? 0),
                'name'       => (string) ($row['name'] ?? ''),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'status'     => ((int) ($row['status'] ?? 0) === 1) ? 'active' : 'deleted',
            ];
        }
    }
    if ($stmt) {
        $stmt->close();
    }

    return [
        'ok'    => true,
        'error' => '',
        'http'  => 200,
        'items' => $items,
    ];
}

/**
 * Product subcategory list
 * Filter: product_category_id (add_edit cascade)
 * @return array{ok:bool,error:string,http:int,items:array}
 */
function productApiSubcategoryList(array $input = [])
{
    $conn = getDBConnection();
    if (function_exists('ensureMasterTables')) {
        ensureMasterTables($conn);
    }

    $search = trim((string) ($input['search'] ?? ($input['q'] ?? '')));
    $categoryId = (int) ($input['product_category_id'] ?? ($input['category_id'] ?? 0));
    $status = strtolower(trim((string) ($input['status'] ?? 'active')));
    if (!in_array($status, ['active', 'deleted', 'all'], true)) {
        $status = 'active';
    }

    $where = [];
    $types = '';
    $params = [];

    if ($status === 'active') {
        $where[] = 's.status = 1';
    } elseif ($status === 'deleted') {
        $where[] = 's.status = 0';
    }
    if ($categoryId > 0) {
        $where[] = 's.product_category_id = ?';
        $types .= 'i';
        $params[] = $categoryId;
    }
    if ($search !== '') {
        $where[] = 's.name LIKE ?';
        $types .= 's';
        $params[] = '%' . $search . '%';
    }
    if ($where === []) {
        $where[] = '1=1';
    }
    $whereSql = implode(' AND ', $where);

    $sql = 'SELECT s.id, s.name, s.sort_order, s.status, s.product_category_id
            FROM master_product_subcategories s
            WHERE ' . $whereSql . '
            ORDER BY s.sort_order ASC, s.name ASC';

    if ($types !== '') {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($sql);
        $stmt = null;
    }

    $items = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = [
                'id'                  => (int) ($row['id'] ?? 0),
                'name'                => (string) ($row['name'] ?? ''),
                'sort_order'          => (int) ($row['sort_order'] ?? 0),
                'status'              => ((int) ($row['status'] ?? 0) === 1) ? 'active' : 'deleted',
                'product_category_id' => (int) ($row['product_category_id'] ?? 0),
            ];
        }
    }
    if ($stmt) {
        $stmt->close();
    }

    return [
        'ok'    => true,
        'error' => '',
        'http'  => 200,
        'items' => $items,
    ];
}
