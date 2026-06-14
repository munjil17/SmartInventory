<?php
$allowed_role = "manager";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'returns';
$pageTitle = 'Product Review & Returns';
$pageParent = 'Product Review & Returns';
$pageChild = 'Gulshan Branch';

$returnRows = [
    [
        "request_id" => "RR-001",
        "product" => "Rice 5kg Premium",
        "sku" => "RICE-5KG-001",
        "customer" => "Karim Ahmed",
        "quantity" => "1",
        "reason" => "Product packaging damaged",
        "requested_by" => "Staff: Rahim Khan",
        "date" => "2026-05-08",
        "status" => "Pending",
        "status_class" => "status-pending"
    ],
    [
        "request_id" => "RR-002",
        "product" => "Sunflower Oil 1L",
        "sku" => "OIL-1L-001",
        "customer" => "Fatima Begum",
        "quantity" => "2",
        "reason" => "Wrong product delivered",
        "requested_by" => "Staff: Nasima Akter",
        "date" => "2026-05-07",
        "status" => "Pending",
        "status_class" => "status-pending"
    ],
    [
        "request_id" => "RR-003",
        "product" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "customer" => "Hasan Ali",
        "quantity" => "1",
        "reason" => "Quality issue - powder found inside",
        "requested_by" => "Staff: Rahim Khan",
        "date" => "2026-05-06",
        "status" => "Approved",
        "status_class" => "status-approved"
    ],
    [
        "request_id" => "RR-004",
        "product" => "Tea Leaves 500g",
        "sku" => "TEA-500G-001",
        "customer" => "Ayesha Rahman",
        "quantity" => "1",
        "reason" => "Customer changed mind",
        "requested_by" => "Staff: Nasima Akter",
        "date" => "2026-05-05",
        "status" => "Rejected",
        "status_class" => "status-rejected"
    ]
];

$issueRows = [
    [
        "product" => "Salt 1kg",
        "sku" => "SALT-1KG-001",
        "sales_count" => "45",
        "stock" => "25",
        "issue_type" => "Low Selling",
        "issue_class" => "issue-low-selling",
        "added_date" => "2026-03-05",
        "expiry_date" => "-"
    ],
    [
        "product" => "Screen Protector",
        "sku" => "SCREEN-PRO-001",
        "sales_count" => "12",
        "stock" => "180",
        "issue_type" => "Aged",
        "issue_class" => "issue-aged",
        "added_date" => "2025-10-20",
        "expiry_date" => "-"
    ],
    [
        "product" => "Milk Powder 500g",
        "sku" => "MILK-500G-001",
        "sales_count" => "78",
        "stock" => "30",
        "issue_type" => "Soon Expiry",
        "issue_class" => "issue-soon-expiry",
        "added_date" => "2026-03-15",
        "expiry_date" => "2026-05-20"
    ],
    [
        "product" => "Biscuits Pack",
        "sku" => "BISC-PACK-001",
        "sales_count" => "23",
        "stock" => "15",
        "issue_type" => "Expired",
        "issue_class" => "issue-expired",
        "added_date" => "2025-12-01",
        "expiry_date" => "2026-04-30"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Review & Returns</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/product-review-returns.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content returns-page">

            <div class="kpi-grid">
                <div class="return-kpi-card">
                    <div class="kpi-icon pending-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Pending Returns</h5>
                    <h2>2</h2>
                    <p>Needs review</p>
                </div>

                <div class="return-kpi-card">
                    <div class="kpi-icon approved-icon"><i class="bi bi-check-circle"></i></div>
                    <h5>Approved Returns</h5>
                    <h2>1</h2>
                    <p>Stock updated</p>
                </div>

                <div class="return-kpi-card">
                    <div class="kpi-icon rejected-icon"><i class="bi bi-x-circle"></i></div>
                    <h5>Rejected Returns</h5>
                    <h2>1</h2>
                    <p>Not processed</p>
                </div>

                <div class="return-kpi-card">
                    <div class="kpi-icon low-icon"><i class="bi bi-graph-down-arrow"></i></div>
                    <h5>Low Selling</h5>
                    <h2>1</h2>
                    <p>Branch products</p>
                </div>

                <div class="return-kpi-card">
                    <div class="kpi-icon expired-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <h5>Expired Products</h5>
                    <h2>1</h2>
                    <p>Cannot sell</p>
                </div>
            </div>

            <div class="returns-tabs">
                <button type="button" class="returns-tab active" data-panel="returnRequestsPanel">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Return Requests
                </button>

                <button type="button" class="returns-tab" data-panel="branchIssuesPanel">
                    <i class="bi bi-box-seam"></i>
                    Branch Product Issues
                </button>
            </div>

            <div class="returns-panel-content active" id="returnRequestsPanel">
                <div class="manager-panel">
                    <div class="panel-toolbar return-toolbar">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="returnSearch" placeholder="Search by product, SKU, or customer...">
                        </div>

                        <div class="filter-wrap">
                            <i class="bi bi-funnel"></i>
                            <select id="returnStatusFilter" class="toolbar-select has-icon">
                                <option value="all">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table manager-table align-middle mb-0">
                            <thead>
                            <tr>
                                <th>REQUEST ID</th>
                                <th>PRODUCT</th>
                                <th>CUSTOMER</th>
                                <th>QUANTITY</th>
                                <th>REASON</th>
                                <th>REQUESTED BY</th>
                                <th>DATE</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                            </thead>
                            <tbody id="returnRequestsBody">
                            <?php foreach ($returnRows as $row) { ?>
                                <tr data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>">
                                    <td><strong><?php echo htmlspecialchars($row["request_id"]); ?></strong></td>
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row["customer"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["quantity"]); ?></td>
                                    <td class="reason-cell"><?php echo htmlspecialchars($row["reason"]); ?></td>
                                    <td class="muted-cell"><?php echo htmlspecialchars($row["requested_by"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["date"]); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row["status"] === "Pending") { ?>
                                            <div class="action-group">
                                                <button type="button" class="icon-btn approve-btn"><i class="bi bi-check-circle"></i></button>
                                                <button type="button" class="icon-btn reject-btn"><i class="bi bi-x-circle"></i></button>
                                            </div>
                                        <?php } else { ?>
                                            <button type="button" class="icon-btn view-btn"><i class="bi bi-eye"></i></button>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="returns-panel-content" id="branchIssuesPanel">
                <div class="manager-panel">
                    <div class="panel-toolbar single-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="issueSearch" placeholder="Search by product or SKU...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table manager-table align-middle mb-0">
                            <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>SALES COUNT</th>
                                <th>STOCK</th>
                                <th>ISSUE TYPE</th>
                                <th>ADDED DATE</th>
                                <th>EXPIRY DATE</th>
                            </tr>
                            </thead>
                            <tbody id="branchIssuesBody">
                            <?php foreach ($issueRows as $row) { ?>
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                        </div>
                                    </td>
                                    <td class="count-cell"><?php echo htmlspecialchars($row["sales_count"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["stock"]); ?></td>
                                    <td>
                                        <span class="issue-badge <?php echo htmlspecialchars($row["issue_class"]); ?>">
                                            <?php echo htmlspecialchars($row["issue_type"]); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row["added_date"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["expiry_date"]); ?></td>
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

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/product-review-returns.js"></script>
</body>
</html>
