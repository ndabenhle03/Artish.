<?php session_start(); include_once 'shared-header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Size Guide | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles('FIT'); ?>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<div style="border-bottom:1px solid rgba(255,255,255,0.06);">
    <div class="page-hero">
        <div class="hero-tag">Fit Guide</div>
        <h1>Size <span>Guide</span></h1>
    </div>
</div>

<div class="content-wrapper">
    <div class="tip-box"><strong>Pro Tip:</strong> When between sizes, we recommend sizing up for a relaxed fit or sizing down for a tailored look. All measurements are in centimetres (cm). Need help? <a href="contact.php" style="color:var(--accent-blue);">Contact us</a>.</div>

    <div class="size-section">
        <div class="section-label">Apparel</div>
        <h2>Clothing Sizes</h2>
        <table class="size-table">
            <thead><tr><th>Size</th><th>Chest (cm)</th><th>Waist (cm)</th><th>Hips (cm)</th><th>SA Equivalent</th></tr></thead>
            <tbody>
                <tr><td><span class="size-tag">XS</span></td><td>80–84</td><td>60–64</td><td>86–90</td><td>32–34</td></tr>
                <tr><td><span class="size-tag">S</span></td><td>85–90</td><td>65–70</td><td>91–95</td><td>34–36</td></tr>
                <tr><td><span class="size-tag">M</span></td><td>91–97</td><td>71–76</td><td>96–101</td><td>38–40</td></tr>
                <tr><td><span class="size-tag">L</span></td><td>98–105</td><td>77–83</td><td>102–108</td><td>42–44</td></tr>
                <tr><td><span class="size-tag">XL</span></td><td>106–113</td><td>84–91</td><td>109–116</td><td>46–48</td></tr>
                <tr><td><span class="size-tag">XXL</span></td><td>114–122</td><td>92–100</td><td>117–125</td><td>50–52</td></tr>
            </tbody>
        </table>
    </div>

    <div class="size-section">
        <div class="section-label">How To Measure</div>
        <h2>Taking Your Measurements</h2>
        <div class="measure-grid">
            <div class="measure-card"><div class="m-icon"><i class="fas fa-arrows-alt-h"></i></div><div class="m-title">Chest</div><div class="m-desc">Measure around the fullest part of your chest, keeping the tape parallel to the ground.</div></div>
            <div class="measure-card"><div class="m-icon"><i class="fas fa-circle-notch"></i></div><div class="m-title">Waist</div><div class="m-desc">Measure around the narrowest part of your natural waist, just above the belly button.</div></div>
            <div class="measure-card"><div class="m-icon"><i class="fas fa-arrows-alt-v"></i></div><div class="m-title">Hips</div><div class="m-desc">Measure around the fullest part of your hips, approximately 20cm below your natural waist.</div></div>
        </div>
    </div>

    <div class="size-section">
        <div class="section-label">Artwork & Prints</div>
        <h2>Print Sizes</h2>
        <table class="size-table">
            <thead><tr><th>Label</th><th>Dimensions (cm)</th><th>Best For</th></tr></thead>
            <tbody>
                <tr><td><span class="size-tag">Small</span></td><td>20 × 25 cm</td><td>Desk, bedside, shelves</td></tr>
                <tr><td><span class="size-tag">Medium</span></td><td>30 × 40 cm</td><td>Feature wall, hallway</td></tr>
                <tr><td><span class="size-tag">Large</span></td><td>50 × 70 cm</td><td>Living room, statement piece</td></tr>
                <tr><td><span class="size-tag">XL</span></td><td>70 × 100 cm</td><td>Gallery wall, large spaces</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
</body></html>