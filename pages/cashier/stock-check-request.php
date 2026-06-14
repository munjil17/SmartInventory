<?php
$allowed_role = "cashier";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'stock-check';
$pageTitle = 'Stock Check';
$pageParent = 'Stock Check';
$pageChild = 'Overview';

$overviewRows = [
    ["product"=>"Rice 5kg Premium","sku"=>"RICE-5KG-001","branch"=>"Gulshan Branch","supplier"=>"Rahim Traders","quantity"=>"150","threshold"=>"50","price"=>"৳450"],
    ["product"=>"Atta 2kg","sku"=>"ATTA-2KG-001","branch"=>"Gulshan Branch","supplier"=>"Bismillah Enterprise","quantity"=>"45","threshold"=>"50","price"=>"৳110","qty_class"=>"qty-danger"],
    ["product"=>"Sunflower Oil 1L","sku"=>"OIL-1L-001","branch"=>"Jamuna Future Park","supplier"=>"Dhaka Fresh Supply","quantity"=>"0","threshold"=>"30","price"=>"৳180","qty_class"=>"qty-danger"],
    ["product"=>"Sugar 1kg","sku"=>"SUGAR-1KG-001","branch"=>"Gulshan Branch","supplier"=>"M/S Noor Brothers","quantity"=>"200","threshold"=>"80","price"=>"৳85"],
    ["product"=>"Dal Moong 1kg","sku"=>"DAL-1KG-001","branch"=>"Agrabad Branch","supplier"=>"Chattogram Wholesale Centre","quantity"=>"35","threshold"=>"40","price"=>"৳150","qty_class"=>"qty-danger"],
    ["product"=>"Tea Leaves 500g","sku"=>"TEA-500G-001","branch"=>"Gulshan Branch","supplier"=>"Rahim Traders","quantity"=>"120","threshold"=>"60","price"=>"৳220"],
    ["product"=>"Salt 1kg","sku"=>"SALT-1KG-001","branch"=>"Jamuna Future Park","supplier"=>"Bismillah Enterprise","quantity"=>"25","threshold"=>"50","price"=>"৳35","qty_class"=>"qty-danger"],
    ["product"=>"Mustard Oil 1L","sku"=>"MOIL-1L-001","branch"=>"Zindabazar Outlet","supplier"=>"Dhaka Fresh Supply","quantity"=>"180","threshold"=>"70","price"=>"৳220"],
    ["product"=>"Rice 5kg Premium","sku"=>"RICE-5KG-001","branch"=>"Jamuna Future Park","supplier"=>"Rahim Traders","quantity"=>"200","threshold"=>"50","price"=>"৳450"],
    ["product"=>"Rice 5kg Premium","sku"=>"RICE-5KG-001","branch"=>"Agrabad Branch","supplier"=>"Rahim Traders","quantity"=>"120","threshold"=>"50","price"=>"৳450"]
];

