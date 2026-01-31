/**
 * About Page JavaScript - Courier Management System
 * Animated counters, scroll effects, and interactive features
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize all functions
    initAnimatedCounters();
    initScrollAnimations();
    initSmoothScroll();
    
});

/**
 * Animated Counter Function
 * Counts from 0 to target number with easing animation
 */
function initAnimatedCounters() {
    const counters = document.querySelectorAll('.stat-number');
    
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                entry.target.classList.add('counted');
                animateCounter(entry.target);
            }
        });
    }, observerOptions);
    
    counters.forEach(counter => {
        observer.observe(counter);
    });
}

function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60 FPS
    let current = 0;
    
    const timer = setInterval(() => {
        current += increment;
        
        if (current >= target) {
            element.textContent = formatNumber(target);
            clearInterval(timer);
        } else {
            element.textContent = formatNumber(Math.floor(current));
        }
    }, 16);
}

function formatNumber(num) {
    if (num >= 1000) {
        return (num / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
    }
    return num.toString();
}

/**
 * Scroll Animations
 * Fade in elements as they enter viewport
 */
function initScrollAnimations() {
    const animatedElements = document.querySelectorAll(
        '.stat-card, .feature-card, .service-preview-card, .team-card, .mission-card, .vision-card'
    );
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    animatedElements.forEach(element => {
        // Set initial state
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
        element.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        
        observer.observe(element);
    });
}

/**
 * Smooth Scroll for Anchor Links
 */
function initSmoothScroll() {
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                e.preventDefault();
                
                const offsetTop = targetElement.offsetTop - 80; // Account for fixed navbar
                
                window.scrollTo({
                    top: offsetTop,
                    behavior: 'smooth'
                });
            }
        });
    });
}

/**
 * Add hover effect to cards
 */
document.querySelectorAll('.stat-card, .feature-card, .service-preview-card, .team-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-10px)';
    });
    
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});

/**
 * Parallax effect for hero shapes
 */
window.addEventListener('scroll', function() {
    const scrolled = window.pageYOffset;
    const heroShapes = document.querySelectorAll('.hero-shape');
    
    heroShapes.forEach((shape, index) => {
        const speed = 0.5 + (index * 0.2);
        const yPos = -(scrolled * speed);
        shape.style.transform = `translateY(${yPos}px)`;
    });
});

/**
 * Add animation delay to cards
 */
function addStaggeredAnimation(selector, baseDelay = 100) {
    const elements = document.querySelectorAll(selector);
    
    elements.forEach((element, index) => {
        element.style.animationDelay = `${baseDelay * index}ms`;
    });
}

// Apply staggered animations
addStaggeredAnimation('.stat-card', 100);
addStaggeredAnimation('.feature-card', 150);
addStaggeredAnimation('.service-preview-card', 100);
addStaggeredAnimation('.team-card', 150);

/**
 * Lazy load animations for better performance
 */
const lazyAnimationObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate');
            lazyAnimationObserver.unobserve(entry.target);
        }
    });
}, {
    threshold: 0.1
});

// Observe all animated sections
document.querySelectorAll('section').forEach(section => {
    lazyAnimationObserver.observe(section);
});

/**
 * Add pulse animation to icons on hover
 */
document.querySelectorAll('.stat-icon, .feature-icon, .service-badge').forEach(icon => {
    icon.addEventListener('mouseenter', function() {
        this.style.animation = 'pulse 0.6s ease';
    });
    
    icon.addEventListener('animationend', function() {
        this.style.animation = '';
    });
});

// Add pulse animation keyframes dynamically
const style = document.createElement('style');
style.innerHTML = `
    @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }
`;
document.head.appendChild(style);

/**
 * Progress bar animation for scroll
 */
function updateScrollProgress() {
    const windowHeight = window.innerHeight;
    const documentHeight = document.documentElement.scrollHeight - windowHeight;
    const scrolled = window.pageYOffset;
    const progress = (scrolled / documentHeight) * 100;
    
    // You can use this progress value for a progress bar if needed
    // console.log(`Scroll Progress: ${progress.toFixed(2)}%`);
}

window.addEventListener('scroll', updateScrollProgress);

/**
 * Smooth reveal animation for mission/vision cards
 */
const missionVisionCards = document.querySelectorAll('.mission-card, .vision-card');

const cardObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'scale(1)';
        }
    });
}, {
    threshold: 0.2
});

missionVisionCards.forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'scale(0.95)';
    card.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
    cardObserver.observe(card);
});

/**
 * Add typing effect to hero title (optional enhancement)
 */
function typeWriterEffect(element, text, speed = 100) {
    let i = 0;
    element.textContent = '';
    
    function type() {
        if (i < text.length) {
            element.textContent += text.charAt(i);
            i++;
            setTimeout(type, speed);
        }
    }
    
    type();
}

/**
 * Initialize tooltips (if Bootstrap tooltips are used)
 */
if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Add loading state management
 */
window.addEventListener('load', function() {
    document.body.classList.add('loaded');
    
    // Trigger initial animations
    setTimeout(() => {
        document.querySelectorAll('.hero-badge, .hero-title, .hero-description').forEach(el => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        });
    }, 100);
});

/**
 * Prevent animation replay on window resize
 */
let resizeTimer;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        // Recalculate positions if needed
        console.log('Window resized - animations adjusted');
    }, 250);
});

/**
 * Add click effect to CTA button
 */
const ctaButton = document.querySelector('.cta-section .btn');
if (ctaButton) {
    ctaButton.addEventListener('click', function(e) {
        this.style.transform = 'scale(0.95)';
        setTimeout(() => {
            this.style.transform = 'scale(1)';
        }, 150);
    });
}

/**
 * Intersection Observer for better performance
 * Only animate elements when they are visible
 */
const performanceObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            // Element is visible, enable animations
            entry.target.style.animationPlayState = 'running';
        } else {
            // Element is not visible, pause animations
            entry.target.style.animationPlayState = 'paused';
        }
    });
}, {
    threshold: 0
});

// Observe all animated elements for performance optimization
document.querySelectorAll('[class*="animation"]').forEach(element => {
    performanceObserver.observe(element);
});

console.log('About page initialized successfully! 🚀');
