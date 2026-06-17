<?php
$activePage = 'sales-tracking-comparison';
$pageTitle = 'Sales Tracking & Comparison';
$pageParent = 'Sales Management';
$pageChild = 'Sales Tracking & Comparison';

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

function build_view_url(string $key, string $value): string
{
    $params = $_GET;
    $params[$key] = $value;

    return '?' . http_build_query($params);
}

function fetch_branch_financials(mysqli $conn): array
{
    $sql = "
        SELECT
            o.id AS outlet_id,
            o.outlet_name,
            o.outlet_code,
            o.city,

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
            GROUP BY i.outlet_id
        ) revenue_data
            ON revenue_data.outlet_id = o.id

        LEFT JOIN (
            SELECT
                outlet_id,
                SUM(amount) AS other_cost
            FROM branch_expenses
            WHERE expense_type IN ('Rent', 'Utility', 'Transport', 'Maintenance', 'Other')
            GROUP BY outlet_id
        ) expense_data
            ON expense_data.outlet_id = o.id

        WHERE o.status = 'Active'
        ORDER BY o.outlet_name ASC
    ";

    $result = mysqli_query($conn, $sql);
    $branches = [];

    if (!$result) {
        return $branches;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $netRevenue = (float)$row['net_revenue'];
        $stockCost = (float)$row['stock_cost'];
        $employeeSalary = (float)$row['employee_salary'];
        $otherCost = (float)$row['other_cost'];

        $profit = $netRevenue - ($stockCost + $employeeSalary + $otherCost);

        $branches[] = [
            'outlet_id' => (int)$row['outlet_id'],
            'outlet_name' => $row['outlet_name'],
            'outlet_code' => $row['outlet_code'],
            'city' => $row['city'],
            'net_revenue' => $netRevenue,
            'stock_cost' => $stockCost,
            'employee_salary' => $employeeSalary,
            'other_cost' => $otherCost,
            'profit' => $profit,
        ];
    }

    return $branches;
}

function render_rank_card(array $item, int $rank, string $type, bool $highlight = false): void
{
    $amount = 0;
    $label = '';
    $amountClass = '';
    $rankClass = '';
    $extraCardClass = '';

    if ($type === 'revenue') {
        $amount = $item['net_revenue'];
        $label = 'NET REVENUE';
        $amountClass = 'revenue-text';
        $rankClass = $rank === 1 ? 'rank-one' : '';
        $extraCardClass = $rank === 1 ? 'top-rank-card' : '';
    } elseif ($type === 'profit') {
        $amount = $item['profit'];
        $label = 'PROFIT';
        $amountClass = 'profit-text';
        $rankClass = 'profit-rank';
        $extraCardClass = $highlight ? 'profit-highlight' : '';
    } else {
        $amount = abs($item['profit']);
        $label = 'LOSS';
        $amountClass = 'loss-text';
        $rankClass = 'loss-rank';
        $extraCardClass = '';
    }

    $branchTitle = $item['outlet_name'];
    $branchSubTitle = trim(($item['outlet_code'] ?? '') . (!empty($item['city']) ? ' · ' . $item['city'] : ''));
    ?>
    <div class="branch-rank-card <?php echo h($extraCardClass); ?>">
        <div class="branch-rank-left">
            <span class="rank-circle <?php echo h($rankClass); ?>"><?php echo $rank; ?></span>
            <div class="branch-name-wrap">
                <i class="bi bi-buildings"></i>
                <span>
                    <?php echo h($branchTitle); ?>
                    <?php if ($branchSubTitle !== '') { ?>
                        <small class="branch-subtitle"><?php echo h($branchSubTitle); ?></small>
                    <?php } ?>
                </span>
            </div>
        </div>

        <div class="branch-amount <?php echo h($amountClass); ?>">
            <small><?php echo h($label); ?></small>
            <strong><?php echo format_bdt($amount); ?></strong>
        </div>
    </div>
    <?php
}

function render_view_footer(int $shownCount, int $totalCount, bool $isAll, string $paramName): void
{
    if ($totalCount <= 0) {
        return;
    }

    $targetMode = $isAll ? 'top' : 'all';
    $buttonText = $isAll ? 'Show Top 10' : 'View All';
    $url = build_view_url($paramName, $targetMode);
    ?>
    <div class="comparison-footer">
        <span>
            <?php if ($isAll) { ?>
                Showing all <?php echo $totalCount; ?> branches
            <?php } else { ?>
                Showing top <?php echo $shownCount; ?> of <?php echo $totalCount; ?> branches
            <?php } ?>
        </span>

        <a href="<?php echo h($url); ?>" class="view-all-btn">
            <?php echo h($buttonText); ?>
            <i class="bi <?php echo $isAll ? 'bi-arrow-up-short' : 'bi-arrow-right-short'; ?>"></i>
        </a>
    </div>
    <?php
}

$rankLimit = 10;

$revenueViewAll = ($_GET['revenue_view'] ?? 'top') === 'all';
$profitViewAll = ($_GET['profit_view'] ?? 'top') === 'all';
$lossViewAll = ($_GET['loss_view'] ?? 'top') === 'all';

