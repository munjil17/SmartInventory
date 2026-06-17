<?php
$activePage = 'dashboard';
$allowed_roles = ['cashier'];
require_once(__DIR__ . "/../../config.php");
require_once(__DIR__ . "/../../auth/session_check.php");

function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string {
    return '৳' . number_format((float)$amount, 2);
}

$userId = (int)$_SESSION['user_id'];

// 1. Detect Assigned Branch
$outletId = 0;
$outletName = "No branch assigned to this cashier.";

$stmt = mysqli_prepare($conn, "SELECT o.id, o.outlet_name FROM employees e INNER JOIN outlets o ON e.assigned_branch = o.outlet_code WHERE e.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($res)) {
    $outletId = (int)$row['id'];
    $outletName = $row['outlet_name'];
}
mysqli_stmt_close($stmt);

// 2. KPIs (Strictly Cashier Scoped)
// Today Sales & Invoices
$stmt = mysqli_prepare($conn, "SELECT SUM(total_amount) as today_sales, COUNT(invoice_id) as today_invoices FROM sales_invoices WHERE cashier_user_id = ? AND DATE(invoice_date) = CURDATE() AND invoice_status != 'Cancelled'");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$todayKpi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$todaySales = $todayKpi['today_sales'] ?? 0;
$todayInvoices = $todayKpi['today_invoices'] ?? 0;
mysqli_stmt_close($stmt);

// This Month Sales
$stmt = mysqli_prepare($conn, "SELECT SUM(total_amount) as month_sales FROM sales_invoices WHERE cashier_user_id = ? AND DATE_FORMAT(invoice_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') AND invoice_status != 'Cancelled'");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$monthSales = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['month_sales'] ?? 0;
mysqli_stmt_close($stmt);

// This Month Paid Amount
$stmt = mysqli_prepare($conn, "SELECT SUM(paid_amount) as total_paid FROM sales_invoices WHERE cashier_user_id = ? AND DATE_FORMAT(invoice_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') AND invoice_status != 'Cancelled'");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$paidAmount = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total_paid'] ?? 0;
mysqli_stmt_close($stmt);

// Pending Stock Requests
$pendingStock = 0;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as c FROM stock_requests WHERE requested_by = ? AND status = 'Pending'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $pendingStock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'] ?? 0;
    mysqli_stmt_close($stmt);
}

// Pending Return Requests
$pendingReturns = 0;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as c FROM product_return_requests WHERE requested_by = ? AND status = 'Pending'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $pendingReturns = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'] ?? 0;
    mysqli_stmt_close($stmt);
}

// 3. Chart Data (Last 7 Days)
$chartLabels = [];
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $dateStr = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('D', strtotime("-$i days"));
    $chartData[$dateStr] = 0;
}

$stmt = mysqli_prepare($conn, "SELECT DATE(invoice_date) as inv_date, SUM(total_amount) as total FROM sales_invoices WHERE cashier_user_id = ? AND invoice_date >= CURDATE() - INTERVAL 6 DAY AND invoice_status != 'Cancelled' GROUP BY DATE(invoice_date)");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    if (isset($chartData[$row['inv_date']])) {
        $chartData[$row['inv_date']] = (float)$row['total'];
    }
}
mysqli_stmt_close($stmt);
$chartValues = array_values($chartData);

