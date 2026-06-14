<?php
$allowed_roles = ['cashier'];
require_once '../../auth/session_check.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
</head>

<body>

<div class="dashboard-layout">

    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content">

            <!-- QUICK ACTIONS -->
            <div class="section-title-wrap">
                <h3 class="section-title">Quick Actions</h3>
            </div>

            <div class="row g-4 mb-4">

                <div class="col-12 col-sm-6 col-lg-4 col-xl-2-4">
                    <div class="quick-card">
                        <div class="quick-icon">
                            <i class="bi bi-cart"></i>
                        </div>
                        <h5>Create Bill</h5>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-2-4">
                    <div class="quick-card">
                        <div class="quick-icon">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <h5>Invoices</h5>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-2-4">
                    <div class="quick-card">
                        <div class="quick-icon">
                            <i class="bi bi-search"></i>
                        </div>
                        <h5>Product Search</h5>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-2-4">
                    <div class="quick-card">
                        <div class="quick-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <h5>Stock Check</h5>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-2-4">
                    <div class="quick-card">
                        <div class="quick-icon">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </div>
                        <h5>Return Request</h5>
                    </div>
                </div>

            </div>

            <!-- KPI CARDS -->
            <div class="row g-4 mb-4">

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Today's Sales</h5>
                            <h2>৳18,420</h2>
                            <p>Cash + card transactions</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-receipt-cutoff"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Total Invoices</h5>
                            <h2>42</h2>
                            <p>Generated today</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Customers Served</h5>
                            <h2>31</h2>
                            <p>Branch walk-ins</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon warning">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Pending Requests</h5>
                            <h2>7</h2>
                            <p>Stock and return requests</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- CHART + SIDE PANEL -->
            <div class="row g-4 mb-4">

                <div class="col-12 col-xl-8">
                    <div class="chart-card">
                        <div class="card-header-custom">
                            <h3>Weekly Sales Overview</h3>
                        </div>
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="info-card">
                        <div class="card-header-custom">
                            <h3>Cashier Notes</h3>
                        </div>

                        <div class="performance-box">
                            <div class="performance-icon success">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div>
                                <h4>Billing Running Smoothly</h4>
                                <p>All billing counters are active right now.</p>
                            </div>
                        </div>

                        <div class="performance-box">
                            <div class="performance-icon danger">
                                <i class="bi bi-exclamation-circle"></i>
                            </div>
                            <div>
                                <h4>Low Stock Alert</h4>
                                <p>Some fast-moving products need stock verification.</p>
                            </div>
                        </div>

                        <div class="discount-box">
                            <h5>Reminder</h5>
                            <p>Always verify return request information before submission.</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RECENT INVOICES -->
            <div class="row g-4">

                <div class="col-12">
                    <div class="info-card">
                        <div class="card-header-custom">
                            <h3>Recent Invoices</h3>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-201</h5>
                                <p>Nasim Hossain</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳4,150</strong>
                                <span class="paid-badge">Paid</span>
                            </div>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-202</h5>
                                <p>Rashida Begum</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳2,890</strong>
                                <span class="paid-badge">Paid</span>
                            </div>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-203</h5>
                                <p>Jamil Uddin</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳6,215</strong>
                                <span class="pending-badge">Pending</span>
                            </div>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-204</h5>
                                <p>Arifa Khanam</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳3,780</strong>
                                <span class="paid-badge">Paid</span>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/dashboard.js"></script>

</body>
</html>
