<?php
$activePage = 'billing';
$pageTitle = 'Billing Reports';
$pageParent = 'Billing Reports';
$pageChild = 'All Branches';

$allowed_roles = ['admin'];
$allowed_role = 'admin';

require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string {
    return '৳' . number_format((float)$amount, 2);
}

// Ensure columns exist (if not already handled by schema migrations)
// We assume they do based on the prompt

// 1. Fetch Outlets for Filter
$outlets = [];
$res = mysqli_query($conn, "SELECT id, outlet_name FROM outlets WHERE status = 'Active' ORDER BY outlet_name ASC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $outlets[] = $row;
    }
}

// 2. Setup Filters
$filterSearch = trim($_GET['search'] ?? '');
$filterBranch = isset($_GET['branch_id']) && $_GET['branch_id'] !== 'all' && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : 'all';
$filterPayment = $_GET['payment_method'] ?? 'all';
$filterStatus = $_GET['payment_status'] ?? 'all';
$filterPeriod = $_GET['period'] ?? 'this_month';
$filterSpecificMonth = $_GET['specific_month'] ?? date('Y-m');
$filterSpecificYear = $_GET['specific_year'] ?? date('Y');

// 3. Build Query Conditions
$where = ["1=1"];
$params = [];
$types = '';

// Branch
if ($filterBranch !== 'all') {
    $where[] = "si.outlet_id = ?";
    $params[] = $filterBranch;
    $types .= 'i';
    
    // Update Page Child Name
    foreach ($outlets as $o) {
        if ($o['id'] == $filterBranch) {
            $pageChild = $o['outlet_name'];
            break;
        }
    }
}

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
    $where[] = "(si.invoice_number LIKE ? OR o.outlet_name LIKE ? OR c.phone_number LIKE ? OR c.full_name LIKE ?)";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ssss';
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

// 4. Calculate KPIs (Excluding Cancelled for Revenue, but keeping them if filter explicitly asks for it)
$kpiWhereClause = $whereClause;
if ($filterStatus === 'all') {
    $kpiWhereClause .= " AND si.invoice_status != 'Cancelled'";
}

$kpiSql = "SELECT 
    COUNT(si.invoice_id) as total_invoices,
    SUM(si.total_amount) as gross_revenue,
    SUM(si.subtotal_amount) as net_revenue,
    SUM(si.paid_amount) as paid_amount,
    SUM(si.vat_amount) as total_vat
    FROM sales_invoices si
    LEFT JOIN outlets o ON o.id = si.outlet_id
    LEFT JOIN customers c ON c.customer_id = si.customer_id
    WHERE $kpiWhereClause";

$stmt = mysqli_prepare($conn, $kpiSql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$kpiRes = mysqli_stmt_get_result($stmt);
$kpi = mysqli_fetch_assoc($kpiRes) ?? [
    'total_invoices' => 0, 'gross_revenue' => 0, 'net_revenue' => 0, 'paid_amount' => 0, 'total_vat' => 0
];
mysqli_stmt_close($stmt);

// 5. Branch-wise Revenue
$branchRevSql = "SELECT 
    o.outlet_name as branch,
    COUNT(si.invoice_id) as invoice_count,
    SUM(si.total_amount) as amount
    FROM sales_invoices si
    JOIN outlets o ON o.id = si.outlet_id
    LEFT JOIN customers c ON c.customer_id = si.customer_id
    WHERE $kpiWhereClause
    GROUP BY si.outlet_id
    ORDER BY amount DESC";

$stmt = mysqli_prepare($conn, $branchRevSql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$branchRes = mysqli_stmt_get_result($stmt);
$branchRevenue = [];
if ($branchRes) {
    while ($r = mysqli_fetch_assoc($branchRes)) {
        $branchRevenue[] = [
            'branch' => $r['branch'],
            'amount' => (float)$r['amount'],
            'count' => (int)$r['invoice_count']
        ];
    }
}
mysqli_stmt_close($stmt);

// 6. Fetch Invoice List
// We will use a subquery to get item counts
$listSql = "SELECT 
    si.invoice_id, si.invoice_number, si.total_amount, si.payment_method, si.payment_status, si.invoice_status, si.invoice_date,
    o.outlet_name, 
    u.full_name as cashier_name,
    c.full_name as customer_name, c.phone_number,
    (SELECT COUNT(sales_item_id) FROM sales_items WHERE invoice_id = si.invoice_id) as item_count
    FROM sales_invoices si
    LEFT JOIN outlets o ON o.id = si.outlet_id
    LEFT JOIN users u ON u.user_id = si.cashier_user_id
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
    $filename = "billing_report_" . date('Y_m_d_His') . ".csv";
    
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");
    
    $output = fopen("php://output", "w");
    // UTF-8 BOM
    fputs($output, "\xEF\xBB\xBF");
    
    fputcsv($output, ['Invoice Number', 'Branch', 'Customer', 'Item Count', 'Amount', 'Payment Method', 'Payment Status', 'Created By', 'Date']);
    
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
            $row['outlet_name'],
            $custName,
            $row['item_count'],
            number_format($amount, 2, '.', ''),
            $row['payment_method'],
            $row['payment_status'],
            $row['cashier_name'],
            date('Y-m-d H:i:s', strtotime($row['invoice_date']))
        ]);
    }
    
    // Totals row
    fputcsv($output, ['TOTAL', '', '', '', number_format($totalAmount, 2, '.', ''), '', '', '', '']);
    
    fclose($output);
    exit;
}

