/**
 * Comprehensive Form Validation Library
 * Courier Management System
 * 
 * Provides validation for:
 * - Email format
 * - Phone numbers (Pakistani format)
 * - Password strength
 * - Numbers and decimals
 * - Text fields
 * - Required fields
 */

const FormValidator = {
    
    /**
     * Email validation
     * @param {string} email - Email address to validate
     * @returns {object} - {valid: boolean, message: string}
     */
    validateEmail: function(email) {
        const emailRegex = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        
        if (!email || email.trim() === '') {
            return { valid: false, message: 'Email is required' };
        }
        
        if (!emailRegex.test(email)) {
            return { valid: false, message: 'Please enter a valid email address (e.g., user@example.com)' };
        }
        
        return { valid: true, message: 'Email is valid' };
    },
    
    /**
     * Pakistani phone number validation
     * Formats: +92-XXX-XXXXXXX, 03XX-XXXXXXX, 0XXX-XXXXXXX
     * @param {string} phone - Phone number to validate
     * @returns {object} - {valid: boolean, message: string}
     */
    validatePhone: function(phone) {
        // Remove spaces and dashes for validation
        const cleanPhone = phone.replace(/[\s\-]/g, '');
        
        if (!phone || phone.trim() === '') {
            return { valid: false, message: 'Phone number is required' };
        }
        
        // Pakistani phone patterns
        const patterns = [
            /^\+92[0-9]{10}$/,           // +92XXXXXXXXXX
            /^92[0-9]{10}$/,             // 92XXXXXXXXXX
            /^0[0-9]{10}$/,              // 0XXXXXXXXXX
            /^03[0-9]{9}$/,              // 03XXXXXXXXX
        ];
        
        let isValid = patterns.some(pattern => pattern.test(cleanPhone));
        
        if (!isValid) {
            return { 
                valid: false, 
                message: 'Please enter a valid Pakistani phone number (e.g., +92-300-1234567 or 0300-1234567)' 
            };
        }
        
        return { valid: true, message: 'Phone number is valid' };
    },
    
    /**
     * Format phone number to Pakistani format
     * @param {string} phone - Phone number to format
     * @returns {string} - Formatted phone number
     */
    formatPhone: function(phone) {
        const cleanPhone = phone.replace(/[\s\-]/g, '');
        
        // Format to +92-XXX-XXXXXXX or 0XXX-XXXXXXX
        if (cleanPhone.startsWith('+92')) {
            const number = cleanPhone.substring(3);
            return `+92-${number.substring(0, 3)}-${number.substring(3)}`;
        } else if (cleanPhone.startsWith('92')) {
            const number = cleanPhone.substring(2);
            return `+92-${number.substring(0, 3)}-${number.substring(3)}`;
        } else if (cleanPhone.startsWith('0')) {
            return `${cleanPhone.substring(0, 4)}-${cleanPhone.substring(4)}`;
        }
        
        return phone;
    },
    
    /**
     * Password strength validation
     * Requirements: 8+ chars, uppercase, lowercase, number, special character
     * @param {string} password - Password to validate
     * @returns {object} - {valid: boolean, message: string, strength: string, requirements: object}
     */
    validatePassword: function(password) {
        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)
        };
        
        const passed = Object.values(requirements).filter(v => v).length;
        let strength = 'weak';
        
        if (passed === 5) strength = 'strong';
        else if (passed >= 3) strength = 'medium';
        
        const valid = requirements.length && requirements.uppercase && 
                     requirements.lowercase && requirements.number;
        
        let message = '';
        if (!requirements.length) message = 'Password must be at least 8 characters';
        else if (!requirements.uppercase) message = 'Password must contain at least one uppercase letter';
        else if (!requirements.lowercase) message = 'Password must contain at least one lowercase letter';
        else if (!requirements.number) message = 'Password must contain at least one number';
        else if (!requirements.special) message = 'Password should contain at least one special character (recommended)';
        else message = 'Password is strong';
        
        return {
            valid: valid,
            message: message,
            strength: strength,
            requirements: requirements
        };
    },
    
    /**
     * Confirm password match
     * @param {string} password - Original password
     * @param {string} confirmPassword - Confirmation password
     * @returns {object} - {valid: boolean, message: string}
     */
    validatePasswordMatch: function(password, confirmPassword) {
        if (!confirmPassword || confirmPassword.trim() === '') {
            return { valid: false, message: 'Please confirm your password' };
        }
        
        if (password !== confirmPassword) {
            return { valid: false, message: 'Passwords do not match' };
        }
        
        return { valid: true, message: 'Passwords match' };
    },
    
    /**
     * Number validation (integer or decimal)
     * @param {string} value - Value to validate
     * @param {object} options - {min, max, allowDecimals, required}
     * @returns {object} - {valid: boolean, message: string}
     */
    validateNumber: function(value, options = {}) {
        const {
            min = null,
            max = null,
            allowDecimals = true,
            required = true,
            fieldName = 'This field'
        } = options;
        
        if (!value || value.trim() === '') {
            if (required) {
                return { valid: false, message: `${fieldName} is required` };
            }
            return { valid: true, message: '' };
        }
        
        const number = parseFloat(value);
        
        if (isNaN(number)) {
            return { valid: false, message: `${fieldName} must be a valid number` };
        }
        
        if (!allowDecimals && !Number.isInteger(number)) {
            return { valid: false, message: `${fieldName} must be a whole number` };
        }
        
        if (min !== null && number < min) {
            return { valid: false, message: `${fieldName} must be at least ${min}` };
        }
        
        if (max !== null && number > max) {
            return { valid: false, message: `${fieldName} must not exceed ${max}` };
        }
        
        return { valid: true, message: 'Valid number' };
    },
    
    /**
     * Text field validation
     * @param {string} value - Value to validate
     * @param {object} options - {minLength, maxLength, pattern, required}
     * @returns {object} - {valid: boolean, message: string}
     */
    validateText: function(value, options = {}) {
        const {
            minLength = 0,
            maxLength = null,
            pattern = null,
            required = true,
            fieldName = 'This field'
        } = options;
        
        if (!value || value.trim() === '') {
            if (required) {
                return { valid: false, message: `${fieldName} is required` };
            }
            return { valid: true, message: '' };
        }
        
        const trimmedValue = value.trim();
        
        if (minLength > 0 && trimmedValue.length < minLength) {
            return { 
                valid: false, 
                message: `${fieldName} must be at least ${minLength} characters` 
            };
        }
        
        if (maxLength && trimmedValue.length > maxLength) {
            return { 
                valid: false, 
                message: `${fieldName} must not exceed ${maxLength} characters` 
            };
        }
        
        if (pattern && !pattern.test(trimmedValue)) {
            return { 
                valid: false, 
                message: `${fieldName} format is invalid` 
            };
        }
        
        return { valid: true, message: 'Valid text' };
    },
    
    /**
     * Name validation (letters, spaces, hyphens only)
     * @param {string} name - Name to validate
     * @param {string} fieldName - Field name for error message
     * @returns {object} - {valid: boolean, message: string}
     */
    validateName: function(name, fieldName = 'Name') {
        const namePattern = /^[a-zA-Z\s\-'.]+$/;
        
        if (!name || name.trim() === '') {
            return { valid: false, message: `${fieldName} is required` };
        }
        
        if (name.trim().length < 2) {
            return { valid: false, message: `${fieldName} must be at least 2 characters` };
        }
        
        if (!namePattern.test(name)) {
            return { 
                valid: false, 
                message: `${fieldName} can only contain letters, spaces, hyphens, and apostrophes` 
            };
        }
        
        return { valid: true, message: 'Valid name' };
    },
    
    /**
     * Tracking number validation
     * Format: CMS2025XXXXXX
     * @param {string} tracking - Tracking number to validate
     * @returns {object} - {valid: boolean, message: string}
     */
    validateTrackingNumber: function(tracking) {
        const trackingPattern = /^CMS\d{10}$/i;
        
        if (!tracking || tracking.trim() === '') {
            return { valid: false, message: 'Tracking number is required' };
        }
        
        if (!trackingPattern.test(tracking.toUpperCase())) {
            return { 
                valid: false, 
                message: 'Invalid tracking number format (should be CMS2025XXXXXX)' 
            };
        }
        
        return { valid: true, message: 'Valid tracking number' };
    },
    
    /**
     * CNIC validation (Pakistani national ID)
     * Format: XXXXX-XXXXXXX-X
     * @param {string} cnic - CNIC to validate
     * @returns {object} - {valid: boolean, message: string}
     */
    validateCNIC: function(cnic) {
        const cnicPattern = /^[0-9]{5}-[0-9]{7}-[0-9]$/;
        const cleanCNIC = cnic.replace(/[\s]/g, '');
        
        if (!cnic || cnic.trim() === '') {
            return { valid: false, message: 'CNIC is required' };
        }
        
        if (!cnicPattern.test(cleanCNIC)) {
            return { 
                valid: false, 
                message: 'Invalid CNIC format (should be XXXXX-XXXXXXX-X)' 
            };
        }
        
        return { valid: true, message: 'Valid CNIC' };
    },
    
    /**
     * URL validation
     * @param {string} url - URL to validate
     * @returns {object} - {valid: boolean, message: string}
     */
    validateURL: function(url) {
        try {
            new URL(url);
            return { valid: true, message: 'Valid URL' };
        } catch (e) {
            return { valid: false, message: 'Please enter a valid URL' };
        }
    },
    
    /**
     * Show validation feedback on form field
     * @param {HTMLElement} field - Input field element
     * @param {object} result - Validation result {valid, message}
     */
    showFieldFeedback: function(field, result) {
        // Remove previous feedback
        this.clearFieldFeedback(field);
        
        // Add validation class
        field.classList.remove('is-valid', 'is-invalid');
        field.classList.add(result.valid ? 'is-valid' : 'is-invalid');
        
        // Create feedback element
        const feedback = document.createElement('div');
        feedback.className = result.valid ? 'valid-feedback' : 'invalid-feedback';
        feedback.textContent = result.message;
        feedback.style.display = 'block';
        
        // Insert feedback after field
        field.parentNode.insertBefore(feedback, field.nextSibling);
    },
    
    /**
     * Clear validation feedback from field
     * @param {HTMLElement} field - Input field element
     */
    clearFieldFeedback: function(field) {
        field.classList.remove('is-valid', 'is-invalid');
        
        // Remove feedback elements
        const nextElement = field.nextSibling;
        if (nextElement && (nextElement.classList.contains('valid-feedback') || 
            nextElement.classList.contains('invalid-feedback'))) {
            nextElement.remove();
        }
    },
    
    /**
     * Validate entire form
     * @param {HTMLFormElement} form - Form element to validate
     * @param {object} rules - Validation rules for each field
     * @returns {boolean} - True if all fields are valid
     */
    validateForm: function(form, rules) {
        let isValid = true;
        
        for (const [fieldName, rule] of Object.entries(rules)) {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (!field) continue;
            
            const value = field.value;
            let result;
            
            switch (rule.type) {
                case 'email':
                    result = this.validateEmail(value);
                    break;
                case 'phone':
                    result = this.validatePhone(value);
                    break;
                case 'password':
                    result = this.validatePassword(value);
                    break;
                case 'passwordMatch':
                    const passwordField = form.querySelector(`[name="${rule.matchField}"]`);
                    result = this.validatePasswordMatch(passwordField.value, value);
                    break;
                case 'number':
                    result = this.validateNumber(value, rule.options);
                    break;
                case 'text':
                    result = this.validateText(value, rule.options);
                    break;
                case 'name':
                    result = this.validateName(value, rule.fieldName);
                    break;
                default:
                    result = { valid: true, message: '' };
            }
            
            this.showFieldFeedback(field, result);
            
            if (!result.valid) {
                isValid = false;
            }
        }
        
        return isValid;
    },
    
    /**
     * Add real-time validation to a field
     * @param {HTMLElement} field - Input field element
     * @param {function} validationFunction - Validation function to use
     */
    addRealTimeValidation: function(field, validationFunction) {
        field.addEventListener('blur', () => {
            const result = validationFunction(field.value);
            this.showFieldFeedback(field, result);
        });
        
        field.addEventListener('input', () => {
            this.clearFieldFeedback(field);
        });
    }
};

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = FormValidator;
}
