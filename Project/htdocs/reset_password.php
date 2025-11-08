<?php
session_start();
include 'config.php';

if (!isset($_GET['email']) && !isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email_to_reset = isset($_GET['email']) ? $_GET['email'] : $_SESSION['reset_email'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = $_POST['otp'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $reset_email = $_POST['reset_email'];

    if ($new_password !== $confirm_password) {
        $message = "New password and confirmation do not match.";
    } else if (strlen($new_password) < 6) {
        $message = "Password must be at least 6 characters long.";
    } else {
        
        $stmt_user = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt_user->bind_param("s", $reset_email);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        $user_row = $result_user->fetch_assoc();
        $user_id = $user_row['user_id'];

        
        $stmt_otp = $conn->prepare("SELECT otp, expires_at FROM otp_requests WHERE user_id = ? ORDER BY expires_at DESC LIMIT 1");
        $stmt_otp->bind_param("i", $user_id);
        $stmt_otp->execute();
        $result_otp = $stmt_otp->get_result();
        
        if ($result_otp->num_rows > 0) {
            $otp_row = $result_otp->fetch_assoc();
            $stored_otp = $otp_row['otp'];
            $expires_at = strtotime($otp_row['expires_at']);
            $current_time = time();

            if ($otp == $stored_otp && $current_time < $expires_at) {
                
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $stmt_update->bind_param("si", $hashed_password, $user_id);
                $stmt_update->execute();
                
                
                $stmt_delete = $conn->prepare("DELETE FROM otp_requests WHERE user_id = ?");
                $stmt_delete->bind_param("i", $user_id);
                $stmt_delete->execute();

                unset($_SESSION['reset_email']); 
                header("Location: login.php?message=" . urlencode("Password successfully reset. You can now log in."));
                exit();
                
            } else {
                $message = "Invalid or expired OTP. Please try again.";
            }
        } else {
             $message = "No OTP request found. Please go back and request a new one.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5d4037;
            --highlight-color: #FFEB3B;
        }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-image: url('background.jpg'); background-size: cover; background-position: center center; background-attachment: fixed; }
        .container { max-width: 400px; margin: 100px auto; padding: 30px; background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 0 20px rgba(0, 0, 0, 0.3); border-radius: 12px; border: 3px solid var(--primary-color); }
        h2 { font-family: 'IM Fell English SC', serif; color: var(--primary-color); font-size: 2.5em; margin-bottom: 20px; }
        input[type="text"], input[type="password"] { width: 90%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { background-color: var(--primary-color); color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 1em; transition: background-color 0.3s; }
        button:hover { background-color: #4e342e; }
        .message { padding: 10px; margin: 15px 0; border-radius: 5px; font-weight: bold; }
        .error { background-color: #ffdddd; color: #d8000c; border: 1px solid #d8000c; }
        .success { background-color: #ddffdd; color: #4CAF50; border: 1px solid #4CAF50; }
        .back-link { display: block; margin-top: 20px; color: var(--primary-color); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Password</h2>
        <p>Email: **<?php echo htmlspecialchars($email_to_reset); ?>**</p>
        
        <?php if (!empty($message)): ?>
            <div class="message error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php elseif (isset($_GET['message'])): ?>
            <div class="message success">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <form action="reset_password.php" method="POST">
            <input type="hidden" name="reset_email" value="<?php echo htmlspecialchars($email_to_reset); ?>">
            <input type="text" name="otp" placeholder="Enter OTP from Email" required>
            <input type="password" name="new_password" placeholder="New Password (min 6 characters)" required>
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
            <button type="submit">Reset Password</button>
        </form>

        <a href="forgot_password.php" class="back-link">Request a New OTP</a>
    </div>
</body>
</html>