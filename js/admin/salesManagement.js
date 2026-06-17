document.addEventListener("DOMContentLoaded", function () {
    const branchSelector = document.getElementById("branchSelector");

    if (!branchSelector || !Array.isArray(window.branchFinancialData)) {
        return;
    }

    const branchFinancialData = window.branchFinancialData;

    function formatBDT(amount) {
        const value = Math.abs(Number(amount || 0));
        return "৳" + new Intl.NumberFormat("en-IN", {
            maximumFractionDigits: 0
        }).format(value);
    }

    function findBranch(branchId) {
        return branchFinancialData.find(function (branch) {
            return String(branch.id) === String(branchId);
        });
    }

    function setText(id, value) {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    }

    function updateOverallProfitCard() {
        const totalProfit = branchFinancialData.reduce(function (sum, branch) {
            return sum + Number(branch.profit || 0);
        }, 0);

        const isProfit = totalProfit >= 0;
        const overallProfitLabel = document.getElementById("overallProfitLabel");
        const overallProfitValue = document.getElementById("overallProfitValue");
        const overallProfitBadge = document.getElementById("overallProfitBadge");
        const overallProfitIcon = document.getElementById("overallProfitIcon");

        if (overallProfitLabel) {
            overallProfitLabel.textContent = isProfit ? "TOTAL OVERALL PROFIT" : "TOTAL OVERALL LOSS";
        }

        if (overallProfitValue) {
            overallProfitValue.textContent = formatBDT(totalProfit);
        }

        if (overallProfitBadge) {
            overallProfitBadge.className = "overall-profit-badge " + (isProfit ? "positive" : "negative");
            overallProfitBadge.innerHTML = `
                <i class="bi ${isProfit ? "bi-graph-up-arrow" : "bi-graph-down-arrow"}"></i>
                ${isProfit ? "Profit" : "Loss"}
            `;
        }

        if (overallProfitIcon) {
            overallProfitIcon.className = "overall-profit-icon " + (isProfit ? "positive" : "negative");
            overallProfitIcon.innerHTML = `<i class="bi ${isProfit ? "bi-graph-up-arrow" : "bi-graph-down-arrow"}"></i>`;
        }
    }

    function updateFinancialSummary(branchId) {
        const branch = findBranch(branchId);

        if (!branch) {
            return;
        }

        const revenue = Number(branch.revenue || 0);
        const employeeSalary = Number(branch.employeeSalary || 0);
        const otherCost = Number(branch.otherCost || 0);
        const profit = Number(branch.profit || (revenue - (employeeSalary + otherCost)));
        const isProfit = profit >= 0;

        setText("summaryBranchName", branch.name || "Selected Branch");
        setText("netRevenueValue", formatBDT(revenue));
        setText("employeeSalaryValue", formatBDT(employeeSalary));
        setText("otherCostValue", formatBDT(otherCost));
        setText("profitLabel", isProfit ? "PROFIT" : "LOSS");

        const profitValue = document.getElementById("profitValue");
        if (profitValue) {
            profitValue.textContent = formatBDT(profit);
            profitValue.className = isProfit ? "positive-text" : "negative-text";
        }

        const profitCardBox = document.getElementById("profitCardBox");
        if (profitCardBox) {
            profitCardBox.className = "financial-card profit-highlight-card " + (isProfit ? "" : "negative");
        }

        const profitCardIcon = document.getElementById("profitCardIcon");
        if (profitCardIcon) {
            profitCardIcon.className = "financial-icon " + (isProfit ? "profit-icon-card" : "loss-icon-card");
            profitCardIcon.innerHTML = `<i class="bi ${isProfit ? "bi-graph-up-arrow" : "bi-graph-down-arrow"}"></i>`;
        }

        const calculationText = document.getElementById("calculationText");
        if (calculationText) {
            calculationText.innerHTML = `
                ${formatBDT(revenue)} - (${formatBDT(employeeSalary)} + ${formatBDT(otherCost)})
                =
                <span class="${isProfit ? "calculation-highlight-profit" : "calculation-highlight-loss"}">
                    ${formatBDT(profit)} (${isProfit ? "Profit" : "Loss"})
                </span>
            `;
        }
    }

    updateOverallProfitCard();

    if (branchFinancialData.length > 0) {
        updateFinancialSummary(branchSelector.value || branchFinancialData[0].id);
    }

    branchSelector.addEventListener("change", function () {
        updateFinancialSummary(this.value);
    });
});