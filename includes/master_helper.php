<?php
/**
 * CRM Master Helper — tables + CRUD
 * Uses shared getDBConnection() — do not close mid-request.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/dbsync.php';
require_once __DIR__ . '/masters_config.php';
require_once __DIR__ . '/date_helper.php';

function ensureMasterTables($conn = null)
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;

    if ($conn === null) {
        $conn = getDBConnection();
    }

    // Schema only on page load — never re-seed (seed is slow with large location data)
    syncDatabase($conn, false);
}

/**
 * If a status/source master has rows but no is_default, mark the first active row.
 * Does not insert any static master data.
 */
function ensureStatusMasterDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    foreach ([
        'master_inquiry_statuses',
        'master_follow_up_statuses',
        'master_inquiry_sources',
    ] as $table) {
        if (!dbTableExists($conn, $table)) {
            continue;
        }
        $cols = dbTableColumns($conn, $table);
        if (!in_array('is_default', $cols, true)) {
            continue;
        }
        $cnt = $conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE status = 'active' AND is_default = 1");
        $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
        if ($has > 0) {
            continue;
        }
        $pick = $conn->query(
            "SELECT id FROM `{$table}` WHERE status = 'active' ORDER BY sort_order ASC, id ASC LIMIT 1"
        );
        $pickId = ($pick && ($pr = $pick->fetch_assoc())) ? (int) $pr['id'] : 0;
        if ($pickId > 0) {
            $conn->query("UPDATE `{$table}` SET is_default = 1 WHERE id = {$pickId}");
        }
    }
}

/**
 * Seed Inquiry Status / Follow-Up Status / Source of Inquiry (insert missing by name).
 *
 * @param array{force?:bool} $opts force unused for now — always fills missing names
 * @return array{ok:bool,message:string,counts:array<string,int>}
 */
function seedInquiryPipelineMasters($conn = null, array $opts = []): array
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    ensureMasterTables($conn);

    $sets = [
        'inquiry_statuses' => [
            'table' => 'master_inquiry_statuses',
            'rows' => [
                ['name' => 'New', 'code' => 'NEW', 'color' => '#e08a0a', 'is_default' => 1, 'sort' => 1],
                ['name' => 'In Progress', 'code' => 'IN_PROGRESS', 'color' => '#2563EB', 'is_default' => 0, 'sort' => 2],
                ['name' => 'Follow-Up', 'code' => 'FOLLOW_UP', 'color' => '#7C3AED', 'is_default' => 0, 'sort' => 3],
                ['name' => 'Quotation Sent', 'code' => 'QUOTATION', 'color' => '#0891B2', 'is_default' => 0, 'sort' => 4],
                ['name' => 'Converted', 'code' => 'CONVERTED', 'color' => '#16A34A', 'is_default' => 0, 'sort' => 5],
                ['name' => 'Closed', 'code' => 'CLOSED', 'color' => '#64748B', 'is_default' => 0, 'sort' => 6],
                ['name' => 'Lost', 'code' => 'LOST', 'color' => '#DC2626', 'is_default' => 0, 'sort' => 7],
            ],
        ],
        'follow_up_statuses' => [
            'table' => 'master_follow_up_statuses',
            'rows' => [
                ['name' => 'Pending', 'code' => 'PENDING', 'color' => '#e08a0a', 'is_default' => 1, 'sort' => 1],
                ['name' => 'Scheduled', 'code' => 'SCHEDULED', 'color' => '#2563EB', 'is_default' => 0, 'sort' => 2],
                ['name' => 'Done', 'code' => 'DONE', 'color' => '#16A34A', 'is_default' => 0, 'sort' => 3],
                ['name' => 'No Response', 'code' => 'NO_RESPONSE', 'color' => '#DC2626', 'is_default' => 0, 'sort' => 4],
                ['name' => 'Callback', 'code' => 'CALLBACK', 'color' => '#7C3AED', 'is_default' => 0, 'sort' => 5],
            ],
        ],
        'inquiry_sources' => [
            'table' => 'master_inquiry_sources',
            'rows' => [
                ['name' => 'Website', 'code' => 'WEB', 'color' => '#2563EB', 'is_default' => 1, 'sort' => 1],
                ['name' => 'Phone Call', 'code' => 'PHONE', 'color' => '#16A34A', 'is_default' => 0, 'sort' => 2],
                ['name' => 'WhatsApp', 'code' => 'WHATSAPP', 'color' => '#22C55E', 'is_default' => 0, 'sort' => 3],
                ['name' => 'Email', 'code' => 'EMAIL', 'color' => '#0891B2', 'is_default' => 0, 'sort' => 4],
                ['name' => 'Walk-in', 'code' => 'WALKIN', 'color' => '#e08a0a', 'is_default' => 0, 'sort' => 5],
                ['name' => 'Referral', 'code' => 'REFERRAL', 'color' => '#7C3AED', 'is_default' => 0, 'sort' => 6],
                ['name' => 'IndiaMart', 'code' => 'INDIAMART', 'color' => '#2E7D32', 'is_default' => 0, 'sort' => 7],
                ['name' => 'TradeIndia', 'code' => 'TRADEINDIA', 'color' => '#C62828', 'is_default' => 0, 'sort' => 8],
                ['name' => 'Facebook', 'code' => 'FACEBOOK', 'color' => '#1877F2', 'is_default' => 0, 'sort' => 9],
            ],
        ],
    ];

    $counts = ['inquiry_statuses' => 0, 'follow_up_statuses' => 0, 'inquiry_sources' => 0];

    foreach ($sets as $key => $cfg) {
        $table = $cfg['table'];
        if (!dbTableExists($conn, $table)) {
            continue;
        }
        foreach ($cfg['rows'] as $row) {
            $name = trim((string) $row['name']);
            if ($name === '') {
                continue;
            }
            $nameEsc = $conn->real_escape_string($name);
            $exists = $conn->query(
                "SELECT id FROM `{$table}` WHERE name = '{$nameEsc}' LIMIT 1"
            );
            if ($exists && $exists->num_rows > 0) {
                continue;
            }
            $codeEsc = $conn->real_escape_string((string) ($row['code'] ?? ''));
            $colorEsc = $conn->real_escape_string((string) ($row['color'] ?? ''));
            $isDefault = !empty($row['is_default']) ? 1 : 0;
            $sort = (int) ($row['sort'] ?? 0);
            $ok = $conn->query(
                "INSERT INTO `{$table}` (name, code, color, is_default, sort_order, status)
                 VALUES (
                    '{$nameEsc}',
                    " . ($codeEsc !== '' ? "'{$codeEsc}'" : 'NULL') . ",
                    " . ($colorEsc !== '' ? "'{$colorEsc}'" : 'NULL') . ",
                    {$isDefault},
                    {$sort},
                    'active'
                 )"
            );
            if ($ok) {
                $counts[$key]++;
                if ($isDefault === 1) {
                    enforceSingleStatusDefault($table, (int) $conn->insert_id);
                }
            }
        }
    }

    ensureStatusMasterDefaults($conn);

    $total = array_sum($counts);
    return [
        'ok' => true,
        'message' => $total > 0
            ? "Inquiry masters seeded — statuses {$counts['inquiry_statuses']}, follow-up {$counts['follow_up_statuses']}, sources {$counts['inquiry_sources']}."
            : 'Inquiry masters already present. Nothing new inserted.',
        'counts' => $counts,
    ];
}

/**
 * Empty-table seed used by sync / ensureInquiryTables (once per request).
 */
