document.addEventListener("DOMContentLoaded", function () {
    const data = window.analyticsReportData || {};

    function getCanvas(id) {
        const canvas = document.getElementById(id);
        return canvas ? canvas.getContext("2d") : null;
    }

    function formatBDT(value) {
        const amount = Number(value || 0);

        return "৳" + new Intl.NumberFormat("en-IN", {
            maximumFractionDigits: 0
        }).format(amount);
    }

    window.handleAnalyticsPeriodChange = function () {
        const period = document.getElementById("analyticsPeriod");
        const monthWrap = document.getElementById("specificMonthWrap");
        const yearWrap = document.getElementById("specificYearWrap");
        const form = document.getElementById("analyticsFilterForm");

        if (!period || !form) {
            return;
        }

        if (monthWrap) {
            monthWrap.style.display = period.value === "specific_month" ? "" : "none";
        }

        if (yearWrap) {
            yearWrap.style.display = period.value === "specific_year" ? "" : "none";
        }

        form.submit();
    };

    if (typeof Chart === "undefined") {
        return;
    }

    Chart.defaults.color = "#9fb1d7";
    Chart.defaults.borderColor = "rgba(159, 177, 215, 0.14)";
    Chart.defaults.font.family = "Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";

    const commonTooltip = {
        backgroundColor: "rgba(10, 17, 40, 0.96)",
        titleColor: "#ffffff",
        bodyColor: "#d9e6ff",
        borderColor: "rgba(34, 211, 238, 0.45)",
        borderWidth: 1,
        padding: 12,
        displayColors: true
    };

    /*
    |--------------------------------------------------------------------------
    | Sales Trend Line Chart
    |--------------------------------------------------------------------------
    */
    const trendCtx = getCanvas("salesTrendChart");

    if (trendCtx) {
        const labels = data.trendLabels || [];
        const values = data.trendValues || [];

        new Chart(trendCtx, {
            type: "line",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Revenue",
                        data: values,
                        borderColor: "#22d3ee",
                        backgroundColor: "rgba(34, 211, 238, 0.12)",
                        pointBackgroundColor: "#22d3ee",
                        pointBorderColor: "#22d3ee",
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
                        ...commonTooltip,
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
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Method Doughnut
    |--------------------------------------------------------------------------
    */
    const paymentCtx = getCanvas("paymentMethodChart");

    if (paymentCtx) {
        const labels = data.paymentLabels || [];
        const values = data.paymentCounts || [];

        new Chart(paymentCtx, {
            type: "doughnut",
            data: {
                labels: labels,
                datasets: [
                    {
                        data: values,
                        backgroundColor: [
                            "#22c55e",
                            "#ec4899",
                            "#fbbf24",
                            "#a855f7",
                            "#60a5fa",
                            "#22d3ee"
                        ],
                        borderColor: "rgba(31, 43, 76, 1)",
                        borderWidth: 4,
                        hoverOffset: 8
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "64%",
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            color: "#d9e6ff",
                            usePointStyle: true,
                            pointStyle: "circle",
                            padding: 18,
                            font: {
                                weight: "700"
                            }
                        }
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: function (context) {
                                return " " + context.label + ": " + context.parsed + " invoices";
                            }
                        }
                    }
                }
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Branch Revenue Bar Chart
    |--------------------------------------------------------------------------
    */
    const branchCtx = getCanvas("branchRevenueChart");

    if (branchCtx) {
        const labels = data.branchLabels || [];
        const values = data.branchRevenue || [];

        new Chart(branchCtx, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Revenue",
                        data: values,
                        backgroundColor: "rgba(34, 211, 238, 0.35)",
                        borderColor: "#22d3ee",
                        borderWidth: 1,
                        borderRadius: 10,
                        maxBarThickness: 44
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonTooltip,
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
                            display: false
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
    }

    /*
    |--------------------------------------------------------------------------
    | Category Sales Bar Chart
    |--------------------------------------------------------------------------
    */
    const categoryCtx = getCanvas("categorySalesChart");

    if (categoryCtx) {
        const labels = data.categoryLabels || [];
        const values = data.categoryRevenue || [];

        new Chart(categoryCtx, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [
                    {
                        label: "Category Revenue",
                        data: values,
                        backgroundColor: "rgba(96, 165, 250, 0.35)",
                        borderColor: "#60a5fa",
                        borderWidth: 1,
                        borderRadius: 10,
                        maxBarThickness: 44
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonTooltip,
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
                            display: false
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
    }
});