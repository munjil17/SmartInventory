document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll(".report-tab");
    const panels = document.querySelectorAll(".report-panel-content");

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            const target = this.getAttribute("data-panel");

            tabs.forEach(function (btn) {
                btn.classList.remove("active");
            });

            panels.forEach(function (panel) {
                panel.classList.remove("active");
            });

            this.classList.add("active");

            const targetPanel = document.getElementById(target);
            if (targetPanel) {
                targetPanel.classList.add("active");
            }
        });
    });

    const invoiceSearch = document.getElementById("invoiceSearch");
    const salesRows = document.querySelectorAll("#salesInvoiceBody tr");

    function filterInvoices() {
        const searchValue = invoiceSearch ? invoiceSearch.value.toLowerCase().trim() : "";

        salesRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            row.style.display = rowText.includes(searchValue) ? "" : "none";
        });
    }

    if (invoiceSearch) {
        invoiceSearch.addEventListener("input", filterInvoices);
    }

    const stockSearch = document.getElementById("stockSearch");
    const stockStatusFilter = document.getElementById("stockStatusFilter");
    const stockRows = document.querySelectorAll("#stockReportBody tr");

    function filterStockRows() {
        const searchValue = stockSearch ? stockSearch.value.toLowerCase().trim() : "";
        const statusValue = stockStatusFilter ? stockStatusFilter.value.toLowerCase() : "all";

        stockRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const rowStatus = (row.getAttribute("data-status") || "").toLowerCase();

            const matchSearch = rowText.includes(searchValue);
            const matchStatus = statusValue === "all" || rowStatus === statusValue;

            row.style.display = (matchSearch && matchStatus) ? "" : "none";
        });
    }

    if (stockSearch) {
        stockSearch.addEventListener("input", filterStockRows);
    }

    if (stockStatusFilter) {
        stockStatusFilter.addEventListener("change", filterStockRows);
    }

    const lineChartCanvas = document.getElementById("weeklySalesChart");
    if (lineChartCanvas) {
        new Chart(lineChartCanvas, {
            type: "line",
            data: {
                labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
                datasets: [{
                    data: [3200, 4100, 3800, 5200, 4800, 6200, 5400],
                    borderColor: "#537df5",
                    backgroundColor: "rgba(83, 125, 245, 0.08)",
                    pointBackgroundColor: "#20d9ff",
                    pointBorderColor: "#20d9ff",
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    tension: 0.35,
                    fill: false,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        ticks: {
                            color: "#aab4c5",
                            font: { size: 12 }
                        },
                        grid: {
                            color: "rgba(255,255,255,0.06)"
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: "#aab4c5",
                            font: { size: 12 }
                        },
                        grid: {
                            color: "rgba(255,255,255,0.06)"
                        }
                    }
                }
            }
        });
    }

    const donutChartCanvas = document.getElementById("paymentMethodChart");
    if (donutChartCanvas) {
        new Chart(donutChartCanvas, {
            type: "doughnut",
            data: {
                labels: ["Cash", "bKash", "Nagad", "Card"],
                datasets: [{
                    data: [1, 1, 1, 1],
                    backgroundColor: ["#22c55e", "#f472b6", "#fbbf24", "#5b8cff"],
                    borderColor: "#243050",
                    borderWidth: 3,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "64%",
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
});