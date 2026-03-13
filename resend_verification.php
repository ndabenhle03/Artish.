<?php
session_start();
include 'db.php';

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Accept email from GET (link click) or POST (form submit)
$email = '';
if (!empty($_GET['email']))  $email = trim($_GET['email']);
if (!empty($_POST['email'])) $email = trim($_POST['email']);
$email = $conn->real_escape_string(strtolower($email));

if ($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($email)) {

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Please enter a valid email address.";
        header("Location: login.php");
        exit();
    }

    $check = $conn->query("SELECT id, username, is_verified FROM users WHERE email = '$email'");

    if ($check->num_rows == 0) {
        // Don't reveal whether email exists — generic message
        $_SESSION['success'] = "If that email is registered and unverified, a new link has been sent.";
        header("Location: login.php");
        exit();
    }

    $user = $check->fetch_assoc();

    if ($user['is_verified'] == 1) {
        $_SESSION['success'] = "This account is already verified. Please login.";
        header("Location: login.php");
        exit();
    }

    // Generate fresh token (24 hours)
    $new_token  = bin2hex(random_bytes(32));
    $new_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

    $conn->query("UPDATE users SET verify_token = '$new_token', verify_expiry = '$new_expiry' WHERE id = " . $user['id']);

    // Send email
    $verify_link = "http://" . $_SERVER['HTTP_HOST'] . "/Artish/verify.php?token=" . $new_token;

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
        $mail->Subject = 'Verify Your Artish Account — New Link';
        $mail->Body    = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #0a0a0a; }
                .container { max-width: 600px; margin: 0 auto; padding: 30px 20px; }
                .header { text-align: center; padding: 30px 0 20px; }
                .logo { font-size: 2rem; font-weight: 700; color: #004e92; letter-spacing: 4px; }
                .content { background: #111; border: 1px solid rgba(255,255,255,0.08); padding: 40px 35px; border-radius: 12px; }
                .content h2 { color: #fff; margin: 0 0 12px; }
                .content p { color: #aaa; font-size: 0.95rem; line-height: 1.7; margin: 0 0 16px; }
                .button-wrap { text-align: center; margin: 30px 0; }
                .button { display: inline-block; padding: 14px 40px; background: #004e92; color: #fff !important; text-decoration: none; border-radius: 8px; font-weight: 600; }
                .footer { text-align: center; padding: 24px 0 0; color: #444; font-size: 0.75rem; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'><div class='logo'>ARTISH.</div></div>
                <div class='content'>
                    <h2>New Verification Link</h2>
                    <p>Hello " . htmlspecialchars($user['username']) . ",</p>
                    <p>Here is your new email verification link. Click the button below to activate your Artish account:</p>
                    <div class='button-wrap'>
                        <a href='" . $verify_link . "' class='button'>VERIFY MY EMAIL</a>
                    </div>
                    <p>This link expires in <strong style='color:#fff;'>24 hours</strong>.</p>
                    <p style='font-size:0.8rem;color:#555;'>If you didn't request this, ignore this email.</p>
                </div>
                <div class='footer'>&copy; 2024 Artish. All Rights Reserved.</div>
            </div>
        </body>
        </html>";
        $mail->AltBody = "Hello " . $user['username'] . ",\n\nVerify your Artish account:\n" . $verify_link . "\n\nExpires in 24 hours.\n\n— ARTISH.";

        $mail->send();
        $_SESSION['success'] = "A new verification link has been sent to " . htmlspecialchars($email) . ". Please check your inbox and spam folder.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to send email. Please try again in a moment.";
    }

    header("Location: login.php");
    exit();
}

// If accessed directly via GET without email, show a simple form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="auth-page">

<header class="auth-header">
    <a href="index.php" class="logo">ARTISH.</a>
    <a href="login.php" class="nav-arrow-btn">
        <i class="fas fa-arrow-left"></i> Back to Login
    </a>
</header>

<div class="auth-container">
    <div class="auth-box">
        <div style="text-align:center; margin-bottom: 2rem;">
            <i class="fas fa-envelope-open-text" style="font-size:2.5rem; color: var(--accent-blue); margin-bottom: 1rem; display:block;"></i>
            <h2 style="font-family: var(--font-title); margin-bottom: 0.5rem;">Resend Verification</h2>
            <p style="font-size: 0.85rem; color: #888;">Enter your Gmail address and we'll send you a fresh verification link.</p>
        </div>

        <?php
        if (isset($_SESSION['error'])) {
            echo '<div class="alert error"><i class="fas fa-exclamation-circle"></i> ' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']);
        }
        ?>

        <form action="resend_verification.php" method="POST" class="auth-form active" style="display:block;">
            <div class="form-group">
                <label>Gmail Address</label>
                <input type="email" name="email" placeholder="yourname@gmail.com" required>
            </div>
            <button type="submit" class="auth-submit">Send New Verification Link</button>
            <div style="text-align:center; margin-top: 1.5rem;">
                <a href="login.php" class="forgot-text">Back to Login</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>