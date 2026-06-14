<?php
$activePage = 'profit-loss';
$pageTitle = 'Profit & Loss';
$pageParent = 'Sales Management';
$pageChild = 'Profit & Loss';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/sales-management.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content sales-page">

            <div class="sales-page-head">
                <h1>Profit &amp; Loss</h1>
                <p>Sales Management <span>&gt;</span> Profit &amp; Loss</p>
            </div>

            <div class="overall-profit-card">
                <div class="overall-profit-left">
                    <span class="overall-label">TOTAL OVERALL PROFIT</span>
                    <div class="overall-profit-value-row">
                        <h2 id="overallProfitValue">৳16,22,000</h2>
                        <span class="overall-profit-badge">
                            <i class="bi bi-graph-up-arrow"></i>
                            Profit
                        </span>
                    </div>
                    <p>All branches combined</p>
                </div>

                <div class="overall-profit-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>

            <div class="branch-select-section">
                <label for="branchSelector">SELECT BRANCH</label>
                <div class="branch-select-wrap">
                    <select id="branchSelector" class="financial-select">
                        <option value="Dhaka">Dhaka</option>
                        <option value="Chattogram">Chattogram</option>
                        <option value="Rajshahi">Rajshahi</option>
                        <option value="Sylhet">Sylhet</option>
                        <option value="Mymensingh">Mymensingh</option>
                        <option value="Barishal">Barishal</option>
                        <option value="Khulna">Khulna</option>
                        <option value="Rangpur">Rangpur</option>
                    </select>
                    <i class="bi bi-chevron-down"></i>
                </div>
            </div>

            <div class="financial-summary-panel">
                <div class="financial-summary-header">
                    <i class="bi bi-buildings"></i>
                    <h3><span id="summaryBranchName">Dhaka</span> - Financial Summary</h3>
                </div>

                <div class="financial-grid">
                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon revenue-icon-card">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                            <div>
                                <small>NET REVENUE</small>
                                <h4 id="netRevenueValue">৳8,50,000</h4>
                            </div>
                        </div>
                        <p>Total sales revenue</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon salary-icon-card">
                                <i class="bi bi-people"></i>
                            </div>
                            <div>
                                <small>EMPLOYEE SALARY</small>
                                <h4 id="employeeSalaryValue">৳1,80,000</h4>
                            </div>
                        </div>
                        <p>Total staff salaries</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon cost-icon-card">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                            <div>
                                <small>OTHER COST</small>
                                <h4 id="otherCostValue">৳1,20,000</h4>
                            </div>
                        </div>
                        <p>Other branch expenses</p>
                    </div>

                    <div class="financial-card profit-highlight-card">
                        <div class="financial-card-top">
                            <div class="financial-icon profit-icon-card">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>
                            <div>
                                <small>PROFIT</small>
                                <h4 id="profitValue">৳5,50,000</h4>
                            </div>
                        </div>
                        <p id="profitText">Net Revenue - (Employee Salary + Other Cost)</p>
                    </div>
                </div>

                <div class="calculation-box">
                    <h5>Calculation:</h5>
                    <p id="calculationText">৳8,50,000 - (৳1,80,000 + ৳1,20,000) = ৳5,50,000 (Profit)</p>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/sales-management.js"></script>
</body>
</html>