if ($exportType === 'pdf') {
    // We will render a print-friendly HTML page that acts as our PDF exporter
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Smart Inventory - Billing Report</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="../../../css/admin/billing-reports.css?v=8">
        <style>
            body { background: #fff; color: #000; padding: 20px; font-family: Arial, sans-serif; }
            .print-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #20c7e8; padding-bottom: 10px; }
            .print-header h2 { margin: 0; color: #1e293b; font-weight: bold; }
            .print-meta { display: flex; justify-content: space-between; font-size: 14px; color: #64748b; margin-top: 10px; }
            .print-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            .print-table th, .print-table td { border: 1px solid #e2e8f0; padding: 10px; font-size: 13px; }
            .print-table th { background: #f8fafc; color: #334155; text-transform: uppercase; }
            .print-table tr:nth-child(even) { background: #f8fafc; }
            .print-totals { width: 300px; margin-left: auto; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; }
            .print-totals div { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
            .print-totals .grand-total { font-weight: bold; font-size: 18px; border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 8px; color: #20c7e8; }
            
            @media print {
                @page { margin: 1cm; }
                body { padding: 0; }
                .print-table th { -webkit-print-color-adjust: exact; color-adjust: exact; background-color: #f8fafc !important; }
            }
        </style>
    </head>
    <body onload="window.print()">
        <div class="print-header">
            <h2>Smart Inventory - Billing Report</h2>
            <div class="print-meta">
                <span><strong>Generated:</strong> <?php echo date('d M Y, h:i A'); ?></span>
                <span><strong>Period:</strong> <?php echo h($filterPeriod); ?></span>
            </div>
        </div>

        <table class="print-table">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Branch</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th class="text-end">Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Cashier</th>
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
                    <td><?php echo h($row['outlet_name']); ?></td>
                    <td><?php echo h($custName); ?></td>
                    <td class="text-center"><?php echo (int)$row['item_count']; ?></td>
                    <td class="text-end"><?php echo format_bdt($row['total_amount']); ?></td>
                    <td><?php echo h($row['payment_method']); ?></td>
                    <td><?php echo h($row['payment_status']); ?></td>
                    <td><?php echo h($row['cashier_name']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['invoice_date'])); ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>

        <div class="print-totals">
            <div><span>Total Invoices:</span> <strong><?php echo number_format((int)$kpi['total_invoices']); ?></strong></div>
            <div><span>Total Amount:</span> <strong><?php echo format_bdt($kpi['gross_revenue']); ?></strong></div>
            <div><span>Paid Amount:</span> <strong style="color: #16a34a;"><?php echo format_bdt($kpi['paid_amount']); ?></strong></div>
            <div><span>Due Amount:</span> <strong style="color: #dc2626;"><?php echo format_bdt($kpi['due_amount']); ?></strong></div>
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
    if ($method === 'rocket') return 'payment-bkash'; // Reuse bkash styling or add custom later
    return 'payment-cash';
}

function getStatusClass($status) {
    $status = strtolower($status);
    if ($status === 'paid' || $status === 'completed') return 'status-paid';
    if ($status === 'due') return 'status-due';
    if ($status === 'partial') return 'status-partial';
    if ($status === 'cancelled' || $status === 'refunded') return 'status-due'; // Reuse due/red
    return 'status-paid';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/billing-reports.css?v=8">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content billing-page">

            <div class="billing-head">
                <h1>Billing Reports</h1>
                <p>Billing Reports <span>&gt;</span> <?php echo h($pageChild); ?></p>
            </div>

            <!-- KPI Cards -->
            <div class="row row-cols-1 row-cols-md-3 row-cols-xl-5 g-4 billing-kpis">
                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon revenue-icon"><i class="bi bi-currency-dollar"></i></div>
                        <h5>Gross Revenue</h5>
                        <h2><?php echo format_bdt($kpi['gross_revenue']); ?></h2>
                        <p>Total value generated</p>
                    </div>
                </div>
                
                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon" style="background: rgba(16, 185, 129, 0.14); color: #10b981;"><i class="bi bi-wallet-fill"></i></div>
                        <h5>Net Revenue</h5>
                        <h2><?php echo format_bdt($kpi['net_revenue']); ?></h2>
                        <p>Total subtotal amount</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        <h5>Total Invoices</h5>
                        <h2><?php echo number_format((int)$kpi['total_invoices']); ?></h2>
                        <p>Total transactions</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon today-icon"><i class="bi bi-wallet2"></i></div>
                        <h5>Paid Amount</h5>
                        <h2><?php echo format_bdt($kpi['paid_amount']); ?></h2>
                        <p>Successfully collected</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon" style="background: rgba(168, 85, 247, 0.14); color: #a855f7;"><i class="bi bi-bank"></i></div>
                        <h5>Total VAT</h5>
                        <h2><?php echo format_bdt($kpi['total_vat']); ?></h2>
                        <p>Tax collected</p>
                    </div>
                </div>
            </div>

            <!-- Branch-wise Revenue -->
            <div class="billing-panel">
                <div class="billing-panel-header">
                    <h3>Branch-wise Revenue</h3>
                    <div class="export-actions">
                        <?php 
                        $qs = $_SERVER['QUERY_STRING'];
                        $csvUrl = $qs ? "?$qs&export=csv" : "?export=csv";
                        $pdfUrl = $qs ? "?$qs&export=pdf" : "?export=pdf";
                        
                        // Prevent stacking duplicate export params if clicked multiple times
                        $csvUrl = preg_replace('/&export=[a-z]+/', '', $csvUrl) . "&export=csv";
                        $pdfUrl = preg_replace('/&export=[a-z]+/', '', $pdfUrl) . "&export=pdf";
                        $csvUrl = str_replace('?&', '?', $csvUrl);
                        $pdfUrl = str_replace('?&', '?', $pdfUrl);
                        ?>
                        <a href="<?php echo $csvUrl; ?>" class="export-btn csv-btn">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                        </a>
                        <a href="<?php echo $pdfUrl; ?>" target="_blank" class="export-btn pdf-btn">
                            <i class="bi bi-file-earmark-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>

                <div class="branch-revenue-grid">
                    <?php if(empty($branchRevenue)): ?>
                        <div class="text-muted">No branch revenue data found for this period.</div>
                    <?php else: ?>
                        <?php foreach ($branchRevenue as $item) { ?>
                            <div class="branch-revenue-card">
                                <div class="branch-title">
                                    <i class="bi bi-buildings"></i>
                                    <span><?php echo h($item["branch"]); ?> (<?php echo $item["count"]; ?>)</span>
                                </div>
                                <h4><?php echo format_bdt($item["amount"]); ?></h4>
                            </div>
                        <?php } ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Invoice List -->
            <div class="billing-panel">
                <form method="GET" action="" id="filterForm">
                    <div class="billing-toolbar">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" placeholder="Search invoice, phone, branch..." value="<?php echo h($filterSearch); ?>" onkeypress="if(event.key === 'Enter') this.form.submit();">
                        </div>

                        <div class="filter-wrap">
                            <i class="bi bi-shop"></i>
                            <select name="branch_id" class="toolbar-select has-icon" onchange="this.form.submit()">
                                <option value="all">All Branches</option>
                                <?php foreach($outlets as $o): ?>
                                    <option value="<?php echo $o['id']; ?>" <?php echo $filterBranch === (int)$o['id'] ? 'selected' : ''; ?>><?php echo h($o['outlet_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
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
                            <a href="billing-reports.php" class="btn btn-outline-secondary" style="height: 46px; border-radius: 12px; display: inline-flex; align-items: center;">Reset</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table billing-table align-middle mb-0" id="billingTable">
                        <thead>
                            <tr>
                                <th>INVOICE ID</th>
                                <th>BRANCH</th>
                                <th>CUSTOMER</th>
                                <th>AMOUNT</th>
                                <th>PAYMENT</th>
                                <th>STATUS</th>
                                <th>CREATED BY</th>
                                <th>DATE</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($billingRows)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No invoices found matching criteria.</td>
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
                                            <div class="branch-cell">
                                                <i class="bi bi-buildings"></i>
                                                <span><?php echo h($row["outlet_name"]); ?></span>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="customer-cell">
                                                <strong><?php echo h($custName); ?></strong>
                                                <small><?php echo (int)$row["item_count"]; ?> items</small>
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

                                        <td><?php echo h($row["cashier_name"]); ?></td>
                                        <td><?php echo date('d M Y, h:i A', strtotime($row["invoice_date"])); ?></td>

                                        <td>
                                            <button type="button" class="view-btn" onclick="viewInvoice(<?php echo $row['invoice_id']; ?>)">
                                                <i class="bi bi-eye"></i>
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
                <button type="button" class="btn btn-info print-invoice-btn" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function handlePeriodChange() {
    var period = document.getElementById('periodFilter').value;
    document.getElementById('specificMonthWrap').style.display = (period === 'specific_month') ? '' : 'none';
    document.getElementById('specificYearWrap').style.display = (period === 'specific_year') ? '' : 'none';
    
    if (period === 'this_month' || period === 'last_month') {
        document.getElementById('filterForm').submit();
    }
}
</script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/billing-reports.js?v=2"></script>
</body>
</html>
