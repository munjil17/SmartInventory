<?php
$activePage = 'analytics';
$pageTitle = 'Reports & Analytics';
$pageParent = 'Reports & Analytics';
$pageChild = 'Stock Reports';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$productRows = [
    [
        "product_name" => "Rice 5kg Premium",
        "sku" => "RICE-5KG-001",
        "branch" => "Gulshan Branch",
        "supplier" => "Rahim Traders",
        "price" => "৳450",
        "stock" => "150",
        "threshold" => "50",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product_name" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "branch" => "Gulshan Branch",
        "supplier" => "Bismillah Enterprise",
        "price" => "৳110",
        "stock" => "45",
        "threshold" => "50",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-danger"
    ],
    [
        "product_name" => "Sunflower Oil 1L",
        "sku" => "OIL-1L-001",
        "branch" => "Jamuna Future Park",
        "supplier" => "Dhaka Fresh Supply",
        "price" => "৳180",
        "stock" => "0",
        "threshold" => "30",
        "status" => "Out Of-Stock",
        "status_class" => "status-outstock",
        "stock_class" => "stock-danger"
    ],
    [
        "product_name" => "Sugar 1kg",
        "sku" => "SUGAR-1KG-001",
        "branch" => "Gulshan Branch",
        "supplier" => "M/S Noor Brothers",
        "price" => "৳85",
        "stock" => "200",
        "threshold" => "80",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product_name" => "Dal Moong 1kg",
        "sku" => "DAL-1KG-001",
        "branch" => "Agrabad Branch",
        "supplier" => "Chattogram Wholesale",
        "price" => "৳150",
        "stock" => "35",
        "threshold" => "40",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-danger"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Stock Reports</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/stock-reports.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content reports-page">

            <div class="reports-head">
                <h1>Reports &amp; Analytics</h1>
                <p>Reports &amp; Analytics <span>&gt;</span> Stock Reports</p>
            </div>

           <div class="report-tabs">
    <a href="reports-analytics.php" class="report-tab">
        <i class="bi bi-currency-dollar"></i>
        <span>Sales Reports</span>
    </a>

    <a href="stock-reports.php" class="report-tab active">
        <i class="bi bi-box-seam"></i>
        <span>Stock Reports</span>
    </a>
</div>
            <div class="kpi-grid">
                <div class="report-kpi-card">
                    <div class="kpi-icon stock-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>In Stock</h5>
                    <h2>3</h2>
                    <p>Available</p>
                </div>

                <div class="report-kpi-card">
                    <div class="kpi-icon lowstock-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Low Stock</h5>
                    <h2>2</h2>
                    <p>Needs reorder</p>
                </div>

                <div class="report-kpi-card">
                    <div class="kpi-icon outstock-icon"><i class="bi bi-x-circle"></i></div>
                    <h5>Out of Stock</h5>
                    <h2>1</h2>
                    <p>Urgent action</p>
                </div>
            </div>

            <div class="report-panel">
                <div class="report-panel-header">
                    <h3>All Products</h3>

                    <button type="button" class="export-btn">
                        <i class="bi bi-download"></i>
                        Export
                    </button>
                </div>

                <div class="report-toolbar stock-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="productSearch" placeholder="Search by product name or SKU...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="branchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <option value="Gulshan Branch">Gulshan Branch</option>
                            <option value="Jamuna Future Park">Jamuna Future Park</option>
                            <option value="Agrabad Branch">Agrabad Branch</option>
                        </select>
                    </div>

                    <div class="filter-wrap">
                        <select id="statusFilter" class="toolbar-select">
                            <option value="all">All Status</option>
                            <option value="In Stock">In Stock</option>
                            <option value="Low Stock">Low Stock</option>
                            <option value="Out Of-Stock">Out Of-Stock</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reports-table stock-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>PRODUCT NAME</th>
                                <th>BRANCH</th>
                                <th>SUPPLIER</th>
                                <th>PRICE</th>
                                <th>STOCK</th>
                                <th>THRESHOLD</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="productTableBody">
                            <?php foreach ($productRows as $row) { ?>
                                <tr
                                    data-branch="<?php echo htmlspecialchars($row['branch']); ?>"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                >
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo htmlspecialchars($row["product_name"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="branch-cell">
                                            <i class="bi bi-buildings"></i>
                                            <span><?php echo htmlspecialchars($row["branch"]); ?></span>
                                        </div>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["supplier"]); ?></td>
                                    <td class="amount-cell"><?php echo htmlspecialchars($row["price"]); ?></td>
                                    <td class="<?php echo htmlspecialchars($row["stock_class"] ?? ''); ?>"><?php echo htmlspecialchars($row["stock"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["threshold"]); ?></td>

                                    <td>
                                        <span class="tag-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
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

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/stock-reports.js"></script>
</body>
</html>
