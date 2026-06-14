<?php
$allowed_role = "cashier";
require_once("../../config.php");
include("../../auth/session_check.php");

$activePage = 'customer-membership';
$pageTitle = 'Customer & Membership';
$pageParent = 'Customer & Membership';
$pageChild = 'Lookup';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer & Membership</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../css/global/variables.css">
    <link rel="stylesheet" href="../../css/cashier/sidebar.css">
    <link rel="stylesheet" href="../../css/cashier/topbar.css">
    <link rel="stylesheet" href="../../css/cashier/dashboard.css">
    <link rel="stylesheet" href="../../css/cashier/customer-membership.css?v=1">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../includes/cashier/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../includes/cashier/topbar.php"); ?>

        <div class="dashboard-content membership-page">

            <div class="info-strip">
                <i class="bi bi-info-circle"></i>
                <div>
                    <h6>Customer Lookup for Billing</h6>
                    <p>Search customer by phone number to check membership status and apply discounts during billing</p>
                </div>
            </div>

            <div class="membership-panel">
                <div class="panel-header">
                    <h3>Search Customer by Phone Number</h3>
                </div>

                <div class="search-row">
                    <div class="phone-search-box">
                        <i class="bi bi-telephone"></i>
                        <input type="text" id="customerPhoneInput" placeholder="Enter phone number (e.g., 01712345678)">
                    </div>

                    <button type="button" class="search-btn" id="customerSearchBtn">
                        <i class="bi bi-search"></i>
                        Search
                    </button>
                </div>
            </div>

            <div class="membership-panel result-panel" id="emptyState">
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <h4>Search for a Customer</h4>
                    <p>Enter a phone number above to lookup customer information and membership status</p>
                </div>
            </div>

            <div class="membership-panel result-panel hidden-panel" id="customerResult">
                <div class="panel-header between">
                    <h3>Customer Information</h3>
                    <span class="member-badge" id="membershipBadge">Gold Member</span>
                </div>

                <div class="customer-grid">
                    <div class="customer-card">
                        <small>Customer Name</small>
                        <h4 id="customerName">Karim Ahmed</h4>
                        <p>Returning customer</p>
                    </div>

                    <div class="customer-card">
                        <small>Phone Number</small>
                        <h4 id="customerPhone">01712345678</h4>
                        <p>Primary contact</p>
                    </div>

                    <div class="customer-card">
                        <small>Membership</small>
                        <h4 id="customerMembership">Gold</h4>
                        <p>Discount eligible</p>
                    </div>

                    <div class="customer-card">
                        <small>Available Discount</small>
                        <h4 id="customerDiscount">10%</h4>
                        <p>Apply during billing</p>
                    </div>
                </div>

                <div class="details-grid">
                    <div class="details-box">
                        <h5>Points Summary</h5>
                        <div class="details-list">
                            <div class="detail-row">
                                <span>Total Points</span>
                                <strong id="customerPoints">1240</strong>
                            </div>
                            <div class="detail-row">
                                <span>Last Purchase</span>
                                <strong id="customerLastPurchase">2026-05-12</strong>
                            </div>
                            <div class="detail-row">
                                <span>Total Visits</span>
                                <strong id="customerVisits">18</strong>
                            </div>
                        </div>
                    </div>

                    <div class="details-box">
                        <h5>Billing Action</h5>
                        <div class="action-note">
                            <i class="bi bi-lightning-charge"></i>
                            <p id="billingNote">Customer is eligible for member discount. Apply 10% discount before checkout.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="membership-panel result-panel hidden-panel" id="notFoundState">
                <div class="empty-state not-found">
                    <i class="bi bi-person-x"></i>
                    <h4>Customer Not Found</h4>
                    <p>No customer record found for this phone number. Continue billing as regular customer or create a new membership later.</p>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../js/cashier/sidebar.js"></script>
<script src="../../js/cashier/customer-membership.js"></script>
</body>
</html>
