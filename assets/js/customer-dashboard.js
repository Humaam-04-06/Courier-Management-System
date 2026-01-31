/**
 * Customer Dashboard JavaScript
 * Animated counter, smooth transitions, and interactive features
 */

// Wait for DOM to load
document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // ANIMATED NUMBER COUNTER
    // ========================================
    
    const animateCounter = (element, target, duration = 2000) => {
        const start = 0;
        const increment = target / (duration / 16); // 60fps
        let current = start;
        
        const updateCounter = () => {
            current += increment;
            if (current < target) {
                element.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                element.textContent = target;
            }
        };
        
        updateCounter();
    };
    
    // Animate all stat numbers
    const statNumbers = document.querySelectorAll('.stat-number[data-target]');
    statNumbers.forEach(stat => {
        const target = parseInt(stat.getAttribute('data-target'));
        
        // Use Intersection Observer for scroll-triggered animation
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(stat, target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(stat);
    });
    
    // ========================================
    // SMOOTH SCROLL FOR ANCHOR LINKS
    // ========================================
    
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // ========================================
    // STAT CARD INTERACTIONS
    // ========================================
    
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // ========================================
    // TRACKING BADGE COPY ANIMATION
    // ========================================
    
    const trackingBadges = document.querySelectorAll('.tracking-badge');
    trackingBadges.forEach(badge => {
        badge.addEventListener('click', function() {
            // Add copied animation
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // ========================================
    // QUICK ACTION HOVER EFFECTS
    // ========================================
    
    const quickActions = document.querySelectorAll('.quick-action-item');
    quickActions.forEach(action => {
        action.addEventListener('mouseenter', function() {
            const icon = this.querySelector('.action-icon');
            icon.style.transform = 'scale(1.1) rotate(10deg)';
        });
        
        action.addEventListener('mouseleave', function() {
            const icon = this.querySelector('.action-icon');
            icon.style.transform = 'scale(1) rotate(0deg)';
        });
    });
    
    // ========================================
    // TABLE ROW HOVER ANIMATION
    // ========================================
    
    const tableRows = document.querySelectorAll('.booking-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(0, 123, 255, 0.08)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });
    
    // ========================================
    // WELCOME MESSAGE TIME-BASED
    // ========================================
    
    const updateWelcomeMessage = () => {
        const hour = new Date().getHours();
        const dashboardTitle = document.querySelector('.dashboard-title');
        
        if (dashboardTitle) {
            const nameText = dashboardTitle.textContent;
            let greeting = 'Welcome back';
            
            if (hour < 12) {
                greeting = 'Good morning';
            } else if (hour < 17) {
                greeting = 'Good afternoon';
            } else {
                greeting = 'Good evening';
            }
            
            // Update only if contains "Welcome back"
            if (nameText.includes('Welcome back')) {
                const newText = nameText.replace('Welcome back', greeting);
                dashboardTitle.innerHTML = dashboardTitle.innerHTML.replace('Welcome back', greeting);
            }
        }
    };
    
    updateWelcomeMessage();
    
    // ========================================
    // REFRESH STATS BUTTON (if exists)
    // ========================================
    
    const refreshBtn = document.querySelector('#refreshStats');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            // Add spinning animation
            const icon = this.querySelector('i');
            icon.classList.add('fa-spin');
            
            // Simulate refresh (replace with actual AJAX call)
            setTimeout(() => {
                icon.classList.remove('fa-spin');
                
                // Show toast notification
                showToast('Statistics refreshed!', 'success');
            }, 1500);
        });
    }
    
    // ========================================
    // TOAST NOTIFICATION SYSTEM
    // ========================================
    
    window.showToast = function(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'custom-toast toast-' + type;
        toast.textContent = message;
        
        // Style the toast
        toast.style.cssText = `
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: ${type === 'success' ? 'linear-gradient(135deg, #28a745 0%, #218838 100%)' : 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)'};
            color: #FFFFFF;
            padding: 1rem 1.5rem;
            border-radius: 50px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            font-weight: 600;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(toast);
        
        // Auto remove after 2 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 2000);
    };
    
    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================
    
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + B = Book New Courier
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            window.location.href = 'book-courier.php';
        }
        
        // Ctrl/Cmd + T = Track Courier
        if ((e.ctrlKey || e.metaKey) && e.key === 't') {
            e.preventDefault();
            window.location.href = 'track-courier.php';
        }
        
        // Ctrl/Cmd + M = My Bookings
        if ((e.ctrlKey || e.metaKey) && e.key === 'm') {
            e.preventDefault();
            window.location.href = 'my-bookings.php';
        }
        
        // Ctrl/Cmd + P = Profile
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            window.location.href = 'profile.php';
        }
    });
    
    // ========================================
    // LAZY LOAD IMAGES (if any)
    // ========================================
    
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.getAttribute('data-src');
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    lazyImages.forEach(img => imageObserver.observe(img));
    
    // ========================================
    // EMPTY STATE ANIMATION
    // ========================================
    
    const emptyState = document.querySelector('.empty-state');
    if (emptyState) {
        emptyState.style.opacity = '0';
        emptyState.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            emptyState.style.transition = 'all 0.6s ease';
            emptyState.style.opacity = '1';
            emptyState.style.transform = 'translateY(0)';
        }, 300);
    }
    
    // ========================================
    // STATUS BADGE PULSE ANIMATION
    // ========================================
    
    const statusBadges = document.querySelectorAll('.badge.bg-primary, .badge.bg-info');
    statusBadges.forEach(badge => {
        // Add subtle pulse to active shipments
        if (badge.textContent.includes('Transit') || badge.textContent.includes('Delivery')) {
            badge.style.animation = 'pulse 2s infinite';
        }
    });
    
    // ========================================
    // PROFILE AVATAR HOVER
    // ========================================
    
    const profileAvatar = document.querySelector('.profile-avatar');
    if (profileAvatar) {
        profileAvatar.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1) rotate(5deg)';
        });
        
        profileAvatar.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
    }
    
    // ========================================
    // CARD ENTRANCE ANIMATION
    // ========================================
    
    const observeCards = () => {
        const cards = document.querySelectorAll('.glass-card');
        
        const cardObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                    cardObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        cards.forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease';
            cardObserver.observe(card);
        });
    };
    
    // Run after slight delay to ensure CSS is loaded
    setTimeout(observeCards, 100);
    
    // ========================================
    // AUTO-REFRESH STATS (Optional)
    // ========================================
    
    // Uncomment to enable auto-refresh every 5 minutes
    /*
    setInterval(() => {
        // AJAX call to refresh stats
        fetch('ajax/get-customer-stats.php')
            .then(response => response.json())
            .then(data => {
                // Update stat numbers
                document.querySelector('.stat-number[data-target]').textContent = data.total_bookings;
                showToast('Stats updated!', 'success');
            })
            .catch(error => {
                console.error('Error refreshing stats:', error);
            });
    }, 300000); // 5 minutes
    */
    
    // ========================================
    // PRINT FUNCTIONALITY
    // ========================================
    
    const printBtn = document.querySelector('#printDashboard');
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            window.print();
        });
    }
    
    // ========================================
    // SEARCH/FILTER BOOKINGS (if search exists)
    // ========================================
    
    const searchInput = document.querySelector('#searchBookings');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.booking-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
    
    // ========================================
    // CONSOLE WELCOME MESSAGE
    // ========================================
    
    console.log('%c🚀 Customer Dashboard Loaded!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cKeyboard Shortcuts:', 'color: #0E0E0E; font-weight: bold;');
    console.log('Ctrl+B - Book New Courier');
    console.log('Ctrl+T - Track Courier');
    console.log('Ctrl+M - My Bookings');
    console.log('Ctrl+P - Profile');
    
});

// ========================================
// GLOBAL COPY FUNCTION (for tracking numbers)
// ========================================

window.copyToClipboard = function(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
        showToast('Failed to copy', 'error');
    });
};
