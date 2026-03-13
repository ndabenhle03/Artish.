<?php
session_start();
include 'db.php';

// Load Composer's autoloader
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Send a branded verification email to the user using PHPMailer
 */
function sendVerificationEmail($email, $username, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreplyartish@gmail.com';
        $mail->Password   = 'nrgvypczzahrbyfr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('noreplyartish@gmail.com', 'Artish');
        $mail->addAddress($email, $username);

        $verify_link = "http://" . $_SERVER['HTTP_HOST'] . "/Artish/verify.php?token=" . $token;

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Artish Account';
        $mail->Body    = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #0a0a0a; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; padding: 30px 20px; }
                .header { text-align: center; padding: 30px 0 20px; }
                .logo { font-size: 2rem; font-weight: 700; color: #004e92; letter-spacing: 4px; }
                .badge { display: inline-block; background: rgba(0,78,146,0.15); color: #004e92; font-size: 0.7rem; letter-spacing: 3px; padding: 4px 12px; border-radius: 20px; margin-top: 8px; }
                .content { background: #111; border: 1px solid rgba(255,255,255,0.08); padding: 40px 35px; border-radius: 12px; }
                .content h2 { color: #fff; font-size: 1.4rem; margin: 0 0 12px; }
                .content p { color: #aaa; font-size: 0.95rem; line-height: 1.7; margin: 0 0 16px; }
                .button-wrap { text-align: center; margin: 30px 0; }
                .button { display: inline-block; padding: 14px 40px; background: #004e92; color: #fff !important; text-decoration: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600; letter-spacing: 1px; }
                .link-fallback { font-size: 0.75rem; color: #555; word-break: break-all; margin-top: 20px; }
                .footer { text-align: center; padding: 24px 0 0; color: #444; font-size: 0.75rem; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <div class='logo'>ARTISH.</div>
                    <div class='badge'>NOT THE NORMAL ART</div>
                </div>
                <div class='content'>
                    <h2>Welcome, " . htmlspecialchars($username) . ".</h2>
                    <p>You're one step away from joining the Artish inner circle. Click the button below to verify your email address and activate your account.</p>
                    <div class='button-wrap'>
                        <a href='" . $verify_link . "' class='button'>VERIFY MY EMAIL</a>
                    </div>
                    <p>This link expires in <strong style='color:#fff;'>24 hours</strong>. If you did not create an Artish account, you can safely ignore this email.</p>
                    <p class='link-fallback'>If the button does not work, copy and paste this link into your browser:<br>" . $verify_link . "</p>
                </div>
                <div class='footer'>
                    &copy; 2024 Artish. All Rights Reserved. Not The Normal Art.
                </div>
            </div>
        </body>
        </html>";

        $mail->AltBody = "Hello " . $username . ",\n\nVerify your Artish account by visiting:\n" . $verify_link . "\n\nThis link expires in 24 hours.\n\nIf you didn't create an account, ignore this email.\n\n— ARTISH.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Verification email error: " . $e->getMessage());
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    // ═══════════════════════════════════════════════════════
    // LOGIN
    // ═══════════════════════════════════════════════════════
    if ($action == 'login') {
        $email    = $conn->real_escape_string(trim($_POST['email']));
        $password = $_POST['password'];

        // Admin shortcut — bypasses verification requirement
        if ($email == 'notthenormalone26@gmail.com') {
            $check_admin = "SELECT * FROM users WHERE email = 'notthenormalone26@gmail.com'";
            $admin_result = $conn->query($check_admin);

            if ($admin_result->num_rows == 0) {
                $create_admin = "INSERT INTO users (username, email, password, is_admin, is_verified)
                                 VALUES ('Admin', 'notthenormalone26@gmail.com', 'admin123', 1, 1)";
                $conn->query($create_admin);
            }

            $sql    = "SELECT * FROM users WHERE email = 'notthenormalone26@gmail.com' AND password = '$password'";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['is_admin'] = 1;
                header("Location: admin.php");
                exit();
            } else {
                $_SESSION['error'] = "Invalid admin credentials";
                header("Location: login.php");
                exit();
            }
        }

        // Regular user — check email exists
        $check_email  = "SELECT * FROM users WHERE email = '$email'";
        $email_result = $conn->query($check_email);

        if ($email_result->num_rows == 0) {
            $_SESSION['error'] = "This email is not registered. Please sign up first.";
            header("Location: login.php");
            exit();
        }

        $user = $email_result->fetch_assoc();

        // Check if account is verified
        if (empty($user['is_verified']) || $user['is_verified'] == 0) {
            $_SESSION['warning'] = "⚠ Your email address has not been verified yet. 
                Please check your inbox for the verification link we sent when you signed up.
                <br><br><a href='resend_verification.php?email=" . urlencode($email) . "' 
                style='color:#004e92;text-decoration:underline;'>Click here to resend the verification email</a>";
            header("Location: login.php");
            exit();
        }

        // Check password
        if ($password == $user['password']) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['is_admin'] = 0;
            header("Location: dashboard.php");
            exit();
        } else {
            $_SESSION['error'] = "Invalid password. Please try again.";
            header("Location: login.php");
            exit();
        }
    }

    // ═══════════════════════════════════════════════════════
    // SIGNUP
    // ═══════════════════════════════════════════════════════
    elseif ($action == 'signup') {
        $username         = $conn->real_escape_string(trim($_POST['username']));
        $email            = $conn->real_escape_string(strtolower(trim($_POST['email'])));
        $password         = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Password match
        if ($password !== $confirm_password) {
            $_SESSION['error'] = "Passwords do not match";
            header("Location: login.php#signup");
            exit();
        }

        // Password strength
        if (strlen($password) < 8 || !preg_match('/[a-zA-Z]/', $password) || !preg_match('/\d/', $password)) {
            $_SESSION['error'] = "Password must be at least 8 characters and contain at least one letter and one number.";
            header("Location: login.php#signup");
            exit();
        }

        // Block admin email from re-registering
        if ($email == 'notthenormalone26@gmail.com') {
            $_SESSION['error'] = "This email is reserved for administrator access only.";
            header("Location: login.php#signup");
            exit();
        }

        // Valid email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Please enter a valid email address.";
            header("Location: login.php#signup");
            exit();
        }

        // Gmail only
        if (!preg_match('/@gmail\.com$/', $email)) {
            $_SESSION['error'] = "Only Gmail addresses are allowed to register.";
            header("Location: login.php#signup");
            exit();
        }

        // Check if already registered
        $check_sql    = "SELECT id, is_verified FROM users WHERE email = '$email'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows > 0) {
            $existing = $check_result->fetch_assoc();
            if ($existing['is_verified'] == 1) {
                $_SESSION['error'] = "This email is already registered. Please login.";
                header("Location: login.php");
            } else {
                // Registered but never verified — resend
                $_SESSION['warning'] = "This email is already registered but not yet verified. 
                    <a href='resend_verification.php?email=" . urlencode($email) . "' 
                    style='color:#004e92;text-decoration:underline;'>Click here to resend your verification email.</a>";
                header("Location: login.php");
            }
            exit();
        }

        // Generate verification token (expires in 24 hours)
        $verify_token  = bin2hex(random_bytes(32));
        $verify_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

        // Insert user as unverified
        $sql = "INSERT INTO users (username, email, password, is_admin, is_verified, verify_token, verify_expiry)
                VALUES ('$username', '$email', '$password', 0, 0, '$verify_token', '$verify_expiry')";

        if ($conn->query($sql)) {
            // Send verification email
            if (sendVerificationEmail($email, $username, $verify_token)) {
                $_SESSION['success'] = "Account created! We've sent a verification link to -" . htmlspecialchars($email) . " Please check your inbox and click the link to activate your account.";
            } else {
                // Account created but email failed — let them resend
                $_SESSION['warning'] = "Account created but we couldn't send the verification email. 
                    <a href='resend_verification.php?email=" . urlencode($email) . "' 
                    style='color:#004e92;text-decoration:underline;'>Click here to resend it.</a>";
            }
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['error'] = "Registration failed. Please try again.";
            header("Location: login.php#signup");
            exit();
        }
    }

    // ═══════════════════════════════════════════════════════
    // FORGOT PASSWORD
    // ═══════════════════════════════════════════════════════
    elseif ($action == 'forgot_password') {
        $email = $conn->real_escape_string(trim($_POST['email']));

        if ($email == 'notthenormalone26@gmail.com') {
            $_SESSION['error'] = "Password reset is not available for the administrator account.";
            header("Location: login.php");
            exit();
        }

        $check_sql    = "SELECT id, username, is_verified FROM users WHERE email = '$email'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows == 0) {
            $_SESSION['error'] = "No account found with that email address. Please sign up first.";
            header("Location: login.php");
            exit();
        }

        $user = $check_result->fetch_assoc();

        // Block unverified accounts from resetting password
        if (empty($user['is_verified']) || $user['is_verified'] == 0) {
            $_SESSION['warning'] = "Your email is not yet verified. Please verify your account before resetting your password. 
                <a href='resend_verification.php?email=" . urlencode($email) . "' 
                style='color:#004e92;text-decoration:underline;'>Resend verification email.</a>";
            header("Location: login.php");
            exit();
        }

        $token  = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $update_sql = "UPDATE users SET reset_token = '$token', reset_expiry = '$expiry' WHERE email = '$email'";

        if ($conn->query($update_sql)) {
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/Artish/reset_password.php?token=" . $token;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'noreplyartish@gmail.com';
                $mail->Password   = 'nrgvypczzahrbyfr';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('noreplyartish@gmail.com', 'Artish');
                $mail->addAddress($email, $user['username']);

                $mail->isHTML(true);
                $mail->Subject = 'Reset Your Artish Password';
                $mail->Body    = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; background: #0a0a0a; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { text-align: center; padding: 20px 0; }
                        .logo { font-size: 2rem; font-weight: 700; color: #004e92; letter-spacing: 4px; }
                        .content { background: #111; border: 1px solid rgba(255,255,255,0.08); padding: 30px; border-radius: 12px; }
                        .content h2 { color: #fff; }
                        .content p { color: #aaa; line-height: 1.7; }
                        .button { display: inline-block; padding: 14px 40px; background: #004e92; color: #fff !important; text-decoration: none; border-radius: 8px; font-weight: 600; }
                        .button-wrap { text-align: center; margin: 30px 0; }
                        .footer { text-align: center; padding: 20px; color: #444; font-size: 0.75rem; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'><div class='logo'>ARTISH.</div></div>
                        <div class='content'>
                            <h2>Password Reset Request</h2>
                            <p>Hello " . htmlspecialchars($user['username']) . ",</p>
                            <p>Click the button below to reset your Artish password:</p>
                            <div class='button-wrap'>
                                <a href='$reset_link' class='button'>RESET PASSWORD</a>
                            </div>
                            <p>This link expires in <strong style='color:#fff;'>1 hour</strong>.</p>
                            <p>If you didn't request this, ignore this email — your password won't change.</p>
                        </div>
                        <div class='footer'>&copy; 2024 Artish. All Rights Reserved.</div>
                    </div>
                </body>
                </html>";
                $mail->AltBody = "Hello " . $user['username'] . ",\n\nReset your Artish password:\n" . $reset_link . "\n\nExpires in 1 hour. If you didn't request this, ignore this email.\n\n— ARTISH.";

                $mail->send();
                $_SESSION['success'] = "Password reset link sent to your email.";
            } catch (Exception $e) {
                $_SESSION['error'] = "Failed to send reset email. Please try again.";
            }
        } else {
            $_SESSION['error'] = "Failed to process request. Please try again.";
        }

        header("Location: login.php");
        exit();
    }

    // ═══════════════════════════════════════════════════════
    // RESET PASSWORD
    // ═══════════════════════════════════════════════════════
    elseif ($action == 'reset_password') {
        $token            = $conn->real_escape_string($_POST['token']);
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $_SESSION['error'] = "Passwords do not match";
            header("Location: reset_password.php?token=" . urlencode($token));
            exit();
        }

        if (strlen($new_password) < 8 || !preg_match('/[a-zA-Z]/', $new_password) || !preg_match('/\d/', $new_password)) {
            $_SESSION['error'] = "Password must be at least 8 characters and contain at least one letter and one number.";
            header("Location: reset_password.php?token=" . urlencode($token));
            exit();
        }

        $now       = date('Y-m-d H:i:s');
        $check_sql = "SELECT id FROM users WHERE reset_token = '$token' AND reset_expiry > '$now'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows == 0) {
            $_SESSION['error'] = "Invalid or expired reset link. Please request a new one.";
            header("Location: login.php");
            exit();
        }

        $user       = $check_result->fetch_assoc();
        $update_sql = "UPDATE users SET password = '$new_password', reset_token = NULL, reset_expiry = NULL WHERE id = " . $user['id'];

        if ($conn->query($update_sql)) {
            $_SESSION['success'] = "Password reset successfully. Please login with your new password.";
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['error'] = "Failed to reset password. Please try again.";
            header("Location: login.php");
            exit();
        }
    }
}
?>