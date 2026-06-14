<?php
$activePage = 'sales-tracking-comparison';
$pageTitle = 'Sales Tracking & Comparison';
$pageParent = 'Sales Management';
$pageChild = 'Sales Tracking & Comparison';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$topRevenueBranches = [
    ["rank" => 1, "branch" => "Dhaka", "amount" => "৳8,50,000", "top" => true],
    ["rank" => 2, "branch" => "Chattogram", "amount" => "৳7,20,000"],
    ["rank" => 3, "branch" => "Rajshahi", "amount" => "৳4,20,000"],
    ["rank" => 4, "branch" => "Mymensingh", "amount" => "৳3,90,000"],
    ["rank" => 5, "branch" => "Sylhet", "amount" => "৳3,80,000"]
];

$bestProfitableBranches = [
    ["rank" => 1, "branch" => "Dhaka", "amount" => "৳5,50,000"],
    ["rank" => 2, "branch" => "Chattogram", "amount" => "৳4,75,000"],
    ["rank" => 3, "branch" => "Mymensingh", "amount" => "৳1,87,000"],
    ["rank" => 4, "branch" => "Sylhet", "amount" => "৳1,75,000", "highlight" => true],
    ["rank" => 5, "branch" => "Rajshahi", "amount" => "৳1,70,000"],
    ["rank" => 6, "branch" => "Barishal", "amount" => "৳1,15,000"]
];

$lossMakingBranches = [
    ["rank" => 1, "branch" => "Khulna", "amount" => "৳30,000"],
    ["rank" => 2, "branch" => "Rangpur", "amount" => "৳20,000"]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Tracking & Comparison</title>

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
                <h1>Sales Tracking &amp; Comparison</h1>
                <p>Sales Management <span>&gt;</span> Sales Tracking &amp; Comparison</p>
            </div>

            <div class="comparison-panel revenue-panel">
                <div class="comparison-header revenue-header">
                    <div class="comparison-icon revenue-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <h3>Top Revenue Generating Branches</h3>
                        <p>Sorted by highest net revenue</p>
                    </div>
                </div>

                <div class="comparison-body">
                    <?php foreach ($topRevenueBranches as $item) { ?>
                        <div class="branch-rank-card <?php echo !empty($item['top']) ? 'top-rank-card' : ''; ?>">
                            <div class="branch-rank-left">
                                <span class="rank-circle <?php echo !empty($item['top']) ? 'rank-one' : ''; ?>">
                                    <?php echo $item['rank']; ?>
                                </span>
                                <div class="branch-name-wrap">
                                    <i class="bi bi-buildings"></i>
                                    <span><?php echo htmlspecialchars($item['branch']); ?></span>
                                </div>
                            </div>
                            <div class="branch-amount revenue-text">
                                <small>NET REVENUE</small>
                                <strong><?php echo htmlspecialchars($item['amount']); ?></strong>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="comparison-grid">
                <div class="comparison-panel profit-panel">
                    <div class="comparison-header profit-header">
                        <div class="comparison-icon profit-icon">
                            <i class="bi bi-award"></i>
                        </div>
                        <div>
                            <h3>Best Profitable Branches</h3>
                            <p>Highest profit earners</p>
                        </div>
                    </div>

                    <div class="comparison-body">
                        <?php foreach ($bestProfitableBranches as $item) { ?>
                            <div class="branch-rank-card profit-card <?php echo !empty($item['highlight']) ? 'profit-highlight' : ''; ?>">
                                <div class="branch-rank-left">
                                    <span class="rank-circle profit-rank"><?php echo $item['rank']; ?></span>
                                    <div class="branch-name-wrap">
                                        <i class="bi bi-buildings"></i>
                                        <span><?php echo htmlspecialchars($item['branch']); ?></span>
                                    </div>
                                </div>
                                <div class="branch-amount profit-text">
                                    <small>PROFIT</small>
                                    <strong><?php echo htmlspecialchars($item['amount']); ?></strong>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="comparison-panel loss-panel">
                    <div class="comparison-header loss-header">
                        <div class="comparison-icon loss-icon">
                            <i class="bi bi-graph-down-arrow"></i>
                        </div>
                        <div>
                            <h3>Most Loss-Making Branches</h3>
                            <p>Requires attention</p>
                        </div>
                    </div>

                    <div class="comparison-body">
                        <?php foreach ($lossMakingBranches as $item) { ?>
                            <div class="branch-rank-card loss-card">
                                <div class="branch-rank-left">
                                    <span class="rank-circle loss-rank"><?php echo $item['rank']; ?></span>
                                    <div class="branch-name-wrap">
                                        <i class="bi bi-buildings"></i>
                                        <span><?php echo htmlspecialchars($item['branch']); ?></span>
                                    </div>
                                </div>
                                <div class="branch-amount loss-text">
                                    <small>LOSS</small>
                                    <strong><?php echo htmlspecialchars($item['amount']); ?></strong>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/sales-management.js"></script>
</body>
</html>
