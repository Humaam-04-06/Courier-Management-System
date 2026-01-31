/**
 * Contact Page JavaScript
 * Courier Management System
 * Form validation, animations, and interactions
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
            delay: 0
        });
    }
    
    // =============================================
    // FORM VALIDATION
    // =============================================
    const contactForm = document.getElementById('contactForm');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            if (!contactForm.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            contactForm.classList.add('was-validated');
            
            // Additional custom validation
            const fullName = document.getElementById('full_name');
            const email = document.getElementById('email');
            const subject = document.getElementById('subject');
            const message = document.getElementById('message');
            
            // Validate full name (minimum 3 characters)
            if (fullName && fullName.value.trim().length < 3) {
                fullName.setCustomValidity('Name must be at least 3 characters');
                e.preventDefault();
            } else if (fullName) {
                fullName.setCustomValidity('');
            }
            
            // Validate subject (minimum 5 characters)
            if (subject && subject.value.trim().length < 5) {
                subject.setCustomValidity('Subject must be at least 5 characters');
                e.preventDefault();
            } else if (subject) {
                subject.setCustomValidity('');
            }
            
            // Validate message (minimum 20 characters)
            if (message && message.value.trim().length < 20) {
                message.setCustomValidity('Message must be at least 20 characters');
                e.preventDefault();
            } else if (message) {
                message.setCustomValidity('');
            }
        }, false);
        
        // Real-time validation feedback
        const formInputs = contactForm.querySelectorAll('input, textarea');
        formInputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (contactForm.classList.contains('was-validated')) {
                    this.checkValidity();
                }
            });
            
            input.addEventListener('input', function() {
                if (this.validity.valid) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                }
            });
        });
    }
    
    // =============================================
    // CHARACTER COUNTER FOR MESSAGE
    // =============================================
    const messageField = document.getElementById('message');
    const charCount = document.getElementById('charCount');
    
    if (messageField && charCount) {
        messageField.addEventListener('input', function() {
            const count = this.value.length;
            charCount.textContent = count;
            
            // Color coding
            if (count < 20) {
                charCount.style.color = '#dc3545'; // Red
            } else if (count < 100) {
                charCount.style.color = '#ffc107'; // Yellow
            } else {
                charCount.style.color = '#28a745'; // Green
            }
            
            // Prevent exceeding 500 characters
            if (count > 500) {
                this.value = this.value.substring(0, 500);
                charCount.textContent = '500';
            }
        });
        
        // Initialize counter
        charCount.textContent = messageField.value.length;
    }
    
    // =============================================
    // PHONE NUMBER FORMATTING
    // =============================================
    const phoneInput = document.getElementById('phone');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
            
            // Format as +92-XXX-XXXXXXX
            if (value.length > 0) {
                if (value.startsWith('92')) {
                    value = value.substring(2);
                } else if (value.startsWith('0')) {
                    value = value.substring(1);
                }
                
                let formatted = '+92';
                if (value.length > 0) {
                    formatted += '-' + value.substring(0, 3);
                }
                if (value.length > 3) {
                    formatted += '-' + value.substring(3, 10);
                }
                
                e.target.value = formatted;
            }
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
    // INITIALIZE TOOLTIPS
    // =============================================
    if (typeof bootstrap !== 'undefined') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // =============================================
    // AUTO-DISMISS ALERTS
    // =============================================
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // Auto-dismiss success alerts after 5 seconds
        if (alert.classList.contains('alert-success')) {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        }
    });
    
    // =============================================
    // OFFICE CARD CLICK TO EXPAND
    // =============================================
    const officeCards = document.querySelectorAll('.office-card');
    officeCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on a link or button
            if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') {
                return;
            }
            
            // Toggle active class for visual feedback
            this.classList.toggle('active');
        });
    });
    
    // =============================================
    // SOCIAL LINK TRACKING (Optional Analytics)
    // =============================================
    const socialLinks = document.querySelectorAll('.social-link');
    socialLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const platform = this.getAttribute('title');
            console.log('Social link clicked:', platform);
            // You can add analytics tracking here
        });
    });
    
    // =============================================
    // PARALLAX EFFECT ON HERO
    // =============================================
    const hero = document.querySelector('.contact-hero');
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
    // PREVENT FORM DOUBLE SUBMISSION
    // =============================================
    if (contactForm) {
        contactForm.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && this.checkValidity()) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                
                // Re-enable after 3 seconds (in case of error)
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Message';
                }, 3000);
            }
        });
    }
    
    // =============================================
    // KEYBOARD SHORTCUTS
    // =============================================
    document.addEventListener('keydown', function(e) {
        // Ctrl + / = Focus on message field
        if (e.ctrlKey && e.key === '/') {
            e.preventDefault();
            if (messageField) {
                messageField.focus();
            }
        }
        
        // Escape = Clear form
        if (e.key === 'Escape' && contactForm) {
            if (confirm('Clear the form?')) {
                contactForm.reset();
                contactForm.classList.remove('was-validated');
                if (charCount) charCount.textContent = '0';
            }
        }
        
        // Ctrl + H = Home
        if (e.ctrlKey && e.key === 'h') {
            e.preventDefault();
            window.location.href = 'index.php';
        }
    });
    
    // =============================================
    // COPY TO CLIPBOARD (For contact info)
    // =============================================
    function copyToClipboard(text, element) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                showCopyFeedback(element);
            }).catch(err => {
                console.error('Copy failed:', err);
            });
        } else {
            // Fallback for older browsers
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                showCopyFeedback(element);
            } catch (err) {
                console.error('Copy failed:', err);
            }
            document.body.removeChild(textarea);
        }
    }
    
    function showCopyFeedback(element) {
        const originalText = element.textContent;
        element.textContent = 'Copied!';
        element.style.color = '#28a745';
        
        setTimeout(() => {
            element.textContent = originalText;
            element.style.color = '';
        }, 2000);
    }
    
    // Add click handlers for copy functionality
    document.querySelectorAll('.contact-detail a[href^="tel:"], .contact-detail a[href^="mailto:"]').forEach(link => {
        const copyIcon = document.createElement('i');
        copyIcon.className = 'fas fa-copy ms-2';
        copyIcon.style.cursor = 'pointer';
        copyIcon.style.fontSize = '0.85em';
        copyIcon.style.opacity = '0.7';
        copyIcon.title = 'Click to copy';
        
        copyIcon.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const textToCopy = link.textContent.trim();
            copyToClipboard(textToCopy, this);
        });
        
        link.appendChild(copyIcon);
    });
    
    // =============================================
    // SCROLL TO TOP BUTTON REMOVED
    // =============================================
    // Scroll to top button removed to prevent conflict with NLP chat widget
    // Users can still scroll to top using keyboard shortcut (Escape key)
    
    // =============================================
    // CONSOLE MESSAGE
    // =============================================
    console.log('%c🚀 Courier Management System', 'color: #007BFF; font-size: 20px; font-weight: bold;');
    console.log('%cContact Page Loaded Successfully!', 'color: #28a745; font-size: 14px;');
    console.log('%cKeyboard Shortcuts:', 'color: #007BFF; font-size: 12px; font-weight: bold;');
    console.log('Ctrl + / : Focus on message field');
    console.log('Ctrl + H : Go to Home');
    console.log('Escape   : Clear form');
    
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
