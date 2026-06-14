<?php
$allowed_role = "manager";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'reports';
$pageTitle = 'Branch Reports';
$pageParent = 'Branch Reports';
$pageChild = 'Gulshan Branch';

$salesRows = [
    [
        "invoice" => "INV-458921",
        "customer" => "01712345678",
        "date" => "2026-05-09",
        "payment" => "Cash",
        "payment_class" => "payment-cash",
        "total" => "৳1,250"
    ],
    [
        "invoice" => "INV-458922",
        "customer" => "01823456789",
        "date" => "2026-05-09",
        "payment" => "bKash",
        "payment_class" => "payment-bkash",
        "total" => "৳875"
    ],
    [
        "invoice" => "INV-458923",
        "customer" => "01934567890",
        "date" => "2026-05-08",
        "payment" => "Card",
        "payment_class" => "payment-card",
        "total" => "৳2,340"
    ],
    [
        "invoice" => "INV-458924",
        "customer" => "01645678901",
        "date" => "2026-05-08",
        "payment" => "Nagad",
        "payment_class" => "payment-nagad",
        "total" => "৳450"
    ]
];

$stockRows = [
    [
        "product" => "Rice 5kg Premium",
        "sku" => "RICE-5KG-001",
        "supplier" => "Rahim Traders",
        "price" => "৳450",
        "stock" => "150",
        "threshold" => "50",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "supplier" => "Bismillah Enterprise",
        "price" => "৳110",
        "stock" => "45",
        "threshold" => "50",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-danger"
    ],
    [
        "product" => "Sunflower Oil 1L",
        "sku" => "OIL-1L-001",
        "supplier" => "Dhaka Fresh Supply",
        "price" => "৳180",
        "stock" => "0",
        "threshold" => "30",
        "status" => "Out Of-Stock",
        "status_class" => "status-outstock",
        "stock_class" => "stock-danger"
    ],
    [
        "product" => "Sugar 1kg",
        "sku" => "SUGAR-1KG-001",
        "supplier" => "M/S Noor Brothers",
        "price" => "৳85",
        "stock" => "200",
        "threshold" => "80",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Reports</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/branch-reports.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content reports-page">

            <div class="report-tabs">
                <button type="button" class="report-tab active" data-panel="salesReportPanel">
                    <i class="bi bi-currency-dollar"></i>
                    Sales Reports
                </button>

                <button type="button" class="report-tab" data-panel="stockReportPanel">
                    <i class="bi bi-box-seam"></i>
                    Stock Reports
                </button>
            </div>

            <div class="report-panel-content active" id="salesReportPanel">

                <div class="kpi-grid sales-kpi-grid">
                    <div class="report-kpi-card">
                        <div class="kpi-icon revenue-icon"><i class="bi bi-currency-dollar"></i></div>
                        <h5>Total Revenue</h5>
                        <h2>৳4,915</h2>
                        <p>Gulshan Branch</p>
                    </div>

                    <div class="report-kpi-card">
                        <div class="kpi-icon weekly-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5>Weekly Revenue</h5>
                        <h2>৳4,915</h2>
                        <p>Last 7 days</p>
                    </div>

                    <div class="report-kpi-card">
                        <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        <h5>Total Invoices</h5>
                        <h2>4</h2>
                        <p>Gulshan Branch</p>
                    </div>
                </div>

                <div class="chart-grid">
                    <div class="manager-panel">
                        <div class="panel-header">
                            <h3>Weekly Sales Trend</h3>
                        </div>
                        <div class="chart-wrap line-chart-wrap">
                            <canvas id="weeklySalesChart"></canvas>
                        </div>
                    </div>

                    <div class="manager-panel">
                        <div class="panel-header">
                            <h3>Payment Methods</h3>
                        </div>
                        <div class="chart-wrap donut-chart-wrap">
                            <canvas id="paymentMethodChart"></canvas>

                            <div class="payment-legend">
                                <div class="legend-item">
                                    <span class="dot cash-dot"></span>
                                    <span>Cash: 1</span>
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
                                    <span>Card: 1</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="manager-panel">
                    <div class="panel-header between">
                        <h3>Branch Invoices</h3>
                        <button type="button" class="export-btn">
                            <i class="bi bi-download"></i>
                            Export
                        </button>
                    </div>

                    <div class="panel-toolbar single-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="invoiceSearch" placeholder="Search by invoice or phone...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table manager-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>INVOICE NUMBER</th>
                                    <th>CUSTOMER</th>
                                    <th>DATE</th>
                                    <th>PAYMENT</th>
                                    <th>TOTAL</th>
                                    <th>ACTION</th>
                                </tr>
                            </thead>
                            <tbody id="salesInvoiceBody">
                                <?php foreach ($salesRows as $row) { ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row["invoice"]); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row["customer"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["date"]); ?></td>
                                        <td>
                                            <span class="tag-badge <?php echo htmlspecialchars($row["payment_class"]); ?>">
                                                <?php echo htmlspecialchars($row["payment"]); ?>
                                            </span>
                                        </td>
                                        <td class="amount-cell"><?php echo htmlspecialchars($row["total"]); ?></td>
                                        <td>
                                            <button type="button" class="icon-btn view-btn">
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

            <div class="report-panel-content" id="stockReportPanel">

                <div class="kpi-grid stock-kpi-grid">
                    <div class="report-kpi-card">
                        <div class="kpi-icon stock-green"><i class="bi bi-box-seam"></i></div>
                        <h5>In Stock</h5>
                        <h2>2</h2>
                        <p>Available</p>
                    </div>

                    <div class="report-kpi-card">
                        <div class="kpi-icon stock-warning"><i class="bi bi-exclamation-triangle"></i></div>
                        <h5>Low Stock</h5>
                        <h2>1</h2>
                        <p>Needs reorder</p>
                    </div>

                    <div class="report-kpi-card">
                        <div class="kpi-icon stock-danger"><i class="bi bi-x-circle"></i></div>
                        <h5>Out of Stock</h5>
                        <h2>1</h2>
                        <p>Urgent action</p>
                    </div>
                </div>

                <div class="manager-panel">
                    <div class="panel-header between">
                        <h3>Branch Products (Gulshan Branch)</h3>
                        <button type="button" class="export-btn">
                            <i class="bi bi-download"></i>
                            Export
                        </button>
                    </div>

                    <div class="panel-toolbar stock-toolbar">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="stockSearch" placeholder="Search by product name or SKU...">
                        </div>

                        <div class="filter-wrap">
                            <select id="stockStatusFilter" class="toolbar-select">
                                <option value="all">All Status</option>
                                <option value="in stock">In Stock</option>
                                <option value="low stock">Low Stock</option>
                                <option value="out of-stock">Out Of-Stock</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table manager-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>PRODUCT NAME</th>
                                    <th>SUPPLIER</th>
                                    <th>PRICE</th>
                                    <th>STOCK</th>
                                    <th>THRESHOLD</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody id="stockReportBody">
                                <?php foreach ($stockRows as $row) { ?>
                                    <tr data-status="<?php echo strtolower(htmlspecialchars($row["status"])); ?>">
                                        <td>
                                            <div class="product-cell">
                                                <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                                <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["supplier"]); ?></td>
                                        <td class="amount-cell"><?php echo htmlspecialchars($row["price"]); ?></td>
                                        <td class="<?php echo htmlspecialchars($row["stock_class"] ?? ''); ?>"><?php echo htmlspecialchars($row["stock"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
                                                <?php echo htmlspecialchars($row["status"]); ?>
                                            </span>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/branch-reports.js"></script>
</body>
</html>
