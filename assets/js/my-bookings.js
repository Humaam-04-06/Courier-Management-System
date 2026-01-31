/**
 * My Bookings JavaScript
 * DataTables initialization, copy tracking, and interactive features
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // DATATABLES INITIALIZATION
    // ========================================
    
    const bookingsTable = document.getElementById('bookingsTable');
    
    if (bookingsTable) {
        const table = $('#bookingsTable').DataTable({
            responsive: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
            order: [[6, 'desc']], // Order by date column (index 6)
            language: {
                search: "Search bookings:",
                lengthMenu: "Show _MENU_ bookings",
                info: "Showing _START_ to _END_ of _TOTAL_ bookings",
                infoEmpty: "No bookings found",
                infoFiltered: "(filtered from _MAX_ total bookings)",
                zeroRecords: "No matching bookings found",
                emptyTable: "No bookings available",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Prev"
                }
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>t<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            columnDefs: [
                { orderable: false, targets: [7] } // Actions column not sortable
            ]
        });
        
        // ========================================
        // REFRESH BUTTON
        // ========================================
        
        document.getElementById('refreshBtn').addEventListener('click', function() {
            const icon = this.querySelector('i');
            icon.classList.add('fa-spin');
            
            // Simulate refresh
            setTimeout(() => {
                location.reload();
            }, 500);
        });
        
        // ========================================
        // EXPORT BUTTON
        // ========================================
        
        document.getElementById('exportBtn').addEventListener('click', function() {
            // Get table data
            const data = table.rows({ search: 'applied' }).data().toArray();
            
            if (data.length === 0) {
                showToast('No data to export', 'warning');
                return;
            }
            
            // Create CSV content
            let csvContent = "Tracking Number,From,To,Receiver,Service,Weight,Amount,Status,Date\n";
            
            data.forEach(row => {
                const cells = $(row);
                const tracking = cells.find('.tracking-badge').text().trim();
                const cities = cells.find('.route-info strong');
                const fromCity = $(cities[0]).text().trim();
                const toCity = $(cities[1]).text().trim();
                const receiver = cells.find('.route-info small').text().trim();
                const service = cells.find('.service-badge').text().trim();
                const weight = cells.eq(3).text().trim();
                const amount = cells.eq(4).find('strong').text().trim();
                const status = cells.find('.status-badge').text().trim();
                const date = cells.find('.date-info strong').text().trim();
                
                csvContent += `"${tracking}","${fromCity}","${toCity}","${receiver}","${service}","${weight}","${amount}","${status}","${date}"\n`;
            });
            
            // Download CSV
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `my-bookings-${new Date().toISOString().split('T')[0]}.csv`);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            showToast('Bookings exported successfully!', 'success');
        });
        
        // ========================================
        // STATUS FILTER (if implemented later)
        // ========================================
        
        // Add custom filter for status if needed
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            // Custom filtering logic can be added here
            return true;
        });
    }
    
    // ========================================
    // ANIMATED COUNTERS
    // ========================================
    
    const statNumbers = document.querySelectorAll('.stat-number');
    
    statNumbers.forEach(stat => {
        const target = parseInt(stat.getAttribute('data-count'));
        let current = 0;
        const increment = target / 50;
        const duration = 1500;
        const stepTime = duration / 50;
        
        const counter = setInterval(() => {
            current += increment;
            if (current >= target) {
                stat.textContent = target;
                clearInterval(counter);
            } else {
                stat.textContent = Math.floor(current);
            }
        }, stepTime);
    });
    
    // ========================================
    // VIEW DETAILS FUNCTION
    // ========================================
    
    window.viewDetails = function(courierId) {
        // Redirect to admin courier details page
        // Or open modal with details
        window.location.href = `../admin/courier-details.php?id=${courierId}`;
    };
    
    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================
    
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + B = Book new courier
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            window.location.href = 'book-courier.php';
        }
        
        // Ctrl/Cmd + R = Refresh
        if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
            e.preventDefault();
            location.reload();
        }
        
        // Ctrl/Cmd + E = Export
        if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
            e.preventDefault();
            document.getElementById('exportBtn').click();
        }
    });
    
    // ========================================
    // TABLE ROW ANIMATIONS
    // ========================================
    
    const tableRows = document.querySelectorAll('.booking-table tbody tr');
    
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateX(-20px)';
        
        setTimeout(() => {
            row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            row.style.opacity = '1';
            row.style.transform = 'translateX(0)';
        }, index * 50);
    });
    
    // ========================================
    // STAT CARD CLICK HANDLERS
    // ========================================
    
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach(card => {
        card.addEventListener('click', function() {
            const label = this.querySelector('.stat-label').textContent.trim().toLowerCase();
            
            if (bookingsTable) {
                // Filter DataTable based on stat clicked
                const table = $('#bookingsTable').DataTable();
                
                switch(label) {
                    case 'pending':
                        table.column(5).search('Pending').draw();
                        break;
                    case 'active':
                        table.column(5).search('In transit|Out for delivery', true, false).draw();
                        break;
                    case 'delivered':
                        table.column(5).search('Delivered').draw();
                        break;
                    default:
                        table.search('').columns().search('').draw();
                }
                
                // Scroll to table
                document.querySelector('.table-card').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }
        });
    });
    
    // ========================================
    // CONSOLE WELCOME
    // ========================================
    
    console.log('%c📋 My Bookings Loaded!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cKeyboard Shortcuts:', 'color: #0E0E0E; font-weight: bold;');
    console.log('Ctrl+B - Book new courier');
    console.log('Ctrl+R - Refresh page');
    console.log('Ctrl+E - Export bookings');
    
});

// ========================================
// COPY TRACKING FUNCTION
// ========================================

window.copyTracking = function(trackingNumber) {
    navigator.clipboard.writeText(trackingNumber).then(() => {
        showToast('Tracking number copied!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
        showToast('Failed to copy tracking number', 'error');
    });
};

// ========================================
// TOAST NOTIFICATION
// ========================================

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'copy-toast';
    
    // Set icon based on type
    let icon = 'check-circle';
    let bgColor = 'linear-gradient(135deg, #28a745 0%, #218838 100%)';
    
    if (type === 'error') {
        icon = 'times-circle';
        bgColor = 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)';
    } else if (type === 'warning') {
        icon = 'exclamation-triangle';
        bgColor = 'linear-gradient(135deg, #ffc107 0%, #e0a800 100%)';
    } else if (type === 'info') {
        icon = 'info-circle';
        bgColor = 'linear-gradient(135deg, #17a2b8 0%, #138496 100%)';
    }
    
    toast.style.background = bgColor;
    toast.innerHTML = `<i class="fas fa-${icon} me-2"></i>${message}`;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 2000);
}
