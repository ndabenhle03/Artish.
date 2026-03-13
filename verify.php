<?php
session_start();
include 'db.php';

$token = isset($_GET['token']) ? $conn->real_escape_string(trim($_GET['token'])) : '';

if (empty($token)) {
    $_SESSION['error'] = "Invalid verification link.";
    header("Location: login.php");
    exit();
}

// Find user with this token that hasn't expired
$now       = date('Y-m-d H:i:s');
$check_sql = "SELECT id, username, email FROM users 
              WHERE verify_token = '$token' 
              AND verify_expiry > '$now' 
              AND is_verified = 0";
$result    = $conn->query($check_sql);

if ($result->num_rows == 0) {
    // Token invalid or expired — check if already verified
    $already = $conn->query("SELECT id FROM users WHERE verify_token = '$token' AND is_verified = 1");
    if ($already && $already->num_rows > 0) {
        $_SESSION['success'] = "Your email is already verified. Please login.";
    } else {
        $_SESSION['error'] = "This verification link is invalid or has expired (links expire after 24 hours). 
            Please <a href='login.php#signup' style='color:#004e92;text-decoration:underline;'>sign up again</a> 
            or <a href='resend_verification.php' style='color:#004e92;text-decoration:underline;'>request a new link</a>.";
    }
    header("Location: login.php");
    exit();
}

$user = $result->fetch_assoc();

// Mark account as verified and clear the token
$update = "UPDATE users 
           SET is_verified = 1, verify_token = NULL, verify_expiry = NULL 
           WHERE id = " . $user['id'];

if ($conn->query($update)) {
    $_SESSION['success'] = "✅ Email verified successfully! Welcome to Artish, " . htmlspecialchars($user['username']) . ". You can now login.";
} else {
    $_SESSION['error'] = "Verification failed due to a database error. Please try again.";
}

header("Location: login.php");
exit();
?>