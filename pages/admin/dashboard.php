<?php
$activePage = 'dashboard';
$pageTitle = ucfirst($_SESSION['user_role'] ?? 'Admin') . ' Dashboard';
$pageParent = 'Dashboard';
$pageChild = 'Overview';

$allowed_roles = ['admin'];
$allowed_role = 'admin';

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_indian_number($amount): string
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

function format_bdt($amount): string
{
    return '৳' . format_indian_number($amount);
}

function format_qty($qty, string $unit = ''): string
{
    $value = rtrim(rtrim(number_format((float)$qty, 2, '.', ''), '0'), '.');

    if ($value === '') {
        $value = '0';
    }

    return $value . ($unit !== '' ? ' ' . $unit : '');
}

function safe_scalar(mysqli $conn, string $sql, string $types = '', array $params = [], $default = 0)
{
    try {
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            return $default;
        }

        if ($types !== '' && !empty($params)) {
            $refs = [];
            $refs[] = $types;

            foreach ($params as $key => $value) {
                $refs[] = &$params[$key];
            }

            call_user_func_array([$stmt, 'bind_param'], $refs);
        }

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_row($result) : null;

        mysqli_stmt_close($stmt);

        return $row ? ($row[0] ?? $default) : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function safe_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    try {
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            return [];
        }

        if ($types !== '' && !empty($params)) {
            $refs = [];
            $refs[] = $types;

            foreach ($params as $key => $value) {
                $refs[] = &$params[$key];
            }

            call_user_func_array([$stmt, 'bind_param'], $refs);
        }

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

function percent_change(float $current, float $previous): string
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

$todayStart = date('Y-m-d 00:00:00');
$tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

$monthStart = date('Y-m-01 00:00:00');
$nextMonthStart = date('Y-m-01 00:00:00', strtotime('+1 month'));

$lastMonthStart = date('Y-m-01 00:00:00', strtotime('-1 month'));
$thisMonthStart = date('Y-m-01 00:00:00');

$last7Start = date('Y-m-d 00:00:00', strtotime('-6 days'));
$nextDayStart = date('Y-m-d 00:00:00', strtotime('+1 day'));

$totalOutlets = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM outlets
    WHERE status = 'Active'
");

$totalProducts = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM products
    WHERE status = 'Active'
");

$todayRevenue = (float)safe_scalar($conn, "
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales_invoices
    WHERE invoice_status <> 'Cancelled'
      AND invoice_date >= ?
      AND invoice_date < ?
", 'ss', [$todayStart, $tomorrowStart]);

$thisMonthRevenue = (float)safe_scalar($conn, "
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales_invoices
    WHERE invoice_status <> 'Cancelled'
      AND invoice_date >= ?
      AND invoice_date < ?
", 'ss', [$monthStart, $nextMonthStart]);

$lastMonthRevenue = (float)safe_scalar($conn, "
    SELECT COALESCE(SUM(total_amount), 0)
    FROM sales_invoices
    WHERE invoice_status <> 'Cancelled'
      AND invoice_date >= ?
      AND invoice_date < ?
", 'ss', [$lastMonthStart, $thisMonthStart]);

$lowStockItems = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM outlet_products op
    INNER JOIN products p ON p.id = op.product_id
    INNER JOIN outlets o ON o.id = op.outlet_id
    WHERE p.status = 'Active'
      AND o.status = 'Active'
      AND op.available_stock > 0
      AND op.available_stock <= op.reorder_threshold
");

$outOfStockItems = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM outlet_products op
    INNER JOIN products p ON p.id = op.product_id
    INNER JOIN outlets o ON o.id = op.outlet_id
    WHERE p.status = 'Active'
      AND o.status = 'Active'
      AND op.available_stock <= 0
");

$pendingStockRequests = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM stock_requests
    WHERE status = 'Pending'
");

$pendingTransfers = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM stock_transfers
    WHERE status IN ('Pending', 'Admin Approved', 'Dispatch Confirmed')
");

$pendingReturns = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM product_return_requests
    WHERE status = 'Pending'
");

$unreadAdminNotifications = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM admin_notifications
    WHERE is_read = 0
");

$pendingAlerts = $pendingStockRequests + $pendingTransfers + $pendingReturns + $unreadAdminNotifications;

$dailyRows = safe_rows($conn, "
    SELECT DATE(invoice_date) AS sales_date,
           COALESCE(SUM(total_amount), 0) AS revenue
    FROM sales_invoices
    WHERE invoice_status <> 'Cancelled'
      AND invoice_date >= ?
      AND invoice_date < ?
    GROUP BY DATE(invoice_date)
    ORDER BY sales_date ASC
", 'ss', [$last7Start, $nextDayStart]);

$dailyMap = [];

foreach ($dailyRows as $row) {
    $dailyMap[$row['sales_date']] = (float)$row['revenue'];
}

$chartLabels = [];
$chartValues = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('D', strtotime($date));
    $chartValues[] = $dailyMap[$date] ?? 0;
}

$topSellingProducts = safe_rows($conn, "
    SELECT
        p.id,
        p.product_name,
        p.sku_code,
        p.unit,
        COALESCE(SUM(GREATEST(si.quantity - si.return_quantity, 0)), 0) AS sold_qty,
        COALESCE(SUM(si.line_total), 0) AS revenue
    FROM sales_items si
    INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
    INNER JOIN products p ON p.id = si.product_id
    WHERE i.invoice_status <> 'Cancelled'
      AND i.invoice_date >= ?
      AND i.invoice_date < ?
    GROUP BY p.id, p.product_name, p.sku_code, p.unit
    ORDER BY sold_qty DESC, revenue DESC
    LIMIT 5
", 'ss', [$monthStart, $nextMonthStart]);

$lowSellingProducts = safe_rows($conn, "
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
            COALESCE(SUM(GREATEST(si.quantity - si.return_quantity, 0)), 0) AS sold_qty,
            MAX(i.invoice_date) AS last_sold_at
        FROM sales_items si
        INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
        WHERE i.invoice_status <> 'Cancelled'
          AND i.invoice_date >= ?
          AND i.invoice_date < ?
        GROUP BY si.product_id
    ) sold_data ON sold_data.product_id = p.id
    WHERE p.status = 'Active'
    GROUP BY p.id, p.product_name, p.sku_code, p.unit, sold_data.sold_qty, sold_data.last_sold_at
    ORDER BY sold_qty ASC, available_stock DESC
    LIMIT 5
", 'ss', [$monthStart, $nextMonthStart]);

$discountedProducts = safe_rows($conn, "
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
    LEFT JOIN outlet_products op ON op.product_id = p.id
    WHERE d.status = 'Active'
      AND CURDATE() BETWEEN d.start_date AND d.end_date
      AND p.status = 'Active'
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
");

$lowStockAlerts = safe_rows($conn, "
    SELECT
        p.product_name,
        p.sku_code,
        p.unit,
        o.outlet_name,
        op.available_stock,
        op.reorder_threshold
    FROM outlet_products op
    INNER JOIN products p ON p.id = op.product_id
    INNER JOIN outlets o ON o.id = op.outlet_id
    WHERE p.status = 'Active'
      AND o.status = 'Active'
      AND op.available_stock <= op.reorder_threshold
    ORDER BY op.available_stock ASC, op.reorder_threshold DESC
    LIMIT 5
");

$recentInvoices = safe_rows($conn, "
    SELECT
        i.invoice_id,
        i.invoice_number,
        i.total_amount,
        i.payment_status,
        i.payment_method,
        i.invoice_date,
        o.outlet_name,
        u.full_name AS cashier_name
    FROM sales_invoices i
    LEFT JOIN outlets o ON o.id = i.outlet_id
    LEFT JOIN users u ON u.user_id = i.cashier_user_id
    ORDER BY i.invoice_date DESC, i.invoice_id DESC
    LIMIT 5
");

$topBranch = safe_rows($conn, "
    SELECT
        o.outlet_name,
        COALESCE(SUM(i.total_amount), 0) AS revenue
    FROM sales_invoices i
    INNER JOIN outlets o ON o.id = i.outlet_id
    WHERE i.invoice_status <> 'Cancelled'
      AND i.invoice_date >= ?
      AND i.invoice_date < ?
    GROUP BY o.id, o.outlet_name
    ORDER BY revenue DESC
    LIMIT 1
", 'ss', [$monthStart, $nextMonthStart]);

$lowStockBranch = safe_rows($conn, "
    SELECT
        o.outlet_name,
        COUNT(*) AS alert_count
    FROM outlet_products op
    INNER JOIN products p ON p.id = op.product_id
    INNER JOIN outlets o ON o.id = op.outlet_id
    WHERE p.status = 'Active'
      AND o.status = 'Active'
      AND op.available_stock <= op.reorder_threshold
    GROUP BY o.id, o.outlet_name
    ORDER BY alert_count DESC
    LIMIT 1
");

$activeDiscountCount = (int)safe_scalar($conn, "
    SELECT COUNT(*)
    FROM discounts
    WHERE status = 'Active'
      AND CURDATE() BETWEEN start_date AND end_date
");

$topBranchName = $topBranch[0]['outlet_name'] ?? 'No sales yet';
$topBranchRevenue = (float)($topBranch[0]['revenue'] ?? 0);

$attentionBranchName = $lowStockBranch[0]['outlet_name'] ?? 'No critical branch';
$attentionCount = (int)($lowStockBranch[0]['alert_count'] ?? 0);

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
    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../css/admin/dashboard.css?v=31">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content admin-dashboard-dynamic">
            <div class="admin-dashboard-head">
                <div>
                    <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
                    <p>Dashboard <span>&gt;</span> Overview</p>
                </div>
            </div>

            <div class="admin-kpi-grid">
                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon cyan">
                        <i class="bi bi-shop"></i>
                    </div>
                    <div>
                        <small>Total Outlets</small>
                        <h3><?php echo number_format($totalOutlets); ?></h3>
                        <p>Active branches</p>
                    </div>
                </div>

                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon blue">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div>
                        <small>Total Products</small>
                        <h3><?php echo number_format($totalProducts); ?></h3>
                        <p>Active products</p>
                    </div>
                </div>

                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon green">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div>
                        <small>Today Revenue</small>
                        <h3><?php echo format_bdt($todayRevenue); ?></h3>
                        <p>Today completed sales</p>
                    </div>
                </div>

                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon cyan">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <small>This Month Revenue</small>
                        <h3><?php echo format_bdt($thisMonthRevenue); ?></h3>
                        <p><?php echo h(percent_change($thisMonthRevenue, $lastMonthRevenue)); ?> vs last month</p>
                    </div>
                </div>

                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon amber">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div>
                        <small>Low Stock Items</small>
                        <h3><?php echo number_format($lowStockItems + $outOfStockItems); ?></h3>
                        <p><?php echo number_format($outOfStockItems); ?> out of stock</p>
                    </div>
                </div>

                <div class="admin-kpi-card">
                    <div class="admin-kpi-icon red">
                        <i class="bi bi-bell"></i>
                    </div>
                    <div>
                        <small>Pending Alerts</small>
                        <h3><?php echo number_format($pendingAlerts); ?></h3>
                        <p>Requests and unread alerts</p>
                    </div>
                </div>
            </div>

            <div class="admin-main-grid">
                <div class="admin-panel sales-trend-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Last 7 Days Sales Trend</h3>
                            <p>Revenue movement from recent invoices</p>
                        </div>
                    </div>

                    <div class="dashboard-chart-box">
                        <canvas id="adminSalesTrendChart"></canvas>
                    </div>
                </div>

                <div class="admin-panel store-performance-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Business Alerts</h3>
                            <p>Quick decision signals</p>
                        </div>
                    </div>

                    <div class="business-alert-list">
                        <div class="business-alert-card success">
                            <div class="business-alert-icon">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                            <div>
                                <strong>High Performing Outlet</strong>
                                <span><?php echo h($topBranchName); ?> · <?php echo format_bdt($topBranchRevenue); ?></span>
                            </div>
                        </div>

                        <div class="business-alert-card danger">
                            <div class="business-alert-icon">
                                <i class="bi bi-exclamation-circle"></i>
                            </div>
                            <div>
                                <strong>Attention Needed</strong>
                                <span><?php echo h($attentionBranchName); ?> · <?php echo number_format($attentionCount); ?> stock alerts</span>
                            </div>
                        </div>

                        <div class="business-alert-card info">
                            <div class="business-alert-icon">
                                <i class="bi bi-percent"></i>
                            </div>
                            <div>
                                <strong>Active Discount Campaigns</strong>
                                <span><?php echo number_format($activeDiscountCount); ?> discount campaigns running</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="product-insight-grid">
                <div class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Top Selling Products</h3>
                            <p>Best moving products this month</p>
                        </div>
                        <a href="reports/reports-analytics.php" class="mini-link">View Report</a>
                    </div>

                    <div class="insight-list">
                        <?php if (!empty($topSellingProducts)) { ?>
                            <?php foreach ($topSellingProducts as $product) { ?>
                                <div class="insight-row">
                                    <div>
                                        <strong><?php echo h($product['product_name']); ?></strong>
                                        <small><?php echo h($product['sku_code']); ?></small>
                                    </div>
                                    <div class="insight-right">
                                        <span><?php echo h(format_qty($product['sold_qty'], $product['unit'])); ?></span>
                                        <small><?php echo format_bdt($product['revenue']); ?></small>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-dashboard-state">No sales found this month.</div>
                        <?php } ?>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Low / No Selling Products</h3>
                            <p>Products needing attention</p>
                        </div>
                        <a href="product/low-selling-products.php" class="mini-link">Review</a>
                    </div>

                    <div class="insight-list">
                        <?php if (!empty($lowSellingProducts)) { ?>
                            <?php foreach ($lowSellingProducts as $product) { ?>
                                <div class="insight-row warning">
                                    <div>
                                        <strong><?php echo h($product['product_name']); ?></strong>
                                        <small><?php echo h($product['sku_code']); ?></small>
                                    </div>
                                    <div class="insight-right">
                                        <span><?php echo h(format_qty($product['sold_qty'], $product['unit'])); ?> sold</span>
                                        <small>
                                            <?php
                                            if (!empty($product['last_sold_at'])) {
                                                echo 'Last: ' . h(date('d M', strtotime($product['last_sold_at'])));
                                            } else {
                                                echo 'No sale this month';
                                            }
                                            ?>
                                        </small>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-dashboard-state">No low-selling product found.</div>
                        <?php } ?>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Discounted Products</h3>
                            <p>Active campaign products</p>
                        </div>
                        <a href="discount/discount-management.php" class="mini-link">Manage</a>
                    </div>

                    <div class="insight-list">
                        <?php if (!empty($discountedProducts)) { ?>
                            <?php foreach ($discountedProducts as $product) { ?>
                                <div class="insight-row discount">
                                    <div>
                                        <strong><?php echo h($product['product_name']); ?></strong>
                                        <small><?php echo h($product['discount_name']); ?> · <?php echo h($product['discount_type']); ?></small>
                                    </div>
                                    <div class="insight-right">
                                        <span>
                                            <?php
                                            if ($product['discount_value_type'] === 'Percent') {
                                                echo h(number_format((float)$product['discount_value'], 0)) . '%';
                                            } else {
                                                echo format_bdt($product['discount_value']);
                                            }
                                            ?>
                                        </span>
                                        <small>Until <?php echo h(date('d M', strtotime($product['end_date']))); ?></small>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-dashboard-state">No active discounted product.</div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="admin-bottom-grid">
                <div class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Low Stock Alerts</h3>
                            <p>Top urgent stock cases</p>
                        </div>
                        <a href="stock/stock-management.php" class="mini-link">View Stock</a>
                    </div>

                    <div class="insight-list">
                        <?php if (!empty($lowStockAlerts)) { ?>
                            <?php foreach ($lowStockAlerts as $item) { ?>
                                <div class="insight-row danger">
                                    <div>
                                        <strong><?php echo h($item['product_name']); ?></strong>
                                        <small><?php echo h($item['outlet_name']); ?> · <?php echo h($item['sku_code']); ?></small>
                                    </div>
                                    <div class="insight-right">
                                        <span><?php echo h(format_qty($item['available_stock'], $item['unit'])); ?></span>
                                        <small>Threshold <?php echo h(format_qty($item['reorder_threshold'], $item['unit'])); ?></small>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-dashboard-state">No low stock alert.</div>
                        <?php } ?>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel-header">
                        <div>
                            <h3>Recent Invoices</h3>
                            <p>Latest billing activity</p>
                        </div>
                        <a href="billing/billing-reports.php" class="mini-link">View Billing</a>
                    </div>

                    <div class="insight-list">
                        <?php if (!empty($recentInvoices)) { ?>
                            <?php foreach ($recentInvoices as $invoice) {
                                $statusClass = strtolower($invoice['payment_status']);
                                ?>
                                <div class="invoice-row">
                                    <div>
                                        <strong><?php echo h($invoice['invoice_number']); ?></strong>
                                        <small>
                                            <?php echo h($invoice['outlet_name'] ?? 'Unknown Branch'); ?>
                                            ·
                                            <?php echo h(date('d M, h:i A', strtotime($invoice['invoice_date']))); ?>
                                        </small>
                                    </div>
                                    <div class="invoice-right">
                                        <span><?php echo format_bdt($invoice['total_amount']); ?></span>
                                        <small class="payment-pill <?php echo h($statusClass); ?>">
                                            <?php echo h($invoice['payment_status']); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-dashboard-state">No invoice found.</div>
                        <?php } ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
window.adminDashboardChartData = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../js/admin/sidebar.js"></script>
<script src="../../js/admin/dashboard.js?v=30"></script>
</body>
</html>