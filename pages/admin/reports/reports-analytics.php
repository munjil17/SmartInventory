<?php
$activePage = 'reports-analytics';
$pageTitle = 'Reports & Analytics';
$pageParent = 'Reports & Analytics';
$pageChild = 'Sales Reports';

$allowed_roles = ['admin'];
$allowed_role = 'admin';

require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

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

function build_analytics_url(array $override = []): string
{
    $params = $_GET;

    foreach ($override as $key => $value) {
        if ($value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }

    return '?' . http_build_query($params);
}

function render_analytics_view_footer(int $shownCount, int $totalCount, bool $isAll, string $paramName): void
{
    if ($totalCount <= 10) {
        ?>
        <div class="analytics-view-footer">
            <span>Showing <?php echo $shownCount; ?> of <?php echo $totalCount; ?> records</span>
        </div>
        <?php
        return;
    }

    $targetMode = $isAll ? 'top' : 'all';
    $buttonText = $isAll ? 'Show Top 10' : 'View All';
    $url = build_analytics_url([$paramName => $targetMode]);
    ?>
    <div class="analytics-view-footer">
        <span>
            <?php if ($isAll) { ?>
                Showing all <?php echo $totalCount; ?> records
            <?php } else { ?>
                Showing top <?php echo $shownCount; ?> of <?php echo $totalCount; ?> records
            <?php } ?>
        </span>

        <a href="<?php echo h($url); ?>" class="analytics-view-btn">
            <?php echo h($buttonText); ?>
            <i class="bi <?php echo $isAll ? 'bi-arrow-up-short' : 'bi-arrow-right-short'; ?>"></i>
        </a>
    </div>
    <?php
}

function prepared_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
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
}

function prepared_one(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $rows = prepared_all($conn, $sql, $types, $params);
    return $rows[0] ?? [];
}

function get_period_range(string $period, string $specificMonth, string $specificYear): array
{
    if ($period === 'last_month') {
        $start = new DateTime('first day of last month 00:00:00');
        $end = new DateTime('first day of this month 00:00:00');
        $label = 'Last Month';
    } elseif ($period === 'specific_month' && preg_match('/^\d{4}-\d{2}$/', $specificMonth)) {
        $start = DateTime::createFromFormat('Y-m-d H:i:s', $specificMonth . '-01 00:00:00');
        $end = (clone $start)->modify('first day of next month');
        $label = $start->format('F Y');
    } elseif ($period === 'specific_year' && preg_match('/^\d{4}$/', $specificYear)) {
        $start = DateTime::createFromFormat('Y-m-d H:i:s', $specificYear . '-01-01 00:00:00');
        $end = DateTime::createFromFormat('Y-m-d H:i:s', ((int)$specificYear + 1) . '-01-01 00:00:00');
        $label = $specificYear;
    } else {
        $period = 'this_month';
        $start = new DateTime('first day of this month 00:00:00');
        $end = new DateTime('first day of next month 00:00:00');
        $label = 'This Month';
    }

    return [
        'period' => $period,
        'start' => $start->format('Y-m-d H:i:s'),
        'end' => $end->format('Y-m-d H:i:s'),
        'label' => $label,
    ];
}

function normalize_chart_date(string $date): string
{
    return date('d M', strtotime($date));
}

