<?php
$allowed_role = "manager";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'billing';
$pageTitle = 'Branch Billing Monitor';
$pageParent = 'Billing Monitor';
$pageChild = 'Gulshan Branch';

$billingRows = [
    [
        "invoice_id" => "INV-458921",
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
        "customer" => "01823456789",
        "items" => "3 items",
        "amount" => "৳875",
        "payment" => "bKash",
        "payment_class" => "payment-bkash",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Nasima Akter",
        "date" => "2026-05-09"
    ],
    [
        "invoice_id" => "INV-458923",
        "customer" => "01934567890",
        "items" => "8 items",
        "amount" => "৳2,340",
        "payment" => "Card",
        "payment_class" => "payment-card",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Rahim Khan",
        "date" => "2026-05-08"
    ],
    [
        "invoice_id" => "INV-458924",
        "customer" => "01645678901",
        "items" => "2 items",
        "amount" => "৳450",
        "payment" => "Nagad",
        "payment_class" => "payment-nagad",
        "status" => "Paid",
        "status_class" => "status-paid",
        "created_by" => "Nasima Akter",
        "date" => "2026-05-08"
    ],
    [
        "invoice_id" => "INV-458925",
        "customer" => "01756789012",
        "items" => "6 items",
        "amount" => "৳1,580",
        "payment" => "Due",
        "payment_class" => "payment-due",
        "status" => "Due",
        "status_class" => "status-due",
        "created_by" => "Rahim Khan",
        "date" => "2026-05-07"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Billing Monitor</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/manager/sidebar.css">
    <link rel="stylesheet" href="../../css/manager/topbar.css">
    <link rel="stylesheet" href="../../css/manager/dashboard.css">
    <link rel="stylesheet" href="../../css/manager/branch-billing-monitor.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/manager/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/manager/topbar.php"); ?>

        <div class="dashboard-content billing-page">

            <div class="kpi-grid top-kpi-grid">
                <div class="billing-kpi-card">
                    <div class="kpi-icon invoice-icon"><i class="bi bi-receipt-cutoff"></i></div>
                    <h5>Total Invoices</h5>
                    <h2>5</h2>
                    <p>Branch invoices</p>
                </div>

                <div class="billing-kpi-card">
                    <div class="kpi-icon sales-icon"><i class="bi bi-currency-dollar"></i></div>
                    <h5>Total Sales</h5>
                    <h2>৳6,495</h2>
                    <p>All time</p>
                </div>

                <div class="billing-kpi-card">
                    <div class="kpi-icon today-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <h5>Today's Sales</h5>
                    <h2>৳2,125</h2>
                    <p>Current day</p>
                </div>

                <div class="billing-kpi-card">
                    <div class="kpi-icon due-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Due Payments</h5>
                    <h2>1</h2>
                    <p>Needs collection</p>
                </div>
            </div>

            <div class="kpi-grid payment-kpi-grid">
                <div class="payment-mini-card">
                    <div class="mini-icon cash-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>1</h3>
                    <p>CASH</p>
                </div>

                <div class="payment-mini-card">
                    <div class="mini-icon bkash-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>1</h3>
                    <p>BKASH</p>
                </div>

                <div class="payment-mini-card">
                    <div class="mini-icon nagad-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>1</h3>
                    <p>NAGAD</p>
                </div>

                <div class="payment-mini-card">
                    <div class="mini-icon card-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>1</h3>
                    <p>CARD</p>
                </div>

                <div class="payment-mini-card">
                    <div class="mini-icon due-mini-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <h3>1</h3>
                    <p>DUE</p>
                </div>
            </div>

            <div class="manager-panel">
                <div class="panel-toolbar billing-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="billingSearch" placeholder="Search by invoice number or customer phone...">
                    </div>

                    <div class="filter-wrap">
                        <i class="bi bi-funnel"></i>
                        <select id="paymentFilter" class="toolbar-select has-icon">
                            <option value="all">All Payments</option>
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="card">Card</option>
                            <option value="due">Due</option>
                        </select>
                    </div>

                    <div class="filter-wrap">
                        <select id="statusFilter" class="toolbar-select">
                            <option value="all">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="due">Due</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table manager-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>INVOICE ID</th>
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
                                    data-payment="<?php echo strtolower(htmlspecialchars($row['payment'])); ?>"
                                    data-status="<?php echo strtolower(htmlspecialchars($row['status'])); ?>"
                                >
                                    <td class="invoice-id"><?php echo htmlspecialchars($row["invoice_id"]); ?></td>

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
                                        <button type="button" class="icon-btn view-btn">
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

<script src="../../js/manager/sidebar.js"></script>
<script src="../../js/manager/branch-billing-monitor.js"></script>
</body>
</html>
