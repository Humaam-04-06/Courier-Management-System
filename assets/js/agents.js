/**
 * Agent Management Page JavaScript
 * Features: DataTables, CRUD operations, Export to CSV, Form validation
 */

document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // INITIALIZE DATATABLES
    // ========================================
    if (document.getElementById('agentsTable')) {
        const table = $('#agentsTable').DataTable({
            responsive: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [[6, 'desc']], // Sort by Joined Date (index 6)
            language: {
                search: "Search Agents:",
                lengthMenu: "Show _MENU_ agents",
                info: "Showing _START_ to _END_ of _TOTAL_ agents",
                infoEmpty: "No agents found",
                infoFiltered: "(filtered from _MAX_ total agents)",
                zeroRecords: "No matching agents found",
                emptyTable: "No agents available"
            },
            columnDefs: [
                {
                    targets: -1, // Last column (Actions)
                    orderable: false,
                    searchable: false
                },
                {
                    targets: 4, // Performance column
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
    const createForm = document.getElementById('createAgentForm');
    if (createForm) {
        createForm.addEventListener('submit', function(e) {
            if (!validateAgentForm('create')) {
                e.preventDefault();
                return false;
            }
        });
    }

    const editForm = document.getElementById('editAgentForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            if (!validateAgentForm('edit')) {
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
 * Edit Agent - Populate Modal with Data
 */
function editAgent(agentData) {
    // Populate form fields
    document.getElementById('editAgentId').value = agentData.agent_id;
    document.getElementById('editUserId').value = agentData.user_id;
    document.getElementById('editFullName').value = agentData.full_name;
    document.getElementById('editEmail').value = agentData.email;
    document.getElementById('editPhone').value = agentData.phone;
    document.getElementById('editCityId').value = agentData.city_id;
    document.getElementById('editAddress').value = agentData.address;
    document.getElementById('editStatus').value = agentData.status;
    
    // Clear password field
    document.getElementById('editPassword').value = '';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('editAgentModal'));
    modal.show();
}

/**
 * Toggle Agent Status (Active/Inactive)
 */
function toggleStatus(agentId, currentStatus) {
    const action = currentStatus === 'active' ? 'deactivate' : 'activate';
    const actionText = currentStatus === 'active' ? 'Deactivate' : 'Activate';
    
    if (confirm(`Are you sure you want to ${action} this agent?\n\nAgent ID: #AGT${String(agentId).padStart(4, '0')}`)) {
        // Show loading
        showLoadingToast(`${actionText}ing agent...`);
        
        // Redirect to toggle action
        window.location.href = `agents.php?action=toggle_status&id=${agentId}`;
    }
}

/**
 * Export Table to CSV
 */
function exportToCSV() {
    const table = $('#agentsTable').DataTable();
    
    // Get all visible data
    const data = table.rows({ search: 'applied' }).data().toArray();
    
    if (data.length === 0) {
        showToast('No data to export!', 'error');
        return;
    }
    
    // Create CSV header
    let csv = 'Agent ID,Name,Email,Phone,City,Status,Total Deliveries,Completed,Active,Joined Date\n';
    
    // Loop through table rows
    $('#agentsTable tbody tr:visible').each(function() {
        const row = [];
        $(this).find('td').each(function(index) {
            if (index < 7) { // Skip Actions column (index 7)
                let text = $(this).text().trim();
                
                // Clean up text
                text = text.replace(/\s+/g, ' '); // Remove extra whitespace
                text = text.replace(/\n/g, ' '); // Remove newlines
                
                // Handle performance column (index 4)
                if (index === 4) {
                    // Extract numbers from performance stats
                    const numbers = text.match(/\d+/g);
                    if (numbers && numbers.length === 3) {
                        text = `Total: ${numbers[0]} | Completed: ${numbers[1]} | Active: ${numbers[2]}`;
                    }
                }
                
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
    link.setAttribute('download', `agents_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Show success message
    showToast('Agents exported successfully!', 'success');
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
 * Validate Agent Form
 */
function validateAgentForm(formType) {
    const prefix = formType === 'create' ? '' : 'edit';
    const capitalPrefix = prefix.charAt(0).toUpperCase() + prefix.slice(1);
    
    // Get form fields
    const fullName = document.querySelector(`#${prefix}${capitalPrefix === 'Edit' ? 'FullName' : 'AgentForm'} input[name="full_name"]`).value.trim();
    const email = document.querySelector(`#${prefix}${capitalPrefix === 'Edit' ? 'Email' : 'AgentForm'} input[name="email"]`).value.trim();
    const phone = document.querySelector(`#${prefix}${capitalPrefix === 'Edit' ? 'Phone' : 'AgentForm'} input[name="phone"]`).value.trim();
    const cityId = document.querySelector(`#${prefix}${capitalPrefix === 'Edit' ? 'CityId' : 'AgentForm'} select[name="city_id"]`).value;
    const address = document.querySelector(`#${prefix}${capitalPrefix === 'Edit' ? 'Address' : 'AgentForm'} textarea[name="address"]`).value.trim();
    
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
    
    // Validate password (only for create form or if new password entered)
    if (formType === 'create') {
        const password = document.querySelector('#createAgentForm input[name="password"]').value;
        
        if (password.length < 8) {
            showToast('Password must be at least 8 characters long', 'error');
            return false;
        }
        
        // Check password strength
        const hasUppercase = /[A-Z]/.test(password);
        const hasLowercase = /[a-z]/.test(password);
        const hasNumber = /\d/.test(password);
        const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
        
        if (!hasUppercase || !hasLowercase || !hasNumber || !hasSpecial) {
            showToast('Password must contain uppercase, lowercase, number and special character', 'error');
            return false;
        }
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
    // Ctrl/Cmd + N = New Agent
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        const createButton = document.querySelector('[data-bs-target="#createAgentModal"]');
        if (createButton) {
            createButton.click();
        }
    }
    
    // Ctrl/Cmd + E = Export
    if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
        e.preventDefault();
        exportToCSV();
    }
    
    // Ctrl/Cmd + F = Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.querySelector('.dataTables_filter input');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Ctrl/Cmd + R = Refresh
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        refreshPage();
    }
    
    // ESC = Close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) {
                bsModal.hide();
            }
        });
    }
});

// ========================================
// SCROLL TO TOP ON PAGINATION
// ========================================
$(document).on('click', '.dataTables_paginate a', function() {
    $('html, body').animate({
        scrollTop: $('.table-container').offset().top - 100
    }, 300);
});

// ========================================
// STAT CARDS ANIMATION
// ========================================
const statCards = document.querySelectorAll('.stat-card');
statCards.forEach((card, index) => {
    card.style.animationDelay = `${index * 0.1}s`;
});

// ========================================
// HELPER FUNCTIONS
// ========================================

/**
 * Confirm Delete Action (Future use)
 */
function confirmDelete(agentId, agentName) {
    if (confirm(`Are you sure you want to delete agent "${agentName}"?\n\nThis action cannot be undone!`)) {
        showLoadingToast('Deleting agent...');
        window.location.href = `agents.php?action=delete&id=${agentId}`;
    }
}

/**
 * View Agent Details (Future implementation)
 */
function viewAgentDetails(agentId) {
    window.location.href = `agent-details.php?id=${agentId}`;
}

/**
 * Assign Courier to Agent (Future implementation)
 */
function assignCourier(agentId) {
    window.location.href = `new-courier.php?agent=${agentId}`;
}

// Log keyboard shortcuts on page load
console.log('Agent Management - Keyboard Shortcuts:');
console.log('Ctrl/Cmd + N: Create New Agent');
console.log('Ctrl/Cmd + E: Export to CSV');
console.log('Ctrl/Cmd + F: Search Agents');
console.log('Ctrl/Cmd + R: Refresh Page');
console.log('ESC: Close Modals');
