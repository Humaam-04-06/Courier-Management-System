/**
 * Agent Dashboard JavaScript
 * Features: Animated counters, copy tracking, update status, keyboard shortcuts
 */

document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // ANIMATED COUNTERS
    // ========================================
    animateCounters();
    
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
});

/**
 * Animate counter numbers from 0 to target
 */
function animateCounters() {
    const counters = document.querySelectorAll('.stat-number');
    
    const options = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver(function(entries, observer) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const counter = entry.target;
                const target = parseInt(counter.getAttribute('data-target'));
                const duration = 1500; // 1.5 seconds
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
                
                observer.unobserve(counter);
            }
        });
    }, options);
    
    counters.forEach(counter => {
        observer.observe(counter);
    });
}

/**
 * Copy tracking number to clipboard
 */
function copyToClipboard(text) {
    // Create temporary textarea
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'absolute';
    textarea.style.left = '-9999px';
    document.body.appendChild(textarea);
    
    // Select and copy
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
    
    // Show toast notification
    showToast(`Tracking number "${text}" copied to clipboard!`, 'success');
}

/**
 * Update courier status modal
 */
function updateStatus(courierId, trackingNumber) {
    // Create modal HTML
    const modalHTML = `
        <div class="modal fade" id="updateStatusModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-radius: 15px;">
                    <div class="modal-header" style="background: linear-gradient(135deg, #007BFF 0%, #0056b3 100%); color: white; border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title">
                            <i class="fas fa-edit me-2"></i>Update Courier Status
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-barcode me-2 text-primary"></i>Tracking Number
                            </label>
                            <input type="text" class="form-control" value="${trackingNumber}" readonly style="background: #f8f9fa; font-family: 'Courier New', monospace; font-weight: bold;">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-info-circle me-2 text-primary"></i>New Status <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="newStatus" required>
                                <option value="">-- Select Status --</option>
                                <option value="picked_up">Picked Up</option>
                                <option value="in_transit">In Transit</option>
                                <option value="out_for_delivery">Out for Delivery</option>
                                <option value="delivered">Delivered</option>
                                <option value="returned">Returned</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-location-dot me-2 text-primary"></i>Current Location
                            </label>
                            <input type="text" class="form-control" id="currentLocation" placeholder="e.g., Karachi Sorting Facility">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-comment me-2 text-primary"></i>Remarks
                            </label>
                            <textarea class="form-control" id="remarks" rows="3" placeholder="Add any notes or comments..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="button" class="btn btn-primary" onclick="submitStatusUpdate(${courierId}, '${trackingNumber}')">
                            <i class="fas fa-check me-2"></i>Update Status
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('updateStatusModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
    
    // Remove modal from DOM when hidden
    document.getElementById('updateStatusModal').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

/**
 * Submit status update (AJAX)
 */
function submitStatusUpdate(courierId, trackingNumber) {
    const newStatus = document.getElementById('newStatus').value;
    const currentLocation = document.getElementById('currentLocation').value.trim();
    const remarks = document.getElementById('remarks').value.trim();
    
    // Validation
    if (!newStatus) {
        showToast('Please select a status', 'error');
        return;
    }
    
    // Show loading
    const btn = event.target;
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
    btn.disabled = true;
    
    // Prepare data
    const formData = new FormData();
    formData.append('courier_id', courierId);
    formData.append('status', newStatus);
    formData.append('location', currentLocation);
    formData.append('remarks', remarks);
    
    // Send AJAX request
    fetch('update-status-ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        btn.innerHTML = originalHTML;
        btn.disabled = false;
        
        if (data.success) {
            showToast(data.message || 'Status updated successfully!', 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('updateStatusModal'));
            modal.hide();
            
            // Reload page after 1.5 seconds
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to update status', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btn.innerHTML = originalHTML;
        btn.disabled = false;
        showToast('Network error. Please try again.', 'error');
    });
}

/**
 * Show toast notification
 */
function showToast(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    const toast = document.createElement('div');
    toast.className = `alert ${alertClass} alert-dismissible fade show toast-notification`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <i class="fas ${icon} me-2"></i>${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add styles for fixed position
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.zIndex = '9999';
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '500px';
    toast.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.3)';
    toast.style.borderRadius = '10px';
    
    document.body.appendChild(toast);
    
    // Auto-dismiss after 4 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(toast);
        bsAlert.close();
    }, 4000);
}

/**
 * Refresh dashboard data
 */
function refreshDashboard() {
    showToast('Refreshing dashboard...', 'info');
    setTimeout(() => {
        location.reload();
    }, 500);
}

/**
 * Print dashboard
 */
function printDashboard() {
    window.print();
}

/**
 * View courier details in new tab
 */
function viewCourierDetails(courierId) {
    window.open(`courier-details.php?id=${courierId}`, '_blank');
}

/**
 * Track courier
 */
function trackCourier(trackingNumber) {
    window.location.href = `../track.php?tracking=${trackingNumber}`;
}

// ========================================
// KEYBOARD SHORTCUTS
// ========================================
document.addEventListener('keydown', function(e) {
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
    
    // Ctrl/Cmd + M = My Couriers
    if ((e.ctrlKey || e.metaKey) && e.key === 'm') {
        e.preventDefault();
        window.location.href = 'my-couriers.php';
    }
    
    // Ctrl/Cmd + T = Track Courier
    if ((e.ctrlKey || e.metaKey) && e.key === 't') {
        e.preventDefault();
        window.location.href = '../track.php';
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
// STAGGERED ANIMATION FOR PRIORITY TASKS
// ========================================
const priorityItems = document.querySelectorAll('.priority-item');
priorityItems.forEach((item, index) => {
    item.style.animation = `fadeInUp 0.5s ease ${index * 0.1}s forwards`;
    item.style.opacity = '0';
});

// ========================================
// STAGGERED ANIMATION FOR ACTION CARDS
// ========================================
const actionCards = document.querySelectorAll('.action-card');
actionCards.forEach((card, index) => {
    card.style.animation = `fadeInUp 0.5s ease ${index * 0.1 + 0.3}s forwards`;
    card.style.opacity = '0';
});

// Add fadeInUp keyframes if not already in CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);

// ========================================
// SMOOTH SCROLL TO TOP ON PAGE LOAD
// ========================================
window.scrollTo({ top: 0, behavior: 'smooth' });

// ========================================
// LOG KEYBOARD SHORTCUTS
// ========================================
console.log('Agent Dashboard - Keyboard Shortcuts:');
console.log('Ctrl/Cmd + R: Refresh Dashboard');
console.log('Ctrl/Cmd + P: Print Dashboard');
console.log('Ctrl/Cmd + M: My Couriers');
console.log('Ctrl/Cmd + T: Track Courier');
console.log('ESC: Close Modals');

// ========================================
// WELCOME MESSAGE
// ========================================
console.log('%c🚚 Agent Dashboard Loaded Successfully!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
console.log('%cAll features are working: Animated counters, Copy tracking, Update status, Keyboard shortcuts', 'color: #28a745; font-size: 12px;');
