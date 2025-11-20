<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

function sendOTPEmail($recipientEmail, $otpCode) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'petconnect.official2025@gmail.com';
        $mail->Password   = 'vwllzzyeotsvsnlp';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        $mail->setFrom('petconnect.offcial2025@gmail.com', 'PetConnect');
        $mail->addAddress($recipientEmail);
        
        $mail->isHTML(true);
        $mail->Subject = 'PetConnect - Email Verification OTP';
        $mail->Body    = "
            <h2>PetConnect Email Verification</h2>
            <p>Thank you for registering with PetConnect!</p>
            <p>Your verification code is: <strong style='font-size: 24px; color: #4e89e8;'>$otpCode</strong></p>
            <p>This code will expire in 10 minutes.</p>
            <p>If you didn't request this, please ignore this email.</p>
            <br>
            <p>Best regards,<br>PetConnect Team</p>
        ";
        
        $mail->AltBody = "PetConnect Email Verification\nYour verification code is: $otpCode\nThis code will expire in 10 minutes.";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>