<?php
$activePage = 'reports-analytics';
$pageTitle = 'Reports & Analytics';
$pageParent = 'Reports & Analytics';
$pageChild = 'Stock Reports';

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

function format_qty($qty, string $unit = ''): string
{
    $value = rtrim(rtrim(number_format((float)$qty, 2, '.', ''), '0'), '.');

    if ($value === '') {
        $value = '0';
    }

    return $value . ($unit !== '' ? ' ' . $unit : '');
}

function bind_dynamic_params(mysqli_stmt $stmt, string $types, array $params): void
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

function prepared_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return [];
    }

    bind_dynamic_params($stmt, $types, $params);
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

function build_url(array $override = []): string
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

function export_stock_csv(array $rows, array $summary): void
{
    $filename = 'stock_report_' . date('Y_m_d_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Smart Inventory - Stock Report']);
    fputcsv($out, ['Generated At', date('d M Y, h:i A')]);
    fputcsv($out, []);

    fputcsv($out, ['Summary']);
    fputcsv($out, ['In Stock', $summary['in_stock']]);
    fputcsv($out, ['Low Stock', $summary['low_stock']]);
    fputcsv($out, ['Out of Stock', $summary['out_of_stock']]);
    fputcsv($out, ['Total Products', $summary['total_products']]);
    fputcsv($out, ['Total Stock Value', $summary['total_stock_value']]);
    fputcsv($out, []);

    fputcsv($out, [
        'Product Name',
        'SKU',
        'Branch',
        'City',
        'Supplier',
        'Price',
        'Available Stock',
        'Unit',
        'Threshold',
        'Status'
    ]);

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['product_name'],
            $row['sku_code'],
            $row['outlet_name'],
            $row['city'],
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

