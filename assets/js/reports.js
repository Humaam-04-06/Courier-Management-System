/**
 * Admin Reports Page JavaScript
 * Interactive Features: Charts, DataTables, Export, Animations
 * Author: Courier Management System
 */

$(document).ready(function() {
    
    // ============================================
    // DATATABLE INITIALIZATION
    // ============================================
    if ($('#reportTable').length > 0) {
        $('#reportTable').DataTable({
            responsive: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [[0, 'asc']],
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "No entries available",
                infoFiltered: "(filtered from _MAX_ total entries)",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Prev"
                }
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
            initComplete: function() {
                console.log('DataTable initialized successfully');
            }
        });
    }
    
    // ============================================
    // ANIMATED COUNTER FOR STATISTICS
    // ============================================
    function animateCounter(element) {
        const target = parseInt(element.getAttribute('data-target').replace(/,/g, ''));
        const duration = 2000; // 2 seconds
        const increment = target / (duration / 16); // 60 FPS
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            
            // Format with commas
            const formatted = Math.floor(current).toLocaleString();
            element.textContent = formatted;
        }, 16);
    }
    
    // Animate all stat numbers
    document.querySelectorAll('.stat-number[data-target]').forEach(element => {
        animateCounter(element);
    });
    
    // Animate numbers inside spans
    document.querySelectorAll('.stat-number span[data-target]').forEach(element => {
        animateCounter(element);
    });
    
    // ============================================
    // REVENUE CHART (Chart.js)
    // ============================================
    if (typeof chartData !== 'undefined' && chartData.length > 0) {
        const ctx = document.getElementById('revenueChart');
        
        if (ctx) {
            const labels = chartData.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            });
            
            const revenueData = chartData.map(item => parseFloat(item.revenue) || 0);
            const bookingsData = chartData.map(item => parseInt(item.bookings) || 0);
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Revenue (PKR)',
                            data: revenueData,
                            borderColor: '#007BFF',
                            backgroundColor: 'rgba(0, 123, 255, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Bookings',
                            data: bookingsData,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 15,
                                font: {
                                    size: 13,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            borderColor: '#007BFF',
                            borderWidth: 1,
                            padding: 12,
                            displayColors: true,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.datasetIndex === 0) {
                                        label += 'PKR ' + context.parsed.y.toLocaleString();
                                    } else {
                                        label += context.parsed.y;
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Revenue (PKR)',
                                font: {
                                    size: 12,
                                    weight: '600'
                                }
                            },
                            ticks: {
                                callback: function(value) {
                                    return 'PKR ' + value.toLocaleString();
                                }
                            },
                            grid: {
                                color: 'rgba(0, 123, 255, 0.1)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Bookings',
                                font: {
                                    size: 12,
                                    weight: '600'
                                }
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0, 123, 255, 0.05)'
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
        }
    } else {
        // If no chart data, show message
        const chartContainer = document.querySelector('#revenueChart');
        if (chartContainer) {
            const canvas = chartContainer.closest('.glass-card');
            if (canvas) {
                canvas.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No data available for chart</h5>
                        <p class="text-muted">Select a date range with data to view the trend</p>
                    </div>
                `;
            }
        }
    }
    
    // ============================================
    // FILTER FORM - DYNAMIC VISIBILITY
    // ============================================
    $('#reportType').on('change', function() {
        const selectedType = $(this).val();
        
        // Hide all filters first
        $('#statusFilterDiv, #agentFilterDiv, #serviceFilterDiv').hide();
        
        // Show relevant filters based on report type
        if (selectedType === 'revenue') {
            $('#statusFilterDiv, #agentFilterDiv, #serviceFilterDiv').show();
        } else if (selectedType === 'agent_performance') {
            $('#agentFilterDiv').show();
        } else if (selectedType === 'service_performance') {
            $('#serviceFilterDiv').show();
        }
    });
    
    // ============================================
    // PRINT REPORT
    // ============================================
    window.printReport = function() {
        // Hide buttons before print
        const buttons = document.querySelectorAll('.btn');
        buttons.forEach(btn => btn.style.display = 'none');
        
        window.print();
        
        // Restore buttons after print
        setTimeout(() => {
            buttons.forEach(btn => btn.style.display = '');
        }, 1000);
    };
    
    // ============================================
    // EXPORT TO EXCEL (server-side XLSX)
    // ============================================
    window.exportToExcel = function() {
        // Read active filters from form to persist the same dataset
        const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
        const url = `export-xlsx.php?${params.toString()}`;
        
        // Trigger download
        const link = document.createElement('a');
        link.href = url;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        showToast('success', 'Generating XLSX report...');
    };
    
    // ============================================
    // EXPORT TO PDF
    // ============================================
    window.exportToPDF = function() {
        showToast('info', 'PDF export functionality requires jsPDF library. Use browser Print to PDF feature for now (Ctrl+P)');
        
        // Alternative: Open print dialog which allows save as PDF
        setTimeout(() => {
            window.printReport();
        }, 1500);
    };
    
    // ============================================
    // TOAST NOTIFICATIONS
    // ============================================
    function showToast(type, message) {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast-notification');
        existingToasts.forEach(toast => toast.remove());
        
        // Create toast
        const toast = document.createElement('div');
        toast.className = `toast-notification toast-${type}`;
        
        const icon = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            info: 'fas fa-info-circle',
            warning: 'fas fa-exclamation-triangle'
        }[type] || 'fas fa-info-circle';
        
        toast.innerHTML = `
            <i class="${icon}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(400px)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    
    // Add toast styles dynamically
    if (!document.getElementById('toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            .toast-notification {
                position: fixed;
                top: 80px;
                right: 20px;
                background: #ffffff;
                padding: 15px 20px;
                border-radius: 10px;
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
                display: flex;
                align-items: center;
                gap: 12px;
                z-index: 9999;
                opacity: 0;
                transform: translateX(400px);
                transition: all 0.3s ease;
                min-width: 250px;
                max-width: 400px;
            }
            
            .toast-notification i {
                font-size: 20px;
            }
            
            .toast-notification span {
                font-size: 14px;
                font-weight: 500;
            }
            
            .toast-success {
                border-left: 4px solid #28a745;
            }
            
            .toast-success i {
                color: #28a745;
            }
            
            .toast-error {
                border-left: 4px solid #dc3545;
            }
            
            .toast-error i {
                color: #dc3545;
            }
            
            .toast-info {
                border-left: 4px solid #007BFF;
            }
            
            .toast-info i {
                color: #007BFF;
            }
            
            .toast-warning {
                border-left: 4px solid #ffc107;
            }
            
            .toast-warning i {
                color: #ffc107;
            }
        `;
        document.head.appendChild(style);
    }
    
    // ============================================
    // KEYBOARD SHORTCUTS
    // ============================================
    document.addEventListener('keydown', function(e) {
        // Ctrl+P - Print Report
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            window.printReport();
        }
        
        // Ctrl+E - Export to Excel
        if (e.ctrlKey && e.key === 'e') {
            e.preventDefault();
            window.exportToExcel();
        }
        
        // Ctrl+R - Refresh/Reload
        if (e.ctrlKey && e.key === 'r') {
            // Allow default browser refresh
        }
        
        // Ctrl+F - Focus search (let DataTables handle it)
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('.dataTables_filter input');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });
    
    // ============================================
    // RESPONSIVE TABLE SCROLL HINT
    // ============================================
    const tableResponsive = document.querySelector('.table-responsive');
    if (tableResponsive) {
        // Check if table is scrollable
        if (tableResponsive.scrollWidth > tableResponsive.clientWidth) {
            // Add scroll hint
            const hint = document.createElement('div');
            hint.className = 'scroll-hint';
            hint.innerHTML = '<i class="fas fa-arrows-alt-h"></i> Scroll horizontally to see more';
            hint.style.cssText = `
                text-align: center;
                color: #6c757d;
                font-size: 12px;
                padding: 10px;
                background: rgba(0, 123, 255, 0.05);
                border-radius: 0 0 10px 10px;
            `;
            tableResponsive.parentElement.appendChild(hint);
            
            // Remove hint after first scroll
            tableResponsive.addEventListener('scroll', function() {
                hint.remove();
            }, { once: true });
        }
    }
    
    // ============================================
    // SMOOTH SCROLL ANIMATIONS
    // ============================================
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe all cards
    document.querySelectorAll('.glass-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
    
    // ============================================
    // LOADING STATE FOR FORM SUBMISSION
    // ============================================
    $('#filterForm').on('submit', function() {
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true);
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i>');
        
        // Show loading overlay
        $('body').append('<div class="loading-overlay"><div class="spinner"></div></div>');
    });
    
    // ============================================
    // CONSOLE LOG
    // ============================================
    console.log('%c📊 Reports Page Loaded Successfully!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cKeyboard Shortcuts:', 'color: #28a745; font-weight: bold;');
    console.log('Ctrl+P - Print Report');
    console.log('Ctrl+E - Export to Excel');
    console.log('Ctrl+F - Focus Search');
    
});

// ============================================
// DATE RANGE VALIDATION
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const dateFrom = document.querySelector('input[name="date_from"]');
    const dateTo = document.querySelector('input[name="date_to"]');
    
    if (dateFrom && dateTo) {
        dateFrom.addEventListener('change', function() {
            if (dateTo.value && new Date(this.value) > new Date(dateTo.value)) {
                alert('From date cannot be later than To date');
                this.value = dateTo.value;
            }
        });
        
        dateTo.addEventListener('change', function() {
            if (dateFrom.value && new Date(this.value) < new Date(dateFrom.value)) {
                alert('To date cannot be earlier than From date');
                this.value = dateFrom.value;
            }
        });
    }
});
