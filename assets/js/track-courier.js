/**
 * Track Courier JavaScript
 * All button functions for tracking interface
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // TRACK BOOKING FUNCTION (Click on booking item)
    // ========================================
    
    window.trackBooking = function(trackingNumber) {
        // Set the input value
        document.getElementById('trackingInput').value = trackingNumber;
        
        // Submit the form
        document.getElementById('trackingForm').submit();
    };
    
    // ========================================
    // COPY TRACKING NUMBER
    // ========================================
    
    window.copyTracking = function(trackingNumber) {
        navigator.clipboard.writeText(trackingNumber).then(() => {
            showToast('Tracking number copied to clipboard!', 'success');
        }).catch(err => {
            console.error('Failed to copy:', err);
            showToast('Failed to copy tracking number', 'error');
        });
    };
    
    // ========================================
    // SHARE TRACKING (Share button)
    // ========================================
    
    window.shareTracking = function() {
        const trackingNumber = document.querySelector('.tracking-number-display').textContent.trim();
        const url = window.location.origin + '/track.php?tracking=' + encodeURIComponent(trackingNumber);
        
        // Check if Web Share API is available
        if (navigator.share) {
            navigator.share({
                title: 'Track Your Courier',
                text: `Track your shipment with tracking number: ${trackingNumber}`,
                url: url
            }).then(() => {
                showToast('Shared successfully!', 'success');
            }).catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Share failed:', err);
                    fallbackShare(url);
                }
            });
        } else {
            // Fallback: Copy link to clipboard
            fallbackShare(url);
        }
    };
    
    function fallbackShare(url) {
        navigator.clipboard.writeText(url).then(() => {
            showToast('Tracking link copied to clipboard!', 'success');
        }).catch(err => {
            console.error('Failed to copy:', err);
            showToast('Failed to copy link', 'error');
        });
    }
    
    // ========================================
    // TOAST NOTIFICATION
    // ========================================
    
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'copy-toast';
        
        // Set icon and color based on type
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
    
    // ========================================
    // PRINT FUNCTIONALITY
    // ========================================
    
    // Print button already uses window.print() inline
    // Add custom print styling if needed
    
    // ========================================
    // SMOOTH SCROLL TO SECTION
    // ========================================
    
    const bookingItems = document.querySelectorAll('.booking-item');
    bookingItems.forEach(item => {
        item.addEventListener('click', function() {
            // Scroll to top on mobile
            if (window.innerWidth < 992) {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // ========================================
    // FORM VALIDATION
    // ========================================
    
    const trackingForm = document.getElementById('trackingForm');
    if (trackingForm) {
        trackingForm.addEventListener('submit', function(e) {
            const input = document.getElementById('trackingInput');
            
            if (!input.value.trim()) {
                e.preventDefault();
                input.classList.add('is-invalid');
                input.focus();
                showToast('Please enter a tracking number', 'warning');
                return false;
            }
            
            input.classList.remove('is-invalid');
            
            // Show loading state
            const submitBtn = trackingForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
            }
        });
        
        // Clear invalid state on input
        const trackingInput = document.getElementById('trackingInput');
        if (trackingInput) {
            trackingInput.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        }
    }
    
    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================
    
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + F = Focus on search
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const input = document.getElementById('trackingInput');
            if (input) {
                input.focus();
                input.select();
            }
        }
        
        // Ctrl/Cmd + P = Print (already default, but ensure it works)
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            // Let browser handle default print
        }
        
        // Ctrl/Cmd + B = Go to book courier
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            window.location.href = 'book-courier.php';
        }
        
        // Ctrl/Cmd + M = Go to my bookings
        if ((e.ctrlKey || e.metaKey) && e.key === 'm') {
            e.preventDefault();
            window.location.href = 'my-bookings.php';
        }
    });
    
    // ========================================
    // AUTO-REFRESH STATUS (Optional)
    // ========================================
    
    // Auto-refresh every 30 seconds if tracking a shipment
    const statusBanner = document.querySelector('.status-banner');
    if (statusBanner) {
        let refreshInterval = setInterval(() => {
            // Check if status is not 'delivered' or 'cancelled'
            const trackingNumber = document.getElementById('trackingInput').value;
            if (trackingNumber) {
                // Silently refresh in background (optional feature)
                console.log('Auto-refresh would check for updates here');
                // Implement AJAX refresh if needed
            }
        }, 30000); // 30 seconds
        
        // Clear interval when leaving page
        window.addEventListener('beforeunload', () => {
            clearInterval(refreshInterval);
        });
    }
    
    // ========================================
    // TIMELINE ANIMATIONS
    // ========================================
    
    const timelineItems = document.querySelectorAll('.timeline-item');
    timelineItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
    });
    
    // ========================================
    // HIGHLIGHT SEARCH PARAMETER
    // ========================================
    
    // If came from URL with tracking parameter, highlight it
    const urlParams = new URLSearchParams(window.location.search);
    const trackingParam = urlParams.get('tracking');
    if (trackingParam) {
        const input = document.getElementById('trackingInput');
        if (input) {
            input.value = trackingParam;
            // Auto-submit on page load if not already showing results
            if (!document.querySelector('.status-banner')) {
                trackingForm.submit();
            }
        }
    }
    
    // ========================================
    // BOOKING ITEM HIGHLIGHT EFFECT
    // ========================================
    
    const activeBooking = document.querySelector('.booking-item.active');
    if (activeBooking) {
        // Scroll active booking into view
        activeBooking.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }
    
    // ========================================
    // STATUS DOT ANIMATION
    // ========================================
    
    const statusDots = document.querySelectorAll('.status-dot');
    statusDots.forEach(dot => {
        // Add pulsing animation to active statuses
        if (dot.classList.contains('bg-primary') || dot.classList.contains('bg-info')) {
            dot.style.animation = 'pulse-dot 2s infinite';
        }
    });
    
    // ========================================
    // RESPONSIVE MENU FOR ACTIONS
    // ========================================
    
    // On small screens, make action buttons full width
    function adjustButtons() {
        const statusActions = document.querySelector('.status-actions');
        if (statusActions && window.innerWidth < 576) {
            const buttons = statusActions.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.classList.add('w-100');
            });
        }
    }
    
    adjustButtons();
    window.addEventListener('resize', adjustButtons);
    
    // ========================================
    // CONSOLE WELCOME
    // ========================================
    
    console.log('%c🚚 Track Courier Loaded!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cKeyboard Shortcuts:', 'color: #0E0E0E; font-weight: bold;');
    console.log('Ctrl+F - Focus search box');
    console.log('Ctrl+P - Print tracking details');
    console.log('Ctrl+B - Book new courier');
    console.log('Ctrl+M - View my bookings');
    
    // ========================================
    // SUCCESS MESSAGE (if any)
    // ========================================
    
    // Show toast if came from successful booking
    const urlMessage = urlParams.get('message');
    if (urlMessage === 'booked') {
        showToast('Courier booked successfully! Track your shipment below.', 'success');
    }
    
});

// ========================================
// EXTERNAL UTILITY FUNCTIONS
// ========================================

// Format date function (if needed)
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return date.toLocaleDateString('en-US', options);
}

// Status color helper
function getStatusColor(status) {
    const colors = {
        'pending': '#ffc107',
        'picked_up': '#17a2b8',
        'in_transit': '#007BFF',
        'out_for_delivery': '#28a745',
        'delivered': '#28a745',
        'cancelled': '#dc3545'
    };
    return colors[status] || '#6c757d';
}