function ensureInquiryPipelineDefaults($conn = null): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if ($conn === null) {
        $conn = getDBConnection();
    }
    $need = false;
    foreach (['master_inquiry_statuses', 'master_follow_up_statuses', 'master_inquiry_sources'] as $table) {
        if (!dbTableExists($conn, $table)) {
            continue;
        }
        $cnt = $conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE status = 'active'");
        $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
        if ($has <= 0) {
            $need = true;
            break;
        }
    }
    if ($need) {
        seedInquiryPipelineMasters($conn, []);
    }
}

/**
 * Seed Sales Status defaults (Quotation / Sales Order / Dispatch) if empty.
 */
function ensureSalesStatusDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!dbTableExists($conn, 'master_sales_statuses')) {
        return;
    }

    $defaults = [
        // Quotation — solid colors (readable as badge text)
        ['quotation', 'Pending', '#7C3AED', 1],
        ['quotation', 'Approval', '#D97706', 2],
        ['quotation', 'Order Generated', '#0891B2', 3],
        // Sales Order
        ['sales_order', 'Pending', '#7C3AED', 1],
        ['sales_order', 'Approve', '#2563EB', 2],
        ['sales_order', 'Create Dispatch', '#059669', 3],
        ['sales_order', 'Partially Dispatch', '#9333EA', 4],
        ['sales_order', 'Full Dispatch', '#65A30D', 5],
        // Dispatch
        ['dispatch', 'Pending', '#7C3AED', 1],
        ['dispatch', 'In Transit', '#0284C7', 2],
        ['dispatch', 'Delivered', '#16A34A', 3],
    ];
    foreach ($defaults as [$module, $name, $color, $sort]) {
        $moduleEsc = $conn->real_escape_string($module);
        $nameEsc = $conn->real_escape_string($name);
        $colorEsc = $conn->real_escape_string($color);
        $exists = $conn->query(
            "SELECT id FROM master_sales_statuses
             WHERE module_type = '{$moduleEsc}' AND name = '{$nameEsc}'
             LIMIT 1"
        );
        if ($exists && $exists->fetch_assoc()) {
            continue;
        }
        $conn->query(
            "INSERT INTO master_sales_statuses (module_type, name, color, sort_order, status)
             VALUES ('{$moduleEsc}', '{$nameEsc}', '{$colorEsc}', " . (int) $sort . ", 'active')"
        );
    }
}

/**
 * Active sales status rows for a module (quotation / sales_order / dispatch).
 * @return array<int, array{id:int,name:string,color:string,module_type:string}>
 */
function getSalesStatusRows($moduleType = 'quotation')
{
    static $cache = [];
    $moduleType = trim((string) $moduleType);
    if ($moduleType === '') {
        $moduleType = 'quotation';
    }
    if (isset($cache[$moduleType])) {
        return $cache[$moduleType];
    }
    $conn = getDBConnection();
    ensureMasterTables($conn);
    if (function_exists('ensureSalesStatusDefaults')) {
        ensureSalesStatusDefaults($conn);
    }
    $out = [];
    if (!dbTableExists($conn, 'master_sales_statuses')) {
        return $cache[$moduleType] = $out;
    }
    $modEsc = $conn->real_escape_string($moduleType);
    $res = $conn->query(
        "SELECT id, name, color, module_type
         FROM master_sales_statuses
         WHERE status = 'active' AND module_type = '{$modEsc}'
         ORDER BY sort_order ASC, name ASC, id ASC"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $out[$id] = [
                'id'          => $id,
                'name'        => (string) ($row['name'] ?? ''),
                'color'       => (string) ($row['color'] ?? ''),
                'module_type' => (string) ($row['module_type'] ?? $moduleType),
            ];
        }
    }
    return $cache[$moduleType] = $out;
}

/**
 * Default sales status id for module (Pending if present, else first).
 */
function getDefaultSalesStatusId($moduleType = 'quotation')
{
    $rows = getSalesStatusRows($moduleType);
    if ($rows === []) {
        return 0;
    }
    foreach ($rows as $id => $row) {
        if (strcasecmp((string) ($row['name'] ?? ''), 'Pending') === 0) {
            return (int) $id;
        }
    }
    $first = reset($rows);
    return (int) ($first['id'] ?? 0);
}

/**
 * Sales status id by exact name within module.
 */
function getSalesStatusIdByName($moduleType, $name)
{
    $name = trim((string) $name);
    if ($name === '') {
        return 0;
    }
    foreach (getSalesStatusRows($moduleType) as $id => $row) {
        if (strcasecmp((string) ($row['name'] ?? ''), $name) === 0) {
            return (int) $id;
        }
    }
    return 0;
}

/**
 * Ordered sales status list (sort_order).
 * @return list<array{id:int,name:string,color:string,module_type:string}>
 */
function getSalesStatusList($moduleType = 'quotation')
{
    return array_values(getSalesStatusRows($moduleType));
}

/**
 * Next status after current (by master sort order). Null if none / already last.
 * @return array{id:int,name:string,color:string,module_type:string}|null
 */
function getNextSalesStatus($moduleType, $currentStatusId)
{
    $list = getSalesStatusList($moduleType);
    if ($list === []) {
        return null;
    }
    $currentStatusId = (int) $currentStatusId;
    $idx = -1;
    foreach ($list as $i => $row) {
        if ((int) ($row['id'] ?? 0) === $currentStatusId) {
            $idx = $i;
            break;
        }
    }
    if ($idx < 0) {
        // Unknown / empty → first status is the starting point; next action = first
        return $list[0];
    }
    if (($idx + 1) >= count($list)) {
        return null;
    }
    return $list[$idx + 1];
}

/**
 * Whether this status step opens Sales Order form (Order Generate*).
 */
function isSalesStatusOrderGenerateStep(array $statusRow, $moduleType = 'quotation')
{
    $name = strtolower(trim((string) ($statusRow['name'] ?? '')));
    if ($name !== '' && strpos($name, 'order generate') !== false) {
        return true;
    }
    // Quotation last step is Order Generated — only treat "order generate" name as convert
    return false;
}

/**
 * Whether this Sales Order status step opens Dispatch form (Create Dispatch*).
 */
function isSalesStatusCreateDispatchStep(array $statusRow, $moduleType = 'sales_order')
{
    $name = strtolower(trim((string) ($statusRow['name'] ?? '')));
    if ($name !== '' && strpos($name, 'create dispatch') !== false) {
        return true;
    }
    if ($name !== '' && $name === 'dispatch') {
        return true;
    }
    return false;
}

/**
 * Status names where another partial dispatch is allowed (remaining qty).
 */
function isSalesStatusPartialDispatchOpen($statusIdOrRow, $moduleType = 'sales_order')
{
    if (is_array($statusIdOrRow)) {
        $name = strtolower(trim((string) ($statusIdOrRow['name'] ?? '')));
    } else {
        $rows = getSalesStatusRows($moduleType);
        $id = (int) $statusIdOrRow;
        $name = strtolower(trim((string) ($rows[$id]['name'] ?? '')));
    }
    if ($name === '') {
        return false;
    }
    if (strpos($name, 'partial') !== false) {
        return true;
    }
    if (strpos($name, 'create dispatch') !== false) {
        return true;
    }
    return false;
}

/**
 * Full Dispatch status — no more Create Dispatch.
 */
function isSalesStatusFullDispatch($statusIdOrRow, $moduleType = 'sales_order')
{
    if (is_array($statusIdOrRow)) {
        $name = strtolower(trim((string) ($statusIdOrRow['name'] ?? '')));
    } else {
        $rows = getSalesStatusRows($moduleType);
        $id = (int) $statusIdOrRow;
        $name = strtolower(trim((string) ($rows[$id]['name'] ?? '')));
    }
    return $name !== '' && strpos($name, 'full dispatch') !== false;
}

