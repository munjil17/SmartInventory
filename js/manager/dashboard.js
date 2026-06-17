document.addEventListener("DOMContentLoaded", function () {
    const chartData = window.managerDashboardChartData || {};
    const canvas = document.getElementById("managerSalesTrendChart");

    if (!canvas || typeof Chart === "undefined") {
        return;
    }

    const ctx = canvas.getContext("2d");

    Chart.defaults.color = "#9fb1d7";
    Chart.defaults.borderColor = "rgba(159, 177, 215, 0.14)";
    Chart.defaults.font.family = "Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";

    function formatBDT(value) {
        return "৳" + new Intl.NumberFormat("en-IN", {
            maximumFractionDigits: 0
        }).format(Number(value || 0));
    }

    new Chart(ctx, {
        type: "line",
        data: {
            labels: chartData.labels || [],
            datasets: [
                {
                    label: "Revenue",
                    data: chartData.values || [],
                    borderColor: "#38bdf8",
                    backgroundColor: "rgba(56, 189, 248, 0.12)",
                    pointBackgroundColor: "#38bdf8",
                    pointBorderColor: "#38bdf8",
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 3,
                    tension: 0.38,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: "index",
                intersect: false
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: "rgba(10, 17, 40, 0.96)",
                    titleColor: "#ffffff",
                    bodyColor: "#d9e6ff",
                    borderColor: "rgba(56, 189, 248, 0.45)",
                    borderWidth: 1,
                    padding: 12,
                    callbacks: {
                        label: function (context) {
                            return " Revenue: " + formatBDT(context.parsed.y);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        color: "rgba(159, 177, 215, 0.10)"
                    },
                    ticks: {
                        color: "#9fb1d7"
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: "rgba(159, 177, 215, 0.10)"
                    },
                    ticks: {
                        color: "#9fb1d7",
                        callback: function (value) {
                            return Number(value).toLocaleString("en-IN");
                        }
                    }
                }
            }
        }
    });
});