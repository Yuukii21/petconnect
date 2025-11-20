<div class="relative">
    <button onclick="returnToForcedModal()" class="absolute -top-2 -right-2 text-gray-500 hover:text-gray-800 transition duration-300 bg-white rounded-full w-8 h-8 flex items-center justify-center shadow-md">
        <i class="fas fa-times"></i>
    </button>
    
    <div class="auth-header text-center">
        <div class="auth-logo flex justify-center items-center">
            <i class="fas fa-paw auth-logo-icon"></i>
            <h1 class="auth-logo-text">PetConnect</h1>
        </div>
        <p class="auth-tagline text-center">Welcome back to PetConnect!</p>
    </div>
    
    <h2 class="auth-form-title text-center">Log In to Your Account</h2>
    <div id="login-message" class="auth-message hidden"></div>
    
    <form id="login-form" class="auth-form">
        <div class="auth-form-group">
            <label class="auth-form-label" for="login-username"><i class="fas fa-user"></i>Username</label>
            <input type="text" class="auth-form-input" id="login-username" name="username" placeholder="Enter your username" required>
        </div>
        <div class="auth-form-group">
            <label class="auth-form-label" for="login-password"><i class="fas fa-lock"></i>Password</label>
            <input type="password" class="auth-form-input" id="login-password" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="auth-btn">Log In</button>
    </form>
    
    <div class="auth-link text-center">
        Don't have an account? <a href="#" onclick="showModal('signup')">Sign up here</a>
    </div>
</div>

<script>
document.getElementById('login-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    
    submitBtn.textContent = 'Logging in...';
    submitBtn.disabled = true;
    
    fetch('login_handler.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        
        const messageEl = document.getElementById('login-message');
        if (data.status === 'success') {
            messageEl.className = 'auth-message bg-green-100 text-green-700';
            messageEl.textContent = 'Login successful! Redirecting...';
            messageEl.classList.remove('hidden');
            
            setTimeout(() => {
                hideForcedWelcomeModal(); // Add this line
                hideAllModals(); // Add this line
                window.location.href = data.redirect;
            }, 1000);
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
        
        const messageEl = document.getElementById('login-message');
        messageEl.className = 'auth-message bg-red-100 text-red-700';
        messageEl.textContent = 'Network error. Please try again.';
        messageEl.classList.remove('hidden');
    });
});
</script>