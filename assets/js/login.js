/**
 * Login Page JavaScript
 * Form Validation, Password Toggle, Quick Login
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Form Elements
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const btnLogin = document.querySelector('.btn-login');
    const btnText = document.querySelector('.btn-text');
    const btnLoader = document.querySelector('.btn-loader');
    
    // Quick Login Buttons
    const quickLoginButtons = document.querySelectorAll('.quick-login-btn');
    
    // Password Toggle Functionality
if (togglePassword) {
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        // Toggle eye and eye-slash icon
        const eyeIcon = document.getElementById('eyeIcon');
        eyeIcon.classList.toggle('fa-eye');
        eyeIcon.classList.toggle('fa-eye-slash');
    });
}
    
    // Form Validation
    if (loginForm) {
        loginForm.addEventListener('submit', function(event) {
            // Prevent default if validation fails
            if (!loginForm.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                // Show loading state
                if (btnText && btnLoader) {
                    btnText.style.display = 'none';
                    btnLoader.style.display = 'inline-block';
                    btnLogin.disabled = true;
                }
            }
            
            loginForm.classList.add('was-validated');
        }, false);
    }
    
    // Email Validation on Input
    if (emailInput) {
        emailInput.addEventListener('input', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (this.value && !emailRegex.test(this.value)) {
                this.setCustomValidity('Please enter a valid email address');
            } else {
                this.setCustomValidity('');
            }
        });
    }
    
    // Password Validation on Input
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            if (this.value && this.value.length < 6) {
                this.setCustomValidity('Password must be at least 6 characters');
            } else {
                this.setCustomValidity('');
            }
        });
    }
    
    // Quick Login Functionality (Demo)
    quickLoginButtons.forEach(button => {
        button.addEventListener('click', function() {
            const email = this.getAttribute('data-email');
            const role = this.getAttribute('data-role');
            
            // Fill in the form
            emailInput.value = email;
            passwordInput.value = 'Admin@123';
            
            // Add visual feedback
            emailInput.classList.add('is-valid');
            passwordInput.classList.add('is-valid');
            
            // Show notification
            showNotification(`Credentials filled for ${role}. Click Sign In to continue.`, 'info');
            
            // Focus on submit button
            btnLogin.focus();
            
            // Optional: Auto-submit after delay
            // setTimeout(() => {
            //     loginForm.submit();
            // }, 1000);
        });
    });
    
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Remove validation classes on input focus
    const formInputs = document.querySelectorAll('.form-control');
    formInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.classList.remove('is-invalid');
            this.classList.remove('is-valid');
        });
    });
    
    // Add blue glow effect on input focus
    formInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transition = 'all 0.3s ease';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transition = '';
        });
    });
    
    // Prevent form re-submission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    
});

/**
 * Show notification (simple version without external library)
 */
function showNotification(message, type = 'success') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'info' ? 'primary' : type} alert-dismissible fade show`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.style.boxShadow = '0 4px 15px rgba(0,0,0,0.2)';
    notification.innerHTML = `
        <strong>${type === 'info' ? 'Info' : 'Success'}!</strong> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto-remove after 4 seconds
    setTimeout(() => {
        notification.remove();
    }, 4000);
}

/**
 * Email validation helper
 */
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
}

/**
 * Password strength checker (optional enhancement)
 */
function checkPasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    
    return strength;
}

/**
 * Handle Enter key press for better UX
 */
document.addEventListener('keypress', function(event) {
    if (event.key === 'Enter') {
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        
        // If email is focused and valid, move to password
        if (document.activeElement === emailInput && validateEmail(emailInput.value)) {
            event.preventDefault();
            passwordInput.focus();
        }
    }
});
