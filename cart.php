<?php
session_start();
include 'db.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_display_items = [];
$subtotal_price = 0;
$cart_count = 0;

// --- Loop through cart items ---
foreach ($_SESSION['cart'] as $index => $item) {
    if (is_array($item)) {
        $id = $item['id'];
        $qty = $item['qty'];
        $size = $item['size'];
    } else {
        $id = $item;
        $qty = 1;
        $size = 'Standard';
    }

    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $stock_quantity = isset($row['stock_quantity']) ? (int)$row['stock_quantity'] : 0;
        
        if ($qty > $stock_quantity) {
            $qty = $stock_quantity;
            if (is_array($_SESSION['cart'][$index])) {
                $_SESSION['cart'][$index]['qty'] = max(0, $qty);
            }
        }

        if ($qty > 0) {
            $cart_count += $qty;
            $line_total = $row['price'] * $qty;
            $subtotal_price += $line_total;

            $cart_display_items[] = [
                'index' => $index,
                'id' => $id,
                'name' => $row['name'],
                'price' => $row['price'],
                'image_url' => $row['image_url'],
                'category' => $row['category'],
                'quantity' => $qty,
                'size' => $size,
                'subtotal' => $line_total,
                'stock_quantity' => $stock_quantity
            ];
        } else {
            $cart_display_items[] = [
                'index' => $index,
                'id' => $id,
                'name' => $row['name'],
                'price' => $row['price'],
                'image_url' => $row['image_url'],
                'category' => $row['category'],
                'quantity' => 0,
                'size' => $size,
                'subtotal' => 0,
                'stock_quantity' => 0
            ];
        }
    }
    $stmt->close();
}

