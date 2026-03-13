<?php
session_start();

// --- Security Checks ---
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (!isset($_SESSION['email']) || $_SESSION['email'] != 'notthenormalone26@gmail.com') {
    unset($_SESSION['is_admin']);
    $_SESSION['error'] = "Admin access denied.";
    header("Location: index.php"); exit();
}
$_SESSION['is_admin'] = 1;
include 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;
require_once $_SERVER['DOCUMENT_ROOT'] . '/Artish/vendor/autoload.php';

// ─────────────────────────────────────────────────────────────
// MAILER HELPER — reusable SMTP setup
// ─────────────────────────────────────────────────────────────
function makeMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreplyartish@gmail.com';
    $mail->Password   = 'nrgvypczzahrbyfr';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->SMTPDebug  = 0;
    $mail->setFrom('noreplyartish@gmail.com', 'Artish.');
    $mail->addReplyTo('noreplyartish@gmail.com', 'Artish.');
    return $mail;
}

// ─────────────────────────────────────────────────────────────
// DELIVERY EMAIL
// ─────────────────────────────────────────────────────────────
function sendDeliveryNotification($order_id, $customer_email, $customer_name) {
    try {
        $mail = makeMailer();
        $mail->addAddress($customer_email, $customer_name);
        $mail->isHTML(true);
        $mail->Subject = 'Your Artish. Order Has Been Delivered!';
        $order_number  = str_pad($order_id, 5, '0', STR_PAD_LEFT);
        $delivery_date = date('F j, Y');

        $mail->Body = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Your Order Has Arrived</title></head>
<body style="margin:0;padding:0;background-color:#0a0a0a;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#0a0a0a;padding:40px 20px;"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;background-color:#111111;border:1px solid rgba(0,78,146,0.3);border-radius:4px;overflow:hidden;">
<tr><td style="background-color:#0a0a0a;border-bottom:2px solid #004e92;padding:44px 40px;text-align:center;">
  <p style="margin:0 0 6px 0;font-size:11px;letter-spacing:5px;text-transform:uppercase;color:#004e92;font-family:Arial,sans-serif;">Not The Normal Art</p>
  <h1 style="margin:0;font-family:Georgia,serif;font-size:44px;font-weight:700;letter-spacing:10px;color:#ffffff;">ARTISH.</h1>
  <div style="width:40px;height:2px;background:#004e92;margin:16px auto 0;"></div>
</td></tr>
<tr><td style="padding:50px 40px 30px;text-align:center;">
  <table cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 28px;">
    <tr><td width="72" height="72" align="center" valign="middle" style="width:72px;height:72px;background:rgba(0,78,146,0.12);border:1px solid rgba(0,78,146,0.35);border-radius:50%;">
      <span style="font-size:32px;color:#ffffff;font-weight:700;">&#10003;</span>
    </td></tr>
  </table>
  <h2 style="margin:0 0 10px;font-family:Georgia,serif;font-size:28px;font-weight:700;letter-spacing:2px;color:#ffffff;">Your Order Has Arrived.</h2>
  <p style="margin:0;font-size:13px;letter-spacing:3px;text-transform:uppercase;color:#004e92;">Successfully Delivered</p>
</td></tr>
<tr><td style="padding:0 40px 30px;">
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:rgba(0,78,146,0.07);border:1px solid rgba(0,78,146,0.2);border-left:3px solid #004e92;border-radius:4px;padding:28px 30px;">
    <tr><td>
      <h3 style="margin:0 0 12px;font-family:Georgia,serif;font-size:20px;color:#ffffff;font-weight:700;">Hello, ' . htmlspecialchars($customer_name) . '.</h3>
      <p style="margin:0;font-size:14px;line-height:1.9;color:#aaaaaa;">Your Artish order has been successfully delivered. We hope your new piece brings as much joy to your world as it did to ours creating it. Every item is crafted with intention — thank you for trusting us with your space.</p>
    </td></tr>
  </table>
</td></tr>
<tr><td style="padding:0 40px 30px;">
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:16px;">
    <tr><td style="padding:16px 20px;background:#0a0a0a;border:1px solid rgba(255,255,255,0.06);border-radius:4px;">
      <p style="margin:0;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;font-weight:700;">Order Number</p>
      <p style="margin:4px 0 0;font-family:Georgia,serif;font-size:18px;color:#ffffff;font-weight:700;">#ART-' . $order_number . '</p>
    </td></tr>
  </table>
  <table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
      <td width="48%" style="padding:20px;background:#0a0a0a;border:1px solid rgba(255,255,255,0.06);border-radius:4px;vertical-align:top;">
        <p style="margin:0 0 6px;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;font-weight:700;">Delivery Date</p>
        <p style="margin:0;font-size:15px;color:#ffffff;font-weight:600;">' . $delivery_date . '</p>
      </td>
      <td width="4%"></td>
      <td width="48%" style="padding:20px;background:#0a0a0a;border:1px solid rgba(255,255,255,0.06);border-radius:4px;vertical-align:top;">
        <p style="margin:0 0 6px;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;font-weight:700;">Status</p>
        <p style="margin:0;font-size:15px;color:#ffffff;font-weight:600;">&#10003; Delivered</p>
      </td>
    </tr>
  </table>
</td></tr>
<tr><td style="padding:0 40px 30px;"><div style="height:1px;background:rgba(255,255,255,0.06);"></div></td></tr>
<tr><td style="padding:0 40px 36px;text-align:center;">
  <p style="margin:0 0 6px;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#555555;">A note from us</p>
  <p style="margin:0;font-family:Georgia,serif;font-size:17px;font-style:italic;line-height:1.8;color:#cccccc;">&ldquo;Art is not what you see, but what you make others see.&rdquo;</p>
  <p style="margin:10px 0 0;font-size:11px;letter-spacing:2px;color:#555555;text-transform:uppercase;">— Artish.</p>
</td></tr>
<tr><td style="padding:0 40px 50px;">
  <table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr><td style="padding-bottom:12px;">
      <a href="https://artish.co.za/profile.php" style="display:block;padding:16px 20px;background:#004e92;color:#ffffff;text-decoration:none;text-align:center;font-size:11px;letter-spacing:3px;text-transform:uppercase;font-weight:700;border-radius:4px;">View Order Details</a>
    </td></tr>
    <tr><td>
      <a href="https://artish.co.za/dashboard.php" style="display:block;padding:16px 20px;background:transparent;color:#004e92;text-decoration:none;text-align:center;font-size:11px;letter-spacing:3px;text-transform:uppercase;font-weight:700;border-radius:4px;border:1px solid #004e92;">Shop New Arrivals</a>
    </td></tr>
  </table>
</td></tr>
<tr><td style="padding:0 40px 44px;text-align:center;border-top:1px solid rgba(255,255,255,0.06);">
  <p style="margin:32px 0 6px;font-size:12px;color:#555555;letter-spacing:1px;">With love,</p>
  <p style="margin:0;font-family:Georgia,serif;font-size:28px;font-weight:700;letter-spacing:8px;color:#ffffff;">ARTISH.</p>
  <p style="margin:8px 0 0;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;">Not The Normal Art</p>
</td></tr>
<tr><td style="background-color:#0a0a0a;border-top:1px solid rgba(255,255,255,0.06);padding:24px 40px;text-align:center;">
  <p style="margin:0 0 6px;font-size:11px;color:#444444;letter-spacing:1px;">&copy; ' . date("Y") . ' Artish. &mdash; Johannesburg, South Africa</p>
  <p style="margin:0;font-size:11px;color:#333333;">This email was sent to ' . htmlspecialchars($customer_email) . '</p>
</td></tr>
</table></td></tr></table></body></html>';

        $mail->AltBody = "ARTISH.\n\nHello $customer_name,\n\nYour order #ART-$order_number has been delivered on $delivery_date.\n\nThank you for shopping with Artish.\n\nWith love,\nArtish.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Delivery email failed: " . $e->getMessage());
        return false;
    }
}

