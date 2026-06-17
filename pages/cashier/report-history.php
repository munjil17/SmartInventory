<?php
$activePage = 'report-history';
$pageTitle = 'Report History';
$pageParent = 'Report History';
$pageChild = 'My Invoices';

$allowed_roles = ['cashier'];
$allowed_role = 'cashier';

require_once(__DIR__ . "/../../config.php");
include(__DIR__ . "/../../auth/session_check.php");

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string {
    return '৳' . number_format((float)$amount, 2);
}

$cashierUserId = (int)$_SESSION['user_id'];
$branchName = $_SESSION['branch_name'] ?? 'My Branch';

// 1. Setup Filters
$filterSearch = trim($_GET['search'] ?? '');
$filterPayment = $_GET['payment_method'] ?? 'all';
$filterStatus = $_GET['payment_status'] ?? 'all';
$filterPeriod = $_GET['period'] ?? 'this_month';
$filterSpecificMonth = $_GET['specific_month'] ?? date('Y-m');
$filterSpecificYear = $_GET['specific_year'] ?? date('Y');

// 2. Build Query Conditions
$where = ["si.cashier_user_id = ?"];
$params = [$cashierUserId];
$types = 'i';

// Payment Method
if ($filterPayment !== 'all' && $filterPayment !== '') {
    $where[] = "si.payment_method = ?";
    $params[] = $filterPayment;
    $types .= 's';
}

