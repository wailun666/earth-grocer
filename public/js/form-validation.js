/**
 * Form Validation & Input Filters
 * Used by general_form.php
 */

/**
 * Initialize input filters for form fields
 * @param {Object} filters - Object with field names as keys and filter types as values
 */
function initInputFilters(filters) {
    if (!filters || typeof filters !== 'object') return;
    
    for (const [fieldName, filterType] of Object.entries(filters)) {
        const element = document.getElementById(fieldName);
        if (!element) continue;
        
        element.addEventListener('input', function(e) {
            switch (filterType) {
                case 'letters':
                    // Allow only letters and spaces
                    this.value = this.value.replace(/[^A-Za-z ]/g, '');
                    break;
                case 'numbers':
                    // Allow only numbers
                    this.value = this.value.replace(/[^0-9]/g, '');
                    break;
                case 'alphanumeric':
                    // Allow letters and numbers
                    this.value = this.value.replace(/[^A-Za-z0-9 ]/g, '');
                    break;
                case 'decimal':
                    // Allow numbers and one decimal point
                    this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');
                    break;
                case 'phone':
                    // Allow numbers and common phone characters
                    this.value = this.value.replace(/[^0-9\-+ ]/g, '');
                    break;
                case 'email':
                    // Allow email characters
                    this.value = this.value.replace(/[^A-Za-z0-9@._\-]/g, '');
                    break;
                case 'lowercase':
                    // Convert to lowercase
                    this.value = this.value.toLowerCase();
                    break;
                case 'uppercase':
                    // Convert to uppercase
                    this.value = this.value.toUpperCase();
                    break;
                case 'nospace':
                    // Remove all spaces
                    this.value = this.value.replace(/\s/g, '');
                    break;
                case 'price':
                    // Allow numbers with max 2 decimal places
                    this.value = this.value.replace(/[^0-9.]/g, '');
                    const parts = this.value.split('.');
                    if (parts.length > 2) {
                        this.value = parts[0] + '.' + parts.slice(1).join('');
                    }
                    if (parts[1] && parts[1].length > 2) {
                        this.value = parts[0] + '.' + parts[1].substring(0, 2);
                    }
                    break;
            }
        });
    }
}

/**
 * Initialize form validation
 * @param {string} formSelector - CSS selector for the form
 * @param {Object} rules - Validation rules object
 */
function initFormValidation(formSelector, rules) {
    const form = document.querySelector(formSelector);
    if (!form || !rules) return;
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.error-message').forEach(el => el.remove());
        
        for (const [fieldName, fieldRules] of Object.entries(rules)) {
            const element = document.getElementById(fieldName) || form.querySelector(`[name="${fieldName}"]`);
            if (!element) continue;
            
            const value = element.value.trim();
            let errorMessage = '';
            
            // Required validation
            if (fieldRules.required && !value) {
                errorMessage = fieldRules.message || `This field is required`;
                isValid = false;
            }
            
            // Min length validation
            if (!errorMessage && fieldRules.minLength && value.length < fieldRules.minLength) {
                errorMessage = `Minimum ${fieldRules.minLength} characters required`;
                isValid = false;
            }
            
            // Max length validation
            if (!errorMessage && fieldRules.maxLength && value.length > fieldRules.maxLength) {
                errorMessage = `Maximum ${fieldRules.maxLength} characters allowed`;
                isValid = false;
            }
            
            // Email validation
            if (!errorMessage && fieldRules.email && value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    errorMessage = 'Please enter a valid email address';
                    isValid = false;
                }
            }
            
            // Pattern validation
            if (!errorMessage && fieldRules.pattern && value) {
                const regex = new RegExp(fieldRules.pattern);
                if (!regex.test(value)) {
                    errorMessage = fieldRules.patternMessage || 'Invalid format';
                    isValid = false;
                }
            }
            
            // Min value validation (for numbers)
            if (!errorMessage && fieldRules.min !== undefined && value) {
                if (parseFloat(value) < fieldRules.min) {
                    errorMessage = `Minimum value is ${fieldRules.min}`;
                    isValid = false;
                }
            }
            
            // Max value validation (for numbers)
            if (!errorMessage && fieldRules.max !== undefined && value) {
                if (parseFloat(value) > fieldRules.max) {
                    errorMessage = `Maximum value is ${fieldRules.max}`;
                    isValid = false;
                }
            }
            
            // Show error if any
            if (errorMessage) {
                element.classList.add('is-invalid');
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = errorMessage;
                element.parentNode.appendChild(errorDiv);
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            // Scroll to first error
            const firstError = form.querySelector('.is-invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstError.focus();
            }
        }
    });
}

/**
 * Real-time field validation (on blur)
 * @param {string} fieldId - ID of the field
 * @param {Function} validateFn - Custom validation function that returns error message or empty string
 */
function addFieldValidation(fieldId, validateFn) {
    const element = document.getElementById(fieldId);
    if (!element) return;
    
    element.addEventListener('blur', function() {
        // Remove previous error
        this.classList.remove('is-invalid');
        const existingError = this.parentNode.querySelector('.error-message');
        if (existingError) existingError.remove();
        
        const errorMessage = validateFn(this.value.trim());
        if (errorMessage) {
            this.classList.add('is-invalid');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.textContent = errorMessage;
            this.parentNode.appendChild(errorDiv);
        }
    });
}
