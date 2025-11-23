/**
 * Client Registration Form - Frontend Logic
 * Handles multi-step form, validation, OTP, and submission
 */

// Global state
let currentStep = 1;
let otpTimerInterval = null;
let resendTimerInterval = null;
let verificationToken = '';

// DOM Elements
const form = document.getElementById('registrationForm');
const step1 = document.getElementById('step1');
const step2 = document.getElementById('step2');
const step3 = document.getElementById('step3');
const alertContainer = document.getElementById('alertContainer');
const alertBox = document.getElementById('alertBox');
const loadingOverlay = document.getElementById('loadingOverlay');

// Buttons
const nextToOtpBtn = document.getElementById('nextToOtpBtn');
const verifyOtpBtn = document.getElementById('verifyOtpBtn');
const resendOtpBtn = document.getElementById('resendOtpBtn');
const backToStep1Btn = document.getElementById('backToStep1Btn');
const backToStep2Btn = document.getElementById('backToStep2Btn');
const submitBtn = document.getElementById('submitBtn');

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeFormValidation();
    initializePhotoUpload();
    attachEventListeners();
});

/**
 * Attach all event listeners
 */
function attachEventListeners() {
    nextToOtpBtn.addEventListener('click', handleNextToOtp);
    verifyOtpBtn.addEventListener('click', handleVerifyOtp);
    resendOtpBtn.addEventListener('click', handleResendOtp);
    backToStep1Btn.addEventListener('click', () => goToStep(1));
    backToStep2Btn.addEventListener('click', () => goToStep(2));
    form.addEventListener('submit', handleSubmit);
    
    // OTP input - auto format
    const otpInput = document.getElementById('otp');
    otpInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    
    // Phone input - format
    const phoneInput = document.getElementById('phone');
    phoneInput.addEventListener('input', function(e) {
        // Allow numbers, +, -, (, ), and spaces
        this.value = this.value.replace(/[^0-9\+\-\(\)\s]/g, '');
    });
}

/**
 * Initialize form validation
 */
function initializeFormValidation() {
    const inputs = form.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
    });
}

/**
 * Validate individual field
 */
function validateField(field) {
    const fieldName = field.name;
    const value = field.value.trim();
    const errorSpan = document.getElementById(fieldName + '_error');
    
    if (!errorSpan) return true;
    
    // Clear previous error
    hideFieldError(field);
    
    // Required fields
    if (field.hasAttribute('required') && !value) {
        showFieldError(field, 'This field is required');
        return false;
    }
    
    // Email validation
    if (fieldName === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            showFieldError(field, 'Please enter a valid email address');
            return false;
        }
    }
    
    // Phone validation
    if (fieldName === 'phone' && value) {
        if (value.replace(/[^0-9]/g, '').length < 10) {
            showFieldError(field, 'Phone number must be at least 10 digits');
            return false;
        }
    }
    
    // DOB validation
    if (fieldName === 'dob' && value) {
        const dob = new Date(value);
        const today = new Date();
        const age = today.getFullYear() - dob.getFullYear();
        
        if (dob > today) {
            showFieldError(field, 'Date of birth cannot be in the future');
            return false;
        }
        
        if (age < 18) {
            showFieldError(field, 'You must be at least 18 years old');
            return false;
        }
    }
    
    return true;
}

/**
 * Show field error
 */
function showFieldError(field, message) {
    const errorSpan = document.getElementById(field.name + '_error');
    if (errorSpan) {
        errorSpan.textContent = message;
        errorSpan.classList.remove('hidden');
    }
    field.classList.add('border-red-500');
}

/**
 * Hide field error
 */
function hideFieldError(field) {
    const errorSpan = document.getElementById(field.name + '_error');
    if (errorSpan) {
        errorSpan.classList.add('hidden');
    }
    field.classList.remove('border-red-500');
}

/**
 * Initialize photo upload with preview
 */
