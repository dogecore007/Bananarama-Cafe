<?php
session_start();
require_once 'fpw_db_connect.php';

if (!isset($_SESSION['verified_email'])) {
    header("Location: forgot_password.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_SESSION['verified_email'];
    $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $confirm_password = filter_input(INPUT_POST, 'confirm_password', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if (empty($password) || empty($confirm_password) || $password !== $confirm_password || strlen($password) < 6) {
        $message = "Error: Passwords must match and be at least 6 characters long.";
        header("Location: fpw_reset_new_password.php?message=" . urlencode($message));
        exit;
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("UPDATE users SET user_password = ? WHERE email = ?");
        $stmt->execute([$hashed_password, $email]);

        unset($_SESSION['verified_email']);

        $success_message = "Success! Your password has been updated. You can now log in.";
        header("Location: index.php?message=" . urlencode($success_message));
        exit;

    } catch (PDOException $e) {
        $message = "Error: Failed to update password due to a system error.";
        header("Location: fpw_reset_new_password.php?message=" . urlencode($message));
        exit;
    }
} else {
    header("Location: fpw_reset_new_password.php");
    exit;
}
?>