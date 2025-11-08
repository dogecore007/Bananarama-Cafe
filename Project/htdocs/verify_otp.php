<?php
session_start();
include 'config.php';

if (!isset($_SESSION['otp_data']) || !isset($_SESSION['otp_code']) || !isset($_SESSION['otp_expiry'])) {
    header("Location: signup.php");
    exit;
}

$error = '';
$success = '';

if (isset($_SESSION['resend_success'])) {
    $success = $_SESSION['resend_success'];
    unset($_SESSION['resend_success']);
}
if (isset($_SESSION['resend_error'])) {
    $error = $_SESSION['resend_error'];
    unset($_SESSION['resend_error']);
}

if (time() > $_SESSION['otp_expiry'] && $_SERVER["REQUEST_METHOD"] != 'POST') {
    $error = "The OTP has expired. Please try registering again.";
    unset($_SESSION['otp_data'], $_SESSION['otp_code'], $_SESSION['otp_expiry']);
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_otp = trim($_POST['otp_input']);
    $stored_otp = $_SESSION['otp_code'];
    $expiry_time = $_SESSION['otp_expiry'];
    $user_data = $_SESSION['otp_data'];

    if (time() > $expiry_time) {
        $error = "The OTP has expired. Please try registering again.";
        unset($_SESSION['otp_data'], $_SESSION['otp_code'], $_SESSION['otp_expiry']);
    }
    elseif ($user_otp !== $stored_otp) {
        $error = "Invalid OTP. Please try again.";
    }
    else {
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $user_data['username'], $user_data['email']);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $error = "Error: This account already exists. Please log in.";
            unset($_SESSION['otp_data'], $_SESSION['otp_code'], $_SESSION['otp_expiry']);
        } else {
            $default_role = 'user';

            $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt_insert->bind_param("ssss", $user_data['username'], $user_data['email'], $user_data['password_hash'], $default_role);

            if ($stmt_insert->execute()) {
                $success = "Account successfully created! You can now log in.";
                unset($_SESSION['otp_data'], $_SESSION['otp_code'], $_SESSION['otp_expiry']);

                header("refresh:3;url=login.php");
                $conn->close();
                exit;
            } else {
                $error = "Database error while creating account: " . htmlspecialchars($conn->error);
            }
            $stmt_insert->close();
        }
    }
}
if ($conn->ping()) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Your Email</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; color: #333; text-align: center; margin: 0; padding: 0; background-image: url('background.jpg'); background-size: cover; background-position: center center; background-attachment: fixed; background-repeat: no-repeat; }
        .container { max-width: 400px; margin: 50px auto; padding: 20px; background-color: rgba(255, 255, 255, 0.9); box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); border-radius: 8px; }
        h1 { color: #5d4037; }
        input[type="text"] { width: 100%; padding: 10px; margin: 8px 0; display: inline-block; border: 1px solid #ccc; box-sizing: border-box; border-radius: 4px; text-align: center; font-size: 1.2em;}
        button { background-color: #5d4037; color: white; padding: 14px 20px; margin: 8px 0; border: none; cursor: pointer; width: 100%; border-radius: 4px; }
        button:hover { opacity: 0.8; }
        .error { color: red; font-weight: bold; margin-bottom: 15px; }
        .success { color: green; font-weight: bold; margin-bottom: 15px; }
        .expiry-timer { font-weight: bold; color: #795548; display: inline-block;}
        .resend-disabled {
            color: #aaa;
            cursor: not-allowed;
            text-decoration: none;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <h1>Verification Successful!</h1>
            <p class="success"><?php echo $success; ?></p>
            <p>Redirecting to login page...</p>
        <?php else: ?>
            <h1>Verify Your Email</h1>
            <p>An OTP has been sent to **<?php echo htmlspecialchars($_SESSION['otp_data']['email'] ?? 'your email'); ?>**.</p>

            <?php if ($error): ?>
                <p class="error"><?php echo $error; ?></p>
                <?php if (!isset($_SESSION['otp_data'])): ?>
                    <p>Please <a href="signup.php">Sign Up</a> again to receive a new code.</p>
                <?php endif; ?>
            <?php else:
                $time_remaining = $_SESSION['otp_expiry'] - time();
                if ($time_remaining < 0) $time_remaining = 0;
            ?>
                <p>The code expires in **<span id="countdown" class="expiry-timer">05:00</span>**.</p>
                <form method="POST">
                    <label for="otp_input">One-Time Password:</label>
                    <input type="text" id="otp_input" name="otp_input" maxlength="6" required autofocus>
                    <button type="submit">Verify Account</button>
                </form>
                <p>Didn't receive the code?
                    <a href="resend_otp.php" id="resend-link">Resend Code</a>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (!$success && !$error && isset($_SESSION['otp_expiry'])): ?>
    <script>
        let timeRemaining = <?php echo $time_remaining; ?>;
        const countdownEl = document.getElementById('countdown');
        const resendLink = document.getElementById('resend-link');
        const form = document.querySelector('form');

        function formatTime(seconds) {
            const minutes = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }

        function updateCountdown() {
            if (timeRemaining <= 0) {
                clearInterval(timer);
                countdownEl.textContent = 'Expired';

                if (form) form.onsubmit = function() { return false; };
                if (resendLink) {
                    resendLink.href = '#';
                    resendLink.classList.add('resend-disabled');
                }

                return;
            }

            countdownEl.textContent = formatTime(timeRemaining);
            timeRemaining--;
        }

        updateCountdown();

        const timer = setInterval(updateCountdown, 1000);
    </script>
    <?php endif; ?>
</body>
</html>