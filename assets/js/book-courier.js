/**
 * Book Courier JavaScript
 * Real-time price calculation, form validation, and interactive features
 */

document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // VARIABLES
    // ========================================

    const form = document.getElementById('bookCourierForm');
    const weightInput = document.getElementById('weight');
    const insuranceCheckbox = document.getElementById('hasInsurance');
    const fragileCheckbox = document.getElementById('isFragile');
    const serviceInputs = document.querySelectorAll('input[name="service_id"]');

    // Price display elements
    const baseRateDisplay = document.getElementById('baseRate');
    const weightChargeDisplay = document.getElementById('weightCharge');
    const fragileRow = document.getElementById('fragileRow');
    const insuranceRow = document.getElementById('insuranceRow');
    const insuranceChargeDisplay = document.getElementById('insuranceCharge');
    const totalAmountDisplay = document.getElementById('totalAmount');
    const deliveryEstimateDisplay = document.getElementById('deliveryEstimate');

    let currentServiceData = null;

    // ========================================
    // REAL-TIME PRICE CALCULATION
    // ========================================

    function calculatePrice() {
        // Get weight value
        const weight = weightInput ? parseFloat(weightInput.value) || 0 : 0;

        // Get insurance status
        const hasInsurance = insuranceCheckbox ? insuranceCheckbox.checked : false;

        // Get fragile status
        const isFragile = fragileCheckbox ? fragileCheckbox.checked : false;

        // Check if service is selected
        if (!currentServiceData || weight <= 0) {
            return;
        }

        // Get service data
        const baseRate = parseFloat(currentServiceData.baseRate);
        const perKgRate = parseFloat(currentServiceData.perKg);
        const estimatedDays = parseInt(currentServiceData.days);

        // Calculate charges
        const weightCharge = weight * perKgRate;
        const fragileCharge = isFragile ? FRAGILE_CHARGE : 0;
        const insuranceCharge = hasInsurance ? (typeof INSURANCE_CHARGE !== 'undefined' ? INSURANCE_CHARGE : 200) : 0;
        const totalAmount = baseRate + weightCharge + fragileCharge + insuranceCharge;

        // Update display
        baseRateDisplay.textContent = `PKR ${formatNumber(baseRate)}`;
        weightChargeDisplay.textContent = `PKR ${formatNumber(weightCharge)}`;

        // Show/hide fragile row
        if (isFragile) {
            fragileRow.style.display = 'flex';
        } else {
            fragileRow.style.display = 'none';
        }

        // Show/hide insurance row
        if (hasInsurance) {
            insuranceRow.style.display = 'flex';
            insuranceChargeDisplay.textContent = `PKR ${formatNumber(insuranceCharge)}`;
        } else {
            insuranceRow.style.display = 'none';
        }

        // Update total with animation
        animateNumber(totalAmountDisplay, totalAmount);

        // Update delivery estimate
        const estimateDate = new Date();
        estimateDate.setDate(estimateDate.getDate() + estimatedDays);
        const formattedDate = estimateDate.toLocaleDateString('en-PK', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
        deliveryEstimateDisplay.textContent = `Estimated Delivery: ${formattedDate}`;
    }

    // ========================================
    // NUMBER FORMATTING
    // ========================================

    function formatNumber(num) {
        return Math.round(num).toLocaleString('en-PK');
    }

    // Store animation timer to prevent multiple simultaneous animations
    let animationTimer = null;

    function animateNumber(element, target) {
        // Clear any existing animation
        if (animationTimer) {
            clearInterval(animationTimer);
        }

        const current = parseFloat(element.textContent.replace(/[^0-9]/g, '')) || 0;
        const increment = (target - current) / 20;
        let count = current;

        animationTimer = setInterval(() => {
            count += increment;
            if ((increment > 0 && count >= target) || (increment < 0 && count <= target)) {
                element.textContent = `PKR ${formatNumber(target)}`;
                clearInterval(animationTimer);
                animationTimer = null;
            } else {
                element.textContent = `PKR ${formatNumber(Math.round(count))}`;
            }
        }, 30);
    }

    // ========================================
    // EVENT LISTENERS
    // ========================================

    // Service selection
    serviceInputs.forEach(input => {
        input.addEventListener('change', function () {
            if (this.checked) {
                currentServiceData = {
                    baseRate: this.getAttribute('data-base-rate'),
                    perKg: this.getAttribute('data-per-kg'),
                    days: this.getAttribute('data-days')
                };
                calculatePrice();
            }
        });
    });

    // Weight input
    if (weightInput) {
        weightInput.addEventListener('input', calculatePrice);

        // Validate weight
        weightInput.addEventListener('blur', function () {
            const weight = parseFloat(this.value);
            if (weight <= 0 || weight > 1000) {
                this.setCustomValidity('Weight must be between 0.1 and 1000 KG');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            }
        });
    }

    // Insurance checkbox
    if (insuranceCheckbox) {
        insuranceCheckbox.addEventListener('change', calculatePrice);
    }

    // Fragile checkbox
    if (fragileCheckbox) {
        fragileCheckbox.addEventListener('change', calculatePrice);
    }

    // ========================================
    // PHONE NUMBER FORMATTING
    // ========================================

    const phoneInputs = document.querySelectorAll('input[name="receiver_phone"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function () {
            let value = this.value.replace(/[^0-9]/g, '');

            // Pakistani phone format: +92-XXX-XXXXXXX
            if (value.startsWith('92')) {
                value = value.substring(2);
            } else if (value.startsWith('0')) {
                value = value.substring(1);
            }

            if (value.length > 10) {
                value = value.substring(0, 10);
            }

            if (value.length >= 3) {
                value = '+92-' + value.substring(0, 3) + (value.length > 3 ? '-' + value.substring(3) : '');
            } else if (value.length > 0) {
                value = '+92-' + value;
            }

            this.value = value;
        });
    });

    // ========================================
    // FORM VALIDATION
    // ========================================

    if (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();

                // Scroll to first invalid input
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
            } else {
                // Add loading state to submit button
                const submitBtn = form.querySelector('.submit-btn');
                if (submitBtn) {
                    submitBtn.classList.add('loading');
                    submitBtn.disabled = true;
                }
            }

            form.classList.add('was-validated');
        });

        // Real-time validation
        const requiredInputs = form.querySelectorAll('[required]');
        requiredInputs.forEach(input => {
            input.addEventListener('blur', function () {
                if (this.checkValidity()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        });
    }

    // ========================================
    // RECEIVER CITY CHANGE
    // ========================================

    const receiverCitySelect = document.getElementById('receiverCity');
    if (receiverCitySelect) {
        receiverCitySelect.addEventListener('change', function () {
            // Recalculate price when city changes (if different rates apply)
            if (currentServiceData) {
                calculatePrice();
            }
        });
    }

    // ========================================
    // PACKAGE DIMENSIONS CALCULATOR
    // ========================================

    const lengthInput = document.querySelector('input[name="length"]');
    const widthInput = document.querySelector('input[name="width"]');
    const heightInput = document.querySelector('input[name="height"]');

    function calculateVolume() {
        const length = parseFloat(lengthInput?.value) || 0;
        const width = parseFloat(widthInput?.value) || 0;
        const height = parseFloat(heightInput?.value) || 0;

        if (length > 0 && width > 0 && height > 0) {
            const volume = (length * width * height) / 1000; // Convert to liters
            console.log(`Package Volume: ${volume.toFixed(2)} liters`);

            // Could add volume-based warnings here
            if (volume > 100) {
                // Show warning for large packages
            }
        }
    }

    [lengthInput, widthInput, heightInput].forEach(input => {
        if (input) {
            input.addEventListener('input', calculateVolume);
        }
    });

    // ========================================
    // AUTO-SAVE TO LOCALSTORAGE (OPTIONAL)
    // ========================================

    const autoSaveKey = 'book_courier_draft';

    function saveFormData() {
        const formData = new FormData(form);
        const data = {};
        formData.forEach((value, key) => {
            data[key] = value;
        });
        localStorage.setItem(autoSaveKey, JSON.stringify(data));
    }

    function loadFormData() {
        const saved = localStorage.getItem(autoSaveKey);
        if (saved) {
            try {
                const data = JSON.parse(saved);
                Object.keys(data).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input && input.type !== 'submit' && input.type !== 'reset') {
                        input.value = data[key];
                    }
                });

                // Trigger price calculation after loading
                if (currentServiceData) {
                    calculatePrice();
                }
            } catch (e) {
                console.error('Error loading saved data:', e);
            }
        }
    }

    // Auto-save every 10 seconds
    if (form) {
        setInterval(saveFormData, 10000);

        // Clear saved data on successful submit
        form.addEventListener('submit', function () {
            if (form.checkValidity()) {
                localStorage.removeItem(autoSaveKey);
            }
        });
    }

    // ========================================
    // RESET FORM HANDLER
    // ========================================

    const resetBtn = form?.querySelector('button[type="reset"]');
    if (resetBtn) {
        resetBtn.addEventListener('click', function (e) {
            e.preventDefault();

            if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                form.reset();
                form.classList.remove('was-validated');

                // Clear validation classes
                form.querySelectorAll('.is-valid, .is-invalid').forEach(el => {
                    el.classList.remove('is-valid', 'is-invalid');
                });

                // Reset price summary
                baseRateDisplay.textContent = 'PKR 0';
                weightChargeDisplay.textContent = 'PKR 0';
                totalAmountDisplay.textContent = 'PKR 0';
                fragileRow.style.display = 'none';
                insuranceRow.style.display = 'none';
                deliveryEstimateDisplay.textContent = 'Select service to see estimate';

                // Clear saved data
                localStorage.removeItem(autoSaveKey);

                currentServiceData = null;
            }
        });
    }

    // ========================================
    // KEYBOARD SHORTCUTS
    // ========================================

    document.addEventListener('keydown', function (e) {
        // Ctrl/Cmd + S = Save as draft
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            saveFormData();
            showToast('Draft saved!', 'success');
        }

        // Esc = Reset form (with confirmation)
        if (e.key === 'Escape' && resetBtn) {
            resetBtn.click();
        }
    });

    // ========================================
    // TOAST NOTIFICATION
    // ========================================

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'copy-toast';
        toast.textContent = message;

        if (type === 'error') {
            toast.style.background = 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)';
        }

        document.body.appendChild(toast);

        setTimeout(() => {
            document.body.removeChild(toast);
        }, 2000);
    }

    // ========================================
    // SERVICE CARD ANIMATIONS
    // ========================================

    const serviceLabels = document.querySelectorAll('.service-label');
    serviceLabels.forEach(label => {
        label.addEventListener('mouseenter', function () {
            if (!this.previousElementSibling.checked) {
                this.style.transform = 'translateY(-3px)';
            }
        });

        label.addEventListener('mouseleave', function () {
            if (!this.previousElementSibling.checked) {
                this.style.transform = 'translateY(0)';
            }
        });
    });

    // ========================================
    // PRICE SUMMARY STICKY BEHAVIOR
    // ========================================

    const priceSummary = document.querySelector('.price-summary-card');
    if (priceSummary && window.innerWidth > 991) {
        window.addEventListener('scroll', function () {
            const rect = priceSummary.getBoundingClientRect();
            const parent = priceSummary.parentElement;
            const parentRect = parent.getBoundingClientRect();

            // Add shadow when sticky
            if (rect.top <= 20) {
                priceSummary.style.boxShadow = '0 12px 40px rgba(0, 123, 255, 0.2)';
            } else {
                priceSummary.style.boxShadow = '';
            }
        });
    }

    // ========================================
    // INITIAL LOAD
    // ========================================

    // Check if service was pre-selected (from POST data)
    const checkedService = document.querySelector('input[name="service_id"]:checked');
    if (checkedService) {
        currentServiceData = {
            baseRate: checkedService.getAttribute('data-base-rate'),
            perKg: checkedService.getAttribute('data-per-kg'),
            days: checkedService.getAttribute('data-days')
        };
        calculatePrice();
    }

    // Load saved draft (optional - can be disabled)
    // loadFormData();

    // ========================================
    // CONSOLE WELCOME
    // ========================================

    console.log('%c📦 Book Courier Loaded!', 'color: #007BFF; font-size: 16px; font-weight: bold;');
    console.log('%cConstants:', 'color: #28a745; font-weight: bold;');
    console.log('FRAGILE_CHARGE:', typeof FRAGILE_CHARGE !== 'undefined' ? FRAGILE_CHARGE : 'UNDEFINED');
    console.log('INSURANCE_CHARGE:', typeof INSURANCE_CHARGE !== 'undefined' ? INSURANCE_CHARGE : 'UNDEFINED');
    console.log('%cKeyboard Shortcuts:', 'color: #0E0E0E; font-weight: bold;');
    console.log('Ctrl+S - Save draft');
    console.log('ESC - Reset form');

    // ========================================
    // FORM FIELD FOCUS EFFECTS
    // ========================================

    const allInputs = form?.querySelectorAll('input, select, textarea');
    allInputs?.forEach(input => {
        input.addEventListener('focus', function () {
            this.parentElement.style.transform = 'scale(1.01)';
            this.parentElement.style.transition = 'transform 0.2s ease';
        });

        input.addEventListener('blur', function () {
            this.parentElement.style.transform = 'scale(1)';
        });
    });

});

// ========================================
// GLOBAL FUNCTIONS
// ========================================

// Copy tracking number (used in success page)
window.copyTracking = function (trackingNumber) {
    navigator.clipboard.writeText(trackingNumber).then(() => {
        const toast = document.createElement('div');
        toast.className = 'copy-toast';
        toast.textContent = 'Tracking number copied!';
        document.body.appendChild(toast);
        setTimeout(() => document.body.removeChild(toast), 2000);
    }).catch(err => {
        console.error('Failed to copy:', err);
    });
};
