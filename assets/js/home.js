/**
 * Home Page JavaScript
 * Interactive features and animations
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Tracking Form Handler
    const trackingForm = document.getElementById('trackingForm');
    const trackingNumber = document.getElementById('trackingNumber');
    const trackingResult = document.getElementById('trackingResult');
    
    if (trackingForm) {
        trackingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const number = trackingNumber.value.trim();
            
            if (!number) {
                showAlert('Please enter a tracking number', 'warning');
                return;
            }
            
            // Show loading state
            trackingResult.style.display = 'block';
            trackingResult.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Tracking your package...</p></div>';
            
            // Simulate tracking (In real app, this would be an AJAX call)
            setTimeout(() => {
                // For demo purposes, redirect to track page
                window.location.href = `track.php?number=${encodeURIComponent(number)}`;
            }, 1000);
        });
    }
    
    // Smooth Scroll for Hero Buttons
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href === '#tracking') {
                e.preventDefault();
                const trackingWidget = document.querySelector('.tracking-widget');
                if (trackingWidget) {
                    trackingWidget.scrollIntoView({ 
                        behavior: 'smooth',
                        block: 'center'
                    });
                    // Focus on input after scroll
                    setTimeout(() => {
                        trackingNumber.focus();
                    }, 500);
                }
            }
        });
    });
    
    // Animated Counter for Statistics
    function animateCounter(element) {
        const target = parseInt(element.getAttribute('data-target'));
        if (isNaN(target) || target <= 0) {
            element.textContent = '0';
            return;
        }
        
        const duration = 2000; // 2 seconds
        const steps = 60;
        const increment = target / steps;
        let current = 0;
        
        // Set initial value to 0
        element.textContent = '0';
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                element.textContent = target.toLocaleString();
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(current).toLocaleString();
            }
        }, duration / steps);
    }
    
    // Intersection Observer for Counter Animation
    const statObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                entry.target.classList.add('animated');
                animateCounter(entry.target);
            }
        });
    }, {
        threshold: 0.5
    });
    
    // Observe all stat values
    document.querySelectorAll('.stat-value[data-target]').forEach(stat => {
        statObserver.observe(stat);
    });
    
    // Fallback: Set stats immediately if animation fails
    setTimeout(() => {
        document.querySelectorAll('.stat-value[data-target]').forEach(stat => {
            const target = parseInt(stat.getAttribute('data-target'));
            if (!isNaN(target) && target > 0 && stat.textContent === '0') {
                stat.textContent = target.toLocaleString();
            }
        });
    }, 3000); // After 3 seconds, set final values
    
    // Service Cards Hover Effect Enhancement
    const serviceCards = document.querySelectorAll('.service-card');
    serviceCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Feature Boxes Hover Effect
    const featureBoxes = document.querySelectorAll('.feature-box');
    featureBoxes.forEach(box => {
        box.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        box.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Testimonial Cards Animation on Scroll
    const testimonialObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, index * 100);
            }
        });
    }, {
        threshold: 0.1
    });
    
    document.querySelectorAll('.testimonial-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'all 0.5s ease';
        testimonialObserver.observe(card);
    });
    
    // Parallax Effect for Hero Section
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const heroShapes = document.querySelectorAll('.hero-shape');
        
        heroShapes.forEach((shape, index) => {
            const speed = 0.5 + (index * 0.1);
            shape.style.transform = `translateY(${scrolled * speed}px)`;
        });
    });
    
    // Add active class to navigation on scroll (excluding services section)
    window.addEventListener('scroll', function() {
        const sections = document.querySelectorAll('section[id]');
        const scrollY = window.pageYOffset;
        
        sections.forEach(section => {
            const sectionHeight = section.offsetHeight;
            const sectionTop = section.offsetTop - 100;
            const sectionId = section.getAttribute('id');
            
            // Skip services section highlighting since it's removed from homepage
            if (sectionId === 'services' || sectionId === 'recent-deliveries') {
                return;
            }
            
            if (scrollY > sectionTop && scrollY <= sectionTop + sectionHeight) {
                document.querySelectorAll(`a[href*="${sectionId}"]`).forEach(link => {
                    link.classList.add('active');
                });
            } else {
                document.querySelectorAll(`a[href*="${sectionId}"]`).forEach(link => {
                    link.classList.remove('active');
                });
            }
        });
    });
    
    // Add entrance animations to sections
    const sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
            }
        });
    }, {
        threshold: 0.1
    });
    
    document.querySelectorAll('section').forEach(section => {
        sectionObserver.observe(section);
    });
    
    // CTA Buttons Pulse Effect
    const ctaButtons = document.querySelectorAll('.cta-buttons .btn');
    setInterval(() => {
        ctaButtons.forEach(btn => {
            btn.style.transform = 'scale(1.05)';
            setTimeout(() => {
                btn.style.transform = 'scale(1)';
            }, 200);
        });
    }, 3000);
    
});

/**
 * Show alert notification
 */
function showAlert(message, type = 'info') {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '9999';
    alert.style.minWidth = '300px';
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alert);
    
    setTimeout(() => {
        alert.remove();
    }, 4000);
}

/**
 * Lazy load images (if implemented)
 */
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.add('loaded');
                observer.unobserve(img);
            }
        });
    });
    
    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}

/**
 * Add CSS class for fade-in animation
 */
const style = document.createElement('style');
style.textContent = `
    .fade-in {
        animation: fadeIn 0.8s ease-in;
    }
    
    @keyframes fadeIn {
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
