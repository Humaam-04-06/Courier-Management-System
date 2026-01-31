/**
 * Customer Management Page JavaScript
 * Features: DataTables, Edit operations, Export to CSV, Form validation
 */

document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // INITIALIZE DATATABLES
    // ========================================
    if (document.getElementById('customersTable')) {
        const table = $('#customersTable').DataTable({
            responsive: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [[7, 'desc']], // Sort by Joined Date (index 7)
            language: {
                search: "Search Customers:",
                lengthMenu: "Show _MENU_ customers",
                info: "Showing _START_ to _END_ of _TOTAL_ customers",
                infoEmpty: "No customers found",
                infoFiltered: "(filtered from _MAX_ total customers)",
                zeroRecords: "No matching customers found",
                emptyTable: "No customers available"
            },
            columnDefs: [
                {
                    targets: -1, // Last column (Actions)
                    orderable: false,
                    searchable: false
                },
                {
                    targets: 4, // Bookings column
                    orderable: false
                }
            ]
        });
    }

    // ========================================
    // AUTO-DISMISS ALERTS
    // ========================================
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // ========================================
    // FORM VALIDATION
    // ========================================
    const editForm = document.getElementById('editCustomerForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            if (!validateCustomerForm()) {
                e.preventDefault();
                return false;
            }
        });
    }

    // ========================================
    // PHONE NUMBER FORMATTING
    // ========================================
    const phoneInputs = document.querySelectorAll('input[name="phone"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            formatPhoneNumber(e.target);
        });
    });
});

/**
 * Edit Customer - Populate Modal with Data
 */
function editCustomer(customerData) {
    // Populate form fields
    document.getElementById('editCustomerId').value = customerData.customer_id;
    document.getElementById('editUserId').value = customerData.user_id;
    document.getElementById('editFullName').value = customerData.full_name;
    document.getElementById('editEmail').value = customerData.email;
    document.getElementById('editPhone').value = customerData.phone;
    document.getElementById('editCityId').value = customerData.city_id || '';
    document.getElementById('editAddress').value = customerData.address || '';
    document.getElementById('editPostalCode').value = customerData.postal_code || '';
    document.getElementById('editStatus').value = customerData.status;
    
    // Clear password field
    document.getElementById('editPassword').value = '';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
    modal.show();
}

/**
 * Toggle Customer Status (Active/Inactive)
 */
function toggleStatus(customerId, currentStatus) {
    const action = currentStatus === 'active' ? 'deactivate' : 'activate';
    const actionText = currentStatus === 'active' ? 'Deactivate' : 'Activate';
    
    if (confirm(`Are you sure you want to ${action} this customer?\n\nCustomer ID: #CUS${String(customerId).padStart(4, '0')}`)) {
        // Show loading
        showLoadingToast(`${actionText}ing customer...`);
        
        // Redirect to toggle action
        window.location.href = `customers.php?action=toggle_status&id=${customerId}`;
    }
}

/**
 * Export Table to CSV
 */
