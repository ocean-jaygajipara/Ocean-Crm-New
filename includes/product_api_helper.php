<?php
/**
 * Ocean CRM — Product Category / Subcategory API helpers
 * (add_edit cascade flow: category → subcategory)
 */
require_once __DIR__ . '/dbsync.php';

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
    $status = apiNormalizeRecordStatusFilter($input['status'] ?? 'active');

    $where = [];
    $types = '';
    $params = [];

    if ($status === 'active') {
        $where[] = "c.status = 'active'";
    } elseif ($status === 'inactive') {
        $where[] = "c.status = 'inactive'";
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

    $sql = 'SELECT c.id, c.name, c.status, c.platform, c.created_at, c.updated_at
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
                'id'         => (string) ((int) ($row['id'] ?? 0)),
                'name'       => (string) ($row['name'] ?? ''),
                'status'     => apiRecordStatusLabel($row['status'] ?? 0),
                'platform'   => normalizeApiPlatform($row['platform'] ?? 'web'),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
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
    $status = apiNormalizeRecordStatusFilter($input['status'] ?? 'active');

    $where = [];
    $types = '';
    $params = [];

    if ($status === 'active') {
        $where[] = "s.status = 'active'";
    } elseif ($status === 'inactive') {
        $where[] = "s.status = 'inactive'";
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

    $sql = 'SELECT s.id, s.name, s.status, s.platform, s.product_category_id, s.created_at, s.updated_at,
                   c.name AS product_category_name
            FROM master_product_subcategories s
            LEFT JOIN master_product_categories c ON c.id = s.product_category_id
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
                'id'                     => (string) ((int) ($row['id'] ?? 0)),
                'product_category_id'    => (string) ((int) ($row['product_category_id'] ?? 0)),
                'product_category_name'  => (string) ($row['product_category_name'] ?? ''),
                'name'                   => (string) ($row['name'] ?? ''),
                'status'                 => apiRecordStatusLabel($row['status'] ?? 0),
                'platform'               => normalizeApiPlatform($row['platform'] ?? 'web'),
                'created_at'             => (string) ($row['created_at'] ?? ''),
                'updated_at'             => (string) ($row['updated_at'] ?? ''),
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