$branchFinancials = fetch_branch_financials($conn);

/*
|--------------------------------------------------------------------------
| 1. Top Net Revenue Branches
|--------------------------------------------------------------------------
*/
$allRevenueBranches = $branchFinancials;

usort($allRevenueBranches, function ($a, $b) {
    return $b['net_revenue'] <=> $a['net_revenue'];
});

$topRevenueTotal = count($allRevenueBranches);
$topRevenueBranches = $revenueViewAll ? $allRevenueBranches : array_slice($allRevenueBranches, 0, $rankLimit);

/*
|--------------------------------------------------------------------------
| 2. Best Profitable Branches
|--------------------------------------------------------------------------
*/
$allProfitableBranches = array_values(array_filter($branchFinancials, function ($branch) {
    return (float)$branch['profit'] > 0;
}));

usort($allProfitableBranches, function ($a, $b) {
    return $b['profit'] <=> $a['profit'];
});

$profitableTotal = count($allProfitableBranches);
$bestProfitableBranches = $profitViewAll ? $allProfitableBranches : array_slice($allProfitableBranches, 0, $rankLimit);

/*
|--------------------------------------------------------------------------
| 3. Most Loss-Making Branches
|--------------------------------------------------------------------------
*/
$allLossMakingBranches = array_values(array_filter($branchFinancials, function ($branch) {
    return (float)$branch['profit'] < 0;
}));

usort($allLossMakingBranches, function ($a, $b) {
    return $a['profit'] <=> $b['profit'];
});

$lossTotal = count($allLossMakingBranches);
$lossMakingBranches = $lossViewAll ? $allLossMakingBranches : array_slice($allLossMakingBranches, 0, $rankLimit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Tracking & Comparison</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/sales-management.css?v=18">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content sales-page">

            <div class="sales-page-head">
                <h1>Sales Tracking &amp; Comparison</h1>
                <p>Sales Management <span>&gt;</span> Sales Tracking &amp; Comparison</p>
            </div>

            <div class="comparison-panel revenue-panel">
                <div class="comparison-header revenue-header">
                    <div class="comparison-icon revenue-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <h3>Top Net Revenue Branches</h3>
                        <p>
                            <?php echo $revenueViewAll ? 'All branches sorted by net revenue descending' : 'Top 10 branches sorted by highest net revenue'; ?>
                        </p>
                    </div>
                </div>

                <div class="comparison-body">
                    <?php if (!empty($topRevenueBranches)) { ?>
                        <?php foreach ($topRevenueBranches as $index => $item) { ?>
                            <?php render_rank_card($item, $index + 1, 'revenue'); ?>
                        <?php } ?>

                        <?php render_view_footer(count($topRevenueBranches), $topRevenueTotal, $revenueViewAll, 'revenue_view'); ?>
                    <?php } else { ?>
                        <div class="empty-financial-state">
                            <i class="bi bi-info-circle"></i>
                            <span>No active branch data found.</span>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="comparison-grid">
                <div class="comparison-panel profit-panel">
                    <div class="comparison-header profit-header">
                        <div class="comparison-icon profit-icon">
                            <i class="bi bi-award"></i>
                        </div>
                        <div>
                            <h3>Best Profitable Branches</h3>
                            <p>
                                <?php echo $profitViewAll ? 'All profitable branches sorted by highest profit' : 'Top 10 profitable branches sorted by highest profit'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="comparison-body">
                        <?php if (!empty($bestProfitableBranches)) { ?>
                            <?php foreach ($bestProfitableBranches as $index => $item) { ?>
                                <?php render_rank_card($item, $index + 1, 'profit', $index === 0); ?>
                            <?php } ?>

                            <?php render_view_footer(count($bestProfitableBranches), $profitableTotal, $profitViewAll, 'profit_view'); ?>
                        <?php } else { ?>
                            <div class="empty-financial-state">
                                <i class="bi bi-info-circle"></i>
                                <span>No profitable branch found yet.</span>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="comparison-panel loss-panel">
                    <div class="comparison-header loss-header">
                        <div class="comparison-icon loss-icon">
                            <i class="bi bi-graph-down-arrow"></i>
                        </div>
                        <div>
                            <h3>Most Loss-Making Branches</h3>
                            <p>
                                <?php echo $lossViewAll ? 'All loss-making branches sorted by biggest loss first' : 'Top 10 loss-making branches sorted by biggest loss first'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="comparison-body">
                        <?php if (!empty($lossMakingBranches)) { ?>
                            <?php foreach ($lossMakingBranches as $index => $item) { ?>
                                <?php render_rank_card($item, $index + 1, 'loss'); ?>
                            <?php } ?>

                            <?php render_view_footer(count($lossMakingBranches), $lossTotal, $lossViewAll, 'loss_view'); ?>
                        <?php } else { ?>
                            <div class="empty-financial-state">
                                <i class="bi bi-check-circle"></i>
                                <span>No loss-making branch found.</span>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/sales-management.js?v=18"></script>
</body>
</html>