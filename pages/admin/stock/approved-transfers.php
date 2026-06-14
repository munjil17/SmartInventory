<?php
$activePage = 'stock';
$pageTitle = 'Stock Management';
$pageParent = 'Stock Management';
$pageChild = 'Transfers';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$rows = [
    ["id"=>"TR-002","date"=>"2026-05-08","product"=>"Sugar 1kg","sku"=>"SUGAR-1KG-001","from"=>"Agrabad Branch","to"=>"Gulshan Branch","qty"=>"100","qty_class"=>"qty-info","type"=>"Normal","type_class"=>"type-normal","status"=>"Approved","badge"=>"approved-badge"],
    ["id"=>"TR-004","date"=>"2026-05-09","product"=>"Dal Moong 1kg","sku"=>"DAL-1KG-001","from"=>"Jamuna Future Park","to"=>"Gulshan Branch","qty"=>"30","qty_class"=>"qty-info","type"=>"Emergency","type_class"=>"type-emergency","status"=>"Approved","badge"=>"approved-badge"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approved Transfers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-management.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>
    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>
        <div class="dashboard-content stock-page">

            <div class="stock-tabs">
                <a href="stock-management.php" class="stock-tab"><i class="bi bi-grid"></i> Overview</a>
                <a href="branch-stock.php" class="stock-tab"><i class="bi bi-buildings"></i> Branch Stock</a>
                <a href="transfers.php" class="stock-tab active"><i class="bi bi-arrow-left-right"></i> Transfers</a>
                <a href="transfer-history.php" class="stock-tab"><i class="bi bi-arrow-counterclockwise"></i> Transfer History</a>
            </div>

            <div class="alert-strip">
                <i class="bi bi-exclamation-circle"></i>
                <div>
                    <h6>1 Pending Transfer Request</h6>
                    <p>Review and approve/reject branch transfer requests to manage stock distribution</p>
                </div>
            </div>

            <div class="transfer-mini-kpi">
                <div class="transfer-card"><div class="label"><i class="bi bi-clock-history text-warning"></i> Pending</div><div class="value">1</div></div>
                <div class="transfer-card"><div class="label"><i class="bi bi-check-circle text-success"></i> Approved</div><div class="value">2</div></div>
                <div class="transfer-card"><div class="label"><i class="bi bi-x-circle text-danger"></i> Rejected</div><div class="value">1</div></div>
                <div class="transfer-card"><div class="label"><i class="bi bi-exclamation-circle text-danger"></i> Emergency</div><div class="value">1</div></div>
            </div>

            <div class="sub-tabs">
                <a href="transfers.php" class="sub-tab"><i class="bi bi-clock-history"></i> Pending (1)</a>
                <a href="approved-transfers.php" class="sub-tab active approved"><i class="bi bi-check-circle"></i> Approved (2)</a>
                <a href="rejected-transfers.php" class="sub-tab"><i class="bi bi-x-circle"></i> Rejected (1)</a>
                <a href="transfer-history.php" class="sub-tab"><i class="bi bi-arrow-left-right"></i> All Transfers (2)</a>
            </div>

            <div class="stock-panel">
                <div class="stock-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" placeholder="Search by product, SKU, or branch...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>TRANSFER ID</th>
                                <th>PRODUCT</th>
                                <th>FROM BRANCH</th>
                                <th>TO BRANCH</th>
                                <th>QUANTITY</th>
                                <th>TYPE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><div class="name-cell"><h6><?php echo $row["id"]; ?></h6><p><?php echo $row["date"]; ?></p></div></td>
                                    <td><div class="name-cell"><h6><?php echo $row["product"]; ?></h6><p><?php echo $row["sku"]; ?></p></div></td>
                                    <td><i class="bi bi-buildings meta-icon"></i><?php echo $row["from"]; ?></td>
                                    <td><i class="bi bi-buildings meta-icon"></i><?php echo $row["to"]; ?></td>
                                    <td class="<?php echo $row["qty_class"]; ?>"><?php echo $row["qty"]; ?></td>
                                    <td><span class="<?php echo $row["type_class"]; ?>"><?php echo $row["type"]; ?></span></td>
                                    <td><span class="stock-badge <?php echo $row["badge"]; ?>"><?php echo $row["status"]; ?></span></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="../../../js/admin/sidebar.js"></script>
</body>
</html>
