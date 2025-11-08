<?php
session_start();
include 'config.php';

function generateOtp() {
    return str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
}

function sendOtpEmail($toEmail, $otp) {
    $subject = "Your NEW Verification Code for Bananarama";
    $message_body = "Your NEW One-Time Password (OTP) is: " . $otp . "\n\nPlease enter this code on the verification page. It is valid for 5 minutes.";
    $headers = "From: no-reply@yourdomain.com";

    $mail_success = @mail($toEmail, $subject, $message_body, $headers);

    if (!$mail_success) {
        error_log("OTP RESENT (Test Only): " . $otp . " to " . $toEmail);
    }
    return true;
}

if (!isset($_SESSION['otp_data']) || !isset($_SESSION['otp_data']['email'])) {
    header("Location: signup.php");
    exit;
}

$email = $_SESSION['otp_data']['email'];
$new_otp = generateOtp();

$_SESSION['otp_code'] = $new_otp;
$_SESSION['otp_expiry'] = time() + (5 * 60);

if (sendOtpEmail($email, $new_otp)) {
    $_SESSION['resend_success'] = "A new verification code has been sent to " . htmlspecialchars($email) . ".";
} else {
    $_SESSION['resend_error'] = "Error: Could not resend the verification email. Please check server logs.";
}

$conn->close();

header("Location: verify_otp.php");
exit;
?>