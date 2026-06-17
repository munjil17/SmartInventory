<?php
$activePage = 'dashboard';
$pageTitle = 'Branch Manager Dashboard';
$pageParent = 'Dashboard';
$pageChild = 'Overview';

$allowed_roles = ['manager'];
$allowed_role = 'manager';

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");
require_once(__DIR__ . "/../../includes/manager/manager_branch_resolver.php");

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/

function md_h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function md_format_indian_number($amount): string
{
    $amount = (float)$amount;
    $number = (string)(int)round(abs($amount));

    if (strlen($number) <= 3) {
        return $number;
    }

    $lastThree = substr($number, -3);
    $remaining = substr($number, 0, -3);
    $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

    return $remaining . ',' . $lastThree;
}

function md_format_bdt($amount): string
{
    $amount = (float)$amount;
    $sign = $amount < 0 ? '-' : '';

    return $sign . '৳' . md_format_indian_number(abs($amount));
}

function md_format_qty($qty, string $unit = ''): string
{
    $value = rtrim(rtrim(number_format((float)$qty, 2, '.', ''), '0'), '.');

    if ($value === '') {
        $value = '0';
    }

    return $value . ($unit !== '' ? ' ' . $unit : '');
}

function md_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = mysqli_real_escape_string($conn, $table);
    $result = @mysqli_query($conn, "SHOW TABLES LIKE '{$safeTable}'");

    return $result && mysqli_num_rows($result) > 0;
}

function md_table_columns(mysqli $conn, string $table): array
{
    $columns = [];

    if (!md_table_exists($conn, $table)) {
        return $columns;
    }

    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $result = @mysqli_query($conn, "SHOW COLUMNS FROM `{$safeTable}`");

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
    }

    return $columns;
}

function md_name_expr(string $alias, array $columns, array $preferred, string $fallback): string
{
    $parts = [];

    foreach ($preferred as $column) {
        if (in_array($column, $columns, true)) {
            $safeColumn = str_replace('`', '', $column);
            $parts[] = "NULLIF({$alias}.`{$safeColumn}`, '')";
        }
    }

    if (empty($parts)) {
        return "'" . addslashes($fallback) . "'";
    }

    $parts[] = "'" . addslashes($fallback) . "'";

    return "COALESCE(" . implode(', ', $parts) . ")";
}

function md_bind_params(mysqli_stmt $stmt, string $types, array &$params): void
{
    if ($types === '' || empty($params)) {
        return;
    }

    $refs = [];
    $refs[] = $types;

    foreach ($params as $key => $value) {
        $refs[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $refs);
}

function md_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    try {
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            return [];
        }

        md_bind_params($stmt, $types, $params);

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $rows = [];

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }
        }

        mysqli_stmt_close($stmt);

        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function md_one(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $rows = md_rows($conn, $sql, $types, $params);

    return $rows[0] ?? [];
}

function md_scalar(mysqli $conn, string $sql, string $types = '', array $params = [], $default = 0)
{
    try {
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            return $default;
        }

        md_bind_params($stmt, $types, $params);

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_row($result) : null;

        mysqli_stmt_close($stmt);

        return $row ? ($row[0] ?? $default) : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function md_get_logged_user_id(): int
{
    if (isset($_SESSION['user_id'])) {
        return (int)$_SESSION['user_id'];
    }

    if (isset($_SESSION['auth_user']['user_id'])) {
        return (int)$_SESSION['auth_user']['user_id'];
    }

    if (isset($_SESSION['id'])) {
        return (int)$_SESSION['id'];
    }

    return 0;
}

function md_get_manager_outlet(mysqli $conn, int $userId): ?array
{
    return resolve_manager_outlet($conn, $userId);
}

function md_percent_change(float $current, float $previous): string
{
    if ($previous <= 0 && $current > 0) {
        return '+100%';
    }

    if ($previous <= 0) {
        return '0%';
    }

    $change = (($current - $previous) / $previous) * 100;
    $sign = $change >= 0 ? '+' : '';

    return $sign . number_format($change, 1) . '%';
}

function md_count_pending_branch(mysqli $conn, string $table, int $outletId): int
{
    if ($outletId <= 0 || !md_table_exists($conn, $table)) {
        return 0;
    }

    $columns = md_table_columns($conn, $table);

    $outletColumn = '';
    foreach (['outlet_id', 'branch_id', 'requesting_outlet_id', 'destination_outlet_id', 'receiver_outlet_id'] as $candidate) {
        if (in_array($candidate, $columns, true)) {
            $outletColumn = $candidate;
            break;
        }
    }

    $statusColumn = '';
    foreach (['status', 'request_status', 'approval_status'] as $candidate) {
        if (in_array($candidate, $columns, true)) {
            $statusColumn = $candidate;
            break;
        }
    }

    if ($outletColumn === '' || $statusColumn === '') {
        return 0;
    }

    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeOutletColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $outletColumn);
    $safeStatusColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $statusColumn);

    $sql = "
        SELECT COUNT(*)
        FROM `{$safeTable}`
        WHERE `{$safeOutletColumn}` = ?
          AND LOWER(`{$safeStatusColumn}`) IN ('pending', 'requested', 'submitted', 'waiting', 'open')
    ";

    return (int)md_scalar($conn, $sql, 'i', [$outletId], 0);
}