// ─────────────────────────────────────────────────────────────
// BROADCAST EMAIL TO ALL NEWSLETTER SUBSCRIBERS
// ─────────────────────────────────────────────────────────────
function sendNewsletterBroadcast($conn, $subject, $headline, $body_html, $product_name, $product_price, $product_image, $cta_url) {
    $result = $conn->query("SELECT name, email FROM newsletter_subscribers ORDER BY created_at ASC");
    if (!$result || $result->num_rows === 0) return ['sent' => 0, 'failed' => 0];

    $sent = 0; $failed = 0;
    while ($sub = $result->fetch_assoc()) {
        try {
            $mail = makeMailer();
            $mail->addAddress($sub['email'], $sub['name']);
            $mail->isHTML(true);
            $mail->Subject = $subject;

            $img_block = $product_image
                ? '<tr><td style="padding:0 40px 28px;"><img src="' . htmlspecialchars($product_image) . '" alt="' . htmlspecialchars($product_name) . '" style="width:100%;max-height:380px;object-fit:cover;border-radius:4px;display:block;border:1px solid rgba(0,78,146,0.2);"></td></tr>'
                : '';

            $price_block = $product_price
                ? '<p style="margin:0 0 20px;font-family:Georgia,serif;font-size:32px;font-weight:700;color:#004e92;">R' . htmlspecialchars($product_price) . '</p>'
                : '';

            $mail->Body = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:0;background-color:#0a0a0a;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#0a0a0a;padding:40px 20px;"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;background-color:#111111;border:1px solid rgba(0,78,146,0.3);border-radius:4px;overflow:hidden;">

<!-- HEADER -->
<tr><td style="background-color:#0a0a0a;border-bottom:2px solid #004e92;padding:44px 40px;text-align:center;">
  <p style="margin:0 0 6px;font-size:11px;letter-spacing:5px;text-transform:uppercase;color:#004e92;">Not The Normal Art</p>
  <h1 style="margin:0;font-family:Georgia,serif;font-size:44px;font-weight:700;letter-spacing:10px;color:#ffffff;">ARTISH.</h1>
  <div style="width:40px;height:2px;background:#004e92;margin:16px auto 0;"></div>
</td></tr>

<!-- SUBSCRIBER GREETING -->
<tr><td style="padding:40px 40px 24px;text-align:center;">
  <p style="margin:0 0 8px;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#004e92;">Inner Circle Drop</p>
  <h2 style="margin:0;font-family:Georgia,serif;font-size:30px;font-weight:700;letter-spacing:2px;color:#ffffff;">' . htmlspecialchars($headline) . '</h2>
  <p style="margin:16px 0 0;font-size:13px;color:#888888;letter-spacing:1px;">Hi ' . htmlspecialchars($sub['name']) . ', here\'s something made just for you.</p>
</td></tr>

<!-- PRODUCT IMAGE -->
' . $img_block . '

<!-- PRODUCT DETAILS -->
<tr><td style="padding:0 40px 30px;">
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:rgba(0,78,146,0.07);border:1px solid rgba(0,78,146,0.2);border-left:3px solid #004e92;border-radius:4px;padding:28px 30px;">
    <tr><td>
      <p style="margin:0 0 8px;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;font-weight:700;">New Drop</p>
      <h3 style="margin:0 0 12px;font-family:Georgia,serif;font-size:22px;color:#ffffff;font-weight:700;">' . htmlspecialchars($product_name) . '</h3>
      ' . $price_block . '
      <p style="margin:0;font-size:14px;line-height:1.9;color:#aaaaaa;">' . $body_html . '</p>
    </td></tr>
  </table>
</td></tr>

<!-- CTA BUTTON -->
<tr><td style="padding:0 40px 50px;text-align:center;">
  <a href="' . htmlspecialchars($cta_url) . '" style="display:inline-block;padding:18px 48px;background:#004e92;color:#ffffff;text-decoration:none;font-size:11px;letter-spacing:3px;text-transform:uppercase;font-weight:700;border-radius:4px;">Shop Now</a>
</td></tr>

<!-- DIVIDER -->
<tr><td style="padding:0 40px 30px;"><div style="height:1px;background:rgba(255,255,255,0.06);"></div></td></tr>

<!-- SIGNATURE -->
<tr><td style="padding:0 40px 44px;text-align:center;">
  <p style="margin:0 0 6px;font-size:12px;color:#555555;letter-spacing:1px;">With love,</p>
  <p style="margin:0;font-family:Georgia,serif;font-size:28px;font-weight:700;letter-spacing:8px;color:#ffffff;">ARTISH.</p>
  <p style="margin:8px 0 0;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#004e92;">Not The Normal Art</p>
</td></tr>

<!-- FOOTER -->
<tr><td style="background-color:#0a0a0a;border-top:1px solid rgba(255,255,255,0.06);padding:24px 40px;text-align:center;">
  <p style="margin:0 0 6px;font-size:11px;color:#444444;">&copy; ' . date("Y") . ' Artish. &mdash; Johannesburg, South Africa</p>
  <p style="margin:0;font-size:10px;color:#333333;">Sent to ' . htmlspecialchars($sub['email']) . ' &mdash; You\'re part of the Artish inner circle.</p>
</td></tr>

</table></td></tr></table></body></html>';

            $mail->AltBody = "ARTISH. — $headline\n\n$product_name\n\n$body_html\n\nShop now: $cta_url\n\nWith love,\nArtish.";
            $mail->send();
            $sent++;
        } catch (Exception $e) {
            $failed++;
            error_log("Broadcast failed for {$sub['email']}: " . $e->getMessage());
        }
        $mail->clearAddresses();
    }
    return ['sent' => $sent, 'failed' => $failed];
}

// ─────────────────────────────────────────────────────────────
// VARIABLES
// ─────────────────────────────────────────────────────────────
$edit_mode   = false;
$edit_data   = [];
$active_tab  = 'dashboard';

