<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email'];

// Handle Soft Deletion
if (isset($_POST['hide_order'])) {
    $order_id_to_hide = intval($_POST['order_id']);
    $hide_sql = "UPDATE orders SET user_hidden = 1 WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($hide_sql);
    $stmt->bind_param("ii", $order_id_to_hide, $user_id);
    $stmt->execute();
    header("Location: profile.php");
    exit();
}

// FIXED: Fetch orders with proper LEFT JOIN to order_details for address
$order_query = "SELECT o.*, od.shipping_address 
                FROM orders o 
                LEFT JOIN order_details od ON o.id = od.order_id
                WHERE o.user_id = ? AND o.user_hidden = 0 
                ORDER BY o.order_date DESC";

$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

// Calculate total spend (Include all non-cancelled orders)
$total_spend = 0;
$spend_query = "SELECT SUM(total_amount) as total FROM orders WHERE user_id = ? AND status != 'Cancelled'";
$stmt_spend = $conn->prepare($spend_query);
$stmt_spend->bind_param("i", $user_id);
$stmt_spend->execute();
$spend_res = $stmt_spend->get_result();
if($row = $spend_res->fetch_assoc()) {
    $total_spend = $row['total'] ?? 0;
}

// Membership Logic
$membership = "NEW COLLECTOR";
if($total_spend > 5000) $membership = "SILVER COLLECTOR";
if($total_spend > 10000) $membership = "GOLD COLLECTOR";
if($total_spend > 25000) $membership = "PLATINUM COLLECTOR";

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Reusing your existing styles + corrections */
        .btn-delete-history {
            background: none; border: none; color: #666; cursor: pointer;
            transition: color 0.3s; font-size: 1rem; padding: 5px;
        }
        .btn-delete-history:hover { color: #ff4444; }
        
        .view-details-btn {
            background: transparent; border: 1px solid rgba(255,255,255,0.2); color: #fff;
            padding: 0.6rem 1.5rem; font-size: 0.75rem; text-transform: uppercase;
            letter-spacing: 2px; cursor: pointer; transition: all 0.3s ease;
            border-radius: 25px; display: inline-flex; align-items: center; gap: 8px;
        }
        .view-details-btn:hover {
            border-color: var(--accent-blue); background: rgba(0,78,146,0.1);
            transform: translateY(-2px);
        }
        .view-details-btn i { transition: transform 0.3s ease; }
        .view-details-btn.active i { transform: rotate(180deg); }
        
        .order-details-dropdown {
            display: none; /* Controlled by JS/Inline Style */
            margin-top: 1.5rem; border-radius: 12px;
            animation: slideDown 0.3s ease-out;
        }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        .details-inner {
            background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05);
            border-radius: 12px; padding: 2rem;
        }
        
        .details-table { width: 100%; border-collapse: collapse; }
        .details-table th {
            text-align: left; color: #888; font-size: 0.75rem; text-transform: uppercase;
            letter-spacing: 1px; padding-bottom: 1rem; border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .details-table td { padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02); }
        
        .item-name { color: #fff; font-weight: 500; }
        .item-size {
            display: inline-block; margin-left: 10px; padding: 2px 8px;
            background: rgba(0,78,146,0.2); border-radius: 12px; font-size: 0.7rem; color: var(--accent-blue);
        }
        
        .order-status-badge {
            padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase;
        }
        .order-status-badge.pending { background: rgba(255, 165, 0, 0.2); color: orange; }
        .order-status-badge.processing { background: rgba(0, 123, 255, 0.2); color: #007bff; }
        .order-status-badge.shipped { background: rgba(138, 43, 226, 0.2); color: blueviolet; }
        .order-status-badge.delivered { background: rgba(0, 255, 0, 0.2); color: lime; }
        .order-status-badge.cancelled { background: rgba(255, 0, 0, 0.2); color: #ff4444; }
        
        .order-card {
            background: #0f0f0f; border-left: 4px solid var(--accent-blue);
            padding: 2rem; margin-bottom: 2rem; transition: all 0.3s ease;
        }
        .order-card:hover { transform: translateX(5px); border-left-color: #0066cc; }
        
        .address-box {
            margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.05);
            font-size: 0.9rem; color: #aaa;
        }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="dashboard.php" class="logo">ARTISH.</a>
        <ul class="nav-links">
            <li class="desktop-only-cart">
                <a href="cart.php" class="cart-btn">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if($cart_count > 0): ?>
                        <span class="cart-badge"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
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
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <div class="burger">
                <div class="line1"></div><div class="line2"></div><div class="line3"></div>
            </div>
        </div>
    </nav>
</header>

<main class="profile-container" style="margin-top: 100px; padding: 2rem 5%;">
    <section class="profile-header">
        <div class="profile-info-card">
            <h1 class="section-title" style="text-align: left; margin-bottom: 10px; font-size: 2rem;">MY PROFILE</h1>
            <div class="slogan-line" style="margin: 0 0 2rem 0; width: 50px; height: 2px; background: var(--accent-blue);"></div>
            <div class="user-details">
                <p style="margin-bottom: 10px;"><strong>NAME:</strong> <?php echo htmlspecialchars($username); ?></p>
                <p style="margin-bottom: 10px;"><strong>EMAIL:</strong> <?php echo htmlspecialchars($email); ?></p>
                <p><strong>MEMBERSHIP:</strong> <span class="blue-accent"><?php echo $membership; ?></span></p>
            </div>
        </div>
    </section>

    <section class="orders-section">
        <h2 class="section-title" style="text-align: left; font-size: 1.5rem; margin-bottom: 20px;">ORDER HISTORY</h2>
        
        <div class="orders-list">
            <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                <?php while($order = $orders_result->fetch_assoc()): 
                    $oid = $order['id'];
                    
                    // Get order items
                    $items_query = "SELECT * FROM order_items WHERE order_id = ?";
                    $stmt_items = $conn->prepare($items_query);
                    $stmt_items->bind_param("i", $oid);
                    $stmt_items->execute();
                    $items_result = $stmt_items->get_result();
                ?>
                    <div class="order-card">
                        <div class="order-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <div class="order-meta">
                                <span class="order-id" style="font-weight: 600; color: #fff;">#ART-<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                <span class="order-date" style="color: #888; margin-left: 15px;">Placed: <?php echo date('M d, Y', strtotime($order['order_date'])); ?></span>
                            </div>
                            
                            <div style="display: flex; gap: 15px; align-items: center;">
                                <div class="order-status-badge <?php echo strtolower($order['status']); ?>">
                                    <?php echo htmlspecialchars($order['status']); ?>
                                </div>
                                
                                <form method="POST" onsubmit="return confirm('Remove this order from your history?');" style="margin:0;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <button type="submit" name="hide_order" class="btn-delete-history" title="Remove from history">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="tracking-timeline" style="display: flex; justify-content: space-between; margin: 2rem 0; position: relative;">
                            <?php 
                                $statuses = ['Pending', 'Processing', 'Shipped', 'Delivered'];
                                $current_status = $order['status'];
                                
                                if($current_status == 'Cancelled') {
                                    echo '<div style="color: #ff4444; width: 100%; text-align: center; font-weight:600; letter-spacing:1px;">ORDER CANCELLED</div>';
                                } else {
                                    $found = false;
                                    foreach($statuses as $s): 
                                        $class = "";
                                        if ($s == $current_status) { $class = "active"; $found = true; }
                                        elseif (!$found) { $class = "completed"; }
                            ?>
                                    <div class="step <?php echo $class; ?>" style="text-align: center; flex: 1;">
                                        <div class="dot" style="width: 12px; height: 12px; background: <?php echo ($class == 'active' || $class == 'completed') ? 'var(--accent-blue)' : '#222'; ?>; border-radius: 50%; margin: 0 auto 10px;"></div>
                                        <p style="font-size: 0.7rem; color: #888;"><?php echo $s; ?></p>
                                    </div>
                                <?php endforeach; 
                                }
                            ?>
                        </div>

                        <div class="order-footer" style="display: flex; justify-content: space-between; align-items: center;">
                            <p class="order-total">Total: <span style="color: var(--accent-blue); font-weight: 600;">R<?php echo number_format($order['total_amount'], 2); ?></span></p>
                            <button class="view-details-btn" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)">
                                VIEW DETAILS <i class="fas fa-chevron-down"></i>
                            </button>
                        </div>

                        <div id="details-<?php echo $order['id']; ?>" class="order-details-dropdown">
    <div class="details-inner">
        <h4 style="margin-bottom: 1.5rem; font-size: 0.9rem; letter-spacing: 1px; color: #888;">ITEMS IN THIS ORDER</h4>
        <?php if($items_result && $items_result->num_rows > 0): ?>
            <div style="overflow-x: auto;">
                <table class="details-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: left; padding-bottom: 1rem;">Image</th>
                            <th style="text-align: left; padding-bottom: 1rem;">Product</th>
                            <th style="text-align: left; padding-bottom: 1rem;">Size</th>
                            <th style="text-align: left; padding-bottom: 1rem;">Qty</th>
                            <!--<th style="text-align: left; padding-bottom: 1rem;">Price</th>
                            <th style="text-align: left; padding-bottom: 1rem;">Subtotal</th>-->
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Reset pointer if needed
                        if (method_exists($items_result, 'data_seek')) {
                            $items_result->data_seek(0);
                        }
                        
                        while($item = $items_result->fetch_assoc()): 
                            $item_subtotal = $item['price'] * $item['quantity'];
                            
                            // Fetch product details from database
                            $prod_query = $conn->prepare("SELECT image_url, description FROM products WHERE id = ?");
                            $prod_query->bind_param("i", $item['product_id']);
                            $prod_query->execute();
                            $prod_result = $prod_query->get_result();
                            $product_data = $prod_result->fetch_assoc();
                            
                            $image_url = $product_data['image_url'] ?? '';
                            $description = $product_data['description'] ?? '';
                        ?>
                        <tr>
                            <td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <?php if ($image_url): ?>
                                    <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #333;">
                                <?php else: ?>
                                    <div style="width: 60px; height: 60px; background: #333; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #666; font-size: 10px;">No Image</div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <div class="item-name" style="color: #fff; font-weight: 500; margin-bottom: 3px;">
                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                </div>
                                <?php if ($description): ?>
                                    <div style="font-size: 11px; color: #888; line-height: 1.4; max-width: 250px;">
                                        <?php echo htmlspecialchars(substr($description, 0, 80)) . (strlen($description) > 80 ? '...' : ''); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02); color: #888;">
                                <?php if(!empty($item['size']) && $item['size'] != 'null' && $item['size'] != 'Standard'): ?>
                                    <span class="item-size" style="display: inline-block; padding: 2px 8px; background: rgba(0,78,146,0.2); border-radius: 12px; font-size: 0.7rem; color: var(--accent-blue);">
                                        <?php echo htmlspecialchars($item['size']); ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02); color: #888;"> = <?php echo $item['quantity']; ?></td>
                            <!---<td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02); color: #888;">R<?php echo number_format($item['price'], 2); ?></td>
                            <td style="padding: 1rem 0; border-bottom: 1px solid rgba(255,255,255,0.02); color: #fff; font-weight: 500;">R<?php echo number_format($item_subtotal, 2); ?></td>-->
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #888; text-align: center; padding: 1rem; border: 1px dashed #444;">
                <i class="fas fa-info-circle"></i> Item details were not recorded for this order.
            </p>
        <?php endif; ?>

        <?php if(!empty($order['shipping_address'])): ?>
        <div class="address-box" style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.05);">
            <strong style="color:white; display:block; margin-bottom:5px;">SHIPPING ADDRESS:</strong>
            <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
        </div>
        <?php else: ?>
        <div class="address-box" style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.05);">
            <strong style="color:white; display:block; margin-bottom:5px;">SHIPPING ADDRESS:</strong>
            <p style="color: #888;">Address not available for this order.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-orders-state" style="text-align: center; padding: 4rem; background: rgba(255,255,255,0.02); border-radius: 12px;">
                    <i class="fas fa-box-open" style="font-size: 3rem; color: #333; margin-bottom: 1rem;"></i>
                    <p style="color: #888; margin-bottom: 2rem;">No order history yet.</p>
                    <a href="dashboard.php#shop" class="cta-button">Browse Collection</a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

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
function toggleOrderDetails(orderId) {
    const detailsDiv = document.getElementById('details-' + orderId);
    const button = document.querySelector(`button[onclick="toggleOrderDetails(${orderId})"]`);
    
    if (detailsDiv) {
        if (detailsDiv.style.display !== 'block') {
            detailsDiv.style.display = 'block';
            if(button) button.classList.add('active');
        } else {
            detailsDiv.style.display = 'none';
            if(button) button.classList.remove('active');
        }
    }
}
</script>

</body>
</html>