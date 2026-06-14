const salesChartCanvas = document.getElementById("salesChart");

if (salesChartCanvas) {
    new Chart(salesChartCanvas, {
        type: "line",
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
            datasets: [{
                data: [2800, 3500, 3200, 4100, 3900, 5300, 4600],
                borderColor: "#FF7A3D",
                backgroundColor: "rgba(255,122,61,.10)",
                tension: 0.45,
                fill: false,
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