/**
 * Colored badge HTML for sales status.
 */
function salesStatusBadgeHtml($statusId, $moduleType = 'quotation')
{
    $rows = getSalesStatusRows($moduleType);
    if (function_exists('crmStatusBadgeHtml')) {
        return crmStatusBadgeHtml($statusId, $rows, '—');
    }
    $statusId = (int) $statusId;
    if ($statusId <= 0 || !isset($rows[$statusId])) {
        return '<span class="crm-cell-empty">—</span>';
    }
    $name = (string) ($rows[$statusId]['name'] ?? '');
    $color = (string) ($rows[$statusId]['color'] ?? '');
    $style = '';
    if ($color !== '') {
        $hex = preg_replace('/[^#0-9a-fA-F]/', '', $color);
        if ($hex !== '') {
            if ($hex[0] !== '#') {
                $hex = '#' . $hex;
            }
            $style = ' style="background:' . htmlspecialchars($hex) . '1F;color:' . htmlspecialchars($hex) . ';border:1px solid ' . htmlspecialchars($hex) . '55;"';
        }
    }
    return '<span class="inq-status-badge"' . $style . '>' . htmlspecialchars($name) . '</span>';
}

/**
 * Seed Transport By / Transporter Detail defaults if empty.
 */
function ensureTransportMasterDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (dbTableExists($conn, 'master_transport_by')) {
        $cnt = $conn->query('SELECT COUNT(*) AS c FROM master_transport_by');
        $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
        if ($has === 0) {
            $defaults = [
                ['By Road', 1],
                ['By Rail', 2],
                ['By Air', 3],
                ['Courier', 4],
                ['Self', 5],
            ];
            foreach ($defaults as [$name, $sort]) {
                $nameEsc = $conn->real_escape_string($name);
                $conn->query(
                    "INSERT INTO master_transport_by (name, sort_order, status)
                     VALUES ('{$nameEsc}', " . (int) $sort . ", 'active')"
                );
            }
        }
    }
    if (dbTableExists($conn, 'master_transporter_details')) {
        $cnt = $conn->query('SELECT COUNT(*) AS c FROM master_transporter_details');
        $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
        if ($has === 0) {
            $nameEsc = $conn->real_escape_string('Own Transport');
            $conn->query(
                "INSERT INTO master_transporter_details (name, sort_order, status)
                 VALUES ('{$nameEsc}', 1, 'active')"
            );
        }
    }
}

/**
 * Seed default Main Warehouse if empty.
 */
function ensureWarehouseDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!dbTableExists($conn, 'master_warehouses')) {
        return;
    }
    $cnt = $conn->query('SELECT COUNT(*) AS c FROM master_warehouses');
    $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
    if ($has > 0) {
        return;
    }
    $nameEsc = $conn->real_escape_string('Main Warehouse');
    $codeEsc = $conn->real_escape_string('MAIN');
    $conn->query(
        "INSERT INTO master_warehouses (name, code, sort_order, status)
         VALUES ('{$nameEsc}', '{$codeEsc}', 1, 'active')"
    );
}

/**
 * Seed one default Terms & Conditions template if the table is empty.
 */
function ensureTermsConditionsDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!dbTableExists($conn, 'master_terms_conditions')) {
        return;
    }
    $cnt = $conn->query('SELECT COUNT(*) AS c FROM master_terms_conditions');
    $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
    if ($has > 0) {
        return;
    }
    $name = 'Standard Terms & Conditions';
    $content = '<ol>'
        . '<li>Payment: 50% advance with order confirmation and balance before dispatch.</li>'
        . '<li>Delivery: As per agreed schedule from the date of advance receipt.</li>'
        . '<li>Prices: Quoted prices are exclusive of GST unless stated otherwise.</li>'
        . '<li>Warranty: As per manufacturer / company policy for the supplied products.</li>'
        . '<li>Cancellation: Orders once confirmed cannot be cancelled without written approval.</li>'
        . '<li>Jurisdiction: All disputes are subject to local jurisdiction only.</li>'
        . '</ol>';
    $nameEsc = $conn->real_escape_string($name);
    $contentEsc = $conn->real_escape_string($content);
    $conn->query(
        "INSERT INTO master_terms_conditions (name, content, sort_order, status)
         VALUES ('{$nameEsc}', '{$contentEsc}', 1, 'active')"
    );
}

/**
 * Seed default Follow-Up Reasons once if the table is completely empty.
 */
function ensureFollowUpReasonDefaults($conn = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if (!dbTableExists($conn, 'master_follow_up_reasons')) {
        return;
    }
    $cnt = $conn->query('SELECT COUNT(*) AS c FROM master_follow_up_reasons');
    $has = $cnt ? (int) ($cnt->fetch_assoc()['c'] ?? 0) : 0;
    if ($has > 0) {
        return;
    }
    $defaults = [
        ['Price Discussion', 1],
        ['Quotation Follow-Up', 2],
        ['Product Details / Demo', 3],
        ['Callback Requested', 4],
        ['Not Reachable / No Response', 5],
        ['Order / Payment Confirmation', 6],
        ['General Follow-Up', 7],
    ];
    foreach ($defaults as [$name, $sort]) {
        $nameEsc = $conn->real_escape_string($name);
        $conn->query(
            "INSERT INTO master_follow_up_reasons (name, sort_order, status) VALUES ('{$nameEsc}', "
            . (int) $sort . ", 'active')"
        );
    }
}

/**
 * Keep only one is_default=1 per status master table
 */
function enforceSingleStatusDefault($table, $keepId)
{
    $table = resolveMasterTableName($table);
    $keepId = (int) $keepId;
    if ($table === '' || $keepId <= 0) {
        return;
    }
    if (!in_array($table, [
        'master_inquiry_statuses',
        'master_follow_up_statuses',
        'master_inquiry_sources',
    ], true)) {
        return;
    }
    $conn = getDBConnection();
    $cols = dbTableColumns($conn, $table);
    if (!in_array('is_default', $cols, true)) {
        return;
    }
    $conn->query("UPDATE `{$table}` SET is_default = 0 WHERE id <> {$keepId} AND is_default = 1");
}

/**
 * Map legacy inquiries.inquiry_status text → inquiry_status_id, then drop text column
 */
function migrateInquiryStatusIds($conn = null, array &$log = null)
{
    if ($conn === null) {
        $conn = getDBConnection();
    }
    if ($log === null) {
        $log = [];
    }
    if (!dbTableExists($conn, 'inquiries') || !dbTableExists($conn, 'master_inquiry_statuses')) {
        return;
    }

    $cols = dbTableColumns($conn, 'inquiries');
    if (!in_array('inquiry_status_id', $cols, true)) {
        return;
    }

    // Map by legacy text column if present
    if (in_array('inquiry_status', $cols, true)) {
        $conn->query(
            "UPDATE inquiries i
             INNER JOIN master_inquiry_statuses s ON s.name = i.inquiry_status AND s.status = 'active'
             SET i.inquiry_status_id = s.id
             WHERE (i.inquiry_status_id IS NULL OR i.inquiry_status_id = 0)
               AND i.inquiry_status IS NOT NULL AND i.inquiry_status <> ''"
        );
        $log[] = ['type' => 'ok', 'msg' => 'Migrated inquiry_status text → inquiry_status_id'];

        if (function_exists('dbDropColumnIfExists')) {
            dbDropColumnIfExists($conn, 'inquiries', 'inquiry_status', $log);
        }
    }

    // Default remaining blanks to master default / first active status
    $defaultId = 0;
    $res = $conn->query(
        "SELECT id FROM master_inquiry_statuses WHERE status = 'active' ORDER BY is_default DESC, sort_order ASC, id ASC LIMIT 1"
    );
    if ($res && ($row = $res->fetch_assoc())) {
        $defaultId = (int) $row['id'];
    }
    if ($defaultId > 0) {
        $conn->query(
            'UPDATE inquiries SET inquiry_status_id = ' . (int) $defaultId
            . ' WHERE inquiry_status_id IS NULL OR inquiry_status_id = 0'
        );
    }
}