function export_analytics_csv(array $kpis, array $branchRows, array $topProducts, array $categoryRows, array $paymentRows, string $periodLabel, string $branchLabel): void
{
    $filename = 'sales_analytics_' . date('Y_m_d_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Smart Inventory - Sales Analytics Report']);
    fputcsv($out, ['Period', $periodLabel]);
    fputcsv($out, ['Branch', $branchLabel]);
    fputcsv($out, ['Generated At', date('d M Y, h:i A')]);
    fputcsv($out, []);

    fputcsv($out, ['Summary']);
    fputcsv($out, ['Metric', 'Value']);
    fputcsv($out, ['Total Sales', $kpis['total_revenue']]);
    fputcsv($out, ['Net Sales', $kpis['net_revenue']]);
    fputcsv($out, ['Total Invoices', $kpis['total_invoices']]);
    fputcsv($out, ['Average Order Value', $kpis['avg_order_value']]);
    fputcsv($out, ['Total Items Sold', $kpis['total_items_sold']]);
    fputcsv($out, ['Total Discount', $kpis['total_discount']]);
    fputcsv($out, ['Total VAT', $kpis['total_vat']]);
    fputcsv($out, []);

    fputcsv($out, ['Branch Sales Summary']);
    fputcsv($out, ['Branch', 'City', 'Invoices', 'Revenue']);
    foreach ($branchRows as $row) {
        fputcsv($out, [
            $row['outlet_name'],
            $row['city'],
            $row['invoice_count'],
            $row['revenue'],
        ]);
    }
    fputcsv($out, []);

    fputcsv($out, ['Top Selling Products']);
    fputcsv($out, ['Product', 'SKU', 'Quantity Sold', 'Revenue']);
    foreach ($topProducts as $row) {
        fputcsv($out, [
            $row['product_name'],
            $row['sku_code'],
            $row['total_quantity'],
            $row['total_revenue'],
        ]);
    }
    fputcsv($out, []);

    fputcsv($out, ['Category-wise Sales']);
    fputcsv($out, ['Category', 'Quantity Sold', 'Revenue']);
    foreach ($categoryRows as $row) {
        fputcsv($out, [
            $row['category_name'],
            $row['total_quantity'],
            $row['total_revenue'],
        ]);
    }
    fputcsv($out, []);

    fputcsv($out, ['Payment Method Distribution']);
    fputcsv($out, ['Payment Method', 'Invoices', 'Revenue']);
    foreach ($paymentRows as $row) {
        fputcsv($out, [
            $row['payment_method'],
            $row['invoice_count'],
            $row['revenue'],
        ]);
    }

    fclose($out);
    exit;
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/
$filterPeriod = $_GET['period'] ?? 'this_month';
$filterSpecificMonth = $_GET['specific_month'] ?? date('Y-m');
$filterSpecificYear = $_GET['specific_year'] ?? date('Y');
$filterBranch = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : 0;

$productViewAll = ($_GET['products_view'] ?? 'top') === 'all';
$branchViewAll = ($_GET['branches_view'] ?? 'top') === 'all';
$analyticsLimit = 10;

$periodData = get_period_range($filterPeriod, $filterSpecificMonth, $filterSpecificYear);
$filterPeriod = $periodData['period'];
$periodStart = $periodData['start'];
$periodEnd = $periodData['end'];
$periodLabel = $periodData['label'];

