<?php
// success.php
session_start();
include 'db.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// PayPal Sandbox Credentials
define('PAYPAL_CLIENT_ID', 'AS-KthrGIMOwedPLlhvftto8RqC83CrRGN-KoarhgcuXlqQU9FY3ArJmEcsjSRkL9Cxk62fNFKBPPv_e');
define('PAYPAL_SECRET', 'EFGcoJCsQL60ce7OYDD_Eg1anj9DjP9MxdwboWcE7EtHCqes0M7KfjFWja1cAxuyL6BulcUHUvUJQU6P');
define('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'); // Change to api-m.paypal.com for live

// PayPal sends a 'token' parameter in the URL upon success
$token = isset($_GET['token']) ? $_GET['token'] : null;

if (!$token) {
    header("Location: dashboard.php");
    exit();
}

// Helper function to get product details (image and description)
function getProductDetails($conn, $product_id) {
    $stmt = $conn->prepare("SELECT image_url, description FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $image_url = $row['image_url'];
        if (strpos($image_url, 'http') !== 0 && strpos($image_url, '//') !== 0) {
            $image_url = ltrim($image_url, '/');
            $base_url = 'http://192.168.0.31/artish/';
            $image_url = $base_url . $image_url;
        }
        return [
            'image_url' => $image_url,
            'description' => $row['description']
        ];
    }
    return [
        'image_url' => '',
        'description' => ''
    ];
}

// ==========================================
// EMAIL FUNCTIONS
// ==========================================

