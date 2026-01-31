/**
 * Manage Couriers Page JavaScript
 * DataTables initialization, filtering, and delete functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables
    const table = $('#couriersTable').DataTable({
        responsive: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[7, 'desc']], // Sort by date column (index 7)
        language: {
            search: "Search Couriers:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ couriers",
            infoEmpty: "No couriers found",
            infoFiltered: "(filtered from _MAX_ total couriers)",
            zeroRecords: "No matching couriers found",
            emptyTable: "No couriers available"
        },
        columnDefs: [
            {
                targets: -1, // Last column (Actions)
                orderable: false,
                searchable: false
            }
        ]
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Add smooth scroll to top on pagination click
    $('.dataTables_paginate').on('click', 'a', function() {
        $('html, body').animate({
            scrollTop: $('.table-container').offset().top - 100
        }, 300);
    });
});

/**
 * Delete Courier Confirmation
 */
function deleteCourier(courierId, trackingNumber) {
    // Confirm deletion
    if (confirm(`Are you sure you want to delete courier ${trackingNumber}?\n\nThis action cannot be undone and will also delete all tracking history.`)) {
        // Show loading state
        const btn = event.target.closest('button');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        btn.disabled = true;

        // Redirect to delete action
        window.location.href = `manage-couriers.php?action=delete&id=${courierId}`;
    }
}

/**
 * Export Table to Excel
 */
function exportToExcel() {
    // Get DataTable instance
    const table = $('#couriersTable').DataTable();
    
    // Get all visible data
    const data = table.rows({ search: 'applied' }).data().toArray();
    
    if (data.length === 0) {
        alert('No data to export!');
        return;
    }

    // Create CSV content
    let csv = 'Tracking Number,Sender,Receiver,Route,Service,Status,Amount,Date\n';
    
    // Loop through rows
    $('#couriersTable tbody tr:visible').each(function() {
        const row = [];
        $(this).find('td').each(function(index) {
            if (index < 8) { // Skip Actions column
                let text = $(this).text().trim();
                // Remove extra whitespace and newlines
                text = text.replace(/\s+/g, ' ');
                // Escape commas and quotes
                text = text.replace(/"/g, '""');
                row.push('"' + text + '"');
            }
        });
        csv += row.join(',') + '\n';
    });

    // Create download link
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `couriers_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    // Show success message
    showNotification('Exported successfully!', 'success');
}

/**
 * Show Notification
 */
function showNotification(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    const alert = document.createElement('div');
    alert.className = `alert ${alertClass} alert-dismissible fade show`;
    alert.role = 'alert';
    alert.innerHTML = `
        <i class="fas ${icon}"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.manage-couriers-container');
    container.insertBefore(alert, container.firstChild);
    
    // Auto-dismiss after 3 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    }, 3000);
}

/**
 * Bulk Actions (Future Enhancement)
 */
function initBulkActions() {
    // Select all checkbox
    const selectAllCheckbox = document.getElementById('selectAll');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.courier-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActionButtons();
        });
    }

    // Individual checkboxes
    const checkboxes = document.querySelectorAll('.courier-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkActionButtons);
    });
}

/**
 * Update Bulk Action Buttons State
 */
function updateBulkActionButtons() {
    const checkedBoxes = document.querySelectorAll('.courier-checkbox:checked');
    const bulkActionButtons = document.querySelectorAll('.bulk-action-btn');
    
    if (checkedBoxes.length > 0) {
        bulkActionButtons.forEach(btn => btn.disabled = false);
    } else {
        bulkActionButtons.forEach(btn => btn.disabled = true);
    }
}

/**
 * Print Table
 */
function printTable() {
    window.print();
}

/**
 * Advanced Filter Toggle
 */
function toggleAdvancedFilters() {
    const advancedFilters = document.getElementById('advancedFilters');
    if (advancedFilters) {
        advancedFilters.classList.toggle('d-none');
    }
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + F = Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.querySelector('.dataTables_filter input');
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    }
    
    // Ctrl/Cmd + N = New Courier
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'new-courier.php';
    }
    
    // Ctrl/Cmd + E = Export
    if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
        e.preventDefault();
        exportToExcel();
    }
});
