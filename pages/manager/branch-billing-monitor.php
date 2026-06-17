<?php
$activePage = 'branch-billing-monitor';
$pageTitle = 'Branch Billing Monitor';
$pageParent = 'Billing Reports';
$pageChild = 'Branch Billing Monitor';

$allowed_roles = ['manager'];
$allowed_role = 'manager';

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");
require_once(__DIR__ . "/../../includes/manager/manager_branch_resolver.php");

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string
{
    $amount = (float)$amount;
    $negative = $amount < 0;
    $amount = abs($amount);

    $formatted = number_format($amount, 2, '.', '');
    [$integerPart, $decimalPart] = explode('.', $formatted);

    if (strlen($integerPart) > 3) {
        $lastThree = substr($integerPart, -3);
        $remaining = substr($integerPart, 0, -3);
        $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
        $integerPart = $remaining . ',' . $lastThree;
    }

    return ($negative ? '-' : '') . '৳' . $integerPart . '.' . $decimalPart;
}

function table_columns(mysqli $conn, string $table): array
{
    $columns = [];
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$safeTable`");

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
    }

    return $columns;
}

function sql_name_expr(string $alias, array $availableColumns, array $preferredColumns, string $fallback): string
{
    $parts = [];

    foreach ($preferredColumns as $column) {
        if (in_array($column, $availableColumns, true)) {
            $safeColumn = str_replace('`', '', $column);
            $parts[] = "NULLIF($alias.`$safeColumn`, '')";
        }
    }

    if (empty($parts)) {
        return "'" . addslashes($fallback) . "'";
    }

    $parts[] = "'" . addslashes($fallback) . "'";

    return "COALESCE(" . implode(', ', $parts) . ")";
}

function prepared_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array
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
    $rows = prepared_rows($conn, $sql, $types, $params);
    return $rows[0] ?? [];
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

function badge_class(string $value): string
{
    $value = strtolower(trim($value));

    return preg_replace('/[^a-z0-9]+/', '-', $value);
}

function get_logged_user_id(): int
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

function get_manager_outlet(mysqli $conn, int $userId): ?array
{
    return resolve_manager_outlet($conn, $userId);
}

function export_csv(array $invoiceRows, array $summary, array $managerOutlet): void
{
    $filename = 'branch_billing_report_' . date('Y_m_d_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Smart Inventory - Branch Billing Report']);
    fputcsv($out, ['Branch', $managerOutlet['outlet_name'] ?? 'Assigned Branch']);
    fputcsv($out, ['Generated At', date('d M Y, h:i A')]);
    fputcsv($out, []);

    fputcsv($out, ['Summary']);
    fputcsv($out, ['Gross Revenue', $summary['gross_revenue']]);
    fputcsv($out, ['Net Revenue', $summary['net_revenue']]);
    fputcsv($out, ['Total Invoices', $summary['total_invoices']]);
    fputcsv($out, ['Paid Amount', $summary['paid_amount']]);
    fputcsv($out, ['Total VAT', $summary['total_vat']]);
    fputcsv($out, []);

    fputcsv($out, [
        'Invoice Number',
        'Branch',
        'Customer',
        'Item Count',
        'Amount',
        'Payment Method',
        'Payment Status',
        'Invoice Status',
        'Created By',
        'Date'
    ]);

    foreach ($invoiceRows as $row) {
        fputcsv($out, [
            $row['invoice_number'],
            $row['outlet_name'],
            $row['customer_name'],
            (int)$row['item_count'],
            number_format((float)$row['total_amount'], 2, '.', ''),
            $row['payment_method'],
            $row['payment_status'],
            $row['invoice_status'],
            $row['cashier_name'],
            date('d M Y, h:i A', strtotime($row['invoice_date'])),
        ]);
    }

    fputcsv($out, []);
    fputcsv($out, ['TOTAL', '', '', count($invoiceRows), number_format((float)$summary['gross_revenue'], 2, '.', ''), '', '', '', '', '']);

    fclose($out);
    exit;
}

