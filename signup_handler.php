<?php
session_start();
include 'db_connect.php';
include 'mail_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        echo json_encode(['status' => 'error', 'message' => 'Passwords do not match!']);
        exit();
    }

    $stmt_check = $conn->prepare("SELECT userID FROM users WHERE username = ? OR email = ?");
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username or email already taken.']);
    } else {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        
        // The expiration is now calculated by the database using NOW() + 10 minutes
        // This relies on the database server's clock for better consistency.
        $stmt_otp = $conn->prepare("INSERT INTO email_verifications (email, otp_code, expires_at, is_used) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0)");
        $stmt_otp->bind_param("ss", $email, $otp);
        
        if ($stmt_otp->execute()) {
            if (sendOTPEmail($email, $otp)) {
                $_SESSION['pending_user'] = [
                    'username' => $username,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT)
                ];
                
                echo json_encode(['status' => 'otp_sent', 'message' => 'OTP sent to your email!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to send OTP email.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: Could not save OTP.']);
        }
    }
    
    $stmt_check->close();
    $conn->close();
}
?>
