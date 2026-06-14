<?php
$activePage = 'stock';
$pageTitle = 'Stock Management';
$pageParent = 'Stock Management';
$pageChild = 'Branch Stock';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$rows = [
    ["name"=>"Rice 5kg Premium","sku"=>"RICE-5KG-001","supplier"=>"Rahim Traders","branch"=>"gulshan branch","qty"=>"150","threshold"=>"50","price"=>"৳450","status"=>"In Stock","badge"=>"instock-badge"],
    ["name"=>"Atta 2kg","sku"=>"ATTA-2KG-001","supplier"=>"Bismillah Enterprise","branch"=>"gulshan branch","qty"=>"45","threshold"=>"50","price"=>"৳110","status"=>"Low Stock","badge"=>"lowstock-badge","qty_class"=>"qty-danger"],
    ["name"=>"Sugar 1kg","sku"=>"SUGAR-1KG-001","supplier"=>"M/S Noor Brothers","branch"=>"agrabad branch","qty"=>"200","threshold"=>"80","price"=>"৳85","status"=>"In Stock","badge"=>"instock-badge"],
    ["name"=>"Tea Leaves 500g","sku"=>"TEA-500G-001","supplier"=>"Rahim Traders","branch"=>"gulshan branch","qty"=>"120","threshold"=>"60","price"=>"৳220","status"=>"In Stock","badge"=>"instock-badge"],
    ["name"=>"Sunflower Oil 1L","sku"=>"OIL-1L-001","supplier"=>"Dhaka Fresh Supply","branch"=>"jamuna future park","qty"=>"0","threshold"=>"30","price"=>"৳180","status"=>"Out of Stock","badge"=>"outstock-badge","qty_class"=>"qty-danger"],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Stock</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-management.css?v=3">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content stock-page">

            <div class="stock-tabs">
                <a href="stock-management.php" class="stock-tab"><i class="bi bi-grid"></i> Overview</a>
                <a href="branch-stock.php" class="stock-tab active"><i class="bi bi-buildings"></i> Branch Stock</a>
                <a href="transfers.php" class="stock-tab"><i class="bi bi-arrow-left-right"></i> Transfers</a>
                <a href="transfer-history.php" class="stock-tab"><i class="bi bi-arrow-counterclockwise"></i> Transfer History</a>
            </div>

            <div class="stock-panel" style="padding:18px;">
                <div class="select-wrap" style="max-width:380px;">
                    <i class="bi bi-buildings"></i>
                    <select class="toolbar-select has-icon" id="branchSelector">
                        <option value="all">Select Branch:</option>
                        <option value="gulshan branch">Gulshan Branch</option>
                        <option value="jamuna future park">Jamuna Future Park</option>
                        <option value="agrabad branch">Agrabad Branch</option>
                    </select>
                </div>
            </div>

            <div class="stock-panel">
                <div class="stock-panel-header">
                    <h3 class="stock-panel-title">Gulshan Branch - Stock Details</h3>
                </div>

                <div class="stock-toolbar with-status">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="branchStockSearch" placeholder="Search products...">
                    </div>

                    <div class="select-wrap">
                        <select class="toolbar-select" id="branchStockStatusFilter">
                            <option value="all">All Status</option>
                            <option value="in stock">In Stock</option>
                            <option value="low stock">Low Stock</option>
                            <option value="out of stock">Out of Stock</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>SUPPLIER</th>
                                <th>QUANTITY</th>
                                <th>THRESHOLD</th>
                                <th>PRICE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="branchStockTableBody">
                            <?php foreach ($rows as $row) { ?>
                                <tr
                                    data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                    data-branch="<?php echo strtolower(htmlspecialchars($row['branch'])); ?>"
                                >
                                    <td>
                                        <div class="name-cell">
                                            <h6><?php echo htmlspecialchars($row["name"]); ?></h6>
                                            <p><?php echo htmlspecialchars($row["sku"]); ?></p>
                                        </div>
                                    </td>

                                    <td>
                                        <i class="bi bi-truck meta-icon"></i><?php echo htmlspecialchars($row["supplier"]); ?>
                                    </td>

                                    <td class="<?php echo htmlspecialchars($row["qty_class"] ?? ""); ?>">
                                        <?php echo htmlspecialchars($row["qty"]); ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["price"]); ?></td>

                                    <td>
                                        <span class="stock-badge <?php echo htmlspecialchars($row["badge"]); ?>">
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

<script src="../../../js/admin/stock-common.js"></script>
<script src="../../../js/admin/sidebar.js"></script>
</body>
</html>
