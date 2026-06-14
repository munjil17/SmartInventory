<?php
$activePage = $activePage ?? '';
$baseUrl = '/SmartInventory/pages/admin';

$salesMenuOpen = in_array($activePage, [
    'sales-tracking-comparison',
    'profit-loss'
]);
?>

<div class="sidebar" id="sidebar">

    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="bi bi-stars"></i>
        </div>

        <div class="logo-text">
            <h2>Smart Inventory</h2>
            <p>Admin Panel</p>
        </div>
    </div>

    <div class="sidebar-menu">

        <a href="<?php echo $baseUrl; ?>/dashboard.php" class="menu-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/outlet/outlet-management.php" class="menu-item <?php echo $activePage === 'outlets' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-shop"></i>
                <span>Outlet Management</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/employee-management/employee-management.php" class="menu-item <?php echo $activePage === 'employees' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-people"></i>
                <span>Employee Management</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/supplier/supplier-management.php" class="menu-item <?php echo $activePage === 'suppliers' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-truck"></i>
                <span>Supplier Management</span>
            </div>
        </a>

        <?php
        $productMenuOpen = in_array($activePage, [
            'products',
            'categories'
        ]);
        ?>
        <div class="menu-dropdown <?php echo $productMenuOpen ? 'open' : ''; ?>">
            <button type="button" class="menu-item dropdown-btn <?php echo $productMenuOpen ? 'active' : ''; ?>">
                <div class="menu-left">
                    <i class="bi bi-box-seam"></i>
                    <span>Product Management</span>
                </div>
                <i class="bi bi-chevron-down dropdown-icon"></i>
            </button>

            <div class="submenu">
                <a href="<?php echo $baseUrl; ?>/product/product-management.php"
                   class="submenu-link <?php echo $activePage === 'products' ? 'active' : ''; ?>">
                    Products
                </a>

                <a href="<?php echo $baseUrl; ?>/product/category-management.php"
                   class="submenu-link <?php echo $activePage === 'categories' ? 'active' : ''; ?>">
                    Categories
                </a>
            </div>
        </div>

        <a href="<?php echo $baseUrl; ?>/stock/stock-management.php" class="menu-item <?php echo $activePage === 'stock' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-shop-window"></i>
                <span>Stock Management</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/customer/customer-management.php" class="menu-item <?php echo $activePage === 'customers' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-person-circle"></i>
                <span>Customer Management</span>
            </div>
        </a>

        <div class="menu-dropdown <?php echo $salesMenuOpen ? 'open' : ''; ?>">
            <button type="button" class="menu-item dropdown-btn <?php echo $salesMenuOpen ? 'active' : ''; ?>">
                <div class="menu-left">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Sales Management</span>
                </div>

                <i class="bi bi-chevron-down dropdown-icon"></i>
            </button>

            <div class="submenu">
                <a href="<?php echo $baseUrl; ?>/salesManagement/sales-tracking-comparison.php"
                   class="submenu-link <?php echo $activePage === 'sales-tracking-comparison' ? 'active' : ''; ?>">
                    Sales Tracking &amp; Comparison
                </a>

                <a href="<?php echo $baseUrl; ?>/salesManagement/profit-loss.php"
                   class="submenu-link <?php echo $activePage === 'profit-loss' ? 'active' : ''; ?>">
                    Profit &amp; Loss
                </a>
            </div>
        </div>

        <a href="<?php echo $baseUrl; ?>/billing/billing-reports.php" class="menu-item <?php echo $activePage === 'billing' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-receipt"></i>
                <span>Billing Reports</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/reports/reports-analytics.php" class="menu-item <?php echo $activePage === 'analytics' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-bar-chart-line"></i>
                <span>Reports &amp; Analytics</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/discount/discount-management.php" class="menu-item <?php echo $activePage === 'discount' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-percent"></i>
                <span>Discount Management</span>
            </div>
        </a>

        <a href="<?php echo $baseUrl; ?>/reorder/reorder-management.php" class="menu-item <?php echo $activePage === 'reorder' ? 'active' : ''; ?>">
            <div class="menu-left">
                <i class="bi bi-arrow-repeat"></i>
                <span>Reorder Management</span>
            </div>
        </a>

    </div>

    <div class="sidebar-bottom">
        <div class="profile-box">
            <div class="profile-avatar">
                <i class="bi bi-person"></i>
            </div>

            <div>
    <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></h4>
    <p><?php echo htmlspecialchars($_SESSION['user_role_label'] ?? 'User'); ?></p>
</div>
        </div>

        <a href="#" class="bottom-link">
            <i class="bi bi-gear"></i>
            <span>Settings</span>
        </a>

        <a href="/SmartInventory/auth/logout.php" class="bottom-link">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>

</div>
