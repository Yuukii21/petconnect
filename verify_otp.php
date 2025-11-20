<div class="relative">
    <button onclick="returnToForcedModal()" class="absolute -top-2 -right-2 text-gray-500 hover:text-gray-800 transition duration-300 bg-white rounded-full w-8 h-8 flex items-center justify-center shadow-md">
        <i class="fas fa-times"></i>
    </button>
    
    <div class="auth-header text-center">
        <div class="auth-logo flex justify-center items-center">
            <i class="fas fa-paw auth-logo-icon"></i>
            <h1 class="auth-logo-text">PetConnect</h1>
        </div>
        <p class="auth-tagline text-center">Verify Your Email</p>
    </div>
    
    <h2 class="auth-form-title text-center">Enter Verification Code</h2>
    <p class="text-gray-600 mb-4 text-center">We sent a 6-digit code to your email</p>
    <div id="otp-message" class="auth-message hidden"></div>
    
    <form id="otp-form" class="auth-form">
        <div class="auth-form-group">
            <label class="auth-form-label" for="otp-code"><i class="fas fa-shield-alt"></i>Verification Code</label>
            <input type="text" class="auth-form-input text-center text-xl font-mono tracking-widest" 
                   id="otp-code" name="otp" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required>
        </div>
        <button type="submit" class="auth-btn">Verify Account</button>
    </form>
    
    <div class="mt-4 text-sm text-gray-600 text-center">
        <p>Didn't receive the code? <a href="#" id="resend-otp" class="text-blue-500 hover:text-blue-700">Resend OTP</a></p>
    </div>
</div>

<script>
document.getElementById('otp-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    submitBtn.textContent = 'Verifying...';
    submitBtn.disabled = true;
    
    fetch('verify_otp_handler.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        const messageEl = document.getElementById('otp-message');
        if (data.status === 'success') {
            messageEl.className = 'auth-message bg-green-100 text-green-700';
            messageEl.textContent = data.message;
            messageEl.classList.remove('hidden');
            
            // Show success modal after successful verification
            setTimeout(() => {
                hideAllModals(); // Hide OTP modal
                showSuccessModal(); // Show success confirmation modal
            }, 1500);
            
        } else {
            messageEl.className = 'auth-message bg-red-100 text-red-700';
            messageEl.textContent = data.message;
            messageEl.classList.remove('hidden');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        const messageEl = document.getElementById('otp-message');
        messageEl.className = 'auth-message bg-red-100 text-red-700';
        messageEl.textContent = 'Network error. Please try again.';
        messageEl.classList.remove('hidden');
    });
});

// OTP input formatting
document.getElementById('otp-code').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '');
});

// Resend OTP functionality
document.getElementById('resend-otp').addEventListener('click', function(e) {
    e.preventDefault();
    alert('Resend OTP functionality will be implemented');
});
</script>