<?php
$activePage = $activePage ?? '';
$baseUrl = '/SmartInventory/pages/manager';
?>

<div class="sidebar" id="sidebar">

    <div class="sidebar-logo">
        <div class="logo-text">
            <h2>Smart Inventory</h2>
            <p>Manager Panel</p>
        </div>
    </div>

    <div class="sidebar-menu">

        <a href="<?php echo $baseUrl; ?>/dashboard.php" class="menu-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-grid"></i>
                <span>Branch Dashboard</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/product/product-management.php" class="menu-item <?php echo $activePage === 'products' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-box-seam"></i>
                <span>Product Management</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/branch-stock-management.php" class="menu-item <?php echo $activePage === 'branch-stock' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-file-earmark-text"></i>
        <span>Branch Stock Management</span>
    </div>
</a>

        <a href="<?php echo $baseUrl; ?>/reorder-requests.php" class="menu-item <?php echo $activePage === 'reorder' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-arrow-repeat"></i>
        <span>Reorder Requests</span>
    </div>
</a>

        <a href="<?php echo $baseUrl; ?>/product-review-returns.php" class="menu-item <?php echo $activePage === 'returns' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-box-seam"></i>
        <span>Product Review &amp; Returns</span>
    </div>
</a>

       <a href="<?php echo $baseUrl; ?>/branch-billing-monitor.php" class="menu-item <?php echo $activePage === 'billing' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-receipt"></i>
        <span>Branch Billing Monitor</span>
    </div>
</a>

       <a href="<?php echo $baseUrl; ?>/reports/reports-analytics.php" class="menu-item <?php echo $activePage === 'reports-analytics' ? 'active' : ''; ?>">
    <div class="menu-left">
        <i class="bi bi-bar-chart-line"></i>
        <span>Reports &amp; Analytics</span>
    </div>
</a>

    </div>

    <div class="sidebar-bottom">
        <div class="profile-box">
            <div class="profile-avatar">
                <i class="bi bi-person"></i>
            </div>

            <div>
    <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Manager User'); ?></h4>
    <p><?php echo htmlspecialchars($_SESSION['user_role_label'] ?? 'Branch Manager'); ?></p>
</div>
        </div>

        <a href="/SmartInventory/auth/logout.php" class="bottom-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>

</div>
