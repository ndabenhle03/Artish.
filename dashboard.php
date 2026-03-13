<?php
session_start();

// Regenerate session ID to prevent session fixation
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Set secure session cookie parameters if not already set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), 0, $params["path"], $params["domain"], isset($_SERVER['HTTPS']), true);
}

// Fetch products with prepared statement for safety
$sql = "SELECT * FROM products ORDER BY created_at DESC";
$result = $conn->query($sql);

$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// CSRF token for any forms (if needed)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* MOBILE GRID RE-DESIGN */
        @media screen and (max-width: 768px) {
            .product-grid {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important; 
                gap: 10px !important;
                padding: 10px !important;
            }

            .product-card {
                height: 320px !important;
                position: relative !important;
                overflow: hidden !important;
                border-radius: 8px !important;
                background: #111 !important;
                border: none !important;
                margin: 0 !important;
                min-height: auto !important;
                display: block; 
            }

            .product-image-container {
                height: 100% !important;
                width: 100% !important;
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
            }

            .product-image {
                height: 100% !important;
                width: 100% !important;
                object-fit: cover !important;
            }

            .product-info h3, 
            .product-description,
            .price-container,
            .price {
                display: none !important;
            }

            .mobile-category {
                display: block !important;
                background-color: #000000 !important;
                color: #ffffff !important;
                opacity: 1 !important;
                margin-bottom: 8px !important;
                padding: 5px 12px !important;
                font-size: 0.7rem !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
                border-radius: 2px !important;
                text-align: center !important;
                width: 90% !important;
                font-weight: 600 !important;
            }

            .collection-badge {
                display: none !important;
            }

            .product-info {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 100% !important;
                height: 100% !important;
                
                display: flex !important;
                flex-direction: column !important;
                justify-content: flex-end !important;
                align-items: center !important;
                
                padding: 15px !important;
                background: linear-gradient(to top, rgba(0,0,0,0.6) 0%, transparent 50%) !important;
                z-index: 2 !important;
            }

            .product-meta {
                width: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 8px !important;
            }

            .buy-button {
                width: 90% !important;
                background: rgba(255, 255, 255, 0.15) !important;
                backdrop-filter: blur(8px) !important;
                border: 1px solid rgba(255, 255, 255, 0.4) !important;
                color: white !important;
                text-transform: uppercase !important;
                font-size: 0.65rem !important;
                letter-spacing: 1.5px !important;
                padding: 10px 0 !important;
                border-radius: 4px !important;
                display: block !important;
                text-align: center !important;
                margin-top: 0 !important;
            }
        }

        @media screen and (min-width: 769px) {
            .mobile-category {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="index.php" class="logo">ARTISH.</a>
        <ul class="nav-links">
            <li class="desktop-only-cart">
                <a href="cart.php" class="cart-btn">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if($cart_count > 0): ?>
                        <span class="cart-badge"><?php echo (int)$cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="profile.php" class="active">
                    <svg class="account-icon" viewBox="0 0 24 24">
                         <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </a>
            </li>
            <li><a href="dashboard.php" class="active">Home</a></li>
            <li><a href="dashboard.php#shop">Shop</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
        <div class="mobile-nav-group">
            <a href="cart.php" class="mobile-cart-btn">
                <i class="fas fa-shopping-bag"></i>
                <?php if($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo (int)$cart_count; ?></span>
                <?php endif; ?>
            </a>
            <div class="burger">
                <div class="line1"></div><div class="line2"></div><div class="line3"></div>
            </div>
        </div>
    </nav>
</header>

<div class="dashboard-hero">
    <div class="hero-content">
        <h1 class="main-title">WELCOME, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Collector', ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="slogan">YOUR PERSONAL <span class="blue-accent">COLLECTION</span> SPACE</p>
    </div>
</div>

<section id="shop">
    <h2 class="section-title">ALL COLLECTIONS</h2>
    
    <div class="filter-bar">
        <button class="filter-btn active" data-filter="all">All</button>
        <button class="filter-btn" data-filter="Tradition">Tradition</button>
        <button class="filter-btn" data-filter="Men's Tops">Men's Tops</button>
        <button class="filter-btn" data-filter="Women's Tops">Women's Tops</button>
        <button class="filter-btn" data-filter="Men's Bottoms">Men's Bottoms</button>
        <button class="filter-btn" data-filter="Women's Bottoms">Women's Bottoms</button>
        <button class="filter-btn" data-filter="Accessories">Accessories</button>
        <button class="filter-btn" data-filter="Perfumes">Perfumes</button>
    </div>
    
    <div class="product-grid">
        <?php
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $description = isset($row["description"]) ? htmlspecialchars($row["description"], ENT_QUOTES, 'UTF-8') : '';
                if (strlen($description) > 80) {
                    $description = substr($description, 0, 80) . "...";
                }
                
                $category = isset($row["category"]) ? htmlspecialchars($row["category"], ENT_QUOTES, 'UTF-8') : "Art";
                $display_category = $category ?: "Collection";
                
                echo '<div class="product-card" data-category="' . $category . '">';
                    echo '<div class="product-image-container">';
                        echo '<img src="' . htmlspecialchars($row["image_url"], ENT_QUOTES, 'UTF-8') . '" 
                              alt="' . htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8') . '" 
                              class="product-image">';
                    echo '</div>';
                    
                    echo '<div class="product-info">';
                        echo '<h3>' . htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8') . '</h3>';
                        if ($description) {
                            echo '<p class="product-description">' . $description . '</p>';
                        }
                        
                        echo '<div class="price-container">';
                            echo '<div class="price">' . number_format($row["price"], 2) . '</div>';
                            echo '<span class="category">' . $display_category . '</span>';
                        echo '</div>';
                        
                        echo '<div class="product-meta">';
                            echo '<span class="mobile-category">' . $display_category . '</span>';
                            echo '<span class="collection-badge">Artish Collection</span>';
                            
                            echo '<a href="product_detail.php?id=' . (int)$row['id'] . '" class="buy-button">';
                                echo 'QUICK VIEW';
                            echo '</a>';
                        echo '</div>';
                    echo '</div>';
                echo '</div>';
            }
        } else {
            echo '<div class="empty-state" style="width:100%; text-align:center; padding:3rem; grid-column:1/-1;">';
                echo '<h3>No Art Pieces Available</h3>';
            echo '</div>';
        }
        ?>
    </div>
</section>

<footer>
    <div class="footer-content">
        <div class="footer-column">
            <h4>ARTISH.</h4>
            <p>Redefining luxury through geometric elegance.</p>
        </div>
        <div class="footer-column">
            <h4>DISCOVER</h4>
            <ul>
                <li><a href="new-arrivals.php">New Arrivals</a></li>
                <li><a href="best-sellers.php">Best Sellers</a></li>
                <li><a href="#about">The Atelier</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h4>CLIENT CARE</h4>
            <ul>
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="shipping-returns.php">Shipping & Returns</a></li>
                <li><a href="size-guide.php">Size Guide</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h4>CONNECT</h4>
            <ul>
                <li><a href="https://www.instagram.com/artish.10" target="_blank" rel="noopener noreferrer">Instagram</a></li>
                <li><a href="https://www.pinterest.com/" target="_blank" rel="noopener noreferrer">Pinterest</a></li>
                <li><a href="newsletter.php">Newsletter</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; 2024 Artish. All Rights Reserved. Not The Normal Art.
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>