function export_pdf(array $invoiceRows, array $summary, array $managerOutlet): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Branch Billing Report</title>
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

            .print-actions{
                max-width: 1120px;
                margin: 0 auto 16px;
                display: flex;
                justify-content: flex-end;
                gap: 10px;
            }

            .print-btn,
            .close-btn{
                border: 0;
                border-radius: 12px;
                padding: 11px 16px;
                font-weight: 900;
                cursor: pointer;
            }

            .print-btn{
                color: #ffffff;
                background: linear-gradient(135deg, #06b6d4, #0284c7);
            }

            .close-btn{
                color: #334155;
                background: #ffffff;
                border: 1px solid #cbd5e1;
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
                font-size: 19px;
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

            .amount{
                font-weight: 900;
                white-space: nowrap;
            }

            .status-pill{
                display: inline-block;
                padding: 5px 8px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 900;
                background: #e0f2fe;
                color: #0369a1;
            }

            .paid{
                background: #d1fae5;
                color: #047857;
            }

            .partial{
                background: #fef3c7;
                color: #92400e;
            }

            .due,
            .cancelled{
                background: #fee2e2;
                color: #991b1b;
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
                    <h1>Smart Inventory - Branch Billing Report</h1>
                    <p>
                        Branch: <?php echo h($managerOutlet['outlet_name'] ?? 'Assigned Branch'); ?>
                        · Generated at <?php echo h(date('d M Y, h:i A')); ?>
                    </p>
                </div>
                <div class="report-badge">Manager Report</div>
            </div>

            <div class="summary-grid">
                <div class="summary-card">
                    <small>Gross Revenue</small>
                    <strong><?php echo format_bdt($summary['gross_revenue']); ?></strong>
                </div>
                <div class="summary-card">
                    <small>Net Revenue</small>
                    <strong><?php echo format_bdt($summary['net_revenue']); ?></strong>
                </div>
                <div class="summary-card">
                    <small>Total Invoices</small>
                    <strong><?php echo (int)$summary['total_invoices']; ?></strong>
                </div>
                <div class="summary-card">
                    <small>Paid Amount</small>
                    <strong><?php echo format_bdt($summary['paid_amount']); ?></strong>
                </div>
                <div class="summary-card">
                    <small>Total VAT</small>
                    <strong><?php echo format_bdt($summary['total_vat']); ?></strong>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($invoiceRows)) { ?>
                            <?php foreach ($invoiceRows as $row) { ?>
                                <tr>
                                    <td><strong><?php echo h($row['invoice_number']); ?></strong></td>
                                    <td><?php echo h($row['customer_name']); ?></td>
                                    <td><?php echo (int)$row['item_count']; ?></td>
                                    <td class="amount"><?php echo format_bdt($row['total_amount']); ?></td>
                                    <td><span class="status-pill"><?php echo h($row['payment_method']); ?></span></td>
                                    <td>
                                        <span class="status-pill <?php echo h(badge_class($row['payment_status'])); ?>">
                                            <?php echo h($row['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo h($row['cashier_name']); ?></td>
                                    <td><?php echo h(date('d M Y, h:i A', strtotime($row['invoice_date']))); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding: 24px;">No invoice data found.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="report-footer">
                <span>Smart Inventory System</span>
                <span>Total Rows: <?php echo count($invoiceRows); ?></span>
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
| Manager Outlet
|--------------------------------------------------------------------------
*/
$userId = get_logged_user_id();
$managerOutlet = get_manager_outlet($conn, $userId);
$managerOutletId = $managerOutlet ? (int)$managerOutlet['id'] : 0;

/*
|--------------------------------------------------------------------------
| Dynamic Column Expressions
|--------------------------------------------------------------------------
*/
$customerColumns = table_columns($conn, 'customers');
$userColumns = table_columns($conn, 'users');

$customerNameExpr = sql_name_expr('c', $customerColumns, ['full_name', 'customer_name', 'name', 'phone_number', 'phone'], 'Walk-in Customer');
$cashierNameExpr = sql_name_expr('u', $userColumns, ['full_name', 'user_name', 'name', 'user_email'], 'Unknown User');

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/
$search = trim($_GET['search'] ?? '');
$paymentMethod = $_GET['payment_method'] ?? '';
$paymentStatus = $_GET['payment_status'] ?? '';
$period = $_GET['period'] ?? 'this_month';
$specificMonth = $_GET['specific_month'] ?? date('Y-m');
$specificYear = $_GET['specific_year'] ?? date('Y');

$validMethods = ['Cash', 'Bkash', 'Nagad', 'Rocket', 'Card'];
$validStatuses = ['Paid', 'Partial', 'Due', 'Cancelled', 'Refunded'];

if (!in_array($paymentMethod, $validMethods, true)) {
    $paymentMethod = '';
}

if (!in_array($paymentStatus, $validStatuses, true)) {
    $paymentStatus = '';
}

if ($period === 'last_month') {
    $dateStart = date('Y-m-01 00:00:00', strtotime('-1 month'));
    $dateEnd = date('Y-m-01 00:00:00');
    $periodLabel = 'Last Month';
} elseif ($period === 'specific_month' && preg_match('/^\d{4}-\d{2}$/', $specificMonth)) {
    $dateStart = $specificMonth . '-01 00:00:00';
    $dateEnd = date('Y-m-d H:i:s', strtotime($dateStart . ' +1 month'));
    $periodLabel = date('F Y', strtotime($dateStart));
} elseif ($period === 'specific_year' && preg_match('/^\d{4}$/', $specificYear)) {
    $dateStart = $specificYear . '-01-01 00:00:00';
    $dateEnd = ((int)$specificYear + 1) . '-01-01 00:00:00';
    $periodLabel = $specificYear;
} else {
    $period = 'this_month';
    $dateStart = date('Y-m-01 00:00:00');
    $dateEnd = date('Y-m-01 00:00:00', strtotime('+1 month'));
    $periodLabel = 'This Month';
}

/*
|--------------------------------------------------------------------------
| Query Data
|--------------------------------------------------------------------------
*/
$summary = [
    'gross_revenue' => 0,
    'net_revenue' => 0,
    'total_invoices' => 0,
    'paid_amount' => 0,
    'total_vat' => 0,
];

$invoiceRows = [];
$invoiceItemsByInvoice = [];

if ($managerOutletId > 0) {
    $where = "
        WHERE i.outlet_id = ?
          AND i.invoice_date >= ?
          AND i.invoice_date < ?
    ";

    $params = [$managerOutletId, $dateStart, $dateEnd];
    $types = 'iss';

    if ($paymentMethod !== '') {
        $where .= " AND i.payment_method = ? ";
        $params[] = $paymentMethod;
        $types .= 's';
    }

    if ($paymentStatus !== '') {
        $where .= " AND i.payment_status = ? ";
        $params[] = $paymentStatus;
        $types .= 's';
    }

    if ($search !== '') {
        $searchParts = [
            "i.invoice_number LIKE ?",
            "o.outlet_name LIKE ?",
            "$cashierNameExpr LIKE ?",
            "$customerNameExpr LIKE ?"
        ];

        foreach (['phone_number', 'phone', 'email', 'full_name', 'customer_name', 'name'] as $column) {
            if (in_array($column, $customerColumns, true)) {
                $safeColumn = str_replace('`', '', $column);
                $searchParts[] = "c.`$safeColumn` LIKE ?";
            }
        }

        $where .= " AND (" . implode(' OR ', $searchParts) . ") ";

        $like = '%' . $search . '%';

        foreach ($searchParts as $_) {
            $params[] = $like;
            $types .= 's';
        }
    }

    $summarySql = "
        SELECT
            COALESCE(SUM(i.total_amount), 0) AS gross_revenue,
            COALESCE(SUM(GREATEST(i.subtotal_amount - i.discount_amount, 0)), 0) AS net_revenue,
            COUNT(i.invoice_id) AS total_invoices,
            COALESCE(SUM(i.paid_amount), 0) AS paid_amount,
            COALESCE(SUM(i.vat_amount), 0) AS total_vat
        FROM sales_invoices i
        INNER JOIN outlets o ON o.id = i.outlet_id
        LEFT JOIN customers c ON c.customer_id = i.customer_id
        LEFT JOIN users u ON u.user_id = i.cashier_user_id
        $where
    ";

    $summaryRow = prepared_one($conn, $summarySql, $types, $params);

    $summary = [
        'gross_revenue' => (float)($summaryRow['gross_revenue'] ?? 0),
        'net_revenue' => (float)($summaryRow['net_revenue'] ?? 0),
        'total_invoices' => (int)($summaryRow['total_invoices'] ?? 0),
        'paid_amount' => (float)($summaryRow['paid_amount'] ?? 0),
        'total_vat' => (float)($summaryRow['total_vat'] ?? 0),
    ];

    $invoiceSql = "
        SELECT
            i.invoice_id,
            i.invoice_number,
            i.subtotal_amount,
            i.discount_amount,
            i.vat_amount,
            i.total_amount,
            i.paid_amount,
            i.due_amount,
            i.payment_method,
            i.payment_status,
            i.invoice_status,
            i.invoice_date,

            o.outlet_name,
            o.city,

            $customerNameExpr AS customer_name,
            $cashierNameExpr AS cashier_name,

            COALESCE(item_data.item_count, 0) AS item_count
        FROM sales_invoices i
        INNER JOIN outlets o ON o.id = i.outlet_id
        LEFT JOIN customers c ON c.customer_id = i.customer_id
        LEFT JOIN users u ON u.user_id = i.cashier_user_id
        LEFT JOIN (
            SELECT
                invoice_id,
                COALESCE(SUM(GREATEST(quantity - return_quantity, 0)), 0) AS item_count
            FROM sales_items
            GROUP BY invoice_id
        ) item_data ON item_data.invoice_id = i.invoice_id
        $where
        ORDER BY i.invoice_date DESC, i.invoice_id DESC
    ";

    $invoiceRows = prepared_rows($conn, $invoiceSql, $types, $params);

    $invoiceIds = array_map(function ($row) {
        return (int)$row['invoice_id'];
    }, $invoiceRows);

    if (!empty($invoiceIds)) {
        $placeholders = implode(',', array_fill(0, count($invoiceIds), '?'));
        $itemTypes = str_repeat('i', count($invoiceIds));

        $itemSql = "
            SELECT
                si.invoice_id,
                p.product_name,
                p.sku_code,
                si.quantity,
                si.unit_price,
                si.line_total
            FROM sales_items si
            INNER JOIN products p ON p.id = si.product_id
            WHERE si.invoice_id IN ($placeholders)
            ORDER BY si.sales_item_id ASC
        ";

        $itemRows = prepared_rows($conn, $itemSql, $itemTypes, $invoiceIds);

        foreach ($itemRows as $item) {
            $invoiceId = (int)$item['invoice_id'];

            if (!isset($invoiceItemsByInvoice[$invoiceId])) {
                $invoiceItemsByInvoice[$invoiceId] = [];
            }

            $invoiceItemsByInvoice[$invoiceId][] = $item;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Export
|--------------------------------------------------------------------------
*/
if (($_GET['export'] ?? '') === 'csv') {
    export_csv($invoiceRows, $summary, $managerOutlet ?? []);
}

if (($_GET['export'] ?? '') === 'pdf') {
    export_pdf($invoiceRows, $summary, $managerOutlet ?? []);
}

$csvUrl = build_url(['export' => 'csv']);
$pdfUrl = build_url(['export' => 'pdf']);
$resetUrl = 'branch-billing-monitor.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Billing Monitor</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/branch-billing-monitor.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content manager-billing-page">
            <div class="manager-billing-head" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h1>Branch Billing Monitor</h1>
                    <p>
                        Billing Reports
                        <span>&gt;</span>
                        <?php echo h($managerOutlet['outlet_name'] ?? 'No Branch Assigned'); ?>
                    </p>
                </div>
                
                <div class="export-actions" style="display: flex; gap: 10px;">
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

            <?php if ($managerOutletId <= 0) { ?>
                <div class="no-branch-card">
                    <i class="bi bi-exclamation-triangle"></i>
                    <h3>No branch assigned to this manager.</h3>
                    <p>Please assign this manager to an outlet from Admin Employee/Outlet Management first.</p>
                </div>
            <?php } else { ?>

                <div class="manager-kpi-grid">
                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <div>
                            <small>Gross Revenue</small>
                            <h3><?php echo format_bdt($summary['gross_revenue']); ?></h3>
                            <p>Total invoice amount</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon green">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div>
                            <small>Net Revenue</small>
                            <h3><?php echo format_bdt($summary['net_revenue']); ?></h3>
                            <p>Subtotal - discount</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon blue">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <div>
                            <small>Total Invoices</small>
                            <h3><?php echo (int)$summary['total_invoices']; ?></h3>
                            <p>Branch transactions</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon paid">
                            <i class="bi bi-credit-card"></i>
                        </div>
                        <div>
                            <small>Paid Amount</small>
                            <h3><?php echo format_bdt($summary['paid_amount']); ?></h3>
                            <p>Successfully collected</p>
                        </div>
                    </div>

                    <div class="manager-kpi-card">
                        <div class="manager-kpi-icon vat">
                            <i class="bi bi-bank"></i>
                        </div>
                        <div>
                            <small>Total VAT</small>
                            <h3><?php echo format_bdt($summary['total_vat']); ?></h3>
                            <p>Tax collected</p>
                        </div>
                    </div>
                </div>



                <div class="billing-table-panel">
                    <form method="GET" action="" id="managerBillingFilterForm" class="billing-filter-row">
                        <div class="billing-search-wrap">
                            <i class="bi bi-search"></i>
                            <input type="text"
                                   name="search"
                                   value="<?php echo h($search); ?>"
                                   placeholder="Search invoice, customer, cashier..."
                                   class="billing-search-input">
                        </div>



                        <select name="payment_method" class="billing-filter-select" onchange="this.form.submit()">
                            <option value="">All Payments</option>
                            <?php foreach ($validMethods as $method) { ?>
                                <option value="<?php echo h($method); ?>" <?php echo $paymentMethod === $method ? 'selected' : ''; ?>>
                                    <?php echo h($method); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <select name="payment_status" class="billing-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <?php foreach ($validStatuses as $status) { ?>
                                <option value="<?php echo h($status); ?>" <?php echo $paymentStatus === $status ? 'selected' : ''; ?>>
                                    <?php echo h($status); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <select name="period" id="managerBillingPeriod" class="billing-filter-select" onchange="handleManagerBillingPeriodChange()">
                            <option value="this_month" <?php echo $period === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="last_month" <?php echo $period === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                            <option value="specific_month" <?php echo $period === 'specific_month' ? 'selected' : ''; ?>>Specific Month</option>
                            <option value="specific_year" <?php echo $period === 'specific_year' ? 'selected' : ''; ?>>Specific Year</option>
                        </select>

                        <input type="month"
                               name="specific_month"
                               id="managerBillingSpecificMonth"
                               value="<?php echo h($specificMonth); ?>"
                               class="billing-filter-select specific-filter"
                               style="<?php echo $period === 'specific_month' ? '' : 'display:none;'; ?>"
                               onchange="this.form.submit()">

                        <input type="number"
                               name="specific_year"
                               id="managerBillingSpecificYear"
                               value="<?php echo h($specificYear); ?>"
                               min="2000"
                               max="2100"
                               class="billing-filter-select specific-filter"
                               style="<?php echo $period === 'specific_year' ? '' : 'display:none;'; ?>"
                               onchange="this.form.submit()">

                        <button type="submit" class="filter-btn">
                            <i class="bi bi-funnel"></i>
                            Filter
                        </button>

                        <a href="<?php echo h($resetUrl); ?>" class="reset-btn">Reset</a>
                    </form>

                    <div class="billing-table-wrap">
                        <table class="manager-billing-table">
                            <thead>
                                <tr>
                                    <th>Invoice ID</th>

                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($invoiceRows)) { ?>
                                    <?php foreach ($invoiceRows as $row) { ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo h($row['invoice_number']); ?></strong>
                                            </td>



                                            <td>
                                                <strong><?php echo h($row['customer_name']); ?></strong>
                                                <small><?php echo (int)$row['item_count']; ?> items</small>
                                            </td>

                                            <td class="amount-cell">
                                                <?php echo format_bdt($row['total_amount']); ?>
                                            </td>

                                            <td>
                                                <span class="payment-method <?php echo h(badge_class($row['payment_method'])); ?>">
                                                    <?php echo h($row['payment_method']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <span class="payment-status <?php echo h(badge_class($row['payment_status'])); ?>">
                                                    <?php echo h($row['payment_status']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php echo h($row['cashier_name']); ?>
                                            </td>

                                            <td>
                                                <?php echo h(date('d M Y, h:i A', strtotime($row['invoice_date']))); ?>
                                            </td>

                                            <td>
                                                <button type="button"
                                                        class="view-invoice-btn"
                                                        data-modal-id="managerInvoiceModal<?php echo (int)$row['invoice_id']; ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="9" class="empty-row">
                                            <i class="bi bi-info-circle"></i>
                                            No invoice found for this branch.
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php foreach ($invoiceRows as $row) {
                    $invoiceId = (int)$row['invoice_id'];
                    $items = $invoiceItemsByInvoice[$invoiceId] ?? [];
                    ?>
                    <div class="invoice-modal-overlay" id="managerInvoiceModal<?php echo $invoiceId; ?>">
                        <div class="invoice-modal">
                            <div class="invoice-modal-header">
                                <div>
                                    <small>Invoice Details</small>
                                    <h3><?php echo h($row['invoice_number']); ?></h3>
                                </div>

                                <button type="button" class="invoice-modal-close">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>

                            <div class="invoice-detail-card">
                                <div>
                                    <small>Branch</small>
                                    <strong><?php echo h($row['outlet_name']); ?></strong>
                                </div>

                                <div>
                                    <small>Date</small>
                                    <strong><?php echo h(date('d M Y, h:i A', strtotime($row['invoice_date']))); ?></strong>
                                </div>

                                <div>
                                    <small>Customer</small>
                                    <strong><?php echo h($row['customer_name']); ?></strong>
                                </div>

                                <div>
                                    <small>Cashier</small>
                                    <strong><?php echo h($row['cashier_name']); ?></strong>
                                </div>
                            </div>

                            <div class="invoice-badge-row">
                                <span class="invoice-badge">
                                    <i class="bi bi-credit-card"></i>
                                    Payment: <?php echo h($row['payment_method']); ?>
                                </span>

                                <span class="invoice-badge <?php echo h(badge_class($row['payment_status'])); ?>">
                                    <i class="bi bi-check-circle"></i>
                                    Status: <?php echo h($row['payment_status']); ?>
                                </span>

                                <span class="invoice-badge <?php echo h(badge_class($row['invoice_status'])); ?>">
                                    <i class="bi bi-receipt"></i>
                                    Invoice: <?php echo h($row['invoice_status']); ?>
                                </span>
                            </div>

                            <div class="invoice-items-wrap">
                                <table class="invoice-items-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Qty</th>
                                            <th>Price</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (!empty($items)) { ?>
                                            <?php foreach ($items as $item) { ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo h($item['product_name']); ?></strong>
                                                        <small>SKU: <?php echo h($item['sku_code']); ?></small>
                                                    </td>
                                                    <td><?php echo h(number_format((float)$item['quantity'], 0)); ?></td>
                                                    <td><?php echo format_bdt($item['unit_price']); ?></td>
                                                    <td><?php echo format_bdt($item['line_total']); ?></td>
                                                </tr>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <tr>
                                                <td colspan="4" class="empty-row">No item details found.</td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="invoice-summary-card">
                                <div class="summary-line">
                                    <span>Subtotal</span>
                                    <strong><?php echo format_bdt($row['subtotal_amount']); ?></strong>
                                </div>

                                <div class="summary-line">
                                    <span>Discount</span>
                                    <strong class="negative">-<?php echo format_bdt($row['discount_amount']); ?></strong>
                                </div>

                                <div class="summary-line">
                                    <span>VAT</span>
                                    <strong><?php echo format_bdt($row['vat_amount']); ?></strong>
                                </div>

                                <div class="summary-line grand">
                                    <span>Grand Total</span>
                                    <strong><?php echo format_bdt($row['total_amount']); ?></strong>
                                </div>

                                <div class="summary-line paid">
                                    <span>Paid Amount</span>
                                    <strong><?php echo format_bdt($row['paid_amount']); ?></strong>
                                </div>

                                <div class="summary-line due">
                                    <span>Due Amount</span>
                                    <strong><?php echo format_bdt($row['due_amount']); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>

            <?php } ?>
        </div>
    </div>
</div>

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/branch-billing-monitor.js?v=1"></script>
</body>
</html>