// Payment Status
if ($filterStatus !== 'all' && $filterStatus !== '') {
    $where[] = "si.payment_status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

// Search
if ($filterSearch !== '') {
    $searchTerm = "%{$filterSearch}%";
    $where[] = "(si.invoice_number LIKE ? OR c.phone_number LIKE ? OR c.full_name LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

// Period
if ($filterPeriod === 'this_month') {
    $where[] = "DATE_FORMAT(si.invoice_date, '%Y-%m') = ?";
    $params[] = date('Y-m');
    $types .= 's';
} elseif ($filterPeriod === 'last_month') {
    $where[] = "DATE_FORMAT(si.invoice_date, '%Y-%m') = ?";
    $params[] = date('Y-m', strtotime('-1 month'));
    $types .= 's';
} elseif ($filterPeriod === 'specific_month' && $filterSpecificMonth !== '') {
    $where[] = "DATE_FORMAT(si.invoice_date, '%Y-%m') = ?";
    $params[] = $filterSpecificMonth;
    $types .= 's';
} elseif ($filterPeriod === 'specific_year' && $filterSpecificYear !== '') {
    $where[] = "DATE_FORMAT(si.invoice_date, '%Y') = ?";
    $params[] = $filterSpecificYear;
    $types .= 's';
}

$whereClause = implode(" AND ", $where);

$kpiWhereClause = $whereClause;
if ($filterStatus === 'all') {
    $kpiWhereClause .= " AND si.invoice_status != 'Cancelled'";
}

// 3. Calculate KPIs
$kpiSql = "SELECT 
    COUNT(si.invoice_id) as total_invoices,
    SUM(si.total_amount) as gross_revenue,
    SUM(si.paid_amount) as paid_amount,
    SUM(si.vat_amount) as total_vat,
    SUM(si.discount_amount) as total_discount
    FROM sales_invoices si
    LEFT JOIN customers c ON c.customer_id = si.customer_id
    WHERE $kpiWhereClause";

$stmt = mysqli_prepare($conn, $kpiSql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$kpiRes = mysqli_stmt_get_result($stmt);
$kpi = mysqli_fetch_assoc($kpiRes) ?? [
    'total_invoices' => 0, 'gross_revenue' => 0, 'paid_amount' => 0, 'total_vat' => 0, 'total_discount' => 0
];
mysqli_stmt_close($stmt);

// Today Sales
$todaySql = "SELECT SUM(total_amount) as today_sales FROM sales_invoices si 
             WHERE si.cashier_user_id = ? 
             AND DATE(si.invoice_date) = CURDATE()
             AND si.invoice_status != 'Cancelled'";
$stmtToday = mysqli_prepare($conn, $todaySql);
mysqli_stmt_bind_param($stmtToday, "i", $cashierUserId);
mysqli_stmt_execute($stmtToday);
$todayRes = mysqli_stmt_get_result($stmtToday);
$todaySales = mysqli_fetch_assoc($todayRes)['today_sales'] ?? 0;
mysqli_stmt_close($stmtToday);

// This Month Sales
$thisMonthSql = "SELECT SUM(total_amount) as month_sales FROM sales_invoices si 
                 WHERE si.cashier_user_id = ? 
                 AND DATE_FORMAT(si.invoice_date, '%Y-%m') = ?
                 AND si.invoice_status != 'Cancelled'";
$thisMonth = date('Y-m');
$stmtMonth = mysqli_prepare($conn, $thisMonthSql);
mysqli_stmt_bind_param($stmtMonth, "is", $cashierUserId, $thisMonth);
mysqli_stmt_execute($stmtMonth);
$monthRes = mysqli_stmt_get_result($stmtMonth);
$monthSales = mysqli_fetch_assoc($monthRes)['month_sales'] ?? 0;
mysqli_stmt_close($stmtMonth);

// 4. Fetch Invoice List
$listSql = "SELECT 
    si.invoice_id, si.invoice_number, si.total_amount, si.payment_method, si.payment_status, si.invoice_status, si.invoice_date,
    c.full_name as customer_name, c.phone_number
    FROM sales_invoices si
    LEFT JOIN customers c ON c.customer_id = si.customer_id
    WHERE $whereClause
    ORDER BY si.invoice_date DESC, si.invoice_id DESC";

$stmt = mysqli_prepare($conn, $listSql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$listRes = mysqli_stmt_get_result($stmt);
$billingRows = [];
if ($listRes) {
    while ($r = mysqli_fetch_assoc($listRes)) {
        $billingRows[] = $r;
    }
}
mysqli_stmt_close($stmt);

// -------------------------------------------------------------
// EXPORT LOGIC (CSV / PDF)
// -------------------------------------------------------------
$exportType = $_GET['export'] ?? '';

if ($exportType === 'csv') {
    ob_end_clean();
    $filename = "my_report_history_" . date('Y_m_d_His') . ".csv";
    
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");
    
    $output = fopen("php://output", "w");
    fputs($output, "\xEF\xBB\xBF"); // UTF-8 BOM
    
    fputcsv($output, ['Invoice Number', 'Customer', 'Amount', 'Payment Method', 'Payment Status', 'Date']);
    
    $totalAmount = 0;
    foreach ($billingRows as $row) {
        $custName = $row['customer_name'] ?: 'Walk-in Customer';
        if ($custName === 'Walk-in Customer' && $row['phone_number']) {
            $custName = $row['phone_number'];
        }
        $amount = (float)$row['total_amount'];
        $totalAmount += $amount;
        
        fputcsv($output, [
            $row['invoice_number'],
            $custName,
            number_format($amount, 2, '.', ''),
            $row['payment_method'],
            $row['payment_status'],
            date('Y-m-d H:i:s', strtotime($row['invoice_date']))
        ]);
    }
    
    fputcsv($output, ['TOTAL', '', number_format($totalAmount, 2, '.', ''), '', '', '']);
    
    fclose($output);
    exit;
}

if ($exportType === 'pdf') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Smart Inventory - My Report History</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="../../css/cashier/report-history.css?v=2">
        <style>
            body { background: #fff; color: #000; padding: 20px; font-family: Arial, sans-serif; }
            .print-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #FF7A3D; padding-bottom: 10px; }
            .print-header h2 { margin: 0; color: #1e293b; font-weight: bold; }
            .print-meta { display: flex; justify-content: space-between; font-size: 14px; color: #64748b; margin-top: 10px; }
            .print-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            .print-table th, .print-table td { border: 1px solid #e2e8f0; padding: 10px; font-size: 13px; }
            .print-table th { background: #f8fafc !important; color: #334155 !important; text-transform: uppercase; -webkit-print-color-adjust: exact; color-adjust: exact; }
            .print-table tr:nth-child(even) { background: #f8fafc !important; -webkit-print-color-adjust: exact; color-adjust: exact; }
            .print-totals { width: 300px; margin-left: auto; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; }
            .print-totals div { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
            .print-totals .grand-total { font-weight: bold; font-size: 18px; border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 8px; color: #FF7A3D; }
            @media print {
                @page { margin: 1cm; }
                body { padding: 0; }
            }
        </style>
    </head>
    <body onload="window.print()">
        <div class="print-header">
            <h2>Smart Inventory - My Report History</h2>
            <div class="print-meta">
                <span><strong>Generated:</strong> <?php echo date('d M Y, h:i A'); ?></span>
                <span><strong>Period:</strong> <?php echo h($filterPeriod); ?></span>
            </div>
        </div>

        <table class="print-table">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Customer</th>
                    <th class="text-end">Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($billingRows as $row) { 
                    $custName = $row['customer_name'] ?: 'Walk-in Customer';
                    if ($custName === 'Walk-in Customer' && $row['phone_number']) {
                        $custName = $row['phone_number'];
                    }
                ?>
                <tr>
                    <td><?php echo h($row['invoice_number']); ?></td>
                    <td><?php echo h($custName); ?></td>
                    <td class="text-end"><?php echo format_bdt($row['total_amount']); ?></td>
                    <td><?php echo h($row['payment_method']); ?></td>
                    <td><?php echo h($row['payment_status']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['invoice_date'])); ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="print-totals">
            <div><span>Total Invoices:</span> <strong><?php echo number_format((int)$kpi['total_invoices']); ?></strong></div>
            <div><span>Total Amount:</span> <strong><?php echo format_bdt($kpi['gross_revenue']); ?></strong></div>
            <div><span>Paid Amount:</span> <strong style="color: #16a34a;"><?php echo format_bdt($kpi['paid_amount']); ?></strong></div>
            <div><span>Total VAT:</span> <strong><?php echo format_bdt($kpi['total_vat']); ?></strong></div>
            <div><span>Total Discount:</span> <strong><?php echo format_bdt($kpi['total_discount']); ?></strong></div>
            <div class="grand-total"><span>Grand Total:</span> <span><?php echo format_bdt($kpi['gross_revenue']); ?></span></div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Helpers for badges
function getPaymentClass($method) {
    $method = strtolower($method);
    if ($method === 'cash') return 'payment-cash';
    if ($method === 'bkash') return 'payment-bkash';
    if ($method === 'card') return 'payment-card';
    if ($method === 'nagad') return 'payment-nagad';
    if ($method === 'rocket') return 'payment-bkash';
    return 'payment-cash';
}

function getStatusClass($status) {
    $status = strtolower($status);
    if ($status === 'paid' || $status === 'completed') return 'status-paid';
    if ($status === 'due') return 'status-due';
    if ($status === 'partial') return 'status-partial';
    if ($status === 'cancelled' || $status === 'refunded') return 'status-due';
    return 'status-paid';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/report-history.css?v=2">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content report-history-page">

            <div class="report-history-head">
                <h1>Report History</h1>
                <p>Report History <span>&gt;</span> My Invoices</p>
            </div>

            <!-- KPI Cards -->
            <div class="row row-cols-1 row-cols-md-3 row-cols-xl-6 g-4 report-history-kpis">
                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon revenue-icon"><i class="bi bi-calendar-day"></i></div>
                        <h5>Today Sales</h5>
                        <h2><?php echo format_bdt($todaySales); ?></h2>
                        <p>Total value today</p>
                    </div>
                </div>
                
                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon" style="background: rgba(16, 185, 129, 0.14); color: #10b981;"><i class="bi bi-calendar-month"></i></div>
                        <h5>This Month Sales</h5>
                        <h2><?php echo format_bdt($monthSales); ?></h2>
                        <p>Current month total</p>
                    </div>
                </div>

                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        <h5>Total Invoices</h5>
                        <h2><?php echo number_format((int)$kpi['total_invoices']); ?></h2>
                        <p>In selected period</p>
                    </div>
                </div>

                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon today-icon"><i class="bi bi-wallet2"></i></div>
                        <h5>Paid Amount</h5>
                        <h2><?php echo format_bdt($kpi['paid_amount']); ?></h2>
                        <p>Collected</p>
                    </div>
                </div>

                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon" style="background: rgba(168, 85, 247, 0.14); color: #a855f7;"><i class="bi bi-bank"></i></div>
                        <h5>Total VAT</h5>
                        <h2><?php echo format_bdt($kpi['total_vat']); ?></h2>
                        <p>Tax collected</p>
                    </div>
                </div>

                <div class="col">
                    <div class="report-history-kpi-card">
                        <div class="kpi-icon" style="background: rgba(244, 63, 94, 0.14); color: #f43f5e;"><i class="bi bi-tags"></i></div>
                        <h5>Total Discount</h5>
                        <h2><?php echo format_bdt($kpi['total_discount']); ?></h2>
                        <p>Discount given</p>
                    </div>
                </div>
            </div>

            <!-- Invoice List -->
            <div class="report-history-panel">
                <form method="GET" action="" id="filterForm">
                    <div class="report-history-toolbar">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" placeholder="Search invoice, phone, name..." value="<?php echo h($filterSearch); ?>" onkeypress="if(event.key === 'Enter') this.form.submit();">
                        </div>

                        <div class="filter-wrap readonly-chip" title="You are viewing invoices for this branch only">
                            <i class="bi bi-shop"></i>
                            <span style="font-weight: 700; color: #cbd8ff; padding: 0 10px;"><?php echo h($branchName); ?></span>
                        </div>

                        <div class="filter-wrap">
                            <select name="payment_method" class="toolbar-select" onchange="this.form.submit()">
                                <option value="all">All Payments</option>
                                <option value="Cash" <?php echo $filterPayment === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="Bkash" <?php echo $filterPayment === 'Bkash' ? 'selected' : ''; ?>>Bkash</option>
                                <option value="Nagad" <?php echo $filterPayment === 'Nagad' ? 'selected' : ''; ?>>Nagad</option>
                                <option value="Rocket" <?php echo $filterPayment === 'Rocket' ? 'selected' : ''; ?>>Rocket</option>
                                <option value="Card" <?php echo $filterPayment === 'Card' ? 'selected' : ''; ?>>Card</option>
                            </select>
                        </div>

                        <div class="filter-wrap">
                            <select name="payment_status" class="toolbar-select" onchange="this.form.submit()">
                                <option value="all">All Status</option>
                                <option value="Paid" <?php echo $filterStatus === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="Partial" <?php echo $filterStatus === 'Partial' ? 'selected' : ''; ?>>Partial</option>
                                <option value="Due" <?php echo $filterStatus === 'Due' ? 'selected' : ''; ?>>Due</option>
                                <option value="Cancelled" <?php echo $filterStatus === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="Refunded" <?php echo $filterStatus === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>

                        <div class="filter-wrap">
                            <select name="period" id="periodFilter" class="toolbar-select" onchange="handlePeriodChange()">
                                <option value="this_month" <?php echo $filterPeriod === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="last_month" <?php echo $filterPeriod === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                                <option value="specific_month" <?php echo $filterPeriod === 'specific_month' ? 'selected' : ''; ?>>Specific Month</option>
                                <option value="specific_year" <?php echo $filterPeriod === 'specific_year' ? 'selected' : ''; ?>>Specific Year</option>
                            </select>
                        </div>
                        
                        <div class="filter-wrap" id="specificMonthWrap" style="<?php echo $filterPeriod === 'specific_month' ? '' : 'display:none;'; ?>">
                            <input type="month" name="specific_month" class="toolbar-select" value="<?php echo h($filterSpecificMonth); ?>" onchange="this.form.submit()">
                        </div>

                        <div class="filter-wrap" id="specificYearWrap" style="<?php echo $filterPeriod === 'specific_year' ? '' : 'display:none;'; ?>">
                            <input type="number" name="specific_year" class="toolbar-select" value="<?php echo h($filterSpecificYear); ?>" placeholder="YYYY" onchange="this.form.submit()">
                        </div>
                        
                        <div>
                            <a href="report-history.php" class="btn btn-outline-secondary reset-btn">Reset</a>
                        </div>
                        
                        <div class="export-actions ms-auto">
                            <?php 
                            $qs = $_SERVER['QUERY_STRING'];
                            $csvUrl = $qs ? "?$qs&export=csv" : "?export=csv";
                            $pdfUrl = $qs ? "?$qs&export=pdf" : "?export=pdf";
                            
                            $csvUrl = preg_replace('/&export=[a-z]+/', '', $csvUrl) . "&export=csv";
                            $pdfUrl = preg_replace('/&export=[a-z]+/', '', $pdfUrl) . "&export=pdf";
                            $csvUrl = str_replace('?&', '?', $csvUrl);
                            $pdfUrl = str_replace('?&', '?', $pdfUrl);
                            ?>
                            <a href="<?php echo $csvUrl; ?>" class="export-btn csv-btn">
                                <i class="bi bi-file-earmark-spreadsheet"></i> CSV
                            </a>
                            <a href="<?php echo $pdfUrl; ?>" target="_blank" class="export-btn pdf-btn">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table report-history-table align-middle mb-0" id="reportHistoryTable">
                        <thead>
                            <tr>
                                <th>INVOICE ID</th>
                                <th>CUSTOMER</th>
                                <th>AMOUNT</th>
                                <th>PAYMENT</th>
                                <th>STATUS</th>
                                <th>DATE</th>
                                <th class="text-center">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($billingRows)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No invoices found matching criteria.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($billingRows as $row) { 
                                    $custName = $row['customer_name'] ?: 'Walk-in Customer';
                                    if ($custName === 'Walk-in Customer' && $row['phone_number']) {
                                        $custName = $row['phone_number'];
                                    }
                                ?>
                                    <tr>
                                        <td class="invoice-id"><?php echo h($row["invoice_number"]); ?></td>

                                        <td>
                                            <div class="customer-cell">
                                                <strong><?php echo h($custName); ?></strong>
                                            </div>
                                        </td>

                                        <td class="amount-cell"><?php echo format_bdt($row["total_amount"]); ?></td>

                                        <td>
                                            <span class="tag-badge <?php echo getPaymentClass($row["payment_method"]); ?>">
                                                <?php echo h($row["payment_method"]); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="tag-badge <?php echo getStatusClass($row["payment_status"]); ?>">
                                                <?php echo h($row["payment_status"]); ?>
                                            </span>
                                            <?php if($row['invoice_status'] !== 'Completed'): ?>
                                                <div style="font-size:10px; margin-top:4px; color:#f87171;"><?php echo h($row['invoice_status']); ?></div>
                                            <?php endif; ?>
                                        </td>

                                        <td><?php echo date('d M Y, h:i A', strtotime($row["invoice_date"])); ?></td>

                                        <td class="text-center">
                                            <button type="button" class="view-btn" onclick="viewInvoice(<?php echo $row['invoice_id']; ?>)">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Invoice Details Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content custom-dark-modal">
            <div class="modal-header">
                <h5 class="modal-title">Invoice Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="invoiceModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-info" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/report-history.js?v=2"></script>
</body>
</html>
