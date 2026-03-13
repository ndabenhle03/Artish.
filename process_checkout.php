<?php
// process_checkout.php
session_start();
include 'db.php';

// PayPal Sandbox Credentials
define('PAYPAL_CLIENT_ID', 'AS-KthrGIMOwedPLlhvftto8RqC83CrRGN-KoarhgcuXlqQU9FY3ArJmEcsjSRkL9Cxk62fNFKBPPv_e');
define('PAYPAL_SECRET', 'EFGcoJCsQL60ce7OYDD_Eg1anj9DjP9MxdwboWcE7EtHCqes0M7KfjFWja1cAxuyL6BulcUHUvUJQU6P');
define('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'); // Change to api-m.paypal.com for live

// 1. Basic Validation
$is_ajax = isset($_POST['ajax_checkout']);

if (!isset($_SESSION['user_id'])) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Not logged in. Please refresh the page and log in again.']);
        exit();
    }
    header("Location: cart.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Your cart is empty. Please add items before checking out.']);
        exit();
    }
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];

// Fetch user email from DB
$stmt_email = $conn->prepare("SELECT email, username FROM users WHERE id = ?");
$stmt_email->bind_param("i", $user_id);
$stmt_email->execute();
$res_email = $stmt_email->get_result();
$user_data = $res_email->fetch_assoc();
$user_email = $user_data['email'] ?? 'customer@artish.co.za';
$username = $user_data['username'] ?? 'Customer';

// 2. Collect Address (from form submission)
$name    = isset($_POST['name']) ? trim($_POST['name']) : '';
$phone   = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$city    = isset($_POST['city']) ? trim($_POST['city']) : '';
$province = isset($_POST['province']) ? trim($_POST['province']) : '';
$zip     = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';
$paxi    = !empty($_POST['paxi_code']) ? " (Paxi Node: " . trim($_POST['paxi_code']) . ")" : "";

$full_address = "$address, $city, $province, $zip. Recipient: $name ($phone)$paxi";

// 3. Calculate Totals
$subtotal = 0;
$order_items_data = [];

foreach ($cart as $item) {
    $p_id   = is_array($item) ? $item['id'] : $item;
    $p_qty  = is_array($item) ? $item['qty'] : 1;
    $p_size = (is_array($item) && isset($item['size'])) ? $item['size'] : 'Standard';

    $stmt = $conn->prepare("SELECT name, price, description, image_url FROM products WHERE id = ?");
    $stmt->bind_param("i", $p_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $price = $row['price'];
        $subtotal += ($price * $p_qty);

        $order_items_data[] = [
            'product_id'   => $p_id,
            'product_name' => $row['name'],
            'size'         => $p_size,
            'quantity'     => $p_qty,
            'price'        => $price,
            'description'  => $row['description'],
            'image_url'    => $row['image_url']
        ];
    }
}

// 4. Calculate VAT & Shipping
$vat = $subtotal * 0.00; 
$shipping_method = isset($_POST['shipping_method']) ? $_POST['shipping_method'] : 'standard';
$shipping_cost = ($shipping_method === 'paxi') ? 100.00 : 150.00;
$final_total_zar = $subtotal + $vat + $shipping_cost;

// 5. Create unique reference
$reference = 'ART_' . uniqid() . '_' . time();

// --- ZAR TO USD LIVE CONVERSION ---
$exchange_api_url = "https://open.er-api.com/v6/latest/ZAR";
$ch_rates = curl_init($exchange_api_url);
curl_setopt($ch_rates, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch_rates, CURLOPT_TIMEOUT, 5);
$rate_response = curl_exec($ch_rates);
curl_close($ch_rates);

$zar_to_usd_rate = 0.054; // Fallback rate

if ($rate_response) {
    $rate_data = json_decode($rate_response, true);
    if (isset($rate_data['rates']['USD'])) {
        $zar_to_usd_rate = $rate_data['rates']['USD'];
    }
}

