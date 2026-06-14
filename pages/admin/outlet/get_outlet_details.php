<?php
/**
 * get_outlet_details.php
 * AJAX endpoint – returns full outlet details as JSON.
 * Only admins may call this endpoint.
 */

// ── Auth ──────────────────────────────────────────────────────────
$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

// ── Always respond with JSON ──────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');

// Suppress PHP notices/warnings from corrupting JSON
@ini_set('display_errors', 0);
error_reporting(0);

// ── Validate ID ───────────────────────────────────────────────────
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid outlet ID."]);
    exit;
}

/* ================================================================
   1. OUTLET CORE DATA
   Uses COALESCE to resolve manager display name directly in SQL.
================================================================ */
$outlet_sql = "
    SELECT
        o.id,
        o.outlet_name,
        o.outlet_code,
        o.location_address,
        o.city,
        o.phone_number,
        o.email,
        o.emp_code,
        o.manager_name,
        o.status,
        o.opening_date,
        o.created_at,
        COALESCE(NULLIF(TRIM(o.manager_name), ''), e.full_name, 'Not Assigned') AS display_manager
    FROM outlets o
    LEFT JOIN employees e ON o.emp_code = e.emp_code
    WHERE o.id = ?
    LIMIT 1
";

$outlet_stmt = mysqli_prepare($conn, $outlet_sql);
if (!$outlet_stmt) {
    echo json_encode(["success" => false, "message" => "DB prepare error: " . mysqli_error($conn)]);
    exit;
}
mysqli_stmt_bind_param($outlet_stmt, "i", $id);
mysqli_stmt_execute($outlet_stmt);
$outlet_result = mysqli_stmt_get_result($outlet_stmt);
$outlet = mysqli_fetch_assoc($outlet_result);
mysqli_stmt_close($outlet_stmt);

if (!$outlet) {
    echo json_encode(["success" => false, "message" => "Outlet not found."]);
    exit;
}

/* ================================================================
   2. PRODUCT COUNT & LOW STOCK (via products.branch_id)
================================================================ */
$total_products = 0;
$low_stock      = 0;

$prod_stmt = mysqli_prepare($conn,
    "SELECT
        COUNT(DISTINCT pb.product_id) AS total_products,
        COUNT(DISTINCT CASE WHEN pb.quantity_available <= p.reorder_threshold AND pb.quantity_available > 0 THEN pb.product_id ELSE NULL END) AS low_count
     FROM product_batches pb
     WHERE pb.outlet_id = ?"
);
if ($prod_stmt) {
    mysqli_stmt_bind_param($prod_stmt, "i", $id);
    mysqli_stmt_execute($prod_stmt);
    $prod_row = mysqli_fetch_assoc(mysqli_stmt_get_result($prod_stmt));
    mysqli_stmt_close($prod_stmt);
    $total_products = (int)($prod_row['total_products'] ?? 0);
    $low_stock      = (int)($prod_row['low_count']      ?? 0);
}

/* ================================================================
   3. REVENUE / SALES  – only if outlet_sales table exists
================================================================ */
$total_revenue = 0.0;
$weekly_sales  = 0.0;
$total_trans   = 0;
$avg_order     = 0.0;

$sales_check = mysqli_query($conn,
    "SELECT 1 FROM INFORMATION_SCHEMA.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'outlet_sales' LIMIT 1"
);
if ($sales_check && mysqli_num_rows($sales_check) > 0) {
    // Total revenue
    $r = mysqli_prepare($conn, "SELECT COALESCE(SUM(total_amount),0) AS v FROM outlet_sales WHERE outlet_id = ?");
    if ($r) {
        mysqli_stmt_bind_param($r, "i", $id);
        mysqli_stmt_execute($r);
        $total_revenue = (float)(mysqli_fetch_assoc(mysqli_stmt_get_result($r))['v'] ?? 0);
        mysqli_stmt_close($r);
    }
    // Weekly sales
    $w = mysqli_prepare($conn, "SELECT COALESCE(SUM(total_amount),0) AS v FROM outlet_sales WHERE outlet_id = ? AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    if ($w) {
        mysqli_stmt_bind_param($w, "i", $id);
        mysqli_stmt_execute($w);
        $weekly_sales = (float)(mysqli_fetch_assoc(mysqli_stmt_get_result($w))['v'] ?? 0);
        mysqli_stmt_close($w);
    }
    // Transactions & avg
    $t = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt, COALESCE(AVG(total_amount),0) AS avg_v FROM outlet_sales WHERE outlet_id = ?");
    if ($t) {
        mysqli_stmt_bind_param($t, "i", $id);
        mysqli_stmt_execute($t);
        $tr = mysqli_fetch_assoc(mysqli_stmt_get_result($t));
        mysqli_stmt_close($t);
        $total_trans = (int)($tr['cnt']   ?? 0);
        $avg_order   = (float)($tr['avg_v'] ?? 0);
    }
}

