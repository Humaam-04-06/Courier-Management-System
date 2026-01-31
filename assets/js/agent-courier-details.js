/**
 * Agent Courier Details Page JavaScript
 * Interactive features: Copy tracking, navigate, share, status update
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize features
    initializeTrackingCopy();
    initializeFormValidation();
    initializeAlertAutoClose();
    initializeKeyboardShortcuts();
    animatePageLoad();
});

/**
 * Initialize Click-to-Copy Tracking Number
 */
function initializeTrackingCopy() {
    const trackingDisplay = document.getElementById('trackingNumber');
    
    if (trackingDisplay) {
        trackingDisplay.addEventListener('click', function() {
            const tracking = courierData.tracking;
            
            // Copy to clipboard
            navigator.clipboard.writeText(tracking).then(() => {
                showToast('Tracking number copied to clipboard!', 'success');
                
                // Visual feedback
                trackingDisplay.style.color = '#28a745';
                setTimeout(() => {
                    trackingDisplay.style.color = '#007BFF';
                }, 500);
            }).catch(err => {
                console.error('Failed to copy:', err);
                showToast('Failed to copy tracking number', 'error');
            });
        });
    }
}

/**
 * Navigate to Receiver Address (Google Maps)
 */
function navigateToAddress() {
    const address = `${courierData.receiverAddress}, ${courierData.receiverCity}, ${courierData.receiverProvince}, Pakistan`;
    const encodedAddress = encodeURIComponent(address);
    
    // Try to open Google Maps (works on mobile)
    const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodedAddress}`;
    
    // Show loading toast
    showToast('Opening navigation...', 'info');
    
    // Open in new tab
    setTimeout(() => {
        window.open(mapsUrl, '_blank');
    }, 500);
}

/**
 * Share Tracking Information
 */
function shareTracking() {
    const tracking = courierData.tracking;
    const shareText = `Track your courier: ${tracking}\n\nTracking Link: ${window.location.origin}/track.php?tracking=${tracking}`;
    const shareUrl = `${window.location.origin}/track.php?tracking=${tracking}`;
    
    // Check if Web Share API is available (mobile)
    if (navigator.share) {
        navigator.share({
            title: 'Courier Tracking',
            text: shareText,
            url: shareUrl
        }).then(() => {
            showToast('Tracking information shared successfully!', 'success');
        }).catch(err => {
            if (err.name !== 'AbortError') {
                console.error('Share failed:', err);
                fallbackShare(shareText);
            }
        });
    } else {
        // Fallback: Copy to clipboard
        fallbackShare(shareText);
    }
}

/**
 * Fallback Share Method (Copy to Clipboard)
 */
function fallbackShare(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Tracking information copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Copy failed:', err);
        showToast('Failed to copy tracking information', 'error');
    });
}

/**
 * Initialize Form Validation
 */
function initializeFormValidation() {
    const form = document.getElementById('statusUpdateForm');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const statusSelect = form.querySelector('[name="status"]');
            const currentStatus = form.querySelector('[name="current_status"]').value;
            const newStatus = statusSelect.value;
            
            // Show loading state immediately
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                submitBtn.disabled = true;
            }
            
            // Basic validation - allow submission, server will handle errors
            if (!newStatus || newStatus === '' || newStatus === currentStatus) {
                // If basic validation fails, let server handle it but don't block
                console.log('Validation will be checked by server');
            }
            
            // Allow form to submit
            return true;
        });
        
        // Real-time visual feedback only - don't block
        const statusSelect = form.querySelector('[name="status"]');
        const currentStatus = form.querySelector('[name="current_status"]').value;
        
        if (statusSelect) {
            statusSelect.addEventListener('change', function() {
                this.classList.remove('is-valid', 'is-invalid');
                if (this.value && this.value === currentStatus) {
                    this.classList.add('is-invalid');
                } else if (this.value) {
                    this.classList.add('is-valid');
                }
            });
        }
    }
}

/**
 * Auto-close Alerts
 */
function initializeAlertAutoClose() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            if (bootstrap.Alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);
}

/**
 * Show Toast Notification
 */
function showToast(message, type = 'success') {
    // Create toast container if doesn't exist
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }
    
    // Toast types
    const toastTypes = {
        success: { icon: 'fa-check-circle', bg: 'success', text: 'Success!' },
        error: { icon: 'fa-exclamation-circle', bg: 'danger', text: 'Error!' },
        warning: { icon: 'fa-exclamation-triangle', bg: 'warning', text: 'Warning!' },
        info: { icon: 'fa-info-circle', bg: 'info', text: 'Info' }
    };
    
    const toastInfo = toastTypes[type] || toastTypes.info;
    
    // Create toast element
    const toastEl = document.createElement('div');
    toastEl.className = 'toast';
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');
    
    toastEl.innerHTML = `
        <div class="toast-header bg-${toastInfo.bg} text-white">
            <i class="fas ${toastInfo.icon} me-2"></i>
            <strong class="me-auto">${toastInfo.text}</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body">
            ${message}
        </div>
    `;
    
    toastContainer.appendChild(toastEl);
    
    // Show toast
    const toast = new bootstrap.Toast(toastEl, {
        autohide: true,
        delay: 3000
    });
    toast.show();
    
    // Remove toast element after hidden
    toastEl.addEventListener('hidden.bs.toast', function() {
        toastEl.remove();
    });
}

/**
 * Animate Page Load
 */
function animatePageLoad() {
    // Fade in cards with stagger effect
    const cards = document.querySelectorAll('.glass-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * index);
    });
    
    // Animate timeline items
    animateTimelineItems();
}

/**
 * Animate Timeline Items on Scroll
 */
function animateTimelineItems() {
    const timelineItems = document.querySelectorAll('.timeline-item');
    
    if (timelineItems.length === 0) return;
    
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
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    timelineItems.forEach(item => {
        observer.observe(item);
    });
}

/**
 * Keyboard Shortcuts
 */
function initializeKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + P = Print
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            window.print();
        }
        
        // Ctrl/Cmd + C = Copy Tracking (when not in input)
        if ((e.ctrlKey || e.metaKey) && e.key === 'c' && !e.target.matches('input, textarea')) {
            const tracking = courierData.tracking;
            navigator.clipboard.writeText(tracking).then(() => {
                showToast('Tracking number copied!', 'success');
            });
        }
        
        // Ctrl/Cmd + N = Navigate
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            navigateToAddress();
        }
        
        // Ctrl/Cmd + S = Share
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            shareTracking();
        }
        
        // ESC = Back to My Couriers
        if (e.key === 'Escape') {
            const backBtn = document.querySelector('.btn-secondary');
            if (backBtn) {
                backBtn.click();
            }
        }
    });
}

/**
 * Smooth Scroll to Element
 */
function scrollToElement(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

/**
 * Print Page (Custom)
 */
function printPage() {
    // Show print-friendly message
    showToast('Opening print dialog...', 'info');
    
    setTimeout(() => {
        window.print();
    }, 500);
}

/**
 * Confirm Status Update (Optional Enhancement)
 */
function confirmStatusUpdate() {
    const form = document.getElementById('statusUpdateForm');
    const statusSelect = form.querySelector('[name="status"]');
    const selectedStatus = statusSelect.options[statusSelect.selectedIndex].text;
    
    return confirm(`Are you sure you want to update the status to "${selectedStatus}"?`);
}

/**
 * Format Phone Number (Display)
 */
function formatPhoneNumber(phone) {
    // Remove all non-digit characters
    const cleaned = phone.replace(/\D/g, '');
    
    // Format as +92-XXX-XXXXXXX
    if (cleaned.length === 11 && cleaned.startsWith('0')) {
        return `+92-${cleaned.substring(1, 4)}-${cleaned.substring(4)}`;
    } else if (cleaned.length === 12 && cleaned.startsWith('92')) {
        return `+${cleaned.substring(0, 2)}-${cleaned.substring(2, 5)}-${cleaned.substring(5)}`;
    }
    
    return phone;
}

/**
 * Show Loading Overlay
 */
function showLoadingOverlay(message = 'Loading...') {
    const overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    `;
    
    overlay.innerHTML = `
        <div style="text-align: center; color: white;">
            <i class="fas fa-spinner fa-spin fa-3x mb-3"></i>
            <p style="font-size: 1.2rem; font-weight: 600;">${message}</p>
        </div>
    `;
    
    document.body.appendChild(overlay);
}

/**
 * Hide Loading Overlay
 */
function hideLoadingOverlay() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

/**
 * Validate Form Before Submit (Additional Check)
 */
function validateStatusForm() {
    const form = document.getElementById('statusUpdateForm');
    const status = form.querySelector('[name="status"]').value;
    
    if (!status || status === '') {
        showToast('Please select a status before submitting!', 'error');
        return false;
    }
    
    return true;
}

// Export functions for global access
window.navigateToAddress = navigateToAddress;
window.shareTracking = shareTracking;
window.printPage = printPage;
window.showToast = showToast;
