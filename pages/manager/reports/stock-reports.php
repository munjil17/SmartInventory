<?php
$activePage = 'reports-analytics';
$pageTitle = 'Stock Reports';
$pageParent = 'Reports & Analytics';
$pageChild = 'Stock Reports';

$allowed_roles = ['manager'];
$allowed_role = 'manager';

require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

require_once(__DIR__ . "/../../../includes/manager/manager_branch_resolver.php");

$managerOutlet    = resolve_manager_outlet($conn, (int)$_SESSION['user_id']);
$managerOutletId  = $managerOutlet ? (int)$managerOutlet['id']          : 0;
$branchName       = $managerOutlet ? $managerOutlet['outlet_name']       : 'No Branch Assigned';

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_indian_number($amount): string
{
    $amount = (float)$amount;
    $number = (string)(int)round(abs($amount));
    if (strlen($number) <= 3) return $number;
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
    if ($value === '') $value = '0';
    return $value . ($unit !== '' ? ' ' . $unit : '');
}

function bind_dynamic_params(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types === '' || empty($params)) return;
    $refs   = [];
    $refs[] = $types;
    foreach ($params as $key => $value) {
        $refs[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
}

function prepared_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    bind_dynamic_params($stmt, $types, $params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows   = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function build_url(array $override = []): string
{
    $params = $_GET;
    foreach ($override as $key => $value) {
        if ($value === null) unset($params[$key]);
        else $params[$key] = $value;
    }
    return '?' . http_build_query($params);
}

/* =========================================================
   No Branch Guard
   ========================================================= */
if ($managerOutletId === 0) {
    // Render empty state below — no early exit, let page load normally
}

/* =========================================================
   CSV Export
   ========================================================= */
function export_stock_csv(array $rows, array $summary, string $branchName): void
{
    $filename = 'stock_report_' . date('Y_m_d_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');

    fputcsv($out, ['Smart Inventory - Branch Stock Report']);
    fputcsv($out, ['Branch', $branchName]);
    fputcsv($out, ['Generated At', date('d M Y, h:i A')]);
    fputcsv($out, []);

    fputcsv($out, ['Summary']);
    fputcsv($out, ['In Stock',     $summary['in_stock']]);
    fputcsv($out, ['Low Stock',    $summary['low_stock']]);
    fputcsv($out, ['Out of Stock', $summary['out_of_stock']]);
    fputcsv($out, ['Total Products', $summary['total_products']]);
    fputcsv($out, ['Total Stock Value', number_format($summary['total_stock_value'], 2, '.', '')]);
    fputcsv($out, []);

    fputcsv($out, [
        'Product Name', 'SKU', 'Branch', 'Supplier',
        'Price', 'Available Stock', 'Unit', 'Threshold', 'Status'
    ]);

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['product_name'],
            $row['sku_code'],
            $row['outlet_name'],
            $row['supplier_names'],
            number_format((float)$row['display_price'], 2, '.', ''),
            number_format((float)$row['available_stock'], 2, '.', ''),
            $row['unit'],
            number_format((float)$row['reorder_threshold'], 2, '.', ''),
            $row['stock_status'],
        ]);
    }

    fclose($out);
    exit;
}

/* =========================================================
   PDF / Printable Export
   ========================================================= */