/*
|--------------------------------------------------------------------------
| Manager Branch
|--------------------------------------------------------------------------
*/

$userId = md_get_logged_user_id();
$managerOutlet = md_get_manager_outlet($conn, $userId);
$managerOutletId = $managerOutlet ? (int)$managerOutlet['id'] : 0;

/*
|--------------------------------------------------------------------------
| Date Ranges
|--------------------------------------------------------------------------
*/

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

$monthStart = date('Y-m-01 00:00:00');
$nextMonthStart = date('Y-m-01 00:00:00', strtotime('+1 month'));

$lastMonthStart = date('Y-m-01 00:00:00', strtotime('-1 month'));
$thisMonthStart = date('Y-m-01 00:00:00');

$last7Start = date('Y-m-d 00:00:00', strtotime('-6 days'));
$nextDayStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

/*
|--------------------------------------------------------------------------
| Default Data
|--------------------------------------------------------------------------
*/

$todayRevenue = 0;
$thisMonthRevenue = 0;
$lastMonthRevenue = 0;
$totalInvoices = 0;
$availableProducts = 0;
$lowStockItems = 0;
$outOfStockItems = 0;
$pendingReorderRequests = 0;
$pendingReturnRequests = 0;

$chartLabels = [];
$chartValues = [];

$topSellingProducts = [];
$lowSellingProducts = [];
$discountedProducts = [];
$lowStockAlerts = [];
$recentInvoices = [];

$highSellingProductName = 'No sales yet';
$highSellingProductInfo = 'No product movement found';
$attentionProductName = 'No critical stock';
$attentionProductInfo = 'No urgent stock issue found';

/*
|--------------------------------------------------------------------------
| Dynamic Branch Data
|--------------------------------------------------------------------------
*/

