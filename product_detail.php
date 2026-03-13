<?php
session_start();

// Regenerate session ID for security
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

include 'db.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$product_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$product_id) {
    header("Location: dashboard.php");
    exit();
}

// 1. Fetch the selected product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: dashboard.php?error=notfound");
    exit();
}

// Check stock logic numerically (customer does NOT see the number, just bool)
$stock_amount = isset($product['stock_quantity']) ? intval($product['stock_quantity']) : 0;
$is_out_of_stock = ($stock_amount <= 0);

// 2. Fetch size availability from database
$size_availability = [];
if ($product['has_sizes'] == 1) {
    $size_stmt = $conn->prepare("SELECT size_name, is_available FROM product_sizes WHERE product_id = ?");
    $size_stmt->bind_param("i", $product_id);
    $size_stmt->execute();
    $size_result = $size_stmt->get_result();
    while ($size_row = $size_result->fetch_assoc()) {
        $size_availability[$size_row['size_name']] = (bool)$size_row['is_available'];
    }
}

// 3. Define Size Logic
$size_options = [];
if ($product['has_sizes'] == 1) {
    switch ($product['size_category']) {
        case 'mens_top':
        case 'womens_top':
            $size_options = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
            break;
        case 'mens_bottom':
        case 'womens_bottom':
            $size_options = ['28', '30', '32', '34', '36', '38', '40', '42'];
            break;
        case 'traditional':
            $size_options = ['Small Cut', 'Medium Cut', 'Large Cut', 'Custom'];
            break;
        case 'accessories':
            $size_options = ['Standard']; 
            break;
        default:
            $size_options = ['Standard'];
    }
}

// 4. Fetch ALL related items from same category
$category = $product['category'];
$stmt_related = $conn->prepare("SELECT * FROM products WHERE category = ? AND id != ? ORDER BY created_at DESC");
$stmt_related->bind_param("si", $category, $product_id);
$stmt_related->execute();
$related_result = $stmt_related->get_result();

$cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// CSRF token for forms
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
    <title><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?> | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .popup-message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #0f0f0f;
            border: 1px solid var(--accent-blue);
            border-left: 4px solid #ff4444;
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 8px;
            z-index: 9999;
            display: none;
            animation: popupFade 0.3s ease;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            min-width: 300px;
            text-align: center;
        }
        
        .popup-message i {
            color: #ff4444;
            font-size: 2rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .popup-message p {
            font-size: 1rem;
            margin-bottom: 1.5rem;
            color: #ccc;
        }
        
        .popup-message button {
            background: var(--accent-blue);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .popup-message button:hover {
            background: #003366;
        }
        
        @keyframes popupFade {
            from {
                opacity: 0;
                transform: translate(-50%, -40%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }
        
        .size-box.unavailable {
            opacity: 0.5;
            border-color: #ff4444;
            background: rgba(255, 68, 68, 0.1);
            position: relative;
            cursor: pointer;
        }
        
        .size-box.unavailable:hover {
            border-color: #ff4444;
            background: rgba(255, 68, 68, 0.2);
            transform: translateY(-2px);
        }
        
        .size-box.unavailable::after {
            content: '✕';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #ff4444;
            font-size: 1rem;
            font-weight: bold;
        }
        
        .availability-message {
            font-size: 0.8rem;
            margin-top: 0.5rem;
            color: #888;
            font-style: italic;
        }

        /* Stock Badge Styles */
        .stock-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 10px;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 1px;
        }
        .stock-badge.in-stock { background: rgba(0, 255, 0, 0.1); color: #00ff00; border: 1px solid rgba(0, 255, 0, 0.3); }
        .stock-badge.out-of-stock { background: rgba(255, 0, 0, 0.1); color: #ff4444; border: 1px solid rgba(255, 0, 0, 0.3); }
        
    </style>
</head>
<body>

<div class="popup-message" id="unavailablePopup">
    <i class="fas fa-exclamation-circle"></i>
    <p>This size is currently unavailable</p>
    <button onclick="closePopup('unavailablePopup')">OK</button>
</div>

<div class="popup-message" id="outOfStockPopup">
    <i class="fas fa-box-open"></i>
    <p>We're sorry, this product is currently out of stock.</p>
    <button onclick="closePopup('outOfStockPopup')">OK</button>
</div>

<header>
    <nav>
        <a href="dashboard.php" class="logo">ARTISH.</a>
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
                <a href="profile.php">
                    <svg class="account-icon" viewBox="0 0 24 24">
                         <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </a>
            </li>
            <li><a href="dashboard.php">Home</a></li>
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

<div class="detail-wrapper">
    <div class="detail-visual">
        <img src="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    
    <div class="detail-info-panel glass-panel">
        <div class="detail-header">
            <span class="detail-category"><?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?> COLLECTION</span><br>
            
            <div class="title-badge-wrapper" style="display: flex; align-items: center; justify-content: space-between; width: 100%; margin: 10px 0;">
                <h1 class="detail-title" style="margin: 0;"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                
                <?php if ($is_out_of_stock): ?>
                    <span class="stock-badge out-of-stock" style="margin-bottom: 0; white-space: nowrap;">Out of Stock</span>
                <?php else: ?>
                    <span class="stock-badge in-stock" style="margin-bottom: 0; white-space: nowrap;">In Stock</span>
                <?php endif; ?>
            </div>
            
            <div class="detail-price-row">
                <span class="detail-price">R<?php echo number_format((float)$product['price'], 2); ?></span>
            </div>
        </div>
        
        <div class="separator-line"></div>

        <p class="detail-desc"><?php echo nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')); ?></p>
        
        <form action="cart_action.php" method="POST" id="addToCartForm">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
            <input type="hidden" name="selected_size" id="hiddenSizeInput" value=""> 

            <?php if($product['has_sizes'] == 1 && !empty($size_options)): ?>
            <div class="size-selector-container">
                <span class="label-text">SELECT SPECIFICATION</span>
                <div class="size-grid">
                    <?php foreach($size_options as $size): 
                        $is_available = isset($size_availability[$size]) ? $size_availability[$size] : 1;
                    ?>
                        <div class="size-box <?php echo $is_available ? '' : 'unavailable'; ?>" 
                             onclick="handleSizeClick(this, '<?php echo htmlspecialchars($size, ENT_QUOTES, 'UTF-8'); ?>', <?php echo $is_available ? 'true' : 'false'; ?>)"
                             data-size="<?php echo htmlspecialchars($size, ENT_QUOTES, 'UTF-8'); ?>"
                             data-available="<?php echo $is_available ? '1' : '0'; ?>">
                            <?php echo htmlspecialchars($size, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php
                $unavailable_count = 0;
                foreach($size_options as $size) {
                    if (isset($size_availability[$size]) && $size_availability[$size] == 0) {
                        $unavailable_count++;
                    }
                }
                if ($unavailable_count > 0): ?>
                <div class="availability-message">
                    <?php echo (int)$unavailable_count; ?> size(s) currently out of stock
                </div>
                <?php endif; ?>
                
                <p id="size-error" class="error-msg"><i class="fas fa-exclamation-circle"></i> Please select a size.</p>
            </div>
            <?php endif; ?>
            
            <button type="submit" class="checkout-action-btn">ADD TO CART</button>
        </form>
        
        <div class="product-features">
            <div class="feature"><i class="fas fa-shield-alt"></i> Authenticity Guaranteed</div>
        </div>
    </div>
</div>

<div class="related-section">
    <h2 class="section-title"><?php echo strtoupper(htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8')); ?> COLLECTION</h2>
    <p style="text-align: center; color: #888; margin-bottom: 2rem;"><?php echo (int)$related_result->num_rows; ?> items available</p>
    
    <div class="product-grid">
        <?php if ($related_result->num_rows > 0): ?>
            <?php while($row = $related_result->fetch_assoc()): 
                $display_category = $row["category"] ?: "Collection";
            ?>
                <div class="product-card">
                    <div class="product-image-container">
                        <img src="<?php echo htmlspecialchars($row["image_url"], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8'); ?>" class="product-image">
                    </div>
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="price-container">
                            <div class="price"><?php echo number_format((float)$row["price"], 2); ?></div>
                            <span class="category"><?php echo htmlspecialchars($display_category, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="product-meta">
                            <span class="mobile-category"><?php echo htmlspecialchars($display_category, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="collection-badge">Artish Collection</span>
                            <a href="product_detail.php?id=<?php echo (int)$row['id']; ?>" class="buy-button">QUICK VIEW</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color: #666; text-align: center; width: 100%; grid-column: 1/-1;">No other items in this collection.</p>
        <?php endif; ?>
    </div>
</div>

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
<script>
    function handleSizeClick(element, size, isAvailable) {
        if (!isAvailable) {
            document.getElementById('unavailablePopup').style.display = 'block';
            return;
        }
        
        document.querySelectorAll('.size-box').forEach(box => box.classList.remove('active'));
        element.classList.add('active');
        document.getElementById('hiddenSizeInput').value = size;
        document.getElementById('size-error').style.display = 'none';
    }
    
    function closePopup(popupId) {
        document.getElementById(popupId).style.display = 'none';
    }
    
    window.onclick = function(event) {
        const popupSize = document.getElementById('unavailablePopup');
        const popupStock = document.getElementById('outOfStockPopup');
        if (event.target == popupSize) {
            popupSize.style.display = 'none';
        }
        if (event.target == popupStock) {
            popupStock.style.display = 'none';
        }
    }

    document.getElementById('addToCartForm').addEventListener('submit', function(e) {
        const hasSizes = <?php echo ($product['has_sizes'] == 1) ? 'true' : 'false'; ?>;
        const sizeValue = document.getElementById('hiddenSizeInput').value;
        const isCurrentlyOutOfStock = <?php echo $is_out_of_stock ? 'true' : 'false'; ?>;
        
        // 1. If stock is 0, trigger out-of-stock popup AND prevent cart addition
        if (isCurrentlyOutOfStock) {
            e.preventDefault();
            document.getElementById('outOfStockPopup').style.display = 'block';
            return false;
        }

        // 2. If it has sizes but none is selected
        if (hasSizes && sizeValue === "") {
            e.preventDefault();
            document.getElementById('size-error').style.display = 'block';
            const sizeContainer = document.querySelector('.size-grid');
            sizeContainer.classList.add('shake-anim');
            setTimeout(() => sizeContainer.classList.remove('shake-anim'), 500);
        }
    });
</script>
</body>
</html>