/**
 * Resolve master module key / legacy table → actual DB table (master_*)
 */
function resolveMasterTableName($keyOrTable)
{
    $keyOrTable = preg_replace('/[^a-z0-9_]/', '', (string) $keyOrTable);
    if ($keyOrTable === '') {
        return '';
    }
    if (strpos($keyOrTable, 'master_') === 0) {
        return $keyOrTable;
    }
    if (!function_exists('getMasterConfig')) {
        require_once __DIR__ . '/masters_config.php';
    }
    $cfg = getMasterConfig($keyOrTable);
    if ($cfg && !empty($cfg['table'])) {
        return preg_replace('/[^a-z0-9_]/', '', (string) $cfg['table']);
    }
    // Known bare master names → prefix
    static $bare = [
        'departments' => 1, 'designations' => 1, 'countries' => 1, 'states' => 1,
        'cities' => 1, 'areas' => 1, 'inquiry_statuses' => 1, 'follow_up_statuses' => 1,
        'follow_up_reasons' => 1, 'follow_up_through' => 1,
        'inquiry_sources' => 1, 'customer_types' => 1,
        'terms_conditions' => 1, 'sales_statuses' => 1,
        'transport_by' => 1, 'transporter_details' => 1,
        'product_categories' => 1,
        'product_subcategories' => 1, 'products' => 1, 'product_variants' => 1,
        'product_tax' => 1, 'units' => 1,
        'expense_categories' => 1, 'expense_subcategories' => 1, 'leave_types' => 1,
        'warehouses' => 1,
    ];
    if (isset($bare[$keyOrTable])) {
        return 'master_' . $keyOrTable;
    }
    return $keyOrTable;
}

function countMasterRows($table)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    if ($table === '') {
        return 0;
    }
    $res = $conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE status = 'active'");
    return $res ? (int) $res->fetch_assoc()['c'] : 0;
}

function getMasterRow($table, $id)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $id = (int) $id;
    $res = $conn->query("SELECT * FROM `{$table}` WHERE id = " . (int) $id . ' LIMIT 1');
    return ($res && ($row = $res->fetch_assoc())) ? $row : null;
}

function getActiveMasterRows($table, $orderBy = 'id ASC')
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $orderBy = preg_replace('/[^a-z0-9_, ]/', '', $orderBy);
    if ($orderBy === '') {
        $orderBy = 'id ASC';
    }
    $rows = [];
    $res = $conn->query("SELECT * FROM `{$table}` WHERE status = 'active' ORDER BY {$orderBy}");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Lightweight active options filtered by parent (for location cascade AJAX).
 * Returns [{id, name, <parentCol>?}, ...] — never SELECT *.
 *
 * @param string $table short or master_* table
 * @param string $parentColumn e.g. country_id / state_id / city_id
 * @param int $parentId
 * @return array<int, array{id:int,name:string}>
 */
function getActiveMasterOptionsByParent($table, $parentColumn, $parentId, $orderBy = 'name ASC')
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $parentColumn = preg_replace('/[^a-z0-9_]/', '', (string) $parentColumn);
    $parentId = (int) $parentId;
    if ($table === '' || $parentColumn === '' || $parentId <= 0) {
        return [];
    }
    $orderBy = preg_replace('/[^a-z0-9_, ]/', '', (string) $orderBy);
    if ($orderBy === '') {
        $orderBy = 'name ASC';
    }
    $rows = [];
    $sql = "SELECT id, name, `{$parentColumn}` AS parent_id
            FROM `{$table}`
            WHERE status = 'active' AND `{$parentColumn}` = " . (int) $parentId . "
            ORDER BY {$orderBy}";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                $parentColumn => (int) ($row['parent_id'] ?? 0),
            ];
        }
    }
    return $rows;
}

/**
 * Resolve id => name for a small set of IDs (avoids loading full master tables).
 *
 * @param int[] $ids
 * @return array<int, string>
 */
function getMasterNamesByIds($table, array $ids)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($v) {
        return $v > 0;
    })));
    if ($table === '' || $ids === []) {
        return [];
    }
    $in = implode(',', $ids);
    $map = [];
    $res = $conn->query("SELECT id, name FROM `{$table}` WHERE id IN ({$in})");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $map[(int) $row['id']] = (string) ($row['name'] ?? '');
        }
    }
    return $map;
}

function softDeleteMasterRow($table, $id)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $id = (int) $id;
    $deletedBy = auditUserId();
    $ok = $conn->query(
        "UPDATE `{$table}`
         SET status = 'inactive', deleted_at = NOW(), deleted_by = " . (int) $deletedBy . "
         WHERE id = " . (int) $id . " AND status = 'active'"
    );
    $affected = (int) $conn->affected_rows;
    if (!$ok || $affected <= 0) {
        return false;
    }

    // Cascade soft-delete: category → subcategory → product → variant
    if ($table === 'master_product_categories') {
        foreach (getMasterIdsByParent('product_subcategories', 'product_category_id', $id, true) as $cid) {
            softDeleteMasterRow('product_subcategories', $cid);
        }
        foreach (getMasterIdsByParent('products', 'product_category_id', $id, true) as $pid) {
            softDeleteMasterRow('products', $pid);
        }
    } elseif ($table === 'master_product_subcategories') {
        foreach (getMasterIdsByParent('products', 'product_subcategory_id', $id, true) as $pid) {
            softDeleteMasterRow('products', $pid);
        }
    } elseif ($table === 'master_products') {
        foreach (getMasterIdsByParent('product_variants', 'product_id', $id, true) as $vid) {
            softDeleteMasterRow('product_variants', $vid);
        }
    }

    return true;
}

/**
 * Restore soft-deleted master row (inactive → active)
 */
function restoreMasterRow($table, $id)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);
    $table = resolveMasterTableName($table);
    $id = (int) $id;
    $updatedBy = auditUserId();
    $ok = $conn->query(
        "UPDATE `{$table}`
         SET status = 'active', deleted_at = NULL, deleted_by = 0, updated_by = " . (int) $updatedBy . "
         WHERE id = " . (int) $id . " AND status = 'inactive'"
    );
    $affected = (int) $conn->affected_rows;
    if (!$ok || $affected <= 0) {
        return false;
    }

    // Cascade restore children under this parent
    if ($table === 'master_product_categories') {
        foreach (getMasterIdsByParent('product_subcategories', 'product_category_id', $id, false) as $cid) {
            restoreMasterRow('product_subcategories', $cid);
        }
        foreach (getMasterIdsByParent('products', 'product_category_id', $id, false) as $pid) {
            restoreMasterRow('products', $pid);
        }
    } elseif ($table === 'master_product_subcategories') {
        foreach (getMasterIdsByParent('products', 'product_subcategory_id', $id, false) as $pid) {
            restoreMasterRow('products', $pid);
        }
    } elseif ($table === 'master_products') {
        foreach (getMasterIdsByParent('product_variants', 'product_id', $id, false) as $vid) {
            restoreMasterRow('product_variants', $vid);
        }
    }

    return true;
}