function initializePhotoUpload() {
    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo_preview');
    const photoPreviewImg = document.getElementById('photo_preview_img');
    
    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        
        if (!file) {
            photoPreview.classList.add('hidden');
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!allowedTypes.includes(file.type)) {
            showAlert('error', 'Invalid file type. Please upload JPG or PNG image.');
            photoInput.value = '';
            return;
        }
        
        // Validate file size (2MB)
        const maxSize = 2 * 1024 * 1024;
        if (file.size > maxSize) {
            showAlert('error', 'File size must not exceed 2MB.');
            photoInput.value = '';
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            photoPreviewImg.src = e.target.result;
            photoPreview.classList.remove('hidden');
            
            // Validate dimensions
            const img = new Image();
            img.onload = function() {
                if (this.width < 200 || this.height < 200) {
                    showAlert('error', 'Image must be at least 200x200 pixels.');
                    photoInput.value = '';
                    photoPreview.classList.add('hidden');
                }
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

/**
 * Handle next to OTP step
 */
async function handleNextToOtp() {
    // Validate all required fields in step 1
    const requiredFields = ['full_name', 'email', 'phone'];
    let isValid = true;
    
    for (const fieldName of requiredFields) {
        const field = document.getElementById(fieldName);
        if (!validateField(field) || !field.value.trim()) {
            isValid = false;
        }
    }
    
    // Validate photo
    const photoInput = document.getElementById('photo');
    if (!photoInput.files || photoInput.files.length === 0) {
        showFieldError(photoInput, 'Profile photo is required');
        isValid = false;
    }
    
    if (!isValid) {
        showAlert('error', 'Please fill in all required fields correctly.');
        return;
    }
    
    // Send OTP
    const email = document.getElementById('email').value.trim();
    
    showLoading('Sending verification code...');
    
    try {
        const response = await fetch('api/send-otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });
        
        const data = await response.json();
        
        hideLoading();
        
        if (data.success) {
            document.getElementById('display_email').textContent = email;
            goToStep(2);
            startOtpTimer(data.data.expiry_minutes || 10);
            startResendTimer(60);
            showAlert('success', 'Verification code sent to your email!');
        } else {
            showAlert('error', data.message || 'Failed to send OTP. Please try again.');
        }
    } catch (error) {
        hideLoading();
        console.error('Error sending OTP:', error);
        showAlert('error', 'An error occurred. Please try again.');
    }
}

/**
 * Handle verify OTP
 */
async function handleVerifyOtp() {
    const email = document.getElementById('email').value.trim();
    const otp = document.getElementById('otp').value.trim();
    
    if (!otp || otp.length !== 6) {
        showAlert('error', 'Please enter a valid 6-digit code.');
        return;
    }
    
    showLoading('Verifying code...');
    
    try {
        const response = await fetch('api/verify-otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email, otp })
        });
        
        const data = await response.json();
        
        hideLoading();
        
        if (data.success) {
            verificationToken = data.data.verification_token;
            document.getElementById('verification_token').value = verificationToken;
            
            // Stop timers
            if (otpTimerInterval) clearInterval(otpTimerInterval);
            if (resendTimerInterval) clearInterval(resendTimerInterval);
            
            // Update summary
            document.getElementById('summary_name').textContent = document.getElementById('full_name').value;
            document.getElementById('summary_email').textContent = email;
            document.getElementById('summary_phone').textContent = document.getElementById('phone').value;
            
            goToStep(3);
            showAlert('success', 'Email verified successfully!');
        } else {
            showAlert('error', data.message || 'Invalid verification code.');
        }
    } catch (error) {
        hideLoading();
        console.error('Error verifying OTP:', error);
        showAlert('error', 'An error occurred. Please try again.');
    }
}

/**
 * Handle resend OTP
 */
async function handleResendOtp() {
    const email = document.getElementById('email').value.trim();
    
    showLoading('Resending verification code...');
    
    try {
        const response = await fetch('api/send-otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });
        
        const data = await response.json();
        
        hideLoading();
        
        if (data.success) {
            document.getElementById('otp').value = '';
            startOtpTimer(data.data.expiry_minutes || 10);
            startResendTimer(60);
            showAlert('success', 'New verification code sent!');
        } else {
            showAlert('error', data.message || 'Failed to resend OTP.');
        }
    } catch (error) {
        hideLoading();
        console.error('Error resending OTP:', error);
        showAlert('error', 'An error occurred. Please try again.');
    }
}

/**
 * Handle form submission
 */
async function handleSubmit(e) {
    e.preventDefault();
    
    if (!verificationToken) {
        showAlert('error', 'Email verification required.');
        goToStep(2);
        return;
    }
    
    showLoading('Submitting registration...');
    
    try {
        const formData = new FormData(form);
        
        const response = await fetch('api/register.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        hideLoading();
        
        if (data.success) {
            // Show success message
            showSuccessPage();
        } else {
            showAlert('error', data.message || 'Registration failed. Please try again.');
        }
    } catch (error) {
        hideLoading();
        console.error('Error submitting registration:', error);
        showAlert('error', 'An error occurred. Please try again.');
    }
}

/**
 * Show success page
 */
function showSuccessPage() {
    document.getElementById('step3').innerHTML = `
        <div class="text-center py-12">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check text-4xl text-green-600"></i>
            </div>
            <h3 class="text-3xl font-bold text-gray-800 mb-4 brand-font">Registration Submitted!</h3>
            <p class="text-lg text-gray-600 mb-6">
                Thank you for registering with DS Diamonds. Your application has been submitted for review.
            </p>
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8 max-w-md mx-auto">
                <h4 class="font-semibold text-gray-800 mb-3">What happens next?</h4>
                <ul class="text-left text-sm text-gray-700 space-y-2">
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                        <span>Our admin team will review your registration</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                        <span>You'll receive an email notification with the decision</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                        <span>If approved, you'll receive login credentials</span>
                    </li>
                </ul>
            </div>
            <p class="text-sm text-gray-600 mb-8">
                Review typically takes 1-2 business days
            </p>
            <a href="index.php" class="inline-block gradient-bg text-white px-8 py-3 rounded-lg font-semibold hover:opacity-90 transition shadow-lg">
                <i class="fas fa-home mr-2"></i>
                Return to Home
            </a>
        </div>
    `;
}

/**
 * Navigate to step
 */
function goToStep(step) {
    // Hide all steps
    step1.classList.add('hidden');
    step2.classList.add('hidden');
    step3.classList.add('hidden');
    
    // Show current step
    if (step === 1) {
        step1.classList.remove('hidden');
    } else if (step === 2) {
        step2.classList.remove('hidden');
    } else if (step === 3) {
        step3.classList.remove('hidden');
    }
    
    // Update progress indicators
    updateStepIndicators(step);
    
    currentStep = step;
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * Update step indicators
 */
function updateStepIndicators(activeStep) {
    for (let i = 1; i <= 3; i++) {
        const circle = document.getElementById(`step${i}-circle`);
        const label = document.getElementById(`step${i}-label`);
        const line = document.getElementById(`line${i}`);
        
        if (i < activeStep) {
            circle.className = 'w-12 h-12 rounded-full flex items-center justify-center font-bold step-completed';
            circle.innerHTML = '<i class="fas fa-check"></i>';
            label.className = 'mt-2 text-sm font-medium text-green-600';
            if (line) line.className = 'w-16 h-1 bg-green-500';
        } else if (i === activeStep) {
            circle.className = 'w-12 h-12 rounded-full flex items-center justify-center text-white font-bold step-active';
            circle.textContent = i;
            label.className = 'mt-2 text-sm font-medium text-purple-600';
        } else {
            circle.className = 'w-12 h-12 rounded-full flex items-center justify-center font-bold step-inactive';
            circle.textContent = i;
            label.className = 'mt-2 text-sm font-medium text-gray-400';
            if (line) line.className = 'w-16 h-1 bg-gray-300';
        }
    }
}

/**
 * Start OTP expiry timer
 */
function startOtpTimer(minutes) {
    let timeLeft = minutes * 60; // Convert to seconds
    const timerDisplay = document.getElementById('otp_timer');
    
    if (otpTimerInterval) clearInterval(otpTimerInterval);
    
    otpTimerInterval = setInterval(() => {
        const mins = Math.floor(timeLeft / 60);
        const secs = timeLeft % 60;
        timerDisplay.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
        
        if (timeLeft <= 0) {
            clearInterval(otpTimerInterval);
            timerDisplay.textContent = 'Expired';
            showAlert('warning', 'OTP expired. Please request a new code.');
        }
        
        timeLeft--;
    }, 1000);
}

/**
 * Start resend timer
 */
function startResendTimer(seconds) {
    let timeLeft = seconds;
    const resendTimerDisplay = document.getElementById('resend_timer');
    
    resendOtpBtn.disabled = true;
    
    if (resendTimerInterval) clearInterval(resendTimerInterval);
    
    resendTimerInterval = setInterval(() => {
        resendTimerDisplay.textContent = timeLeft;
        
        if (timeLeft <= 0) {
            clearInterval(resendTimerInterval);
            resendOtpBtn.disabled = false;
            resendTimerDisplay.textContent = '0';
        }
        
        timeLeft--;
    }, 1000);
}

/**
 * Show alert message
 */
function showAlert(type, message) {
    const colors = {
        success: 'bg-green-50 border-green-200 text-green-800',
        error: 'bg-red-50 border-red-200 text-red-800',
        warning: 'bg-yellow-50 border-yellow-200 text-yellow-800',
        info: 'bg-blue-50 border-blue-200 text-blue-800'
    };
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    alertBox.className = `rounded-lg p-4 border ${colors[type]}`;
    alertBox.innerHTML = `
        <div class="flex items-start">
            <i class="fas ${icons[type]} mt-0.5 mr-3"></i>
            <span>${message}</span>
        </div>
    `;
    
    alertContainer.classList.remove('hidden');
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        alertContainer.classList.add('hidden');
    }, 5000);
}

/**
 * Show loading overlay
 */
function showLoading(text = 'Processing...') {
    document.getElementById('loadingText').textContent = text;
    loadingOverlay.classList.remove('hidden');
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    loadingOverlay.classList.add('hidden');
}
