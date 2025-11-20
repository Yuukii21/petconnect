<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow-lg p-4 sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="index.php" class="flex items-center space-x-2">
                <i class="fas fa-paw text-blue-500 text-2xl"></i>
                <span class="text-xl font-bold text-gray-800">PetConnect</span>
            </a>
            <div class="space-x-4">
                <a href="index.php" class="text-gray-600 hover:text-blue-500 transition duration-300">Home</a>
                <a href="pettalk.php" class="text-gray-600 hover:text-blue-500 transition duration-300">Pet Talk</a>
                <a href="aboutus.php" class="text-gray-600 hover:text-blue-500 transition duration-300">About Us</a>
            </div>

            <form action="pettalk.php" method="GET" class="relative w-full max-w-sm mx-4">
                <input type="search" name="search" placeholder="Search..."
                    class="w-full pl-10 pr-4 py-2 rounded-full border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
            </form>

            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['userID'])): ?>
                    <a href="myaccount.php" class="flex items-center space-x-2 text-gray-600 hover:text-blue-500 transition duration-300">
                        <i class="fas fa-user-circle text-xl"></i>
                        <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </a>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-full font-semibold hover:bg-red-600 transition duration-300">Log out</a>
                <?php elseif (isset($_SESSION['adminID'])): ?>
                    <a href="myaccount.php" class="flex items-center space-x-2 text-gray-600 hover:text-purple-500 transition duration-300">
                        <i class="fas fa-user-shield text-xl"></i>
                        <span>Admin: <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </a>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-full font-semibold hover:bg-red-600 transition duration-300">Log out</a>
                <?php elseif (isset($_SESSION['is_guest'])): ?>
                    <span class="flex items-center space-x-2 text-gray-600">
                        <i class="fas fa-user-circle text-xl"></i>
                        <span>Guest_<?php echo htmlspecialchars($_SESSION['guestID']); ?></span>
                    </span>
                    <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-full font-semibold hover:bg-red-600 transition duration-300">Log out</a>
                <?php else: ?>
                    <button onclick="showModal('signup')" class="bg-blue-500 text-white px-4 py-2 rounded-full font-semibold hover:bg-blue-600 transition duration-300">Sign Up</button>
                    <button onclick="showModal('login')" class="border border-blue-500 text-blue-500 px-4 py-2 rounded-full font-semibold hover:bg-blue-50 transition duration-300">Log In</button>
                    <button onclick="continueAsGuest()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-full font-semibold hover:bg-gray-400 transition duration-300">Continue as Guest</button>
                <?php endif; ?>
            </div>
        </div>
    </nav>

        <!-- Global Modals -->
    <div id="modal-backdrop" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <!-- Login Modal -->
        <div id="login-modal" class="hidden bg-white p-8 rounded-lg shadow-lg w-full max-w-sm auth-form-container border-blue-500 border-4">
            <?php include 'login.php'; ?>
        </div>

        <!-- Signup Modal -->
        <div id="signup-modal" class="hidden bg-white p-8 rounded-lg shadow-lg w-full max-w-sm auth-form-container border-green-500 border-4">
            <?php include 'signup.php'; ?>
        </div>

        <!-- OTP Modal -->
        <div id="otp-modal" class="hidden bg-white p-8 rounded-lg shadow-lg w-full max-w-sm auth-form-container border-blue-500 border-4">
            <?php include 'verify_otp.php'; ?>
        </div>

        <!-- Account Created Success Modal -->
        <div id="success-modal" class="hidden bg-white p-8 rounded-lg shadow-lg w-full max-w-sm mx-4">
            <div class="text-center">
                <!-- Success Icon -->
                <div class="mb-4">
                    <i class="fas fa-check-circle text-green-500 text-5xl"></i>
                </div>
                
                <!-- Success Message -->
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Success!</h2>
                <p class="text-gray-600 mb-6">Your account has been successfully created!</p>
                
                <!-- Login Button -->
                <button onclick="showLoginFromSuccess()" class="w-full bg-blue-500 text-white py-3 rounded-lg font-semibold hover:bg-blue-600 transition duration-300">
                    Log In Now
                </button>
            </div>
        </div>
    </div>

    <!-- Forced Welcome Modal -->
    <div id="forced-welcome-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md mx-4">
            <div class="text-center">
                <!-- Header -->
                <div class="mb-6">
                    <div class="flex items-center justify-center space-x-2 mb-4">
                        <i class="fas fa-paw text-blue-500 text-3xl"></i>
                        <h1 class="text-3xl font-bold text-gray-800">PetConnect</h1>
                    </div>
                    <p class="text-gray-600">Welcome to PetConnect!</p>
                </div>

                <h3 class="text-lg font-semibold text-gray-800 mb-4">How would you like to proceed?</h3>

                <!-- Action Buttons -->
                <div class="space-y-3">
                    <button onclick="continueAsGuestForced()" class="w-full bg-gray-500 text-white py-3 rounded-lg font-semibold hover:bg-gray-600 transition duration-300 flex items-center justify-center space-x-2">
                        <i class="fas fa-user-clock"></i>
                        <span>Enter as Guest</span>
                    </button>
                    
                    <button onclick="showModal('login')" class="w-full bg-blue-500 text-white py-3 rounded-lg font-semibold hover:bg-blue-600 transition duration-300 flex items-center justify-center space-x-2">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Log In</span>
                    </button>
                    
                    <button onclick="showModal('signup')" class="w-full bg-green-500 text-white py-3 rounded-lg font-semibold hover:bg-green-600 transition duration-300 flex items-center justify-center space-x-2">
                        <i class="fas fa-user-plus"></i>
                        <span>Sign Up</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