function collectMasterPostData(array $config, array $post)
{
    $data = [];
    foreach ($config['fields'] as $field) {
        if (!empty($field['virtual'])) {
            continue;
        }
        $name = $field['name'];
        $raw = $post[$name] ?? ($field['default'] ?? '');
        if (is_string($raw)) {
            $raw = trim($raw);
        }
        $type = $field['type'];
        $isFk = !empty($field['options_from']) || substr($name, -3) === '_id';
        if ($type === 'checkbox') {
            // Last posted value wins (hidden 0 + checkbox 1)
            if (is_array($post[$name] ?? null)) {
                $arr = $post[$name];
                $raw = end($arr);
            }
            $data[$name] = ((string) $raw === '1' || (int) $raw === 1) ? 1 : 0;
        } elseif ($type === 'ckeditor') {
            if (!function_exists('sanitizeQuotationHtml')) {
                require_once __DIR__ . '/quotation_helper.php';
            }
            $data[$name] = sanitizeQuotationHtml((string) $raw);
        } elseif ($type === 'number' || ($type === 'select' && $isFk) || (!empty($field['bind']) && $field['bind'] === 'int')) {
            if ($raw === '' || $raw === null) {
                $data[$name] = isset($field['default']) ? (int) $field['default'] : 0;
            } else {
                $data[$name] = (strpos((string) ($field['step'] ?? ''), '.') !== false)
                    || (!empty($field['bind']) && $field['bind'] === 'float')
                    ? (float) $raw
                    : (int) $raw;
            }
        } elseif ($type === 'date') {
            $data[$name] = ($raw === '' || $raw === null) ? null : parseDateInput($raw);
        } elseif ($type === 'time') {
            $data[$name] = ($raw === '') ? null : $raw;
        } else {
            $data[$name] = $raw;
        }
    }
    return $data;
}

function validateMasterData(array $config, array $data)
{
    foreach ($config['fields'] as $field) {
        if (!empty($field['required'])) {
            if (!empty($field['show_when']) && is_array($field['show_when'])) {
                $visible = true;
                foreach ($field['show_when'] as $depField => $depVal) {
                    $actual = (string) ($data[$depField] ?? '');
                    $expected = is_array($depVal) ? $depVal : [$depVal];
                    if (!in_array($actual, $expected, true)) {
                        $visible = false;
                        break;
                    }
                }
                if (!$visible) continue;
            }
            $v = $data[$field['name']] ?? '';
            if (($field['type'] ?? '') === 'ckeditor') {
                $plain = trim(html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($plain === '') {
                    return $field['label'] . ' is required.';
                }
                continue;
            }
            if ($v === '' || $v === null || $v === 0 || $v === '0') {
                return $field['label'] . ' is required.';
            }
        }
    }
    return '';
}

/**
 * Active options for FK select fields: [id => name]
 */
function getMasterSelectOptions($table, $orderBy = 'name ASC')
{
    $table = resolveMasterTableName($table);
    if ($table === '') {
        return [];
    }
    $rows = getActiveMasterRows($table, $orderBy);
    $opts = [];
    foreach ($rows as $r) {
        $opts[(int) $r['id']] = (string) ($r['name'] ?? ('#' . $r['id']));
    }
    return $opts;
}

/**
 * id => name map (cached per request)
 */
function getMasterNameMap($table)
{
    static $cache = [];
    $table = resolveMasterTableName($table);
    if ($table === '') {
        return [];
    }
    if (!isset($cache[$table])) {
        $cache[$table] = getMasterSelectOptions($table);
    }
    return $cache[$table];
}

/**
 * Child IDs by parent column / parent ID list (no JOIN on main list query)
 * @param int|int[] $parentId
 * @return int[]
 */
function getMasterIdsByParent($table, $parentColumn, $parentId, $activeOnly = true)
{
    $table = resolveMasterTableName($table);
    $parentColumn = preg_replace('/[^a-z0-9_]/', '', (string) $parentColumn);
    $parentIds = is_array($parentId) ? $parentId : [(int) $parentId];
    $parentIds = array_values(array_unique(array_filter(array_map('intval', $parentIds), static function ($v) {
        return $v > 0;
    })));
    if ($table === '' || $parentColumn === '' || $parentIds === []) {
        return [];
    }

    $conn = getDBConnection();
    ensureMasterTables($conn);
    $idList = implode(',', $parentIds);
    $sql = "SELECT id FROM `{$table}` WHERE `{$parentColumn}` IN ({$idList})" . ($activeOnly ? " AND status = 'active'" : '');
    $res = $conn->query($sql);
    $ids = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int) $row['id'];
        }
    }
    return $ids;
}

/**
 * Build col IN (1,2,3); empty IDs → false filter (1=0)
 * @param int[] $ids
 * @return string SQL fragment (e.g. col IN (1,2,3)) or 1=0 when no IDs
 */
function masterInClause($column, array $ids)
{
    $column = preg_replace('/[^a-z0-9_.]/', '', (string) $column);
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($v) {
        return $v > 0;
    })));
    if ($ids === []) {
        return '1=0';
    }
    $idList = implode(',', $ids);
    return "{$column} IN ({$idList})";
}

/**
 * Resolve select options for a field (static or options_from table)
 */
function resolveMasterFieldOptions(array $field)
{
    if (!empty($field['options']) && is_array($field['options'])) {
        return $field['options'];
    }
    if (!empty($field['options_from'])) {
        $from = $field['options_from'];
        if (is_array($from)) {
            $table = $from['table'] ?? '';
            $nameField = $from['name_field'] ?? 'name';
            $orderBy = $from['order_by'] ?? ($nameField . ' ASC');
            $table = resolveMasterTableName($table);
            if ($table === '') return [];
            $rows = getActiveMasterRows($table, $orderBy);
            $opts = [];
            foreach ($rows as $r) {
                $opts[(int) $r['id']] = (string) ($r[$nameField] ?? ('#' . $r['id']));
            }
            return $opts;
        }
        return getMasterSelectOptions($from);
    }
    return [];
}