$branchRows = [
    ["product"=>"Rice 5kg Premium","sku"=>"RICE-5KG-001","supplier"=>"Rahim Traders","quantity"=>"150","threshold"=>"50","price"=>"৳450","status"=>"In Stock","status_class"=>"status-instock"],
    ["product"=>"Atta 2kg","sku"=>"ATTA-2KG-001","supplier"=>"Bismillah Enterprise","quantity"=>"45","threshold"=>"50","price"=>"৳110","status"=>"Low Stock","status_class"=>"status-lowstock","qty_class"=>"qty-danger"],
    ["product"=>"Sugar 1kg","sku"=>"SUGAR-1KG-001","supplier"=>"M/S Noor Brothers","quantity"=>"200","threshold"=>"80","price"=>"৳85","status"=>"In Stock","status_class"=>"status-instock"],
    ["product"=>"Tea Leaves 500g","sku"=>"TEA-500G-001","supplier"=>"Rahim Traders","quantity"=>"120","threshold"=>"60","price"=>"৳220","status"=>"In Stock","status_class"=>"status-instock"]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Check</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/stock-check-request.css?v=2">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content stock-check-page">

            <div class="stock-tabs">
                <button type="button" class="stock-tab active" data-panel="overviewPanel">
                    <i class="bi bi-grid"></i>
                    Overview
                </button>

                <button type="button" class="stock-tab" data-panel="branchPanel">
                    <i class="bi bi-file-earmark-text"></i>
                    Branch Stock
                </button>
            </div>

            <div class="stock-content-panel active" id="overviewPanel">
                <div class="content-panel">
                    <div class="panel-header">
                        <h3>All Branches Stock Overview</h3>
                    </div>

                    <div class="panel-toolbar one-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="overviewSearch" placeholder="Search products...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>PRODUCT</th>
                                    <th>BRANCH</th>
                                    <th>SUPPLIER</th>
                                    <th>QUANTITY</th>
                                    <th>THRESHOLD</th>
                                    <th>PRICE</th>
                                </tr>
                            </thead>
                            <tbody id="overviewTableBody">
                                <?php foreach ($overviewRows as $row) { ?>
                                    <tr>
                                        <td>
                                            <div class="product-cell">
                                                <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                                <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="inline-cell">
                                                <i class="bi bi-buildings"></i>
                                                <span><?php echo htmlspecialchars($row["branch"]); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="inline-cell">
                                                <i class="bi bi-truck"></i>
                                                <span><?php echo htmlspecialchars($row["supplier"]); ?></span>
                                            </div>
                                        </td>
                                        <td class="<?php echo htmlspecialchars($row["qty_class"] ?? ''); ?>">
                                            <?php echo htmlspecialchars($row["quantity"]); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                        <td class="amount-cell"><?php echo htmlspecialchars($row["price"]); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="stock-content-panel" id="branchPanel">
                <div class="kpi-grid">
                    <div class="stock-kpi-card">
                        <div class="kpi-icon icon-orange"><i class="bi bi-box-seam"></i></div>
                        <h5>Total Products</h5>
                        <h2>4</h2>
                        <p>Gulshan branch</p>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon icon-money"><i class="bi bi-currency-dollar"></i></div>
                        <h5>Total Stock Value</h5>
                        <h2>৳86,750</h2>
                        <p>Current inventory</p>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon icon-green"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5>In Stock</h5>
                        <h2>3</h2>
                        <p>Available</p>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon icon-yellow"><i class="bi bi-exclamation-triangle"></i></div>
                        <h5>Low Stock</h5>
                        <h2>1</h2>
                        <p>Needs reorder</p>
                    </div>

                    <div class="stock-kpi-card">
                        <div class="kpi-icon icon-red"><i class="bi bi-x-circle"></i></div>
                        <h5>Out of Stock</h5>
                        <h2>0</h2>
                        <p>Urgent action</p>
                    </div>
                </div>

                <div class="branch-strip">
                    <div class="inline-cell">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Branch:</span>
                    </div>
                    <div class="branch-badge">Gulshan Branch</div>
                </div>

                <div class="content-panel">
                    <div class="panel-header">
                        <h3>Gulshan Branch - Stock Details</h3>
                    </div>

                    <div class="panel-toolbar two-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="branchSearch" placeholder="Search products...">
                        </div>

                        <div class="filter-wrap">
                            <select id="branchStatus" class="toolbar-select">
                                <option value="all">All Status</option>
                                <option value="in stock">In Stock</option>
                                <option value="low stock">Low Stock</option>
                                <option value="out of-stock">Out Of-Stock</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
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
                            <tbody id="branchTableBody">
                                <?php foreach ($branchRows as $row) { ?>
                                    <tr data-status="<?php echo strtolower(htmlspecialchars($row["status"])); ?>">
                                        <td>
                                            <div class="product-cell">
                                                <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                                <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="inline-cell">
                                                <i class="bi bi-truck"></i>
                                                <span><?php echo htmlspecialchars($row["supplier"]); ?></span>
                                            </div>
                                        </td>
                                        <td class="<?php echo htmlspecialchars($row["qty_class"] ?? ''); ?>">
                                            <?php echo htmlspecialchars($row["quantity"]); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                        <td class="amount-cell"><?php echo htmlspecialchars($row["price"]); ?></td>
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

<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/stock-check-request.js"></script>
</body>
</html>
