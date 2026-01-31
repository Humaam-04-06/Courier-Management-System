/**
 * Admin Profile Page JavaScript
 * Features: Password validation, phone formatting, form reset
 */

document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // AUTO-DISMISS ALERTS
    // ========================================
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // ========================================
    // PHONE NUMBER FORMATTING
    // ========================================
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            formatPhoneNumber(e.target);
        });
    }

    // ========================================
    // PASSWORD STRENGTH CHECKER
    // ========================================
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');

    if (newPasswordInput) {
        newPasswordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
    }

    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            checkPasswordMatch();
        });
    }

    // ========================================
    // ANIMATED COUNTERS
    // ========================================
    animateCounters();

    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + S = Save Profile
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            const profileForm = document.getElementById('profileForm');
            if (profileForm) {
                profileForm.submit();
            }
        }

        // ESC = Reset forms
        if (e.key === 'Escape') {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => form.reset());
        }
    });
});

/**
 * Format Pakistani Phone Number
 */
function formatPhoneNumber(input) {
    let value = input.value.replace(/\D/g, ''); // Remove non-digits
    
    // Remove country code if entered
    if (value.startsWith('92')) {
        value = value.substring(2);
    }
    
    // Limit to 10 digits
    value = value.substring(0, 10);
    
    // Format: +92-XXX-XXXXXXX
    if (value.length > 6) {
        input.value = `+92-${value.substring(0, 3)}-${value.substring(3)}`;
    } else if (value.length > 3) {
        input.value = `+92-${value.substring(0, 3)}-${value.substring(3)}`;
    } else if (value.length > 0) {
        input.value = `+92-${value}`;
    } else {
        input.value = '';
    }
}

/**
 * Check Password Strength
 */
function checkPasswordStrength(password) {
    const strengthBar = document.getElementById('passwordStrength');
    
    // Requirements
    const hasLength = password.length >= 8;
    const hasUppercase = /[A-Z]/.test(password);
    const hasLowercase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[^A-Za-z0-9]/.test(password);
    
    // Update requirement indicators
    updateRequirement('req-length', hasLength);
    updateRequirement('req-uppercase', hasUppercase);
    updateRequirement('req-lowercase', hasLowercase);
    updateRequirement('req-number', hasNumber);
    updateRequirement('req-special', hasSpecial);
    
    // Calculate strength
    const metRequirements = [hasLength, hasUppercase, hasLowercase, hasNumber, hasSpecial].filter(Boolean).length;
    
    // Update strength bar
    strengthBar.classList.remove('weak', 'medium', 'strong');
    
    if (metRequirements <= 2) {
        strengthBar.classList.add('weak');
    } else if (metRequirements <= 4) {
        strengthBar.classList.add('medium');
    } else {
        strengthBar.classList.add('strong');
    }
}

/**
 * Update Requirement Indicator
 */
function updateRequirement(id, met) {
    const element = document.getElementById(id);
    if (element) {
        if (met) {
            element.classList.add('met');
            element.querySelector('i').classList.remove('fa-circle');
            element.querySelector('i').classList.add('fa-check-circle');
        } else {
            element.classList.remove('met');
            element.querySelector('i').classList.remove('fa-check-circle');
            element.querySelector('i').classList.add('fa-circle');
        }
    }
}

/**
 * Check Password Match
 */
function checkPasswordMatch() {
    const newPassword = document.getElementById('newPassword');
    const confirmPassword = document.getElementById('confirmPassword');
    const matchIndicator = document.getElementById('passwordMatch');
    
    if (!newPassword || !confirmPassword || !matchIndicator) return;
    
    const newPass = newPassword.value;
    const confirmPass = confirmPassword.value;
    
    if (confirmPass.length === 0) {
        matchIndicator.classList.remove('match', 'no-match');
        return;
    }
    
    if (newPass === confirmPass) {
        matchIndicator.classList.remove('no-match');
        matchIndicator.classList.add('match');
        matchIndicator.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
    } else {
        matchIndicator.classList.remove('match');
        matchIndicator.classList.add('no-match');
        matchIndicator.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
    }
}

