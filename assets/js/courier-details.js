/**
 * Courier Details Page JavaScript
 * SMS sending, invoice download, and interactive features
 */

document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Animate timeline items on scroll
    animateTimeline();
});

/**
 * Send SMS Update to Customer
 */
function sendSMS() {
    const tracking = document.querySelector('.tracking-number-display').textContent.trim();
    
    if (confirm('Send SMS update to customer about this courier status?')) {
        // Show loading
        const btn = event.target.closest('button');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        btn.disabled = true;

        // Simulate SMS sending (replace with actual API call)
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-check"></i> Sent!';
            showNotification('SMS sent successfully!', 'success');
            
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }, 2000);
        }, 1500);
    }
}

/**
 * Download Invoice as PDF
 */
function downloadInvoice() {
    const tracking = document.querySelector('.tracking-number-display').textContent.trim().split(' ').pop();
    
    // Show loading
    const btn = event.target.closest('button');
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    btn.disabled = true;

    // Simulate PDF generation (replace with actual PDF generation endpoint)
    setTimeout(() => {
        // In real implementation, redirect to PDF generation endpoint
        // window.location.href = `/generate-invoice.php?tracking=${tracking}`;
        
        btn.innerHTML = '<i class="fas fa-check"></i> Downloaded!';
        showNotification('Invoice downloaded successfully!', 'success');
        
        setTimeout(() => {
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }, 2000);
    }, 1500);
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
    
    const container = document.querySelector('.courier-details-container');
    container.insertBefore(alert, container.firstChild);
    
    // Auto-dismiss after 3 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    }, 3000);
}

/**
 * Animate Timeline on Scroll
 */
function animateTimeline() {
    const timelineItems = document.querySelectorAll('.timeline-item');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '0';
                entry.target.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    entry.target.style.transition = 'all 0.5s ease';
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateX(0)';
                }, 100);
                
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.2
    });
    
    timelineItems.forEach(item => {
        observer.observe(item);
    });
}

/**
 * Copy Tracking Number to Clipboard
 */
function copyTrackingNumber() {
    const tracking = document.querySelector('.tracking-number-display').textContent.trim().split(' ').pop();
    
    navigator.clipboard.writeText(tracking).then(() => {
        showNotification('Tracking number copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
    });
}

// Add click handler to tracking number for copying
document.addEventListener('DOMContentLoaded', function() {
    const trackingDisplay = document.querySelector('.tracking-number-display');
    if (trackingDisplay) {
        trackingDisplay.style.cursor = 'pointer';
        trackingDisplay.title = 'Click to copy';
        trackingDisplay.addEventListener('click', copyTrackingNumber);
    }
});

/**
 * Keyboard Shortcuts
 */
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + P = Print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        window.print();
    }
    
    // Ctrl/Cmd + E = Edit
    if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
        e.preventDefault();
        const editBtn = document.querySelector('.btn-warning');
        if (editBtn) {
            editBtn.click();
        }
    }
    
    // ESC = Back to list
    if (e.key === 'Escape') {
        const backBtn = document.querySelector('.btn-secondary');
        if (backBtn) {
            backBtn.click();
        }
    }
});