// ─────────────────────────────────────────────────────────────
// HANDLE POST
// ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1. Save product
    if (isset($_POST['save_product'])) {
        $name          = $conn->real_escape_string($_POST['name']);
        $price         = $conn->real_escape_string($_POST['price']);
        $category      = $conn->real_escape_string($_POST['category']);
        $description   = $conn->real_escape_string($_POST['description']);
        $has_sizes     = isset($_POST['has_sizes']) ? 1 : 0;
        $size_category = isset($_POST['size_category']) ? $conn->real_escape_string($_POST['size_category']) : 'none';
        $stock_quantity= isset($_POST['stock_quantity']) ? intval($_POST['stock_quantity']) : 0;

        $all_sizes_map = [
            'mens_top'    => ['XS','S','M','L','XL','XXL','XXXL'],
            'womens_top'  => ['XS','S','M','L','XL','XXL','XXXL'],
            'mens_bottom' => ['28','30','32','34','36','38','40','42'],
            'womens_bottom'=> ['28','30','32','34','36','38','40','42'],
            'traditional' => ['Small Cut','Medium Cut','Large Cut','Custom'],
        ];

        if (!empty($_POST['product_id'])) {
            $id  = intval($_POST['product_id']);
            $sql = "UPDATE products SET name='$name', price='$price', category='$category', description='$description', has_sizes='$has_sizes', size_category='$size_category', stock_quantity='$stock_quantity' WHERE id=$id";
            if ($conn->query($sql)) {
                $success_msg = "Product updated successfully!";
                if (isset($_FILES["product_image"]["name"]) && $_FILES["product_image"]["name"] != '') {
                    $target_dir = "uploads/";
                    $ext = strtolower(pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION));
                    $new_fn = time() . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_dir . $new_fn))
                        $conn->query("UPDATE products SET image_url='{$target_dir}{$new_fn}' WHERE id=$id");
                }
                if ($has_sizes == 1) {
                    $conn->query("DELETE FROM product_sizes WHERE product_id = $id");
                    $all_sizes = $all_sizes_map[$size_category] ?? ['Standard'];
                    $stmt = $conn->prepare("INSERT INTO product_sizes (product_id, size_name, is_available) VALUES (?, ?, ?)");
                    foreach ($all_sizes as $sn) {
                        $ia = isset($_POST['size_available'][$sn]) ? 1 : 0;
                        $stmt->bind_param("isi", $id, $sn, $ia); $stmt->execute();
                    }
                }
            } else $error_msg = "Update Error: " . $conn->error;
            $active_tab = 'products';
        } else {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            if (isset($_FILES["product_image"]["name"]) && $_FILES["product_image"]["name"] != '') {
                $ext = strtolower(pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION));
                $new_fn = time() . '_' . uniqid() . '.' . $ext;
                $target_file = $target_dir . $new_fn;
                if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
                    $sql = "INSERT INTO products (name, price, category, description, image_url, has_sizes, size_category, stock_quantity) VALUES ('$name', '$price', '$category', '$description', '$target_file', '$has_sizes', '$size_category', '$stock_quantity')";
                    if ($conn->query($sql)) {
                        $new_id = $conn->insert_id;
                        $success_msg = "Product added successfully!";
                        if ($has_sizes == 1) {
                            $all_sizes = $all_sizes_map[$size_category] ?? ['Standard'];
                            $stmt = $conn->prepare("INSERT INTO product_sizes (product_id, size_name, is_available) VALUES (?, ?, 1)");
                            foreach ($all_sizes as $sn) { $stmt->bind_param("is", $new_id, $sn); $stmt->execute(); }
                        }
                    } else $error_msg = "Database Error: " . $conn->error;
                } else $error_msg = "Failed to upload image.";
            } else $error_msg = "Please select an image.";
            $active_tab = 'add-product';
        }
    }

    // 2. Add slide
    if (isset($_POST['add_slide'])) {
        $title    = $conn->real_escape_string($_POST['slide_title']);
        $subtitle = $conn->real_escape_string($_POST['slide_subtitle']);
        $target_dir = "uploads/slider/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        if (isset($_FILES["slide_image"]["name"]) && $_FILES["slide_image"]["name"] != '') {
            $ext = strtolower(pathinfo($_FILES["slide_image"]["name"], PATHINFO_EXTENSION));
            $new_fn = 'slide_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES["slide_image"]["tmp_name"], $target_dir . $new_fn)) {
                if ($conn->query("INSERT INTO slider_images (title, subtitle, image_url) VALUES ('$title', '$subtitle', '{$target_dir}{$new_fn}')"))
                    $success_msg = "Advert added to slider!";
            }
        }
        $active_tab = 'slider';
    }

    // 3. Delete product
    if (isset($_POST['delete_product'])) {
        $conn->query("DELETE FROM products WHERE id = " . intval($_POST['product_id']));
        $success_msg = "Product deleted."; $active_tab = 'products';
    }

    // 4. Delete user
    if (isset($_POST['delete_user'])) {
        $conn->query("DELETE FROM users WHERE id = " . intval($_POST['user_id']));
        $success_msg = "User removed."; $active_tab = 'users';
    }

    // 5. Delete slide
    if (isset($_POST['delete_slide'])) {
        $conn->query("DELETE FROM slider_images WHERE id = " . intval($_POST['slide_id']));
        $success_msg = "Slide removed."; $active_tab = 'slider';
    }

    // 6. Clear archive (only Delivered/Cancelled)
    if (isset($_POST['clear_archive'])) {
        $conn->query("DELETE FROM orders WHERE status IN ('Delivered','Cancelled')");
        $success_msg = "Archive cleared."; $active_tab = 'archive';
    }

    // 7. Update order status — archive on Delivered/Cancelled
    if (isset($_POST['update_status'])) {
        $order_id = intval($_POST['order_id']);
        $status   = $conn->real_escape_string($_POST['status']);
        $status_check   = $conn->query("SELECT status FROM orders WHERE id = $order_id");
        $current_status = $status_check->fetch_assoc()['status'];

        if ($conn->query("UPDATE orders SET status = '$status' WHERE id = $order_id")) {
            if ($status == 'Delivered' && $current_status != 'Delivered') {
                $oq = $conn->prepare("SELECT o.id, u.email, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
                $oq->bind_param("i", $order_id); $oq->execute();
                $od = $oq->get_result()->fetch_assoc();
                if ($od) {
                    $email_sent = sendDeliveryNotification($od['id'], $od['email'], $od['username']);
                    $success_msg = "Order #$order_id → Delivered." . ($email_sent ? " Email sent to customer." : " (Email failed)");
                } else $success_msg = "Order #$order_id → Delivered.";
            } else {
                $success_msg = "Order #$order_id → $status.";
            }
        } else $error_msg = "Error: " . $conn->error;
        $active_tab = 'orders';
    }

    // 8. Delete newsletter subscriber
    if (isset($_POST['delete_subscriber'])) {
        $conn->query("DELETE FROM newsletter_subscribers WHERE id = " . intval($_POST['subscriber_id']));
        $success_msg = "Subscriber removed."; $active_tab = 'newsletter';
    }

    // 9. Send newsletter broadcast
    if (isset($_POST['send_broadcast'])) {
        $subject       = trim($_POST['broadcast_subject']);
        $headline      = trim($_POST['broadcast_headline']);
        $body_text     = trim($_POST['broadcast_body']);
        $product_name  = trim($_POST['broadcast_product_name']);
        $product_price = trim($_POST['broadcast_product_price']);
        $cta_url       = trim($_POST['broadcast_cta_url']) ?: 'https://artish.co.za/dashboard.php';
        $product_image = '';

        // Handle optional product image upload for broadcast
        if (isset($_FILES['broadcast_image']['name']) && $_FILES['broadcast_image']['name'] != '') {
            $target_dir = "uploads/broadcast/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['broadcast_image']['name'], PATHINFO_EXTENSION));
            $new_fn = 'broadcast_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['broadcast_image']['tmp_name'], $target_dir . $new_fn))
                $product_image = 'https://artish.co.za/' . $target_dir . $new_fn;
        }

        if ($subject && $headline && $product_name) {
            $result = sendNewsletterBroadcast($conn, $subject, $headline, nl2br(htmlspecialchars($body_text)), $product_name, $product_price, $product_image, $cta_url);
            $success_msg = "Broadcast sent to {$result['sent']} subscriber(s)." . ($result['failed'] > 0 ? " {$result['failed']} failed." : "");
        } else {
            $error_msg = "Please fill in Subject, Headline and Product Name.";
        }
        $active_tab = 'newsletter';
    }
}