function saveMasterRow(array $config, array $data, $id = 0)
{
    $conn = getDBConnection();
    ensureMasterTables($conn);

    $table = preg_replace('/[^a-z0-9_]/', '', $config['table']);
    if ($table === 'master_products' && array_key_exists('product_tax_id', $data)) {
        $taxId = (int) $data['product_tax_id'];
        $taxRate = 0.0;
        if ($taxId > 0) {
            $tRes = $conn->query("SELECT rate FROM master_product_tax WHERE id = {$taxId} AND status = 'active' LIMIT 1");
            if ($tRes && ($tRow = $tRes->fetch_assoc())) {
                $taxRate = (float) ($tRow['rate'] ?? 0);
            }
        }
        $data['gst_rate'] = $taxRate;
    }
    if ($table === 'master_products' && array_key_exists('unit_id', $data)) {
        $unitId = (int) $data['unit_id'];
        $unitName = '';
        if ($unitId > 0) {
            $uRes = $conn->query("SELECT name FROM master_units WHERE id = {$unitId} AND status = 'active' LIMIT 1");
            if ($uRes && ($uRow = $uRes->fetch_assoc())) {
                $unitName = trim((string) ($uRow['name'] ?? ''));
            }
        }
        $data['unit'] = $unitName;
    }
    $cols = array_keys($data);
    $id = (int) $id;

    foreach ($cols as $c) {
        if ($data[$c] === null) {
            $data[$c] = '';
        }
    }

    if ($id > 0) {
        $sets = [];
        foreach ($cols as $c) {
            if ($data[$c] === '' && isMasterDateTimeField($config, $c)) {
                $sets[] = "`{$c}` = NULL";
            } else {
                $sets[] = "`{$c}` = " . masterSqlValue($conn, $data[$c]);
            }
        }
        $updatedBy = auditUserId();
        $sets[] = '`updated_by` = ' . (int) $updatedBy;
        $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . ' WHERE id = ' . (int) $id;
        $ok = $conn->query($sql);
        $error = $conn->error;
        if ($ok && !empty($data['is_default'])) {
            enforceSingleStatusDefault($table, $id);
        }
        return ['ok' => $ok, 'id' => $id, 'error' => $error];
    }

    // Web panel create → platform = web (Android/API can pass platform in $data)
    $tableCols = dbTableColumns($conn, $table);
    if (in_array('platform', $tableCols, true) && !array_key_exists('platform', $data)) {
        $data['platform'] = 'web';
        $cols[] = 'platform';
    } elseif (array_key_exists('platform', $data)) {
        $data['platform'] = normalizeApiPlatform($data['platform']);
    }

    $colParts = [];
    $valParts = [];
    foreach ($cols as $c) {
        $colParts[] = "`{$c}`";
        if ($data[$c] === '' && isMasterDateTimeField($config, $c)) {
            $valParts[] = 'NULL';
        } else {
            $valParts[] = masterSqlValue($conn, $data[$c]);
        }
    }
    $createdBy = auditUserId();
    $colParts[] = '`created_by`';
    $colParts[] = '`updated_by`';
    $valParts[] = (string) (int) $createdBy;
    $valParts[] = (string) (int) $createdBy;
    $sql = "INSERT INTO `{$table}` (" . implode(', ', $colParts) . ", status) VALUES (" . implode(', ', $valParts) . ", 'active')";
    $ok = $conn->query($sql);
    $error = $conn->error;
    $newId = (int) $conn->insert_id;
    if ($ok && $newId > 0 && !empty($data['is_default'])) {
        enforceSingleStatusDefault($table, $newId);
    }
    return ['ok' => $ok, 'id' => $newId, 'error' => $error];
}

/**
 * Validate inline Product Variants grid rows before saving Product.
 */
function validateProductVariantsGrid(array $post)
{
    $names  = is_array($post['variant_name'] ?? null) ? $post['variant_name'] : [];
    $codes  = is_array($post['variant_code'] ?? null) ? $post['variant_code'] : [];
    $prices = is_array($post['variant_price'] ?? null) ? $post['variant_price'] : [];
    $rowCount = max(count($names), count($codes), count($prices));
    for ($i = 0; $i < $rowCount; $i++) {
        $name  = isset($names[$i]) ? trim((string) $names[$i]) : '';
        $code  = isset($codes[$i]) ? trim((string) $codes[$i]) : '';
        $priceRaw = isset($prices[$i]) ? trim((string) $prices[$i]) : '';
        if ($name === '' && $code === '' && $priceRaw === '') {
            continue;
        }
        if ($name === '') {
            return 'Variant Name is required for variant row #' . ($i + 1) . '.';
        }
        if ($code === '') {
            return 'Product Code is required for variant "' . $name . '".';
        }
        if ($priceRaw === '' || (float) $priceRaw <= 0) {
            return 'Price is required (greater than 0) for variant "' . $name . '".';
        }
    }
    return '';
}

/**
 * Save inline Product Variants grid rows submitted from the Product add/edit form.
 */
function saveProductVariantsGrid($conn, $productId, array $post)
{
    $productId = (int) $productId;
    if ($productId <= 0 || !dbTableExists($conn, 'master_product_variants')) {
        return;
    }
    $ids     = is_array($post['variant_id'] ?? null) ? $post['variant_id'] : [];
    $names   = is_array($post['variant_name'] ?? null) ? $post['variant_name'] : [];
    $codes   = is_array($post['variant_code'] ?? null) ? $post['variant_code'] : [];
    $descs   = is_array($post['variant_description'] ?? null) ? $post['variant_description'] : [];
    $weights = is_array($post['variant_weight'] ?? null) ? $post['variant_weight'] : [];
    $prices  = is_array($post['variant_price'] ?? null) ? $post['variant_price'] : [];
    $mins    = is_array($post['variant_min_stock'] ?? null) ? $post['variant_min_stock'] : [];
    $maxs    = is_array($post['variant_max_stock'] ?? null) ? $post['variant_max_stock'] : [];
    $sorts   = is_array($post['variant_sort'] ?? null) ? $post['variant_sort'] : [];

    $uid = auditUserId();
    $keptIds = [];
    $rowsToSave = [];

    foreach ($names as $i => $rawName) {
        $name = trim((string) $rawName);
        if ($name === '') {
            continue;
        }
        $vid    = isset($ids[$i]) ? (int) $ids[$i] : 0;
        $code   = isset($codes[$i]) ? trim((string) $codes[$i]) : '';
        $desc   = isset($descs[$i]) ? trim((string) $descs[$i]) : '';
        $weight = isset($weights[$i]) ? (float) $weights[$i] : 0.0;
        if ($weight < 0) {
            $weight = 0.0;
        }
        $price = isset($prices[$i]) ? (float) $prices[$i] : 0.0;
        if ($price < 0) {
            $price = 0.0;
        }
        $minQty = isset($mins[$i]) ? (float) $mins[$i] : 0.0;
        if ($minQty < 0) {
            $minQty = 0.0;
        }
        $maxQty = isset($maxs[$i]) ? (float) $maxs[$i] : 0.0;
        if ($maxQty < 0) {
            $maxQty = 0.0;
        }
        $sort = isset($sorts[$i]) ? (int) $sorts[$i] : ($i + 1);
        if ($vid > 0) {
            $keptIds[] = $vid;
        }
        $rowsToSave[] = [
            'id'     => $vid,
            'name'   => $name,
            'code'   => $code,
            'desc'   => $desc,
            'weight' => $weight,
            'price'  => $price,
            'min'    => $minQty,
            'max'    => $maxQty,
            'sort'   => $sort,
        ];
    }

    // Soft-delete removed variants
    if ($keptIds !== []) {
        $inList = implode(',', array_map('intval', $keptIds));
        $conn->query(
            "UPDATE master_product_variants
             SET status = 'inactive', deleted_at = NOW(), deleted_by = " . (int) $uid . "
             WHERE product_id = {$productId} AND status = 'active' AND id NOT IN ({$inList})"
        );
    } else {
        $conn->query(
            "UPDATE master_product_variants
             SET status = 'inactive', deleted_at = NOW(), deleted_by = " . (int) $uid . "
             WHERE product_id = {$productId} AND status = 'active'"
        );
    }

    foreach ($rowsToSave as $r) {
        $nameEsc   = $conn->real_escape_string($r['name']);
        $codeEsc   = $conn->real_escape_string($r['code']);
        $descEsc   = $conn->real_escape_string($r['desc']);
        $weightSql = number_format((float) $r['weight'], 2, '.', '');
        $priceSql  = number_format((float) $r['price'], 2, '.', '');
        $minSql    = number_format((float) $r['min'], 2, '.', '');
        $maxSql    = number_format((float) $r['max'], 2, '.', '');
        $sortSql   = (int) $r['sort'];
        if ($r['id'] > 0) {
            $conn->query(
                "UPDATE master_product_variants
                 SET name = '{$nameEsc}', code = '{$codeEsc}', description = '{$descEsc}',
                     product_weight = {$weightSql}, price = {$priceSql},
                     min_stock_qty = {$minSql}, max_stock_qty = {$maxSql},
                     sort_order = {$sortSql}, status = 'active', deleted_at = NULL, deleted_by = 0,
                     updated_by = " . (int) $uid . "
                 WHERE id = " . (int) $r['id'] . " AND product_id = {$productId}"
            );
        } else {
            $conn->query(
                "INSERT INTO master_product_variants
                 (product_id, name, code, description, product_weight, price, min_stock_qty, max_stock_qty, sort_order, status, created_by, updated_by)
                 VALUES ({$productId}, '{$nameEsc}', '{$codeEsc}', '{$descEsc}', {$weightSql}, {$priceSql}, {$minSql}, {$maxSql}, {$sortSql}, 'active', " . (int) $uid . ", " . (int) $uid . ")"
            );
        }
    }
}

