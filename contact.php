<?php
session_start();
include_once 'shared-header.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name && $email && $message && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $mail = new PHPMailer(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'noreplyartish@gmail.com';
            $mail->Password   = 'nrgvypczzahrbyfr';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->SMTPDebug  = 0;

            // Recipients — send to admin
            $mail->setFrom('noreplyartish@gmail.com', 'Artish.');
            $mail->addAddress('noreplyartish@gmail.com', 'Artish.');
            $mail->addReplyTo($email, $name); // Reply directly to the customer

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'New Contact Message: ' . ($subject ?: 'No Subject');
            $mail->Body = '
<!DOCTYPE html>
<html>
<head>
<style>
  body { margin:0; padding:0; background:#0a0a0a; font-family: Arial, sans-serif; }
  .wrapper { max-width:600px; margin:0 auto; background:#111; border:1px solid rgba(0,78,146,0.3); }
  .header { background:#0a0a0a; padding:36px 40px; border-bottom:2px solid #004e92; text-align:center; }
  .header h1 { color:#ffffff; font-size:2rem; letter-spacing:6px; margin:0; }
  .header p { color:#004e92; font-size:0.7rem; letter-spacing:4px; text-transform:uppercase; margin:8px 0 0; }
  .body { padding:36px 40px; }
  .label { font-size:0.65rem; letter-spacing:3px; text-transform:uppercase; color:#004e92; margin-bottom:4px; }
  .value { font-size:0.92rem; color:#ffffff; margin-bottom:22px; line-height:1.6; }
  .message-box { background:#0a0a0a; border-left:3px solid #004e92; padding:18px 20px; border-radius:4px; color:#cccccc; font-size:0.88rem; line-height:1.8; white-space:pre-wrap; }
  .footer { background:#0a0a0a; padding:22px 40px; text-align:center; border-top:1px solid rgba(255,255,255,0.06); }
  .footer p { color:#555; font-size:0.72rem; letter-spacing:1px; margin:0; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <h1>ARTISH.</h1>
    <p>New Contact Message</p>
  </div>
  <div class="body">
    <div class="label">From</div>
    <div class="value">' . htmlspecialchars($name) . ' &lt;' . htmlspecialchars($email) . '&gt;</div>

    <div class="label">Subject</div>
    <div class="value">' . htmlspecialchars($subject ?: 'No subject provided') . '</div>

    <div class="label">Message</div>
    <div class="message-box">' . htmlspecialchars($message) . '</div>

    <p style="margin-top:28px;font-size:0.8rem;color:#666;">
      You can reply directly to this email to respond to ' . htmlspecialchars($name) . '.
    </p>
  </div>
  <div class="footer">
    <p>&copy; ' . date('Y') . ' Artish. &mdash; Not The Normal Art.</p>
  </div>
</div>
</body>
</html>';

            $mail->AltBody = "New contact message from $name ($email)\n\nSubject: $subject\n\nMessage:\n$message";

            $mail->send();
            $sent = true;

        } catch (Exception $e) {
            $error = 'Message could not be sent. Please try again or email us directly.';
        }
    } else {
        $error = 'Please fill in all fields with a valid email address.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles('HELLO'); ?>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<div style="border-bottom:1px solid rgba(255,255,255,0.06);">
    <div class="page-hero">
        <div class="hero-tag">Get in Touch</div>
        <h1>Contact <span>Us</span></h1>
    </div>
</div>

<div class="content-wrapper">
    <div class="contact-layout">
        <div class="contact-info">
            <h2>We'd love to hear from you.</h2>
            <div class="ci-item"><div class="ci-icon"><i class="fas fa-envelope"></i></div><div><div class="ci-label">Email</div><div class="ci-value"><a href="mailto:notthenormalone26@gmail.com">notthenormalone26@gmail.com</a></div></div></div>
            <div class="ci-item"><div class="ci-icon"><i class="fas fa-map-marker-alt"></i></div><div><div class="ci-label">Address</div><div class="ci-value">Johannesburg, South Africa</div></div></div>
            <div class="ci-item"><div class="ci-icon"><i class="fas fa-clock"></i></div><div><div class="ci-label">Response Time</div><div class="ci-value">Within 24–48 business hours</div></div></div>
            <div class="social-links">
                <a href="https://www.instagram.com/artish.10" target="_blank" class="social-link"><i class="fab fa-instagram"></i></a>
                <a href="https://www.pinterest.com/" target="_blank" class="social-link"><i class="fab fa-pinterest"></i></a>
            </div>
        </div>
        <div class="contact-form">
            <?php if ($sent): ?>
            <div class="success-box">
                <i class="fas fa-check-circle"></i>
                <h3>Message Sent!</h3>
                <p>Thank you for reaching out, <?= htmlspecialchars($name) ?>. We'll get back to you within 24–48 hours.</p>
            </div>
            <?php else: ?>
            <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-row">
                    <div><label>Full Name</label><input type="text" name="name" placeholder="Your name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"></div>
                    <div><label>Email Address</label><input type="email" name="email" placeholder="your@email.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
                </div>
                <label>Subject</label>
                <input type="text" name="subject" placeholder="What is this regarding?" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
                <label>Message</label>
                <textarea name="message" placeholder="Tell us how we can help..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                <button type="submit" class="submit-btn">Send Message &nbsp;<i class="fas fa-paper-plane"></i></button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
</body></html>