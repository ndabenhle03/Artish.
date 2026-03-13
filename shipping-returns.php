<?php session_start(); include_once 'shared-header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping & Returns | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles('POLICY'); ?>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<div style="border-bottom: 1px solid rgba(255,255,255,0.06);">
    <div class="page-hero">
        <div class="hero-tag">Legal & Policies</div>
        <h1>Shipping & <span>Returns</span></h1>
        <p style="margin-top:16px;font-size:0.75rem;color:#555;letter-spacing:1px;">Last Updated: February 23, 2026</p>
    </div>
</div>

<div class="content-wrapper">

    <div class="policy-section">
        <div class="section-num">01</div>
        <h2>Shipping Policy</h2>
        <h3>Order Processing Time</h3>
        <p>All orders are subject to a processing time of <strong style="color:var(--accent-blue)">3 to 5 business days</strong> before they are shipped. Personalised or custom-made orders may require an additional 2 to 4 business days for production.</p>
        <div class="alert-box"><strong>Please note:</strong> Orders are not shipped or delivered on weekends or South African public holidays.</div>
        <h3>Delivery Options</h3>
        <div class="info-cards">
            <div class="info-card"><div class="card-icon"><i class="fas fa-truck"></i></div><div class="card-label">Standard Delivery</div><div class="card-value">3–5 Business Days</div><div class="card-sub">After processing • R150</div></div>
            <div class="info-card"><div class="card-icon"><i class="fas fa-bolt"></i></div><div class="card-label">Express Delivery</div><div class="card-value">2–3 Business Days</div><div class="card-sub">After processing</div></div>
            <div class="info-card"><div class="card-icon"><i class="fas fa-store"></i></div><div class="card-label">Paxi (PEP to PEP)</div><div class="card-value">7–9 Business Days</div><div class="card-sub">After processing • R100</div></div>
        </div>
        <p style="font-size:0.78rem;color:#555;">Delivery delays can occasionally occur due to unforeseen courier issues.</p>
        <h3>Order Tracking</h3>
        <p>Once your order ships, you will receive an email with your tracking number(s). You can also track your order by logging into your Artish account.</p>
        <h3>Damages During Shipping</h3>
        <p>If your artwork arrives damaged, save all packaging and contact us <strong style="color:var(--accent-blue)">within 48 hours of delivery</strong> so we can arrange a replacement.</p>
    </div>

    <div class="policy-section">
        <div class="section-num">02</div>
        <h2>Refund & Return Policy</h2>
        <p>We want you to love your Artish piece. If you are not entirely satisfied, we're here to help.</p>
        <div class="info-cards">
            <div class="info-card"><div class="card-icon"><i class="fas fa-calendar-alt"></i></div><div class="card-label">Return Window</div><div class="card-value">14 Calendar Days</div><div class="card-sub">From date received</div></div>
            <div class="info-card"><div class="card-icon"><i class="fas fa-box-open"></i></div><div class="card-label">Condition</div><div class="card-value">Unused & Original</div><div class="card-sub">Original packaging required</div></div>
        </div>
        <h3>Eligibility for Returns</h3>
        <ul class="policy-list">
            <li>The item must be unused and in the same condition that you received it.</li>
            <li>The item must be in its original packaging, securely packed to prevent transit damage.</li>
            <li>You must provide your receipt or proof of purchase (Order Number).</li>
        </ul>
        <h3>Non-Returnable Items</h3>
        <ul class="policy-list">
            <li>Customised, personalised, or commissioned artworks.</li>
            <li>Items purchased during final clearance sales.</li>
        </ul>
        <h3>Return Process</h3>
        <div class="steps">
            <div class="step"><div class="step-num">1</div><div class="step-content"><strong>Initiate</strong><p>Email our support team with your Order Number and reason for return.</p></div></div>
            <div class="step"><div class="step-num">2</div><div class="step-content"><strong>Approve</strong><p>Once approved, we'll provide you with the return shipping address.</p></div></div>
            <div class="step"><div class="step-num">3</div><div class="step-content"><strong>Ship</strong><p>You are responsible for return shipping costs. We strongly recommend a trackable service.</p></div></div>
        </div>
        <h3>Refunds</h3>
        <p>Once we receive your item, we will inspect it and notify you of the refund status. If approved, we will initiate a refund to your original method of payment.</p>
        <div class="alert-box"><strong>Note:</strong> Original shipping costs are non-refundable. If covered by us, return shipping costs will be deducted from your refund.</div>
    </div>

    <div class="policy-section">
        <div class="section-num">03</div>
        <h2>Contact Us</h2>
        <p>Questions about returning an item or tracking your shipment? Reach out to our team.</p>
        <div class="info-cards">
            <div class="info-card"><div class="card-icon"><i class="fas fa-envelope"></i></div><div class="card-label">Email</div><div class="card-value" style="font-family:var(--font-body);font-size:0.82rem;"><a href="mailto:notthenormalone26@gmail.com" style="color:var(--accent-blue);text-decoration:none;">notthenormalone26@gmail.com</a></div></div>
            <div class="info-card"><div class="card-icon"><i class="fas fa-map-marker-alt"></i></div><div class="card-label">Address</div><div class="card-value" style="font-family:var(--font-body);font-size:0.82rem;"><br>Johannesburg, South Africa</div></div>
        </div>
    </div>

</div>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved. Not The Normal Art.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>

<script>
const sections = document.querySelectorAll('.policy-section');
const obs = new IntersectionObserver(entries => { entries.forEach(e => { if(e.isIntersecting){ e.target.classList.add('visible'); obs.unobserve(e.target); } }); }, {threshold:0.1});
sections.forEach(s => obs.observe(s));
</script>
</body></html>