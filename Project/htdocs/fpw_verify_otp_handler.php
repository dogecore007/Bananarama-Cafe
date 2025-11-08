<?php

session_start();
require_once 'fpw_db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $otp = filter_input(INPUT_POST, 'otp', FILTER_SANITIZE_NUMBER_INT);

    if (empty($email) || empty($otp) || strlen($otp) != 6) {
        $message = "Error: Invalid input. Please enter a valid 6-digit code.";
        header("Location: fpw_verify_otp.php?email=" . urlencode($email) . "&message=" . urlencode($message));
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT user_email FROM password_resets WHERE user_email = ? AND otp_code = ? AND expires_at > NOW()");
        $stmt->execute([$email, $otp]);
        $match = $stmt->fetch();

        if ($match) {
            
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_email = ? AND otp_code = ?");
            $stmt->execute([$email, $otp]);

            $_SESSION['verified_email'] = $email;
            
            header("Location: fpw_reset_new_password.php"); 
            exit;

        } else {
            $message = "Error: The code is incorrect or has expired. Please request a new one.";
            header("Location: fpw_verify_otp.php?email=" . urlencode($email) . "&message=" . urlencode($message));
            exit;
        }

    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage()); 
    }
} else {
    header("Location: forgot_password.php");
    exit;
}
?>