if ($managerOutletId > 0) {
    $salesItemColumns = md_table_columns($conn, 'sales_items');
    $returnQtyExpr = in_array('return_quantity', $salesItemColumns, true)
        ? 'COALESCE(si.return_quantity, 0)'
        : '0';

    $userColumns = md_table_columns($conn, 'users');
    $cashierNameExpr = md_name_expr('u', $userColumns, ['user_name', 'full_name', 'name', 'user_email'], 'Unknown User');

    $todayRevenue = (float)md_scalar($conn, "
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales_invoices
        WHERE outlet_id = ?
          AND invoice_status <> 'Cancelled'
          AND invoice_date >= ?
          AND invoice_date < ?
    ", 'iss', [$managerOutletId, $todayStart, $tomorrowStart]);

    $thisMonthRevenue = (float)md_scalar($conn, "
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales_invoices
        WHERE outlet_id = ?
          AND invoice_status <> 'Cancelled'
          AND invoice_date >= ?
          AND invoice_date < ?
    ", 'iss', [$managerOutletId, $monthStart, $nextMonthStart]);

    $lastMonthRevenue = (float)md_scalar($conn, "
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales_invoices
        WHERE outlet_id = ?
          AND invoice_status <> 'Cancelled'
          AND invoice_date >= ?
          AND invoice_date < ?
    ", 'iss', [$managerOutletId, $lastMonthStart, $thisMonthStart]);

    $totalInvoices = (int)md_scalar($conn, "
        SELECT COUNT(*)
        FROM sales_invoices
        WHERE outlet_id = ?
          AND invoice_status <> 'Cancelled'
          AND invoice_date >= ?
          AND invoice_date < ?
    ", 'iss', [$managerOutletId, $monthStart, $nextMonthStart]);

    $availableProducts = (int)md_scalar($conn, "
        SELECT COUNT(DISTINCT op.product_id)
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
    ", 'i', [$managerOutletId]);

    $lowStockItems = (int)md_scalar($conn, "
        SELECT COUNT(*)
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
          AND op.available_stock > 0
          AND op.available_stock <= op.reorder_threshold
    ", 'i', [$managerOutletId]);

    $outOfStockItems = (int)md_scalar($conn, "
        SELECT COUNT(*)
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
          AND op.available_stock <= 0
    ", 'i', [$managerOutletId]);

    $pendingReorderRequests = md_count_pending_branch($conn, 'reorder_requests', $managerOutletId);
    $pendingReturnRequests = md_count_pending_branch($conn, 'product_return_requests', $managerOutletId);

    /*
    |--------------------------------------------------------------------------
    | Last 7 Days Chart
    |--------------------------------------------------------------------------
    */

    $dailyRows = md_rows($conn, "
        SELECT
            DATE(invoice_date) AS sales_date,
            COALESCE(SUM(total_amount), 0) AS revenue
        FROM sales_invoices
        WHERE outlet_id = ?
          AND invoice_status <> 'Cancelled'
          AND invoice_date >= ?
          AND invoice_date < ?
        GROUP BY DATE(invoice_date)
        ORDER BY sales_date ASC
    ", 'iss', [$managerOutletId, $last7Start, $nextDayStart]);

    $dailyMap = [];

    foreach ($dailyRows as $row) {
        $dailyMap[$row['sales_date']] = (float)$row['revenue'];
    }

    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $chartLabels[] = date('D', strtotime($date));
        $chartValues[] = $dailyMap[$date] ?? 0;
    }

    /*
    |--------------------------------------------------------------------------
    | Product Insights
    |--------------------------------------------------------------------------
    */

    $topSellingProducts = md_rows($conn, "
        SELECT
            p.id,
            p.product_name,
            p.sku_code,
            p.unit,
            COALESCE(SUM(GREATEST(si.quantity - {$returnQtyExpr}, 0)), 0) AS sold_qty,
            COALESCE(SUM(si.line_total), 0) AS revenue
        FROM sales_items si
        INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
        INNER JOIN products p ON p.id = si.product_id
        WHERE i.outlet_id = ?
          AND i.invoice_status <> 'Cancelled'
          AND i.invoice_date >= ?
          AND i.invoice_date < ?
        GROUP BY p.id, p.product_name, p.sku_code, p.unit
        ORDER BY sold_qty DESC, revenue DESC
        LIMIT 5
    ", 'iss', [$managerOutletId, $monthStart, $nextMonthStart]);

    $lowSellingProducts = md_rows($conn, "
        SELECT
            p.id,
            p.product_name,
            p.sku_code,
            p.unit,
            COALESCE(SUM(op.available_stock), 0) AS available_stock,
            COALESCE(sold_data.sold_qty, 0) AS sold_qty,
            sold_data.last_sold_at
        FROM products p
        INNER JOIN outlet_products op ON op.product_id = p.id
        LEFT JOIN (
            SELECT
                si.product_id,
                COALESCE(SUM(GREATEST(si.quantity - {$returnQtyExpr}, 0)), 0) AS sold_qty,
                MAX(i.invoice_date) AS last_sold_at
            FROM sales_items si
            INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
            WHERE i.outlet_id = ?
              AND i.invoice_status <> 'Cancelled'
              AND i.invoice_date >= ?
              AND i.invoice_date < ?
            GROUP BY si.product_id
        ) sold_data ON sold_data.product_id = p.id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
        GROUP BY p.id, p.product_name, p.sku_code, p.unit, sold_data.sold_qty, sold_data.last_sold_at
        ORDER BY sold_qty ASC, available_stock DESC
        LIMIT 5
    ", 'issi', [$managerOutletId, $monthStart, $nextMonthStart, $managerOutletId]);

    /*
    |--------------------------------------------------------------------------
    | Active Discounted Products
    |--------------------------------------------------------------------------
    */

    $discountedProducts = [];

    if (md_table_exists($conn, 'discounts') && md_table_exists($conn, 'discount_products')) {
        $discountOutletJoin = '';
        $discountOutletWhere = '';
        $discountParams = [$managerOutletId];
        $discountTypes = 'i';

        if (md_table_exists($conn, 'discount_outlets')) {
            $discountOutletColumns = md_table_columns($conn, 'discount_outlets');

            if (
                in_array('discount_id', $discountOutletColumns, true)
                && in_array('outlet_id', $discountOutletColumns, true)
            ) {
                $discountOutletJoin = "
                    LEFT JOIN discount_outlets doo ON doo.discount_id = d.discount_id
                ";

                $discountOutletWhere = "
                    AND (doo.outlet_id = ? OR doo.outlet_id IS NULL)
                ";

                $discountParams[] = $managerOutletId;
                $discountTypes .= 'i';
            }
        }

        $discountedProducts = md_rows($conn, "
            SELECT
                d.discount_id,
                d.discount_name,
                d.discount_type,
                d.discount_value_type,
                d.discount_value,
                d.end_date,
                p.product_name,
                p.sku_code,
                p.unit,
                COALESCE(SUM(op.available_stock), 0) AS available_stock
            FROM discounts d
            INNER JOIN discount_products dp ON dp.discount_id = d.discount_id
            INNER JOIN products p ON p.id = dp.product_id
            INNER JOIN outlet_products op ON op.product_id = p.id
            {$discountOutletJoin}
            WHERE op.outlet_id = ?
              AND d.status = 'Active'
              AND CURDATE() BETWEEN d.start_date AND d.end_date
              AND p.status = 'Active'
              {$discountOutletWhere}
            GROUP BY
                d.discount_id,
                d.discount_name,
                d.discount_type,
                d.discount_value_type,
                d.discount_value,
                d.end_date,
                p.product_name,
                p.sku_code,
                p.unit
            ORDER BY d.end_date ASC, d.discount_id DESC
            LIMIT 5
        ", $discountTypes, $discountParams);
    }

    /*
    |--------------------------------------------------------------------------
    | Alerts + Recent Invoices
    |--------------------------------------------------------------------------
    */

    $lowStockAlerts = md_rows($conn, "
        SELECT
            p.product_name,
            p.sku_code,
            p.unit,
            op.available_stock,
            op.reorder_threshold,
            CASE
                WHEN op.available_stock <= 0 THEN 'Out of Stock'
                WHEN op.available_stock <= op.reorder_threshold THEN 'Low Stock'
                ELSE 'In Stock'
            END AS stock_status
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        WHERE op.outlet_id = ?
          AND p.status = 'Active'
          AND op.available_stock <= op.reorder_threshold
        ORDER BY op.available_stock ASC, op.reorder_threshold DESC
        LIMIT 5
    ", 'i', [$managerOutletId]);

    $recentInvoices = md_rows($conn, "
        SELECT
            i.invoice_id,
            i.invoice_number,
            i.total_amount,
            i.payment_method,
            i.payment_status,
            i.invoice_date,
            {$cashierNameExpr} AS cashier_name
        FROM sales_invoices i
        LEFT JOIN users u ON u.user_id = i.cashier_user_id
        WHERE i.outlet_id = ?
        ORDER BY i.invoice_date DESC, i.invoice_id DESC
        LIMIT 5
    ", 'i', [$managerOutletId]);

    if (!empty($topSellingProducts)) {
        $highSellingProductName = $topSellingProducts[0]['product_name'];
        $highSellingProductInfo = md_format_qty($topSellingProducts[0]['sold_qty'], $topSellingProducts[0]['unit']) . ' sold this month';
    }

    if (!empty($lowStockAlerts)) {
        $attentionProductName = $lowStockAlerts[0]['product_name'];
        $attentionProductInfo = md_format_qty($lowStockAlerts[0]['available_stock'], $lowStockAlerts[0]['unit']) . ' left · threshold ' . md_format_qty($lowStockAlerts[0]['reorder_threshold'], $lowStockAlerts[0]['unit']);
    }
}

$chartData = [
    'labels' => $chartLabels,
    'values' => $chartValues,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Manager Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css?v=60">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content manager-dashboard-dynamic">
            <div class="manager-dashboard-head">
                <div>
                    <h1>Branch Manager Dashboard</h1>
                    <p>
                        Dashboard
                        <span>&gt;</span>
                        <?php echo md_h($managerOutlet['outlet_name'] ?? 'No Branch Assigned'); ?>
                    </p>
                </div>

                <?php if ($managerOutletId > 0) { ?>
                    <div class="manager-branch-chip">
                        <i class="bi bi-buildings"></i>
                        <span><?php echo md_h($managerOutlet['outlet_name']); ?></span>
                        <?php if (!empty($managerOutlet['city'])) { ?>
                            <small><?php echo md_h($managerOutlet['city']); ?></small>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

            <?php if ($managerOutletId <= 0) { ?>
                <div class="manager-no-branch-card">
                    <i class="bi bi-exclamation-triangle"></i>
                    <h3>No branch assigned to this manager.</h3>
                    <p>Please assign this manager to an outlet from Admin Employee / Outlet Management first.</p>
                </div>
            <?php } else { ?>

                <div class="manager-kpi-grid">
                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon revenue">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <div>
                            <small>Today Revenue</small>
                            <h3><?php echo md_format_bdt($todayRevenue); ?></h3>
                            <p>Today branch sales</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon month">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <div>
                            <small>This Month Revenue</small>
                            <h3><?php echo md_format_bdt($thisMonthRevenue); ?></h3>
                            <p><?php echo md_h(md_percent_change($thisMonthRevenue, $lastMonthRevenue)); ?> vs last month</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon invoice">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <div>
                            <small>Total Invoices</small>
                            <h3><?php echo number_format($totalInvoices); ?></h3>
                            <p>This month invoices</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon product">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <small>Available Products</small>
                            <h3><?php echo number_format($availableProducts); ?></h3>
                            <p>Assigned branch products</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon low">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div>
                            <small>Low Stock Items</small>
                            <h3><?php echo number_format($lowStockItems); ?></h3>
                            <p>Needs reorder</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon out">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <div>
                            <small>Out of Stock Items</small>
                            <h3><?php echo number_format($outOfStockItems); ?></h3>
                            <p>Urgent action</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon reorder">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <div>
                            <small>Pending Reorders</small>
                            <h3><?php echo number_format($pendingReorderRequests); ?></h3>
                            <p>Waiting requests</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon return">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </div>
                        <div>
                            <small>Pending Returns</small>
                            <h3><?php echo number_format($pendingReturnRequests); ?></h3>
                            <p>Need review</p>
                        </div>
                    </div>
                </div>

                <div class="manager-main-grid">
                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Last 7 Days Sales Trend</h3>
                                <p>Only <?php echo md_h($managerOutlet['outlet_name']); ?> branch revenue</p>
                            </div>
                        </div>

                        <div class="manager-chart-box">
                            <canvas id="managerSalesTrendChart"></canvas>
                        </div>
                    </div>

                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Branch Alerts</h3>
                                <p>Quick action signals</p>
                            </div>
                        </div>

                        <div class="manager-alert-list">
                            <div class="manager-alert-card success">
                                <div class="manager-alert-icon">
                                    <i class="bi bi-graph-up-arrow"></i>
                                </div>
                                <div>
                                    <strong>High Selling Product</strong>
                                    <span><?php echo md_h($highSellingProductName); ?> · <?php echo md_h($highSellingProductInfo); ?></span>
                                </div>
                            </div>

                            <div class="manager-alert-card danger">
                                <div class="manager-alert-icon">
                                    <i class="bi bi-exclamation-circle"></i>
                                </div>
                                <div>
                                    <strong>Most Critical Stock</strong>
                                    <span><?php echo md_h($attentionProductName); ?> · <?php echo md_h($attentionProductInfo); ?></span>
                                </div>
                            </div>

                            <div class="manager-alert-card info">
                                <div class="manager-alert-icon">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </div>
                                <div>
                                    <strong>Pending Return Review</strong>
                                    <span><?php echo number_format($pendingReturnRequests); ?> return request pending</span>
                                </div>
                            </div>

                            <div class="manager-alert-card discount">
                                <div class="manager-alert-icon">
                                    <i class="bi bi-percent"></i>
                                </div>
                                <div>
                                    <strong>Active Discount Products</strong>
                                    <span><?php echo number_format(count($discountedProducts)); ?> product campaigns visible</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="manager-product-grid">
                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Top Selling Products</h3>
                                <p>Best moving products this month</p>
                            </div>
                            <a href="reports/reports-analytics.php" class="manager-mini-link">View Report</a>
                        </div>

                        <div class="manager-list">
                            <?php if (!empty($topSellingProducts)) { ?>
                                <?php foreach ($topSellingProducts as $product) { ?>
                                    <div class="manager-list-row">
                                        <div>
                                            <strong><?php echo md_h($product['product_name']); ?></strong>
                                            <small><?php echo md_h($product['sku_code']); ?></small>
                                        </div>
                                        <div class="manager-list-right">
                                            <span><?php echo md_h(md_format_qty($product['sold_qty'], $product['unit'])); ?></span>
                                            <small><?php echo md_format_bdt($product['revenue']); ?></small>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="manager-empty-state">No sales found this month.</div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Low / No Selling Products</h3>
                                <p>Products needing attention</p>
                            </div>
                            <a href="reports/reports-analytics.php" class="manager-mini-link">Review</a>
                        </div>

                        <div class="manager-list">
                            <?php if (!empty($lowSellingProducts)) { ?>
                                <?php foreach ($lowSellingProducts as $product) { ?>
                                    <div class="manager-list-row warning">
                                        <div>
                                            <strong><?php echo md_h($product['product_name']); ?></strong>
                                            <small><?php echo md_h($product['sku_code']); ?></small>
                                        </div>
                                        <div class="manager-list-right">
                                            <span><?php echo md_h(md_format_qty($product['sold_qty'], $product['unit'])); ?> sold</span>
                                            <small>
                                                <?php
                                                if (!empty($product['last_sold_at'])) {
                                                    echo 'Last: ' . md_h(date('d M', strtotime($product['last_sold_at'])));
                                                } else {
                                                    echo 'No sale this month';
                                                }
                                                ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="manager-empty-state">No low-selling product found.</div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Discounted Products</h3>
                                <p>Active campaign products</p>
                            </div>
                            <a href="discount-management.php" class="manager-mini-link">View</a>
                        </div>

                        <div class="manager-list">
                            <?php if (!empty($discountedProducts)) { ?>
                                <?php foreach ($discountedProducts as $product) { ?>
                                    <div class="manager-list-row discount">
                                        <div>
                                            <strong><?php echo md_h($product['product_name']); ?></strong>
                                            <small><?php echo md_h($product['discount_name']); ?> · <?php echo md_h($product['discount_type']); ?></small>
                                        </div>
                                        <div class="manager-list-right">
                                            <span>
                                                <?php
                                                $valueType = strtolower((string)$product['discount_value_type']);

                                                if (strpos($valueType, 'percent') !== false) {
                                                    echo md_h(number_format((float)$product['discount_value'], 0)) . '%';
                                                } else {
                                                    echo md_format_bdt($product['discount_value']);
                                                }
                                                ?>
                                            </span>
                                            <small>Until <?php echo md_h(date('d M', strtotime($product['end_date']))); ?></small>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="manager-empty-state">No active discounted product.</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="manager-bottom-grid">
                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Low Stock Alerts</h3>
                                <p>Top urgent stock cases</p>
                            </div>
                            <a href="branch-stock-management.php" class="manager-mini-link">View Stock</a>
                        </div>

                        <div class="manager-list">
                            <?php if (!empty($lowStockAlerts)) { ?>
                                <?php foreach ($lowStockAlerts as $item) { ?>
                                    <div class="manager-list-row danger">
                                        <div>
                                            <strong><?php echo md_h($item['product_name']); ?></strong>
                                            <small><?php echo md_h($item['sku_code']); ?> · <?php echo md_h($item['stock_status']); ?></small>
                                        </div>
                                        <div class="manager-list-right">
                                            <span><?php echo md_h(md_format_qty($item['available_stock'], $item['unit'])); ?></span>
                                            <small>Threshold <?php echo md_h(md_format_qty($item['reorder_threshold'], $item['unit'])); ?></small>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="manager-empty-state">No low stock alert.</div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="manager-panel">
                        <div class="manager-panel-header">
                            <div>
                                <h3>Recent Invoices</h3>
                                <p>Latest billing activity</p>
                            </div>
                            <a href="branch-billing-monitor.php" class="manager-mini-link">View Billing</a>
                        </div>

                        <div class="manager-list">
                            <?php if (!empty($recentInvoices)) { ?>
                                <?php foreach ($recentInvoices as $invoice) {
                                    $statusClass = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $invoice['payment_status']));
                                    ?>
                                    <div class="manager-invoice-row">
                                        <div>
                                            <strong><?php echo md_h($invoice['invoice_number']); ?></strong>
                                            <small>
                                                <?php echo md_h($invoice['payment_method']); ?>
                                                ·
                                                <?php echo md_h($invoice['cashier_name']); ?>
                                                ·
                                                <?php echo md_h(date('d M, h:i A', strtotime($invoice['invoice_date']))); ?>
                                            </small>
                                        </div>
                                        <div class="manager-invoice-right">
                                            <span><?php echo md_format_bdt($invoice['total_amount']); ?></span>
                                            <small class="manager-payment-pill <?php echo md_h($statusClass); ?>">
                                                <?php echo md_h($invoice['payment_status']); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="manager-empty-state">No invoice found.</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

            <?php } ?>
        </div>
    </div>
</div>

<script>
window.managerDashboardChartData = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/dashboard.js?v=60"></script>
</body>
</html>