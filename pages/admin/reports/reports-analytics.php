<?php
$activePage = 'analytics';
$pageTitle = 'Reports & Analytics';
$pageParent = 'Reports & Analytics';
$pageChild = 'Sales Reports';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$invoiceRows = [
    [
        "invoice" => "INV-458921",
        "customer" => "01712345678",
        "branch" => "Gulshan Branch",
        "date" => "2026-05-09",
        "payment" => "Cash",
        "payment_class" => "payment-cash",
        "total" => "৳1,250"
    ],
    [
        "invoice" => "INV-458922",
        "customer" => "01823456789",
        "branch" => "Gulshan Branch",
        "date" => "2026-05-09",
        "payment" => "Bkash",
        "payment_class" => "payment-bkash",
        "total" => "৳875"
    ],
    [
        "invoice" => "INV-458923",
        "customer" => "01934567890",
        "branch" => "Jamuna Future Park",
        "date" => "2026-05-08",
        "payment" => "Card",
        "payment_class" => "payment-card",
        "total" => "৳2,340"
    ],
    [
        "invoice" => "INV-458924",
        "customer" => "01645678901",
        "branch" => "Agrabad Branch",
        "date" => "2026-05-08",
        "payment" => "Nagad",
        "payment_class" => "payment-nagad",
        "total" => "৳450"
    ],
    [
        "invoice" => "INV-458925",
        "customer" => "01756789012",
        "branch" => "Gulshan Branch",
        "date" => "2026-05-07",
        "payment" => "Cash",
        "payment_class" => "payment-cash",
        "total" => "৳1,580"
    ],
    [
        "invoice" => "INV-458926",
        "customer" => "01867890123",
        "branch" => "Zindabazar Outlet",
        "date" => "2026-05-07",
        "payment" => "Card",
        "payment_class" => "payment-card",
        "total" => "৳3,200"
    ]
];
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
    <link rel="stylesheet" href="../../../css/admin/reports-analytics.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content reports-page">

            <div class="reports-head">
                <h1>Reports &amp; Analytics</h1>
                <p>Reports &amp; Analytics <span>&gt;</span> Sales Reports</p>
            </div>

           <div class="report-tabs">
    <a href="reports-analytics.php" class="report-tab active">
        <i class="bi bi-currency-dollar"></i>
        <span>Sales Reports</span>
    </a>

    <a href="stock-reports.php" class="report-tab">
        <i class="bi bi-box-seam"></i>
        <span>Stock Reports</span>
    </a>
</div>

            <div class="kpi-grid">
                <div class="report-kpi-card">
                    <div class="kpi-icon revenue-icon"><i class="bi bi-currency-dollar"></i></div>
                    <h5>Total Revenue</h5>
                    <h2>৳9,695</h2>
                    <p>All time</p>
                </div>

                <div class="report-kpi-card">
                    <div class="kpi-icon trend-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <h5>Weekly Revenue</h5>
                    <h2>৳9,695</h2>
                    <p>Last 7 days</p>
                </div>

                <div class="report-kpi-card">
                    <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                    <h5>Total Invoices</h5>
                    <h2>6</h2>
                    <p>All branches</p>
                </div>
            </div>

            <div class="chart-grid">
                <div class="report-panel">
                    <div class="report-panel-header">
                        <h3>Weekly Sales Trend</h3>
                    </div>

                    <div class="chart-wrap line-chart-wrap">
                        <canvas id="weeklySalesChart"></canvas>
                    </div>
                </div>

                <div class="report-panel">
                    <div class="report-panel-header">
                        <h3>Payment Methods</h3>
                    </div>

                    <div class="chart-wrap donut-chart-wrap">
                        <canvas id="paymentMethodChart"></canvas>

                        <div class="payment-legend">
                            <div class="legend-item">
                                <span class="dot cash-dot"></span>
                                <span>Cash: 2</span>
                            </div>
                            <div class="legend-item">
                                <span class="dot bkash-dot"></span>
                                <span>bKash: 1</span>
                            </div>
                            <div class="legend-item">
                                <span class="dot nagad-dot"></span>
                                <span>Nagad: 1</span>
                            </div>
                            <div class="legend-item">
                                <span class="dot card-dot"></span>
                                <span>Card: 2</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="report-panel">
                <div class="report-panel-header">
                    <h3>All Invoices</h3>

                    <button type="button" class="export-btn">
                        <i class="bi bi-download"></i>
                        Export
                    </button>
                </div>

                <div class="report-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="invoiceSearch" placeholder="Search by invoice or phone...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="branchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <option value="Gulshan Branch">Gulshan Branch</option>
                            <option value="Jamuna Future Park">Jamuna Future Park</option>
                            <option value="Agrabad Branch">Agrabad Branch</option>
                            <option value="Zindabazar Outlet">Zindabazar Outlet</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reports-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>INVOICE NUMBER</th>
                                <th>CUSTOMER</th>
                                <th>BRANCH</th>
                                <th>DATE</th>
                                <th>PAYMENT</th>
                                <th>TOTAL</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody id="invoiceTableBody">
                            <?php foreach ($invoiceRows as $row) { ?>
                                <tr data-branch="<?php echo htmlspecialchars($row['branch']); ?>">
                                    <td class="invoice-id"><?php echo htmlspecialchars($row["invoice"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["customer"]); ?></td>

                                    <td>
                                        <div class="branch-cell">
                                            <i class="bi bi-buildings"></i>
                                            <span><?php echo htmlspecialchars($row["branch"]); ?></span>
                                        </div>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["date"]); ?></td>

                                    <td>
                                        <span class="tag-badge <?php echo htmlspecialchars($row["payment_class"]); ?>">
                                            <?php echo htmlspecialchars($row["payment"]); ?>
                                        </span>
                                    </td>

                                    <td class="amount-cell"><?php echo htmlspecialchars($row["total"]); ?></td>

                                    <td>
                                        <button type="button" class="view-btn">
                                            <i class="bi bi-eye"></i>
                                        </button>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/reports-analytics.js"></script>
</body>
</html>
