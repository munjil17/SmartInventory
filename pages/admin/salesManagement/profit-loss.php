<?php
$activePage = 'profit-loss';
$pageTitle = 'Profit & Loss';
$pageParent = 'Sales Management';
$pageChild = 'Profit & Loss';

$allowed_roles = ['admin'];
$allowed_role = 'admin';

require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_indian_number($amount): string
{
    $amount = (float)$amount;
    $number = (string)(int)round(abs($amount));

    if (strlen($number) <= 3) {
        return $number;
    }

    $lastThree = substr($number, -3);
    $remaining = substr($number, 0, -3);
    $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

    return $remaining . ',' . $lastThree;
}

function format_bdt($amount): string
{
    return '৳' . format_indian_number($amount);
}

function fetch_branch_financials(mysqli $conn, string $filterMonth): array
{
    $sql = "
        SELECT
            o.id AS outlet_id,
            o.outlet_name,
            o.outlet_code,
            o.city,

            COALESCE(revenue_data.gross_revenue, 0) AS gross_revenue,
            COALESCE(revenue_data.net_revenue, 0) AS net_revenue,
            COALESCE(revenue_data.stock_cost, 0) AS stock_cost,
            COALESCE(expense_data.other_cost, 0) AS other_cost,

            COALESCE((
                SELECT SUM(e.salary)
                FROM employees e
                WHERE e.status = 'active'
                  AND (
                        e.assigned_branch = o.outlet_code
                        OR e.assigned_branch = o.outlet_name
                        OR e.assigned_branch = CAST(o.id AS CHAR)
                      )
            ), 0) AS employee_salary

        FROM outlets o

        LEFT JOIN (
            SELECT
                i.outlet_id,

                SUM(COALESCE(i.total_amount, 0)) AS gross_revenue,

                SUM(
                    GREATEST(
                        COALESCE(i.subtotal_amount, 0) - COALESCE(i.discount_amount, 0),
                        0
                    )
                ) AS net_revenue,

                SUM(COALESCE(item_cost.stock_cost, 0)) AS stock_cost

            FROM sales_invoices i

            LEFT JOIN (
                SELECT
                    si.invoice_id,
                    SUM(COALESCE(si.unit_cost_price, 0) * COALESCE(si.quantity, 0)) AS stock_cost
                FROM sales_items si
                GROUP BY si.invoice_id
            ) item_cost
                ON item_cost.invoice_id = i.invoice_id

            WHERE (i.invoice_status IS NULL OR i.invoice_status <> 'Cancelled')
              AND DATE_FORMAT(i.invoice_date, '%Y-%m') = ?

            GROUP BY i.outlet_id
        ) revenue_data
            ON revenue_data.outlet_id = o.id

        LEFT JOIN (
            SELECT
                outlet_id,
                SUM(amount) AS other_cost
            FROM branch_expenses
            WHERE expense_type IN ('Rent', 'Utility', 'Transport', 'Maintenance', 'Other')
              AND DATE_FORMAT(expense_date, '%Y-%m') = ?
            GROUP BY outlet_id
        ) expense_data
            ON expense_data.outlet_id = o.id

        WHERE o.status = 'Active'
        ORDER BY o.outlet_name ASC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, "ss", $filterMonth, $filterMonth);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $branches = [];

    if (!$result) {
        mysqli_stmt_close($stmt);
        return $branches;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $grossRevenue = (float)$row['gross_revenue'];
        $netRevenue = (float)$row['net_revenue'];
        $stockCost = (float)$row['stock_cost'];
        $employeeSalary = (float)$row['employee_salary'];
        $otherCost = (float)$row['other_cost'];

        $profit = $netRevenue - ($stockCost + $employeeSalary + $otherCost);

        $branches[] = [
            'id' => (int)$row['outlet_id'],
            'name' => $row['outlet_name'],
            'code' => $row['outlet_code'],
            'city' => $row['city'],

            'grossRevenue' => $grossRevenue,
            'netRevenue' => $netRevenue,

            // revenue is kept for backward compatibility with old JS
            'revenue' => $netRevenue,

            'stockCost' => $stockCost,
            'employeeSalary' => $employeeSalary,
            'otherCost' => $otherCost,
            'profit' => $profit,
        ];
    }

    mysqli_stmt_close($stmt);

    return $branches;
}

