<?php
$activePage = 'employees';
$pageTitle = 'Employee Management';
$pageParent = 'Management';
$pageChild = 'Employees';

$allowed_role = "admin";
include(__DIR__ . "/../../../auth/session_check.php");
require_once(__DIR__ . "/../../../config.php");

$success_message = "";
$error_message = "";

/* =========================
   FLASH MESSAGE
========================= */
if (isset($_GET["success"])) {
    if ($_GET["success"] === "added") {
        $success_message = "Employee added successfully.";
    } elseif ($_GET["success"] === "updated") {
        $success_message = "Employee updated successfully.";
    } elseif ($_GET["success"] === "deleted") {
        $success_message = "Employee deleted successfully.";
    }
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "not_found") {
        $error_message = "Employee not found.";
    } elseif ($_GET["error"] === "delete_failed") {
        $error_message = "Failed to delete employee.";
    } else {
        $error_message = "Something went wrong.";
    }
}

/* =========================
   FETCH OUTLETS
========================= */
$outlet_options = [];
$outlet_sql = "SELECT outlet_code, outlet_name FROM outlets ORDER BY outlet_name ASC";
$outlet_result = mysqli_query($conn, $outlet_sql);

if ($outlet_result) {
    while ($outlet_row = mysqli_fetch_assoc($outlet_result)) {
        $outlet_options[] = $outlet_row;
    }
}

/* =========================
   KPI DATA
========================= */
$kpi_sql = "SELECT
                COUNT(*) AS total_employees,
                SUM(CASE WHEN LOWER(status) = 'active' THEN 1 ELSE 0 END) AS active_employees,
                SUM(CASE WHEN LOWER(designation) = 'manager' THEN 1 ELSE 0 END) AS total_managers,
                SUM(CASE WHEN LOWER(designation) <> 'manager' THEN 1 ELSE 0 END) AS staff_members
            FROM employees";
$kpi_result = mysqli_query($conn, $kpi_sql);
$kpi_data = mysqli_fetch_assoc($kpi_result);

$total_employees  = (int)($kpi_data['total_employees'] ?? 0);
$active_employees = (int)($kpi_data['active_employees'] ?? 0);
$total_managers   = (int)($kpi_data['total_managers'] ?? 0);
$staff_members    = (int)($kpi_data['staff_members'] ?? 0);

/* =========================
   EMPLOYEE LIST
========================= */
$employee_sql = "SELECT e.*, o.outlet_name, o.outlet_code
                 FROM employees e
                 LEFT JOIN outlets o ON e.assigned_branch = o.outlet_code
                 ORDER BY e.employee_id DESC";
