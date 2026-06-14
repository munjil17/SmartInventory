document.addEventListener("DOMContentLoaded", function () {
    const branchSelector = document.getElementById("branchSelector");

    if (!branchSelector) return;

    const financialData = {
        "Dhaka": {
            netRevenue: 850000,
            employeeSalary: 180000,
            otherCost: 120000
        },
        "Chattogram": {
            netRevenue: 720000,
            employeeSalary: 150000,
            otherCost: 95000
        },
        "Rajshahi": {
            netRevenue: 420000,
            employeeSalary: 130000,
            otherCost: 120000
        },
        "Sylhet": {
            netRevenue: 380000,
            employeeSalary: 110000,
            otherCost: 95000
        },
        "Mymensingh": {
            netRevenue: 390000,
            employeeSalary: 110000,
            otherCost: 93000
        },
        "Barishal": {
            netRevenue: 310000,
            employeeSalary: 100000,
            otherCost: 95000
        },
        "Khulna": {
            netRevenue: 260000,
            employeeSalary: 150000,
            otherCost: 140000
        },
        "Rangpur": {
            netRevenue: 240000,
            employeeSalary: 130000,
            otherCost: 130000
        }
    };

    function formatBDT(amount) {
        return "৳" + Number(amount).toLocaleString("en-IN");
    }

    function updateFinancialSummary(branchName) {
        const data = financialData[branchName];
        if (!data) return;

        const profit = data.netRevenue - (data.employeeSalary + data.otherCost);
        const profitLabel = profit >= 0 ? "Profit" : "Loss";

        const summaryBranchName = document.getElementById("summaryBranchName");
        const netRevenueValue = document.getElementById("netRevenueValue");
        const employeeSalaryValue = document.getElementById("employeeSalaryValue");
        const otherCostValue = document.getElementById("otherCostValue");
        const profitValue = document.getElementById("profitValue");
        const calculationText = document.getElementById("calculationText");

        if (summaryBranchName) summaryBranchName.textContent = branchName;
        if (netRevenueValue) netRevenueValue.textContent = formatBDT(data.netRevenue);
        if (employeeSalaryValue) employeeSalaryValue.textContent = formatBDT(data.employeeSalary);
        if (otherCostValue) otherCostValue.textContent = formatBDT(data.otherCost);
        if (profitValue) profitValue.textContent = formatBDT(Math.abs(profit));
        if (calculationText) {
            calculationText.textContent =
                `${formatBDT(data.netRevenue)} - (${formatBDT(data.employeeSalary)} + ${formatBDT(data.otherCost)}) = ${formatBDT(Math.abs(profit))} (${profitLabel})`;
        }

        if (profitValue) {
            profitValue.style.color = profit >= 0 ? "#32e57d" : "#ff6262";
        }
    }

    updateFinancialSummary(branchSelector.value);

    branchSelector.addEventListener("change", function () {
        updateFinancialSummary(this.value);
    });
});