function export_stock_pdf(array $rows, array $summary): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Smart Inventory - Stock Report</title>
        <style>
            *{
                box-sizing: border-box;
            }

            body{
                margin: 0;
                padding: 28px;
                font-family: Arial, Helvetica, sans-serif;
                background: #eef3fb;
                color: #172033;
            }

            .report-sheet{
                max-width: 1120px;
                margin: 0 auto;
                background: #ffffff;
                border: 1px solid #d9e3f2;
                border-radius: 18px;
                overflow: hidden;
                box-shadow: 0 18px 50px rgba(15, 23, 42, 0.10);
            }

            .report-header{
                padding: 26px 30px;
                background: linear-gradient(135deg, #0f172a, #1e3a5f);
                color: #ffffff;
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 18px;
            }

            .report-header h1{
                margin: 0 0 8px;
                font-size: 28px;
                font-weight: 900;
                letter-spacing: -0.02em;
            }

            .report-header p{
                margin: 0;
                color: #bdd7ff;
                font-size: 13px;
                font-weight: 700;
            }

            .report-badge{
                padding: 10px 14px;
                border-radius: 999px;
                border: 1px solid rgba(34, 211, 238, .45);
                background: rgba(34, 211, 238, .12);
                color: #67e8f9;
                font-weight: 900;
                font-size: 13px;
                white-space: nowrap;
            }

            .summary-grid{
                padding: 22px 30px;
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                gap: 12px;
                background: #f8fbff;
                border-bottom: 1px solid #d9e3f2;
            }

            .summary-card{
                padding: 15px 16px;
                border: 1px solid #d9e3f2;
                border-radius: 14px;
                background: #ffffff;
            }

            .summary-card small{
                display: block;
                color: #64748b;
                font-size: 11px;
                font-weight: 900;
                text-transform: uppercase;
                letter-spacing: .06em;
                margin-bottom: 6px;
            }

            .summary-card strong{
                display: block;
                color: #0f172a;
                font-size: 20px;
                font-weight: 900;
            }

            .table-wrap{
                padding: 0 30px 28px;
            }

            table{
                width: 100%;
                border-collapse: collapse;
                margin-top: 22px;
                border: 1px solid #d9e3f2;
                border-radius: 14px;
                overflow: hidden;
            }

            thead th{
                background: #14213d;
                color: #dbeafe;
                font-size: 11px;
                text-align: left;
                padding: 13px 12px;
                text-transform: uppercase;
                letter-spacing: .06em;
            }

            tbody td{
                padding: 13px 12px;
                border-bottom: 1px solid #e8eef8;
                font-size: 12px;
                color: #1e293b;
                vertical-align: top;
            }

            tbody tr:nth-child(even) td{
                background: #f8fbff;
            }

            .product-name{
                font-weight: 900;
                color: #0f172a;
            }

            .sku{
                margin-top: 3px;
                color: #64748b;
                font-size: 11px;
                font-weight: 700;
            }

            .money{
                font-weight: 900;
                color: #0f172a;
                white-space: nowrap;
            }

            .status-badge{
                display: inline-block;
                padding: 6px 9px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 900;
                white-space: nowrap;
            }

            .status-in{
                color: #047857;
                background: #d1fae5;
                border: 1px solid #86efac;
            }

            .status-low{
                color: #92400e;
                background: #fef3c7;
                border: 1px solid #fbbf24;
            }

            .status-out{
                color: #991b1b;
                background: #fee2e2;
                border: 1px solid #fca5a5;
            }

            .report-footer{
                padding: 18px 30px;
                background: #f8fbff;
                border-top: 1px solid #d9e3f2;
                color: #64748b;
                font-size: 12px;
                font-weight: 700;
                display: flex;
                justify-content: space-between;
                gap: 12px;
            }

            .print-actions{
                max-width: 1120px;
                margin: 0 auto 16px;
                display: flex;
                justify-content: flex-end;
                gap: 10px;
            }

            .print-btn{
                border: 0;
                border-radius: 12px;
                padding: 11px 16px;
                font-weight: 900;
                cursor: pointer;
                color: #ffffff;
                background: linear-gradient(135deg, #06b6d4, #0284c7);
            }

            .close-btn{
                border: 1px solid #cbd5e1;
                border-radius: 12px;
                padding: 11px 16px;
                font-weight: 900;
                cursor: pointer;
                color: #334155;
                background: #ffffff;
            }

            @media print{
                body{
                    background: #ffffff;
                    padding: 0;
                }

                .print-actions{
                    display: none;
                }

                .report-sheet{
                    max-width: none;
                    border-radius: 0;
                    box-shadow: none;
                    border: 0;
                }

                .summary-grid{
                    grid-template-columns: repeat(5, 1fr);
                    gap: 8px;
                }

                thead{
                    display: table-header-group;
                }

                tr{
                    page-break-inside: avoid;
                }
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
                    <h1>Smart Inventory - Stock Report</h1>
                    <p>Generated at <?php echo h(date('d M Y, h:i A')); ?></p>
                </div>
                <div class="report-badge">Premium Stock Report</div>
            </div>

            <div class="summary-grid">
                <div class="summary-card">
                    <small>In Stock</small>
                    <strong><?php echo (int)$summary['in_stock']; ?></strong>
                </div>

                <div class="summary-card">
                    <small>Low Stock</small>
                    <strong><?php echo (int)$summary['low_stock']; ?></strong>
                </div>

                <div class="summary-card">
                    <small>Out of Stock</small>
                    <strong><?php echo (int)$summary['out_of_stock']; ?></strong>
                </div>

                <div class="summary-card">
                    <small>Total Products</small>
                    <strong><?php echo (int)$summary['total_products']; ?></strong>
                </div>

                <div class="summary-card">
                    <small>Stock Value</small>
                    <strong><?php echo format_bdt($summary['total_stock_value']); ?></strong>
                </div>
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
                                $statusClass = 'status-in';

                                if ($row['stock_status'] === 'Low Stock') {
                                    $statusClass = 'status-low';
                                } elseif ($row['stock_status'] === 'Out of Stock') {
                                    $statusClass = 'status-out';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <div class="product-name"><?php echo h($row['product_name']); ?></div>
                                        <div class="sku"><?php echo h($row['sku_code']); ?></div>
                                    </td>
                                    <td>
                                        <strong><?php echo h($row['outlet_name']); ?></strong><br>
                                        <span class="sku"><?php echo h($row['city']); ?></span>
                                    </td>
                                    <td><?php echo h($row['supplier_names']); ?></td>
                                    <td class="money"><?php echo format_bdt($row['display_price']); ?></td>
                                    <td><?php echo h(format_qty($row['available_stock'], $row['unit'])); ?></td>
                                    <td><?php echo h(format_qty($row['reorder_threshold'], $row['unit'])); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo h($statusClass); ?>">
                                            <?php echo h($row['stock_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding: 24px;">No stock data found.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="report-footer">
                <span>Smart Inventory System</span>
                <span>Total Rows: <?php echo count($rows); ?></span>
            </div>
        </div>

        <script>
            window.addEventListener("load", function () {
                setTimeout(function () {
                    window.print();
                }, 500);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/
$search = trim($_GET['search'] ?? '');
$branchId = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : 0;
$statusFilter = $_GET['status'] ?? '';

$validStatuses = ['In Stock', 'Low Stock', 'Out of Stock'];

if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

/*
|--------------------------------------------------------------------------
| Active Branches
|--------------------------------------------------------------------------
*/
$outlets = [];
$outletResult = mysqli_query($conn, "
    SELECT id, outlet_name, city
    FROM outlets
    WHERE status = 'Active'
    ORDER BY outlet_name ASC
");

if ($outletResult) {
    while ($row = mysqli_fetch_assoc($outletResult)) {
        $row['id'] = (int)$row['id'];
        $outlets[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Dynamic Stock Query
|--------------------------------------------------------------------------
*/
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
            COALESCE(price_data.selling_price, 0) AS selling_price,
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
                WHEN op.available_stock <= 0 THEN 'Out of Stock'
                WHEN op.available_stock <= op.reorder_threshold THEN 'Low Stock'
                ELSE 'In Stock'
            END AS stock_status
        FROM outlet_products op
        INNER JOIN products p ON p.id = op.product_id
        INNER JOIN outlets o ON o.id = op.outlet_id

        LEFT JOIN (
            SELECT
                product_id,
                outlet_id,
                MAX(NULLIF(selling_price, 0)) AS selling_price
            FROM product_batches
            GROUP BY product_id, outlet_id
        ) price_data
            ON price_data.product_id = op.product_id
           AND price_data.outlet_id = op.outlet_id

        LEFT JOIN (
            SELECT
                pb.product_id,
                pb.outlet_id,
                GROUP_CONCAT(DISTINCT s.supplier_name ORDER BY s.supplier_name SEPARATOR ', ') AS supplier_names
            FROM product_batches pb
            LEFT JOIN suppliers s ON s.id = pb.supplier_id
            WHERE s.supplier_name IS NOT NULL
            GROUP BY pb.product_id, pb.outlet_id
        ) supplier_data
            ON supplier_data.product_id = op.product_id
           AND supplier_data.outlet_id = op.outlet_id

        WHERE p.status = 'Active'
          AND o.status = 'Active'
    ) stock_data
    WHERE 1 = 1
";

$params = [];
$types = '';

if ($search !== '') {
    $sql .= "
        AND (
            product_name LIKE ?
            OR sku_code LIKE ?
            OR outlet_name LIKE ?
            OR supplier_names LIKE ?
        )
    ";

    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

if ($branchId > 0) {
    $sql .= " AND outlet_id = ? ";
    $params[] = $branchId;
    $types .= 'i';
}

if ($statusFilter !== '') {
    $sql .= " AND stock_status = ? ";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql .= "
    ORDER BY
        FIELD(stock_status, 'Out of Stock', 'Low Stock', 'In Stock'),
        outlet_name ASC,
        product_name ASC
";

$stockRows = prepared_all($conn, $sql, $types, $params);

/*
|--------------------------------------------------------------------------
| Summary
|--------------------------------------------------------------------------
*/
$summary = [
    'in_stock' => 0,
    'low_stock' => 0,
    'out_of_stock' => 0,
    'total_products' => count($stockRows),
    'total_stock_value' => 0,
];

foreach ($stockRows as $row) {
    if ($row['stock_status'] === 'In Stock') {
        $summary['in_stock']++;
    } elseif ($row['stock_status'] === 'Low Stock') {
        $summary['low_stock']++;
    } elseif ($row['stock_status'] === 'Out of Stock') {
        $summary['out_of_stock']++;
    }

    $summary['total_stock_value'] += ((float)$row['available_stock'] * (float)$row['display_price']);
}

/*
|--------------------------------------------------------------------------
| Export
|--------------------------------------------------------------------------
*/
$exportType = $_GET['export'] ?? '';

if ($exportType === 'csv') {
    export_stock_csv($stockRows, $summary);
}

if ($exportType === 'pdf') {
    export_stock_pdf($stockRows, $summary);
}

$csvUrl = build_url(['export' => 'csv']);
$pdfUrl = build_url(['export' => 'pdf']);
$resetUrl = 'stock-reports.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Reports</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-reports.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content stock-report-page">
            <div class="stock-page-head">
                <div>
                    <h1>Reports &amp; Analytics</h1>
                    <p>Reports &amp; Analytics <span>&gt;</span> Stock Reports</p>
                </div>
            </div>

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

            <div class="stock-report-panel">
                <div class="stock-panel-header">
                    <div>
                        <h3>All Products</h3>
                        <p>Dynamic branch-wise stock report</p>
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

                <form method="GET" action="" id="stockFilterForm" class="stock-filter-row">
                    <div class="stock-search-wrap">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               name="search"
                               value="<?php echo h($search); ?>"
                               placeholder="Search by product name, SKU, branch, supplier..."
                               class="stock-search-input">
                    </div>

                    <select name="branch_id" class="stock-filter-select" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        <?php foreach ($outlets as $outlet) { ?>
                            <option value="<?php echo (int)$outlet['id']; ?>" <?php echo (int)$branchId === (int)$outlet['id'] ? 'selected' : ''; ?>>
                                <?php echo h($outlet['outlet_name']); ?>
                            </option>
                        <?php } ?>
                    </select>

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

                                    if ($row['stock_status'] === 'Low Stock') {
                                        $statusClass = 'status-low';
                                    } elseif ($row['stock_status'] === 'Out of Stock') {
                                        $statusClass = 'status-out';
                                    }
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

                                        <td class="money-cell">
                                            <?php echo format_bdt($row['display_price']); ?>
                                        </td>

                                        <td class="stock-cell">
                                            <?php echo h(format_qty($row['available_stock'], $row['unit'])); ?>
                                        </td>

                                        <td>
                                            <?php echo h(format_qty($row['reorder_threshold'], $row['unit'])); ?>
                                        </td>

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
                                        No stock data found.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/stock-reports.js?v=1"></script>
</body>
</html>