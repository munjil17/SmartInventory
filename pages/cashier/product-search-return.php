<?php
$allowed_role = "cashier";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'product-return';
$pageTitle = 'Product Search & Customer Return';
$pageParent = 'Product';
$pageChild = 'Gulshan Branch';

$productRows = [
    [
        "product" => "Rice 5kg Premium",
        "sku" => "RICE-5KG-001",
        "category" => "Grocery",
        "price" => "৳450",
        "stock" => "150",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product" => "Atta 2kg",
        "sku" => "ATTA-2KG-001",
        "category" => "Grocery",
        "price" => "৳110",
        "stock" => "45",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-warning"
    ],
    [
        "product" => "Sunflower Oil 1L",
        "sku" => "OIL-1L-001",
        "category" => "Oil",
        "price" => "৳180",
        "stock" => "0",
        "status" => "Out of Stock",
        "status_class" => "status-outstock",
        "stock_class" => "stock-danger"
    ],
    [
        "product" => "Sugar 1kg",
        "sku" => "SUGAR-1KG-001",
        "category" => "Grocery",
        "price" => "৳85",
        "stock" => "200",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product" => "Dal Moong 1kg",
        "sku" => "DAL-1KG-001",
        "category" => "Pulses",
        "price" => "৳150",
        "stock" => "35",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-warning"
    ],
    [
        "product" => "Tea Leaves 500g",
        "sku" => "TEA-500G-001",
        "category" => "Beverage",
        "price" => "৳220",
        "stock" => "120",
        "status" => "In Stock",
        "status_class" => "status-instock"
    ],
    [
        "product" => "Salt 1kg",
        "sku" => "SALT-1KG-001",
        "category" => "Grocery",
        "price" => "৳35",
        "stock" => "25",
        "status" => "Low Stock",
        "status_class" => "status-lowstock",
        "stock_class" => "stock-warning"
    ],
    [
        "product" => "Milk Powder 500g",
        "sku" => "MILK-500G-001",
        "category" => "Dairy",
        "price" => "৳390",
        "stock" => "0",
        "status" => "Out of Stock",
        "status_class" => "status-outstock",
        "stock_class" => "stock-danger"
    ]
];

$submittedRows = [
    [
        "request_id" => "RR-001",
        "product" => "Rice 5kg Premium",
        "customer" => "Karim Ahmed",
        "request_date" => "2026-05-08",
        "status" => "Pending Review",
        "status_class" => "request-pending"
    ],
    [
        "request_id" => "RR-003",
        "product" => "Atta 2kg",
        "customer" => "Hasan Ali",
        "request_date" => "2026-05-06",
        "status" => "Approved",
        "status_class" => "request-approved"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Search & Customer Return</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/product-search-return.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content product-return-page">

            <div class="kpi-grid">
                <div class="info-card">
                    <div class="icon-box icon-orange"><i class="bi bi-box-seam"></i></div>
                    <h5>Total Products</h5>
                    <h2>8</h2>
                    <p>Branch inventory</p>
                </div>

                <div class="info-card">
                    <div class="icon-box icon-green"><i class="bi bi-check-circle"></i></div>
                    <h5>In Stock</h5>
                    <h2>4</h2>
                    <p>Ready to sell</p>
                </div>

                <div class="info-card">
                    <div class="icon-box icon-yellow"><i class="bi bi-exclamation-circle"></i></div>
                    <h5>Low Stock</h5>
                    <h2>3</h2>
                    <p>Check before selling</p>
                </div>

                <div class="info-card">
                    <div class="icon-box icon-red"><i class="bi bi-x-circle"></i></div>
                    <h5>Out of Stock</h5>
                    <h2>1</h2>
                    <p>Cannot sell</p>
                </div>

                <div class="info-card">
                    <div class="icon-box icon-orange-soft"><i class="bi bi-clock-history"></i></div>
                    <h5>My Pending Returns</h5>
                    <h2>1</h2>
                    <p>Awaiting approval</p>
                </div>
            </div>

            <div class="return-tabs">
                <button type="button" class="return-tab active" data-target="productSearchPanel">
                    <i class="bi bi-search"></i>
                    Product Search
                </button>

                <button type="button" class="return-tab" data-target="customerReturnPanel">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Customer Return Request
                </button>

                <button type="button" class="return-tab" data-target="submittedRequestPanel">
                    <i class="bi bi-clock-history"></i>
                    My Submitted Requests
                </button>
            </div>

            <div class="tab-panel active" id="productSearchPanel">
                <div class="content-panel">
                    <div class="panel-toolbar single-col">
                        <div class="table-search">
                            <i class="bi bi-search"></i>
                            <input type="text" id="productSearchInput" placeholder="Search by product name, SKU, or category...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>PRODUCT</th>
                                    <th>CATEGORY</th>
                                    <th>PRICE</th>
                                    <th>STOCK</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody id="productSearchTableBody">
                                <?php foreach ($productRows as $row) { ?>
                                    <tr>
                                        <td>
                                            <div class="product-cell">
                                                <strong><?php echo htmlspecialchars($row["product"]); ?></strong>
                                                <small><?php echo htmlspecialchars($row["sku"]); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["category"]); ?></td>
                                        <td class="amount-cell"><?php echo htmlspecialchars($row["price"]); ?></td>
                                        <td class="<?php echo htmlspecialchars($row["stock_class"] ?? ''); ?>"><?php echo htmlspecialchars($row["stock"]); ?></td>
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

            <div class="tab-panel" id="customerReturnPanel">
                <div class="content-panel form-panel">
                    <div class="panel-header">
                        <h3>Customer Return Request</h3>
                    </div>

                    <div class="form-content">
                        <div class="form-note primary-note">
                            Submit a return request on behalf of the customer. The request will be sent to the Branch Manager for approval.
                        </div>

                        <form id="customerReturnForm">
                            <div class="form-group">
                                <label for="returnProduct">Product Name <span>*</span></label>
                                <input type="text" id="returnProduct" class="form-input" placeholder="Enter product name">
                            </div>

                            <div class="form-group">
                                <label for="customerName">Customer Name <span>*</span></label>
                                <input type="text" id="customerName" class="form-input" placeholder="Enter customer name">
                            </div>

                            <div class="form-group">
                                <label for="returnQuantity">Quantity <span>*</span></label>
                                <input type="number" id="returnQuantity" class="form-input" placeholder="Enter quantity">
                            </div>

                            <div class="form-group">
                                <label for="returnReason">Return Reason <span>*</span></label>
                                <textarea id="returnReason" class="form-input textarea-input" placeholder="Explain the reason for return"></textarea>
                            </div>

                            <div class="warning-box">
                                <div class="warning-title">
                                    <i class="bi bi-exclamation-circle"></i>
                                    <span>Important Note</span>
                                </div>
                                <p>After submitting this return request, it will be sent to the Branch Manager for review. Stock will only be updated if the request is approved.</p>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="submit-btn">Submit Customer Return Request</button>
                                <button type="button" class="cancel-btn" id="returnFormCancel">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="tab-panel" id="submittedRequestPanel">
                <div class="content-panel">
                    <div class="panel-header">
                        <h3>My Submitted Customer Return Requests</h3>
                    </div>

                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>REQUEST ID</th>
                                    <th>PRODUCT</th>
                                    <th>CUSTOMER</th>
                                    <th>REQUEST DATE</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submittedRows as $row) { ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row["request_id"]); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row["product"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["customer"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["request_date"]); ?></td>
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
<script src="../../js/cashier/product-search-return.js"></script>
</body>
</html>
