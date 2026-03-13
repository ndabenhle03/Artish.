<?php
session_start();
include 'db.php';
include_once 'shared-header.php';

// Only count sales from the CURRENT month
$current_month = date('Y-m');

$result = $conn->query("
    SELECT p.*, SUM(oi.quantity) as total_sold 
    FROM products p 
    INNER JOIN order_items oi ON p.id = oi.product_id 
    INNER JOIN orders o ON oi.order_id = o.id 
    WHERE DATE_FORMAT(o.order_date, '%Y-%m') = '$current_month'
    GROUP BY p.id 
    ORDER BY total_sold DESC 
    LIMIT 5
");

$products = [];
if ($result) while ($row = $result->fetch_assoc()) $products[] = $row;

$month_label = date('F Y'); // e.g. "March 2026"
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Best Sellers | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php artish_styles('TOP'); ?>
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
        .products-grid { max-width: 1200px; }
    </style>
</head>
<body>
<header><nav>
    <a href="dashboard.php" class="logo">ARTISH.</a>
    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
</nav></header>

<div style="border-bottom:1px solid rgba(255,255,255,0.06);">
    <div class="page-hero">
        <div class="hero-tag">Most Loved</div>
        <h1>Best <span>Sellers</span></h1>
        <div class="month-badge"><i class="fas fa-calendar-alt"></i> <?= $month_label ?></div>
    </div>
</div>

<?php if (!empty($products)): ?>
<div class="products-grid">
    <?php foreach ($products as $i => $p): ?>
    <div class="product-card">
        <div class="rank-badge"><?= $i + 1 ?></div>
        <img src="<?= htmlspecialchars($p['image_url'] ?? 'images/placeholder.jpg') ?>" alt="<?= htmlspecialchars($p['name']) ?>">
        <div class="product-info">
            <div class="product-cat"><?= htmlspecialchars($p['category'] ?? 'Artish') ?></div>
            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="product-price">R<?= number_format($p['price'], 2) ?></div>
            <div class="sold-count"><i class="fas fa-fire" style="color:#004e92;margin-right:4px;"></i><?= $p['total_sold'] ?> sold this month</div>
            <a href="dashboard.php#shop" class="add-btn">View in Shop</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php else: ?>
<div class="empty-state">
    <h2>No sales yet this month.</h2>
    <p style="color:#555;font-size:0.85rem;margin-top:10px;">Best sellers for <?= $month_label ?> will appear here once orders come in.</p>
    <a href="dashboard.php#shop" style="display:inline-block;margin-top:30px;padding:14px 36px;background:#004e92;color:#fff;text-decoration:none;font-size:0.75rem;letter-spacing:2px;text-transform:uppercase;border-radius:6px;">Shop Now</a>
</div>
<?php endif; ?>

<div style="border-top:1px solid rgba(255,255,255,0.06);">
    <div class="page-footer">
        <p>&copy; 2024 Artish. All Rights Reserved.</p>
        <a href="dashboard.php" class="footer-back">Return to Home <i class="fas fa-arrow-right"></i></a>
    </div>
</div>
</body></html>