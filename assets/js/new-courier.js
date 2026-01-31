/**
 * New Courier JavaScript
 * Validation, Price Calculation, and Form Handling
 */

document.addEventListener('DOMContentLoaded', function() {
    
    const form = document.getElementById('courierForm');
    const weightInput = document.getElementById('weight');
    const serviceSelect = document.getElementById('serviceType');
    const baseRateSpan = document.getElementById('baseRate');
    const weightChargeSpan = document.getElementById('weightCharge');
    const totalAmountSpan = document.getElementById('totalAmount');
    const totalAmountInput = document.getElementById('totalAmountInput');
    const estimatedDeliverySpan = document.getElementById('estimatedDelivery');
    
    // ============================================
    // PRICE CALCULATION
    // ============================================
    function calculatePrice() {
        const weight = parseFloat(weightInput.value) || 0;
        const selectedService = serviceSelect.options[serviceSelect.selectedIndex];
        
        if (weight > 0 && selectedService && selectedService.value) {
            const baseRate = parseFloat(selectedService.dataset.baseRate) || 0;
            const perKgRate = parseFloat(selectedService.dataset.perKg) || 0;
            const estimatedDays = parseInt(selectedService.dataset.days) || 0;
            
            // Calculate charges
            const weightCharge = weight * perKgRate;
            const totalAmount = baseRate + weightCharge;
            
            // Update display
            baseRateSpan.textContent = `PKR ${baseRate.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            weightChargeSpan.textContent = `PKR ${weightCharge.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            totalAmountSpan.textContent = `PKR ${totalAmount.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            totalAmountInput.value = totalAmount.toFixed(2);
            
            // Calculate estimated delivery
            const deliveryDate = new Date();
            deliveryDate.setDate(deliveryDate.getDate() + estimatedDays);
            const formattedDate = deliveryDate.toLocaleDateString('en-PK', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            estimatedDeliverySpan.textContent = formattedDate;
            
        } else {
            // Reset if no valid input
            baseRateSpan.textContent = 'PKR 0.00';
            weightChargeSpan.textContent = 'PKR 0.00';
            totalAmountSpan.textContent = 'PKR 0.00';
            totalAmountInput.value = '0';
            estimatedDeliverySpan.textContent = '-';
        }
    }
    
    // Attach calculation triggers
    if (weightInput && serviceSelect) {
        weightInput.addEventListener('input', calculatePrice);
        weightInput.addEventListener('change', calculatePrice);
        serviceSelect.addEventListener('change', calculatePrice);
    }
    
    // ============================================
    // FORM VALIDATION
    // ============================================
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
            
            // Custom validations
            const weight = parseFloat(weightInput.value) || 0;
            if (weight <= 0) {
                event.preventDefault();
                weightInput.setCustomValidity('Weight must be greater than 0');
                weightInput.reportValidity();
                return false;
            } else {
                weightInput.setCustomValidity('');
            }
            
            // Check if price is calculated
            const totalAmount = parseFloat(totalAmountInput.value) || 0;
            if (totalAmount <= 0) {
                event.preventDefault();
                alert('Please select a service and enter weight to calculate price');
                serviceSelect.focus();
                return false;
            }
            
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
            }
        });
    }
    
    // ============================================
    // PHONE NUMBER FORMATTING
    // ============================================
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('blur', function() {
            let phone = this.value.trim();
            // Remove all non-digit characters
            phone = phone.replace(/\D/g, '');
            
            // Format Pakistani phone numbers
            if (phone.length === 11 && phone.startsWith('0')) {
                // 03001234567 -> +92-300-1234567
                this.value = `+92-${phone.substring(1, 4)}-${phone.substring(4)}`;
            } else if (phone.length === 10) {
                // 3001234567 -> +92-300-1234567
                this.value = `+92-${phone.substring(0, 3)}-${phone.substring(3)}`;
            } else if (phone.length === 12 && phone.startsWith('92')) {
                // 923001234567 -> +92-300-1234567
                this.value = `+${phone.substring(0, 2)}-${phone.substring(2, 5)}-${phone.substring(5)}`;
            }
        });
    });
    
    // ============================================
    // REAL-TIME VALIDATION FEEDBACK
    // ============================================
    const inputs = form.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (form.classList.contains('was-validated')) {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            }
        });
        
        input.addEventListener('input', function() {
            if (form.classList.contains('was-validated')) {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            }
        });
    });
    
    // ============================================
    // FRAGILE ITEM WARNING
    // ============================================
    const fragileCheckbox = document.getElementById('isFragile');
    if (fragileCheckbox) {
        fragileCheckbox.addEventListener('change', function() {
            if (this.checked) {
                // Optional: Show a tooltip or warning
                console.log('Fragile item handling enabled');
            }
        });
    }
    
    // ============================================
    // AUTO-SAVE TO LOCAL STORAGE (Optional)
    // ============================================
    function saveFormData() {
        const formData = new FormData(form);
        const data = {};
        formData.forEach((value, key) => {
            if (key !== 'create_courier') {
                data[key] = value;
            }
        });
        localStorage.setItem('courierFormDraft', JSON.stringify(data));
    }
    
    function loadFormData() {
        const savedData = localStorage.getItem('courierFormDraft');
        if (savedData) {
            try {
                const data = JSON.parse(savedData);
                Object.keys(data).forEach(key => {
                    const input = form.elements[key];
                    if (input) {
                        if (input.type === 'checkbox') {
                            input.checked = data[key] === 'on';
                        } else {
                            input.value = data[key];
                        }
                    }
                });
                
                // Recalculate price if data was loaded
                calculatePrice();
                
                // Ask user if they want to use saved data
                if (confirm('Found saved form data. Do you want to restore it?')) {
                    console.log('Form data restored');
                } else {
                    localStorage.removeItem('courierFormDraft');
                    form.reset();
                }
            } catch (e) {
                console.error('Error loading saved form data:', e);
            }
        }
    }
    
    // Auto-save every 30 seconds
    let autoSaveInterval;
    function startAutoSave() {
        autoSaveInterval = setInterval(saveFormData, 30000);
    }
    
    // Clear saved data on successful submit
    form.addEventListener('submit', function() {
        if (form.checkValidity()) {
            localStorage.removeItem('courierFormDraft');
            if (autoSaveInterval) {
                clearInterval(autoSaveInterval);
            }
        }
    });
    
    // Optional: Uncomment to enable auto-save
    // loadFormData();
    // startAutoSave();
    
    // ============================================
    // BOOTSTRAP VALIDATION
    // ============================================
    // Fetch all forms that need validation
    const forms = document.querySelectorAll('.needs-validation');
    
    // Loop over them and prevent submission
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                
                // Scroll to first invalid field
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // ============================================
    // KEYBOARD SHORTCUTS
    // ============================================
    document.addEventListener('keydown', function(e) {
        // Ctrl + S to save (submit form)
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            form.dispatchEvent(new Event('submit', { cancelable: true }));
        }
        
        // Escape to cancel
        if (e.key === 'Escape') {
            if (confirm('Are you sure you want to cancel? Unsaved data will be lost.')) {
                window.location.href = 'manage-couriers.php';
            }
        }
    });
    
    // ============================================
    // INITIALIZATION
    // ============================================
    console.log('New Courier form initialized');
    
    // Set focus to first input
    const firstInput = form.querySelector('input[name="sender_name"]');
    if (firstInput) {
        setTimeout(() => firstInput.focus(), 100);
    }
    
});
