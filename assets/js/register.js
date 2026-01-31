/**
 * Registration Page JavaScript
 * Advanced validation with Pakistani phone formatting and strong password checking
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ===== Form Elements =====
    const form = document.getElementById('registerForm');
    const fullNameInput = document.getElementById('full_name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const citySelect = document.getElementById('city_id');
    const addressInput = document.getElementById('address');
    const postalCodeInput = document.getElementById('postal_code');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const termsCheckbox = document.getElementById('terms');
    const submitBtn = document.getElementById('submitBtn');
    
    // Password toggle buttons
    const togglePassword = document.getElementById('togglePassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    
    // Password strength elements
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    
    
    // ===== Pakistani Phone Formatting =====
    phoneInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
        
        // Limit to 11 digits (Pakistani mobile format)
        if (value.length > 11) {
            value = value.substring(0, 11);
        }
        
        // Format: +92-XXX-XXXXXXX
        let formatted = '';
        if (value.length > 0) {
            // Add country code
            if (value.startsWith('92')) {
                formatted = '+' + value.substring(0, 2);
                value = value.substring(2);
            } else if (value.startsWith('0')) {
                formatted = '+92';
                value = value.substring(1);
            } else {
                formatted = '+92';
            }
            
            // Add first group (3 digits)
            if (value.length > 0) {
                formatted += '-' + value.substring(0, 3);
            }
            
            // Add second group (remaining digits)
            if (value.length > 3) {
                formatted += '-' + value.substring(3);
            }
        }
        
        e.target.value = formatted;
    });
    
    
    // ===== Password Toggle Visibility =====
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        
        const icon = this.querySelector('i');
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });
    
    toggleConfirmPassword.addEventListener('click', function() {
        const type = confirmPasswordInput.type === 'password' ? 'text' : 'password';
        confirmPasswordInput.type = type;
        
        const icon = this.querySelector('i');
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });
    
    
    // ===== Password Strength Checker =====
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strength = calculatePasswordStrength(password);
        
        // Remove all strength classes
        strengthFill.classList.remove('weak', 'fair', 'good', 'strong');
        strengthText.classList.remove('weak', 'fair', 'good', 'strong');
        
        // Add appropriate strength class
        if (password.length === 0) {
            strengthFill.style.width = '0%';
            strengthText.textContent = 'Password strength';
        } else if (strength.score <= 2) {
            strengthFill.classList.add('weak');
            strengthText.classList.add('weak');
            strengthText.textContent = 'Weak password';
        } else if (strength.score === 3) {
            strengthFill.classList.add('fair');
            strengthText.classList.add('fair');
            strengthText.textContent = 'Fair password';
        } else if (strength.score === 4) {
            strengthFill.classList.add('good');
            strengthText.classList.add('good');
            strengthText.textContent = 'Good password';
        } else {
            strengthFill.classList.add('strong');
            strengthText.classList.add('strong');
            strengthText.textContent = 'Strong password!';
        }
    });
    
    
    // ===== Real-time Validation =====
    
    // Full Name Validation
    fullNameInput.addEventListener('blur', function() {
        validateFullName();
    });
    
    fullNameInput.addEventListener('input', function() {
        if (this.classList.contains('is-invalid')) {
            validateFullName();
        }
    });
    
    // Email Validation
    emailInput.addEventListener('blur', function() {
        validateEmail();
    });
    
    emailInput.addEventListener('input', function() {
        if (this.classList.contains('is-invalid')) {
            validateEmail();
        }
    });
    
    // Phone Validation
    phoneInput.addEventListener('blur', function() {
        validatePhone();
    });
    
    // City Validation
    citySelect.addEventListener('change', function() {
        validateCity();
    });
    
    // Address Validation
    addressInput.addEventListener('blur', function() {
        validateAddress();
    });
    
    // Postal Code Validation
    postalCodeInput.addEventListener('blur', function() {
        validatePostalCode();
    });
    
    // Password Validation
    passwordInput.addEventListener('blur', function() {
        validatePassword();
    });
    
    // Confirm Password Validation
    confirmPasswordInput.addEventListener('input', function() {
        if (this.value.length > 0) {
            validateConfirmPassword();
        }
    });
    
    confirmPasswordInput.addEventListener('blur', function() {
        validateConfirmPassword();
    });
    
    // Terms Validation
    termsCheckbox.addEventListener('change', function() {
        validateTerms();
    });
    
    
    // ===== Form Submission =====
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate all fields
        const isValidFullName = validateFullName();
        const isValidEmail = validateEmail();
        const isValidPhone = validatePhone();
        const isValidCity = validateCity();
        const isValidAddress = validateAddress();
        const isValidPostalCode = validatePostalCode();
        const isValidPassword = validatePassword();
        const isValidConfirmPassword = validateConfirmPassword();
        const isValidTerms = validateTerms();
        
        // Check if all fields are valid
        const isFormValid = isValidFullName && isValidEmail && isValidPhone && 
                           isValidCity && isValidAddress && isValidPostalCode && 
                           isValidPassword && isValidConfirmPassword && isValidTerms;
        
        if (isFormValid) {
            // Show loading state
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating Account...';
            
            // Submit the form
            form.submit();
        } else {
            // Scroll to first error
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
            }
        }
    });
    
    
    // ===== Validation Functions =====
    
    function validateFullName() {
        const value = fullNameInput.value.trim();
        
        if (value === '') {
            setInvalid(fullNameInput, 'Full name is required.');
            return false;
        } else if (value.length < 3) {
            setInvalid(fullNameInput, 'Full name must be at least 3 characters long.');
            return false;
        } else if (!/^[a-zA-Z\s]+$/.test(value)) {
            setInvalid(fullNameInput, 'Full name should only contain letters.');
            return false;
        } else {
            setValid(fullNameInput);
            return true;
        }
    }
    
    function validateEmail() {
        const value = emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (value === '') {
            setInvalid(emailInput, 'Email address is required.');
            return false;
        } else if (!emailRegex.test(value)) {
            setInvalid(emailInput, 'Please enter a valid email address.');
            return false;
        } else {
            setValid(emailInput);
            return true;
        }
    }
    
    function validatePhone() {
        const value = phoneInput.value.trim();
        // Remove all non-digits for validation
        const digitsOnly = value.replace(/\D/g, '');
        
        if (value === '') {
            setInvalid(phoneInput, 'Phone number is required.');
            return false;
        } else if (digitsOnly.length < 11 || digitsOnly.length > 12) {
            setInvalid(phoneInput, 'Please enter a valid Pakistani phone number (11 digits).');
            return false;
        } else if (!digitsOnly.startsWith('92')) {
            setInvalid(phoneInput, 'Phone number must start with +92 (Pakistan country code).');
            return false;
        } else {
            setValid(phoneInput);
            return true;
        }
    }
    
    function validateCity() {
        const value = citySelect.value;
        
        if (value === '' || value === '0') {
            setInvalid(citySelect, 'Please select a city.');
            return false;
        } else {
            setValid(citySelect);
            return true;
        }
    }
    
    function validateAddress() {
        const value = addressInput.value.trim();
        
        if (value === '') {
            setInvalid(addressInput, 'Complete address is required.');
            return false;
        } else if (value.length < 10) {
            setInvalid(addressInput, 'Address must be at least 10 characters long.');
            return false;
        } else {
            setValid(addressInput);
            return true;
        }
    }
    
    function validatePostalCode() {
        const value = postalCodeInput.value.trim();
        
        if (value === '') {
            setInvalid(postalCodeInput, 'Postal code is required.');
            return false;
        } else if (value.length < 5) {
            setInvalid(postalCodeInput, 'Postal code must be at least 5 digits.');
            return false;
        } else if (!/^\d+$/.test(value)) {
            setInvalid(postalCodeInput, 'Postal code should only contain numbers.');
            return false;
        } else {
            setValid(postalCodeInput);
            return true;
        }
    }
    
    function validatePassword() {
        const value = passwordInput.value;
        const strength = calculatePasswordStrength(value);
        
        if (value === '') {
            setInvalid(passwordInput, 'Password is required.');
            return false;
        } else if (value.length < 8) {
            setInvalid(passwordInput, 'Password must be at least 8 characters long.');
            return false;
        } else if (!/[A-Z]/.test(value)) {
            setInvalid(passwordInput, 'Password must contain at least one uppercase letter.');
            return false;
        } else if (!/[a-z]/.test(value)) {
            setInvalid(passwordInput, 'Password must contain at least one lowercase letter.');
            return false;
        } else if (!/[0-9]/.test(value)) {
            setInvalid(passwordInput, 'Password must contain at least one number.');
            return false;
        } else if (!/[@$!%*?&#]/.test(value)) {
            setInvalid(passwordInput, 'Password must contain at least one special character (@$!%*?&#).');
            return false;
        } else {
            setValid(passwordInput);
            return true;
        }
    }
    
    function validateConfirmPassword() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        if (confirmPassword === '') {
            setInvalid(confirmPasswordInput, 'Please confirm your password.');
            return false;
        } else if (password !== confirmPassword) {
            setInvalid(confirmPasswordInput, 'Passwords do not match.');
            return false;
        } else {
            setValid(confirmPasswordInput);
            return true;
        }
    }
    
    function validateTerms() {
        if (!termsCheckbox.checked) {
            setInvalid(termsCheckbox, 'You must accept the terms and conditions.');
            return false;
        } else {
            setValid(termsCheckbox);
            return true;
        }
    }
    
    
    // ===== Helper Functions =====
    
    function setInvalid(element, message) {
        element.classList.remove('is-valid');
        element.classList.add('is-invalid');
        
        const feedback = element.parentElement.nextElementSibling || 
                        element.nextElementSibling;
        
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.textContent = message;
            feedback.style.display = 'block';
        }
    }
    
    function setValid(element) {
        element.classList.remove('is-invalid');
        element.classList.add('is-valid');
        
        const feedback = element.parentElement.nextElementSibling || 
                        element.nextElementSibling;
        
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.style.display = 'none';
        }
    }
    
    function calculatePasswordStrength(password) {
        let score = 0;
        
        if (!password) return { score: 0 };
        
        // Length check
        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        
        // Character variety checks
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[@$!%*?&#]/.test(password)) score++;
        
        // Complexity bonus
        if (password.length >= 12 && /[a-z]/.test(password) && /[A-Z]/.test(password) && 
            /[0-9]/.test(password) && /[@$!%*?&#]/.test(password)) {
            score++;
        }
        
        return { score: Math.min(score, 5) };
    }
    
    
    // ===== Keyboard Shortcuts =====
    document.addEventListener('keydown', function(e) {
        // Ctrl+Enter to submit
        if (e.ctrlKey && e.key === 'Enter') {
            e.preventDefault();
            submitBtn.click();
        }
    });
    
    
    // ===== Auto-focus First Field =====
    if (fullNameInput) {
        fullNameInput.focus();
    }
    
    
    console.log('✅ Registration form initialized with advanced validation');
});