<script>
    // Global Modal Functions
    function showModal(modalType) {
        hideAllModals();
        document.getElementById('modal-backdrop').classList.remove('hidden');
        document.getElementById(modalType + '-modal').classList.remove('hidden');
    }

    function hideAllModals() {
        document.getElementById('modal-backdrop').classList.add('hidden');
        document.getElementById('login-modal').classList.add('hidden');
        document.getElementById('signup-modal').classList.add('hidden');
        document.getElementById('otp-modal').classList.add('hidden');
        document.getElementById('success-modal').classList.add('hidden');
    }

    // Function to return to forced modal ONLY if user is not guest/logged in/admin
    function returnToForcedModal() {
        hideAllModals();
        
        // Only show forced modal if user is not logged in AND not a guest AND not admin
        <?php if (!isset($_SESSION['userID']) && !isset($_SESSION['is_guest']) && !isset($_SESSION['adminID'])): ?>
            showForcedWelcomeModal();
        <?php endif; ?>
    }

    // Success Modal Functions
    function showSuccessModal() {
        hideAllModals();
        document.getElementById('modal-backdrop').classList.remove('hidden');
        document.getElementById('success-modal').classList.remove('hidden');
    }

    function showLoginFromSuccess() {
        hideAllModals();
        showModal('login');
    }

    // Close modal when clicking backdrop - UPDATED with additional guest restriction
    document.getElementById('modal-backdrop').addEventListener('click', function(e) {
        if (e.target === this) {
            // Check if we're in forced modal state (user not logged in and not guest and not admin)
            const isForcedModalState = <?php echo (!isset($_SESSION['userID']) && !isset($_SESSION['is_guest']) && !isset($_SESSION['adminID'])) ? 'true' : 'false'; ?>;
            
            if (isForcedModalState) {
                // In forced modal state, DO NOTHING - prevent any closing
                e.stopPropagation();
                return;
            }
            
            // ADDITIONAL: Check if guest is on PetTalk page with auth modal
            const isGuest = <?php echo (isset($_SESSION['is_guest'])) ? 'true' : 'false'; ?>;
            const isPetTalkPage = window.location.pathname.includes('pettalk.php');
            const isAuthModalVisible = !document.getElementById('modal-backdrop').classList.contains('hidden');
            
            if (isGuest && isPetTalkPage && isAuthModalVisible) {
                // Guest on PetTalk page with auth modal visible, DO NOTHING
                e.stopPropagation();
                return;
            }
            
            // Normal state, allow closing
            hideAllModals();
        }
    });

    function continueAsGuest() {
        console.log('Starting guest session creation...');
        
        fetch('guest_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
        })
        .then(response => {
            console.log('Response received:', response);
            return response.json();
        })
        .then(data => {
            console.log('Guest creation result:', data);
            if (data.status === 'success') {
                // Hide all modals and forced welcome modal
                hideAllModals();
                hideForcedWelcomeModal();
                
                // Show success message
                alert('Welcome! You are now browsing as Guest_' + data.guestID);
                
                // Reload the page to apply the guest session
                window.location.reload();
            } else {
                alert('Error entering as guest: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Network error. Please try again.');
        });
    }

    // Forced Modal Functions
    function showForcedWelcomeModal() {
        // Only show if user is not logged in and not a guest and not admin
        <?php if (!isset($_SESSION['userID']) && !isset($_SESSION['is_guest']) && !isset($_SESSION['adminID'])): ?>
            document.getElementById('forced-welcome-modal').classList.remove('hidden');
        <?php endif; ?>
    }

    function hideForcedWelcomeModal() {
        document.getElementById('forced-welcome-modal').classList.add('hidden');
    }

    function continueAsGuestForced() {
        continueAsGuest();
        hideForcedWelcomeModal();
    }

    // Override existing modal functions to work with forced modal
    const originalShowModal = showModal;
    showModal = function(modalType) {
        hideForcedWelcomeModal();
        originalShowModal(modalType);
    }

    // Show forced modal when page loads
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            showForcedWelcomeModal();
        }, 500);
    });

    // Prevent closing by clicking backdrop on forced modal
    document.getElementById('forced-welcome-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            e.stopPropagation();
        }
    });

    // Prevent closing with escape key when in forced modal state OR guest on PetTalk page
    document.addEventListener('keydown', function(e) {
        const isForcedModalState = <?php echo (!isset($_SESSION['userID']) && !isset($_SESSION['is_guest']) && !isset($_SESSION['adminID'])) ? 'true' : 'false'; ?>;
        const isForcedModalVisible = !document.getElementById('forced-welcome-modal').classList.contains('hidden');
        const isAuthModalVisible = !document.getElementById('modal-backdrop').classList.contains('hidden');
        
        // Check if guest is on PetTalk page
        const isGuest = <?php echo (isset($_SESSION['is_guest'])) ? 'true' : 'false'; ?>;
        const isPetTalkPage = window.location.pathname.includes('pettalk.php');
        
        // Prevent escape for forced modal state
        if (e.key === 'Escape' && isForcedModalState && (isForcedModalVisible || isAuthModalVisible)) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        
        // ADDITIONAL: Prevent escape for guest on PetTalk page with auth modal
        if (e.key === 'Escape' && isGuest && isPetTalkPage && isAuthModalVisible) {
            e.preventDefault();
            e.stopPropagation();
        }
    });
</script>