function isMasterDateTimeField(array $config, $fieldName)
{
    foreach ($config['fields'] as $f) {
        if ($f['name'] === $fieldName && in_array($f['type'], ['date', 'time'], true)) {
            return true;
        }
    }
    return false;
}

function masterBindType($value)
{
    if (is_int($value)) {
        return 'i';
    }
    if (is_float($value)) {
        return 'd';
    }
    return 's';
}

function masterSqlValue($conn, $value)
{
    if (is_int($value)) {
        return (string) (int) $value;
    }
    if (is_float($value)) {
        return (string) (float) $value;
    }
    return "'" . $conn->real_escape_string((string) $value) . "'";
}

function formatMasterCell($key, $value, array $col = [])
{
    if (!empty($col['fk_table'])) {
        if ($value === null || $value === '' || (int) $value <= 0) {
            return '<span class="crm-cell-empty">—</span>';
        }
        $map = getMasterNameMap($col['fk_table']);
        $name = $map[(int) $value] ?? '';
        if ($name === '') {
            return '<span class="crm-cell-empty">—</span>';
        }
        return '<span class="crm-name-cell">' . htmlspecialchars($name) . '</span>';
    }

    if ($value === null || $value === '') {
        return '<span class="crm-cell-empty">—</span>';
    }

    if ($key === 'module_type') {
        $map = [
            'quotation'   => 'Quotation',
            'sales_order' => 'Sales Order',
            'dispatch'    => 'Dispatch',
        ];
        $raw = strtolower(trim((string) $value));
        $label = $map[$raw] ?? (string) $value;
        $cls = 'is-' . preg_replace('/[^a-z0-9_-]/', '', $raw);
        return '<span class="crm-type-badge ' . htmlspecialchars($cls) . '">' . htmlspecialchars($label) . '</span>';
    }

    if ($key === 'color' || $key === 'icon_color') {
        $c = htmlspecialchars((string) $value);
        return '<span class="crm-color-cell">'
            . '<span class="color-swatch" style="background:' . $c . '"></span>'
            . '<code class="crm-color-hex">' . $c . '</code>'
            . '</span>';
    }

    if ($key === 'price' || $key === 'default_value') {
        return '<span class="crm-price">₹&nbsp;' . number_format((float) $value, 2) . '</span>';
    }

    if ($key === 'type') {
        $t = strtolower(trim((string) $value));
        $cls = $t === 'product' ? 'is-product' : 'is-service';
        return '<span class="crm-type-badge ' . $cls . '">' . htmlspecialchars((string) $value) . '</span>';
    }

    if ($key === 'code') {
        return '<span class="code-badge">' . htmlspecialchars((string) $value) . '</span>';
    }

    if ($key === 'is_default') {
        if ((int) $value === 1) {
            return '<span class="inq-status-badge is-converted">Default</span>';
        }
        return '<span class="crm-cell-empty">—</span>';
    }

    if ($key === 'sort_order') {
        return '<span class="crm-sort-pill">' . (int) $value . '</span>';
    }

    if ($key === 'name' || $key === 'title') {
        return '<span class="crm-name-cell">' . htmlspecialchars((string) $value) . '</span>';
    }

    return htmlspecialchars((string) $value);
}