// 4. Low Stock Products
$lowStockCount = 0;
$lowStockList = [];
if ($outletId > 0) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as c FROM outlet_products WHERE outlet_id = ? AND available_stock > 0 AND available_stock <= reorder_threshold");
    mysqli_stmt_bind_param($stmt, "i", $outletId);
    mysqli_stmt_execute($stmt);
    $lowStockCount = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['c'] ?? 0;
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "SELECT p.product_name, p.sku_code, op.available_stock, op.reorder_threshold FROM outlet_products op INNER JOIN products p ON op.product_id = p.id WHERE op.outlet_id = ? AND op.available_stock <= op.reorder_threshold ORDER BY op.available_stock ASC LIMIT 5");
    mysqli_stmt_bind_param($stmt, "i", $outletId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $lowStockList[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// 5. Recent Invoices
$recentInvoices = [];
$stmt = mysqli_prepare($conn, "SELECT invoice_id, invoice_number, total_amount, payment_method, payment_status, invoice_date, c.full_name as customer_name, c.phone_number FROM sales_invoices si LEFT JOIN customers c ON si.customer_id = c.customer_id WHERE si.cashier_user_id = ? ORDER BY si.invoice_date DESC LIMIT 5");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $recentInvoices[] = $row;
}
mysqli_stmt_close($stmt);

// 6. Recent Returns
$recentReturns = [];
$stmt = mysqli_prepare($conn, "SELECT return_code, status, requested_at FROM product_return_requests WHERE requested_by = ? ORDER BY requested_at DESC LIMIT 5");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $recentReturns[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Helpers for badges
function getPaymentClass($method) {
    $method = strtolower($method);
    if ($method === 'cash') return 'payment-cash';
    if ($method === 'bkash' || $method === 'rocket') return 'payment-bkash';
    if ($method === 'card') return 'payment-card';
    if ($method === 'nagad') return 'payment-nagad';
    return 'payment-cash';
}

function getStatusClass($status) {
    $status = strtolower($status);
    if ($status === 'paid' || $status === 'completed' || $status === 'approved') return 'status-paid';
    if ($status === 'due' || $status === 'rejected' || $status === 'cancelled') return 'status-due';
    if ($status === 'partial' || $status === 'pending') return 'status-partial';
    return 'status-paid';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Smart Inventory</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css?v=2">
</head>

<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content">

            <!-- Breadcrumb / Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="section-title text-white mb-1" style="font-size:24px;">Staff Dashboard</h3>
                    <p class="text-muted mb-0" style="font-size:13px;">Dashboard <span style="color:#FF7A3D;margin:0 5px;">&gt;</span> <?php echo h($outletName); ?></p>
                </div>
                <?php if ($outletId > 0): ?>
                <div class="branch-chip" style="background:rgba(255,122,61,0.1); border:1px solid rgba(255,122,61,0.3); color:#FF7A3D; padding:8px 16px; border-radius:12px; font-size:14px; font-weight:600;">
                    <i class="bi bi-shop me-2"></i>My Branch: <?php echo h($outletName); ?>
                </div>
                <?php else: ?>
                <div class="branch-chip" style="background:rgba(244,63,94,0.1); border:1px solid rgba(244,63,94,0.3); color:#f43f5e; padding:8px 16px; border-radius:12px; font-size:14px; font-weight:600;">
                    <i class="bi bi-exclamation-triangle me-2"></i><?php echo h($outletName); ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($outletId === 0): ?>
                <div class="alert alert-danger">
                    You do not have a branch assigned. Please contact the administrator.
                </div>
            <?php else: ?>

            <!-- QUICK ACTIONS -->
            <div class="section-title-wrap">
                <h3 class="section-title text-white mb-3" style="font-size:18px;">Quick Actions</h3>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="billing-invoices.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-cart"></i></div>
                            <h5 class="text-white">Create Bill</h5>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="billing-invoices.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-receipt"></i></div>
                            <h5 class="text-white">Invoices</h5>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="product-search-return.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-search"></i></div>
                            <h5 class="text-white">Product Search</h5>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="stock-check-request.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-box-seam"></i></div>
                            <h5 class="text-white">Stock Check</h5>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="product-search-return.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-arrow-counterclockwise"></i></div>
                            <h5 class="text-white">Return Request</h5>
                        </div>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-xl-2">
                    <a href="report-history.php" class="text-decoration-none">
                        <div class="quick-card">
                            <div class="quick-icon"><i class="bi bi-clock-history"></i></div>
                            <h5 class="text-white">Report History</h5>
                        </div>
                    </a>
                </div>
            </div>

            <!-- KPI CARDS -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon"><i class="bi bi-currency-dollar"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Today's Sales</h5>
                            <h2 class="text-white"><?php echo format_bdt($todaySales); ?></h2>
                            <p>Cash + card transactions</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Today Invoices</h5>
                            <h2 class="text-white"><?php echo number_format($todayInvoices); ?></h2>
                            <p>Generated today</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;"><i class="bi bi-calendar-month"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>This Month Sales</h5>
                            <h2 class="text-white"><?php echo format_bdt($monthSales); ?></h2>
                            <p>Current month total</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon warning"><i class="bi bi-hourglass-split"></i></div>
                        </div>
                        <div class="kpi-info">
                            <h5>Pending Requests</h5>
                            <h2 class="text-white"><?php echo number_format($pendingStock + $pendingReturns); ?></h2>
                            <p>Stock: <?php echo $pendingStock; ?> | Returns: <?php echo $pendingReturns; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CHART + SIDE PANEL -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-xl-8">
                    <div class="chart-card">
                        <div class="card-header-custom mb-3">
                            <h3 class="text-white" style="font-size:18px;">My Last 7 Days Sales</h3>
                        </div>
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="info-card">
                        <div class="card-header-custom mb-3">
                            <h3 class="text-white" style="font-size:18px;">Cashier Alerts</h3>
                        </div>

                        <?php if ($todayInvoices > 0): ?>
                        <div class="performance-box">
                            <div class="performance-icon success">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div>
                                <h4 class="text-white">Billing Running Smoothly</h4>
                                <p>You have generated <?php echo $todayInvoices; ?> invoice(s) today.</p>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="performance-box">
                            <div class="performance-icon" style="background:rgba(255,122,61,0.15); color:#FF7A3D;">
                                <i class="bi bi-info-circle"></i>
                            </div>
                            <div>
                                <h4 class="text-white">Ready for Billing</h4>
                                <p>Start your shift by creating your first bill.</p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($lowStockCount > 0): ?>
                        <div class="performance-box mt-3">
                            <div class="performance-icon danger">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                            <div>
                                <h4 class="text-white">Low Stock Alert</h4>
                                <p><?php echo $lowStockCount; ?> products in your branch are low on stock.</p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($pendingStock > 0 || $pendingReturns > 0): ?>
                        <div class="discount-box mt-3">
                            <h5>Pending Approvals</h5>
                            <p>You have <?php echo $pendingStock; ?> stock requests and <?php echo $pendingReturns; ?> return requests awaiting manager approval.</p>
                        </div>
                        <?php else: ?>
                        <div class="discount-box mt-3">
                            <h5>Reminder</h5>
                            <p>Always verify return request information before submission and check stock levels.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- RECENT INVOICES & LOW STOCK -->
            <div class="row g-4">
                <div class="col-12 col-xl-7">
                    <div class="info-card" style="min-height: auto;">
                        <div class="card-header-custom d-flex justify-content-between align-items-center mb-3">
                            <h3 class="text-white mb-0" style="font-size:18px;">Recent Invoices</h3>
                            <a href="report-history.php" class="text-decoration-none" style="color:#FF7A3D; font-size:13px; font-weight:600;">View All</a>
                        </div>

                        <?php if(empty($recentInvoices)): ?>
                            <p class="text-muted text-center py-4">No recent invoices found.</p>
                        <?php else: ?>
                            <?php foreach ($recentInvoices as $inv): 
                                $custName = $inv['customer_name'] ?: 'Walk-in Customer';
                                if ($custName === 'Walk-in Customer' && $inv['phone_number']) {
                                    $custName = $inv['phone_number'];
                                }
                            ?>
                            <div class="invoice-item">
                                <div>
                                    <h5 class="text-white">#<?php echo h($inv['invoice_number']); ?></h5>
                                    <p><?php echo h($custName); ?> • <?php echo h($inv['payment_method']); ?></p>
                                </div>
                                <div class="invoice-right text-end">
                                    <strong style="color:#FF7A3D;"><?php echo format_bdt($inv['total_amount']); ?></strong>
                                    <span class="tag-badge <?php echo getStatusClass($inv['payment_status']); ?>"><?php echo h($inv['payment_status']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="info-card" style="min-height: auto;">
                        <div class="card-header-custom d-flex justify-content-between align-items-center mb-3">
                            <h3 class="text-white mb-0" style="font-size:18px;">Low Stock Preview</h3>
                            <a href="stock-check-request.php" class="text-decoration-none" style="color:#FF7A3D; font-size:13px; font-weight:600;">Check Stock</a>
                        </div>

                        <?php if(empty($lowStockList)): ?>
                            <p class="text-muted text-center py-4">All stock levels look good!</p>
                        <?php else: ?>
                            <?php foreach ($lowStockList as $ls): 
                                $statusLbl = $ls['available_stock'] <= 0 ? 'Out of Stock' : 'Low Stock';
                                $badgeCls = $ls['available_stock'] <= 0 ? 'danger-badge' : 'warning-badge';
                            ?>
                            <div class="stock-item">
                                <div>
                                    <h5 class="text-white"><?php echo h($ls['product_name']); ?></h5>
                                    <p>SKU: <?php echo h($ls['sku_code']); ?></p>
                                </div>
                                <div class="text-end">
                                    <strong class="d-block mb-1 text-white" style="font-size:13px;"><?php echo (float)$ls['available_stock']; ?> / <?php echo (float)$ls['reorder_threshold']; ?></strong>
                                    <span class="stock-badge <?php echo $badgeCls; ?>"><?php echo $statusLbl; ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Inject dynamic data for Chart.js
    const chartLabels = <?php echo json_encode($chartLabels); ?>;
    const chartData = <?php echo json_encode($chartValues); ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/dashboard.js?v=2"></script>

</body>
</html>
