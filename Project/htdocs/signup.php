<?php
session_start();
include 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$username = '';
$email = '';
$street = '';
$barangay = '';
$city = 'Cainta';
$zip_code = '';
$message = '';

function generateOtp() {
    return str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
}

function sendOtpEmail($toEmail, $otp) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host      = 'smtp.gmail.com';
        $mail->SMTPAuth  = true;

        $mail->Username  = 'sailab0310@gmail.com';
        $mail->Password  = 'fixubhxsgwmzpsqp';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port      = 587;

        $mail->setFrom('no-reply@bananarama.com', 'Bananarama Cafe Verification');
        $mail->addAddress($toEmail);

        $mail->isHTML(false);
        $mail->Subject = "Your Verification Code for Bananarama Cafe";
        $mail->Body    = "Your One-Time Password (OTP) is: " . $otp . "\n\nPlease enter this code on the verification page. It is valid for 5 minutes.";

        $mail->send();
        error_log("OTP SENT SUCCESSFULLY to " . $toEmail);
        return true;

    } catch (Exception $e) {
        error_log("OTP Email failed to send. Mailer Error: {$mail->ErrorInfo}");
        error_log("OTP (Test Fallback) for " . $toEmail . ": " . $otp);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $street = trim($_POST['street']);
    $barangay = trim($_POST['barangay']);
    $city = 'Cainta';
    $zip_code = trim($_POST['zip_code']);

    if (empty($username) || empty($email) || empty($password) || empty($street) || empty($barangay) || empty($zip_code)) {
        $message = "Please fill in all required fields.";
    }
    else {
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $message = "Error: Username or Email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $otp = generateOtp();

            $_SESSION['otp_data'] = [
                'username' => $username,
                'email' => $email,
                'password_hash' => $hashed_password,
                'street' => $street,      
                'barangay' => $barangay,  
                'city' => $city,         
                'zip_code' => $zip_code,  
            ];
            $_SESSION['otp_code'] = $otp;
            $_SESSION['otp_expiry'] = time() + (5 * 60);

            if (sendOtpEmail($email, $otp)) {
                header('Location: verify_otp.php');
                exit;
            } else {
                $message = "Error: Could not send verification email. Please check your configuration and App Password.";
                unset($_SESSION['otp_data'], $_SESSION['otp_code'], $_SESSION['otp_expiry']);
            }
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-image: url('background.jpg'); background-size: cover; background-position: center center; background-attachment: fixed; background-repeat: no-repeat; }
        .container { max-width: 450px; margin: 50px auto; padding: 25px; background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 0 15px rgba(0, 0, 0, 0.2); border-radius: 10px; }
        h1 { color: #5d4037; margin-bottom: 20px; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 10px; margin: 8px 0; display: inline-block; border: 1px solid #ccc; box-sizing: border-box; border-radius: 4px; }
        button { background-color: #5d4037; color: white; padding: 14px 20px; margin: 8px 0; border: none; cursor: pointer; width: 100%; border-radius: 4px; font-weight: bold; transition: opacity 0.3s; }
        button:hover { opacity: 0.9; }
        .message { color: green; font-weight: bold; margin-bottom: 15px; }
        .error { color: red; font-weight: bold; margin-bottom: 15px; }
        label { display: block; text-align: left; margin-top: 10px; font-weight: bold; color: #5d4037; }
        .address-group { border-top: 2px solid #ccc; margin-top: 20px; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sign Up for Bananarama Café</h1>
        <?php if ($message): ?>
            <p class="<?= (strpos($message, 'Error') !== false || strpos($message, 'Please fill') !== false) ? 'error' : 'message' ?>"><?= $message ?></p>
        <?php endif; ?>

        <form method="POST" action="signup.php">
            <label for="username"><b>Username</b></label>
            <input type="text" placeholder="Enter Username" name="username" value="<?= htmlspecialchars($username) ?>" required>

            <label for="email"><b>Email</b></label>
            <input type="email" placeholder="Enter Email" name="email" value="<?= htmlspecialchars($email) ?>" required>

            <label for="password"><b>Password</b></label>
            <input type="password" placeholder="Enter Password" name="password" required>

            <div class="address-group">
                <h2>Delivery Address (Cainta, Rizal only)</h2>

                <label for="street"><b>Street Address (House/Unit/Bldg No.)</b></label>
                <input type="text" placeholder="House/Bldg No. and Street Name" name="street" value="<?= htmlspecialchars($street) ?>" required>
                
                <label for="city"><b>City/Town</b></label>
                <input type="text" value="Cainta, Rizal" disabled style="background-color: #f0f0f0;">
                <input type="hidden" name="city" value="Cainta">

                <label for="barangay"><b>Barangay</b></label>
                <input type="text" placeholder="Enter Barangay (Required)" name="barangay" value="<?= htmlspecialchars($barangay) ?>" required>


                <label for="zip_code"><b>Zip Code</b></label>
                <input type="text" placeholder="Enter Zip Code" name="zip_code" value="<?= htmlspecialchars($zip_code) ?>" required>
            </div>

            <button type="submit">Sign Up</button>
        </form>
        <p>Already have an account? <a href="login.php">Log in here</a>.</p>
    </div>
</body>
</html>
