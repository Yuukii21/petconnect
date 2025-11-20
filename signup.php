<div class="relative">
    <button onclick="returnToForcedModal()" class="absolute -top-2 -right-2 text-gray-500 hover:text-gray-800 transition duration-300 bg-white rounded-full w-8 h-8 flex items-center justify-center shadow-md">
        <i class="fas fa-times"></i>
    </button>
    
    <div class="auth-header text-center">
        <div class="auth-logo flex justify-center items-center">
            <i class="fas fa-paw auth-logo-icon"></i>
            <h1 class="auth-logo-text">PetConnect</h1>
        </div>
        <p class="auth-tagline text-center">Join the PetConnect community!</p>
    </div>
    
    <h2 class="auth-form-title text-center">Create Your Account</h2>
    <div id="signup-message" class="auth-message hidden"></div>
    
    <form id="signup-form" class="auth-form">
        <div class="auth-form-group">
            <label class="auth-form-label" for="signup-username"><i class="fas fa-user"></i>Username</label>
            <input type="text" class="auth-form-input" id="signup-username" name="username" placeholder="Enter your username" required>
        </div>
        <div class="auth-form-group">
            <label class="auth-form-label" for="signup-email"><i class="fas fa-envelope"></i>Email</label>
            <input type="email" class="auth-form-input" id="signup-email" name="email" placeholder="Enter your email" required>
        </div>
        <div class="auth-form-group">
            <label class="auth-form-label" for="signup-password"><i class="fas fa-lock"></i>Password</label>
            <input type="password" class="auth-form-input" id="signup-password" name="password" placeholder="Choose a password" required>
        </div>
        <div class="auth-form-group">
            <label class="auth-form-label" for="signup-confirm-password"><i class="fas fa-lock"></i>Confirm Password</label>
            <input type="password" class="auth-form-input" id="signup-confirm-password" name="confirm_password" placeholder="Confirm your password" required>
        </div>
        <button type="submit" class="auth-btn-signup">Sign Up</button>
    </form>
    
    <div class="auth-link text-center">
        Already have an account? <a href="#" onclick="showModal('login')">Log in here</a>
    </div>
</div>

<script>
document.getElementById('signup-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    submitBtn.textContent = 'Creating account...';
    submitBtn.disabled = true;
    
    fetch('signup_handler.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        const messageEl = document.getElementById('signup-message');
        if (data.status === 'otp_sent') {
            hideAllModals(); // This will hide signup modal
            showModal('otp'); // Show OTP modal
            // Don't show forced modal here since we're in OTP flow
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
        
        const messageEl = document.getElementById('signup-message');
        messageEl.className = 'auth-message bg-red-100 text-red-700';
        messageEl.textContent = 'Network error. Please try again.';
        messageEl.classList.remove('hidden');
    });
});
</script>