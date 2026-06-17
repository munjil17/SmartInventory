<?php
$activePage = 'branch-expenses';
$pageTitle = 'Branch Expenses';
$pageParent = 'Sales Management';
$pageChild = 'Branch Expenses';

$allowed_roles = ['admin'];
$allowed_role = 'admin';

require_once(__DIR__ . "/../../../config.php");
include(__DIR__ . "/../../../auth/session_check.php");

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_bdt($amount): string
{
    return '৳' . number_format((float)$amount, 2);
}

function empty_kpi(): array
{
    return [
        'Rent' => 0,
        'Utility' => 0,
        'Transport' => 0,
        'Maintenance' => 0,
        'Other' => 0,
        'Total' => 0,
    ];
}

function get_period_range(string $period, string $specificMonth, string $specificYear): array
{
    if ($period === 'last_month') {
        $start = new DateTime('first day of last month');
        $end = new DateTime('first day of this month');
        $label = 'Last Month';
    } elseif ($period === 'specific_month' && preg_match('/^\d{4}-\d{2}$/', $specificMonth)) {
        $start = DateTime::createFromFormat('Y-m-d', $specificMonth . '-01');
        $end = (clone $start)->modify('first day of next month');
        $label = $start->format('F Y');
    } elseif ($period === 'specific_year' && preg_match('/^\d{4}$/', $specificYear)) {
        $start = DateTime::createFromFormat('Y-m-d', $specificYear . '-01-01');
        $end = DateTime::createFromFormat('Y-m-d', ((int)$specificYear + 1) . '-01-01');
        $label = $specificYear;
    } else {
        $period = 'this_month';
        $start = new DateTime('first day of this month');
        $end = new DateTime('first day of next month');
        $label = 'This Month';
    }

    return [
        'period' => $period,
        'start' => $start->format('Y-m-d'),
        'end' => $end->format('Y-m-d'),
        'label' => $label,
    ];
}

function render_kpi_card(string $title, float $amount, string $icon, string $iconClass = 'cost-icon-card', bool $highlight = false): void
{
    ?>
    <div class="financial-card <?php echo $highlight ? 'profit-highlight-card' : ''; ?>">
        <div class="financial-card-top">
            <div class="financial-icon <?php echo h($iconClass); ?>">
                <i class="bi <?php echo h($icon); ?>"></i>
            </div>
            <div>
                <small><?php echo h($title); ?></small>
                <h4><?php echo format_bdt($amount); ?></h4>
            </div>
        </div>
    </div>
    <?php
}

$message = '';
$msgType = '';
$validTypes = ['Rent', 'Utility', 'Transport', 'Maintenance', 'Other'];