$employee_result = mysqli_query($conn, $employee_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/employee-management.css?v=5">
</head>
<body>

<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content employee-page">

            <?php if (!empty($success_message)) { ?>
                <div class="alert alert-success mb-4"><?php echo $success_message; ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger mb-4"><?php echo $error_message; ?></div>
                <script>
                    if (window.history.replaceState) {
                        const cleanUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                        window.history.replaceState({}, document.title, cleanUrl);
                    }
                </script>
            <?php } ?>

            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-4 employee-kpi-row">

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Total Employees</h5>
                            <h2><?php echo $total_employees; ?></h2>
                            <p>All staff members</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-shield-check"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Active Employees</h5>
                            <h2><?php echo $active_employees; ?></h2>
                            <p>Currently working</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-briefcase"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Managers</h5>
                            <h2><?php echo $total_managers; ?></h2>
                            <p>Manager count</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-top">
                            <div class="kpi-icon">
                                <i class="bi bi-person"></i>
                            </div>
                        </div>
                        <div class="kpi-info">
                            <h5>Staff Members</h5>
                            <h2><?php echo $staff_members; ?></h2>
                            <p>Non-manager employees</p>
                        </div>
                    </div>
                </div>

            </div>

            <div class="management-panel mt-4">

                <div class="table-toolbar">
                    <div class="table-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="employeeSearch" placeholder="Search by name, email, or phone...">
                    </div>

                    <div class="custom-select" style="width: 170px;">
                        <div class="custom-select-trigger">
                            <span>All Roles</span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option selected" data-value="all">All Roles</div>
                            <div class="custom-select-option" data-value="manager">Manager</div>
                            <div class="custom-select-option" data-value="inventory officer">Inventory Officer</div>
                            <div class="custom-select-option" data-value="sales staff">Sales Staff</div>
                            <div class="custom-select-option" data-value="customer service executive">Customer Service Executive</div>
                            <div class="custom-select-option" data-value="account assistant">Account Assistant</div>
                            <div class="custom-select-option" data-value="security guard">Security Guard</div>
                            <div class="custom-select-option" data-value="cashier">Cashier</div>
                        </div>
                        <input type="hidden" id="roleFilter" value="all">
                    </div>

                    <div class="custom-select" style="width: 170px;">
                        <div class="custom-select-trigger">
                            <span>All Branches</span>
                            <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="custom-select-menu">
                            <div class="custom-select-option selected" data-value="all">All Branches</div>
                            <?php foreach ($outlet_options as $outlet) { ?>
                                <div class="custom-select-option" data-value="<?php echo strtolower(htmlspecialchars($outlet['outlet_name'])); ?>">
                                    <?php echo htmlspecialchars($outlet['outlet_name']); ?>
                                </div>
                            <?php } ?>
                        </div>
                        <input type="hidden" id="branchFilter" value="all">
                    </div>

                    <a href="add-employee.php" class="add-employee-btn text-decoration-none">
                        <i class="bi bi-person-plus"></i>
                        Add Employee
                    </a>
                </div>

                <div class="table-responsive employee-table-wrap">
                    <table class="table employee-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>EMPLOYEE</th>
                                <th>CONTACT</th>
                                <th>ROLE</th>
                                <th>BRANCH</th>
                                <th>JOIN DATE</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                            <?php if ($employee_result && mysqli_num_rows($employee_result) > 0) { ?>
                                <?php while ($employee = mysqli_fetch_assoc($employee_result)) {
                                    $designation_lower = strtolower($employee['designation']);
                                    $role_class = ($designation_lower === 'manager') ? 'role-badge-manager' : 'role-badge-staff';
                                    $status_class = (strtolower($employee['status']) === 'active') ? 'active-badge' : 'inactive-badge';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="employee-name-cell">
                                                <div class="employee-avatar">
                                                    <i class="bi bi-person"></i>
                                                </div>
                                                <div>
                                                    <h6><?php echo htmlspecialchars($employee['full_name']); ?></h6>
                                                    <p><?php echo htmlspecialchars($employee['emp_code']); ?></p>
                                                </div>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="contact-cell">
                                                <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($employee['email']); ?></p>
                                                <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($employee['phone_number']); ?></p>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="role-badge <?php echo $role_class; ?>">
                                                <?php echo htmlspecialchars($employee['designation']); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            if (!empty($employee['outlet_name'])) {
                                                echo htmlspecialchars($employee['outlet_name']);
                                            } else {
                                                echo htmlspecialchars($employee['assigned_branch']);
                                            }
                                            ?>
                                        </td>

                                        <td><?php echo htmlspecialchars($employee['joining_date']); ?></td>

                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst(strtolower(htmlspecialchars($employee['status']))); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="action-btn-group">
                                                <a class="icon-action-btn edit-btn text-decoration-none" href="update-employee.php?id=<?php echo (int)$employee['employee_id']; ?>">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <form action="delete-employee.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this employee?');" class="d-inline">
                                                    <input type="hidden" name="employee_id" value="<?php echo (int)$employee['employee_id']; ?>">
                                                    <button type="submit" class="icon-action-btn delete-btn">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-light">No employees found.</td>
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

<script>
document.addEventListener("DOMContentLoaded", function () {
    const employeeSearch = document.getElementById("employeeSearch");
    const roleFilter = document.getElementById("roleFilter");
    const branchFilter = document.getElementById("branchFilter");
    const tableBody = document.getElementById("employeeTableBody");

    function filterEmployees() {
        if (!tableBody) return;

        const searchValue = employeeSearch ? employeeSearch.value.toLowerCase() : "";
        const roleValue = roleFilter ? roleFilter.value.toLowerCase() : "all";
        const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";

        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(row => {
            const rowText = row.innerText.toLowerCase();
            const roleBadge = row.querySelector(".role-badge");
            const rowRole = roleBadge ? roleBadge.innerText.toLowerCase() : "";
            const branchCell = row.children[3];
            const rowBranch = branchCell ? branchCell.innerText.toLowerCase() : "";

            const matchesSearch = rowText.includes(searchValue);
            const matchesRole = roleValue === "all" || rowRole === roleValue;
            const matchesBranch = branchValue === "all" || rowBranch.includes(branchValue);

            row.style.display = (matchesSearch && matchesRole && matchesBranch) ? "" : "none";
        });
    }

    if (employeeSearch) employeeSearch.addEventListener("input", filterEmployees);
    if (roleFilter) roleFilter.addEventListener("change", filterEmployees);
    if (branchFilter) branchFilter.addEventListener("change", filterEmployees);

    /* Custom Select JS */
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.custom-select').forEach(function(cs) {
            if (!cs.contains(e.target)) cs.classList.remove('open');
        });
    });

    document.querySelectorAll('.custom-select-trigger').forEach(function(trigger) {
        trigger.addEventListener('click', function() {
            var parent = this.closest('.custom-select');
            var wasOpen = parent.classList.contains('open');
            document.querySelectorAll('.custom-select').forEach(function(cs) { cs.classList.remove('open'); });
            if (!wasOpen) parent.classList.add('open');
        });
    });

    document.querySelectorAll('.custom-select-option').forEach(function(opt) {
        opt.addEventListener('click', function() {
            var cs = this.closest('.custom-select');
            var span = cs.querySelector('.custom-select-trigger span');
            var hidden = cs.querySelector('input[type="hidden"]');
            cs.querySelectorAll('.custom-select-option').forEach(function(o) { o.classList.remove('selected'); });
            this.classList.add('selected');
            hidden.value = this.getAttribute('data-value');
            span.textContent = this.textContent.trim();
            cs.classList.remove('open');
            hidden.dispatchEvent(new Event('change'));
        });
    });
});
</script>

</body>
</html>