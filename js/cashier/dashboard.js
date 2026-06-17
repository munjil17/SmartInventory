/* js/cashier/dashboard.js v2 */
document.addEventListener("DOMContentLoaded", function () {
    const salesChartCanvas = document.getElementById("salesChart");

    if (salesChartCanvas) {
        // Fallback to default if variables are somehow undefined
        const labels = typeof chartLabels !== 'undefined' ? chartLabels : ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
        const dataValues = typeof chartData !== 'undefined' ? chartData : [0, 0, 0, 0, 0, 0, 0];

        new Chart(salesChartCanvas, {
            type: "line",
            data: {
                labels: labels,
                datasets: [{
                    data: dataValues,
                    borderColor: "#FF7A3D",
                    backgroundColor: "rgba(255,122,61,.10)",
                    tension: 0.45,
                    fill: true,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    pointBackgroundColor: "#FF7A3D",
                    pointBorderColor: "#FF7A3D",
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('en-BD', { style: 'currency', currency: 'BDT' }).format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: "#AAB4C5",
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            color: "rgba(255,255,255,.05)"
                        }
                    },
                    y: {
                        ticks: {
                            color: "#AAB4C5",
                            font: {
                                size: 11
                            },
                            callback: function(value) {
                                return value;
                            }
                        },
                        grid: {
                            color: "rgba(255,255,255,.05)"
                        }
                    }
                }
            }
        });
    }
});