// ─────────────────────────────────────────────────────────────
// EDIT REQUEST
// ─────────────────────────────────────────────────────────────
if (isset($_GET['edit_product'])) {
    $edit_id  = intval($_GET['edit_product']);
    $edit_res = $conn->query("SELECT * FROM products WHERE id = $edit_id");
    if ($edit_res->num_rows > 0) { $edit_data = $edit_res->fetch_assoc(); $edit_mode = true; $active_tab = 'add-product'; }
}

// ─────────────────────────────────────────────────────────────
// VIEW ORDER DETAILS
// ─────────────────────────────────────────────────────────────
$view_order_details = null;
$view_order_items   = [];
if (isset($_GET['view_order'])) {
    $view_id   = intval($_GET['view_order']);
    $tab_param = isset($_GET['tab']) ? $_GET['tab'] : 'orders';
    $active_tab = $tab_param;
    $stmt_o = $conn->prepare("SELECT o.*, u.username, u.email, od.shipping_address FROM orders o JOIN users u ON o.user_id = u.id LEFT JOIN order_details od ON o.id = od.order_id WHERE o.id = ?");
    $stmt_o->bind_param("i", $view_id); $stmt_o->execute();
    $view_order_details = $stmt_o->get_result()->fetch_assoc();
    if ($view_order_details) {
        $stmt_i = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt_i->bind_param("i", $view_id); $stmt_i->execute();
        $view_order_items = $stmt_i->get_result();
    }
}

// ─────────────────────────────────────────────────────────────
// FETCH DATA
// ─────────────────────────────────────────────────────────────
$products_result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$users_result    = $conn->query("SELECT id, username, email, created_at FROM users ORDER BY created_at DESC");
$slider_result   = $conn->query("SELECT * FROM slider_images ORDER BY created_at DESC");

// Newsletter subscribers
$subscribers_result = $conn->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC");
$subscriber_count   = $subscribers_result ? $subscribers_result->num_rows : 0;

// ACTIVE orders — all except Delivered and Cancelled
$active_orders_sql = "SELECT o.*, u.username, u.email, od.shipping_address as address
                      FROM orders o 
                      JOIN users u ON o.user_id = u.id 
                      LEFT JOIN order_details od ON o.id = od.order_id
                      WHERE o.status NOT IN ('Delivered','Cancelled')
                      ORDER BY o.order_date DESC";
$active_orders_result = $conn->query($active_orders_sql);

// Revenue calc from active orders
$active_revenue = 0; $active_count = 0;
if ($active_orders_result && $active_orders_result->num_rows > 0) {
    while ($row = $active_orders_result->fetch_assoc()) { $active_revenue += $row['total_amount']; $active_count++; }
    $active_orders_result->data_seek(0);
}

// ARCHIVE — Delivered or Cancelled orders
$archive_orders_sql = "SELECT o.*, u.username, od.shipping_address as address
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       LEFT JOIN order_details od ON o.id = od.order_id
                       WHERE o.status IN ('Delivered','Cancelled')
                       ORDER BY o.order_date DESC";
$archive_orders_result = $conn->query($archive_orders_sql);

