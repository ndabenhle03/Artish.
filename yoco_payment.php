<?php
// yoco_payment.php
session_start();
include 'db.php';

// Guard: must have checkout data in session
if (!isset($_SESSION['checkout_data'])) {
    header("Location: cart.php?error=session_expired");
    exit();
}

$data         = $_SESSION['checkout_data'];
$reference    = $data['reference'];
$amount_cents = $data['amount_cents'];
$final_total  = $data['final_total'];
$email        = $data['email'];

// Verify the ref in URL matches what's in session
$url_ref = isset($_GET['ref']) ? $_GET['ref'] : '';
if ($url_ref !== $reference) {
    header("Location: cart.php?error=invalid_reference");
    exit();
}

define('YOCO_PUBLIC_KEY', 'pk_live_292e2d95z6OG0dn5a594');

$protocol   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$base_url   = $protocol . $_SERVER['HTTP_HOST'];
$success_url = $base_url . "/success.php?ref=" . urlencode($reference);
$cancel_url  = $base_url . "/cart.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Payment | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <!-- Yoco SDK -->
    <script src="https://js.yoco.com/sdk/v1/yoco-sdk-web.js"></script>
    <style>
        .pay-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at center, #1a1a1a 0%, #0a0a0a 100%);
            padding: 20px;
        }
        .pay-card {
            background: rgba(255,255,255,0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 50px 40px;
            max-width: 480px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            animation: fadeUp 0.5s ease;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
        .pay-logo { font-family: var(--font-title, 'Playfair Display', serif); font-size: 2rem; letter-spacing: 4px; color: #fff; margin-bottom: 6px; }
        .pay-subtitle { font-size: 0.75rem; letter-spacing: 3px; color: #004e92; text-transform: uppercase; margin-bottom: 30px; }
        .pay-amount {
            font-size: 2.8rem;
            font-weight: 700;
            color: #fff;
            margin: 20px 0 6px;
            line-height: 1;
        }
        .pay-amount span { font-size: 1.2rem; font-weight: 300; vertical-align: top; margin-top: 8px; display: inline-block; }
        .pay-ref { font-size: 0.75rem; color: #555; letter-spacing: 2px; margin-bottom: 30px; }
        .pay-btn {
            width: 100%;
            padding: 18px;
            background: #004e92;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 16px;
        }
        .pay-btn:hover { background: #0066cc; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,78,146,0.4); }
        .pay-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .pay-cancel {
            display: inline-block;
            color: #555;
            font-size: 0.8rem;
            text-decoration: none;
            margin-top: 8px;
            transition: color 0.2s;
        }
        .pay-cancel:hover { color: #aaa; }
        .pay-security {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #444;
            font-size: 0.75rem;
            margin-top: 24px;
        }
        .pay-security i { color: #004e92; }
        .pay-error {
            background: rgba(255,71,71,0.1);
            border: 1px solid rgba(255,71,71,0.3);
            color: #ff6b6b;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 16px;
            display: none;
        }
        .spinner { display: none; }
        .spinner.active { display: inline-block; }
        @media (max-width: 480px) { .pay-card { padding: 40px 24px; } }
    </style>
</head>
<body>
<header>
    <nav>
        <a href="dashboard.php" class="logo">ARTISH.</a>
    </nav>
</header>

<div class="pay-wrapper">
    <div class="pay-card">
        <div class="pay-logo">ARTISH.</div>
        <div class="pay-subtitle">Secure Checkout</div>

        <div class="pay-amount">
            <span>R</span><?= number_format($final_total, 2) ?>
        </div>
        <div class="pay-ref">REF: <?= htmlspecialchars($reference) ?></div>

        <div class="pay-error" id="pay-error"></div>

        <button class="pay-btn" id="pay-btn" onclick="startPayment()">
            <i class="fas fa-lock"></i>&nbsp; Pay Now
        </button>

        <br>
        <a href="<?= htmlspecialchars($cancel_url) ?>" class="pay-cancel">
            <i class="fas fa-arrow-left"></i> Cancel &amp; return to cart
        </a>

        <div class="pay-security">
            <i class="fas fa-shield-alt"></i>
            <span>Secured by Yoco &bull; Visa, Mastercard accepted</span>
        </div>
    </div>
</div>

<script>
var sdk = new window.YocoSDK({ publicKey: '<?= YOCO_PUBLIC_KEY ?>' });

function startPayment() {
    const btn = document.getElementById('pay-btn');
    const errBox = document.getElementById('pay-error');
    errBox.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>&nbsp; Opening payment...';

    sdk.showPopup({
        amountInCents: <?= $amount_cents ?>,
        currency: 'ZAR',
        name: 'Artish',
        description: 'Order <?= htmlspecialchars($reference) ?>',
        callback: function(result) {
            if (result.error) {
                errBox.textContent = result.error.message || 'Payment failed. Please try again.';
                errBox.style.display = 'block';
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock"></i>&nbsp; Try Again';
            } else {
                // Payment token received — send to success.php to charge & save order
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>&nbsp; Confirming payment...';
                
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '<?= htmlspecialchars($success_url) ?>';

                const tokenInput = document.createElement('input');
                tokenInput.type  = 'hidden';
                tokenInput.name  = 'yoco_token';
                tokenInput.value = result.id;
                form.appendChild(tokenInput);

                const refInput = document.createElement('input');
                refInput.type  = 'hidden';
                refInput.name  = 'reference';
                refInput.value = '<?= htmlspecialchars($reference) ?>';
                form.appendChild(refInput);

                document.body.appendChild(form);
                form.submit();
            }
        }
    });
}
</script>
</body>
</html>