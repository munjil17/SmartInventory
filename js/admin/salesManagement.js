const branchFinancialData = [
    { name: "Dhaka", revenue: 850000, salary: 180000, otherCost: 120000 },
    { name: "Chattogram", revenue: 720000, salary: 145000, otherCost: 100000 },
    { name: "Rajshahi", revenue: 420000, salary: 140000, otherCost: 110000 },
    { name: "Mymensingh", revenue: 390000, salary: 115000, otherCost: 88000 },
    { name: "Sylhet", revenue: 380000, salary: 110000, otherCost: 95000 },
    { name: "Barishal", revenue: 310000, salary: 105000, otherCost: 90000 },
    { name: "Khulna", revenue: 280000, salary: 170000, otherCost: 140000 },
    { name: "Rangpur", revenue: 250000, salary: 140000, otherCost: 130000 }
];

function formatMoney(value) {
    return `৳${new Intl.NumberFormat("en-IN").format(Math.abs(value))}`;
}

function calculateProfit(branch) {
    return branch.revenue - (branch.salary + branch.otherCost);
}

function getRevenueSorted() {
    return [...branchFinancialData].sort((a, b) => b.revenue - a.revenue);
}

function getProfitSorted() {
    return [...branchFinancialData]
        .map(branch => ({ ...branch, profit: calculateProfit(branch) }))
        .filter(branch => branch.profit > 0)
        .sort((a, b) => b.profit - a.profit);
}

function getLossSorted() {
    return [...branchFinancialData]
        .map(branch => ({ ...branch, profit: calculateProfit(branch) }))
        .filter(branch => branch.profit < 0)
        .sort((a, b) => a.profit - b.profit);
}

function rankClassByType(type, index) {
    if (type === "revenue") return index === 0 ? "rank-gold" : "rank-blue";
    if (type === "profit") return "rank-green";
    return "rank-red";
}

function renderList(containerId, items, type, valueKey, labelText) {
    const container = document.getElementById(containerId);
    if (!container) return;

    container.innerHTML = items.map((item, index) => {
        const value = item[valueKey];
        const strongClass =
            type === "revenue" ? "revenue-text" :
            type === "profit" ? "profit-text" : "loss-text";

        return `
            <div class="rank-item">
                <div class="rank-left">
                    <span class="rank-number ${rankClassByType(type, index)}">${index + 1}</span>
                    <div class="branch-meta">
                        <i class="bi bi-building"></i>
                        <h3>${item.name}</h3>
                    </div>
                </div>

                <div class="rank-right">
                    <span>${labelText}</span>
                    <strong class="${strongClass}">${formatMoney(value)}</strong>
                </div>
            </div>
        `;
    }).join("");
}

function initSalesComparisonPage() {
    const revenueData = getRevenueSorted().slice(0, 5);
    const profitData = getProfitSorted().slice(0, 6);
    const lossData = getLossSorted().map(branch => ({
        ...branch,
        lossAmount: Math.abs(branch.profit)
    }));

    renderList("topRevenueList", revenueData, "revenue", "revenue", "NET REVENUE");
    renderList("bestProfitList", profitData, "profit", "profit", "PROFIT");
    renderList("lossList", lossData, "loss", "lossAmount", "LOSS");
}

function updateOverallProfitCard() {
    const totalProfit = branchFinancialData.reduce((sum, branch) => sum + calculateProfit(branch), 0);

    const overallProfitAmount = document.getElementById("overallProfitAmount");
    const overallProfitBadge = document.getElementById("overallProfitBadge");
    const overallProfitIcon = document.getElementById("overallProfitIcon");

    if (!overallProfitAmount || !overallProfitBadge || !overallProfitIcon) return;

    overallProfitAmount.textContent = formatMoney(totalProfit);

    if (totalProfit >= 0) {
        overallProfitBadge.className = "overview-badge positive";
        overallProfitBadge.innerHTML = `<i class="bi bi-graph-up-arrow"></i> Profit`;
        overallProfitIcon.className = "overview-icon positive";
        overallProfitIcon.innerHTML = `<i class="bi bi-graph-up-arrow"></i>`;
    } else {
        overallProfitBadge.className = "overview-badge negative";
        overallProfitBadge.innerHTML = `<i class="bi bi-graph-down-arrow"></i> Loss`;
        overallProfitIcon.className = "overview-icon negative";
        overallProfitIcon.innerHTML = `<i class="bi bi-graph-down-arrow"></i>`;
    }
}

function updateProfitLossSummary(branchName) {
    const selectedBranch = branchFinancialData.find(branch => branch.name === branchName);
    if (!selectedBranch) return;

    const profit = calculateProfit(selectedBranch);
    const isProfit = profit >= 0;

    document.getElementById("branchSummaryTitle").textContent = `${selectedBranch.name} - Financial Summary`;
    document.getElementById("netRevenueValue").textContent = formatMoney(selectedBranch.revenue);
    document.getElementById("salaryValue").textContent = formatMoney(selectedBranch.salary);
    document.getElementById("otherCostValue").textContent = formatMoney(selectedBranch.otherCost);

    const profitValue = document.getElementById("profitValue");
    const profitLabel = document.getElementById("profitLabel");
    const profitCardBox = document.getElementById("profitCardBox");
    const profitCardIcon = document.getElementById("profitCardIcon");
    const calculationText = document.getElementById("calculationText");

    profitValue.textContent = formatMoney(profit);
    profitValue.className = isProfit ? "positive-text" : "negative-text";
    profitLabel.textContent = isProfit ? "PROFIT" : "LOSS";

    profitCardBox.classList.toggle("negative", !isProfit);

    profitCardIcon.className = `summary-small-icon ${isProfit ? "green-icon" : "red-icon"}`;
    profitCardIcon.innerHTML = isProfit
        ? `<i class="bi bi-graph-up-arrow"></i>`
        : `<i class="bi bi-graph-down-arrow"></i>`;

    calculationText.innerHTML = `
        ${formatMoney(selectedBranch.revenue)} - (${formatMoney(selectedBranch.salary)} + ${formatMoney(selectedBranch.otherCost)})
        = <span class="${isProfit ? "calculation-highlight-profit" : "calculation-highlight-loss"}">
            ${formatMoney(profit)} (${isProfit ? "Profit" : "Loss"})
          </span>
    `;
}

function initProfitLossPage() {
    const branchSelect = document.getElementById("branchSelect");
    if (!branchSelect) return;

    branchSelect.innerHTML = branchFinancialData.map(branch =>
        `<option value="${branch.name}">${branch.name}</option>`
    ).join("");

    updateOverallProfitCard();
    updateProfitLossSummary(branchFinancialData[0].name);

    branchSelect.addEventListener("change", function () {
        updateProfitLossSummary(this.value);
    });
}

document.addEventListener("DOMContentLoaded", function () {
    if (document.getElementById("topRevenueList")) {
        initSalesComparisonPage();
    }

    if (document.getElementById("branchSelect")) {
        initProfitLossPage();
    }
});