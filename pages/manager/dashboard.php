
<?php
$allowed_roles = ['manager'];
require_once '../../auth/session_check.php';
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Manager Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
</head>

<body>

    <div class="dashboard-layout">

        <?php include("../../includes/manager/sidebar.php"); ?>

        <div class="dashboard-main">

            <?php include("../../includes/manager/topbar.php"); ?>

            <div class="dashboard-content">

                <div class="row g-4">

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                            </div>

                            <div class="kpi-info">
                                <h5>Total Products</h5>
                                <h2>847</h2>
                                <p>Gulshan branch</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon">
                                    <i class="bi bi-currency-dollar"></i>
                                </div>
                                <span class="badge-success">+10.2%</span>
                            </div>

                            <div class="kpi-info">
                                <h5>Weekly Revenue</h5>
                                <h2>৳3,28,500</h2>
                                <p>Current week performance</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon">
                                    <i class="bi bi-graph-up-arrow"></i>
                                </div>
                                <span class="badge-success">+7.5%</span>
                            </div>

                            <div class="kpi-info">
                                <h5>Monthly Revenue</h5>
                                <h2>৳12,83,000</h2>
                                <p>Compared to last month</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon">
                                    <i class="bi bi-bar-chart-line"></i>
                                </div>
                                <span class="badge-success">+12.8%</span>
                            </div>

                            <div class="kpi-info">
                                <h5>Yearly Revenue</h5>
                                <h2>৳1.4 Crore</h2>
                                <p>Branch yearly growth</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon">
                                    <i class="bi bi-receipt"></i>
                                </div>
                            </div>

                            <div class="kpi-info">
                                <h5>Recent Invoices</h5>
                                <h2>89</h2>
                                <p>This week</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="kpi-card">
                            <div class="kpi-top">
                                <div class="kpi-icon warning">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                            </div>

                            <div class="kpi-info">
                                <h5>Low Stock</h5>
                                <h2>12</h2>
                                <p>Requires attention</p>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="row g-4 mt-1">

                    <div class="col-12 col-xl-7">
                        <div class="chart-card">
                            <div class="card-header-custom">
                                <h3>Weekly Sales</h3>
                            </div>
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>

                    <div class="col-12 col-xl-5">
                        <div class="info-card operational-card">

                            <div class="card-header-custom">
                                <h3>Operational Highlights</h3>
                            </div>

                            <div class="highlight-box">
                                <div class="highlight-top">
                                    <h5>Pending Reorders</h5>
                                    <strong>7</strong>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill blue-fill" style="width: 72%;"></div>
                                </div>
                            </div>

                            <div class="highlight-box">
                                <div class="highlight-top">
                                    <h5>Pending Returns</h5>
                                    <strong>3</strong>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-fill purple-fill" style="width: 32%;"></div>
                                </div>
                            </div>

                            <div class="warning-note">
                                <div class="warning-left">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <div>
                                        <h5>Low Stock Warning</h5>
                                        <p>12 items need restocking</p>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

                <div class="row g-4 mt-1">

                    <div class="col-12 col-lg-4">
                        <div class="info-card">

                            <div class="card-header-custom">
                                <h3>Product Performance</h3>
                            </div>

                            <div class="performance-box success-box">
                                <div class="performance-icon success">
                                    <i class="bi bi-arrow-up-right"></i>
                                </div>
                                <div>
                                    <h4>Top Seller</h4>
                                    <p>Bluetooth Speaker - 128 sold</p>
                                </div>
                            </div>

                            <div class="performance-box danger-box">
                                <div class="performance-icon danger">
                                    <i class="bi bi-arrow-down-right"></i>
                                </div>
                                <div>
                                    <h4>Lower Seller</h4>
                                    <p>Screen Protector - 8 sold</p>
                                </div>
                            </div>

                            <div class="discount-box">
                                <h5>Discount Products</h5>
                                <p>12 products on sale this week</p>
                            </div>

                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="info-card">

                            <div class="card-header-custom">
                                <h3>Stock Alerts</h3>
                            </div>

                            <div class="stock-item">
                                <div>
                                    <h5>Gaming Mouse</h5>
                                    <p>8 units</p>
                                </div>
                                <span class="stock-badge warning-badge">Low Stock</span>
                            </div>

                            <div class="stock-item">
                                <div>
                                    <h5>Monitor Stand</h5>
                                    <p>0 units</p>
                                </div>
                                <span class="stock-badge danger-badge">Out of Stock</span>
                            </div>

                            <div class="stock-item">
                                <div>
                                    <h5>Desk Lamp</h5>
                                    <p>5 units</p>
                                </div>
                                <span class="stock-badge warning-badge">Low Stock</span>
                            </div>

                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="info-card">

                            <div class="card-header-custom">
                                <h3>Recent Invoices</h3>
                            </div>

                            <div class="invoice-item">
                                <div>
                                    <h5>INV-101</h5>
                                    <p>Sumaiya Akter</p>
                                </div>
                                <div class="invoice-right">
                                    <strong>৳12,450</strong>
                                    <span class="paid-badge">Paid</span>
                                </div>
                            </div>

                            <div class="invoice-item">
                                <div>
                                    <h5>INV-102</h5>
                                    <p>Kamal Hossain</p>
                                </div>
                                <div class="invoice-right">
                                    <strong>৳8,230</strong>
                                    <span class="pending-badge">Pending</span>
                                </div>
                            </div>

                            <div class="invoice-item">
                                <div>
                                    <h5>INV-103</h5>
                                    <p>Nusrat Jahan</p>
                                </div>
                                <div class="invoice-right">
                                    <strong>৳23,900</strong>
                                    <span class="paid-badge">Paid</span>
                                </div>
                            </div>

                            <div class="invoice-item">
                                <div>
                                    <h5>INV-104</h5>
                                    <p>Rahim Ahmed</p>
                                </div>
                                <div class="invoice-right">
                                    <strong>৳6,320</strong>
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
    <script src="../../js/manager/sidebar.js"></script>
    <script src="../../js/manager/dashboard.js"></script>

</body>
</html>
