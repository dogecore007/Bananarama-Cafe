<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5d4037;
            --highlight-color: #FFEB3B;
        }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-image: url('background.jpg'); background-size: cover; background-position: center center; background-attachment: fixed; }
        .container { max-width: 400px; margin: 100px auto; padding: 30px; background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 0 20px rgba(0, 0, 0, 0.3); border-radius: 12px; border: 3px solid var(--primary-color); }
        h2 { font-family: 'IM Fell English SC', serif; color: var(--primary-color); font-size: 2.5em; margin-bottom: 20px; }
        input[type="email"] { width: 90%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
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
        <h2>Password Reset</h2>
        <p>Enter your email to receive a One-Time Password (OTP).</p>
        
        <?php if (isset($_GET['message'])): ?>
            <div class="message <?php echo strpos($_GET['message'], 'successfully') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <form action="fpw_otp.php" method="POST">
            <input type="email" name="email" placeholder="Your Email Address" required>
            <button type="submit">Send OTP</button>
        </form>

        <a href="index.php" class="back-link">Back to Menu</a>
    </div>
</body>
</html>