$filterMonth = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $filterMonth = date('Y-m');
}

$branchFinancialData = fetch_branch_financials($conn, $filterMonth);

$selectedBranch = $branchFinancialData[0] ?? [
    'id' => 0,
    'name' => 'No Branch',
    'code' => '',
    'city' => '',
    'grossRevenue' => 0,
    'netRevenue' => 0,
    'revenue' => 0,
    'stockCost' => 0,
    'employeeSalary' => 0,
    'otherCost' => 0,
    'profit' => 0,
];

$overallProfit = array_reduce($branchFinancialData, function ($sum, $branch) {
    return $sum + (float)$branch['profit'];
}, 0);

$isOverallProfit = $overallProfit >= 0;
$isSelectedProfit = $selectedBranch['profit'] >= 0;

$profitLabel = $isSelectedProfit ? 'PROFIT' : 'LOSS';
$overallLabel = $isOverallProfit ? 'TOTAL OVERALL PROFIT' : 'TOTAL OVERALL LOSS';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/sales-management.css?v=16">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content sales-page">

            <div class="sales-page-head d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1>Profit &amp; Loss</h1>
                    <p>Sales Management <span>&gt;</span> Profit &amp; Loss</p>
                </div>

                <form method="GET" action="" class="d-flex align-items-center gap-2">
                    <label for="month" class="text-muted small mb-0 fw-bold">MONTH:</label>
                    <input type="month"
                           name="month"
                           id="month"
                           class="form-control form-control-sm dark-input"
                           style="width: auto; background: var(--card-bg); color: #fff; border: 1px solid #22d3ee;"
                           value="<?php echo h($filterMonth); ?>"
                           onchange="this.form.submit()">
                </form>
            </div>

            <div class="overall-profit-card">
                <div class="overall-profit-left">
                    <span class="overall-label" id="overallProfitLabel">
                        <?php echo h($overallLabel); ?>
                    </span>

                    <div class="overall-profit-value-row">
                        <h2 id="overallProfitValue">
                            <?php echo format_bdt($overallProfit); ?>
                        </h2>

                        <span id="overallProfitBadge" class="overall-profit-badge <?php echo $isOverallProfit ? 'positive' : 'negative'; ?>">
                            <i class="bi <?php echo $isOverallProfit ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow'; ?>"></i>
                            <?php echo $isOverallProfit ? 'Profit' : 'Loss'; ?>
                        </span>
                    </div>

                    <p>All branches combined</p>
                </div>

                <div id="overallProfitIcon" class="overall-profit-icon <?php echo $isOverallProfit ? 'positive' : 'negative'; ?>">
                    <i class="bi <?php echo $isOverallProfit ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow'; ?>"></i>
                </div>
            </div>

            <div class="branch-select-section">
                <label for="branchSelector">SELECT BRANCH</label>

                <div class="branch-select-wrap">
                    <select id="branchSelector" class="financial-select" <?php echo empty($branchFinancialData) ? 'disabled' : ''; ?>>
                        <?php if (!empty($branchFinancialData)) { ?>
                            <?php foreach ($branchFinancialData as $branch) { ?>
                                <option value="<?php echo (int)$branch['id']; ?>">
                                    <?php echo h($branch['name']); ?>
                                    <?php echo !empty($branch['city']) ? ' - ' . h($branch['city']) : ''; ?>
                                </option>
                            <?php } ?>
                        <?php } else { ?>
                            <option value="">No active branch found</option>
                        <?php } ?>
                    </select>

                    <i class="bi bi-chevron-down"></i>
                </div>
            </div>

            <div class="financial-summary-panel">
                <div class="financial-summary-header">
                    <i class="bi bi-buildings"></i>
                    <h3>
                        <span id="summaryBranchName"><?php echo h($selectedBranch['name']); ?></span>
                        - Financial Summary
                    </h3>
                </div>

                <div class="financial-grid">
                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon revenue-icon-card">
                                <i class="bi bi-receipt"></i>
                            </div>

                            <div>
                                <small>GROSS REVENUE</small>
                                <h4 id="grossRevenueValue"><?php echo format_bdt($selectedBranch['grossRevenue']); ?></h4>
                            </div>
                        </div>

                        <p>Total invoice amount</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon revenue-icon-card">
                                <i class="bi bi-currency-dollar"></i>
                            </div>

                            <div>
                                <small>NET REVENUE</small>
                                <h4 id="netRevenueValue"><?php echo format_bdt($selectedBranch['netRevenue']); ?></h4>
                            </div>
                        </div>

                        <p>Subtotal - Discount</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon cost-icon-card">
                                <i class="bi bi-box-seam"></i>
                            </div>

                            <div>
                                <small>STOCK COST</small>
                                <h4 id="stockCostValue"><?php echo format_bdt($selectedBranch['stockCost']); ?></h4>
                            </div>
                        </div>

                        <p>Total cost of sold products</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon salary-icon-card">
                                <i class="bi bi-people"></i>
                            </div>

                            <div>
                                <small>EMPLOYEE SALARY</small>
                                <h4 id="employeeSalaryValue"><?php echo format_bdt($selectedBranch['employeeSalary']); ?></h4>
                            </div>
                        </div>

                        <p>Total active staff salaries</p>
                    </div>

                    <div class="financial-card">
                        <div class="financial-card-top">
                            <div class="financial-icon cost-icon-card">
                                <i class="bi bi-wallet2"></i>
                            </div>

                            <div>
                                <small>OTHER COST</small>
                                <h4 id="otherCostValue"><?php echo format_bdt($selectedBranch['otherCost']); ?></h4>
                            </div>
                        </div>

                        <p>Rent, utility, transport, maintenance, other</p>
                    </div>

                    <div id="profitCardBox" class="financial-card profit-highlight-card <?php echo $isSelectedProfit ? '' : 'negative'; ?>">
                        <div class="financial-card-top">
                            <div id="profitCardIcon" class="financial-icon <?php echo $isSelectedProfit ? 'profit-icon-card' : 'loss-icon-card'; ?>">
                                <i class="bi <?php echo $isSelectedProfit ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow'; ?>"></i>
                            </div>

                            <div>
                                <small id="profitLabel"><?php echo h($profitLabel); ?></small>
                                <h4 id="profitValue" class="<?php echo $isSelectedProfit ? 'positive-text' : 'negative-text'; ?>">
                                    <?php echo format_bdt($selectedBranch['profit']); ?>
                                </h4>
                            </div>
                        </div>

                        <p id="profitText">Net Revenue - (Stock Cost + Employee Salary + Other Cost)</p>
                    </div>
                </div>

                <div class="calculation-box">
                    <h5>Calculation:</h5>

                    <p id="calculationText">
                        <?php echo format_bdt($selectedBranch['netRevenue']); ?>
                        -
                        (
                        <?php echo format_bdt($selectedBranch['stockCost']); ?>
                        +
                        <?php echo format_bdt($selectedBranch['employeeSalary']); ?>
                        +
                        <?php echo format_bdt($selectedBranch['otherCost']); ?>
                        )
                        =
                        <span class="<?php echo $isSelectedProfit ? 'calculation-highlight-profit' : 'calculation-highlight-loss'; ?>">
                            <?php echo format_bdt($selectedBranch['profit']); ?>
                            (<?php echo $isSelectedProfit ? 'Profit' : 'Loss'; ?>)
                        </span>
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
window.branchFinancialData = <?php echo json_encode($branchFinancialData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/sales-management.js?v=16"></script>
</body>
</html>