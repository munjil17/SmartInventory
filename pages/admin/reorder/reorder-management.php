<?php
$activePage = 'reorder';
$pageTitle = 'Reorder Management';
$pageParent = 'Reorder Management';
$pageChild = 'All Requests';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$reorderRows = [
    [
        "request_id" => "RO-001",
        "request_date" => "2026-05-09",
        "product_name" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "branch" => "Gulshan Branch",
        "current_stock" => "12",
        "threshold" => "50",
        "suggested_qty" => "100",
        "supplier" => "Bismillah Enterprise",
        "triggered" => "Auto",
        "trigger_class" => "trigger-auto",
        "status" => "Pending",
        "status_class" => "status-pending",
        "stock_class" => "stock-danger"
    ],
    [
        "request_id" => "RO-002",
        "request_date" => "2026-05-09",
        "product_name" => "Dal Moong 1kg",
        "sku" => "DAL-1KG-001",
        "branch" => "Agrabad Branch",
        "current_stock" => "8",
        "threshold" => "40",
        "suggested_qty" => "80",
        "supplier" => "Chattogram Wholesale Centre",
        "triggered" => "Auto",
        "trigger_class" => "trigger-auto",
        "status" => "Pending",
        "status_class" => "status-pending",
        "stock_class" => "stock-danger"
    ],
    [
        "request_id" => "RO-003",
        "request_date" => "2026-05-08",
        "product_name" => "Salt 1kg",
        "sku" => "SALT-1KG-001",
        "branch" => "Jamuna Future Park",
        "current_stock" => "15",
        "threshold" => "50",
        "suggested_qty" => "100",
        "supplier" => "Bismillah Enterprise",
        "triggered" => "Auto",
        "trigger_class" => "trigger-auto",
        "status" => "Pending",
        "status_class" => "status-pending",
        "stock_class" => "stock-danger"
    ],
    [
        "request_id" => "RO-004",
        "request_date" => "2026-05-07",
        "product_name" => "Sugar 1kg",
        "sku" => "SUGAR-1KG-001",
        "branch" => "Gulshan Branch",
        "current_stock" => "45",
        "threshold" => "80",
        "suggested_qty" => "150",
        "supplier" => "M/S Noor Brothers",
        "triggered" => "Auto",
        "trigger_class" => "trigger-auto",
        "status" => "Approved",
        "status_class" => "status-approved",
        "stock_class" => "stock-danger"
    ],
    [
        "request_id" => "RO-005",
        "request_date" => "2026-05-06",
        "product_name" => "Tea Leaves 500g",
        "sku" => "TEA-500G-001",
        "branch" => "Gulshan Branch",
        "current_stock" => "30",
        "threshold" => "60",
        "suggested_qty" => "120",
        "supplier" => "Rahim Traders",
        "triggered" => "Manual",
        "trigger_class" => "trigger-manual",
        "status" => "Rejected",
        "status_class" => "status-rejected",
        "stock_class" => "stock-danger"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/reorder-management.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content reorder-page">

            <div class="reorder-head">
                <h1>Reorder Management</h1>
                <p>Reorder Management <span>&gt;</span> All Requests</p>
            </div>

            <div class="alert-strip">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <h6>3 Pending Reorder Requests</h6>
                    <p>5 products are below reorder threshold. Review and approve reorder requests to maintain stock levels.</p>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="reorder-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Pending Requests</h5>
                    <h2>3</h2>
                    <p>Needs approval</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon approved-icon"><i class="bi bi-check-circle"></i></div>
                    <h5>Approved</h5>
                    <h2>1</h2>
                    <p>Supplier notified</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon lowstock-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Low Stock Items</h5>
                    <h2>5</h2>
                    <p>Below threshold</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon total-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Total Requests</h5>
                    <h2>5</h2>
                    <p>All time</p>
                </div>
            </div>

            <div class="request-topbar">
                <div class="reorder-tabs">
                    <button type="button" class="reorder-tab" data-status="pending">
                        <i class="bi bi-clock-history"></i> Pending (3)
                    </button>

                    <button type="button" class="reorder-tab" data-status="approved">
                        <i class="bi bi-check-circle"></i> Approved (1)
                    </button>

                    <button type="button" class="reorder-tab" data-status="rejected">
                        <i class="bi bi-x-circle"></i> Rejected (1)
                    </button>

                    <button type="button" class="reorder-tab active" data-status="all">
                        <i class="bi bi-box-seam"></i> All Requests (5)
                    </button>
                </div>

                <a href="create-reorder-request.php" class="create-btn">
                    <i class="bi bi-plus-lg"></i>
                    Create Reorder Request
                </a>
            </div>

            <div class="reorder-panel">
                <div class="reorder-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="reorderSearch" placeholder="Search by product name, SKU, or supplier...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="branchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <option value="Gulshan Branch">Gulshan Branch</option>
                            <option value="Agrabad Branch">Agrabad Branch</option>
                            <option value="Jamuna Future Park">Jamuna Future Park</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reorder-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>REQUEST ID</th>
                                <th>PRODUCT</th>
                                <th>BRANCH</th>
                                <th>CURRENT STOCK</th>
                                <th>THRESHOLD</th>
                                <th>SUGGESTED QTY</th>
                                <th>SUPPLIER</th>
                                <th>TRIGGERED</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody id="reorderTableBody">
                            <?php foreach ($reorderRows as $row) { ?>
                                <tr
                                    data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                    data-branch="<?php echo htmlspecialchars($row['branch']); ?>"
                                >
                                    <td>
                                        <div class="request-id-cell">
                                            <strong><?php echo htmlspecialchars($row["request_id"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["request_date"]); ?></small>
                                        </div>
                                    </td>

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

                                    <td class="<?php echo htmlspecialchars($row["stock_class"]); ?>">
                                        <?php echo htmlspecialchars($row["current_stock"]); ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["threshold"]); ?></td>

                                    <td class="qty-cell">
                                        <?php echo htmlspecialchars($row["suggested_qty"]); ?>
                                    </td>

                                    <td>
                                        <div class="supplier-cell">
                                            <i class="bi bi-truck"></i>
                                            <span><?php echo htmlspecialchars($row["supplier"]); ?></span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="trigger-badge <?php echo htmlspecialchars($row["trigger_class"]); ?>">
                                            <?php echo htmlspecialchars($row["triggered"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if ($row["status"] === "Pending") { ?>
                                            <div class="action-group">
                                                <button type="button" class="icon-btn approve-btn">
                                                    <i class="bi bi-check-circle"></i>
                                                </button>
                                                <button type="button" class="icon-btn reject-btn">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </div>
                                        <?php } else { ?>
                                            <button type="button" class="icon-btn view-btn">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        <?php } ?>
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
<script src="../../../js/admin/reorder-management.js"></script>
</body>
</html>
