const salesChartCanvas = document.getElementById("salesChart");

if (salesChartCanvas) {
    new Chart(salesChartCanvas, {
        type: "line",
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
            datasets: [{
                data: [3200, 4100, 3800, 5200, 4800, 6200, 5400],
                borderColor: "#4F7DF3",
                backgroundColor: "rgba(79,125,243,.10)",
                tension: 0.45,
                fill: false,
                pointRadius: 4,
                pointHoverRadius: 5,
                pointBackgroundColor: "#4F7DF3",
                pointBorderColor: "#4F7DF3",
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