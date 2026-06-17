<?php
$activePage = $activePage ?? '';
$baseUrl = '/SmartInventory/pages/cashier';
?>

<div class="sidebar" id="sidebar">

    <div class="sidebar-logo">


        <div class="logo-text">
            <h2>Smart Inventory</h2>
            <p>Staff Panel</p>
        </div>
    </div>

    <div class="sidebar-menu">

        <a href="<?php echo $baseUrl; ?>/dashboard.php" class="menu-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-grid"></i>
                <span>Staff Dashboard</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/billing-invoices.php" class="menu-item <?php echo $activePage === 'billing' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-file-earmark-text"></i>
        <span>Billing &amp; Invoices</span>
    </div>
</a>

        <a href="<?php echo $baseUrl; ?>/stock-check-request.php" class="menu-item <?php echo $activePage === 'stock-check' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-box-seam"></i>
                <span>Stock Check &amp; Request</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/customer-membership.php" class="menu-item <?php echo $activePage === 'customer-membership' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-person-circle"></i>
                <span>Customer &amp; Membership</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/product-search-return.php" class="menu-item <?php echo $activePage === 'product-return' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-box-arrow-in-left"></i>
                <span>Product Search &amp; Return Request</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/report-history.php" class="menu-item <?php echo $activePage === 'report-history' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-clock-history"></i>
                <span>Report History</span>
            </div>
        </a>

    </div>

    <div class="sidebar-bottom">

        <div class="profile-box">
            <div class="profile-avatar">
                <i class="bi bi-person"></i>
            </div>

           <div>
    <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Cashier User'); ?></h4>
    <p><?php echo htmlspecialchars($_SESSION['user_role_label'] ?? 'Staff'); ?></p>
</div>
        </div>



        <a href="/SmartInventory/auth/logout.php" class="bottom-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>

    </div>

</div>
