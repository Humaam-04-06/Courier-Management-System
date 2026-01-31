/**
 * Agent My Couriers Page - JavaScript
 * Features: DataTables, animated counters, filters, status updates, keyboard shortcuts
 */

$(document).ready(function() {
    
    // ==================== Fix View Details Button Navigation ====================
    // CRITICAL: Handle view details button BEFORE DataTables to prevent interference
    $(document).on('click', '.view-details-btn', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation(); // Prevent ALL other handlers including DataTables
        
        const courierId = $(this).data('courier-id');
        if (courierId) {
            const url = 'courier-details.php?id=' + courierId;
            console.log('Navigating to:', url); // Debug log
            
            // Force immediate navigation
            window.location.href = url;
            return false;
        }
    });
    
    // ==================== Initialize DataTables ====================
    const table = $('#couriersTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [[10, 25, 50, 100], [10, 25, 50, 100]],
        "order": [[7, "desc"]], // Sort by booking date descending
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ couriers",
            "info": "Showing _START_ to _END_ of _TOTAL_ couriers",
            "infoEmpty": "No couriers found",
            "infoFiltered": "(filtered from _MAX_ total couriers)",
            "zeroRecords": "No matching couriers found",
            "emptyTable": "No couriers assigned yet"
        },
        "responsive": true,
        "dom": '<"top"lf>rt<"bottom"ip><"clear">',
        "columnDefs": [
            { "orderable": false, "targets": [8] } // Disable sorting on Actions column
        ]
    });

    // ==================== Animated Counter ====================
    function animateCounter(element) {
        const target = parseInt(element.getAttribute('data-target'));
        const duration = 1500; // 1.5 seconds
        const increment = target / (duration / 16); // 60 FPS
        let current = 0;

        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            element.textContent = Math.floor(current);
        }, 16);
    }

    // Animate all stat numbers
    $('.stat-number').each(function() {
        animateCounter(this);
    });

    // ==================== Click to Copy Tracking Number ====================
    $(document).on('click', '.tracking-number', function() {
        const tracking = $(this).data('tracking');
        
        // Copy to clipboard
        navigator.clipboard.writeText(tracking).then(() => {
            showToast('Tracking number copied!', 'success');
            
            // Visual feedback
            $(this).css('color', '#28a745');
            setTimeout(() => {
                $(this).css('color', '#007BFF');
            }, 500);
        }).catch(err => {
            showToast('Failed to copy tracking number', 'error');
        });
    });

    // ==================== Custom Search ====================
    $('#searchInput').on('keyup', function() {
        table.search(this.value).draw();
    });

    // ==================== Status Filter ====================
    $('#statusFilter').on('change', function() {
        const status = $(this).val();
        const currentUrl = new URL(window.location.href);
        
        if (status === 'all') {
            currentUrl.searchParams.delete('status');
        } else {
            currentUrl.searchParams.set('status', status);
        }
        
        window.location.href = currentUrl.toString();
    });

    // ==================== Refresh Button ====================
    $('#refreshBtn').on('click', function() {
        const btn = $(this);
        const icon = btn.find('i');
        
        // Rotate animation
        icon.addClass('fa-spin');
        
        // Reload page after animation
        setTimeout(() => {
            location.reload();
        }, 500);
    });

    // ==================== Export CSV ====================
    $('#exportBtn').on('click', function() {
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('export', 'csv');
        window.location.href = currentUrl.toString();
        
        showToast('Exporting couriers to CSV...', 'info');
    });

    // ==================== Update Status Modal ====================
    $(document).on('click', '.update-status-btn', function() {
        const courierId = $(this).data('id');
        const tracking = $(this).data('tracking');
        const currentStatus = $(this).data('status');
        
        // Populate modal
        $('#courier_id').val(courierId);
        $('#modal_tracking').val(tracking);
        $('#current_status').val(formatStatus(currentStatus));
        $('#new_status').val('');
        $('#location').val('');
        $('#remarks').val('');
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
        modal.show();
    });

    // ==================== Submit Status Update ====================
    $('#updateStatusForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            courier_id: $('#courier_id').val(),
            status: $('#new_status').val(),
            location: $('#location').val(),
            remarks: $('#remarks').val()
        };

        // Validate
        if (!formData.status || !formData.location) {
            showToast('Please fill in all required fields', 'error');
            return;
        }

        // Show loading
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i>Updating...').prop('disabled', true);

        // Send AJAX request
        $.ajax({
            url: '../ajax/update-courier-status.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('Status updated successfully!', 'success');
                    
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('updateStatusModal')).hide();
                    
                    // Reload page after 1 second
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast(response.message || 'Failed to update status', 'error');
                    submitBtn.html(originalText).prop('disabled', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'error');
                submitBtn.html(originalText).prop('disabled', false);
            }
        });
    });

    // ==================== Stat Card Click Filter ====================
    $('.stat-card').on('click', function() {
        const label = $(this).find('.stat-label').text().toLowerCase();
        let status = 'all';

        if (label.includes('active')) {
            // Filter for in_transit, picked_up, out_for_delivery
            table.column(6).search('In Transit|Picked Up|Out For Delivery', true, false).draw();
            return;
        } else if (label.includes('pending')) {
            status = 'pending';
        } else if (label.includes('completed') || label.includes('delivered')) {
            status = 'delivered';
        }

        if (status !== 'all') {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('status', status);
            window.location.href = currentUrl.toString();
        }
    });

    // ==================== Keyboard Shortcuts ====================
    $(document).on('keydown', function(e) {
        // Ctrl+F - Focus search
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            $('#searchInput').focus().select();
        }
        
        // Ctrl+R - Refresh
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            $('#refreshBtn').click();
        }
        
        // Ctrl+E - Export
        if (e.ctrlKey && e.key === 'e') {
            e.preventDefault();
            $('#exportBtn').click();
        }
        
        // Ctrl+B - Back to dashboard
        if (e.ctrlKey && e.key === 'b') {
            e.preventDefault();
            window.location.href = 'dashboard.php';
        }
        
        // Escape - Close modal
        if (e.key === 'Escape') {
            const modal = bootstrap.Modal.getInstance(document.getElementById('updateStatusModal'));
            if (modal) {
                modal.hide();
            }
        }
    });

    // ==================== Helper Functions ====================
    
    /**
     * Format status for display
     */
    function formatStatus(status) {
        return status.split('_').map(word => 
            word.charAt(0).toUpperCase() + word.slice(1)
        ).join(' ');
    }

    /**
     * Show toast notification
     */
    function showToast(message, type = 'info') {
        // Remove existing toasts
        $('.custom-toast').remove();
        
        // Icon based on type
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        // Colors based on type
        const colors = {
            success: '#28a745',
            error: '#dc3545',
            warning: '#ffc107',
            info: '#007BFF'
        };
        
        const icon = icons[type] || icons.info;
        const color = colors[type] || colors.info;
        
        // Create toast
        const toast = $(`
            <div class="custom-toast" style="
                position: fixed;
                top: 100px;
                right: 20px;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(10px);
                padding: 1rem 1.5rem;
                border-radius: 10px;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
                border-left: 4px solid ${color};
                z-index: 9999;
                min-width: 300px;
                animation: slideInRight 0.3s ease;
                display: flex;
                align-items: center;
                gap: 1rem;
            ">
                <i class="fas ${icon}" style="font-size: 1.5rem; color: ${color};"></i>
                <span style="flex: 1; color: #0E0E0E; font-weight: 500;">${message}</span>
                <i class="fas fa-times" style="cursor: pointer; color: #6c757d;" onclick="$(this).closest('.custom-toast').remove()"></i>
            </div>
        `);
        
        // Add animation
        $('head').append(`
            <style>
                @keyframes slideInRight {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                @keyframes slideOutRight {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                }
            </style>
        `);
        
        // Append toast
        $('body').append(toast);
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            toast.css('animation', 'slideOutRight 0.3s ease');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }, 4000);
    }

    // ==================== Hover Effects ====================
    
    // Stat cards hover effect
    $('.stat-card').hover(
        function() {
            $(this).css('cursor', 'pointer');
        },
        function() {
            $(this).css('cursor', 'default');
        }
    );

    // Action buttons tooltips
    $('[title]').tooltip({
        placement: 'top',
        trigger: 'hover'
    });

    // ==================== Loading State ====================
    
    // Show loading on page navigation (removed - was causing navigation issues)
    // Links now navigate normally without loading overlay

    // ==================== Console Message ====================
    console.log('%c🚀 Agent My Couriers Page Loaded!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cKeyboard Shortcuts:', 'color: #28a745; font-weight: bold;');
    console.log('• Ctrl+F - Focus Search');
    console.log('• Ctrl+R - Refresh Page');
    console.log('• Ctrl+E - Export CSV');
    console.log('• Ctrl+B - Back to Dashboard');
    console.log('• ESC - Close Modal');

    // ==================== Initialize Tooltips ====================
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

});