function exportToCSV() {
    const table = $('#customersTable').DataTable();
    
    // Get all visible data
    const data = table.rows({ search: 'applied' }).data().toArray();
    
    if (data.length === 0) {
        showToast('No data to export!', 'error');
        return;
    }
    
    // Create CSV header
    let csv = 'Customer ID,Name,Email,Phone,City,Total Bookings,Completed,Active,Total Spent,Status,Joined Date\n';
    
    // Loop through table rows
    $('#customersTable tbody tr:visible').each(function() {
        const row = [];
        $(this).find('td').each(function(index) {
            if (index < 8) { // Skip Actions column (index 8)
                let text = $(this).text().trim();
                
                // Clean up text
                text = text.replace(/\s+/g, ' '); // Remove extra whitespace
                text = text.replace(/\n/g, ' '); // Remove newlines
                
                // Handle bookings column (index 4)
                if (index === 4) {
                    // Extract numbers from booking stats
                    const numbers = text.match(/\d+/g);
                    if (numbers && numbers.length === 3) {
                        row.push(`"${numbers[0]}"`); // Total bookings
                        row.push(`"${numbers[1]}"`); // Completed
                        row.push(`"${numbers[2]}"`); // Active
                        return; // Skip the default push
                    }
                }
                
                // Escape commas and quotes
                text = text.replace(/"/g, '""');
                row.push('"' + text + '"');
            }
        });
        
        // Ensure row has correct number of columns
        if (row.length > 0) {
            csv += row.join(',') + '\n';
        }
    });
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `customers_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Show success message
    showToast('Customers exported successfully!', 'success');
}

/**
 * Toggle Password Visibility
 */
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

/**
 * Format Pakistani Phone Number
 */
function formatPhoneNumber(input) {
    let value = input.value.replace(/\D/g, ''); // Remove non-digits
    
    // Remove country code if entered
    if (value.startsWith('92')) {
        value = value.substring(2);
    }
    
    // Limit to 10 digits
    value = value.substring(0, 10);
    
    // Format: +92-XXX-XXXXXXX
    if (value.length > 6) {
        input.value = `+92-${value.substring(0, 3)}-${value.substring(3)}`;
    } else if (value.length > 3) {
        input.value = `+92-${value.substring(0, 3)}-${value.substring(3)}`;
    } else if (value.length > 0) {
        input.value = `+92-${value}`;
    } else {
        input.value = '';
    }
}

/**
 * Validate Customer Form
 */
function validateCustomerForm() {
    // Get form fields
    const fullName = document.getElementById('editFullName').value.trim();
    const email = document.getElementById('editEmail').value.trim();
    const phone = document.getElementById('editPhone').value.trim();
    const cityId = document.getElementById('editCityId').value;
    const address = document.getElementById('editAddress').value.trim();
    
    // Validate full name
    if (fullName.length < 3) {
        showToast('Full name must be at least 3 characters long', 'error');
        return false;
    }
    
    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showToast('Please enter a valid email address', 'error');
        return false;
    }
    
    // Validate phone number (Pakistani format)
    const phoneRegex = /^\+92-\d{3}-\d{7}$/;
    if (!phoneRegex.test(phone)) {
        showToast('Phone number must be in format: +92-XXX-XXXXXXX', 'error');
        return false;
    }
    
    // Validate city selection
    if (!cityId || cityId === '') {
        showToast('Please select a city', 'error');
        return false;
    }
    
    // Validate address
    if (address.length < 10) {
        showToast('Address must be at least 10 characters long', 'error');
        return false;
    }
    
    return true;
}

/**
 * Show Toast Notification
 */
function showToast(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    const alert = document.createElement('div');
    alert.className = `alert ${alertClass} alert-dismissible fade show`;
    alert.role = 'alert';
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '9999';
    alert.style.minWidth = '300px';
    alert.innerHTML = `
        <i class="fas ${icon}"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alert);
    
    // Auto-dismiss after 3 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    }, 3000);
}

/**
 * Show Loading Toast
 */
function showLoadingToast(message) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-info';
    alert.role = 'alert';
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '9999';
    alert.style.minWidth = '300px';
    alert.innerHTML = `
        <i class="fas fa-spinner fa-spin"></i> ${message}
    `;
    
    document.body.appendChild(alert);
}

/**
 * Print Table
 */
function printTable() {
    window.print();
}

/**
 * Refresh Page
 */
function refreshPage() {
    location.reload();
}

// ========================================
// KEYBOARD SHORTCUTS
// ========================================
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + E = Export
    if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
        e.preventDefault();
        exportToCSV();
    }
    
    // Ctrl/Cmd + R = Refresh (override default)
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        refreshPage();
    }
    
    // Ctrl/Cmd + F = Focus search (DataTables default handles this)
    
    // Ctrl/Cmd + P = Print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        printTable();
    }
});

// ========================================
// ANIMATED COUNTER FOR STATS
// ========================================
function animateCounters() {
    const counters = document.querySelectorAll('.stat-info h3');
    
    counters.forEach(counter => {
        const target = parseInt(counter.textContent.replace(/\D/g, ''));
        const duration = 1000; // 1 second
        const increment = target / (duration / 16); // 60fps
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = target.toLocaleString();
                clearInterval(timer);
            } else {
                counter.textContent = Math.floor(current).toLocaleString();
            }
        }, 16);
    });
}

// Run animation on page load
window.addEventListener('load', function() {
    animateCounters();
});