// Calculate shipping and VAT
// PayPal SA fee: 3.9% + R5.00 per transaction
// VAT = half of PayPal fee = ((subtotal + shipping) * 0.039 + 5) / 2
$shipping_cost = 150;
$paypal_fee = ($subtotal_price + $shipping_cost) * 0.039 + 5;
$tax = $paypal_fee / 2;
$total_with_vat = $subtotal_price + $tax + $shipping_cost;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Curated Collection | Artish Cart</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">

    <style>
        /* ===================================================
           CART PAGE — PERFECTLY POSITIONED ELEMENTS
        =================================================== */

        * {
            box-sizing: border-box;
        }

        #validation-errors {
            display: none;
            background-color: #ffe6e6;
            color: #d93025;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f2a6a6;
            font-size: 0.9rem;
            width: 100%;
        }
        #validation-errors ul { margin: 10px 0 0 20px; padding: 0; }
        .qty-disabled { opacity: 0.3; cursor: not-allowed; pointer-events: none; }

        .cart-wrapper {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 120px 24px 80px;
            align-items: start;
        }

        .cart-main {
            min-width: 0;
            width: 100%;
        }

        .page-title {
            margin-bottom: 40px;
            font-size: clamp(2rem, 5vw, 3rem);
            line-height: 1.1;
        }

        .glass-panel {
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 24px;
            width: 100%;
            overflow: hidden;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto;
            grid-template-rows: auto;
            gap: 25px;
            align-items: center;
            padding: 24px 0;
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }
        .cart-item:last-child { border-bottom: none; }

        .cart-item-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            display: block;
        }

        .item-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .item-cat {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
            display: block;
            margin-bottom: 2px;
        }
        .item-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0 0 4px;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .item-info .item-size {
            font-size: 0.85rem;
            color: #888;
            margin: 0 0 2px;
        }
        .unit-price {
            font-size: 0.85rem;
            opacity: 0.7;
            margin: 0;
        }

        .item-qty-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .qty-controls {
            display: flex;
            align-items: center;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 30px;
            overflow: hidden;
            background: rgba(255,255,255,0.03);
            height: 40px;
        }
        .qty-btn {
            width: 40px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            text-decoration: none;
            background: transparent;
            transition: all 0.2s;
            color: #fff;
        }
        .qty-btn:hover:not(.qty-disabled) {
            background: rgba(255,255,255,0.1);
        }
        .qty-count {
            min-width: 40px;
            text-align: center;
            font-weight: 600;
            font-size: 0.95rem;
            border-left: 1px solid rgba(255,255,255,0.15);
            border-right: 1px solid rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }
        .stock-warning {
            font-size: 0.7rem;
            color: #ff6b6b;
            text-align: center;
            font-weight: 500;
        }

        .item-total-col {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
            min-width: 90px;
        }
        .item-line-total {
            font-size: 1.1rem;
            font-weight: 700;
            white-space: nowrap;
            color: #fff;
        }
        .remove-link {
            font-size: 0.8rem;
            text-decoration: none;
            opacity: 0.5;
            transition: opacity 0.2s, color 0.2s;
            white-space: nowrap;
            color: #ff6b6b;
        }
        .remove-link:hover { opacity: 1; color: #ff4747; }

        .mobile-total-row { display: none; }

        .shipping-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            width: 100%;
        }
        .input-group { 
            display: flex; 
            flex-direction: column; 
            gap: 8px; 
            width: 100%;
        }
        .input-group.full { grid-column: span 2; }
        .input-group label { font-size: 0.85rem; font-weight: 600; }
        
        .artish-input, .artish-select {
            width: 100%;
            max-width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 8px;
            color: #fff;
            font-size: 0.95rem;
            transition: border-color 0.2s, background 0.2s;
            -webkit-appearance: none;
            appearance: none;
        }
        .artish-input:focus, .artish-select:focus {
            outline: none;
            border-color: var(--accent-blue);
            background: rgba(255,255,255,0.08);
        }
        .artish-input::placeholder { color: rgba(255,255,255,0.3); }
        /* Province dropdown — dark bg so white text is always readable */
        .artish-select option          { background: #111; color: #fff; }
        .artish-select option:disabled { color: #555; }
        /* Custom dropdown arrow */
        .select-wrapper         { position: relative; width: 100%; }
        .select-wrapper::after  { content: '\25BC'; font-size: .6rem; color: #888;
                                   position: absolute; right: 14px; top: 50%;
                                   transform: translateY(-50%); pointer-events: none; }
        /* Instant feedback colours */
        .field-hint  { font-size: .72rem; margin-top: 5px; display: block;
                        min-height: 1em; line-height: 1.4; }
        .v-ok  { border-color: #00c896 !important; }
        .v-err { border-color: #ff4747 !important; }

        .delivery-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            width: 100%;
        }
        .delivery-card {
            border-radius: 12px;
            padding: 16px;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.15);
            transition: border-color 0.2s, background 0.2s;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            height: 100%;
        }
        .delivery-card.active {
            border-color: var(--accent-blue);
            background: rgba(74, 158, 255, 0.08);
        }
        .delivery-card input[type="radio"] { 
            accent-color: var(--accent-blue); 
            flex-shrink: 0; 
            margin-top: 4px;
        }
        .delivery-info { display: flex; flex-direction: column; gap: 4px; }
        .delivery-info h5 { font-size: 0.9rem; font-weight: 600; margin: 0; line-height: 1.2; }
        .delivery-info p  { font-size: 0.8rem; margin: 0; opacity: 0.7; line-height: 1.3; }

        .paxi-map-wrapper {
            margin-top: 15px; 
            border-radius: 8px; 
            overflow: hidden; 
            border: 1px solid rgba(255,255,255,0.1); 
            background: #f9f9f9;
            width: 100%;
            height: 450px;
        }

        .summary-box {
            position: sticky;
            top: 120px;
            align-self: start;
            width: 100%;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            font-size: 0.95rem;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .summary-line:last-of-type { border-bottom: none; }
        .summary-total {
            font-size: 1.1rem;
            font-weight: 700;
            padding-top: 16px;
            margin-top: 8px;
        }

        .checkout-action-btn {
            width: 100%;
            margin-top: 20px;
            padding: 16px;
            font-size: 1rem;
            border-radius: 10px;
            cursor: pointer;
            display: block;
            text-align: center;
            background: var(--accent-blue);
            color: #fff;
            border: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        .checkout-action-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            background: #0066cc;
        }
        .checkout-action-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .payment-note {
            text-align: center;
            margin: 15px 0 0;
            font-size: 0.75rem;
            color: #888;
        }
        .payment-note i {
            color: var(--accent-blue);
            margin-right: 5px;
        }

        @media (max-width: 1024px) {
            .cart-wrapper {
                grid-template-columns: 1fr;
                padding: 110px 20px 80px;
                gap: 25px;
            }
            .summary-box { 
                position: static; 
                max-width: 100%;
            }
        }

        @media (max-width: 600px) {
            .cart-wrapper { 
                padding: 100px 16px 80px; 
            }

            .glass-panel {
                padding: 20px 16px;
                border-radius: 12px;
            }

            .cart-item {
                display: grid;
                grid-template-columns: 85px 1fr;
                gap: 16px;
                padding: 20px 0;
                align-items: stretch;
            }

            .cart-item-img {
                width: 85px;
                height: 85px;
                border-radius: 10px;
            }

            .item-info {
                justify-content: center;
            }
            
            .item-info h4 { 
                font-size: 0.95rem;
                white-space: normal;
                margin-bottom: 4px;
            }

            .item-qty-col {
                grid-column: 1 / -1;
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                margin-top: 4px;
                background: rgba(255,255,255,0.02);
                padding: 10px;
                border-radius: 10px;
            }

            .qty-controls {
                height: 38px;
            }
            .qty-btn {
                width: 38px;
            }
            .qty-count {
                min-width: 38px;
            }

            .mobile-total-row {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 4px;
            }
            .mobile-total-row .item-line-total {
                font-size: 1rem;
                font-weight: 700;
            }
            .mobile-total-row .remove-link {
                font-size: 0.75rem;
                padding: 4px 0;
            }

            .item-total-col { display: none; }

            .stock-warning {
                position: absolute;
                bottom: -18px;
                left: 0;
            }

            .shipping-grid { 
                grid-template-columns: 1fr; 
                gap: 16px; 
            }
            .input-group.full { 
                grid-column: span 1; 
            }
            #courier-fields.full { 
                grid-column: span 1 !important; 
            }

            .delivery-options { 
                grid-template-columns: 1fr; 
            }

            .paxi-map-wrapper {
                height: 300px;
            }
        }

        @media (max-width: 400px) {
            .cart-wrapper { 
                padding: 90px 16px 80px; 
            }
            .cart-item {
                grid-template-columns: 75px 1fr;
                gap: 12px;
            }
            .cart-item-img {
                width: 75px;
                height: 75px;
            }
            .item-qty-col {
                padding: 8px;
            }
            .qty-controls {
                height: 34px;
            }
            .qty-btn {
                width: 34px;
            }
            .qty-count {
                min-width: 34px;
                font-size: 0.9rem;
            }
            .mobile-total-row .item-line-total {
                font-size: 0.95rem;
            }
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
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            
            <div class="burger">
                <div class="line1"></div>
                <div class="line2"></div>
                <div class="line3"></div>
            </div>
        </div>
    </nav>
</header>

<div class="cart-wrapper">
    <div class="cart-main">
        <h1 class="page-title">Your Cart</h1>

        <?php if ($cart_count > 0 || !empty($cart_display_items)): ?>
            <div class="glass-panel">
                <div class="section-header"><i class="fas fa-palette"></i> Artistic pieces</div>
                <?php foreach ($cart_display_items as $item): ?>
                    <div class="cart-item">
                        <img src="<?= htmlspecialchars($item['image_url']) ?>" class="cart-item-img" alt="<?= htmlspecialchars($item['name']) ?>">

                        <div class="item-info">
                            <span class="item-cat"><?= htmlspecialchars($item['category']) ?></span>
                            <h4><?= htmlspecialchars($item['name']) ?></h4>
                            <p class="item-size">Size: <?= htmlspecialchars($item['size']) ?></p>
                            <p class="unit-price">R<?= number_format($item['price'], 2) ?> each</p>
                        </div>

                        <div class="item-qty-col">
                            <div style="position: relative;">
                                <div class="qty-controls">
                                    <a href="cart_action.php?action=update&index=<?= $item['index'] ?>&qty=<?= max(1, $item['quantity'] - 1) ?>" class="qty-btn"><i class="fas fa-minus"></i></a>
                                    <span class="qty-count"><?= $item['quantity'] ?></span>
                                    <?php if ($item['quantity'] < $item['stock_quantity']): ?>
                                        <a href="cart_action.php?action=update&index=<?= $item['index'] ?>&qty=<?= $item['quantity'] + 1 ?>" class="qty-btn"><i class="fas fa-plus"></i></a>
                                    <?php else: ?>
                                        <span class="qty-btn qty-disabled" title="Maximum stock reached"><i class="fas fa-plus"></i></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['quantity'] >= $item['stock_quantity'] && $item['stock_quantity'] > 0): ?>
                                    <span class="stock-warning">Max stock reached</span>
                                <?php elseif ($item['stock_quantity'] <= 0): ?>
                                    <span class="stock-warning">Out of stock</span>
                                <?php endif; ?>
                            </div>

                            <div class="mobile-total-row">
                                <span class="item-line-total">R<?= number_format($item['subtotal'], 2) ?></span>
                                <a href="cart_action.php?action=remove&index=<?= $item['index'] ?>" class="remove-link"><i class="fas fa-trash-alt"></i> Remove</a>
                            </div>
                        </div>

                        <div class="item-total-col">
                            <span class="item-line-total">R<?= number_format($item['subtotal'], 2) ?></span>
                            <a href="cart_action.php?action=remove&index=<?= $item['index'] ?>" class="remove-link">Remove</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="glass-panel">
                <div class="section-header"><i class="fas fa-truck"></i> Delivery Details</div>
                
                <div id="validation-errors">
                    <strong>Please correct the following errors before proceeding:</strong>
                    <ul id="error-list"></ul>
                </div>

                <form id="shipping-form" action="process_checkout.php" method="POST" class="shipping-grid">
                    
                    <div class="input-group">
                        <label>Full Name *</label>
                        <input type="text" id="cust-name" name="name" class="artish-input" placeholder="Enter recipient name" minlength="3" required>
                    </div>
                    <div class="input-group">
                        <label>Cellphone Number *</label>
                        <input type="tel" id="cust-phone" name="phone" class="artish-input" placeholder="082 123 4567" required>
                        <small style="color: #888; font-size: 0.7rem;">South African number only</small>
                    </div>

                    <div class="input-group full">
                        <label style="color: var(--accent); margin-bottom: 6px; display: block;">Select Delivery Method *</label>
                        <div class="delivery-options">
                            <label class="delivery-card active" id="card-standard">
                                <input type="radio" name="shipping_method" value="standard" class="delivery-radio" checked onchange="updateShipping(150, 'standard')">
                                <div class="delivery-info">
                                    <h5>The Courier Guy (Door-to-Door)</h5>
                                    <p>2-4 Business Days | R150.00</p>
                                </div>
                            </label>

                            <label class="delivery-card" id="card-paxi">
                                <input type="radio" name="shipping_method" value="paxi" class="delivery-radio" onchange="updateShipping(100, 'paxi')">
                                <div class="delivery-info">
                                    <h5>Paxi (PEP to PEP)</h5>
                                    <p>7-9 Business Days | R100.00</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div id="courier-fields" class="full shipping-grid" style="grid-column: span 2; display: grid;">
                        <div class="input-group full">
                            <label>Street Address *</label>
                            <input type="text" id="cust-address" name="address" class="artish-input" placeholder="House no, Street Name, Suburb" required>
                        </div>
                        <div class="input-group">
                            <label>City / Town *</label>
                            <input type="text" id="cust-city" name="city" class="artish-input" placeholder="e.g. Pretoria" required>
                        </div>
                        
                        <div class="input-group">
                            <label>Province *</label>
                            <div class="select-wrapper">
                                <select id="cust-province" name="province" class="artish-select" required>
                                    <option value="" disabled selected>Select Province</option>
                                    <option value="Gauteng">Gauteng</option>
                                    <option value="KwaZulu-Natal">KwaZulu-Natal</option>
                                    <option value="Western Cape">Western Cape</option>
                                    <option value="Eastern Cape">Eastern Cape</option>
                                    <option value="Free State">Free State</option>
                                    <option value="Mpumalanga">Mpumalanga</option>
                                    <option value="North West">North West</option>
                                    <option value="Limpopo">Limpopo</option>
                                    <option value="Northern Cape">Northern Cape</option>
                                </select>
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Postal Code *</label>
                            <input type="text" id="cust-postal" name="postal_code" class="artish-input" placeholder="e.g., 2000" maxlength="4" required>
                        </div>
                    </div>

                    <div class="input-group full" id="paxi-field" style="display: none;">
                        <label>Nearest PEP Store Code (Paxi Node) *</label>
                        <p style="font-size: 0.85rem; color: #666; margin-bottom: 10px; line-height: 1.4;">Find and verify your nearest store code using the official map below.</p>
                        
                        <input type="text" id="cust-paxi" name="paxi_code" class="artish-input" placeholder="e.g., P8208">
                        
                        <div class="paxi-map-wrapper">
                            <iframe width="100%" height="100%" src="https://map.paxi.co.za?size=l,m,s&status=1,3,4&maxordervalue=1000&output=nc" frameBorder="0" allow="geolocation" title="Paxi Point Locator"></iframe>
                        </div>
                    </div>
                    
                    <div class="input-group full" style="margin-top: 10px;">
                        <p style="color: #888; font-size: 0.8rem; text-align: center;">
                            <i class="fas fa-info-circle"></i> Your shipping address will be used for delivery only. PayPal will not ask for address again.
                        </p>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="glass-panel" style="text-align: center; padding: 100px 20px;">
                <i class="fas fa-shopping-cart" style="font-size: 4rem; opacity: 0.1; margin-bottom: 20px; display: block;"></i>
                <h2>Your cart is empty.</h2>
                <a href="dashboard.php#shop" class="checkout-action-btn" style="display: inline-block; width: auto; padding: 15px 40px; margin-top: 30px;">Discover Art</a>
            </div>
        <?php endif; ?>
    </div>

    <aside class="summary-box">
        <?php if ($cart_count > 0): ?>
            <div class="glass-panel">
                <h3 class="section-header" style="font-size: 1.4rem;">Order Summary</h3>
                <div class="summary-line">
                    <span>Subtotal</span>
                    <span>R<span id="subtotal-display"><?= number_format($subtotal_price, 2) ?></span></span>
                </div>
                <div class="summary-line">
                    <span>Shipping</span>
                    <span>R<span id="shipping-display">150.00</span></span>
                </div>
                <div class="summary-line">
                    <span style="display:flex;flex-direction:column;gap:2px;">
                        <span>VAT</span>
                        <span style="font-size:0.7rem;color:#666;">½ of PayPal fee</span>
                    </span>
                    <span>R<span id="tax-display"><?= number_format($tax, 2) ?></span></span>
                </div>
                
                <div class="summary-line summary-total">
                    <span>Total</span>
                    <span>R<span id="total-display"><?= number_format($total_with_vat, 2) ?></span></span>
                </div>

                <button type="submit" form="shipping-form" class="checkout-action-btn" id="submit-btn">
                    Pay with Card <i class="fas fa-lock"></i>
                </button>
                
                <p class="payment-note">
                    <i class="fas fa-shield-alt"></i> Secured by PayPal • No account needed
                </p>
                <p class="payment-note" style="font-size: 0.7rem;">
                    <i class="fas fa-credit-card"></i> Visa, Mastercard, AMEX accepted
                </p>
            </div>
        <?php endif; ?>
    </aside>
</div>

<script>
const subtotal = <?= $subtotal_price ?>;
// VAT = half of PayPal fee (3.9% + R5) applied to subtotal + shipping
function calcVAT(shippingCost) {
    const paypalFee = (subtotal + shippingCost) * 0.039 + 5;
    return paypalFee / 2;
}
let tax = calcVAT(150); // default shipping

function updateShipping(cost, type) {
    document.querySelectorAll('.delivery-card').forEach(c => {
        c.classList.remove('active');
    });
    document.getElementById('card-' + type).classList.add('active');

    const courierContainer = document.getElementById('courier-fields');
    const paxiContainer = document.getElementById('paxi-field');
    const courierInputs = courierContainer.querySelectorAll('input, select');
    const paxiInput = paxiContainer.querySelector('input');

    if (type === 'standard') {
        courierContainer.style.display = 'grid';
        courierContainer.style.borderLeft = '3px solid var(--accent-blue)';
        paxiContainer.style.display = 'none';
        paxiContainer.style.borderLeft = 'none';
        courierInputs.forEach(input => input.setAttribute('required', 'true'));
        if (paxiInput) paxiInput.removeAttribute('required');

    } else if (type === 'paxi') {
        paxiContainer.style.display = 'flex';
        paxiContainer.style.borderLeft = '3px solid var(--accent-blue)';
        courierContainer.style.display = 'none';
        courierContainer.style.borderLeft = 'none';
        courierInputs.forEach(input => input.removeAttribute('required'));
        if (paxiInput) paxiInput.setAttribute('required', 'true');
    }

    tax = calcVAT(cost);
    document.getElementById('tax-display').textContent = tax.toFixed(2);
    const newTotal = subtotal + tax + cost;
    document.getElementById('shipping-display').textContent = cost.toFixed(2);
    document.getElementById('total-display').textContent = newTotal.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function() {
    const selectedRadio = document.querySelector('input[name="shipping_method"]:checked');
    if (selectedRadio) {
        if (selectedRadio.value === 'standard') {
            updateShipping(150, 'standard');
        } else if (selectedRadio.value === 'paxi') {
            updateShipping(100, 'paxi');
        }
    }
});

// ═══════════════════════════════════════════════════════════════════════════
// ARTISH — INSTANT VALIDATION  (city ↔ province ↔ exact postal codes)
// Every field validates as you type/leave — no waiting for Pay button
// ═══════════════════════════════════════════════════════════════════════════

// ── City database with exact SA postal codes ─────────────────────────────────
// Each entry: province + array of real postal codes for that city/suburb
const SA_CITIES = {
    // GAUTENG
    "johannesburg":    {p:"Gauteng",       postal:[2000,2001,2006,2092,2093,2094,2095,2096,2097,2098,2099,2100,2101,2109,2190,2191,2192,2193,2196]},
    "joburg":          {p:"Gauteng",       postal:[2000,2001,2092,2193]},
    "jozi":            {p:"Gauteng",       postal:[2000,2001,2092,2193]},
    "sandton":         {p:"Gauteng",       postal:[2031,2057,2146,2196]},
    "randburg":        {p:"Gauteng",       postal:[2125,2194]},
    "roodepoort":      {p:"Gauteng",       postal:[1724,1725,1726,1727,1728]},
    "soweto":          {p:"Gauteng",       postal:[1801,1811,1812,1818,1819,1820,1822,1823]},
    "midrand":         {p:"Gauteng",       postal:[1682,1685]},
    "centurion":       {p:"Gauteng",       postal:[46,148,157,158]},
    "pretoria":        {p:"Gauteng",       postal:[1,2,3,4,28,40,43,44,45,46,47,48,51,52,53,55,56,57,58,87,88,89,90]},
    "tshwane":         {p:"Gauteng",       postal:[1,2,40,43,44,45,46,47]},
    "benoni":          {p:"Gauteng",       postal:[1500,1501]},
    "brakpan":         {p:"Gauteng",       postal:[1540,1541]},
    "boksburg":        {p:"Gauteng",       postal:[1459,1460,1461]},
    "springs":         {p:"Gauteng",       postal:[1559,1560]},
    "germiston":       {p:"Gauteng",       postal:[1401,1402]},
    "alberton":        {p:"Gauteng",       postal:[1449,1450,1452]},
    "kempton park":    {p:"Gauteng",       postal:[1619,1620]},
    "edenvale":        {p:"Gauteng",       postal:[1609,1610]},
    "tembisa":         {p:"Gauteng",       postal:[1628,1632]},
    "thembisa":        {p:"Gauteng",       postal:[1628,1632]},
    "ekurhuleni":      {p:"Gauteng",       postal:[1459,1500,1540,1559,1619]},
    "krugersdorp":     {p:"Gauteng",       postal:[1739,1740,1741]},
    "randfontein":     {p:"Gauteng",       postal:[1759,1760]},
    "vanderbijlpark":  {p:"Gauteng",       postal:[1900,1911]},
    "vereeniging":     {p:"Gauteng",       postal:[1929,1930]},
    "meyerton":        {p:"Gauteng",       postal:[1960,1961]},
    "nigel":           {p:"Gauteng",       postal:[1490,1491]},
    "orange farm":     {p:"Gauteng",       postal:[1805]},
    "lenasia":         {p:"Gauteng",       postal:[1820,1827,1828]},
    "diepsloot":       {p:"Gauteng",       postal:[2041]},
    "fourways":        {p:"Gauteng",       postal:[2055,2191]},
    "cosmo city":      {p:"Gauteng",       postal:[2188]},
    "bedfordview":     {p:"Gauteng",       postal:[2007,2008]},
    "mamelodi":        {p:"Gauteng",       postal:[12]},
    "soshanguve":      {p:"Gauteng",       postal:[152]},
    "atteridgeville":  {p:"Gauteng",       postal:[19,20]},
    "alexandra":       {p:"Gauteng",       postal:[2090]},
    "westonaria":      {p:"Gauteng",       postal:[1779,1780]},
    "carletonville":   {p:"Gauteng",       postal:[2499]},
    // WESTERN CAPE
    "cape town":       {p:"Western Cape",  postal:[7405,7700,7764,7800,7801,8000,8001]},
    "capetown":        {p:"Western Cape",  postal:[8000,8001]},
    "bellville":       {p:"Western Cape",  postal:[7530,7531,7535]},
    "stellenbosch":    {p:"Western Cape",  postal:[7599,7600,7601,7602,7610]},
    "paarl":           {p:"Western Cape",  postal:[7620,7621,7622,7623,7624,7625]},
    "george":          {p:"Western Cape",  postal:[6529,6530,6531,6536,6539]},
    "knysna":          {p:"Western Cape",  postal:[6570,6571]},
    "mossel bay":      {p:"Western Cape",  postal:[6500,6506,6510]},
    "plettenberg bay": {p:"Western Cape",  postal:[6600]},
    "oudtshoorn":      {p:"Western Cape",  postal:[6620,6625]},
    "hermanus":        {p:"Western Cape",  postal:[7199,7200,7201]},
    "somerset west":   {p:"Western Cape",  postal:[7129,7130,7135]},
    "strand":          {p:"Western Cape",  postal:[7139,7140]},
    "worcester":       {p:"Western Cape",  postal:[6849,6850,6853]},
    "wellington":      {p:"Western Cape",  postal:[7654,7655]},
    "franschhoek":     {p:"Western Cape",  postal:[7690]},
    "malmesbury":      {p:"Western Cape",  postal:[7299,7300]},
    "ceres":           {p:"Western Cape",  postal:[6835]},
    "swellendam":      {p:"Western Cape",  postal:[6740]},
    "robertson":       {p:"Western Cape",  postal:[6705]},
    "langebaan":       {p:"Western Cape",  postal:[7357]},
    "vredenburg":      {p:"Western Cape",  postal:[7380]},
    "mitchells plain": {p:"Western Cape",  postal:[7785,7786]},
    "khayelitsha":     {p:"Western Cape",  postal:[7784,7791]},
    "gugulethu":       {p:"Western Cape",  postal:[7750,7751]},
    // KWAZULU-NATAL
    "durban":          {p:"KwaZulu-Natal", postal:[4000,4001,4052,4053,4058,4091,4092]},
    "ethekwini":       {p:"KwaZulu-Natal", postal:[4000,4001,4052]},
    "umhlanga":        {p:"KwaZulu-Natal", postal:[4319,4320,4321]},
    "ballito":         {p:"KwaZulu-Natal", postal:[4420]},
    "tongaat":         {p:"KwaZulu-Natal", postal:[4399,4400]},
    "kwadukuza":       {p:"KwaZulu-Natal", postal:[4449,4450]},
    "stanger":         {p:"KwaZulu-Natal", postal:[4449,4450]},
    "pinetown":        {p:"KwaZulu-Natal", postal:[3600,3601,3605,3610]},
    "amanzimtoti":     {p:"KwaZulu-Natal", postal:[4125,4126]},
    "umlazi":          {p:"KwaZulu-Natal", postal:[4031]},
    "chatsworth":      {p:"KwaZulu-Natal", postal:[4030,4092]},
    "phoenix":         {p:"KwaZulu-Natal", postal:[4068]},
    "pietermaritzburg":{p:"KwaZulu-Natal", postal:[3200,3201,3202,3203,3204,3209]},
    "ladysmith":       {p:"KwaZulu-Natal", postal:[3370]},
    "newcastle":       {p:"KwaZulu-Natal", postal:[2940,2941,2944]},
    "dundee":          {p:"KwaZulu-Natal", postal:[3000]},
    "empangeni":       {p:"KwaZulu-Natal", postal:[3880]},
    "richards bay":    {p:"KwaZulu-Natal", postal:[3900,3901,3902]},
    "port shepstone":  {p:"KwaZulu-Natal", postal:[4240]},
    "margate":         {p:"KwaZulu-Natal", postal:[4275]},
    "estcourt":        {p:"KwaZulu-Natal", postal:[3310]},
    // EASTERN CAPE
    "gqeberha":        {p:"Eastern Cape",  postal:[6000,6001,6006,6020,6025,6059,6070]},
    "port elizabeth":  {p:"Eastern Cape",  postal:[6000,6001,6006,6020,6025,6059,6070]},
    "uitenhage":       {p:"Eastern Cape",  postal:[6229,6230]},
    "kariega":         {p:"Eastern Cape",  postal:[6215]},
    "east london":     {p:"Eastern Cape",  postal:[5200,5201,5206,5209,5214,5241,5247]},
    "king williams town":{p:"Eastern Cape",postal:[5599,5600]},
    "king william's town":{p:"Eastern Cape",postal:[5599,5600]},
    "qonce":           {p:"Eastern Cape",  postal:[5599,5600]},
    "bisho":           {p:"Eastern Cape",  postal:[5605]},
    "makhanda":        {p:"Eastern Cape",  postal:[6139,6140]},
    "grahamstown":     {p:"Eastern Cape",  postal:[6139,6140]},
    "mthatha":         {p:"Eastern Cape",  postal:[5099,5100]},
    "komani":          {p:"Eastern Cape",  postal:[5320]},
    "queenstown":      {p:"Eastern Cape",  postal:[5319,5320]},
    "butterworth":     {p:"Eastern Cape",  postal:[4960]},
    "jeffreys bay":    {p:"Eastern Cape",  postal:[6330]},
    "humansdorp":      {p:"Eastern Cape",  postal:[6300]},
    // FREE STATE
    "bloemfontein":    {p:"Free State",    postal:[9300,9301,9302,9304,9307,9309,9323]},
    "mangaung":        {p:"Free State",    postal:[9300,9301,9307]},
    "botshabelo":      {p:"Free State",    postal:[9781]},
    "thaba nchu":      {p:"Free State",    postal:[9780]},
    "welkom":          {p:"Free State",    postal:[9459,9460,9461]},
    "odendaalsrus":    {p:"Free State",    postal:[9480]},
    "virginia":        {p:"Free State",    postal:[9430]},
    "kroonstad":       {p:"Free State",    postal:[9499,9500]},
    "sasolburg":       {p:"Free State",    postal:[1947,1948,1949]},
    "bethlehem":       {p:"Free State",    postal:[9699,9700]},
    "phuthaditjhaba":  {p:"Free State",    postal:[9866,9870]},
    "parys":           {p:"Free State",    postal:[9585]},
    // MPUMALANGA
    "mbombela":        {p:"Mpumalanga",    postal:[1200,1201,1210,1211]},
    "nelspruit":       {p:"Mpumalanga",    postal:[1200,1201,1210,1211]},
    "white river":     {p:"Mpumalanga",    postal:[1240]},
    "hazyview":        {p:"Mpumalanga",    postal:[1242]},
    "barberton":       {p:"Mpumalanga",    postal:[1300]},
    "komatipoort":     {p:"Mpumalanga",    postal:[1340]},
    "witbank":         {p:"Mpumalanga",    postal:[1034,1035]},
    "emalahleni":      {p:"Mpumalanga",    postal:[1034,1035]},
    "middelburg":      {p:"Mpumalanga",    postal:[1049,1050]},
    "delmas":          {p:"Mpumalanga",    postal:[2210]},
    "secunda":         {p:"Mpumalanga",    postal:[2301,2302]},
    "bethal":          {p:"Mpumalanga",    postal:[2310]},
    "standerton":      {p:"Mpumalanga",    postal:[2430]},
    "ermelo":          {p:"Mpumalanga",    postal:[2350,2351]},
    "piet retief":     {p:"Mpumalanga",    postal:[2380]},
    "lydenburg":       {p:"Mpumalanga",    postal:[1120]},
    "mashishing":      {p:"Mpumalanga",    postal:[1120]},
    // NORTH WEST
    "rustenburg":      {p:"North West",    postal:[299,300,301,302,303]},
    "brits":           {p:"North West",    postal:[249,250]},
    "klerksdorp":      {p:"North West",    postal:[2570]},
    "orkney":          {p:"North West",    postal:[2620]},
    "stilfontein":     {p:"North West",    postal:[2549,2550]},
    "potchefstroom":   {p:"North West",    postal:[2520]},
    "mahikeng":        {p:"North West",    postal:[2745,2790,2791]},
    "mafikeng":        {p:"North West",    postal:[2745,2790,2791]},
    "lichtenburg":     {p:"North West",    postal:[2739,2740]},
    "zeerust":         {p:"North West",    postal:[2865]},
    "ventersdorp":     {p:"North West",    postal:[2710]},
    // LIMPOPO
    "polokwane":       {p:"Limpopo",       postal:[699,700,701,702]},
    "pietersburg":     {p:"Limpopo",       postal:[699,700,701]},
    "seshego":         {p:"Limpopo",       postal:[726]},
    "tzaneen":         {p:"Limpopo",       postal:[849,850]},
    "phalaborwa":      {p:"Limpopo",       postal:[1389,1390]},
    "mokopane":        {p:"Limpopo",       postal:[600]},
    "makhado":         {p:"Limpopo",       postal:[919,920,950]},
    "louis trichardt": {p:"Limpopo",       postal:[919,920]},
    "musina":          {p:"Limpopo",       postal:[996]},
    "bela-bela":       {p:"Limpopo",       postal:[510]},
    "thabazimbi":      {p:"Limpopo",       postal:[380]},
    "lephalale":       {p:"Limpopo",       postal:[519]},
    "groblersdal":     {p:"Limpopo",       postal:[630]},
    "burgersfort":     {p:"Limpopo",       postal:[1150]},
    "thohoyandou":     {p:"Limpopo",       postal:[950]},
    "lebowakgomo":     {p:"Limpopo",       postal:[723]},
    // NORTHERN CAPE
    "kimberley":       {p:"Northern Cape", postal:[8300,8301,8305,8315]},
    "upington":        {p:"Northern Cape", postal:[8800,8801]},
    "springbok":       {p:"Northern Cape", postal:[8240]},
    "kuruman":         {p:"Northern Cape", postal:[8460]},
    "de aar":          {p:"Northern Cape", postal:[7000]},
    "colesberg":       {p:"Northern Cape", postal:[9795]},
    "douglas":         {p:"Northern Cape", postal:[8730]},
    "prieska":         {p:"Northern Cape", postal:[8940]}
};

// Province postal ranges (fallback when city not in database)
const PROV_RANGES = {
    "Gauteng":       [[1,299],[1400,2199]],
    "KwaZulu-Natal": [[2900,3199],[3600,4799]],
    "Western Cape":  [[6500,8299]],
    "Eastern Cape":  [[4800,6499]],
    "Free State":    [[9300,9999]],
    "Mpumalanga":    [[1000,1399],[2200,2499]],
    "North West":    [[2500,2899]],
    "Limpopo":       [[500,999]],
    "Northern Cape": [[8300,8999]]
};

// Areas Courier Guy does NOT cover
const NO_COURIER = [
    "farm","plaas","plot","smallholding","game reserve","game farm",
    "nature reserve","private bag","pofadder","loeriesfontein","calvinia",
    "carnarvon","fraserburg","williston","sutherland","nieuwoudtville",
    "brandvlei","kenhardt","hanover","loxton","britstown","lady frere",
    "cofimvaba","tsolo","flagstaff","lusikisiki","libode","ngqeleni",
    "mount frere","mount ayliff","bizana","ntabankulu","sterkspruit",
    "maclear","aliwal north","barkly east","nongoma","ingwavuma","jozini",
    "mkuze","louwsburg","paulpietersburg","wakkerstroom","alldays","vivo",
    "waterpoort","pontdrif","swartruggens","koster","sannieshof",
    "groot marico","delareyville","wolmaransstad"
];

// ── Utility functions ─────────────────────────────────────────────────────────
function getCity(raw) {
    return SA_CITIES[raw.trim().toLowerCase()] || null;
}
function isRural(text) {
    const t = text.toLowerCase();
    return NO_COURIER.find(k => t.includes(k)) || null;
}
function validPhone(v) {
    return /^(?:\+27|0)[6-8]\d{8}$/.test(v.replace(/[\s\-().]/g,''));
}
function fmtPhone(v) {
    const c = v.replace(/[\s\-().]/g,'');
    return c.startsWith('0') && c.length===10 ? '+27'+c.slice(1) : c;
}
function postalOkForCity(cityData, num) {
    return cityData.postal.includes(num);
}
function postalOkForProv(prov, num) {
    return (PROV_RANGES[prov]||[]).some(r => num>=r[0] && num<=r[1]);
}

// ── DOM helpers ───────────────────────────────────────────────────────────────
function getHintEl(el) {
    const container = el.closest('.select-wrapper') ? el.closest('.select-wrapper').parentNode : el.parentNode;
    let h = container.querySelector('.field-hint');
    if (!h) { h = document.createElement('span'); h.className='field-hint'; container.appendChild(h); }
    return h;
}
function setOK(el, msg) {
    el.classList.remove('v-err'); el.classList.add('v-ok');
    const h = getHintEl(el); h.style.color='#00c896'; h.textContent='✓ '+msg;
}
function setErr(el, msg) {
    el.classList.remove('v-ok'); el.classList.add('v-err');
    const h = getHintEl(el); h.style.color='#ff6b6b'; h.textContent='✗ '+msg;
}
function clrField(el) {
    el.classList.remove('v-ok','v-err');
    getHintEl(el).textContent='';
}

// ── Field references ──────────────────────────────────────────────────────────
const fName     = document.getElementById('cust-name');
const fPhone    = document.getElementById('cust-phone');
const fAddress  = document.getElementById('cust-address');
const fCity     = document.getElementById('cust-city');
const fProvince = document.getElementById('cust-province');
const fPostal   = document.getElementById('cust-postal');
const fPaxi     = document.getElementById('cust-paxi');

// ── Core validators (called by live events AND submit) ────────────────────────

function validateName() {
    if (!fName) return false;
    const v = fName.value.trim();
    if (!v)          { clrField(fName); return false; }
    if (v.length<3)  { setErr(fName,'Enter your full name (at least 3 characters)'); return false; }
    setOK(fName,'Looks good'); return true;
}

function validatePhone() {
    if (!fPhone) return false;
    const v = fPhone.value.trim();
    if (!v)              { clrField(fPhone); return false; }
    if (!validPhone(v))  { setErr(fPhone,'Enter a valid SA number e.g. 0821234567 or +27821234567'); return false; }
    setOK(fPhone,'Valid SA number'); return true;
}

function validateAddress() {
    if (!fAddress) return false;
    const v = fAddress.value.trim();
    if (!v) { clrField(fAddress); return false; }
    const rural = isRural(v);
    if (rural) { setErr(fAddress,'"'+rural+'" detected — Courier Guy does not deliver to farms/remote areas. Use Paxi.'); return false; }
    if (v.split(' ').length<2 || v.length<8) { setErr(fAddress,'Enter house/unit number + street name e.g. 12 Main Street'); return false; }
    setOK(fAddress,'Address looks complete'); return true;
}

function validateCity() {
    if (!fCity) return false;
    const raw = fCity.value.trim();
    if (!raw) { clrField(fCity); return false; }
    // Rural check
    const rural = isRural(raw);
    if (rural) { setErr(fCity,'"'+raw+'" is a remote area — Courier Guy cannot deliver here. Use Paxi.'); return false; }
    // Lookup
    const data = getCity(raw);
    if (!data) { setErr(fCity,'City not found in our database — check spelling or try the main town name'); return false; }
    // Province mismatch
    const selProv = fProvince ? fProvince.value : '';
    if (selProv && data.p !== selProv) { setErr(fCity,'"'+raw+'" is in '+data.p+', not '+selProv+'. Correct your province.'); return false; }
    setOK(fCity,raw+' — '+data.p); return true;
}

function validateProvince() {
    if (!fProvince) return false;
    if (!fProvince.value) { setErr(fProvince,'Please select your province'); return false; }
    setOK(fProvince,fProvince.value+' selected'); return true;
}

function validatePostal() {
    if (!fPostal) return false;
    const v = fPostal.value.trim();
    if (!v) { clrField(fPostal); return false; }
    if (!/^\d{4}$/.test(v)) { setErr(fPostal,'Must be exactly 4 digits'); return false; }
    const num = parseInt(v,10);
    const cityRaw = fCity ? fCity.value.trim() : '';
    const cityData = getCity(cityRaw);
    if (cityData) {
        // Strict: must be in city's own postal list
        if (!postalOkForCity(cityData,num)) {
            const examples = cityData.postal.slice(0,3).join(', ');
            setErr(fPostal,'"'+v+'" is not a valid postal code for '+cityRaw+'. Valid codes e.g. '+examples);
            return false;
        }
        setOK(fPostal,'Matches '+cityRaw); return true;
    }
    // Fallback: province range check
    const prov = fProvince ? fProvince.value : '';
    if (prov) {
        if (!postalOkForProv(prov,num)) { setErr(fPostal,'"'+v+'" is not in the valid range for '+prov); return false; }
        setOK(fPostal,'Valid '+prov+' postal code'); return true;
    }
    setErr(fPostal,'Select your province first'); return false;
}

function validatePaxi() {
    if (!fPaxi) return false;
    const v = fPaxi.value.trim();
    if (!v) { clrField(fPaxi); return false; }
    if (!/^P/i.test(v))       { setErr(fPaxi,'Must start with P e.g. P8208'); return false; }
    if (!/^P\d+$/i.test(v))   { setErr(fPaxi,'Only digits after P e.g. P8208'); return false; }
    if (v.length < 5)          { setErr(fPaxi,'Too short — P + 4 or 5 digits e.g. P8208'); return false; }
    if (v.length > 6)          { setErr(fPaxi,'Too long — P + 4 or 5 digits e.g. P8208'); return false; }
    setOK(fPaxi,'Valid Paxi store code'); return true;
}

// ── Live event listeners — fire instantly on every keystroke/change ───────────

if (fName)    ['input','blur'].forEach(ev => fName.addEventListener(ev,    validateName));
if (fPhone)   ['input','blur'].forEach(ev => fPhone.addEventListener(ev,   validatePhone));
if (fAddress) ['input','blur'].forEach(ev => fAddress.addEventListener(ev, validateAddress));

if (fCity) {
    ['input','blur'].forEach(ev => fCity.addEventListener(ev, function() {
        validateCity();
        if (fPostal && fPostal.value.trim()) validatePostal(); // re-check postal when city changes
    }));
}

if (fProvince) {
    fProvince.addEventListener('change', function() {
        validateProvince();
        if (fCity   && fCity.value.trim())   validateCity();   // re-check city vs new province
        if (fPostal && fPostal.value.trim()) validatePostal(); // re-check postal vs new province
    });
}

if (fPostal) {
    ['input','blur'].forEach(ev => fPostal.addEventListener(ev, function() {
        this.value = this.value.replace(/\D/g,'').slice(0,4); // digits only, max 4
        validatePostal();
    }));
}

if (fPaxi) {
    ['input','blur'].forEach(ev => fPaxi.addEventListener(ev, function() {
        const pos = this.selectionStart;
        this.value = this.value.toUpperCase().replace(/[^P0-9]/g,''); // P + digits only
        try { this.setSelectionRange(pos,pos); } catch(e) {}
        validatePaxi();
    }));
}

// ── Form submit — final gate ──────────────────────────────────────────────────
const shippingForm   = document.getElementById('shipping-form');
const submitBtn      = document.getElementById('submit-btn');
const errorContainer = document.getElementById('validation-errors');
const errorList      = document.getElementById('error-list');

if (shippingForm) {
    shippingForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const errors  = [];
        const method  = document.querySelector('input[name="shipping_method"]:checked').value;

        // Run all validators and collect any remaining errors
        if (!validateName())  errors.push('Please enter your full name (at least 3 characters).');
        if (!validatePhone()) errors.push('Enter a valid SA cellphone number e.g. 0821234567.');
        else fPhone.value = fmtPhone(fPhone.value.trim());

        if (method === 'standard') {
            if (!validateAddress()) {
                const rural = isRural((fAddress?fAddress.value:''));
                errors.push(rural
                    ? 'Courier Guy does not deliver to "'+rural+'" — use Paxi.'
                    : 'Enter a complete street address (house/unit number + street name).');
            }
            if (!validateCity()) {
                const cityRaw = fCity ? fCity.value.trim() : '';
                const data    = getCity(cityRaw);
                const selProv = fProvince ? fProvince.value : '';
                if (!cityRaw)           errors.push('Enter your city or town.');
                else if (data && selProv && data.p!==selProv)
                    errors.push('"'+cityRaw+'" is in '+data.p+', not '+selProv+'. Please fix your province.');
                else if (!data)         errors.push('City "'+cityRaw+'" not found — check spelling.');
                else                    errors.push('City is in a remote area not served by Courier Guy. Use Paxi.');
            }
            if (!validateProvince()) errors.push('Please select your province.');
            if (!validatePostal())   {
                const pv = fPostal ? fPostal.value.trim() : '';
                const cityRaw = fCity ? fCity.value.trim() : '';
                const cityData = getCity(cityRaw);
                if (!pv) errors.push('Please enter your 4-digit postal code.');
                else if (!/^\d{4}$/.test(pv)) errors.push('Postal code must be exactly 4 digits.');
                else if (cityData) {
                    const examples = cityData.postal.slice(0,3).join(', ');
                    errors.push('"'+pv+'" is not a valid postal code for '+cityRaw+'. Expected e.g. '+examples+'.');
                } else errors.push('"'+pv+'" is not valid for the selected province.');
            }
        }

        if (method === 'paxi') {
            if (!validatePaxi()) {
                const pc = fPaxi ? fPaxi.value.trim() : '';
                errors.push(!pc
                    ? 'Enter your Paxi store code from the map above.'
                    : 'Invalid Paxi code "'+pc+'". Format: P + 4 or 5 digits e.g. P8208.');
            }
        }

        if (errors.length > 0) {
            errorList.innerHTML = '';
            errors.forEach(msg => {
                const li = document.createElement('li');
                li.style.marginBottom = '5px';
                li.textContent = msg;
                errorList.appendChild(li);
            });
            errorContainer.style.display = 'block';
            window.scrollTo({ top: errorContainer.offsetTop - 100, behavior: 'smooth' });
            return;
        }

        // All valid — submit to payment
        errorContainer.style.display = 'none';
        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Preparing secure payment... <i class="fas fa-spinner fa-spin"></i>';

        const formData = new FormData(shippingForm);
        formData.append('ajax_checkout', '1');

        fetch('process_checkout.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.checkout_url) {
                    submitBtn.innerHTML = 'Redirecting... <i class="fas fa-circle-notch fa-spin"></i>';
                    window.location.href = data.checkout_url;
                } else {
                    throw new Error(data.error || 'Failed to initialize payment. Please try again.');
                }
            })
            .catch(er => {
                console.error('Payment error:', er);
                errorList.innerHTML = '<li>'+er.message+'</li>';
                errorContainer.style.display = 'block';
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Pay with Card <i class="fas fa-lock"></i>';
            });
    });
}
</script>
<script src="script.js"></script>
</body>
</html>