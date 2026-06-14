document.addEventListener("DOMContentLoaded", function () {
    const salesTabBtn = document.getElementById("salesTabBtn");
    const stockTabBtn = document.getElementById("stockTabBtn");
    const searchInput = document.getElementById("invoiceSearch");
    const branchFilter = document.getElementById("branchFilter");
    const tableBody = document.getElementById("invoiceTableBody");

    if (salesTabBtn) {
        salesTabBtn.addEventListener("click", function () {
            salesTabBtn.classList.add("active");
            if (stockTabBtn) stockTabBtn.classList.remove("active");
        });
    }

    if (stockTabBtn) {
        stockTabBtn.addEventListener("click", function () {
            stockTabBtn.classList.add("active");
            if (salesTabBtn) salesTabBtn.classList.remove("active");
        });
    }

    if (tableBody) {
        function filterRows() {
            const searchValue = searchInput ? searchInput.value.toLowerCase().trim() : "";
            const branchValue = branchFilter ? branchFilter.value.toLowerCase() : "all";
            const rows = tableBody.querySelectorAll("tr");

            rows.forEach(function (row) {
                const rowText = row.innerText.toLowerCase();
                const rowBranch = (row.getAttribute("data-branch") || "").toLowerCase();

                const matchesSearch = rowText.includes(searchValue);
                const matchesBranch = branchValue === "all" || rowBranch === branchValue;

                row.style.display = (matchesSearch && matchesBranch) ? "" : "none";
            });
        }

        if (searchInput) searchInput.addEventListener("input", filterRows);
        if (branchFilter) branchFilter.addEventListener("change", filterRows);
    }

    const lineChartCanvas = document.getElementById("weeklySalesChart");
    if (lineChartCanvas) {
        new Chart(lineChartCanvas, {
            type: "line",
            data: {
                labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
                datasets: [{
                    data: [4200, 5800, 4600, 7200, 6400, 9000, 7100],
                    borderColor: "#20d9ff",
                    backgroundColor: "rgba(32, 217, 255, 0.08)",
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
                    data: [2, 1, 1, 2],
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