function masterAjaxListJson(array $config)
{
    $table = preg_replace('/[^a-z0-9_]/', '', $config['table']);
    $nameField = $config['name_field'];
    $listCols = $config['list_columns'];
    $folder = $config['folder'];
    $key = $config['key'] ?? $folder;

    $conn = getDBConnection();
    ensureMasterTables($conn);

    $countryId    = (int) ($_POST['country_id'] ?? 0);
    $stateId      = (int) ($_POST['state_id'] ?? 0);
    $cityId       = (int) ($_POST['city_id'] ?? 0);
    $departmentId = (int) ($_POST['department_id'] ?? 0);
    $q            = trim((string) ($_POST['q'] ?? ''));
    $recordStatus = apiNormalizeRecordStatusFilter($_POST['record_status'] ?? 'active');

    // Only users with delete right can browse inactive / restore
    $canDelete = function_exists('canAccess') ? canAccess('masters', 'delete') : false;
    if (!$canDelete && $recordStatus !== 'active') {
        $recordStatus = 'active';
    }

    $where = [];
    if ($recordStatus === 'active') {
        $where[] = "t.status = 'active'";
    } elseif ($recordStatus === 'inactive') {
        $where[] = "t.status = 'inactive'";
    }
    // 'all' → no status filter

    $productCategoryId = (int) ($_POST['product_category_id'] ?? 0);
    $likeEsc = $q !== '' ? $conn->real_escape_string('%' . $q . '%') : '';

    if ($key === 'states') {
        if ($countryId > 0) {
            $where[] = 't.country_id = ' . (int) $countryId;
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'cities') {
        // No JOIN: filter by state_id, or resolve state IDs for country
        if ($stateId > 0) {
            $where[] = 't.state_id = ' . (int) $stateId;
        } elseif ($countryId > 0) {
            $where[] = masterInClause('t.state_id', getMasterIdsByParent('states', 'country_id', $countryId));
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'areas') {
        // Filter by city / state / country when set (full list OK now — ~9k rows, not 100k+)
        if ($cityId > 0) {
            $where[] = 't.city_id = ' . (int) $cityId;
        } elseif ($stateId > 0) {
            $where[] = masterInClause('t.city_id', getMasterIdsByParent('cities', 'state_id', $stateId));
        } elseif ($countryId > 0) {
            $stateIds = getMasterIdsByParent('states', 'country_id', $countryId);
            $cityIds = getMasterIdsByParent('cities', 'state_id', $stateIds);
            $where[] = masterInClause('t.city_id', $cityIds);
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'designations') {
        if ($departmentId > 0) {
            $where[] = 't.department_id = ' . (int) $departmentId;
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'product_subcategories') {
        if ($productCategoryId > 0) {
            $where[] = 't.product_category_id = ' . (int) $productCategoryId;
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'products') {
        $productSubcategoryId = (int) ($_POST['product_subcategory_id'] ?? 0);
        if ($productSubcategoryId > 0) {
            $where[] = 't.product_subcategory_id = ' . (int) $productSubcategoryId;
        } elseif ($productCategoryId > 0) {
            $where[] = 't.product_category_id = ' . (int) $productCategoryId;
        }
        if ($q !== '') {
            $where[] = "(t.name LIKE '{$likeEsc}' OR IFNULL(t.code, '') LIKE '{$likeEsc}')";
        }
    } elseif ($key === 'product_variants') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $where[] = 't.product_id = ' . (int) $productId;
        } elseif ($productCategoryId > 0) {
            $prodIds = getMasterIdsByParent('products', 'product_category_id', $productCategoryId);
            $where[] = masterInClause('t.product_id', $prodIds);
        }
        if ($q !== '') {
            $where[] = "(t.name LIKE '{$likeEsc}' OR IFNULL(t.code, '') LIKE '{$likeEsc}')";
        }
    } elseif ($key === 'product_categories' || $key === 'expense_categories') {
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'expense_subcategories') {
        $expenseCategoryId = (int) ($_POST['expense_category_id'] ?? 0);
        if ($expenseCategoryId > 0) {
            $where[] = 't.expense_category_id = ' . (int) $expenseCategoryId;
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'sales_statuses') {
        $moduleType = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string) ($_POST['module_type'] ?? ''))));
        if ($moduleType !== '') {
            $where[] = "t.module_type = '" . $conn->real_escape_string($moduleType) . "'";
        }
        if ($q !== '') {
            $where[] = "t.name LIKE '{$likeEsc}'";
        }
    } elseif ($key === 'departments' || $key === 'countries') {
        if ($q !== '') {
            $where[] = "(t.name LIKE '{$likeEsc}' OR IFNULL(t.code, '') LIKE '{$likeEsc}')";
        }
    } else {
        if ($q !== '') {
            $where[] = "(t.name LIKE '{$likeEsc}' OR IFNULL(t.code, '') LIKE '{$likeEsc}')";
        }
    }

    $orderCol = preg_replace('/[^a-z0-9_]/', '', (string) ($listCols[0]['key'] ?? 'id'));
    if ($orderCol === '' || substr($orderCol, -3) === '_id') {
        $orderCol = 'name';
    }

    if ($where === []) {
        $where[] = '1=1';
    }
    // Single-table SELECT — FK labels resolved via getMasterNameMap (no JOIN)
    if ($key === 'sales_statuses') {
        $sql = "SELECT t.* FROM `{$table}` t WHERE " . implode(' AND ', $where)
             . ' ORDER BY FIELD(t.module_type, \'quotation\', \'sales_order\', \'dispatch\'),'
             . ' t.sort_order ASC, t.name ASC, t.id ASC';
    } else {
        $sql = "SELECT t.* FROM `{$table}` t WHERE " . implode(' AND ', $where)
             . " ORDER BY t.`{$orderCol}` ASC, t.id ASC";
    }

    $result = $conn->query($sql);

    // Pre-fetch product variants for products list
    $variantsByProduct = [];
    if ($key === 'products') {
        $vRes = $conn->query(
            "SELECT product_id, name, code, price FROM master_product_variants WHERE status = 'active' ORDER BY sort_order ASC, id ASC"
        );
        if ($vRes) {
            while ($vr = $vRes->fetch_assoc()) {
                $pid = (int) $vr['product_id'];
                $variantsByProduct[$pid][] = $vr;
            }
        }
    }

    // Pre-fetch state/country maps for cities & areas lists
    $stateCountryNameMap = [];
    $cityStateNameMap = [];
    $cityCountryNameMap = [];
    if ($key === 'cities' || $key === 'areas') {
        $countryNames = getMasterNameMap('countries');
        $stateNames = getMasterNameMap('states');
        $stRes = $conn->query("SELECT id, country_id FROM master_states");
        if ($stRes) {
            while ($srRow = $stRes->fetch_assoc()) {
                $cid = (int) ($srRow['country_id'] ?? 0);
                $stateCountryNameMap[(int) $srRow['id']] = $countryNames[$cid] ?? '';
            }
        }
        if ($key === 'areas') {
            $ctRes = $conn->query("SELECT id, state_id FROM master_cities");
            if ($ctRes) {
                while ($crRow = $ctRes->fetch_assoc()) {
                    $ctId = (int) ($crRow['id'] ?? 0);
                    $stId = (int) ($crRow['state_id'] ?? 0);
                    $cityStateNameMap[$ctId] = $stateNames[$stId] ?? '';
                    $cityCountryNameMap[$ctId] = $stateCountryNameMap[$stId] ?? '';
                }
            }
        }
    }

    $data = [];
    $sr = 1;
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['id'];
            $editUrl = app_url("masters/{$folder}/edit.php?id={$id}");
            $delUrl  = app_url("masters/{$folder}/delete.php?id={$id}");
            $label   = $row[$nameField] ?? ('#' . $id);

            $isActive = dbIsStatusActive($row['status'] ?? 1);
            $restoreUrl = app_url("masters/{$folder}/restore.php?id={$id}");

            $item = ['<span class="crm-sr">' . ($sr++) . '</span>'];
            foreach ($listCols as $c) {
                if (($c['key'] ?? '') === '_country' && $key === 'cities') {
                    $cName = $stateCountryNameMap[(int) ($row['state_id'] ?? 0)] ?? '';
                    $item[] = $cName !== ''
                        ? '<span class="crm-name-cell">' . htmlspecialchars($cName) . '</span>'
                        : '<span class="crm-cell-empty">—</span>';
                } elseif (($c['key'] ?? '') === '_state' && $key === 'areas') {
                    $sName = $cityStateNameMap[(int) ($row['city_id'] ?? 0)] ?? '';
                    $item[] = $sName !== ''
                        ? '<span class="crm-name-cell">' . htmlspecialchars($sName) . '</span>'
                        : '<span class="crm-cell-empty">—</span>';
                } elseif (($c['key'] ?? '') === '_country' && $key === 'areas') {
                    $cName = $cityCountryNameMap[(int) ($row['city_id'] ?? 0)] ?? '';
                    $item[] = $cName !== ''
                        ? '<span class="crm-name-cell">' . htmlspecialchars($cName) . '</span>'
                        : '<span class="crm-cell-empty">—</span>';
                } elseif (($c['key'] ?? '') === '_variants' && $key === 'products') {
                    $variants = $variantsByProduct[$id] ?? [];
                    if (empty($variants)) {
                        $item[] = '<span class="crm-cell-empty">—</span>';
                    } else {
                        $lines = [];
                        foreach ($variants as $v) {
                            $vName = htmlspecialchars(trim((string) ($v['name'] ?? '')));
                            $vCode = htmlspecialchars(trim((string) ($v['code'] ?? '')));
                            $vPrice = (float) ($v['price'] ?? 0);
                            $line = '<span class="variant-name">' . $vName . '</span>';
                            if ($vCode !== '') {
                                $line .= '<span class="variant-code">' . $vCode . '</span>';
                            }
                            if ($vPrice > 0) {
                                $line .= '<span class="variant-price">₹' . number_format($vPrice, 2) . '</span>';
                            }
                            $lines[] = '<div class="variant-line">' . $line . '</div>';
                        }
                        $item[] = '<div class="variant-list">' . implode('', $lines) . '</div>';
                    }
                } else {
                    $item[] = formatMasterCell($c['key'], $row[$c['key']] ?? null, $c);
                }
            }

            $actions = '<div class="action-links" onclick="event.stopPropagation();">';
            if ($isActive) {
                $actions .= '<a href="' . htmlspecialchars($editUrl) . '" class="action-btn edit" title="Edit"><i class="fa-solid fa-pen"></i></a>';
                if ($canDelete) {
                    $actions .= '<a href="' . htmlspecialchars($delUrl) . '" class="action-btn delete btn-delete" data-ajax="1" data-name="' . htmlspecialchars((string) $label) . '" title="Delete"><i class="fa-solid fa-trash"></i></a>';
                }
            } else {
                $actions .= '<span class="crm-status-badge is-deleted">Inactive</span>';
                if ($canDelete) {
                    $actions .= '<a href="' . htmlspecialchars($restoreUrl) . '" class="action-btn restore btn-restore" data-ajax="1" data-name="' . htmlspecialchars((string) $label) . '" title="Restore"><i class="fa-solid fa-rotate-left"></i></a>';
                }
            }
            $actions .= '</div>';
            $item[] = $actions;

            $data[] = $item;
        }
    }

    return ['data' => $data];
}