function export_stock_pdf(array $rows, array $summary, string $branchName): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Smart Inventory - Branch Stock Report</title>
        <style>
            * { box-sizing: border-box; }

            body {
                margin: 0; padding: 28px;
                font-family: Arial, Helvetica, sans-serif;
                background: #eef3fb; color: #172033;
            }

            .report-sheet {
                max-width: 1120px; margin: 0 auto;
                background: #ffffff; border: 1px solid #d9e3f2;
                border-radius: 18px; overflow: hidden;
                box-shadow: 0 18px 50px rgba(15, 23, 42, 0.10);
            }

            .report-header {
                padding: 26px 30px;
                background: linear-gradient(135deg, #0f172a, #1a2f55);
                color: #ffffff;
                display: flex; align-items: flex-start;
                justify-content: space-between; gap: 18px;
            }

            .report-header h1 { margin: 0 0 6px; font-size: 26px; font-weight: 900; }
            .report-header p  { margin: 0; color: #bdd7ff; font-size: 13px; font-weight: 700; }

            .report-badge {
                padding: 10px 14px; border-radius: 999px;
                border: 1px solid rgba(79,125,243,.45);
                background: rgba(79,125,243,.12);
                color: #93b4ff; font-weight: 900; font-size: 13px; white-space: nowrap;
            }

            .summary-grid {
                padding: 22px 30px;
                display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px;
                background: #f8fbff; border-bottom: 1px solid #d9e3f2;
            }

            .summary-card { padding: 15px 16px; border: 1px solid #d9e3f2; border-radius: 14px; background: #fff; }
            .summary-card small { display: block; color: #64748b; font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 6px; }
            .summary-card strong { display: block; color: #0f172a; font-size: 20px; font-weight: 900; }

            .table-wrap { padding: 0 30px 28px; }

            table { width: 100%; border-collapse: collapse; margin-top: 22px; border: 1px solid #d9e3f2; border-radius: 14px; overflow: hidden; }
            thead th { background: #14213d; color: #dbeafe; font-size: 11px; text-align: left; padding: 13px 12px; text-transform: uppercase; letter-spacing: .06em; }
            tbody td { padding: 13px 12px; border-bottom: 1px solid #e8eef8; font-size: 12px; color: #1e293b; vertical-align: top; }
            tbody tr:nth-child(even) td { background: #f8fbff; }

            .product-name { font-weight: 900; color: #0f172a; }
            .sku { margin-top: 3px; color: #64748b; font-size: 11px; font-weight: 700; }
            .money { font-weight: 900; color: #0f172a; white-space: nowrap; }

            .status-badge { display: inline-block; padding: 6px 9px; border-radius: 999px; font-size: 11px; font-weight: 900; white-space: nowrap; }
            .status-in  { color: #047857; background: #d1fae5; border: 1px solid #86efac; }
            .status-low { color: #92400e; background: #fef3c7; border: 1px solid #fbbf24; }
            .status-out { color: #991b1b; background: #fee2e2; border: 1px solid #fca5a5; }

            .report-footer { padding: 18px 30px; background: #f8fbff; border-top: 1px solid #d9e3f2; color: #64748b; font-size: 12px; font-weight: 700; display: flex; justify-content: space-between; gap: 12px; }

            .print-actions { max-width: 1120px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; }
            .print-btn { border: 0; border-radius: 12px; padding: 11px 16px; font-weight: 900; cursor: pointer; color: #fff; background: linear-gradient(135deg, #4F7DF3, #6366f1); }
            .close-btn { border: 1px solid #cbd5e1; border-radius: 12px; padding: 11px 16px; font-weight: 900; cursor: pointer; color: #334155; background: #fff; }

            @media print {
                body { background: #fff; padding: 0; }
                .print-actions { display: none; }
                .report-sheet { max-width: none; border-radius: 0; box-shadow: none; border: 0; }
                .summary-grid { grid-template-columns: repeat(5, 1fr); gap: 8px; }
                thead { display: table-header-group; }
                tr { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body>
        <div class="print-actions">
            <button class="close-btn" onclick="window.close()">Close</button>
            <button class="print-btn" onclick="window.print()">Download / Save PDF</button>
        </div>

        <div class="report-sheet">
            <div class="report-header">
                <div>
                    <h1>Smart Inventory - Branch Stock Report</h1>
                    <p>Branch: <?php echo h($branchName); ?> &nbsp;|&nbsp; Generated at <?php echo h(date('d M Y, h:i A')); ?></p>
                </div>
                <div class="report-badge">Branch Report</div>
            </div>

            <div class="summary-grid">
                <div class="summary-card"><small>In Stock</small><strong><?php echo (int)$summary['in_stock']; ?></strong></div>
                <div class="summary-card"><small>Low Stock</small><strong><?php echo (int)$summary['low_stock']; ?></strong></div>
                <div class="summary-card"><small>Out of Stock</small><strong><?php echo (int)$summary['out_of_stock']; ?></strong></div>
                <div class="summary-card"><small>Total Products</small><strong><?php echo (int)$summary['total_products']; ?></strong></div>
                <div class="summary-card"><small>Stock Value</small><strong><?php echo format_bdt($summary['total_stock_value']); ?></strong></div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Branch</th>
                            <th>Supplier</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Threshold</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rows)) { ?>
                            <?php foreach ($rows as $row) {
                                $sc = $row['stock_status'] === 'Low Stock' ? 'status-low' : ($row['stock_status'] === 'Out of Stock' ? 'status-out' : 'status-in');
                            ?>
                                <tr>
                                    <td>
                                        <div class="product-name"><?php echo h($row['product_name']); ?></div>
                                        <div class="sku"><?php echo h($row['sku_code']); ?></div>
                                    </td>
                                    <td><?php echo h($row['outlet_name']); ?></td>
                                    <td><?php echo h($row['supplier_names']); ?></td>
                                    <td class="money"><?php echo format_bdt($row['display_price']); ?></td>
                                    <td><?php echo h(format_qty($row['available_stock'], $row['unit'])); ?></td>
                                    <td><?php echo h(format_qty($row['reorder_threshold'], $row['unit'])); ?></td>
                                    <td><span class="status-badge <?php echo h($sc); ?>"><?php echo h($row['stock_status']); ?></span></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr><td colspan="7" style="text-align:center;padding:24px;">No stock data found.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="report-footer">
                <span>Smart Inventory System &nbsp;&mdash;&nbsp; <?php echo h($branchName); ?></span>
                <span>Total Rows: <?php echo count($rows); ?> &nbsp;|&nbsp; Total Value: <?php echo format_bdt($summary['total_stock_value']); ?></span>
            </div>
        </div>

        <script>
            window.addEventListener("load", function () {
                setTimeout(function () { window.print(); }, 500);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

/* =========================================================
   Filters  (never trust outlet_id from GET/POST)
   ========================================================= */
$search       = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$validStatuses = ['In Stock', 'Low Stock', 'Out of Stock'];
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

/* =========================================================
   Stock Query  (always forced to $managerOutletId)
   ========================================================= */
$stockRows = [];
$summary = [
    'in_stock'          => 0,
    'low_stock'         => 0,
    'out_of_stock'      => 0,
    'total_products'    => 0,
    'total_stock_value' => 0,
];

if ($managerOutletId > 0) {
    $sql = "
        SELECT *
        FROM (
            SELECT
                op.id AS outlet_product_id,
                op.product_id,
                op.outlet_id,
                p.product_name,
                p.sku_code,
                p.unit,
                o.outlet_name,
                o.city,
                COALESCE(supplier_data.supplier_names, '-') AS supplier_names,
                COALESCE(price_data.selling_price, 0)       AS selling_price,
                op.buying_price_per_unit,
                CASE
                    WHEN COALESCE(price_data.selling_price, 0) > 0 THEN COALESCE(price_data.selling_price, 0)
                    ELSE op.buying_price_per_unit
                END AS display_price,
                op.total_stock,
                op.available_stock,
                op.reorder_threshold,
                op.total_stock_price,
                op.total_in_stock_price,
                CASE
                    WHEN op.available_stock <= 0                    THEN 'Out of Stock'
                    WHEN op.available_stock <= op.reorder_threshold THEN 'Low Stock'
                    ELSE 'In Stock'
                END AS stock_status
            FROM outlet_products op
            INNER JOIN products p ON p.id = op.product_id
            INNER JOIN outlets  o ON o.id = op.outlet_id

            LEFT JOIN (
                SELECT product_id, outlet_id,
                       MAX(NULLIF(selling_price, 0)) AS selling_price
                FROM product_batches
                GROUP BY product_id, outlet_id
            ) price_data
                ON price_data.product_id = op.product_id
               AND price_data.outlet_id  = op.outlet_id

            LEFT JOIN (
                SELECT pb.product_id, pb.outlet_id,
                       GROUP_CONCAT(DISTINCT s.supplier_name ORDER BY s.supplier_name SEPARATOR ', ') AS supplier_names
                FROM product_batches pb
                LEFT JOIN suppliers s ON s.id = pb.supplier_id
                WHERE s.supplier_name IS NOT NULL
                GROUP BY pb.product_id, pb.outlet_id
            ) supplier_data
                ON supplier_data.product_id = op.product_id
               AND supplier_data.outlet_id  = op.outlet_id

            WHERE p.status = 'Active'
              AND o.status = 'Active'
              AND op.outlet_id = ?
        ) stock_data
        WHERE 1 = 1
    ";

    $params = [$managerOutletId];
    $types  = 'i';

    if ($search !== '') {
        $sql .= "
            AND (
                product_name   LIKE ?
                OR sku_code    LIKE ?
                OR supplier_names LIKE ?
            )
        ";
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types   .= 'sss';
    }

    if ($statusFilter !== '') {
        $sql   .= " AND stock_status = ? ";
        $params[] = $statusFilter;
        $types   .= 's';
    }

    $sql .= "
        ORDER BY
            FIELD(stock_status, 'Out of Stock', 'Low Stock', 'In Stock'),
            product_name ASC
    ";

    $stockRows = prepared_all($conn, $sql, $types, $params);

    /* Summary */
    $summary['total_products'] = count($stockRows);
    foreach ($stockRows as $row) {
        if ($row['stock_status'] === 'In Stock')       $summary['in_stock']++;
        elseif ($row['stock_status'] === 'Low Stock')  $summary['low_stock']++;
        elseif ($row['stock_status'] === 'Out of Stock') $summary['out_of_stock']++;
        $summary['total_stock_value'] += ((float)$row['available_stock'] * (float)$row['display_price']);
    }
}

/* =========================================================
   Export Handling
   ========================================================= */
$exportType = $_GET['export'] ?? '';
if ($exportType === 'csv') {
    export_stock_csv($stockRows, $summary, $branchName);
}
if ($exportType === 'pdf') {
    export_stock_pdf($stockRows, $summary, $branchName);
}

$csvUrl   = build_url(['export' => 'csv']);
$pdfUrl   = build_url(['export' => 'pdf']);
$resetUrl = 'stock-reports.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Reports &mdash; Manager Panel</title>
    <meta name="description" content="Branch-scoped stock report for the logged-in branch manager.">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../../css/manager/stock-reports.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content stock-report-page">

            <!-- Page Head -->
            <div class="stock-page-head">
                <div>
                    <h1>Reports &amp; Analytics</h1>
                    <p>Reports &amp; Analytics <span>&gt;</span> Stock Reports</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="report-tabs">
                <a href="reports-analytics.php" class="report-tab">
                    <i class="bi bi-currency-dollar"></i>
                    Sales Reports
                </a>
                <a href="stock-reports.php" class="report-tab active">
                    <i class="bi bi-box-seam"></i>
                    Stock Reports
                </a>
            </div>

            <?php if ($managerOutletId === 0) { ?>
                <!-- Empty State: No branch assigned -->
                <div class="stock-no-branch">
                    <div class="stock-no-branch-icon">
                        <i class="bi bi-building-x"></i>
                    </div>
                    <h3>No Branch Assigned</h3>
                    <p>No branch has been assigned to your manager account yet.<br>Please contact the administrator to get your branch assigned.</p>
                </div>
            <?php } else { ?>

                <!-- KPI Cards -->
                <div class="stock-kpi-grid">
                    <div class="stock-kpi-card">
                        <div class="stock-kpi-icon in">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <small>In Stock</small>
                            <h3><?php echo (int)$summary['in_stock']; ?></h3>
                            <p>Available products</p>
                        </div>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="stock-kpi-icon low">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div>
                            <small>Low Stock</small>
                            <h3><?php echo (int)$summary['low_stock']; ?></h3>
                            <p>Needs reorder</p>
                        </div>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="stock-kpi-icon out">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <div>
                            <small>Out of Stock</small>
                            <h3><?php echo (int)$summary['out_of_stock']; ?></h3>
                            <p>Urgent action</p>
                        </div>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="stock-kpi-icon value">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <div>
                            <small>Stock Value</small>
                            <h3><?php echo format_bdt($summary['total_stock_value']); ?></h3>
                            <p>Available stock value</p>
                        </div>
                    </div>
                </div>

                <!-- Main Panel -->
                <div class="stock-report-panel">
                    <div class="stock-panel-header">
                        <div>
                            <h3>All Products</h3>
                            <p>Dynamic branch-wise stock report &mdash; <strong><?php echo h($branchName); ?></strong></p>
                        </div>

                        <div class="export-actions">
                            <a href="<?php echo h($csvUrl); ?>" class="export-btn csv">
                                <i class="bi bi-filetype-csv"></i>
                                Export CSV
                            </a>
                            <a href="<?php echo h($pdfUrl); ?>" target="_blank" class="export-btn pdf">
                                <i class="bi bi-file-earmark-pdf"></i>
                                Export PDF
                            </a>
                        </div>
                    </div>

                    <!-- Filter Row -->
                    <form method="GET" action="" id="stockFilterForm" class="stock-filter-row">
                        <div class="stock-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text"
                                   name="search"
                                   value="<?php echo h($search); ?>"
                                   placeholder="Search by product name, SKU, supplier..."
                                   class="stock-search-input">
                        </div>

                        <!-- Readonly branch chip — manager cannot change branch -->
                        <div class="stock-branch-chip">
                            <i class="bi bi-buildings"></i>
                            <?php echo h($branchName); ?>
                        </div>

                        <select name="status" class="stock-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <?php foreach ($validStatuses as $status) { ?>
                                <option value="<?php echo h($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>>
                                    <?php echo h($status); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <button type="submit" class="stock-filter-btn">
                            <i class="bi bi-funnel"></i>
                            Filter
                        </button>

                        <a href="<?php echo h($resetUrl); ?>" class="stock-reset-btn">Reset</a>
                    </form>

                    <!-- Table -->
                    <div class="stock-table-wrap">
                        <table class="stock-report-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Branch</th>
                                    <th>Supplier</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Threshold</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($stockRows)) { ?>
                                    <?php foreach ($stockRows as $row) {
                                        $statusClass = 'status-in';
                                        if ($row['stock_status'] === 'Low Stock')     $statusClass = 'status-low';
                                        elseif ($row['stock_status'] === 'Out of Stock') $statusClass = 'status-out';
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="product-title"><?php echo h($row['product_name']); ?></div>
                                                <div class="product-sku"><?php echo h($row['sku_code']); ?></div>
                                            </td>
                                            <td>
                                                <div class="branch-name">
                                                    <i class="bi bi-buildings"></i>
                                                    <?php echo h($row['outlet_name']); ?>
                                                </div>
                                                <div class="branch-city"><?php echo h($row['city']); ?></div>
                                            </td>
                                            <td><?php echo h($row['supplier_names']); ?></td>
                                            <td class="money-cell"><?php echo format_bdt($row['display_price']); ?></td>
                                            <td class="stock-cell"><?php echo h(format_qty($row['available_stock'], $row['unit'])); ?></td>
                                            <td><?php echo h(format_qty($row['reorder_threshold'], $row['unit'])); ?></td>
                                            <td>
                                                <span class="stock-status-badge <?php echo h($statusClass); ?>">
                                                    <?php echo h($row['stock_status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="7" class="empty-stock-row">
                                            <i class="bi bi-info-circle"></i>
                                            No stock data found for <?php echo h($branchName); ?>.
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php } /* end branch guard */ ?>

        </div>
    </div>
</div>

<script src="../../../js/manager/sidebar.js"></script>
<script src="../../../js/manager/stock-reports.js?v=1"></script>
</body>
</html>