/**
 * Toggle Password Visibility
 */
function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

/**
 * Reset Form
 */
function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        
        // Reset password strength indicators
        const strengthBar = document.getElementById('passwordStrength');
        if (strengthBar) {
            strengthBar.classList.remove('weak', 'medium', 'strong');
        }
        
        // Reset requirements
        const requirements = document.querySelectorAll('.requirement');
        requirements.forEach(req => {
            req.classList.remove('met');
            const icon = req.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-check-circle');
                icon.classList.add('fa-circle');
            }
        });
        
        // Reset password match indicator
        const matchIndicator = document.getElementById('passwordMatch');
        if (matchIndicator) {
            matchIndicator.classList.remove('match', 'no-match');
        }
    }
}

/**
 * Animated Counters
 */
function animateCounters() {
    const counters = document.querySelectorAll('.counter');
    
    counters.forEach(counter => {
        const text = counter.textContent;
        const target = parseInt(text.replace(/\D/g, ''));
        const prefix = text.replace(/[\d,]+/g, '');
        
        if (isNaN(target)) return;
        
        const duration = 1500; // 1.5 seconds
        const increment = target / (duration / 16); // 60fps
        let current = 0;
        
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = prefix + target.toLocaleString();
                clearInterval(timer);
            } else {
                counter.textContent = prefix + Math.floor(current).toLocaleString();
            }
        }, 16);
    });
}

/**
 * Show Toast Notification
 */
function showToast(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    const alert = document.createElement('div');
    alert.className = `alert ${alertClass} alert-dismissible fade show`;
    alert.role = 'alert';
    alert.style.position = 'fixed';
    alert.style.top = '20px';
    alert.style.right = '20px';
    alert.style.zIndex = '9999';
    alert.style.minWidth = '300px';
    alert.innerHTML = `
        <i class="fas ${icon}"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alert);
    
    // Auto-dismiss after 3 seconds
    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    }, 3000);
}

/**
 * Validate Profile Form
 */
function validateProfileForm() {
    const fullName = document.querySelector('input[name="full_name"]').value.trim();
    const email = document.querySelector('input[name="email"]').value.trim();
    const phone = document.querySelector('input[name="phone"]').value.trim();
    
    // Validate full name
    if (fullName.length < 3) {
        showToast('Full name must be at least 3 characters', 'error');
        return false;
    }
    
    // Validate email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showToast('Please enter a valid email address', 'error');
        return false;
    }
    
    // Validate phone
    const phoneRegex = /^\+92-\d{3}-\d{7}$/;
    if (!phoneRegex.test(phone)) {
        showToast('Phone must be in format: +92-XXX-XXXXXXX', 'error');
        return false;
    }
    
    return true;
}

/**
 * Validate Password Form
 */
function validatePasswordForm() {
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Check current password
    if (currentPassword.length === 0) {
        showToast('Please enter your current password', 'error');
        return false;
    }
    
    // Check new password requirements
    if (newPassword.length < 8) {
        showToast('New password must be at least 8 characters', 'error');
        return false;
    }
    
    if (!/[A-Z]/.test(newPassword)) {
        showToast('New password must contain an uppercase letter', 'error');
        return false;
    }
    
    if (!/[a-z]/.test(newPassword)) {
        showToast('New password must contain a lowercase letter', 'error');
        return false;
    }
    
    if (!/[0-9]/.test(newPassword)) {
        showToast('New password must contain a number', 'error');
        return false;
    }
    
    if (!/[^A-Za-z0-9]/.test(newPassword)) {
        showToast('New password must contain a special character', 'error');
        return false;
    }
    
    // Check password match
    if (newPassword !== confirmPassword) {
        showToast('Passwords do not match', 'error');
        return false;
    }
    
    return true;
}

// Attach form validation
window.addEventListener('load', function() {
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            if (!validateProfileForm()) {
                e.preventDefault();
            }
        });
    }
    
    const passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            if (!validatePasswordForm()) {
                e.preventDefault();
            }
        });
    }
});
