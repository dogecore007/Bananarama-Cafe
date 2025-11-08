<?php
session_start();
require_once 'fpw_db_connect.php'; 

if (!isset($_SESSION['verified_email'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_SESSION['verified_email'];
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $message = "Error: Passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $message = "Error: Password must be at least 8 characters long.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $stmt->execute([$hashed_password, $email]);

            unset($_SESSION['verified_email']);

            header("Location: index.php?message=" . urlencode("Your password has been reset successfully. Please log in."));
            exit;

        } catch (PDOException $e) {
            $message = "Error: Failed to update password due to a system error.";
        }
    }
}

if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set New Password</title>
    <link href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC&display=swap" rel="stylesheet">
    <style>
        :root { --primary-color: #5d4037; --highlight-color: #FFEB3B; }
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-size: cover; background-position: center center; background-attachment: fixed; }
        .container { max-width: 400px; margin: 100px auto; padding: 30px; background-color: rgba(255, 255, 255, 0.95); box-shadow: 0 0 20px rgba(0, 0, 0, 0.3); border-radius: 12px; border: 3px solid var(--primary-color); }
        h2 { font-family: 'IM Fell English SC', serif; color: var(--primary-color); font-size: 2.5em; margin-bottom: 20px; }
        input[type="password"] { width: 90%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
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
        <h2>Set New Password</h2>
        <p>You are setting a new password for **<?php echo htmlspecialchars($email); ?>**.</p>
        
        <?php if (!empty($message)): ?>
            <div class="message error">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="password">New Password:</label><br>
            <input type="password" id="password" name="password" required minlength="8"><br>
            
            <label for="confirm_password">Confirm New Password:</label><br>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="8"><br><br>
            
            <button type="submit">Reset Password</button>
        </form>

    </div>
</body>
</html>