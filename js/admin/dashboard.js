const salesChartCanvas = document.getElementById("salesChart");

if (salesChartCanvas) {
    new Chart(salesChartCanvas, {
        type: "line",
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
            datasets: [{
                data: [4200, 5800, 4600, 7200, 6400, 9000, 7100],
                borderColor: "#20C7E8",
                backgroundColor: "rgba(32,199,232,.10)",
                tension: 0.45,
                fill: false,
                pointRadius: 4,
                pointHoverRadius: 5,
                pointBackgroundColor: "#20C7E8",
                pointBorderColor: "#20C7E8",
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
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

const branchChartCanvas = document.getElementById("branchChart");

if (branchChartCanvas) {
    new Chart(branchChartCanvas, {
        type: "bar",
        data: {
            labels: ["Downtown", "Mall", "Airport", "Suburb"],
            datasets: [{
                data: [45000, 62000, 38000, 51000],
                backgroundColor: "#20C7E8",
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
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