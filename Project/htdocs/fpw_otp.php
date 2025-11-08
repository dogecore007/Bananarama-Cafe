<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

require_once 'fpw_db_connect.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (isset($_POST['email'])) {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Error: Invalid email address format.";
            header("Location: forgot_password.php?message=" . urlencode($message));
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } catch (PDOException $e) {
            $message = "A system error occurred during user lookup. Please try again later.";
            header("Location: forgot_password.php?message=" . urlencode($message));
            exit;
        }

        if ($user) {
            
            $otp = random_int(100000, 999999); 
            $expires_at = date("Y-m-d H:i:s", time() + (5 * 60)); 

            try {
                $stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_email = ?");
                $stmt->execute([$email]);
                
                $stmt = $pdo->prepare("INSERT INTO password_resets (user_email, otp_code, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$email, $otp, $expires_at]);
            } catch (PDOException $e) {
            }

            $mail = new PHPMailer(true);
            $subject = "Your Password Reset OTP";
            $message_body = "Hello,\n\nYour One-Time Password (OTP) is: " . $otp . "\n\nThis code will expire in 5 minutes.\n\nRegards,\nYour Website Team";

            try {
                $mail->isSMTP(); 
                $mail->Host       = 'smtp.gmail.com'; 
                $mail->SMTPAuth   = true;
                $mail->Username   = 'sailab0310@gmail.com'; 
                $mail->Password   = 'bwwk ysow upbf vlyx'; 
				$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
				$mail->Port       = 465;

                $mail->setFrom('sailab0310@gmail.com', 'Password Reset'); 
                $mail->addAddress($email);

                $mail->isHTML(false); 
                $mail->Subject = $subject;
                $mail->Body    = $message_body;

                $mail->send();
            } catch (Exception $e) {
            }
        } 
        
        header("Location: fpw_verify_otp.php?email=" . urlencode($email));
        exit;
        
    } else {
        $message = "Error: Email field is missing from the form submission.";
        header("Location: forgot_password.php?message=" . urlencode($message));
        exit;
    }
} else {
    header("Location: forgot_password.php");
    exit;
}
?>