/*
|--------------------------------------------------------------------------
| Add Expense
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_expense') {
    $outletId = (int)($_POST['outlet_id'] ?? 0);
    $expenseType = $_POST['expense_type'] ?? '';
    $expenseTitle = trim($_POST['expense_title'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $expenseDate = $_POST['expense_date'] ?? '';

    if ($outletId <= 0) {
        $message = 'Please select a branch.';
        $msgType = 'danger';
    } elseif (!in_array($expenseType, $validTypes, true)) {
        $message = 'Invalid expense type.';
        $msgType = 'danger';
    } elseif ($expenseTitle === '') {
        $message = 'Expense title is required.';
        $msgType = 'danger';
    } elseif ($amount <= 0) {
        $message = 'Amount must be greater than zero.';
        $msgType = 'danger';
    } elseif ($expenseDate === '') {
        $message = 'Expense date is required.';
        $msgType = 'danger';
    } else {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO branch_expenses
                (outlet_id, expense_type, expense_title, amount, expense_date, recorded_by, notes, created_at, updated_at)
            VALUES
                (?, ?, ?, ?, ?, NULL, NULL, NOW(), NOW())
        ");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'issds', $outletId, $expenseType, $expenseTitle, $amount, $expenseDate);

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Expense added successfully.';
                $msgType = 'success';
            } else {
                $message = 'Failed to add expense.';
                $msgType = 'danger';
            }

            mysqli_stmt_close($stmt);
        } else {
            $message = 'Failed to prepare expense insert.';
            $msgType = 'danger';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fetch Active Outlets
|--------------------------------------------------------------------------
*/
$outlets = [];
$outletResult = mysqli_query($conn, "
    SELECT id, outlet_name, outlet_code, city
    FROM outlets
    WHERE status = 'Active'
    ORDER BY outlet_name ASC
");

if ($outletResult) {
    while ($row = mysqli_fetch_assoc($outletResult)) {
        $row['id'] = (int)$row['id'];
        $outlets[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/
$filterMode = ($_GET['mode'] ?? 'overall') === 'branch' ? 'branch' : 'overall';
$filterBranch = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : 0;
$filterPeriod = $_GET['period'] ?? 'this_month';
$filterSpecificMonth = $_GET['specific_month'] ?? date('Y-m');
$filterSpecificYear = $_GET['specific_year'] ?? date('Y');
$filterType = $_GET['expense_type'] ?? '';

if (!in_array($filterType, $validTypes, true)) {
    $filterType = '';
}

if ($filterMode === 'overall') {
    $filterBranch = 0;
}

$periodData = get_period_range($filterPeriod, $filterSpecificMonth, $filterSpecificYear);
$filterPeriod = $periodData['period'];
$periodStart = $periodData['start'];
$periodEnd = $periodData['end'];
$periodLabel = $periodData['label'];

/*
|--------------------------------------------------------------------------
| Fetch Expense Data for Selected Period
|--------------------------------------------------------------------------
*/
$overallKpi = empty_kpi();
$branchKpis = [];

foreach ($outlets as $outlet) {
    $branchKpis[$outlet['id']] = empty_kpi();
}

$expenseSql = "
    SELECT
        e.expense_id,
        e.outlet_id,
        e.expense_type,
        e.expense_title,
        e.amount,
        e.expense_date,
        o.outlet_name,
        'Admin' AS recorded_by_name
    FROM branch_expenses e
    LEFT JOIN outlets o ON o.id = e.outlet_id
    WHERE e.expense_type IN ('Rent', 'Utility', 'Transport', 'Maintenance', 'Other')
      AND e.expense_date >= ?
      AND e.expense_date < ?
    ORDER BY e.expense_date DESC, e.expense_id DESC
";

$stmt = mysqli_prepare($conn, $expenseSql);
$allExpenses = [];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ss', $periodStart, $periodEnd);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $row['outlet_id'] = (int)$row['outlet_id'];
        $row['amount'] = (float)$row['amount'];
        $allExpenses[] = $row;

        $type = $row['expense_type'];
        $amount = $row['amount'];
        $branchId = $row['outlet_id'];

        if (isset($overallKpi[$type])) {
            $overallKpi[$type] += $amount;
            $overallKpi['Total'] += $amount;
        }

        if (isset($branchKpis[$branchId]) && isset($branchKpis[$branchId][$type])) {
            $branchKpis[$branchId][$type] += $amount;
            $branchKpis[$branchId]['Total'] += $amount;
        }
    }

    mysqli_stmt_close($stmt);
}

/*
|--------------------------------------------------------------------------
| Display Expense List Based on Current Mode + Filters
|--------------------------------------------------------------------------
*/
$displayExpenses = array_values(array_filter($allExpenses, function ($expense) use ($filterMode, $filterBranch, $filterType) {
    if ($filterMode === 'branch') {
        if ($filterBranch <= 0) {
            return false;
        }

        if ((int)$expense['outlet_id'] !== $filterBranch) {
            return false;
        }
    }

    if ($filterType !== '' && $expense['expense_type'] !== $filterType) {
        return false;
    }

    return true;
}));

$selectedBranchKpi = ($filterBranch > 0 && isset($branchKpis[$filterBranch])) ? $branchKpis[$filterBranch] : empty_kpi();

$selectedBranchName = '';
foreach ($outlets as $outlet) {
    if ((int)$outlet['id'] === (int)$filterBranch) {
        $selectedBranchName = $outlet['outlet_name'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="../../../css/global/variables.css">
    <link rel="stylesheet" href="../../../css/admin/sidebar.css">
    <link rel="stylesheet" href="../../../css/admin/topbar.css">
    <link rel="stylesheet" href="../../../css/admin/dashboard.css">
    <link rel="stylesheet" href="../../../css/admin/sales-management.css?v=13">
</head>
<body>
<div class="dashboard-layout">
    <?php include("../../../includes/admin/sidebar.php"); ?>

    <div class="dashboard-main">
        <?php include("../../../includes/admin/topbar.php"); ?>

        <div class="dashboard-content sales-page branch-expense-page">

            <div class="sales-page-head">
                <h1><?php echo h($pageTitle); ?></h1>
                <p><?php echo h($pageParent); ?> <span>&gt;</span> <?php echo h($pageChild); ?></p>
            </div>

            <?php if ($message !== '') { ?>
                <div class="alert alert-<?php echo h($msgType); ?> alert-dismissible fade show" role="alert">
                    <?php echo h($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php } ?>

            <form method="GET" action="" id="expenseFilterForm" class="branch-expense-filter-form">
                <input type="hidden" name="mode" id="modeInput" value="<?php echo h($filterMode); ?>">
                <input type="hidden" name="branch_id" id="hiddenBranchId" value="<?php echo h($filterBranch); ?>">

                <div class="expense-toolbar-card">
                    <div class="summary-mode-selector">
                        <button type="button"
                                class="expense-mode-card <?php echo $filterMode === 'overall' ? 'active' : ''; ?>"
                                onclick="setModeAndSubmit('overall')">
                            <i class="bi bi-grid-1x2"></i>
                            <span>Overall</span>
                            <small>All branch expenses</small>
                        </button>

                        <button type="button"
                                class="expense-mode-card <?php echo $filterMode === 'branch' ? 'active' : ''; ?>"
                                onclick="setModeAndSubmit('branch')">
                            <i class="bi bi-building"></i>
                            <span>Branch Wise</span>
                            <small>Selected branch expenses</small>
                        </button>
                    </div>

                    <div class="expense-filter-panel">
                        <?php if ($filterMode === 'branch') { ?>
                            <select id="kpiBranchSelector" class="dark-input" onchange="syncBranchAndSubmit(this.value)">
                                <option value="">Select Branch</option>
                                <?php foreach ($outlets as $outlet) { ?>
                                    <option value="<?php echo (int)$outlet['id']; ?>" <?php echo (int)$filterBranch === (int)$outlet['id'] ? 'selected' : ''; ?>>
                                        <?php echo h($outlet['outlet_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        <?php } ?>

                        <select name="period" id="periodFilter" class="dark-input" onchange="handlePeriodChange()">
                            <option value="this_month" <?php echo $filterPeriod === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            <option value="last_month" <?php echo $filterPeriod === 'last_month' ? 'selected' : ''; ?>>Last Month</option>
                            <option value="specific_month" <?php echo $filterPeriod === 'specific_month' ? 'selected' : ''; ?>>Specific Month</option>
                            <option value="specific_year" <?php echo $filterPeriod === 'specific_year' ? 'selected' : ''; ?>>Specific Year</option>
                        </select>

                        <input type="month"
                               name="specific_month"
                               id="specificMonthInput"
                               class="dark-input"
                               value="<?php echo h($filterSpecificMonth); ?>"
                               style="<?php echo $filterPeriod === 'specific_month' ? '' : 'display:none;'; ?>"
                               onchange="autoSubmitFilter()">

                        <input type="number"
                               name="specific_year"
                               id="specificYearInput"
                               class="dark-input"
                               value="<?php echo h($filterSpecificYear); ?>"
                               min="2000"
                               max="2100"
                               placeholder="YYYY"
                               style="<?php echo $filterPeriod === 'specific_year' ? '' : 'display:none;'; ?>"
                               onchange="autoSubmitFilter()">

                        <select name="expense_type" class="dark-input" onchange="autoSubmitFilter()">
                            <option value="">All Types</option>
                            <?php foreach ($validTypes as $type) { ?>
                                <option value="<?php echo h($type); ?>" <?php echo $filterType === $type ? 'selected' : ''; ?>>
                                    <?php echo h($type); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <a href="branch-expenses.php" class="expense-reset-btn">Reset</a>
                    </div>
                </div>
            </form>

            <?php if ($filterMode === 'overall') { ?>
                <div class="expense-kpi-title">
                    <h3>Overall Expense Summary</h3>
                    <p><?php echo h($periodLabel); ?> · All Branches</p>
                </div>

                <div class="kpi-grid-6">
                    <?php render_kpi_card('TOTAL RENT', $overallKpi['Rent'], 'bi-building', 'cost-icon-card'); ?>
                    <?php render_kpi_card('TOTAL UTILITY', $overallKpi['Utility'], 'bi-lightning-charge', 'cost-icon-card'); ?>
                    <?php render_kpi_card('TOTAL TRANSPORT', $overallKpi['Transport'], 'bi-truck', 'cost-icon-card'); ?>
                    <?php render_kpi_card('TOTAL MAINTENANCE', $overallKpi['Maintenance'], 'bi-tools', 'cost-icon-card'); ?>
                    <?php render_kpi_card('TOTAL OTHER', $overallKpi['Other'], 'bi-three-dots', 'salary-icon-card'); ?>
                    <?php render_kpi_card('TOTAL EXPENSE', $overallKpi['Total'], 'bi-cash-stack', 'revenue-icon-card', true); ?>
                </div>
            <?php } else { ?>
                <div class="expense-kpi-title">
                    <h3>Branch Wise Expense Summary</h3>
                    <p>
                        <?php echo $selectedBranchName !== '' ? h($selectedBranchName) : 'Select a branch'; ?>
                        · <?php echo h($periodLabel); ?>
                    </p>
                </div>

                <?php if ($filterBranch > 0) { ?>
                    <div class="kpi-grid-6">
                        <?php render_kpi_card('TOTAL RENT', $selectedBranchKpi['Rent'], 'bi-building', 'cost-icon-card'); ?>
                        <?php render_kpi_card('TOTAL UTILITY', $selectedBranchKpi['Utility'], 'bi-lightning-charge', 'cost-icon-card'); ?>
                        <?php render_kpi_card('TOTAL TRANSPORT', $selectedBranchKpi['Transport'], 'bi-truck', 'cost-icon-card'); ?>
                        <?php render_kpi_card('TOTAL MAINTENANCE', $selectedBranchKpi['Maintenance'], 'bi-tools', 'cost-icon-card'); ?>
                        <?php render_kpi_card('TOTAL OTHER', $selectedBranchKpi['Other'], 'bi-three-dots', 'salary-icon-card'); ?>
                        <?php render_kpi_card('TOTAL EXPENSE', $selectedBranchKpi['Total'], 'bi-cash-stack', 'revenue-icon-card', true); ?>
                    </div>
                <?php } else { ?>
                    <div class="empty-financial-state mb-4">
                        <i class="bi bi-info-circle"></i>
                        <span>Please select a branch to view branch-wise KPI.</span>
                    </div>
                <?php } ?>
            <?php } ?>

            <div class="expense-form-wrap">
                <div class="admin-card expense-form-card">
                    <div class="card-header text-center">
                        <h5>Add New Expense</h5>
                    </div>

                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_expense">

                            <div class="expense-form-grid">
                                <div class="form-group">
                                    <label class="form-label">Branch / Outlet</label>
                                    <select name="outlet_id" class="dark-input" required>
                                        <option value="">Select Branch</option>
                                        <?php foreach ($outlets as $outlet) { ?>
                                            <option value="<?php echo (int)$outlet['id']; ?>">
                                                <?php echo h($outlet['outlet_name']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Expense Type</label>
                                    <select name="expense_type" class="dark-input" required>
                                        <option value="">Select Type</option>
                                        <?php foreach ($validTypes as $type) { ?>
                                            <option value="<?php echo h($type); ?>"><?php echo h($type); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="form-group form-span-2">
                                    <label class="form-label">Expense Title</label>
                                    <input type="text"
                                           name="expense_title"
                                           class="dark-input"
                                           placeholder="e.g., June Electricity Bill"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Amount</label>
                                    <input type="number"
                                           name="amount"
                                           class="dark-input"
                                           step="0.01"
                                           min="0.01"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Expense Date</label>
                                    <input type="date"
                                           name="expense_date"
                                           class="dark-input"
                                           value="<?php echo date('Y-m-d'); ?>"
                                           required>
                                </div>

                                <div class="form-span-2">
                                    <button type="submit" class="dark-btn">Save Expense</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="admin-card expense-list-card">
                <div class="card-header">
                    <div>
                        <h5>Expense List</h5>
                        <p><?php echo h($periodLabel); ?><?php echo $filterMode === 'branch' && $selectedBranchName !== '' ? ' · ' . h($selectedBranchName) : ''; ?></p>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table dark-table mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Branch</th>
                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Amount</th>
                                    <th>Recorded By</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($displayExpenses)) { ?>
                                    <?php foreach ($displayExpenses as $expense) { ?>
                                        <tr>
                                            <td><?php echo date('d M Y', strtotime($expense['expense_date'])); ?></td>
                                            <td><?php echo h($expense['outlet_name']); ?></td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo h($expense['expense_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo h($expense['expense_title']); ?></td>
                                            <td class="fw-bold"><?php echo format_bdt($expense['amount']); ?></td>
                                            <td>
                                                <small><?php echo h($expense['recorded_by_name'] ?: 'Admin'); ?></small>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">No expenses found.</td>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function autoSubmitFilter() {
    document.getElementById("expenseFilterForm").submit();
}

function setModeAndSubmit(mode) {
    const modeInput = document.getElementById("modeInput");
    const branchInput = document.getElementById("hiddenBranchId");

    modeInput.value = mode;

    if (mode === "overall") {
        branchInput.value = "";
    }

    autoSubmitFilter();
}

function syncBranchAndSubmit(branchId) {
    document.getElementById("hiddenBranchId").value = branchId;
    autoSubmitFilter();
}

function handlePeriodChange() {
    const period = document.getElementById("periodFilter").value;
    const monthInput = document.getElementById("specificMonthInput");
    const yearInput = document.getElementById("specificYearInput");

    monthInput.style.display = period === "specific_month" ? "" : "none";
    yearInput.style.display = period === "specific_year" ? "" : "none";

    autoSubmitFilter();
}
</script>

<script src="../../../js/admin/sidebar.js"></script>
<script src="../../../js/admin/sales-management.js?v=13"></script>
</body>
</html>