function sendAdminNotification($conn, $order_details, $order_items, $order_id) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreplyartish@gmail.com';
        $mail->Password   = 'nrgvypczzahrbyfr'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->SMTPDebug  = 0; 
        
        $mail->setFrom('noreplyartish@gmail.com', 'Artish Store');
        $mail->addAddress('notthenormalone26@gmail.com', 'Admin'); 
        $mail->addReplyTo('noreplyartish@gmail.com', 'Artish Store');
        
        $mail->isHTML(true);
        $mail->Subject = 'New Order Received - #ART-' . str_pad($order_id, 5, '0', STR_PAD_LEFT);
        
        $order_number = str_pad($order_id, 5, '0', STR_PAD_LEFT);
        $order_date = date('F j, Y \a\t g:i A');
        $grand_total = $order_details['total_amount']; 
        
        $htmlBody = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; }
                .header { background: #000; color: white; padding: 20px; text-align: center; }
                .header h1 { font-family: "Playfair Display", serif; margin: 0; font-size: 28px; letter-spacing: 3px; }
                .order-info { background: white; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .order-number { font-size: 18px; color: #004e92; font-weight: bold; }
                .customer-details { background: #f0f0f0; padding: 15px; margin: 15px 0; border-radius: 5px; }
                table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                th { background: #004e92; color: white; padding: 10px; text-align: left; }
                td { padding: 10px; border-bottom: 1px solid #ddd; vertical-align: middle; }
                .product-image { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; margin-right: 10px; }
                .product-info { display: flex; align-items: center; }
                .product-details { flex: 1; }
                .product-name { font-weight: bold; margin-bottom: 3px; }
                .product-description { font-size: 12px; color: #666; font-style: italic; margin-top: 3px; line-height: 1.4; }
                .total-row { font-weight: bold; background: #e0e0e0; }
                .badge { background: #004e92; color: white; padding: 5px 10px; border-radius: 3px; display: inline-block; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>ARTISH.</h1>
                </div>
                
                <div class="order-info">
                    <h2>New Order Alert</h2>
                    <p><strong>Order Number:</strong> <span class="order-number">#ART-' . $order_number . '</span></p>
                    <p><strong>Order Date:</strong> ' . $order_date . '</p>
                    <p><strong>Payment Status:</strong> <span class="badge">Paid via PayPal</span></p>
                </div>
                
                <div class="customer-details">
                    <h3>Customer Information</h3>
                    <p><strong>Name:</strong> ' . htmlspecialchars($order_details['username']) . '</p>
                    <p><strong>Email:</strong> ' . htmlspecialchars($order_details['email']) . '</p>
                </div>
                
                <div style="background: white; padding: 20px; border-radius: 5px;">
                    <h3>Shipping Address</h3>
                    <p style="background: #f5f5f5; padding: 15px; border-radius: 5px;">' . nl2br(htmlspecialchars($order_details['shipping_address'])) . '</p>
                    <p><strong>Shipping Method:</strong> ' . htmlspecialchars($order_details['shipping_method']) . '</p>
                </div>
                
                <h3>Order Items</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>';
        
        $item_subtotal_sum = 0;
        foreach ($order_items as $item) {
            $line_total = $item['price'] * $item['quantity'];
            $item_subtotal_sum += $line_total;
            
            $product_details = getProductDetails($conn, $item['product_id']);
            $image_url = $product_details['image_url'];
            $description = $product_details['description'];
            
            $size_str = $item['size'] ? '<br><small>Size: ' . htmlspecialchars($item['size']) . '</small>' : '';
            $desc_html = $description ? '<div class="product-description">' . htmlspecialchars(substr($description, 0, 100)) . (strlen($description) > 100 ? '...' : '') . '</div>' : '';
            
            $htmlBody .= '
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="' . htmlspecialchars($image_url) . '" alt="' . htmlspecialchars($item['product_name']) . '" class="product-image" onerror="this.style.display=\'none\'">
                                    <div class="product-details">
                                        <div class="product-name">' . htmlspecialchars($item['product_name']) . '</div>
                                        ' . $desc_html . '
                                        ' . $size_str . '
                                    </div>
                                </div>
                            </td>
                            <td>' . $item['quantity'] . '</td>
                            <td>R' . number_format($line_total, 2) . '</td>
                        </tr>';
        }
        
        $delivery_fees = $grand_total - $item_subtotal_sum;

        $htmlBody .= '
                        <tr>
                            <td colspan="2" style="text-align: right;">Items Subtotal:</td>
                            <td>R' . number_format($item_subtotal_sum, 2) . '</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="text-align: right;">Delivery & Fees:</td>
                            <td>R' . number_format($delivery_fees, 2) . '</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="2" style="text-align: right;"><strong>Grand Total:</strong></td>
                            <td><strong style="color: #004e92;">R' . number_format($grand_total, 2) . '</strong></td>
                        </tr>
                    </tbody>
                </table>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="http://192.168.0.31/artish/admin.php?view_order=' . $order_id . '&tab=orders" style="background: #004e92; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">View Order in Admin Panel</a>
                </div>
            </div>
        </body>
        </html>';
        
        $mail->Body = $htmlBody;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Admin Email notification failed: " . $mail->ErrorInfo);
        return false;
    }
}

function sendCustomerNotification($conn, $order_details, $order_items, $order_id) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreplyartish@gmail.com';
        $mail->Password   = 'nrgvypczzahrbyfr'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->SMTPDebug  = 0; 
        
        $mail->setFrom('noreplyartish@gmail.com', 'Artish Store');
        $mail->addAddress($order_details['email'], $order_details['username']); 
        $mail->addReplyTo('noreplyartish@gmail.com', 'Artish Store');
        
        $mail->isHTML(true);
        $mail->Subject = 'Order Confirmation - #ART-' . str_pad($order_id, 5, '0', STR_PAD_LEFT);
        
        $order_number = str_pad($order_id, 5, '0', STR_PAD_LEFT);
        $order_date = date('F j, Y \a\t g:i A');
        $grand_total = $order_details['total_amount'];
        
        $base_url = 'http://192.168.0.31/artish/index.php';

        $htmlBody = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                @import url("https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap");
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9; }
                .header { background: #000; color: white; padding: 30px; text-align: center; }
                .logo-text { font-family: "Playfair Display", serif; font-size: 36px; font-weight: bold; letter-spacing: 4px; margin: 0; color: #ffffff; text-decoration: none; }
                .content { background: white; padding: 30px; margin: 20px 0; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
                .order-number { font-size: 18px; color: #004e92; font-weight: bold; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th { background: #004e92; color: white; padding: 12px; text-align: left; }
                td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: middle; }
                .product-image { width: 70px; height: 70px; object-fit: cover; border-radius: 8px; margin-right: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                .product-info { display: flex; align-items: center; }
                .product-details { flex: 1; }
                .product-name { font-weight: bold; font-size: 16px; color: #000; margin-bottom: 5px; }
                .product-description { font-size: 13px; color: #666; margin-bottom: 5px; line-height: 1.4; }
                .product-meta { font-size: 12px; color: #888; margin-top: 3px; }
                .total-row { background: #f9f9f9; }
                .grand-total-row { font-weight: bold; background: #f0f0f0; font-size: 1.1em; }
                .footer { text-align: center; margin-top: 30px; color: #888; font-size: 12px; }
                .shipping-box { background: #fcfcfc; padding: 20px; border-left: 4px solid #004e92; margin: 25px 0; border-radius: 0 8px 8px 0; }
                .track-button { display: inline-block; padding: 15px 25px; background-color: #004e92; color: #ffffff !important; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 class="logo-text">ARTISH.</h1>
                </div>
                <div class="content">
                    <h2 style="color: #000;">Thank you for your order, ' . htmlspecialchars($order_details['username']) . '!</h2>
                    <p>We have received your order successfully and we are now preparing your masterpiece.</p>
                    <p><strong>Order Number:</strong> <span class="order-number">#ART-' . $order_number . '</span></p>
                    <p><strong>Order Date:</strong> ' . $order_date . '</p>
                    
                    <div class="shipping-box">
                        <h3 style="margin-top: 0; color: #004e92;">Shipping Details</h3>
                        <p style="margin: 0 0 10px 0;"><strong>Address:</strong><br>' . nl2br(htmlspecialchars($order_details['shipping_address'])) . '</p>
                        <p style="margin: 0; color: #555;"><strong>Method:</strong> ' . htmlspecialchars($order_details['shipping_method']) . '</p>
                    </div>
                    
                    <h3 style="border-bottom: 2px solid #004e92; padding-bottom: 10px;">Order Summary</h3>
                    <table>
                        <thead>
                            <tr>
                                <th colspan="2">Product</th>
                                <th>Qty</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>';
        
        $item_subtotal_sum = 0;
        foreach ($order_items as $item) {
            $line_total = $item['price'] * $item['quantity'];
            $item_subtotal_sum += $line_total;
            
            $product_details = getProductDetails($conn, $item['product_id']);
            $image_url = $product_details['image_url'];
            $description = $product_details['description'];
            
            $size_str = $item['size'] ? '<div class="product-meta">Size: ' . htmlspecialchars($item['size']) . '</div>' : '';
            $desc_html = $description ? '<div class="product-description">' . htmlspecialchars($description) . '</div>' : '';
            
            $htmlBody .= '
                            <tr>
                                <td style="width: 85px;">
                                    <img src="' . htmlspecialchars($image_url) . '" alt="' . htmlspecialchars($item['product_name']) . '" class="product-image" onerror="this.style.display=\'none\'">
                                </td>
                                <td>
                                    <div class="product-details">
                                        <div class="product-name">' . htmlspecialchars($item['product_name']) . '</div>
                                        ' . $desc_html . '
                                        ' . $size_str . '
                                    </div>
                                </td>
                                <td>' . $item['quantity'] . '</td>
                                <td>R' . number_format($line_total, 2) . '</td>
                            </tr>';
        }
        
        $delivery_fees = $grand_total - $item_subtotal_sum;

        $htmlBody .= '
                            <tr class="total-row">
                                <td colspan="3" style="text-align: right; color: #555;">Subtotal:</td>
                                <td>R' . number_format($item_subtotal_sum, 2) . '</td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="3" style="text-align: right; color: #555;">Delivery Fee:</td>
                                <td>R' . number_format($delivery_fees, 2) . '</td>
                            </tr>
                            <tr class="grand-total-row">
                                <td colspan="3" style="text-align: right; color: #000;">Total Paid:</td>
                                <td style="color: #004e92; font-size: 1.2em;">R' . number_format($grand_total, 2) . '</td>
                            </tr>
                        </tbody>
                    </table>

                    <div style="text-align: center;">
                        <a href="' . $base_url . '" class="track-button">Continue Shopping</a>
                    </div>
                    
                    <div style="margin-top: 30px; padding: 20px; background: #f5f5f5; border-radius: 8px; text-align: center;">
                        <p style="margin: 0; font-style: italic; color: #555;">Each piece is crafted with precision and care. We\'ll notify you once your order ships.</p>
                    </div>
                    
                    <p style="margin-top: 30px;">If you have any questions about your order, simply reply to this email.</p>
                </div>
                <div class="footer">
                    &copy; ' . date('Y') . ' Artish Store. All rights reserved.<br>
                    Redefining luxury through geometric elegance.
                </div>
            </div>
        </body>
        </html>';
        
        $mail->Body = $htmlBody;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Customer Email notification failed: " . $mail->ErrorInfo);
        return false;
    }
}

// ==========================================
// PAYPAL CAPTURE & VERIFICATION LOGIC
// ==========================================

$order_id = 0;

// Step A: Robust Duplicate Prevention
$stmt_check = $conn->prepare("SELECT id FROM orders WHERE stripe_session_id = ?"); // We use stripe_session_id column for PayPal Token
$stmt_check->bind_param("s", $token);
$stmt_check->execute();
$res_check = $stmt_check->get_result();

if ($res_check->num_rows > 0) {
    // 1. Order already exists. Do not insert or email again.
    $existing_order = $res_check->fetch_assoc();
    $order_id = $existing_order['id'];
    $_SESSION['cart'] = []; 
} else {
    // 2. Order does NOT exist. Proceed with PayPal Capture.
    
    if (!isset($_SESSION['checkout_data'])) {
        header("Location: cart.php?error=session_expired");
        exit();
    }

    $data = $_SESSION['checkout_data'];

    // Authenticate with PayPal
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_BASE_URL . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ":" . PAYPAL_SECRET);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");

    $auth_result = curl_exec($ch);
    $access_token = json_decode($auth_result, true)['access_token'] ?? '';
    curl_close($ch);

    if (empty($access_token)) {
        error_log("PayPal Auth Failed during Capture.");
        header("Location: cart.php?error=verification_failed");
        exit();
    }

    // Capture the Order Funds
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_BASE_URL . "/v2/checkout/orders/$token/capture");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $access_token"
    ]);

    $capture_result = curl_exec($ch);
    $capture_response = json_decode($capture_result, true);
    curl_close($ch);

    // Verify PayPal successfully captured the payment
    if (!isset($capture_response['status']) || $capture_response['status'] !== 'COMPLETED') {
        error_log("PayPal Capture Failed: " . json_encode($capture_response));
        header("Location: cart.php?error=payment_failed");
        exit();
    }
    
    // Everything is paid! Let's save to Database
    $conn->begin_transaction();

    try {
        // A. Insert Order (using ZAR final_total from session)
        // CHANGED STATUS FROM 'Paid' TO 'Pending' HERE
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, order_date, stripe_session_id) VALUES (?, ?, 'Pending', NOW(), ?)");
        $stmt->bind_param("ids", $data['user_id'], $data['final_total'], $token);
        $stmt->execute();
        $order_id = $conn->insert_id;

        // B. Insert Details
        $stmt_d = $conn->prepare("INSERT INTO order_details (order_id, shipping_address, shipping_method) VALUES (?, ?, ?)");
        $stmt_d->bind_param("iss", $order_id, $data['full_address'], $data['shipping_method']);
        $stmt_d->execute();

        // C. Insert Items and Deduct Stock
        $order_items = [];
        $stmt_i = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, size, quantity, price) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_stock = $conn->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");
        
        foreach ($data['order_items'] as $item) {
            $stmt_i->bind_param("iissid", $order_id, $item['product_id'], $item['product_name'], $item['size'], $item['quantity'], $item['price']);
            $stmt_i->execute();
            
            $stmt_stock->bind_param("ii", $item['quantity'], $item['product_id']);
            $stmt_stock->execute();
            
            $order_items[] = $item;
        }

        // D. Admin Notification
        $notification_message = "New order #ART-" . str_pad($order_id, 5, '0', STR_PAD_LEFT) . " received. Total: R" . number_format($data['final_total'], 2);
        $notif_stmt = $conn->prepare("INSERT INTO admin_notifications (order_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
        $notif_stmt->bind_param("is", $order_id, $notification_message);
        $notif_stmt->execute();

        $conn->commit();
        
        // Fetch comprehensive data for Emails
        $order_info_query = $conn->prepare("SELECT o.*, u.username, u.email, od.shipping_address, od.shipping_method 
                                            FROM orders o JOIN users u ON o.user_id = u.id 
                                            LEFT JOIN order_details od ON o.id = od.order_id WHERE o.id = ?");
        $order_info_query->bind_param("i", $order_id);
        $order_info_query->execute();
        $order_details = $order_info_query->get_result()->fetch_assoc();
        
        // Trigger Emails
        sendAdminNotification($conn, $order_details, $order_items, $order_id);
        sendCustomerNotification($conn, $order_details, $order_items, $order_id);
        
        // Clean up session
        $_SESSION['cart'] = [];
        unset($_SESSION['checkout_data']);

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error creating order: " . $e->getMessage());
        die("Error creating order: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Order Confirmed | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .success-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; background: radial-gradient(circle at center, #1a1a1a 0%, #0a0a0a 100%); }
        .success-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px; padding: 60px 40px; text-align: center; max-width: 550px; width: 100%; box-shadow: 0 25px 50px rgba(0,0,0,0.5); animation: fadeInScale 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        @keyframes fadeInScale { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
        .success-icon-animated { width: 100px; height: 100px; background: var(--accent-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; font-size: 3rem; color: white; box-shadow: 0 0 30px rgba(0, 78, 146, 0.4); position: relative; }
        .order-badge { display: inline-block; background: rgba(0, 78, 146, 0.15); color: var(--accent-blue); padding: 8px 20px; border-radius: 30px; font-weight: 600; letter-spacing: 2px; margin: 20px 0; border: 1px solid rgba(0, 78, 146, 0.3); }
        .success-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 40px; }
        .btn-artish { padding: 16px 20px; text-decoration: none; text-transform: uppercase; letter-spacing: 2px; font-size: 0.8rem; font-weight: 600; transition: all 0.3s ease; border-radius: 12px; }
        .btn-primary { background: var(--accent-blue); color: white; border: 1px solid var(--accent-blue); }
        .btn-secondary { background: transparent; color: white; border: 1px solid rgba(255,255,255,0.2); }
        .btn-artish:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.3); }
        @media screen and (max-width: 480px) { .success-card { padding: 40px 25px; } .success-actions { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<header>
    <nav>
        <a href="dashboard.php" class="logo">ARTISH.</a>
    </nav>
</header>

<div class="success-wrapper">
    <div class="success-card">
        <div class="success-icon-animated"><i class="fas fa-check"></i></div>
        <h1 class="section-title" style="left: 0; transform: none; margin-bottom: 10px;">PAYMENT SUCCESSFUL</h1>
        <p style="color: #ccc; font-size: 1.1rem; font-family: var(--font-body);">Your masterpiece is on its way.</p>
        
        <div class="order-badge">
            ORDER #ART-<?php echo str_pad($order_id, 5, '0', STR_PAD_LEFT); ?>
        </div>
        
        <p style="color: #888; line-height: 1.6; margin: 0 auto; max-width: 400px;">
            Thank you for choosing Artish. We've sent a confirmation email to you with all the details.
        </p>
        
        <div class="success-actions">
            <a href="profile.php" class="btn-artish btn-primary">View Order</a>
            <a href="dashboard.php" class="btn-artish btn-secondary">Continue Shopping</a>
        </div>
    </div>
</div>

</body>
</html>