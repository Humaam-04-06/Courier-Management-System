/**
 * Track Page JavaScript
 * Public tracking functionality with animations
 */

document.addEventListener('DOMContentLoaded', function() {
    // Focus on tracking input
    const trackingInput = document.getElementById('tracking_number');
    if (trackingInput && !trackingInput.value) {
        trackingInput.focus();
    }

    // Form validation
    const trackingForm = document.querySelector('.tracking-form');
    if (trackingForm) {
        trackingForm.addEventListener('submit', function(e) {
            const input = document.getElementById('tracking_number');
            const value = input.value.trim();
            
            if (value.length < 5) {
                e.preventDefault();
                showError('Please enter a valid tracking number (minimum 5 characters)');
                input.focus();
                return false;
            }
            
            // Show loading state
            const submitBtn = trackingForm.querySelector('button[type="submit"]');
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Tracking...';
            submitBtn.disabled = true;
        });
    }

    // Auto-format tracking number input
    if (trackingInput) {
        trackingInput.addEventListener('input', function(e) {
            // Convert to uppercase
            this.value = this.value.toUpperCase();
            
            // Remove special characters except letters and numbers
            this.value = this.value.replace(/[^A-Z0-9]/g, '');
        });
    }

    // Animate results on load
    const trackingResults = document.querySelector('.tracking-results');
    if (trackingResults) {
        trackingResults.style.opacity = '0';
        trackingResults.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            trackingResults.style.transition = 'all 0.5s ease';
            trackingResults.style.opacity = '1';
            trackingResults.style.transform = 'translateY(0)';
        }, 100);
    }

    // Enable keyboard shortcut (Ctrl/Cmd + K) to focus tracking input
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            if (trackingInput) {
                trackingInput.focus();
                trackingInput.select();
            }
        }
    });
});

/**
 * Show Error Message
 */
function showError(message) {
    // Remove existing error if any
    const existingError = document.querySelector('.alert-danger');
    if (existingError) {
        existingError.remove();
    }

    // Create new error alert
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger';
    alert.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    
    const form = document.querySelector('.tracking-form');
    form.appendChild(alert);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-10px)';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
}

/**
 * Copy Tracking Number
 */
function copyTrackingNumber() {
    const trackingNum = document.querySelector('.tracking-num');
    if (trackingNum) {
        const text = trackingNum.textContent.replace('Tracking #: ', '').trim();
        
        navigator.clipboard.writeText(text).then(() => {
            // Show success feedback
            const originalText = trackingNum.innerHTML;
            trackingNum.innerHTML = '<i class="fas fa-check"></i> Copied!';
            trackingNum.style.color = '#28a745';
            
            setTimeout(() => {
                trackingNum.innerHTML = originalText;
                trackingNum.style.color = '';
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy:', err);
        });
    }
}

// Add click handler to tracking number
document.addEventListener('DOMContentLoaded', function() {
    const trackingNum = document.querySelector('.tracking-num');
    if (trackingNum) {
        trackingNum.style.cursor = 'pointer';
        trackingNum.title = 'Click to copy tracking number';
        trackingNum.addEventListener('click', copyTrackingNumber);
    }
});

/**
 * Share Tracking Link
 */
function shareTracking() {
    const trackingNumber = document.getElementById('tracking_number').value;
    const url = `${window.location.origin}${window.location.pathname}?tracking=${trackingNumber}`;
    
    if (navigator.share) {
        navigator.share({
            title: 'Track Courier',
            text: `Track your courier: ${trackingNumber}`,
            url: url
        }).catch(err => console.log('Share failed:', err));
    } else {
        // Fallback: Copy to clipboard
        navigator.clipboard.writeText(url).then(() => {
            alert('Tracking link copied to clipboard!');
        });
    }
}

/**
 * Print Tracking Details
 */
function printTracking() {
    window.print();
}

/**
 * Scroll to Results
 */
function scrollToResults() {
    const results = document.querySelector('.tracking-results');
    if (results) {
        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Auto-scroll to results if they exist
document.addEventListener('DOMContentLoaded', function() {
    const trackingResults = document.querySelector('.tracking-results');
    if (trackingResults) {
        setTimeout(() => {
            scrollToResults();
        }, 500);
    }
});

/**
 * Check URL Parameters for Pre-filled Tracking
 */
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tracking = urlParams.get('tracking');
    
    if (tracking && !document.querySelector('.tracking-results')) {
        const trackingInput = document.getElementById('tracking_number');
        if (trackingInput) {
            trackingInput.value = tracking;
            // Auto-submit form
            const form = document.querySelector('.tracking-form');
            if (form) {
                setTimeout(() => {
                    form.submit();
                }, 500);
            }
        }
    }
});

/**
 * Refresh Tracking Data
 */
function refreshTracking() {
    const form = document.querySelector('.tracking-form');
    if (form) {
        form.submit();
    }
}
