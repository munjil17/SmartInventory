<?php
$allowed_role = "cashier";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'billing';
$pageTitle = 'Billing & Invoices';
$pageParent = 'Billing';
$pageChild = 'Gulshan Branch';

$products = [
    ["id"=>1, "name"=>"Sunflower Oil 1L", "sku"=>"OIL-1L-001", "price"=>180, "stock"=>12],
    ["id"=>2, "name"=>"Mustard Oil 1L", "sku"=>"MOIL-1L-001", "price"=>220, "stock"=>8],
    ["id"=>3, "name"=>"Rice 5kg Premium", "sku"=>"RICE-5KG-001", "price"=>450, "stock"=>20],
    ["id"=>4, "name"=>"Dal Moong 1kg", "sku"=>"DAL-1KG-001", "price"=>150, "stock"=>35],
    ["id"=>5, "name"=>"Atta 2kg", "sku"=>"ATTA-2KG-001", "price"=>110, "stock"=>45],
    ["id"=>6, "name"=>"Sugar 1kg", "sku"=>"SUGAR-1KG-001", "price"=>85, "stock"=>60],
    ["id"=>7, "name"=>"Tea Leaves 500g", "sku"=>"TEA-500G-001", "price"=>220, "stock"=>25]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing & Invoices</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/billing-invoices.css?v=2">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content billing-page">
            <div class="billing-grid">
                
                <div class="billing-left">
                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3>Customer Information</h3>
                        </div>
                        <div class="panel-body">
                            <div class="search-input-box">
                                <i class="bi bi-telephone"></i>
                                <input type="text" id="customerPhone" placeholder="Enter customer phone number">
                            </div>
                        </div>
                    </div>

                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3>Product Search</h3>
                        </div>

                        <div class="panel-body">
                            <div class="search-input-box">
                                <i class="bi bi-search"></i>
                                <input type="text" id="productSearchInput" placeholder="Search by product name, SKU, or category...">
                            </div>
                        </div>

                        <div class="product-results" id="productResults">
                            <?php foreach ($products as $product) { ?>
                                <button
                                    type="button"
                                    class="product-result-item"
                                    data-id="<?php echo $product['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-sku="<?php echo htmlspecialchars($product['sku']); ?>"
                                    data-price="<?php echo $product['price']; ?>"
                                    data-stock="<?php echo $product['stock']; ?>"
                                >
                                    <div class="product-result-left">
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <small><?php echo htmlspecialchars($product['sku']); ?></small>
                                    </div>

                                    <div class="product-result-right">
                                        <strong>৳<?php echo number_format($product['price']); ?></strong>
                                        <small>Stock: <span class="result-stock"><?php echo $product['stock']; ?></span></small>
                                    </div>
                                </button>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="billing-right">
                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3><i class="bi bi-cart3"></i> Cart (<span id="cartCount">0</span>)</h3>
                        </div>

                        <div class="cart-list" id="cartList">
                            <div class="empty-cart" id="emptyCart">
                                No product added yet
                            </div>
                        </div>
                    </div>

                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3><i class="bi bi-percent"></i> Discount</h3>
                        </div>
                        <div class="panel-body">
                            <input type="number" id="discountInput" class="simple-input" min="0" max="100" value="0">
                        </div>
                    </div>

                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3><i class="bi bi-credit-card-2-front"></i> Payment Method</h3>
                        </div>
                        <div class="panel-body">
                            <select id="paymentMethod" class="simple-input">
                                <option value="Cash">Cash</option>
                                <option value="bKash">bKash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Card">Card</option>
                                <option value="Due">Due</option>
                            </select>
                        </div>
                    </div>

                    <div class="billing-panel">
                        <div class="panel-header">
                            <h3>Billing Summary</h3>
                        </div>

                        <div class="summary-box">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <strong id="subtotalAmount">৳0.00</strong>
                            </div>

                            <div class="summary-row">
                                <span>Discount (<span id="discountPercentLabel">0</span>%):</span>
                                <strong class="minus-value" id="discountAmount">-৳0.00</strong>
                            </div>

                            <div class="summary-row">
                                <span>VAT (5%):</span>
                                <strong id="vatAmount">৳0.00</strong>
                            </div>

                            <div class="summary-divider"></div>

                            <div class="summary-row total-row">
                                <span>Total:</span>
                                <strong class="total-value" id="totalAmount">৳0.00</strong>
                            </div>

                            <button type="button" class="invoice-btn" id="generateInvoiceBtn">
                                <i class="bi bi-receipt"></i>
                                Generate Invoice
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.billingProducts = <?php echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/billing-invoices.js"></script>
</body>
</html>
