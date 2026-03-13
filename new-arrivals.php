<?php
session_start();
include 'db.php';
include_once 'shared-header.php';

// Only show products added this month — resets automatically on the 1st
$current_month = date('Y-m');
$month_label   = date('F Y');

$result = $conn->query("
    SELECT * FROM products 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = '$current_month'
    ORDER BY created_at DESC
");

$products = [];
if ($result) while ($row = $result->fetch_assoc()) $products[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Arrivals | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles('NEW'); ?>
    <style>
        .month-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(0,78,146,0.12);
            border: 1px solid rgba(0,78,146,0.3);
            color: #004e92;
            font-size: 0.68rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 6px 16px;
            border-radius: 20px;
            margin-top: 16px;
            font-weight: 600;
        }
        .month-badge i { font-size: 0.65rem; }
        .arrival-date {
            font-size: 0.68rem;
            color: #555;
            letter-spacing: 1px;
            margin-top: 4px;
        }
    </style>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<div style="border-bottom:1px solid rgba(255,255,255,0.06);">
    <div class="page-hero">
        <div class="hero-tag">Just Dropped</div>
        <h1>New <span>Arrivals</span></h1>
        <div class="month-badge"><i class="fas fa-calendar-alt"></i> <?= $month_label ?></div>
    </div>
</div>

<?php if (!empty($products)): ?>
<div class="products-grid">
    <?php foreach ($products as $p): ?>
    <div class="product-card">
        <span class="new-badge">New</span>
        <img src="<?= htmlspecialchars($p['image_url'] ?? 'images/placeholder.jpg') ?>" alt="<?= htmlspecialchars($p['name']) ?>">
        <div class="product-info">
            <div class="product-cat"><?= htmlspecialchars($p['category'] ?? 'Artish') ?></div>
            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="product-price">R<?= number_format($p['price'], 2) ?></div>
            <div class="arrival-date"><i class="fas fa-clock" style="margin-right:4px;color:#004e92;"></i>Added <?= date('d M Y', strtotime($p['created_at'])) ?></div>
            <a href="dashboard.php#shop" class="add-btn">View in Shop</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php else: ?>
<div class="empty-state">
    <h2>No new arrivals this month.</h2>
    <p style="color:#555;font-size:0.85rem;margin-top:10px;">New pieces for <?= $month_label ?> will appear here as soon as they're added.</p>
    <a href="dashboard.php#shop" style="display:inline-block;margin-top:30px;padding:14px 36px;background:#004e92;color:#fff;text-decoration:none;font-size:0.75rem;letter-spacing:2px;text-transform:uppercase;border-radius:6px;">Browse All</a>
</div>
<?php endif; ?>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
</body></html>