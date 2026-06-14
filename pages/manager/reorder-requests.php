<?php
$allowed_role = "manager";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'reorder';
$pageTitle = 'Reorder Requests';
$pageParent = 'Reorder Requests';
$pageChild = 'Gulshan Branch';

$reorderRows = [
    [
        "request_id" => "RO-GB-001",
        "date" => "2026-05-09",
        "product" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "current_stock" => "12",
        "threshold" => "50",
        "requested_qty" => "100",
        "supplier" => "Bismillah Enterprise",
        "status" => "Pending",
        "status_class" => "status-pending"
    ],
    [
        "request_id" => "RO-GB-002",
        "date" => "2026-05-08",
        "product" => "Tea Leaves 500g",
        "sku" => "TEA-500G-001",
        "current_stock" => "30",
        "threshold" => "60",
        "requested_qty" => "120",
        "supplier" => "Rahim Traders",
        "status" => "Approved",
        "status_class" => "status-approved"
    ],
    [
        "request_id" => "RO-GB-003",
        "date" => "2026-05-07",
        "product" => "Salt 1kg",
        "sku" => "SALT-1KG-001",
        "current_stock" => "15",
        "threshold" => "50",
        "requested_qty" => "100",
        "supplier" => "Bismillah Enterprise",
        "status" => "Rejected",
        "status_class" => "status-rejected"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reorder Requests</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/reorder-requests.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content reorder-page">

            <div class="alert-strip">
                <i class="bi bi-exclamation-triangle"></i>
                <div>
                    <h6>3 Products Below Threshold</h6>
                    <p>Create reorder requests for low stock products to maintain availability in Gulshan Branch</p>
                </div>
            </div>

            <div class="kpi-grid">
                <div class="reorder-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Pending Requests</h5>
                    <h2>1</h2>
                    <p>Awaiting admin approval</p>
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
                    <h2>3</h2>
                    <p>Below threshold</p>
                </div>

                <div class="reorder-kpi-card">
                    <div class="kpi-icon total-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Total Requests</h5>
                    <h2>3</h2>
                    <p>Gulshan Branch</p>
                </div>
            </div>

            <div class="request-topbar">
                <div class="reorder-tabs">
                    <button type="button" class="reorder-tab active" data-status="pending">Pending (1)</button>
                    <button type="button" class="reorder-tab" data-status="approved">Approved (1)</button>
                    <button type="button" class="reorder-tab" data-status="rejected">Rejected (1)</button>
                    <button type="button" class="reorder-tab" data-status="all">All Requests (3)</button>
                </div>

                <button type="button" class="create-btn" id="openReorderModal">
                    <i class="bi bi-plus-lg"></i>
                    Create Request
                </button>
            </div>

            <div class="reorder-panel">
                <div class="reorder-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="reorderSearch" placeholder="Search by product name or SKU...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table reorder-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>REQUEST ID</th>
                                <th>PRODUCT</th>
                                <th>CURRENT STOCK</th>
                                <th>THRESHOLD</th>
                                <th>REQUESTED QTY</th>
                                <th>SUPPLIER</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="reorderTableBody">
                            <?php foreach ($reorderRows as $row) { ?>
                                <tr data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>">
                                    <td>
                                        <div class="request-id-cell">
                                            <strong><?php echo htmlspecialchars($row["request_id"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["date"]); ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                        </div>
                                    </td>

                                    <td class="stock-danger"><?php echo htmlspecialchars($row["current_stock"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["threshold"]); ?></td>
                                    <td class="qty-blue"><?php echo htmlspecialchars($row["requested_qty"]); ?></td>

                                    <td>
                                        <div class="supplier-cell">
                                            <i class="bi bi-truck"></i>
                                            <span><?php echo htmlspecialchars($row["supplier"]); ?></span>
                                        </div>
                                    </td>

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

<div class="custom-modal" id="reorderModal">
    <div class="modal-card">
        <div class="modal-header-row">
            <h3>Create Reorder Request</h3>
            <button type="button" class="modal-close" data-close="reorderModal">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="modal-body-custom">
            <div class="form-group">
                <label>Product</label>
                <select class="custom-input">
                    <option>Select Product</option>
                    <option>Atta 2kg</option>
                    <option>Tea Leaves 500g</option>
                    <option>Salt 1kg</option>
                    <option>Sugar 1kg</option>
                </select>
            </div>

            <div class="form-group">
                <label>Requested Quantity</label>
                <input type="text" class="custom-input" placeholder="Enter quantity">
            </div>

            <div class="form-group">
                <label>Reason</label>
                <textarea class="custom-input textarea-input" placeholder="Enter reason for reorder request"></textarea>
            </div>
        </div>

        <div class="modal-footer-row">
            <button type="button" class="outline-btn" data-close="reorderModal">Cancel</button>
            <button type="button" class="solid-btn modal-submit">Submit Request</button>
        </div>
    </div>
</div>

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/reorder-requests.js"></script>
</body>
</html>
