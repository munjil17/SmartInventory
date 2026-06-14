<?php
$activePage = 'billing';
$pageTitle = 'Billing Reports';
$pageParent = 'Billing Reports';
$pageChild = 'All Branches';

$allowed_role = "admin";
require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

$branchRevenue = [
    ["branch" => "Gulshan Branch", "amount" => "৳3,705"],
    ["branch" => "Jamuna Future Park", "amount" => "৳2,340"],
    ["branch" => "Agrabad Branch", "amount" => "৳450"],
    ["branch" => "Zindabazar Outlet", "amount" => "৳3,200"]
];

$billingRows = [
    [
        "invoice_id" => "INV-458921",
        "branch" => "Gulshan Branch",
        "customer" => "01712345678",
        "items" => "5 items",
        "amount" => "৳1,250",
        "payment" => "Cash",
        "payment_class" => "payment-cash",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Rahim Khan",
        "date" => "2026-05-09"
    ],
    [
        "invoice_id" => "INV-458922",
        "branch" => "Gulshan Branch",
        "customer" => "01823456789",
        "items" => "3 items",
        "amount" => "৳875",
        "payment" => "Bkash",
        "payment_class" => "payment-bkash",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Nasima Akter",
        "date" => "2026-05-09"
    ],
    [
        "invoice_id" => "INV-458923",
        "branch" => "Jamuna Future Park",
        "customer" => "01934567890",
        "items" => "8 items",
        "amount" => "৳2,340",
        "payment" => "Card",
        "payment_class" => "payment-card",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Kamal Hossain",
        "date" => "2026-05-09"
    ],
    [
        "invoice_id" => "INV-458924",
        "branch" => "Agrabad Branch",
        "customer" => "01645678901",
        "items" => "2 items",
        "amount" => "৳450",
        "payment" => "Nagad",
        "payment_class" => "payment-nagad",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Fatima Begum",
        "date" => "2026-05-08"
    ],
    [
        "invoice_id" => "INV-458925",
        "branch" => "Zindabazar Outlet",
        "customer" => "01556789012",
        "items" => "6 items",
        "amount" => "৳1,580",
        "payment" => "Cash",
        "payment_class" => "payment-cash",
        "status" => "Due",
        "status_class" => "status-due",
        "created_by" => "Aminul Islam",
        "date" => "2026-05-08"
    ],
    [
        "invoice_id" => "INV-458926",
        "branch" => "Zindabazar Outlet",
        "customer" => "01367890123",
        "items" => "4 items",
        "amount" => "৳1,620",
        "payment" => "Bkash",
        "payment_class" => "payment-bkash",
        "status" => "Partial",
        "status_class" => "status-partial",
        "created_by" => "Rupa Sultana",
        "date" => "2026-05-08"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Reports</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/billing-reports.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content billing-page">

            <div class="billing-head">
                <h1>Billing Reports</h1>
                <p>Billing Reports <span>&gt;</span> All Branches</p>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4 billing-kpis">
                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon revenue-icon"><i class="bi bi-currency-dollar"></i></div>
                        <h5>Total Revenue</h5>
                        <h2>৳9,695</h2>
                        <p>All branches</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                        <h5>Total Invoices</h5>
                        <h2>6</h2>
                        <p>All branches</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon today-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5>Today's Revenue</h5>
                        <h2>৳4,465</h2>
                        <p>Current day</p>
                    </div>
                </div>

                <div class="col">
                    <div class="billing-kpi-card">
                        <div class="kpi-icon due-icon"><i class="bi bi-clock-history"></i></div>
                        <h5>Due Amount</h5>
                        <h2>৳1,580</h2>
                        <p>Needs collection</p>
                    </div>
                </div>
            </div>

            <div class="billing-panel">
                <div class="billing-panel-header">
                    <h3>Branch-wise Revenue</h3>
                    <button type="button" class="export-btn">
                        <i class="bi bi-download"></i>
                        Export Report
                    </button>
                </div>

                <div class="branch-revenue-grid">
                    <?php foreach ($branchRevenue as $item) { ?>
                        <div class="branch-revenue-card">
                            <div class="branch-title">
                                <i class="bi bi-buildings"></i>
                                <span><?php echo htmlspecialchars($item["branch"]); ?></span>
                            </div>
                            <h4><?php echo htmlspecialchars($item["amount"]); ?></h4>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="billing-panel">
                <div class="billing-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="billingSearch" placeholder="Search by invoice, phone, or branch...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="branchFilter" class="toolbar-select has-icon">
                            <option value="all">All Branches</option>
                            <option value="Gulshan Branch">Gulshan Branch</option>
                            <option value="Jamuna Future Park">Jamuna Future Park</option>
                            <option value="Agrabad Branch">Agrabad Branch</option>
                            <option value="Zindabazar Outlet">Zindabazar Outlet</option>
                        </select>
                    </div>

                    <div class="filter-wrap">
                        <select id="paymentFilter" class="toolbar-select">
                            <option value="all">All Payments</option>
                            <option value="Cash">Cash</option>
                            <option value="Bkash">Bkash</option>
                            <option value="Card">Card</option>
                            <option value="Nagad">Nagad</option>
                        </select>
                    </div>

                    <div class="filter-wrap">
                        <select id="statusFilter" class="toolbar-select">
                            <option value="all">All Status</option>
                            <option value="Paid">Paid</option>
                            <option value="Due">Due</option>
                            <option value="Partial">Partial</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table billing-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>INVOICE ID</th>
                                <th>BRANCH</th>
                                <th>CUSTOMER</th>
                                <th>AMOUNT</th>
                                <th>PAYMENT</th>
                                <th>STATUS</th>
                                <th>CREATED BY</th>
                                <th>DATE</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody id="billingTableBody">
                            <?php foreach ($billingRows as $row) { ?>
                                <tr
                                    data-branch="<?php echo htmlspecialchars($row['branch']); ?>"
                                    data-payment="<?php echo htmlspecialchars($row['payment']); ?>"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                >
                                    <td class="invoice-id"><?php echo htmlspecialchars($row["invoice_id"]); ?></td>

                                    <td>
                                        <div class="branch-cell">
                                            <i class="bi bi-buildings"></i>
                                            <span><?php echo htmlspecialchars($row["branch"]); ?></span>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="customer-cell">
                                            <strong><?php echo htmlspecialchars($row["customer"]); ?></strong>
                                            <small><?php echo htmlspecialchars($row["items"]); ?></small>
                                        </div>
                                    </td>

                                    <td class="amount-cell"><?php echo htmlspecialchars($row["amount"]); ?></td>

                                    <td>
                                        <span class="tag-badge <?php echo htmlspecialchars($row["payment_class"]); ?>">
                                            <?php echo htmlspecialchars($row["payment"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="tag-badge <?php echo htmlspecialchars($row["status_class"]); ?>">
                                            <?php echo htmlspecialchars($row["status"]); ?>
                                        </span>
                                    </td>

                                    <td><?php echo htmlspecialchars($row["created_by"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["date"]); ?></td>

                                    <td>
                                        <button type="button" class="view-btn">
                                            <i class="bi bi-eye"></i>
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
<script src="../../../js/admin/billing-reports.js"></script>
</body>
</html>
