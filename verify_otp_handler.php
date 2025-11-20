<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

// --- CRITICAL SESSION DATA CHECK ---
if (!isset($_SESSION['pending_user']) || 
    !isset($_SESSION['pending_user']['username']) || 
    !isset($_SESSION['pending_user']['email']) || 
    !isset($_SESSION['pending_user']['password'])) {
    
    // Log the missing keys for internal debugging
    error_log("Session data incomplete or missing during OTP verification.");
    
    echo json_encode(['status' => 'error', 'message' => 'Account session data lost. Please try signing up again.']);
    exit();
}
// --- END CRITICAL SESSION DATA CHECK ---


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = $_POST['otp'];
    $pending_user = $_SESSION['pending_user'];

    // 1. Verify OTP: Check if code is correct, not expired, and not used
    $stmt = $conn->prepare("SELECT verificationID FROM email_verifications 
                           WHERE email = ? AND otp_code = ? AND expires_at > NOW() AND is_used = 0");
    
    if ($stmt === false) {
         error_log("Prepare failed for SELECT: " . $conn->error);
         echo json_encode(['status' => 'error', 'message' => 'Internal server error (P1).']);
         exit();
    }
    
    $stmt->bind_param("ss", $pending_user['email'], $entered_otp);
    
    if (!$stmt->execute()) {
        error_log("Execution failed for SELECT: " . $stmt->error);
        echo json_encode(['status' => 'error', 'message' => 'Internal server error (E1).']);
        exit();
    }
    
    $result = $stmt->get_result();
    $stmt->close();
    
    if ($result->num_rows > 0) {
        $verification = $result->fetch_assoc();
        
        // Start Transaction for Atomicity: All database operations must succeed
        $conn->begin_transaction();

        try {
            // 2. Mark OTP as used
            $stmt_update = $conn->prepare("UPDATE email_verifications SET is_used = 1 WHERE verificationID = ?");
            
            if ($stmt_update === false) {
                 throw new Exception("Prepare failed for UPDATE: " . $conn->error);
            }
            
            $stmt_update->bind_param("i", $verification['verificationID']);
            
            if (!$stmt_update->execute()) {
                throw new Exception("Database error: Could not mark OTP as used. MySQL Error: " . $stmt_update->error);
            }
            $stmt_update->close();
            
            // 3. Create User Account (sets is_verified = 1)
            $stmt_user = $conn->prepare("INSERT INTO users (username, email, password, is_verified, verified_at) VALUES (?, ?, ?, 1, NOW())");
            
            if ($stmt_user === false) {
                 throw new Exception("Prepare failed for INSERT user: " . $conn->error);
            }
            
            // Re-check the values just before binding
            $username = $pending_user['username'];
            $email = $pending_user['email'];
            $password_hash = $pending_user['password'];

            $stmt_user->bind_param("sss", $username, $email, $password_hash);
            
            if (!$stmt_user->execute()) {
                // This line now captures the 'Column 'email' cannot be null' error
                throw new Exception("Database error: Failed to create user record. MySQL Error: " . $stmt_user->error);
            }
            $new_user_id = $conn->insert_id;
            $stmt_user->close();

            // 4. Create MyAccount Record
            $stmt_account = $conn->prepare("INSERT INTO myaccount (userID, profileInfo) VALUES (?, ?)");
            
            if ($stmt_account === false) {
                 throw new Exception("Prepare failed for INSERT myaccount: " . $conn->error);
            }
            
            $default_profile_info = "Welcome to PetConnect! This is your profile page.";
            $stmt_account->bind_param("is", $new_user_id, $default_profile_info);
            
            if (!$stmt_account->execute()) {
                throw new Exception("Database error: Failed to create myaccount record. MySQL Error: " . $stmt_account->error);
            }
            $stmt_account->close();
            
            // 5. Commit Transaction and Clean Up Session
            $conn->commit();
            unset($_SESSION['pending_user']);
            
            echo json_encode(['status' => 'success', 'message' => 'Account created successfully! Redirecting to login...']);

        } catch (Exception $e) {
            $conn->rollback();
            // Log error for server-side debugging
            error_log("Account creation transaction failed: " . $e->getMessage());
            
            // Show the detailed error to the user for debugging
            echo json_encode(['status' => 'error', 'message' => 'Account creation failed: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired OTP. Please check your code or try resending.']);
    }
} else {
     echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
$conn->close();
?>
