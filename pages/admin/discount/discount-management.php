<?php
$activePage = 'discount';
$pageTitle = 'Discount Management';
$pageParent = 'Discount Management';
$pageChild = 'All Discounts';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$discountRows = [
    [
        "type" => "Low Selling",
        "type_class" => "type-low-selling",
        "icon" => "bi bi-graph-down-arrow",
        "name" => "Low Selling Clearance",
        "desc" => "15% off on products with sales < 50 units",
        "value" => "15%",
        "products" => "Screen Protector, Phone Case, Cable",
        "duration" => "2026-05-01 to 2026-06-30",
        "status" => "Active",
        "status_class" => "status-active"
    ],
    [
        "type" => "Aged",
        "type_class" => "type-aged",
        "icon" => "bi bi-box-seam",
        "name" => "Aged Inventory Sale",
        "desc" => "20% off on products older than 6 months",
        "value" => "20%",
        "products" => "Old Electronics",
        "duration" => "2026-05-01 to 2026-05-31",
        "status" => "Active",
        "status_class" => "status-active"
    ],
    [
        "type" => "Soon Expiry",
        "type_class" => "type-soon-expiry",
        "icon" => "bi bi-clock-history",
        "name" => "Soon Expiry Discount",
        "desc" => "30% off on products expiring within 30 days",
        "value" => "30%",
        "products" => "Milk Powder, Biscuits",
        "duration" => "2026-05-05 to 2026-05-20",
        "status" => "Active",
        "status_class" => "status-active"
    ],
    [
        "type" => "Seasonal",
        "type_class" => "type-seasonal",
        "icon" => "bi bi-calendar-event",
        "name" => "Summer Festival Sale",
        "desc" => "25% off on selected grocery items",
        "value" => "25%",
        "products" => "Rice, Atta, Oil, Sugar",
        "duration" => "2026-06-01 to 2026-06-15",
        "status" => "Scheduled",
        "status_class" => "status-scheduled"
    ],
    [
        "type" => "Combo",
        "type_class" => "type-combo",
        "icon" => "bi bi-gift",
        "name" => "Buy 1 Get 1",
        "desc" => "Buy 1 Sunflower Oil, Get 1 Free",
        "value" => "BOGO",
        "products" => "Sunflower Oil 1L",
        "duration" => "2026-05-10 to 2026-05-25",
        "status" => "Active",
        "status_class" => "status-active"
    ],
    [
        "type" => "Combo",
        "type_class" => "type-combo",
        "icon" => "bi bi-gift",
        "name" => "Buy 3 Get 20% Off",
        "desc" => "Purchase 3 or more, get 20% discount",
        "value" => "20% on 3+",
        "products" => "Tea Leaves, Dal Moong",
        "duration" => "2026-05-01 to 2026-05-31",
        "status" => "Active",
        "status_class" => "status-active"
    ],
    [
        "type" => "Combo",
        "type_class" => "type-combo",
        "icon" => "bi bi-gift",
        "name" => "Family Combo Pack",
        "desc" => "Special bundle deal for selected grocery combo",
        "value" => "Bundle",
        "products" => "Rice, Oil, Sugar, Salt",
        "duration" => "2026-05-12 to 2026-05-28",
        "status" => "Active",
        "status_class" => "status-active"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discount Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/discount-management.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content discount-page">

            <div class="discount-head">
                <h1>Discount Management</h1>
                <p>Discount Management <span>&gt;</span> All Discounts</p>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-4 discount-kpis">
                <div class="col">
                    <div class="discount-kpi-card">
                        <div class="kpi-icon active-icon"><i class="bi bi-percent"></i></div>
                        <h5>Active Discounts</h5>
                        <h2>5</h2>
                        <p>Currently running</p>
                    </div>
                </div>

                <div class="col">
                    <div class="discount-kpi-card">
                        <div class="kpi-icon low-icon"><i class="bi bi-graph-down-arrow"></i></div>
                        <h5>Low Selling</h5>
                        <h2>1</h2>
                        <p>Clearance discounts</p>
                    </div>
                </div>

                <div class="col">
                    <div class="discount-kpi-card">
                        <div class="kpi-icon soon-icon"><i class="bi bi-clock-history"></i></div>
                        <h5>Soon Expiry</h5>
                        <h2>1</h2>
                        <p>Urgent discounts</p>
                    </div>
                </div>

                <div class="col">
                    <div class="discount-kpi-card">
                        <div class="kpi-icon seasonal-icon"><i class="bi bi-calendar-event"></i></div>
                        <h5>Seasonal</h5>
                        <h2>1</h2>
                        <p>Festival offers</p>
                    </div>
                </div>

                <div class="col">
                    <div class="discount-kpi-card">
                        <div class="kpi-icon combo-icon"><i class="bi bi-gift"></i></div>
                        <h5>Combo Offers</h5>
                        <h2>3</h2>
                        <p>BOGO & bundles</p>
                    </div>
                </div>
            </div>

            <div class="discount-panel">
                <div class="discount-tabs">
                    <button type="button" class="discount-tab active" data-type="all">All Discounts (7)</button>
                    <button type="button" class="discount-tab" data-type="low selling">Low Selling (1)</button>
                    <button type="button" class="discount-tab" data-type="aged">Aged Products (1)</button>
                    <button type="button" class="discount-tab" data-type="soon expiry">Soon Expiry (1)</button>
                    <button type="button" class="discount-tab" data-type="seasonal">Seasonal (1)</button>
                    <button type="button" class="discount-tab" data-type="combo">Combo Offers (3)</button>
                </div>

                <div class="discount-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="discountSearch" placeholder="Search by discount name or products...">
                    </div>

                    <div class="filter-wrap">
                        <select id="discountStatusFilter" class="toolbar-select">
                            <option value="all">All Status</option>
                            <option value="active">Active</option>
                            <option value="scheduled">Scheduled</option>
                        </select>
                    </div>

                    <a href="add-discount.php" class="add-btn">
                        <i class="bi bi-plus-lg"></i>
                        Add Discount
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table discount-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>TYPE</th>
                                <th>DISCOUNT NAME</th>
                                <th>VALUE</th>
                                <th>APPLICABLE PRODUCTS</th>
                                <th>DURATION</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody id="discountTableBody">
                            <?php foreach ($discountRows as $row) { ?>
                                <tr
                                    data-type="<?php echo strtolower(htmlspecialchars($row['type'])); ?>"
                                    data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                >
                                    <td>
                                        <span class="type-badge <?php echo htmlspecialchars($row["type_class"]); ?>">
                                            <i class="<?php echo htmlspecialchars($row["icon"]); ?>"></i>
                                            <?php echo htmlspecialchars($row["type"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="discount-name-cell">
                                            <strong><?php echo htmlspecialchars($row["name"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["desc"]); ?></small>
                                        </div>
                                    </td>

                                    <td class="value-cell">
                                        <i class="bi bi-percent"></i>
                                        <span><?php echo htmlspecialchars($row["value"]); ?></span>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["products"]); ?></td>
                                    <td class="duration-cell"><?php echo htmlspecialchars($row["duration"]); ?></td>

                                    <td>
                                        <span class="status-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <button type="button" class="edit-btn">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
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
<script src="../../../js/admin/discount-management.js"></script>
</body>
</html>
