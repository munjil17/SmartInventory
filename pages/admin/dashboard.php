<?php
$activePage = 'dashboard';
$pageTitle = 'Admin Dashboard';
$pageParent = 'Dashboard';
$pageChild = 'Overview';

$allowed_roles = ['admin'];
require_once '../../auth/session_check.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <!-- BOOTSTRAP -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- BOOTSTRAP ICON -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../css/admin/dashboard.css?v=2">
</head>

<body>

<div class="dashboard-layout">

    <?php include("../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">

        <?php include("../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content">

            <!-- KPI ROW -->
            <div class="row g-4">

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-shop"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Total Outlets</h5>
                            <h2>10</h2>
                            <p>Across Bangladesh</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>

                        <div class="kpi-info">
                            <h5>Total Products</h5>
                            <h2>2,547</h2>
                            <p>Across all outlets</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                            <span class="badge-success">+12.5%</span>
                        </div>

                        <div class="kpi-info">
                            <h5>Weekly Revenue</h5>
                            <h2>৳4,82,900</h2>
                            <p>Compared to last week</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                            <span class="badge-success">+8.3%</span>
                        </div>

                        <div class="kpi-info">
                            <h5>Monthly Revenue</h5>
                            <h2>৳19,64,500</h2>
                            <p>Current month earnings</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-4">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-bar-chart-line"></i>
                            </div>
                            <span class="badge-success">+15.7%</span>
                        </div>

                        <div class="kpi-info">
                            <h5>Yearly Revenue</h5>
                            <h2>৳2.1 Crore</h2>
                            <p>Annual performance</p>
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
                            <h2>23</h2>
                            <p>Requires attention</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- SECOND ROW -->
            <div class="row g-4 mt-1">

                <div class="col-12 col-xl-8">
                    <div class="chart-card">
                        <div class="card-header-custom">
                            <h3>Weekly Sales Report</h3>
                        </div>
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="info-card">
                        <div class="card-header-custom">
                            <h3>Store Performance</h3>
                        </div>

                        <div class="performance-box">
                            <div class="performance-icon success">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                            <div>
                                <h4>High Performing Outlet</h4>
                                <p>Gulshan Branch achieved the highest weekly sales.</p>
                            </div>
                        </div>

                        <div class="performance-box">
                            <div class="performance-icon danger">
                                <i class="bi bi-exclamation-circle"></i>
                            </div>
                            <div>
                                <h4>Attention Needed</h4>
                                <p>Jamuna Branch has multiple low stock alerts.</p>
                            </div>
                        </div>

                        <div class="discount-box">
                            <h5>Top Discount Campaign</h5>
                            <p>Electronics campaign boosted weekly sales by 18%.</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- THIRD ROW -->
            <div class="row g-4 mt-1">

                <div class="col-12 col-xl-6">
                    <div class="info-card">
                        <div class="card-header-custom">
                            <h3>Low Stock Alerts</h3>
                        </div>

                        <div class="stock-item">
                            <div>
                                <h5>Fresh Milk 1L</h5>
                                <p>Outlet: Dhanmondi</p>
                            </div>
                            <span class="stock-badge warning-badge">Only 8 left</span>
                        </div>

                        <div class="stock-item">
                            <div>
                                <h5>Olive Oil 500ml</h5>
                                <p>Outlet: Gulshan</p>
                            </div>
                            <span class="stock-badge danger-badge">Only 3 left</span>
                        </div>

                        <div class="stock-item">
                            <div>
                                <h5>Rice Cooker</h5>
                                <p>Outlet: Uttara</p>
                            </div>
                            <span class="stock-badge warning-badge">Only 6 left</span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="info-card">
                        <div class="card-header-custom">
                            <h3>Recent Invoices</h3>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-10521</h5>
                                <p>Customer: Mehedi Hasan</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳8,450</strong>
                                <span class="paid-badge">Paid</span>
                            </div>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-10522</h5>
                                <p>Customer: Nusrat Jahan</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳3,280</strong>
                                <span class="pending-badge">Pending</span>
                            </div>
                        </div>

                        <div class="invoice-item">
                            <div>
                                <h5>INV-10523</h5>
                                <p>Customer: Rakib Ahmed</p>
                            </div>
                            <div class="invoice-right">
                                <strong>৳12,990</strong>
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
<script src="../../js/admin/sidebar.js"></script>

<script>
const salesChart = document.getElementById("salesChart");

if (salesChart) {
    new Chart(salesChart, {
        type: "line",
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
            datasets: [{
                data: [4200, 5800, 4600, 7200, 6400, 9000, 7100],
                borderColor: "#16E0FF",
                backgroundColor: "rgba(22,224,255,.08)",
                tension: 0.45,
                fill: false,
                pointBackgroundColor: "#16E0FF",
                pointBorderColor: "#16E0FF",
                pointRadius: 4,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: "#8FA2C8"
                    },
                    grid: {
                        color: "rgba(255,255,255,.05)"
                    }
                },
                y: {
                    ticks: {
                        color: "#8FA2C8"
                    },
                    grid: {
                        color: "rgba(255,255,255,.05)"
                    }
                }
            }
        }
    });
}
</script>

</body>
</html>
