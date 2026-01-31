/**
 * Admin Dashboard JavaScript
 * Courier Management System
 * 
 * Handles charts, animations, and interactive dashboard features
 */

// ============================================
// ANIMATED COUNTER
// ============================================
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-count'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60 FPS
    let current = 0;

    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            element.textContent = target.toLocaleString();
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current).toLocaleString();
        }
    }, 16);
}

// Initialize counters when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Animate all stat values
    const statValues = document.querySelectorAll('.stat-value[data-count], .stat-value span[data-count]');
    
    // Use Intersection Observer for animation on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    statValues.forEach(element => {
        observer.observe(element);
    });
});

// ============================================
// REVENUE CHART (Line Chart)
// ============================================
if (document.getElementById('revenueChart')) {
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    
    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: revenueData.labels,
            datasets: [{
                label: 'Revenue (PKR)',
                data: revenueData.amounts,
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                borderColor: '#007BFF',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#007BFF',
                pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#0056b3',
                pointHoverBorderColor: '#FFFFFF',
                pointHoverBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: '#0E0E0E',
                        font: {
                            size: 13,
                            weight: '600'
                        },
                        padding: 15,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: '#0E0E0E',
                    titleColor: '#FFFFFF',
                    bodyColor: '#FFFFFF',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    },
                    callbacks: {
                        label: function(context) {
                            return 'Rs. ' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#6c757d',
                        font: {
                            size: 12
                        },
                        callback: function(value) {
                            return 'Rs. ' + value.toLocaleString();
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        color: '#6c757d',
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// ============================================
// STATUS CHART (Doughnut Chart)
// ============================================
if (document.getElementById('statusChart')) {
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    
    // Define colors for each status
    const statusColors = {
        'Pending': '#ffc107',
        'Picked Up': '#17a2b8',
        'In Transit': '#007BFF',
        'Out For Delivery': '#6c757d',
        'Delivered': '#28a745',
        'Cancelled': '#dc3545',
        'Returned': '#343a40'
    };
    
    // Generate colors array based on labels
    const backgroundColors = statusData.labels.map(label => {
        return statusColors[label] || '#007BFF';
    });
    
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusData.labels,
            datasets: [{
                data: statusData.counts,
                backgroundColor: backgroundColors,
                borderColor: '#FFFFFF',
                borderWidth: 3,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'right',
                    labels: {
                        color: '#0E0E0E',
                        font: {
                            size: 13,
                            weight: '600'
                        },
                        padding: 15,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    backgroundColor: '#0E0E0E',
                    titleColor: '#FFFFFF',
                    bodyColor: '#FFFFFF',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    },
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            },
            cutout: '65%',
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// ============================================
// TABLE ROW CLICK HANDLER
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const tableRows = document.querySelectorAll('.table-modern tbody tr');
    
    tableRows.forEach(row => {
        // Make entire row clickable (except action buttons)
        row.addEventListener('click', function(e) {
            // Don't trigger if clicking on action buttons
            if (!e.target.closest('.action-buttons')) {
                const viewButton = this.querySelector('.btn-action-view');
                if (viewButton) {
                    window.location.href = viewButton.href;
                }
            }
        });
        
        // Add pointer cursor
        row.style.cursor = 'pointer';
    });
});

// ============================================
// PROGRESS BAR ANIMATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-bar');
    
    const progressObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const bar = entry.target;
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
                progressObserver.unobserve(bar);
            }
        });
    }, { threshold: 0.5 });

    progressBars.forEach(bar => {
        progressObserver.observe(bar);
    });
});

// ============================================
// CARD HOVER EFFECTS
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s ease';
        });
    });
});

// ============================================
// REFRESH DATA FUNCTION (Optional)
// ============================================
function refreshDashboard() {
    // Show loading indicator
    const stats = document.querySelectorAll('.stat-value');
    stats.forEach(stat => {
        stat.style.opacity = '0.5';
    });
    
    // Reload the page to get fresh data
    setTimeout(() => {
        location.reload();
    }, 500);
}

// ============================================
// RESPONSIVE CHART HANDLING
// ============================================
window.addEventListener('resize', function() {
    // Charts automatically resize with Chart.js responsive option
    // This is just for any additional responsive handling
    const chartCards = document.querySelectorAll('.chart-card');
    
    if (window.innerWidth < 768) {
        // Mobile adjustments
        chartCards.forEach(card => {
            const canvas = card.querySelector('canvas');
            if (canvas) {
                canvas.style.maxHeight = '250px';
            }
        });
    }
});

// ============================================
// PRINT DASHBOARD FUNCTION
// ============================================
function printDashboard() {
    window.print();
}

// ============================================
// EXPORT DATA FUNCTIONS
// ============================================
function exportToCSV() {
    console.log('Export to CSV functionality - To be implemented');
    // This would typically make an AJAX call to a PHP script
    // that generates and downloads a CSV file
}

function exportToPDF() {
    console.log('Export to PDF functionality - To be implemented');
    // This would typically make an AJAX call to a PHP script
    // that generates and downloads a PDF file
}

// ============================================
// SEARCH/FILTER FUNCTIONALITY
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Add search functionality if search input exists
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('.table-modern tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }
});

// ============================================
// NOTIFICATION SYSTEM
// ============================================
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + N = New Courier
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'new-courier.php';
    }
    
    // Ctrl/Cmd + R = Refresh Dashboard
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        refreshDashboard();
    }
    
    // Ctrl/Cmd + P = Print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        printDashboard();
    }
});

// ============================================
// INITIALIZATION MESSAGE
// ============================================
console.log('🚀 Admin Dashboard loaded successfully!');
console.log('📊 Charts initialized with Chart.js');
console.log('✨ All animations ready');
