<?php

$email = '';
$message = '';

if (isset($_GET['email'])) {
    $email = htmlspecialchars($_GET['email']);
}

if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify OTP</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: #5d4037; --highlight-color: #FFEB3B; }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-size: cover; background-position: center center; background-attachment: fixed; }
        .container { max-width: 400px; margin: 100px auto; padding: 30px; background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 0 20px rgba(0, 0, 0, 0.3); border-radius: 12px; border: 3px solid var(--primary-color); }
        h2 { font-family: 'IM Fell English SC', serif; color: var(--primary-color); font-size: 2.5em; margin-bottom: 20px; }
        input[type="text"] { width: 90%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; text-align: center; font-size: 1.2em; }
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
        <h2>Verify OTP</h2>
        <p>Please enter the 6-digit code sent to **<?php echo $email; ?>**.</p>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="fpw_verify_otp_handler.php" method="POST">
            <input type="hidden" name="email" value="<?php echo $email; ?>">
            
            <label for="otp">One-Time Password:</label><br>
            <input type="text" id="otp" name="otp" placeholder="Enter 6-digit code" maxlength="6" required><br><br>
            <button type="submit">Verify Code</button>
        </form>

        <a href="forgot_password.php" class="back-link">Resend Code / Go Back</a>
    </div>
</body>
</html>