/**
 * Services Page JavaScript
 * Courier Management System
 * Handles animations, scroll effects, and interactions
 */

(function() {
    'use strict';
    
    // =============================================
    // INITIALIZE AOS (Animate On Scroll)
    // =============================================
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            mirror: false,
            offset: 100,
            delay: 0,
            anchorPlacement: 'top-bottom'
        });
    }
    
    // =============================================
    // SMOOTH SCROLL FOR ANCHOR LINKS
    // =============================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // =============================================
    // SCROLL TO TOP BUTTON REMOVED
    // =============================================
    // Scroll to top button removed to prevent conflict with NLP chat widget
    // Users can still scroll to top using keyboard shortcut (Escape key)
    
    // =============================================
    // SERVICE CARD INTERACTIONS
    // =============================================
    const serviceCards = document.querySelectorAll('.service-card');
    
    serviceCards.forEach(card => {
        // Add hover sound effect (optional)
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        // Add click effect
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on a button or link
            if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') {
                return;
            }
            
            // Find the book button and trigger it
            const bookBtn = this.querySelector('.btn-book');
            if (bookBtn) {
                bookBtn.click();
            }
        });
    });
    
    // =============================================
    // PARALLAX EFFECT ON HERO
    // =============================================
    const hero = document.querySelector('.services-hero');
    if (hero) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const heroOverlay = hero.querySelector('.hero-overlay');
            if (heroOverlay && scrolled < hero.offsetHeight) {
                heroOverlay.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });
    }
    
    // =============================================
    // FEATURE LIST ANIMATION ON HOVER
    // =============================================
    const featureLists = document.querySelectorAll('.features-list li');
    featureLists.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.05}s`;
    });
    
    // =============================================
    // PRICE VALUE ANIMATION (Counter Effect)
    // =============================================
    function animatePriceValues() {
        const priceValues = document.querySelectorAll('.price-value');
        
        priceValues.forEach(priceEl => {
            const text = priceEl.textContent;
            const match = text.match(/PKR\s*([\d,]+)/);
            
            if (match) {
                const targetValue = parseInt(match[1].replace(/,/g, ''));
                let currentValue = 0;
                const duration = 1000; // 1 second
                const increment = targetValue / (duration / 16); // 60 FPS
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const counter = setInterval(() => {
                                currentValue += increment;
                                if (currentValue >= targetValue) {
                                    currentValue = targetValue;
                                    clearInterval(counter);
                                }
                                priceEl.textContent = 'PKR ' + Math.floor(currentValue).toLocaleString();
                            }, 16);
                            
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.5 });
                
                observer.observe(priceEl);
            }
        });
    }
    
    // Initialize price animations
    animatePriceValues();
    
    // =============================================
    // STAT BADGES PULSE EFFECT
    // =============================================
    const statBadges = document.querySelectorAll('.stat-badge');
    statBadges.forEach(badge => {
        badge.addEventListener('mouseenter', function() {
            this.style.animation = 'pulse 0.5s ease';
        });
        
        badge.addEventListener('animationend', function() {
            this.style.animation = '';
        });
    });
    
    // =============================================
    // LAZY LOADING FOR IMAGES (if any added later)
    // =============================================
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        const lazyImages = document.querySelectorAll('img.lazy');
        lazyImages.forEach(img => imageObserver.observe(img));
    }
    
    // =============================================
    // TOOLTIP INITIALIZATION (Bootstrap)
    // =============================================
    if (typeof bootstrap !== 'undefined') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // =============================================
    // PREVENT DOUBLE CLICK ON BUTTONS
    // =============================================
    const allButtons = document.querySelectorAll('button, .btn');
    allButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (this.disabled) return;
            
            this.disabled = true;
            setTimeout(() => {
                this.disabled = false;
            }, 1000);
        });
    });
    
    // =============================================
    // KEYBOARD SHORTCUTS
    // =============================================
    document.addEventListener('keydown', function(e) {
        // Ctrl + H = Home
        if (e.ctrlKey && e.key === 'h') {
            e.preventDefault();
            window.location.href = 'index.php';
        }
        
        // Ctrl + B = Book Courier (if customer)
        if (e.ctrlKey && e.key === 'b') {
            e.preventDefault();
            const bookBtn = document.querySelector('.btn-book');
            if (bookBtn) {
                bookBtn.click();
            }
        }
        
        // Escape = Scroll to top
        if (e.key === 'Escape') {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    });
    
    // =============================================
    // CONSOLE MESSAGE (Developer Info)
    // =============================================
    console.log('%c🚀 Courier Management System', 'color: #007BFF; font-size: 20px; font-weight: bold;');
    console.log('%cServices Page Loaded Successfully!', 'color: #28a745; font-size: 14px;');
    console.log('%cKeyboard Shortcuts:', 'color: #007BFF; font-size: 12px; font-weight: bold;');
    console.log('Ctrl + H : Go to Home');
    console.log('Ctrl + B : Book Courier');
    console.log('Escape   : Scroll to Top');
    
    // =============================================
    // PAGE LOAD ANIMATION
    // =============================================
    window.addEventListener('load', function() {
        document.body.classList.add('loaded');
        
        // Trigger AOS refresh
        if (typeof AOS !== 'undefined') {
            AOS.refresh();
        }
    });
    
    // =============================================
    // REFRESH AOS ON WINDOW RESIZE
    // =============================================
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (typeof AOS !== 'undefined') {
                AOS.refresh();
            }
        }, 250);
    });
    
})();
