/**
 * Student Budget Management - JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts if on dashboard
    if (document.getElementById('categoryChart')) {
        initializeCharts();
    }
    
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
    
    // Add transition styles to alerts
    alerts.forEach(alert => {
        alert.style.transition = 'all 0.3s ease';
    });
});

/**
 * Initialize Dashboard Charts
 */
function initializeCharts() {
    let categoryChart = null;
    let trendChart = null;
    
    // Fetch and render charts
    fetchChartData('month');
    
    // Period selector handler
    const periodSelect = document.getElementById('chartPeriod');
    if (periodSelect) {
        periodSelect.addEventListener('change', function() {
            fetchChartData(this.value);
        });
    }
    
    function fetchChartData(period) {
        fetch(`/student_budget/expenses/get_stats.php?period=${period}`)
            .then(response => response.json())
            .then(data => {
                renderCategoryChart(data.categories);
                renderTrendChart(data.trend);
            })
            .catch(error => {
                console.error('Error fetching chart data:', error);
            });
    }
    
    function renderCategoryChart(data) {
        const ctx = document.getElementById('categoryChart');
        
        if (!ctx) return;
        
        // Destroy existing chart
        if (categoryChart) {
            categoryChart.destroy();
        }
        
        // Show empty state if no data
        if (!data.labels || data.labels.length === 0) {
            ctx.parentElement.innerHTML = '<div class="empty-state"><p>No expense data yet</p></div>';
            return;
        }
        
        categoryChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.amounts,
                    backgroundColor: data.colors,
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const percentage = data.percentages[context.dataIndex];
                                return ` ${value.toFixed(2)} zł (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Render custom legend
        renderLegend(data);
    }
    
    function renderLegend(data) {
        const legendContainer = document.getElementById('chartLegend');
        if (!legendContainer) return;
        
        legendContainer.innerHTML = data.labels.map((label, i) => `
            <div class="legend-item">
                <span class="legend-color" style="background: ${data.colors[i]}"></span>
                <span>${label}: ${data.percentages[i]}%</span>
            </div>
        `).join('');
    }
    
    function renderTrendChart(data) {
        const ctx = document.getElementById('trendChart');
        
        if (!ctx) return;
        
        // Destroy existing chart
        if (trendChart) {
            trendChart.destroy();
        }
        
        // Show empty state if no data
        if (!data.labels || data.labels.length === 0) {
            ctx.parentElement.innerHTML = '<div class="empty-state"><p>No trend data yet</p></div>';
            return;
        }
        
        trendChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Expenses',
                    data: data.amounts,
                    backgroundColor: '#818cf8',
                    borderRadius: 6,
                    borderSkipped: false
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
                                return ' ' + context.raw.toFixed(2) + ' zł';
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
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6'
                        },
                        ticks: {
                            callback: function(value) {
                                return value + ' zł';
                            },
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });
    }
}

/**
 * Dark Mode Toggle (Optional Feature)
 */
function toggleDarkMode() {
    const html = document.documentElement;
    const isDark = html.getAttribute('data-theme') === 'dark';
    
    html.setAttribute('data-theme', isDark ? 'light' : 'dark');
    localStorage.setItem('theme', isDark ? 'light' : 'dark');
}

// Load saved theme preference
(function() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
})();