// Sizes for edit mode
$available_sizes = [];
if ($edit_mode) {
    $sq = $conn->prepare("SELECT size_name, is_available FROM product_sizes WHERE product_id = ?");
    $sq->bind_param("i", $edit_data['id']); $sq->execute();
    $sr = $sq->get_result();
    while ($srow = $sr->fetch_assoc()) $available_sizes[$srow['size_name']] = $srow['is_available'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Admin Panel | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-container { padding-bottom: 5rem; max-width: 1400px; margin: 0 auto; }
        .admin-tabs { display: flex; gap: 1rem; margin-bottom: 2rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 1rem; flex-wrap: wrap; justify-content: center; }
        .admin-tab-btn { background: rgba(255,255,255,0.05); border: 1px solid transparent; color: #aaa; font-family: var(--font-body); font-size: 0.85rem; padding: 0.8rem 1.5rem; cursor: pointer; letter-spacing: 1px; text-transform: uppercase; transition: all 0.3s ease; border-radius: 4px; }
        .admin-tab-btn:hover { background: rgba(255,255,255,0.1); color: white; }
        .admin-tab-btn.active { background: var(--accent-blue); color: white; border-color: var(--accent-blue); }
        .admin-section { display: none; animation: fadeInUp 0.5s ease; padding: 0 1rem; }
        .admin-section.active { display: block; }
        .admin-card { background: #0f0f0f; border: 1px solid rgba(255,255,255,0.1); padding: 2rem; margin-bottom: 2rem; border-radius: 8px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 3rem; padding: 0 1rem; }
        .stat-card { background: #0f0f0f; border: 1px solid rgba(255,255,255,0.1); padding: 2rem 1.5rem; text-align: center; border-radius: 8px; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); border-color: var(--accent-blue); }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: var(--accent-blue); display: block; margin-bottom: 0.5rem; }
        .stat-label { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; color: #aaa; }
        .admin-form .form-row { display: flex; gap: 1.5rem; margin-bottom: 1.5rem; }
        .admin-form .form-group { flex: 1; display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem; }
        .admin-form label { color: #ccc; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; }
        .admin-form input, .admin-form select, .admin-form textarea { background: #050505; color: white; border: 1px solid #333; padding: 12px; font-family: var(--font-body); border-radius: 4px; }
        .admin-form input:focus, .admin-form textarea:focus { border-color: var(--accent-blue); outline: none; }
        .admin-table-wrapper { overflow-x: auto; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; margin-top: 1rem; }
        .admin-table { width: 100%; border-collapse: collapse; background: #0f0f0f; min-width: 900px; }
        .admin-table th, .admin-table td { padding: 1rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05); white-space: nowrap; }
        .admin-table th { background: rgba(255,255,255,0.02); color: var(--accent-blue); font-family: var(--font-title); letter-spacing: 1px; }
        .table-img, .slider-preview-img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .slider-preview-img { width: 120px; height: 60px; }
        .status-badge { padding: 4px 10px; border-radius: 4px; font-size: 0.75rem; text-transform: uppercase; font-weight: 600; }
        .status-badge.pending { background: rgba(255,165,0,0.2); color: orange; }
        .status-badge.processing { background: rgba(0,123,255,0.2); color: #007bff; }
        .status-badge.shipped { background: rgba(138,43,226,0.2); color: blueviolet; }
        .status-badge.delivered { background: rgba(0,255,0,0.2); color: lime; }
        .status-badge.cancelled { background: rgba(255,0,0,0.2); color: red; }
        .image-preview-container { margin-top: 0.5rem; width: 100%; height: 200px; border: 2px dashed #333; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #050505; border-radius: 8px; }
        .preview-img-display { width: 100%; height: 100%; object-fit: contain; display: none; }
        .action-btn { border: none; background: none; cursor: pointer; font-weight: 600; font-size: 0.8rem; margin-right: 10px; text-decoration: none; display: inline-block; }
        .btn-edit { color: var(--accent-blue); }
        .btn-delete { color: #ff4444; }
        .btn-view { color: #00d9ff; border: 1px solid rgba(0,217,255,0.3); padding: 4px 8px; border-radius: 4px; transition: 0.3s; }
        .btn-view:hover { background: rgba(0,217,255,0.1); }
        .detail-view-panel { background: #1a1a1a; padding: 20px; border-left: 5px solid var(--accent-blue); margin-bottom: 20px; border-radius: 4px; position: relative; }
        .detail-view-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; flex-wrap: wrap; gap: 10px; }
        .close-detail { color: #888; text-decoration: none; font-size: 1.2rem; }
        .close-detail:hover { color: white; }
        /* Newsletter section */
        .subscriber-count-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(0,78,146,0.15); border: 1px solid rgba(0,78,146,0.35); color: #004e92; font-size: 0.78rem; letter-spacing: 2px; text-transform: uppercase; padding: 8px 18px; border-radius: 20px; font-weight: 600; margin-bottom: 1.5rem; }
        .broadcast-form { background: rgba(0,78,146,0.06); border: 1px solid rgba(0,78,146,0.2); border-radius: 8px; padding: 2rem; margin-bottom: 2rem; }
        .broadcast-form h3 { font-family: var(--font-title); font-size: 1.3rem; color: white; margin: 0 0 1.5rem; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 0.8rem; }
        @media screen and (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2,1fr); gap:1rem; } .stat-number { font-size: 2rem; } .admin-card { padding: 1.5rem; } }
        @media screen and (max-width: 768px) { .admin-container { padding-top: calc(var(--header-height) + 1rem); } .dashboard-hero { height: 30vh; } .dashboard-hero .main-title { font-size: 2rem !important; } }
        @media screen and (max-width: 600px) {
            .stats-grid { grid-template-columns: 1fr; gap: 1rem; }
            .admin-tabs { gap: 0.5rem; padding: 0 0.5rem; }
            .admin-tab-btn { padding: 0.6rem 1rem; font-size: 0.75rem; flex: 1 1 calc(50% - 0.5rem); text-align: center; }
            .admin-form .form-row { flex-direction: column; gap: 0; }
            .admin-card { padding: 1rem; }
            .detail-view-header { flex-direction: column; }
            .admin-table td, .admin-table th { padding: 0.75rem; font-size: 0.8rem; }
            .status-badge { font-size: 0.7rem; padding: 3px 6px; }
            .action-btn { font-size: 0.7rem; margin-right: 5px; }
            .admin-table { min-width: 650px; }
            .admin-form input, .admin-form select, .admin-form textarea { font-size: 16px; }
            .image-preview-container { height: 150px; }
        }
        @media screen and (max-width: 400px) {
            .admin-tab-btn { flex: 1 1 100%; }
            .stat-card { padding: 1.5rem 1rem; }
            .admin-card { padding: 0.8rem; }
            .section-title { font-size: 1.5rem !important; }
        }
    </style>
</head>
<body>
<header>
    <nav>
        <a href="index.php" class="logo">ARTISH.</a>
        <ul class="nav-links">
            <li><a href="admin.php" class="active" style="color: var(--accent-blue);">ADMIN PANEL</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
        <div class="burger"><div class="line1"></div><div class="line2"></div><div class="line3"></div></div>
    </nav>
</header>

<div class="admin-container">
    <div class="dashboard-hero" style="height:40vh; background:url('images/home.jpg') center/cover; position:relative;">
        <div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);"></div>
        <div class="hero-content" style="position:relative;z-index:2;">
            <h1 class="main-title" style="font-size:3rem;">ADMIN PANEL</h1>
            <p class="slogan">MANAGE YOUR <span class="blue-accent">EMPIRE</span></p>
            <p style="color:#666;font-size:0.8rem;margin-top:5px;">Date: <?= date('d M Y') ?></p>
        </div>
    </div>

    <?php if(isset($success_msg)) echo "<div class='alert success' style='margin:1rem;padding:1rem;background:rgba(0,78,146,0.15);border:1px solid rgba(0,78,146,0.4);border-left:4px solid #004e92;border-radius:4px;color:#fff;'>$success_msg</div>"; ?>
    <?php if(isset($error_msg))   echo "<div class='alert error'   style='margin:1rem;padding:1rem;background:rgba(255,68,68,0.1);border:1px solid rgba(255,68,68,0.3);border-left:4px solid #ff4444;border-radius:4px;color:#ff4444;'>$error_msg</div>"; ?>

    <div class="admin-tabs">
        <button class="admin-tab-btn <?= ($active_tab=='dashboard')?'active':'' ?>" data-tab="dashboard">Dashboard</button>
        <button class="admin-tab-btn <?= ($active_tab=='orders')?'active':'' ?>" data-tab="orders">Orders</button>
        <button class="admin-tab-btn <?= ($active_tab=='archive')?'active':'' ?>" data-tab="archive">Archive</button>
        <button class="admin-tab-btn <?= ($active_tab=='products')?'active':'' ?>" data-tab="products">Inventory</button>
        <button class="admin-tab-btn <?= ($active_tab=='slider')?'active':'' ?>" data-tab="slider">Promotions</button>
        <button class="admin-tab-btn <?= ($active_tab=='newsletter')?'active':'' ?>" data-tab="newsletter">
            Newsletter <span style="background:#004e92;color:#fff;border-radius:10px;padding:1px 7px;font-size:0.7rem;margin-left:4px;"><?= $subscriber_count ?></span>
        </button>
        <button class="admin-tab-btn <?= ($active_tab=='users')?'active':'' ?>" data-tab="users">Users</button>
        <button class="admin-tab-btn <?= ($active_tab=='add-product')?'active':'' ?>" data-tab="add-product"><?= $edit_mode ? 'Edit Product' : 'Add Product' ?></button>
    </div>

    <!-- ── DASHBOARD ── -->
    <section id="dashboard" class="admin-section <?= ($active_tab=='dashboard')?'active':'' ?>">
        <div class="stats-grid">
            <div class="stat-card"><span class="stat-number"><?= $products_result->num_rows ?></span><span class="stat-label">Total Products</span></div>
            <div class="stat-card"><span class="stat-number"><?= $users_result->num_rows ?></span><span class="stat-label">Registered Users</span></div>
            <div class="stat-card"><span class="stat-number"><?= $active_count ?></span><span class="stat-label">Active Orders</span></div>
            <div class="stat-card"><span class="stat-number">R<?= number_format($active_revenue, 2) ?></span><span class="stat-label">Active Revenue</span></div>
        </div>
        <div class="stats-grid" style="grid-template-columns: repeat(2,1fr); max-width: 600px; margin: 0 auto 3rem;">
            <div class="stat-card"><span class="stat-number"><?= $subscriber_count ?></span><span class="stat-label">Newsletter Subscribers</span></div>
            <div class="stat-card"><span class="stat-number"><?= $archive_orders_result ? $archive_orders_result->num_rows : 0 ?></span><span class="stat-label">Archived Orders</span></div>
        </div>
    </section>

    <!-- ── ORDERS (Active only — stays until Delivered or Cancelled) ── -->
    <section id="orders" class="admin-section <?= ($active_tab=='orders')?'active':'' ?>">
        <div class="admin-card">
            <?php if ($view_order_details && $active_tab == 'orders'): ?>
            <div class="detail-view-panel" id="order-view">
                <div class="detail-view-header">
                    <div>
                        <h3 style="color:white;margin:0;">ORDER #<?= str_pad($view_order_details['id'],5,'0',STR_PAD_LEFT) ?> DETAILS</h3>
                        <p style="color:#aaa;font-size:0.9rem;margin-top:5px;">Customer: <?= htmlspecialchars($view_order_details['username']) ?> | Email: <?= htmlspecialchars($view_order_details['email']) ?></p>
                    </div>
                    <a href="admin.php?tab=orders" class="close-detail"><i class="fas fa-times"></i> Close</a>
                </div>
                <h4 style="color:var(--accent-blue);font-size:0.8rem;margin-bottom:10px;">ITEMS ORDERED</h4>
                <?php if($view_order_items && $view_order_items->num_rows > 0): ?>
                <div class="admin-table-wrapper" style="margin-bottom:20px;overflow-x:auto;">
                    <table class="admin-table" style="min-width:100%;background:rgba(0,0,0,0.2);">
                        <thead><tr><th style="width:80px;">Image</th><th>Product</th><th>Size</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                        <?php if(method_exists($view_order_items,'data_seek')) $view_order_items->data_seek(0); while($item = $view_order_items->fetch_assoc()):
                            $pq = $conn->prepare("SELECT image_url, description FROM products WHERE id = ?");
                            $pq->bind_param("i", $item['product_id']); $pq->execute();
                            $pd = $pq->get_result()->fetch_assoc();
                        ?>
                        <tr>
                            <td><?php if(!empty($pd['image_url'])): ?><img src="<?= htmlspecialchars($pd['image_url']) ?>" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #333;"><?php else: ?><div style="width:60px;height:60px;background:#333;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#666;font-size:10px;">No img</div><?php endif; ?></td>
                            <td><strong style="color:white;"><?= htmlspecialchars($item['product_name']) ?></strong><?php if(!empty($pd['description'])): ?><div style="font-size:11px;color:#aaa;margin-top:4px;max-width:250px;"><?= htmlspecialchars(substr($pd['description'],0,100)) . (strlen($pd['description'])>100?'...':'') ?></div><?php endif; ?></td>
                            <td><?= htmlspecialchars($item['size'] ?? '-') ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>R<?= number_format($item['price'],2) ?></td>
                            <td>R<?= number_format($item['price']*$item['quantity'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?><p style="color:#666;font-style:italic;margin-bottom:20px;">No items found.</p><?php endif; ?>
                <div style="background:rgba(255,255,255,0.05);padding:15px;border-radius:4px;">
                    <strong style="color:#ccc;display:block;font-size:0.8rem;margin-bottom:5px;">SHIPPING ADDRESS:</strong>
                    <p style="color:white;line-height:1.5;word-break:break-word;margin:0;"><?= nl2br(htmlspecialchars($view_order_details['shipping_address'] ?? 'Not provided')) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:10px;">
                <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin:0;">Active Orders</h2>
                <span style="color:#aaa;font-size:0.82rem;">Orders move to Archive when marked Delivered or Cancelled</span>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>Order ID</th><th>Customer</th><th>Details</th><th>Address</th><th>Amount</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
                    <tbody>
                    <?php if ($active_orders_result && $active_orders_result->num_rows > 0): while($order = $active_orders_result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= str_pad($order['id'],5,'0',STR_PAD_LEFT) ?></td>
                        <td style="font-weight:600;color:#fff;"><?= htmlspecialchars($order['username']) ?></td>
                        <td><a href="admin.php?view_order=<?= $order['id'] ?>&tab=orders#order-view" class="action-btn btn-view">View Items</a></td>
                        <td style="font-size:0.8rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;color:#aaa;"><?= htmlspecialchars($order['address'] ?? 'N/A') ?></td>
                        <td>R<?= number_format($order['total_amount'],2) ?></td>
                        <td><span class="status-badge <?= strtolower($order['status']) ?>"><?= $order['status'] ?></span></td>
                        <td style="color:#aaa;font-size:0.8rem;"><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                        <td>
                            <form method="POST" style="display:flex;gap:5px;flex-wrap:wrap;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" style="background:#050505;color:white;border:1px solid #444;padding:5px;font-size:0.8rem;">
                                    <?php foreach(['Pending','Processing','Shipped','Delivered','Cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $order['status']==$s?'selected':'' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" style="background:var(--accent-blue);color:white;border:none;padding:5px 10px;cursor:pointer;border-radius:4px;font-size:0.8rem;">OK</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="8" style="text-align:center;padding:2rem;color:#666;">No active orders at the moment.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── ARCHIVE (Delivered + Cancelled) ── -->
    <section id="archive" class="admin-section <?= ($active_tab=='archive')?'active':'' ?>">
        <div class="admin-card">
            <?php if ($view_order_details && $active_tab == 'archive'): ?>
            <div class="detail-view-panel" id="archive-view">
                <div class="detail-view-header">
                    <div>
                        <h3 style="color:white;margin:0;">ORDER #<?= str_pad($view_order_details['id'],5,'0',STR_PAD_LEFT) ?></h3>
                        <p style="color:#aaa;font-size:0.9rem;margin-top:5px;">Customer: <?= htmlspecialchars($view_order_details['username']) ?></p>
                    </div>
                    <a href="admin.php?tab=archive" class="close-detail"><i class="fas fa-times"></i> Close</a>
                </div>
                <h4 style="color:var(--accent-blue);font-size:0.8rem;margin-bottom:10px;">ITEMS</h4>
                <?php if($view_order_items && $view_order_items->num_rows > 0): ?>
                <div class="admin-table-wrapper" style="margin-bottom:20px;">
                    <table class="admin-table" style="width:100%;background:rgba(0,0,0,0.2);">
                        <thead><tr><th>Product</th><th>Size</th><th>Qty</th><th>Subtotal</th></tr></thead>
                        <tbody>
                        <?php $view_order_items->data_seek(0); while($item = $view_order_items->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><?= htmlspecialchars($item['size'] ?? '-') ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>R<?= number_format($item['price']*$item['quantity'],2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?><p style="color:#666;margin-bottom:20px;">No items.</p><?php endif; ?>
                <div style="background:rgba(255,255,255,0.05);padding:10px;border-radius:4px;word-break:break-word;">
                    <strong style="color:#ccc;display:block;font-size:0.8rem;">ADDRESS:</strong>
                    <span style="color:white;"><?= nl2br(htmlspecialchars($view_order_details['shipping_address'] ?? 'N/A')) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:10px;">
                <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin:0;">Archive</h2>
                <form method="POST" onsubmit="return confirm('Delete all archived orders? This cannot be undone.');">
                    <button type="submit" name="clear_archive" style="background:#333;color:#ff4444;border:1px solid #444;padding:8px 15px;cursor:pointer;border-radius:4px;font-size:0.8rem;">Clear Archive</button>
                </form>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>Order ID</th><th>Customer</th><th>Details</th><th>Address</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php if ($archive_orders_result && $archive_orders_result->num_rows > 0): $archive_orders_result->data_seek(0); while($arch = $archive_orders_result->fetch_assoc()): ?>
                    <tr>
                        <td style="color:#666;">#<?= str_pad($arch['id'],5,'0',STR_PAD_LEFT) ?></td>
                        <td><?= htmlspecialchars($arch['username']) ?></td>
                        <td><a href="admin.php?view_order=<?= $arch['id'] ?>&tab=archive#archive-view" class="action-btn btn-view">View</a></td>
                        <td style="font-size:0.8rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;color:#aaa;"><?= htmlspecialchars($arch['address'] ?? 'N/A') ?></td>
                        <td>R<?= number_format($arch['total_amount'],2) ?></td>
                        <td><span class="status-badge <?= strtolower($arch['status']) ?>" style="opacity:0.7;"><?= $arch['status'] ?></span></td>
                        <td><?= date('M d, Y', strtotime($arch['order_date'])) ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="7" style="text-align:center;padding:2rem;">No archived orders.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── INVENTORY ── -->
    <section id="products" class="admin-section <?= ($active_tab=='products')?'active':'' ?>">
        <div class="admin-card">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;">Inventory</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Stock</th><th>Price</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if($products_result->num_rows > 0): $products_result->data_seek(0); while($product = $products_result->fetch_assoc()): ?>
                    <tr>
                        <td><img src="<?= htmlspecialchars($product['image_url']) ?>" class="table-img"></td>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= htmlspecialchars($product['category']) ?></td>
                        <td><?php $sq = intval($product['stock_quantity'] ?? 0); ?><strong style="color:<?= $sq>0?'#00b09b':'#ff4444' ?>;"><?= $sq ?> items</strong></td>
                        <td>R<?= htmlspecialchars($product['price']) ?></td>
                        <td>
                            <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                <a href="admin.php?edit_product=<?= $product['id'] ?>" class="action-btn btn-edit">Edit</a>
                                <form method="POST" onsubmit="return confirm('Delete this item?');">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="delete_product" class="action-btn btn-delete">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── PROMOTIONS ── -->
    <section id="slider" class="admin-section <?= ($active_tab=='slider')?'active':'' ?>">
        <div class="admin-card" style="margin-bottom:2rem;">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;">Upload Promotion / Ad</h2>
            <form method="POST" class="admin-form" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group"><label>Main Title</label><input type="text" name="slide_title" placeholder="e.g. Summer Sale"></div>
                    <div class="form-group"><label>Subtitle</label><input type="text" name="slide_subtitle" placeholder="e.g. 50% Off Selected Items"></div>
                </div>
                <div class="form-group">
                    <label>Banner Image</label>
                    <input type="file" name="slide_image" accept="image/*" required onchange="previewImage(this,'slide-preview')">
                    <div class="image-preview-container"><img id="slide-preview" class="preview-img-display" src="" alt="Preview"><span id="slide-placeholder" style="color:#444;">No Image Selected</span></div>
                </div>
                <button type="submit" name="add_slide" class="auth-submit" style="width:100%;padding:0.8rem;margin-top:1rem;">Upload Promotion</button>
            </form>
        </div>
        <div class="admin-card">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;">Active Promotions</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>Image</th><th>Title</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php if($slider_result->num_rows > 0): $slider_result->data_seek(0); while($slide = $slider_result->fetch_assoc()): ?>
                    <tr>
                        <td><img src="<?= htmlspecialchars($slide['image_url']) ?>" class="slider-preview-img"></td>
                        <td><?= htmlspecialchars($slide['title']) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this slide?');">
                                <input type="hidden" name="slide_id" value="<?= $slide['id'] ?>">
                                <button type="submit" name="delete_slide" class="action-btn btn-delete">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── NEWSLETTER ── -->
    <section id="newsletter" class="admin-section <?= ($active_tab=='newsletter')?'active':'' ?>">

        <!-- BROADCAST FORM -->
        <div class="admin-card">
            <div class="broadcast-form">
                <h3><i class="fas fa-paper-plane" style="color:var(--accent-blue);margin-right:10px;"></i>Send Product Broadcast</h3>
                <div class="subscriber-count-badge">
                    <i class="fas fa-users"></i> <?= $subscriber_count ?> subscriber<?= $subscriber_count != 1 ? 's' : '' ?> will receive this email
                </div>
                <?php if ($subscriber_count == 0): ?>
                <p style="color:#666;font-size:0.85rem;margin-bottom:1rem;">No subscribers yet. Once customers sign up via the newsletter page, they will appear here.</p>
                <?php else: ?>
                <form method="POST" class="admin-form" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Subject *</label>
                            <input type="text" name="broadcast_subject" placeholder="e.g. New Drop — Wolf Series is Here" required>
                        </div>
                        <div class="form-group">
                            <label>Headline *</label>
                            <input type="text" name="broadcast_headline" placeholder="e.g. The Wolf Series Has Arrived" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="broadcast_product_name" placeholder="e.g. Wolf Series Hoodie" required>
                        </div>
                        <div class="form-group">
                            <label>Price (optional)</label>
                            <input type="text" name="broadcast_product_price" placeholder="e.g. 850.00">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Message / Description</label>
                        <textarea name="broadcast_body" rows="4" placeholder="Describe the new product or promotion to your subscribers..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Image (optional)</label>
                            <input type="file" name="broadcast_image" accept="image/*" onchange="previewImage(this,'broadcast-preview')">
                            <div class="image-preview-container" style="height:150px;"><img id="broadcast-preview" class="preview-img-display" src="" alt="Preview"><span style="color:#444;">No Image Selected</span></div>
                        </div>
                        <div class="form-group">
                            <label>Shop Link (optional)</label>
                            <input type="url" name="broadcast_cta_url" placeholder="https://artish.co.za/dashboard.php">
                            <p style="color:#666;font-size:0.78rem;margin-top:6px;">Defaults to your shop page if left empty.</p>
                        </div>
                    </div>
                    <button type="submit" name="send_broadcast" class="auth-submit" style="width:100%;padding:1rem;background:var(--accent-blue);" onclick="return confirm('Send this broadcast to all <?= $subscriber_count ?> subscriber(s)?');">
                        <i class="fas fa-paper-plane" style="margin-right:8px;"></i> Send to All Subscribers
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- SUBSCRIBER LIST -->
        <div class="admin-card">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;">Subscribers</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Subscribed On</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php if ($subscribers_result && $subscribers_result->num_rows > 0): $subscribers_result->data_seek(0); $i = 1; while($sub = $subscribers_result->fetch_assoc()): ?>
                    <tr>
                        <td style="color:#666;"><?= $i++ ?></td>
                        <td style="color:white;font-weight:600;"><?= htmlspecialchars($sub['name']) ?></td>
                        <td><a href="mailto:<?= htmlspecialchars($sub['email']) ?>" style="color:var(--accent-blue);text-decoration:none;"><?= htmlspecialchars($sub['email']) ?></a></td>
                        <td style="color:#aaa;font-size:0.85rem;"><?= date('M d, Y \a\t H:i', strtotime($sub['created_at'])) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Remove <?= htmlspecialchars($sub['name']) ?> from subscribers?');">
                                <input type="hidden" name="subscriber_id" value="<?= $sub['id'] ?>">
                                <button type="submit" name="delete_subscriber" class="action-btn btn-delete">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" style="text-align:center;padding:2rem;color:#666;">No subscribers yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── USERS ── -->
    <section id="users" class="admin-section <?= ($active_tab=='users')?'active':'' ?>">
        <div class="admin-card">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;">Registered Users</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Joined</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php if($users_result->num_rows > 0): $users_result->data_seek(0); while($user = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete user <?= htmlspecialchars($user['username']) ?>?');">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" name="delete_user" class="action-btn btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ── ADD / EDIT PRODUCT ── -->
    <section id="add-product" class="admin-section <?= ($active_tab=='add-product')?'active':'' ?>">
        <div class="admin-card">
            <h2 class="section-title" style="text-align:left;font-size:1.5rem;margin-bottom:1rem;"><?= $edit_mode ? 'Edit Product' : 'Add New Item' ?></h2>
            <form method="POST" class="admin-form" enctype="multipart/form-data">
                <?php if($edit_mode): ?><input type="hidden" name="product_id" value="<?= $edit_data['id'] ?>"><?php endif; ?>
                <div class="form-row">
                    <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= $edit_mode ? htmlspecialchars($edit_data['name']) : '' ?>" required></div>
                    <div class="form-group"><label>Price (ZAR)</label><input type="number" name="price" step="0.01" value="<?= $edit_mode ? htmlspecialchars($edit_data['price']) : '' ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <option value="" disabled <?= !$edit_mode?'selected':'' ?>>Select...</option>
                            <?php $cats = ["Men's Tops","Women's Tops","Men's Bottoms","Women's Bottoms","Accessories","Perfumes","Tradition"];
                            foreach($cats as $c) { $sel = ($edit_mode && $edit_data['category']==$c)?'selected':''; echo "<option value=\"$c\" $sel>$c</option>"; } ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Stock Quantity</label><input type="number" name="stock_quantity" min="0" value="<?= $edit_mode ? intval($edit_data['stock_quantity']??0) : '10' ?>" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Sizes Available?</label>
                        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding-top:5px;">
                            <input type="checkbox" name="has_sizes" id="has_sizes_chk" style="width:auto;" value="1" <?= ($edit_mode && $edit_data['has_sizes'])?'checked':'' ?>>
                            <span style="color:#aaa;font-size:0.8rem;">Yes, this item has sizes</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Size Type</label>
                        <select name="size_category" id="size_category_select">
                            <option value="none" <?= ($edit_mode && $edit_data['size_category']=='none')?'selected':'' ?>>None / One Size</option>
                            <option value="mens_top" <?= ($edit_mode && $edit_data['size_category']=='mens_top')?'selected':'' ?>>Men's Top (XS-XXXL)</option>
                            <option value="womens_top" <?= ($edit_mode && $edit_data['size_category']=='womens_top')?'selected':'' ?>>Women's Top (XS-XXXL)</option>
                            <option value="mens_bottom" <?= ($edit_mode && $edit_data['size_category']=='mens_bottom')?'selected':'' ?>>Men's Bottom (28+)</option>
                            <option value="womens_bottom" <?= ($edit_mode && $edit_data['size_category']=='womens_bottom')?'selected':'' ?>>Women's Bottom (28+)</option>
                            <option value="traditional" <?= ($edit_mode && $edit_data['size_category']=='traditional')?'selected':'' ?>>Traditional Cuts</option>
                        </select>
                    </div>
                </div>

                <div id="size-availability-section" style="background:rgba(255,255,255,0.02);padding:1.5rem;border-radius:8px;margin-bottom:1.5rem;<?= ($edit_mode && $edit_data['has_sizes']==1)?'display:block;':'display:none;' ?>">
                    <label style="display:block;margin-bottom:1rem;color:var(--accent-blue);font-weight:600;">MANAGE SIZE AVAILABILITY</label>
                    <div id="size-availability-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:1rem;"></div>
                    <p style="color:#888;font-size:0.8rem;margin-top:1rem;">Uncheck sizes that are out of stock</p>
                </div>

                <div class="form-group">
                    <label>Product Image <?= $edit_mode ? '(Leave empty to keep current)' : '' ?></label>
                    <input type="file" name="product_image" <?= $edit_mode ? '' : 'required' ?> onchange="previewImage(this,'product-preview')">
                    <div class="image-preview-container">
                        <img id="product-preview" class="preview-img-display" src="<?= $edit_mode ? $edit_data['image_url'] : '' ?>" style="<?= $edit_mode?'display:block':'' ?>">
                        <span id="product-placeholder" style="color:#444;display:<?= $edit_mode?'none':'block' ?>">No Image Selected</span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="5"><?= $edit_mode ? htmlspecialchars($edit_data['description']) : '' ?></textarea>
                </div>
                <button type="submit" name="save_product" class="auth-submit" style="width:100%;padding:1rem;"><?= $edit_mode ? 'UPDATE ITEM' : 'ADD ITEM' ?></button>
                <?php if($edit_mode): ?><a href="admin.php" style="color:#aaa;text-decoration:none;display:inline-block;margin-top:1rem;font-size:0.9rem;">Cancel Edit</a><?php endif; ?>
            </form>
        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabBtns = document.querySelectorAll('.admin-tab-btn');
    const adminSections = document.querySelectorAll('.admin-section');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.getAttribute('data-tab');
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            adminSections.forEach(s => { s.classList.remove('active'); if(s.id===tabId) s.classList.add('active'); });
            if(window.innerWidth <= 768) document.getElementById(tabId).scrollIntoView({behavior:'smooth',block:'start'});
        });
    });

    const burger = document.querySelector('.burger');
    const navLinks = document.querySelector('.nav-links');
    if(burger) {
        burger.addEventListener('click', () => { navLinks.classList.toggle('nav-active'); burger.classList.toggle('toggle'); document.body.classList.toggle('menu-open'); });
    }
    document.querySelectorAll('.nav-links li a').forEach(item => {
        item.addEventListener('click', () => { navLinks.classList.remove('nav-active'); burger.classList.remove('toggle'); document.body.classList.remove('menu-open'); });
    });

    const hasSizesChk    = document.getElementById('has_sizes_chk');
    const sizeCatSelect  = document.getElementById('size_category_select');
    const sizeSection    = document.getElementById('size-availability-section');
    const sizeGrid       = document.getElementById('size-availability-grid');
    <?php if($edit_mode && !empty($available_sizes)): ?>
    const savedSizes = <?= json_encode($available_sizes) ?>;
    <?php else: ?>
    const savedSizes = {};
    <?php endif; ?>

    function getSizeOptions(cat) {
        switch(cat) {
            case 'mens_top': case 'womens_top': return ['XS','S','M','L','XL','XXL','XXXL'];
            case 'mens_bottom': case 'womens_bottom': return ['28','30','32','34','36','38','40','42'];
            case 'traditional': return ['Small Cut','Medium Cut','Large Cut','Custom'];
            default: return [];
        }
    }

    function updateSizeGrid() {
        if(!hasSizesChk || !hasSizesChk.checked) { if(sizeSection) sizeSection.style.display='none'; return; }
        const sizes = getSizeOptions(sizeCatSelect.value);
        if(sizes.length===0) { sizeSection.style.display='none'; return; }
        sizeSection.style.display='block'; sizeGrid.innerHTML='';
        sizes.forEach(size => {
            const isChecked = savedSizes[size] !== 0;
            const div = document.createElement('div');
            div.style.cssText='display:flex;align-items:center;gap:8px;padding:0.5rem;background:rgba(255,255,255,0.03);border-radius:4px;';
            div.innerHTML=`<input type="checkbox" name="size_available[${size}]" id="size_${size}" value="1" ${isChecked?'checked':''} style="width:auto;"><label for="size_${size}" style="color:white;margin:0;font-size:0.9rem;">${size}</label>`;
            sizeGrid.appendChild(div);
        });
    }

    if(hasSizesChk) hasSizesChk.addEventListener('change', updateSizeGrid);
    if(sizeCatSelect) sizeCatSelect.addEventListener('change', updateSizeGrid);
    updateSizeGrid();
});

function previewImage(input, previewId) {
    const previewImg = document.getElementById(previewId);
    const placeholder = input.closest('.form-group') ? input.closest('.form-group').querySelector('span') : null;
    if(input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { previewImg.src=e.target.result; previewImg.style.display='block'; if(placeholder) placeholder.style.display='none'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>