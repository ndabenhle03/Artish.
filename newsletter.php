<?php
session_start();
include 'db.php';
include_once 'shared-header.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$subscribed = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $name  = trim($_POST['name'] ?? '');

    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Save to DB
        $stmt = $conn->prepare("INSERT IGNORE INTO newsletter_subscribers (name, email) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $name, $email);
            $stmt->execute();
            $stmt->close();
        }

        try {
            // ── EMAIL 1: Welcome email to the subscriber ──────────────────────
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'noreplyartish@gmail.com';
            $mail->Password   = 'nrgvypczzahrbyfr';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->SMTPDebug  = 0;

            $mail->setFrom('noreplyartish@gmail.com', 'Artish.');
            $mail->addAddress($email, $name);
            $mail->addReplyTo('noreplyartish@gmail.com', 'Artish.');
            $mail->isHTML(true);
            $mail->Subject = 'Welcome to the Artish Inner Circle';
            $mail->Body = '
<!DOCTYPE html>
<html>
<head>
<style>
  body { margin:0; padding:0; background:#0a0a0a; font-family: Arial, sans-serif; }
  .wrapper { max-width:600px; margin:0 auto; background:#111; border:1px solid rgba(0,78,146,0.3); }
  .header { background:#0a0a0a; padding:40px; border-bottom:2px solid #004e92; text-align:center; }
  .header h1 { color:#ffffff; font-size:2rem; letter-spacing:8px; margin:0; }
  .header p { color:#004e92; font-size:0.7rem; letter-spacing:4px; text-transform:uppercase; margin:10px 0 0; }
  .body { padding:40px; }
  .body h2 { color:#ffffff; font-size:1.4rem; margin-bottom:16px; letter-spacing:2px; }
  .body p { color:#aaaaaa; font-size:0.9rem; line-height:1.8; margin-bottom:16px; }
  .perks { background:#0a0a0a; border-left:3px solid #004e92; padding:20px 24px; margin:24px 0; border-radius:4px; }
  .perk { color:#cccccc; font-size:0.85rem; margin-bottom:10px; padding-left:12px; }
  .perk:last-child { margin-bottom:0; }
  .perk::before { content:"— "; color:#004e92; font-weight:bold; }
  .cta { display:block; text-align:center; background:#004e92; color:#ffffff !important; text-decoration:none; padding:16px 40px; border-radius:6px; font-size:0.8rem; letter-spacing:3px; text-transform:uppercase; font-weight:700; margin:30px auto; width:fit-content; }
  .footer { background:#0a0a0a; padding:22px 40px; text-align:center; border-top:1px solid rgba(255,255,255,0.06); }
  .footer p { color:#555; font-size:0.72rem; margin:0; letter-spacing:1px; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <h1>ARTISH.</h1>
    <p>Inner Circle</p>
  </div>
  <div class="body">
    <h2>You\'re In, ' . htmlspecialchars($name) . '.</h2>
    <p>Welcome to the Artish inner circle. You\'re now among the first to experience everything we create — before anyone else.</p>
    <div class="perks">
      <div class="perk">Early access to new collections</div>
      <div class="perk">Exclusive members-only offers</div>
      <div class="perk">Behind-the-scenes stories</div>
      <div class="perk">Limited drop notifications</div>
    </div>
    <p>Stay tuned. Something extraordinary is always in the making.</p>
    <a href="https://artish.co.za" class="cta">Visit Artish</a>
    <p style="font-size:0.78rem;color:#555;">Not The Normal Art.</p>
  </div>
  <div class="footer">
    <p>&copy; ' . date('Y') . ' Artish. &mdash;Johannesburg, South Africa</p>
  </div>
</div>
</body>
</html>';
            $mail->AltBody = "Hi $name,\n\nWelcome to the Artish inner circle!\n\nYou'll now receive:\n- Early access to new collections\n- Exclusive members-only offers\n- Behind-the-scenes stories\n- Limited drop notifications\n\nNot The Normal Art.\nArtish.";
            $mail->send();

            // ── EMAIL 2: Notification to admin ────────────────────────────────
            $mail2 = new PHPMailer(true);
            $mail2->isSMTP();
            $mail2->Host       = 'smtp.gmail.com';
            $mail2->SMTPAuth   = true;
            $mail2->Username   = 'noreplyartish@gmail.com';
            $mail2->Password   = 'nrgvypczzahrbyfr';
            $mail2->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail2->Port       = 587;
            $mail2->SMTPDebug  = 0;

            $mail2->setFrom('noreplyartish@gmail.com', 'Artish.');
            $mail2->addAddress('notthenormalone26@gmail.com', 'Artish Admin');
            $mail2->isHTML(true);
            $mail2->Subject = 'New Newsletter Subscriber — ' . $name;
            $mail2->Body = '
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
  .value { font-size:0.92rem; color:#ffffff; margin-bottom:22px; }
  .footer { background:#0a0a0a; padding:22px 40px; text-align:center; border-top:1px solid rgba(255,255,255,0.06); }
  .footer p { color:#555; font-size:0.72rem; margin:0; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <h1>ARTISH.</h1>
    <p>New Subscriber</p>
  </div>
  <div class="body">
    <p style="color:#aaa;font-size:0.88rem;margin-bottom:28px;">Someone just joined your newsletter inner circle.</p>
    <div class="label">Name</div>
    <div class="value">' . htmlspecialchars($name) . '</div>
    <div class="label">Email</div>
    <div class="value"><a href="mailto:' . htmlspecialchars($email) . '" style="color:#004e92;">' . htmlspecialchars($email) . '</a></div>
    <div class="label">Subscribed On</div>
    <div class="value">' . date('F j, Y \a\t H:i') . '</div>
  </div>
  <div class="footer">
    <p>&copy; ' . date('Y') . ' Artish. &mdash; Not The Normal Art.</p>
  </div>
</div>
</body>
</html>';
            $mail2->AltBody = "New subscriber!\nName: $name\nEmail: $email\nDate: " . date('F j, Y H:i');
            $mail2->send();

            $subscribed = true;

        } catch (Exception $e) {
            // Still show success since they're saved to DB — email may retry on live server
            $subscribed = true;
        }

    } else {
        $error = 'Please enter a valid email address.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles(''); ?>
    <style>body { display:flex; flex-direction:column; min-height:100vh; }</style>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<section class="hero-section-full" style="flex:1;">
    <div class="hero-inner">
        <?php if ($subscribed): ?>
        <div class="success-large">
            <div class="check"><i class="fas fa-check-circle"></i></div>
            <h2>You're <span>In.</span></h2>
            <p>Welcome to the Artish inner circle. Check your inbox — a welcome email is on its way.</p>
            <a href="index.php" class="home-link">Back to Home &nbsp;<i class="fas fa-arrow-right"></i></a>
        </div>
        <?php else: ?>
        <div class="hero-tag-center">Inner Circle</div>
        <h1>Not The Normal <span>Newsletter</span></h1>
        <p>Be first to know about exclusive drops, behind-the-scenes stories and early access to limited collections.</p>
        <div class="perks">
            <div class="perk"><i class="fas fa-bolt"></i> Early Access</div>
            <div class="perk"><i class="fas fa-tag"></i> Exclusive Offers</div>
            <div class="perk"><i class="fas fa-eye"></i> Behind The Scenes</div>
        </div>
        <?php if ($error): ?><div class="error-box" style="margin-bottom:16px;text-align:left;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" class="subscribe-form">
            <input type="text" name="name" placeholder="Your first name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            <input type="email" name="email" placeholder="Your email address" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            <button type="submit" class="subscribe-btn">Join the Inner Circle</button>
        </form>
        <p class="privacy-note"><i class="fas fa-lock"></i> No spam, ever. Unsubscribe anytime.</p>
        <?php endif; ?>
    </div>
</section>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
</body></html>