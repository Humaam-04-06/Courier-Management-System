/**
 * Agent Profile Page JavaScript
 * Handles form validation, password strength, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ==========================================
    // PASSWORD VISIBILITY TOGGLE
    // ==========================================
    const togglePasswordButtons = document.querySelectorAll('.toggle-password');
    
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.classList.add('active');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.classList.remove('active');
            }
        });
    });

    // ==========================================
    // PASSWORD STRENGTH METER
    // ==========================================
    const newPasswordInput = document.getElementById('new_password');
    const passwordStrength = document.getElementById('passwordStrength');
    
    if (newPasswordInput && passwordStrength) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            
            // Update strength meter
            passwordStrength.className = 'password-strength';
            const strengthBar = passwordStrength.querySelector('.strength-bar');
            const strengthText = passwordStrength.querySelector('.strength-text');
            
            if (password.length === 0) {
                strengthText.textContent = '';
                return;
            }
            
            if (strength <= 2) {
                passwordStrength.classList.add('weak');
                strengthText.textContent = 'Weak';
            } else if (strength <= 4) {
                passwordStrength.classList.add('medium');
                strengthText.textContent = 'Medium';
            } else {
                passwordStrength.classList.add('strong');
                strengthText.textContent = 'Strong';
            }
            
            // Update requirements checklist
            updatePasswordRequirements(password);
        });
    }

    // ==========================================
    // PASSWORD REQUIREMENTS CHECKER
    // ==========================================
    function updatePasswordRequirements(password) {
        // Length check
        const lengthReq = document.getElementById('req-length');
        if (password.length >= 8) {
            lengthReq.classList.add('valid');
        } else {
            lengthReq.classList.remove('valid');
        }
        
        // Uppercase check
        const uppercaseReq = document.getElementById('req-uppercase');
        if (/[A-Z]/.test(password)) {
            uppercaseReq.classList.add('valid');
        } else {
            uppercaseReq.classList.remove('valid');
        }
        
        // Lowercase check
        const lowercaseReq = document.getElementById('req-lowercase');
        if (/[a-z]/.test(password)) {
            lowercaseReq.classList.add('valid');
        } else {
            lowercaseReq.classList.remove('valid');
        }
        
        // Number check
        const numberReq = document.getElementById('req-number');
        if (/[0-9]/.test(password)) {
            numberReq.classList.add('valid');
        } else {
            numberReq.classList.remove('valid');
        }
        
        // Special character check
        const specialReq = document.getElementById('req-special');
        if (/[^A-Za-z0-9]/.test(password)) {
            specialReq.classList.add('valid');
        } else {
            specialReq.classList.remove('valid');
        }
    }

    // ==========================================
    // CALCULATE PASSWORD STRENGTH
    // ==========================================
    function calculatePasswordStrength(password) {
        let strength = 0;
        
        // Length
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        
        // Character types
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        return strength;
    }

    // ==========================================
    // PHONE NUMBER FORMATTING
    // ==========================================
    const phoneInput = document.getElementById('phone');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
            
            // Check if starts with 92
            if (value.startsWith('92')) {
                value = value.substring(2); // Remove 92
            }
            
            // Limit to 10 digits (after country code)
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            // Format: +92-XXX-XXXXXXX
            if (value.length > 0) {
                let formatted = '+92';
                if (value.length > 0) {
                    formatted += '-' + value.substring(0, 3);
                }
                if (value.length > 3) {
                    formatted += '-' + value.substring(3);
                }
                e.target.value = formatted;
            }
        });
        
        // Prevent backspace issues
        phoneInput.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value === '+92-') {
                e.preventDefault();
            }
        });
    }

    // ==========================================
    // PROFILE FORM VALIDATION
    // ==========================================
    const profileForm = document.getElementById('profileForm');
    
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            let isValid = true;
            const fullName = document.getElementById('full_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const address = document.getElementById('address').value.trim();
            const cityId = document.getElementById('city_id').value;
            
            // Full name validation
            if (fullName.length < 3) {
                showError('full_name', 'Full name must be at least 3 characters');
                isValid = false;
            }
            
            // Email validation
            if (!isValidEmail(email)) {
                showError('email', 'Please enter a valid email address');
                isValid = false;
            }
            
            // Phone validation
            if (phone.length < 14) { // +92-XXX-XXXXXXX = 15 chars minimum
                showError('phone', 'Please enter a valid phone number');
                isValid = false;
            }
            
            // Address validation
            if (address.length < 10) {
                showError('address', 'Address must be at least 10 characters');
                isValid = false;
            }
            
            // City validation
            if (!cityId || cityId === '') {
                showError('city_id', 'Please select a city');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // ==========================================
    // PASSWORD FORM VALIDATION
    // ==========================================
    const passwordForm = document.getElementById('passwordForm');
    
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            let isValid = true;
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Current password check
            if (currentPassword.length === 0) {
                showError('current_password', 'Please enter your current password');
                isValid = false;
            }
            
            // New password validation
            if (newPassword.length < 8) {
                showError('new_password', 'Password must be at least 8 characters');
                isValid = false;
            }
            
            if (!/[A-Z]/.test(newPassword)) {
                showError('new_password', 'Password must contain an uppercase letter');
                isValid = false;
            }
            
            if (!/[a-z]/.test(newPassword)) {
                showError('new_password', 'Password must contain a lowercase letter');
                isValid = false;
            }
            
            if (!/[0-9]/.test(newPassword)) {
                showError('new_password', 'Password must contain a number');
                isValid = false;
            }
            
            if (!/[^A-Za-z0-9]/.test(newPassword)) {
                showError('new_password', 'Password must contain a special character');
                isValid = false;
            }
            
            // Confirm password match
            if (newPassword !== confirmPassword) {
                showError('confirm_password', 'Passwords do not match');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // ==========================================
    // REAL-TIME VALIDATION CLEARING
    // ==========================================
    const formInputs = document.querySelectorAll('.form-control, .form-select');
    
    formInputs.forEach(input => {
        input.addEventListener('input', function() {
            // Remove error state when user starts typing
            this.classList.remove('is-invalid');
            const errorDiv = this.parentElement.querySelector('.invalid-feedback');
            if (errorDiv) {
                errorDiv.remove();
            }
        });
    });

    // ==========================================
    // HELPER FUNCTIONS
    // ==========================================
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    function showError(fieldId, message) {
        const field = document.getElementById(fieldId);
        field.classList.add('is-invalid');
        
        // Remove existing error
        const existingError = field.parentElement.querySelector('.invalid-feedback');
        if (existingError) {
            existingError.remove();
        }
        
        // Add new error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.style.display = 'block';
        errorDiv.style.color = '#ff4d4d';
        errorDiv.style.fontSize = '0.875rem';
        errorDiv.style.marginTop = '5px';
        errorDiv.textContent = message;
        field.parentElement.appendChild(errorDiv);
        
        // Scroll to first error
        if (document.querySelectorAll('.is-invalid').length === 1) {
            field.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // ==========================================
    // CONFIRM PASSWORD MATCH INDICATOR
    // ==========================================
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (confirmPasswordInput && newPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            const newPassword = newPasswordInput.value;
            const confirmPassword = this.value;
            
            if (confirmPassword.length > 0) {
                if (newPassword === confirmPassword) {
                    this.style.borderColor = '#28a745';
                } else {
                    this.style.borderColor = '#dc3545';
                }
            } else {
                this.style.borderColor = 'rgba(255, 255, 255, 0.15)';
            }
        });
    }

    // ==========================================
    // AUTO-DISMISS ALERTS
    // ==========================================
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.classList.remove('show');
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000); // Auto-dismiss after 5 seconds
    });

    // ==========================================
    // KEYBOARD SHORTCUTS
    // ==========================================
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + S: Save profile
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            if (profileForm) {
                profileForm.requestSubmit();
            }
        }
        
        // ESC: Clear forms
        if (e.key === 'Escape') {
            const activeElement = document.activeElement;
            if (activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA') {
                activeElement.blur();
            }
        }
    });

    // ==========================================
    // FORM RESET CONFIRMATION
    // ==========================================
    const resetButtons = document.querySelectorAll('button[type="reset"]');
    
    resetButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to reset the form? All changes will be lost.')) {
                e.preventDefault();
            }
        });
    });

    // ==========================================
    // SMOOTH ANIMATIONS ON SCROLL
    // ==========================================
    const cards = document.querySelectorAll('.profile-card');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, index * 100);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    cards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'all 0.6s ease';
        observer.observe(card);
    });

    // ==========================================
    // ANIMATED COUNTERS FOR STATISTICS
    // ==========================================
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(stat => {
        const text = stat.textContent;
        const number = parseInt(text.replace(/,/g, ''));
        
        if (!isNaN(number)) {
            animateCounter(stat, 0, number, 1500);
        }
    });
    
    function animateCounter(element, start, end, duration) {
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const current = Math.floor(progress * (end - start) + start);
            
            // Check if value contains percentage
            if (element.textContent.includes('%')) {
                element.textContent = current + '%';
            } else {
                element.textContent = current.toLocaleString();
            }
            
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    // ==========================================
    // CONSOLE LOG (FOR DEBUGGING)
    // ==========================================
    console.log('✅ Agent Profile Page Loaded');
    console.log('📝 Form validation active');
    console.log('🔐 Password strength meter active');
    console.log('⌨️ Keyboard shortcuts: Ctrl+S (Save), ESC (Clear focus)');
    console.log('📊 Performance statistics animated');
});