$final_total_usd = round($final_total_zar * $zar_to_usd_rate, 2);

// Store ALL checkout data in session (including address)
$_SESSION['checkout_data'] = [
    'user_id'         => $user_id,
    'username'        => $username,
    'email'           => $user_email,
    'cart'            => $cart,
    'order_items'     => $order_items_data,
    'full_address'    => $full_address,
    'subtotal'        => $subtotal,
    'vat'             => $vat,
    'shipping_cost'   => $shipping_cost,
    'final_total'     => $final_total_zar, 
    'final_total_usd' => $final_total_usd,
    'shipping_method' => $shipping_method,
    'reference'       => $reference
];

if (!$is_ajax) {
    header("Location: cart.php");
    exit();
}

// --- PAYPAL API INTEGRATION ---

// 1. Get Access Token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, PAYPAL_BASE_URL . '/v1/oauth2/token');
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ":" . PAYPAL_SECRET);
curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");

$result = curl_exec($ch);
$token_data = json_decode($result, true);
$access_token = $token_data['access_token'] ?? '';

if(empty($access_token)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Failed to authenticate with payment gateway.']);
    exit();
}

// Dynamically get the current site URL for PayPal redirects
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'];
$base_url = $protocol . $domainName . dirname($_SERVER['REQUEST_URI']);

// 2. Create PayPal Order with NO SHIPPING and FORCE CREDIT CARD
$order_data = [
    "intent" => "CAPTURE",
    "purchase_units" => [
        [
            "reference_id" => $reference,
            "amount" => [
                "currency_code" => "USD",
                "value" => number_format($final_total_usd, 2, '.', '')
            ],
            "description" => "Artish Order " . $reference . " (Total: R" . number_format($final_total_zar, 2) . " ZAR)"
        ]
    ],
    "application_context" => [
        "return_url" => $base_url . "/success.php", 
        "cancel_url" => $base_url . "/cart.php",
        "brand_name" => "Artish Store",
        "landing_page" => "LOGIN", // Changed from BILLING to LOGIN to allow guest checkout
        "user_action" => "PAY_NOW",
        "shipping_preference" => "NO_SHIPPING", // CRITICAL: Don't ask for shipping address
        "payment_method" => [
            "payer_selected" => "PAYPAL",
            "payee_preferred" => "IMMEDIATE_PAYMENT_REQUIRED"
        ]
    ],
    "payer" => [
        "email_address" => $user_email,
        "name" => [
            "given_name" => explode(' ', $username)[0],
            "surname" => count(explode(' ', $username)) > 1 ? end(explode(' ', $username)) : ''
        ]
    ]
];

curl_setopt($ch, CURLOPT_URL, PAYPAL_BASE_URL . '/v2/checkout/orders');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $access_token"
]);

$order_result = curl_exec($ch);
curl_close($ch);
$order_response = json_decode($order_result, true);

// 3. Find the approval URL
$checkout_url = '';
if (isset($order_response['links'])) {
    foreach ($order_response['links'] as $link) {
        if ($link['rel'] === 'approve') {
            $checkout_url = $link['href'];
            break;
        }
    }
}

// If no approve URL found, try to find a direct payment URL
if (!$checkout_url && isset($order_response['links'])) {
    foreach ($order_response['links'] as $link) {
        if ($link['rel'] === 'payer-action') {
            $checkout_url = $link['href'];
            break;
        }
    }
}

if ($checkout_url) {
    // Append query parameters to force credit card view
    if (strpos($checkout_url, '?') === false) {
        $checkout_url .= '?flow=payment&fundingSource=card&noShipping=1';
    } else {
        $checkout_url .= '&flow=payment&fundingSource=card&noShipping=1';
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'checkout_url' => $checkout_url]);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'error' => 'Failed to generate secure checkout link.', 
        'debug' => $order_response
    ]);
}
exit();
?>