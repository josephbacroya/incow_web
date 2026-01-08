/**
 * assets/js/registration.js
 * Enhanced registration form validation and UX
 * Aligned with InCOWgnito design system
 */

document.addEventListener('DOMContentLoaded', () => {
    // Form elements
    const form = document.getElementById('registrationForm');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirm');
    const strengthBar = document.getElementById('password-strength-bar');
    const passwordFeedback = document.getElementById('password-feedback');
    const confirmFeedback = document.getElementById('confirm-feedback');
    const togglePasswordButton = document.getElementById('togglePassword');
    const registerButton = document.getElementById('registerButton');
    
    // ID Verification elements
    const idTypeSelect = document.getElementById('id_type');
    const idNumberInput = document.getElementById('id_number');
    const idHint = document.getElementById('id_hint');
    
    // Contact number element
    const contactInput = document.getElementById('contact_number');
    
    // =============================================
    // 1. PASSWORD STRENGTH AND MATCH CHECK
    // =============================================
    
    function checkPasswordStrength(password) {
        let strength = 0;
        let suggestions = [];
        
        // Length check
        if (password.length >= 8) {
            strength += 25;
        } else if (password.length >= 6) {
            strength += 15;
            suggestions.push("Use at least 8 characters");
        } else {
            suggestions.push("Password too short");
        }
        
        // Character variety checks
        if (/[A-Z]/.test(password)) strength += 20;
        else suggestions.push("Add uppercase letters");
        
        if (/[a-z]/.test(password)) strength += 20;
        else suggestions.push("Add lowercase letters");
        
        if (/[0-9]/.test(password)) strength += 20;
        else suggestions.push("Add numbers");
        
        if (/[^A-Za-z0-9]/.test(password)) strength += 15;
        else suggestions.push("Add symbols (!@#$% etc.)");
        
        strength = Math.min(strength, 100);
        
        // Set visual feedback
        strengthBar.style.width = strength + '%';
        strengthBar.className = 'progress-bar';
        passwordFeedback.className = 'form-text';
        
        // Strength classification
        if (password.length === 0) {
            strengthBar.style.width = '0';
            passwordFeedback.textContent = "Minimum 8 characters with letters and numbers";
            passwordFeedback.classList.add('text-muted');
        } else if (strength < 40) {
            strengthBar.classList.add('bg-danger');
            passwordFeedback.textContent = "Very Weak • " + suggestions.join(', ');
            passwordFeedback.classList.add('text-danger');
        } else if (strength < 60) {
            strengthBar.classList.add('bg-warning');
            passwordFeedback.textContent = "Weak • " + suggestions.slice(0, 2).join(', ');
            passwordFeedback.classList.add('text-warning');
        } else if (strength < 80) {
            strengthBar.classList.add('bg-info');
            passwordFeedback.textContent = "Good";
            passwordFeedback.classList.add('text-info');
        } else if (strength < 90) {
            strengthBar.classList.add('bg-info');
            passwordFeedback.textContent = "Strong";
            passwordFeedback.classList.remove('text-danger', 'text-warning', 'text-muted');
        } else {
            strengthBar.classList.add('bg-success');
            passwordFeedback.textContent = "Excellent! Very secure password.";
            passwordFeedback.classList.add('text-success');
        }
        
        return strength;
    }
    
    function checkPasswordMatch() {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        
        confirmInput.classList.remove('is-valid', 'is-invalid');
        confirmFeedback.className = 'form-text';
        
        if (confirm.length > 0) {
            if (password === confirm) {
                confirmInput.classList.add('is-valid');
                confirmFeedback.textContent = "✓ Passwords match";
                confirmFeedback.classList.add('text-success');
            } else {
                confirmInput.classList.add('is-invalid');
                confirmFeedback.textContent = "✗ Passwords do not match";
                confirmFeedback.classList.add('text-danger');
            }
        } else {
            confirmFeedback.textContent = "Re-enter your password";
            confirmFeedback.classList.add('text-muted');
        }
        
        return password === confirm;
    }
    
    // Attach password listeners
    passwordInput.addEventListener('input', () => {
        checkPasswordStrength(passwordInput.value);
        checkPasswordMatch();
    });
    
    confirmInput.addEventListener('input', checkPasswordMatch);
    
    // =============================================
    // 2. PASSWORD VISIBILITY TOGGLE
    // =============================================
    if (togglePasswordButton) {
        togglePasswordButton.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the eye icon
            const icon = togglePasswordButton.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
            
            // Update aria-label for accessibility
            togglePasswordButton.setAttribute('aria-label', 
                type === 'password' ? 'Show password' : 'Hide password');
        });
    }
    
    // =============================================
    // 3. ID TYPE FORMAT HINTS
    // =============================================
    const idFormatHints = {
        'passport': 'Format: 7-8 uppercase letters/numbers (e.g., AB123456)',
        'philhealth': 'Format: 12 digits (e.g., 123456789012)',
        'sss': 'Format: 10 digits (e.g., 1234567890)',
        'gsis': 'Format: 13 digits (e.g., 1234567890123)',
        'driver': 'Format: 13 characters (e.g., N01-23-456789)',
        'prc': 'Format: XXXXXX-XX (e.g., 123456-78)',
        'voter': 'Format: 12 digits',
        'tin': 'Format: 9-12 digits',
        'postal': 'Format: 2 letters + 7 digits (e.g., PP1234567)',
        'senior': 'Format: Varies by LGU (check your ID)',
        'student': 'Format: School ID number',
        'company': 'Format: Company-issued ID number',
        'ofw': 'Format: OWWA/POEA ID number'
    };
    
    const idPatterns = {
        'passport': /^[A-Z0-9]{7,8}$/,
        'philhealth': /^\d{12}$/,
        'sss': /^\d{10}$/,
        'gsis': /^\d{13}$/,
        'driver': /^[A-Z0-9]{13}$/,
        'prc': /^[0-9]{6,}-[0-9]{2,}$/,
        'voter': /^\d{12}$/,
        'tin': /^\d{9,12}$/,
        'postal': /^[A-Z]{2}\d{7}$/i,
        'senior': /^.{6,20}$/,
        'student': /^.{6,20}$/,
        'company': /^.{6,20}$/,
        'ofw': /^.{6,20}$/
    };
    
    if (idTypeSelect && idNumberInput && idHint) {
        function updateIdHint() {
            const selectedType = idTypeSelect.value;
            idHint.textContent = idFormatHints[selectedType] || 'Enter your ID number';
            
            // Set placeholder based on ID type
            switch(selectedType) {
                case 'passport':
                    idNumberInput.placeholder = 'AB123456';
                    break;
                case 'philhealth':
                    idNumberInput.placeholder = '123456789012';
                    break;
                case 'sss':
                    idNumberInput.placeholder = '1234567890';
                    break;
                case 'gsis':
                    idNumberInput.placeholder = '1234567890123';
                    break;
                case 'driver':
                    idNumberInput.placeholder = 'N01-23-456789';
                    break;
                case 'prc':
                    idNumberInput.placeholder = '123456-78';
                    break;
                case 'voter':
                    idNumberInput.placeholder = '12 digits';
                    break;
                case 'tin':
                    idNumberInput.placeholder = '9-12 digits';
                    break;
                default:
                    idNumberInput.placeholder = 'Enter ID number';
            }
            
            // Validate existing value if any
            validateIdNumber();
        }
        
        function validateIdNumber() {
            const selectedType = idTypeSelect.value;
            const idNumber = idNumberInput.value.trim();
            
            idNumberInput.classList.remove('is-valid', 'is-invalid');
            
            if (!selectedType || idNumber.length === 0) return;
            
            const pattern = idPatterns[selectedType];
            if (pattern && !pattern.test(idNumber)) {
                idNumberInput.classList.add('is-invalid');
                return false;
            } else if (idNumber.length >= 6) {
                idNumberInput.classList.add('is-valid');
                return true;
            }
            
            return null;
        }
        
        idTypeSelect.addEventListener('change', updateIdHint);
        idNumberInput.addEventListener('input', validateIdNumber);
        
        // Initialize on page load
        updateIdHint();
    }
    
    // =============================================
    // 4. PHONE NUMBER FORMATTING
    // =============================================
    if (contactInput) {
        contactInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            // Preserve +63 format
            let isInternational = value.startsWith('63') && !value.startsWith('639');
            
            if (value.startsWith('63') && !isInternational) {
                value = '+63' + value.substring(2);
            } else if (value.startsWith('0')) {
                value = '0' + value.substring(1);
            }
            
            // Format as user types
            let formatted = value;
            if (value.startsWith('+63') && value.length > 4) {
                formatted = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + 
                           value.substring(7, 10) + ' ' + value.substring(10, 13);
            } else if (value.startsWith('0') && value.length > 4) {
                formatted = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + 
                           value.substring(7, 11);
            }
            
            e.target.value = formatted;
            
            // Validate format
            validatePhoneNumber(e.target);
        });
        
        function validatePhoneNumber(input) {
            const value = input.value.replace(/\s/g, '');
            input.classList.remove('is-valid', 'is-invalid');
            
            if (value.length === 0) return;
            
            // Philippine mobile: 09XXXXXXXXX or +639XXXXXXXXX
            const mobileRegex = /^(?:\+63|0)9\d{9}$/;
            // Philippine landline: area code (2-3 digits) + 7 digits
            const landlineRegex = /^(?:\+63|0)?[2-9]\d{1,2}\d{7}$/;
            
            if (mobileRegex.test(value) || landlineRegex.test(value)) {
                input.classList.add('is-valid');
                return true;
            } else if (value.length >= 10) {
                input.classList.add('is-invalid');
                return false;
            }
            
            return null;
        }
        
        contactInput.addEventListener('blur', () => validatePhoneNumber(contactInput));
    }
    
    // =============================================
    // 5. FORM VALIDATION AND SUBMISSION
    // =============================================
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const errors = [];
            
            // Check required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                    if (!field.id) return;
                    const label = form.querySelector(`label[for="${field.id}"]`);
                    errors.push(`${label ? label.textContent.replace('*', '').trim() : 'This field'} is required`);
                }
            });
            
            // Check password match
            if (!checkPasswordMatch()) {
                isValid = false;
                errors.push("Passwords do not match");
            }
            
            // Check password strength
            const strength = checkPasswordStrength(passwordInput.value);
            if (strength < 60 && passwordInput.value.length > 0) {
                isValid = false;
                errors.push("Password strength is too weak");
            }
            
            // Check ID validation
            if (idTypeSelect && idNumberInput) {
                const idValid = validateIdNumber();
                if (idValid === false) {
                    isValid = false;
                    errors.push("Invalid ID number format");
                }
            }
            
            // Check postal code
            const postalCode = document.getElementById('address_postal_code');
            if (postalCode && postalCode.value && !/^\d{4}$/.test(postalCode.value)) {
                postalCode.classList.add('is-invalid');
                isValid = false;
                errors.push("Postal code must be 4 digits");
            }
            
            // Check checkboxes
            const privacyCheck = document.getElementById('agree_privacy');
            const idCheck = document.getElementById('agree_id_verification');
            
            if (privacyCheck && !privacyCheck.checked) {
                isValid = false;
                errors.push("You must agree to the terms and privacy policy");
            }
            
            if (idCheck && !idCheck.checked) {
                isValid = false;
                errors.push("You must consent to ID verification");
            }
            
            if (!isValid) {
                e.preventDefault();
                
                // Show error summary
                showErrorSummary(errors);
                
                // Focus on first invalid field
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                
                return false;
            }
            
            // All valid - show loading state
            if (registerButton) {
                const originalText = registerButton.innerHTML;
                const originalWidth = registerButton.offsetWidth;
                
                // Set fixed width to prevent button resizing
                registerButton.style.width = originalWidth + 'px';
                registerButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing Registration...';
                registerButton.disabled = true;
                
                // Re-enable after 15 seconds if something goes wrong
                setTimeout(() => {
                    registerButton.innerHTML = originalText;
                    registerButton.disabled = false;
                    registerButton.style.width = '';
                }, 15000);
            }
            
            return true;
        });
    }
    
    // =============================================
    // 6. REAL-TIME FIELD VALIDATION
    // =============================================
    function setupRealTimeValidation() {
        const fields = form.querySelectorAll('input, select, textarea');
        
        fields.forEach(field => {
            // Validate on blur
            field.addEventListener('blur', function() {
                validateField(this);
            });
            
            // Clear validation states on input
            field.addEventListener('input', function() {
                this.classList.remove('is-invalid', 'is-valid');
                
                // Clear error messages
                const feedback = this.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.textContent = '';
                }
            });
        });
    }
    
    function validateField(field) {
        if (!field.value.trim() && field.hasAttribute('required')) {
            field.classList.add('is-invalid');
            return false;
        }
        
        // Specific validations
        switch(field.type || field.tagName.toLowerCase()) {
            case 'email':
                if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                    field.classList.add('is-invalid');
                    return false;
                }
                break;
            case 'tel':
                // Phone validation handled separately
                break;
            case 'text':
                if (field.id === 'address_postal_code' && field.value) {
                    if (!/^\d{4}$/.test(field.value)) {
                        field.classList.add('is-invalid');
                        return false;
                    }
                }
                break;
        }
        
        if (field.value.trim()) {
            field.classList.add('is-valid');
        }
        
        return true;
    }
    
    // =============================================
    // 7. ERROR SUMMARY DISPLAY
    // =============================================
    function showErrorSummary(errors) {
        // Remove existing error summary if any
        const existingSummary = document.getElementById('error-summary');
        if (existingSummary) existingSummary.remove();
        
        if (errors.length === 0) return;
        
        const summary = document.createElement('div');
        summary.id = 'error-summary';
        summary.className = 'alert alert-danger alert-dismissible fade show';
        summary.innerHTML = `
            <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Please fix the following errors:</h6>
            <ul class="mb-0">
                ${errors.map(error => `<li>${error}</li>`).join('')}
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Insert at the beginning of the form
        if (form) {
            form.parentNode.insertBefore(summary, form);
            
            // Auto-dismiss after 10 seconds
            setTimeout(() => {
                if (summary.parentNode) {
                    summary.remove();
                }
            }, 10000);
        }
    }
    
    // =============================================
    // 8. INITIALIZATION
    // =============================================
    function initialize() {
        // Set initial password strength if value exists
        if (passwordInput && passwordInput.value) {
            checkPasswordStrength(passwordInput.value);
        }
        
        // Set initial password match if value exists
        if (confirmInput && confirmInput.value) {
            checkPasswordMatch();
        }
        
        // Setup real-time validation
        setupRealTimeValidation();
        
        // Focus on first field if empty
        const firstField = form.querySelector('input:not([type="hidden"])');
        if (firstField && !firstField.value) {
            setTimeout(() => firstField.focus(), 100);
        }
        
        console.log('Registration form enhanced and ready.');
    }
    
    // Initialize when DOM is ready
    initialize();
    
    // =============================================
    // 9. HELPER FUNCTIONS
    // =============================================
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
});

// Export for potential module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { checkPasswordStrength, checkPasswordMatch };
}