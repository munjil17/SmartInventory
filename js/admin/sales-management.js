document.addEventListener("DOMContentLoaded", function () {
    /*
    |--------------------------------------------------------------------------
    | Shared Utility Functions
    |--------------------------------------------------------------------------
    */
    function formatBDT(amount) {
        const value = Math.abs(Number(amount || 0));

        return "৳" + new Intl.NumberFormat("en-IN", {
            maximumFractionDigits: 0
        }).format(value);
    }

    function setText(id, value) {
        const element = document.getElementById(id);

        if (element) {
            element.textContent = value;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Profit & Loss Page Logic
    |--------------------------------------------------------------------------
    */
    const branchSelector = document.getElementById("branchSelector");

    if (branchSelector && Array.isArray(window.branchFinancialData)) {
        const branchFinancialData = window.branchFinancialData;

        function findBranch(branchId) {
            return branchFinancialData.find(function (branch) {
                return String(branch.id) === String(branchId);
            });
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

            const grossRevenue = Number(branch.grossRevenue || 0);
            const netRevenue = Number(branch.netRevenue || branch.revenue || 0);
            const stockCost = Number(branch.stockCost || 0);
            const employeeSalary = Number(branch.employeeSalary || 0);
            const otherCost = Number(branch.otherCost || 0);
            const profit = Number(branch.profit || (netRevenue - (stockCost + employeeSalary + otherCost)));
            const isProfit = profit >= 0;

            setText("summaryBranchName", branch.name || "Selected Branch");
            setText("grossRevenueValue", formatBDT(grossRevenue));
            setText("netRevenueValue", formatBDT(netRevenue));
            setText("stockCostValue", formatBDT(stockCost));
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
                    ${formatBDT(netRevenue)} - (${formatBDT(stockCost)} + ${formatBDT(employeeSalary)} + ${formatBDT(otherCost)})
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
    }

    /*
    |--------------------------------------------------------------------------
    | Branch Expenses Page Logic
    |--------------------------------------------------------------------------
    */
    const expenseFilterForm = document.getElementById("expenseFilterForm");

    if (expenseFilterForm) {
        const modeInput = document.getElementById("modeInput");
        const hiddenBranchId = document.getElementById("hiddenBranchId");
        const periodFilter = document.getElementById("periodFilter");
        const specificMonthInput = document.getElementById("specificMonthInput");
        const specificYearInput = document.getElementById("specificYearInput");
        const branchSelectorForKpi = document.getElementById("kpiBranchSelector");

        function submitExpenseFilter() {
            expenseFilterForm.submit();
        }

        function setToolbarSelectWidths() {
            const toolbar = document.querySelector(".expense-filter-panel");

            if (!toolbar) {
                return;
            }

            const inputs = toolbar.querySelectorAll("select.dark-input, input.dark-input");

            inputs.forEach(function (input) {
                input.style.width = "auto";
                input.style.minWidth = "150px";
                input.style.maxWidth = "260px";
                input.style.flex = "0 0 auto";
            });

            if (branchSelectorForKpi) {
                branchSelectorForKpi.style.minWidth = "230px";
                branchSelectorForKpi.style.maxWidth = "320px";
            }

            if (periodFilter) {
                periodFilter.style.minWidth = "150px";
                periodFilter.style.maxWidth = "180px";
            }

            const typeSelect = toolbar.querySelector('select[name="expense_type"]');

            if (typeSelect) {
                typeSelect.style.minWidth = "140px";
                typeSelect.style.maxWidth = "170px";
            }
        }

        function handlePeriodVisibility(shouldSubmit) {
            const period = periodFilter ? periodFilter.value : "this_month";

            if (specificMonthInput) {
                specificMonthInput.style.display = period === "specific_month" ? "" : "none";
            }

            if (specificYearInput) {
                specificYearInput.style.display = period === "specific_year" ? "" : "none";
            }

            if (shouldSubmit) {
                submitExpenseFilter();
            }
        }

        window.autoSubmitFilter = function () {
            submitExpenseFilter();
        };

        window.setModeAndSubmit = function (mode) {
            if (!modeInput) {
                return;
            }

            modeInput.value = mode;

            if (mode === "overall" && hiddenBranchId) {
                hiddenBranchId.value = "";
            }

            submitExpenseFilter();
        };

        window.syncBranchAndSubmit = function (branchId) {
            if (hiddenBranchId) {
                hiddenBranchId.value = branchId;
            }

            submitExpenseFilter();
        };

        window.handlePeriodChange = function () {
            handlePeriodVisibility(true);
        };

        if (periodFilter) {
            periodFilter.addEventListener("change", function () {
                handlePeriodVisibility(true);
            });
        }

        if (specificMonthInput) {
            specificMonthInput.addEventListener("change", function () {
                submitExpenseFilter();
            });
        }

        if (specificYearInput) {
            specificYearInput.addEventListener("change", function () {
                submitExpenseFilter();
            });
        }

        if (branchSelectorForKpi) {
            branchSelectorForKpi.addEventListener("change", function () {
                if (hiddenBranchId) {
                    hiddenBranchId.value = this.value;
                }

                submitExpenseFilter();
            });
        }

        const expenseTypeSelect = expenseFilterForm.querySelector('select[name="expense_type"]');

        if (expenseTypeSelect) {
            expenseTypeSelect.addEventListener("change", function () {
                submitExpenseFilter();
            });
        }

        handlePeriodVisibility(false);
        setToolbarSelectWidths();

        window.addEventListener("resize", setToolbarSelectWidths);
    }
});