/*
|--------------------------------------------------------------------------
| Active Outlets
|--------------------------------------------------------------------------
*/
$outlets = [];
$outletRows = mysqli_query($conn, "
    SELECT id, outlet_name, outlet_code, city
    FROM outlets
    WHERE status = 'Active'
    ORDER BY outlet_name ASC
");

if ($outletRows) {
    while ($row = mysqli_fetch_assoc($outletRows)) {
        $row['id'] = (int)$row['id'];
        $outlets[] = $row;
    }
}

$selectedBranchName = 'All Branches';

foreach ($outlets as $outlet) {
    if ((int)$outlet['id'] === (int)$filterBranch) {
        $selectedBranchName = $outlet['outlet_name'];
        break;
    }
}

/*
|--------------------------------------------------------------------------
| Shared WHERE
|--------------------------------------------------------------------------
*/
$where = "
    WHERE i.invoice_date >= ?
      AND i.invoice_date < ?
      AND (i.invoice_status IS NULL OR i.invoice_status <> 'Cancelled')
";

$params = [$periodStart, $periodEnd];
$types = 'ss';

if ($filterBranch > 0) {
    $where .= " AND i.outlet_id = ? ";
    $params[] = $filterBranch;
    $types .= 'i';
}

/*
|--------------------------------------------------------------------------
| KPI Summary
|--------------------------------------------------------------------------
*/
$kpiSql = "
    SELECT
        COUNT(DISTINCT i.invoice_id) AS total_invoices,
        COALESCE(SUM(i.total_amount), 0) AS total_revenue,
        COALESCE(SUM(GREATEST(i.subtotal_amount - i.discount_amount, 0)), 0) AS net_revenue,
        COALESCE(SUM(i.discount_amount), 0) AS total_discount,
        COALESCE(SUM(i.vat_amount), 0) AS total_vat,
        COALESCE(SUM(i.paid_amount), 0) AS paid_amount,
        COALESCE(SUM(i.due_amount), 0) AS due_amount
    FROM sales_invoices i
    $where
";

$kpiRow = prepared_one($conn, $kpiSql, $types, $params);

$itemSql = "
    SELECT
        COALESCE(SUM(GREATEST(si.quantity - si.return_quantity, 0)), 0) AS total_items_sold
    FROM sales_items si
    INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
    $where
";

$itemRow = prepared_one($conn, $itemSql, $types, $params);

$totalInvoices = (int)($kpiRow['total_invoices'] ?? 0);
$totalRevenue = (float)($kpiRow['total_revenue'] ?? 0);
$netRevenue = (float)($kpiRow['net_revenue'] ?? 0);
$totalDiscount = (float)($kpiRow['total_discount'] ?? 0);
$totalVat = (float)($kpiRow['total_vat'] ?? 0);
$totalItemsSold = (float)($itemRow['total_items_sold'] ?? 0);
$avgOrderValue = $totalInvoices > 0 ? ($totalRevenue / $totalInvoices) : 0;

$kpis = [
    'total_revenue' => $totalRevenue,
    'net_revenue' => $netRevenue,
    'total_invoices' => $totalInvoices,
    'avg_order_value' => $avgOrderValue,
    'total_items_sold' => $totalItemsSold,
    'total_discount' => $totalDiscount,
    'total_vat' => $totalVat,
];

/*
|--------------------------------------------------------------------------
| Sales Trend
|--------------------------------------------------------------------------
*/
$trendSql = "
    SELECT
        DATE(i.invoice_date) AS sales_date,
        COALESCE(SUM(i.total_amount), 0) AS revenue,
        COUNT(i.invoice_id) AS invoice_count
    FROM sales_invoices i
    $where
    GROUP BY DATE(i.invoice_date)
    ORDER BY DATE(i.invoice_date) ASC
";

$trendRows = prepared_all($conn, $trendSql, $types, $params);

/*
|--------------------------------------------------------------------------
| Payment Distribution
|--------------------------------------------------------------------------
*/
$paymentSql = "
    SELECT
        i.payment_method,
        COUNT(i.invoice_id) AS invoice_count,
        COALESCE(SUM(i.total_amount), 0) AS revenue
    FROM sales_invoices i
    $where
    GROUP BY i.payment_method
    ORDER BY revenue DESC
";

$paymentRows = prepared_all($conn, $paymentSql, $types, $params);

/*
|--------------------------------------------------------------------------
| Top Selling Products
|--------------------------------------------------------------------------
*/
$productSql = "
    SELECT
        p.id AS product_id,
        p.product_name,
        p.sku_code,
        COALESCE(SUM(GREATEST(si.quantity - si.return_quantity, 0)), 0) AS total_quantity,
        COALESCE(SUM(si.line_total), 0) AS total_revenue
    FROM sales_items si
    INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
    INNER JOIN products p ON p.id = si.product_id
    $where
    GROUP BY p.id, p.product_name, p.sku_code
    ORDER BY total_quantity DESC, total_revenue DESC
";

$allTopProducts = prepared_all($conn, $productSql, $types, $params);
$topProductTotal = count($allTopProducts);
$topProducts = $productViewAll ? $allTopProducts : array_slice($allTopProducts, 0, $analyticsLimit);

/*
|--------------------------------------------------------------------------
| Category-wise Sales
|--------------------------------------------------------------------------
*/
$categorySql = "
    SELECT
        pc.category_name,
        COALESCE(SUM(GREATEST(si.quantity - si.return_quantity, 0)), 0) AS total_quantity,
        COALESCE(SUM(si.line_total), 0) AS total_revenue
    FROM sales_items si
    INNER JOIN sales_invoices i ON i.invoice_id = si.invoice_id
    INNER JOIN products p ON p.id = si.product_id
    INNER JOIN product_categories pc ON pc.id = p.category_id
    $where
    GROUP BY pc.id, pc.category_name
    ORDER BY total_revenue DESC
    LIMIT 10
";

$categoryRows = prepared_all($conn, $categorySql, $types, $params);

/*
|--------------------------------------------------------------------------
| Branch Revenue Summary / Branch Performance
|--------------------------------------------------------------------------
*/
$branchSql = "
    SELECT
        o.id AS outlet_id,
        o.outlet_name,
        o.city,
        COUNT(i.invoice_id) AS invoice_count,
        COALESCE(SUM(i.total_amount), 0) AS revenue
    FROM sales_invoices i
    INNER JOIN outlets o ON o.id = i.outlet_id
    $where
    GROUP BY o.id, o.outlet_name, o.city
    ORDER BY revenue DESC
";

$allBranchRows = prepared_all($conn, $branchSql, $types, $params);
$branchTotal = count($allBranchRows);
$branchRows = $branchViewAll ? $allBranchRows : array_slice($allBranchRows, 0, $analyticsLimit);

/*
|--------------------------------------------------------------------------
| CSV Export
|--------------------------------------------------------------------------
*/
if (($_GET['export'] ?? '') === 'analytics_csv') {
    export_analytics_csv($kpis, $branchRows, $topProducts, $categoryRows, $paymentRows, $periodLabel, $selectedBranchName);
}

/*
|--------------------------------------------------------------------------
| JS Chart Data
|--------------------------------------------------------------------------
*/
$trendLabels = [];
$trendValues = [];
$trendInvoices = [];

foreach ($trendRows as $row) {
    $trendLabels[] = normalize_chart_date($row['sales_date']);
    $trendValues[] = (float)$row['revenue'];
    $trendInvoices[] = (int)$row['invoice_count'];
}

$paymentLabels = [];
$paymentCounts = [];
$paymentRevenue = [];

foreach ($paymentRows as $row) {
    $paymentLabels[] = $row['payment_method'] ?: 'Unknown';
    $paymentCounts[] = (int)$row['invoice_count'];
    $paymentRevenue[] = (float)$row['revenue'];
}

$branchLabels = [];
$branchRevenue = [];

foreach ($branchRows as $row) {
    $branchLabels[] = $row['outlet_name'];
    $branchRevenue[] = (float)$row['revenue'];
}

$categoryLabels = [];
$categoryRevenue = [];

foreach ($categoryRows as $row) {
    $categoryLabels[] = $row['category_name'];
    $categoryRevenue[] = (float)$row['total_revenue'];
}

$chartData = [
    'trendLabels' => $trendLabels,
    'trendValues' => $trendValues,
    'trendInvoices' => $trendInvoices,
    'paymentLabels' => $paymentLabels,
    'paymentCounts' => $paymentCounts,
    'paymentRevenue' => $paymentRevenue,
    'branchLabels' => $branchLabels,
    'branchRevenue' => $branchRevenue,
    'categoryLabels' => $categoryLabels,
    'categoryRevenue' => $categoryRevenue,
    'periodLabel' => $periodLabel,
    'branchLabel' => $selectedBranchName,
];

$exportParams = $_GET;
$exportParams['export'] = 'analytics_csv';
$exportUrl = '?' . http_build_query($exportParams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/reports-analytics.css?v=4">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content reports-analytics-page">
            <div class="reports-page-head">
                <div>
                    <h1>Reports &amp; Analytics</h1>
                    <p>Reports &amp; Analytics <span>&gt;</span> Sales Reports</p>
                </div>

                <a href="<?php echo h($exportUrl); ?>" class="analytics-export-btn">
                    <i class="bi bi-download"></i>
                    Export Analytics CSV
                </a>
            </div>

            <div class="report-tabs">
                <a href="reports-analytics.php" class="report-tab active">
                    <i class="bi bi-currency-dollar"></i>
                    Sales Reports
                </a>

                <a href="stock-reports.php" class="report-tab">
                    <i class="bi bi-box-seam"></i>
                    Stock Reports
                </a>
            </div>

            <form method="GET" action="" id="analyticsFilterForm" class="analytics-filter-card">
                <div class="filter-group">
                    <label>Branch</label>
                    <select name="branch_id" class="dark-filter-input" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        <?php foreach ($outlets as $outlet) { ?>
                            <option value="<?php echo (int)$outlet['id']; ?>" <?php echo (int)$filterBranch === (int)$outlet['id'] ? 'selected' : ''; ?>>
                                <?php echo h($outlet['outlet_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Period</label>
                    <select name="period" id="analyticsPeriod" class="dark-filter-input" onchange="handleAnalyticsPeriodChange()">
                        <option value="this_month" <?php echo $filterPeriod === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="last_month" <?php echo $filterPeriod === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                        <option value="specific_month" <?php echo $filterPeriod === 'specific_month' ? 'selected' : ''; ?>>Specific Month</option>
                        <option value="specific_year" <?php echo $filterPeriod === 'specific_year' ? 'selected' : ''; ?>>Specific Year</option>
                    </select>
                </div>

                <div class="filter-group" id="specificMonthWrap" style="<?php echo $filterPeriod === 'specific_month' ? '' : 'display:none;'; ?>">
                    <label>Month</label>
                    <input type="month"
                           name="specific_month"
                           class="dark-filter-input"
                           value="<?php echo h($filterSpecificMonth); ?>"
                           onchange="this.form.submit()">
                </div>

                <div class="filter-group" id="specificYearWrap" style="<?php echo $filterPeriod === 'specific_year' ? '' : 'display:none;'; ?>">
                    <label>Year</label>
                    <input type="number"
                           name="specific_year"
                           class="dark-filter-input"
                           min="2000"
                           max="2100"
                           value="<?php echo h($filterSpecificYear); ?>"
                           onchange="this.form.submit()">
                </div>

                <input type="hidden" name="products_view" value="<?php echo $productViewAll ? 'all' : 'top'; ?>">
                <input type="hidden" name="branches_view" value="<?php echo $branchViewAll ? 'all' : 'top'; ?>">

                <div class="filter-actions">
                    <a href="reports-analytics.php" class="analytics-reset-btn">Reset</a>
                </div>
            </form>

            <div class="analytics-context-line">
                <span><i class="bi bi-calendar-event"></i> <?php echo h($periodLabel); ?></span>
                <span><i class="bi bi-buildings"></i> <?php echo h($selectedBranchName); ?></span>
            </div>

            <div class="analytics-kpi-grid">
                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon revenue">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div>
                        <small>Total Sales</small>
                        <h3><?php echo format_bdt($totalRevenue); ?></h3>
                        <p>Gross invoice value</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon net">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <small>Net Sales</small>
                        <h3><?php echo format_bdt($netRevenue); ?></h3>
                        <p>Subtotal minus discount</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon invoice">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <small>Total Invoices</small>
                        <h3><?php echo number_format($totalInvoices); ?></h3>
                        <p>Completed sales count</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon avg">
                        <i class="bi bi-bar-chart"></i>
                    </div>
                    <div>
                        <small>Average Order Value</small>
                        <h3><?php echo format_bdt($avgOrderValue); ?></h3>
                        <p>Sales per invoice</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon item">
                        <i class="bi bi-box2"></i>
                    </div>
                    <div>
                        <small>Total Items Sold</small>
                        <h3><?php echo number_format($totalItemsSold, 0); ?></h3>
                        <p>Sold quantity</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon tax">
                        <i class="bi bi-bank"></i>
                    </div>
                    <div>
                        <small>Total VAT</small>
                        <h3><?php echo format_bdt($totalVat); ?></h3>
                        <p>Tax collected</p>
                    </div>
                </div>

                <div class="analytics-kpi-card">
                    <div class="analytics-kpi-icon discount">
                        <i class="bi bi-percent"></i>
                    </div>
                    <div>
                        <small>Total Discount</small>
                        <h3><?php echo format_bdt($totalDiscount); ?></h3>
                        <p>Discounts given</p>
                    </div>
                </div>
            </div>

            <div class="analytics-chart-grid">
                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Sales Trend</h3>
                            <p>Revenue movement for selected period</p>
                        </div>
                    </div>
                    <div class="chart-box">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>

                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Payment Method Distribution</h3>
                            <p>Invoice count by payment method</p>
                        </div>
                    </div>
                    <div class="chart-box chart-box-donut">
                        <canvas id="paymentMethodChart"></canvas>
                    </div>

                    <div class="chart-legend-list">
                        <?php if (!empty($paymentRows)) { ?>
                            <?php foreach ($paymentRows as $row) { ?>
                                <div class="legend-line">
                                    <span><?php echo h($row['payment_method']); ?></span>
                                    <strong><?php echo (int)$row['invoice_count']; ?> invoices · <?php echo format_bdt($row['revenue']); ?></strong>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="empty-mini">No payment data found.</div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="analytics-chart-grid">
                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Branch Revenue Summary</h3>
                            <p>Top branches by sales revenue</p>
                        </div>
                    </div>
                    <div class="chart-box">
                        <canvas id="branchRevenueChart"></canvas>
                    </div>
                </div>

                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Category-wise Sales</h3>
                            <p>Revenue distribution by category</p>
                        </div>
                    </div>
                    <div class="chart-box">
                        <canvas id="categorySalesChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="analytics-table-grid">
                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Top Selling Products</h3>
                            <p>
                                <?php echo $productViewAll ? 'All products sorted by sold quantity' : 'Top 10 products sorted by sold quantity'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th>Qty</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($topProducts)) { ?>
                                    <?php foreach ($topProducts as $product) { ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo h($product['product_name']); ?></strong>
                                            </td>
                                            <td><?php echo h($product['sku_code']); ?></td>
                                            <td><?php echo number_format((float)$product['total_quantity'], 0); ?></td>
                                            <td><?php echo format_bdt($product['total_revenue']); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="4" class="text-center muted-cell">No product sales found.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <?php render_analytics_view_footer(count($topProducts), $topProductTotal, $productViewAll, 'products_view'); ?>
                </div>

                <div class="analytics-panel">
                    <div class="analytics-panel-header">
                        <div>
                            <h3>Branch Performance</h3>
                            <p>
                                <?php echo $branchViewAll ? 'All branches sorted by revenue' : 'Top 10 branches by revenue and invoice count'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Branch</th>
                                    <th>City</th>
                                    <th>Invoices</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($branchRows)) { ?>
                                    <?php foreach ($branchRows as $branch) { ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo h($branch['outlet_name']); ?></strong>
                                            </td>
                                            <td><?php echo h($branch['city']); ?></td>
                                            <td><?php echo (int)$branch['invoice_count']; ?></td>
                                            <td><?php echo format_bdt($branch['revenue']); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="4" class="text-center muted-cell">No branch sales found.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <?php render_analytics_view_footer(count($branchRows), $branchTotal, $branchViewAll, 'branches_view'); ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
window.analyticsReportData = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/reports-analytics.js?v=3"></script>
</body>
</html>