/* ================================================================
   4. DISCOUNTED ITEMS – only if product_discounts table exists
================================================================ */
$discounted_count = 0;
$disc_check = mysqli_query($conn,
    "SELECT 1 FROM INFORMATION_SCHEMA.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_discounts' LIMIT 1"
);
if ($disc_check && mysqli_num_rows($disc_check) > 0) {
    $d = mysqli_prepare($conn,
        "SELECT COUNT(*) AS cnt
         FROM product_discounts
         WHERE status = 'Active'
           AND (outlet_id = ? OR outlet_id IS NULL)
           AND (start_date IS NULL OR start_date <= CURDATE())
           AND (end_date   IS NULL OR end_date   >= CURDATE())"
    );
    if ($d) {
        mysqli_stmt_bind_param($d, "i", $id);
        mysqli_stmt_execute($d);
        $discounted_count = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($d))['cnt'] ?? 0);
        mysqli_stmt_close($d);
    }
}

/* ================================================================
   5. INVENTORY – products.branch_id = outlet id
      Safely handles missing categories table.
================================================================ */
$inventory = [];

// Check if categories table exists
$cat_check = mysqli_query($conn,
    "SELECT 1 FROM INFORMATION_SCHEMA.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' LIMIT 1"
);
$has_categories = ($cat_check && mysqli_num_rows($cat_check) > 0);

if ($has_categories) {
    $inv_sql = "
        SELECT
            p.id,
            p.product_name,
            p.sku_code,
            MAX(pb.buying_price) AS selling_price,
            SUM(pb.quantity_available) AS quantity,
            MAX(p.reorder_threshold) AS reorder_threshold,
            COALESCE(MAX(c.category_name), 'Uncategorized') AS category_name
        FROM product_batches pb
        JOIN products p ON pb.product_id = p.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE pb.outlet_id = ?
        GROUP BY p.id
        ORDER BY p.product_name ASC
    ";
} else {
    $inv_sql = "
        SELECT
            p.id,
            p.product_name,
            p.sku_code,
            MAX(pb.buying_price) AS selling_price,
            SUM(pb.quantity_available) AS quantity,
            MAX(p.reorder_threshold) AS reorder_threshold,
            'Uncategorized'   AS category_name
        FROM product_batches pb
        JOIN products p ON pb.product_id = p.id
        WHERE pb.outlet_id = ?
        GROUP BY p.id
        ORDER BY p.product_name ASC
    ";
}

$inv_stmt = mysqli_prepare($conn, $inv_sql);
if ($inv_stmt) {
    mysqli_stmt_bind_param($inv_stmt, "i", $id);
    mysqli_stmt_execute($inv_stmt);
    $inv_result = mysqli_stmt_get_result($inv_stmt);
    while ($row = mysqli_fetch_assoc($inv_result)) {
        $qty = (int)$row['quantity'];
        $thr = (int)$row['reorder_threshold'];
        $inventory[] = [
            "id"                => (int)$row['id'],
            "product_name"      => $row['product_name'],
            "sku_code"          => $row['sku_code'],
            "category_name"     => $row['category_name'],
            "selling_price"     => (float)$row['selling_price'],
            "quantity"          => $qty,
            "reorder_threshold" => $thr,
            "low_stock"         => ($qty <= $thr)
        ];
    }
    mysqli_stmt_close($inv_stmt);
}

/* ================================================================
   6. SEND RESPONSE
================================================================ */
echo json_encode([
    "success" => true,
    "outlet"  => [
        "id"               => (int)$outlet['id'],
        "outlet_name"      => (string)($outlet['outlet_name']      ?? ''),
        "outlet_code"      => (string)($outlet['outlet_code']      ?? ''),
        "location_address" => (string)($outlet['location_address'] ?? ''),
        "city"             => (string)($outlet['city']             ?? ''),
        "phone_number"     => (string)($outlet['phone_number']     ?? ''),
        "email"            => (string)($outlet['email']            ?? ''),
        "status"           => (string)($outlet['status']           ?? ''),
        "manager"          => (string)($outlet['display_manager']  ?? 'Not Assigned'),
        "opening_date"     => (string)($outlet['opening_date']     ?? ''),
        "created_at"       => (string)($outlet['created_at']       ?? '')
    ],
    "overview" => [
        "total_products"   => $total_products,
        "total_revenue"    => $total_revenue,
        "low_stock"        => $low_stock,
        "discounted_items" => $discounted_count
    ],
    "inventory"   => $inventory,
    "performance" => [
        "weekly_sales"       => $weekly_sales,
        "total_revenue"      => $total_revenue,
        "total_transactions" => $total_trans,
        "avg_order_value"    => $avg_order,
        "conversion_rate"    => 0
    ]
], JSON_UNESCAPED_UNICODE);
