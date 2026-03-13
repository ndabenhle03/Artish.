<?php
session_start();
include 'db.php'; // Included to validate against live stock quantities

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Helper function to safely get current stock quantity
function getStockQuantity($conn, $product_id) {
    $stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return (int)$row['stock_quantity'];
    }
    return 0;
}

// --- ADD ITEM (FIXED: Saves Size & Quantity + Validates Stock Limit) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    // Capture size if sent, otherwise default to 'Standard'
    $selected_size = isset($_POST['selected_size']) && !empty($_POST['selected_size']) ? $_POST['selected_size'] : 'Standard';
    
    // Check database for current stock limit
    $stock_quantity = getStockQuantity($conn, $product_id);

    // Only attempt to add if there is actually stock available
    if ($stock_quantity > 0) {
        // Check if exactly this product ID + Size combination exists
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            // Support both old simple format (just ID) and new format (array)
            $item_id = is_array($item) ? $item['id'] : $item;
            $item_size = is_array($item) ? $item['size'] : 'Standard';
            
            if ($item_id == $product_id && $item_size == $selected_size) {
                $current_qty = is_array($item) ? $item['qty'] : 1;
                
                // Cap the addition to the maximum available stock
                $new_qty = min($current_qty + 1, $stock_quantity);
                
                if (is_array($item)) {
                    $item['qty'] = $new_qty;
                } else {
                    $item = [
                        'id' => $product_id,
                        'size' => $selected_size,
                        'qty' => $new_qty
                    ];
                }
                $found = true;
                break;
            }
        }
        unset($item); // Break reference

        // If new combination, add as new row (quantity of 1 is safe since $stock_quantity > 0)
        if (!$found) {
            $_SESSION['cart'][] = [
                'id' => $product_id,
                'size' => $selected_size,
                'qty' => 1
            ];
        }
    }

    // Redirect back to where the user came from
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'cart.php';
    header('Location: ' . $referer);
    exit();
}

// --- REMOVE ITEM (Removes by Index) ---
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['index'])) {
    $index = intval($_GET['index']);
    
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array to prevent gaps
    }
    
    header('Location: cart.php');
    exit();
}

// --- UPDATE QUANTITY (FIXED: Updates by Index + Validates URL Tampering against Stock Limit) ---
if (isset($_GET['action']) && $_GET['action'] == 'update' && isset($_GET['index']) && isset($_GET['qty'])) {
    $index = intval($_GET['index']);
    $new_qty = intval($_GET['qty']);

    if (isset($_SESSION['cart'][$index])) {
        if ($new_qty <= 0) {
            // Remove item completely if quantity is 0 or less
            unset($_SESSION['cart'][$index]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        } else {
            // Extract the product ID from the cart index
            $product_id = is_array($_SESSION['cart'][$index]) ? $_SESSION['cart'][$index]['id'] : $_SESSION['cart'][$index];
            
            // Check real stock from the database
            $stock_quantity = getStockQuantity($conn, $product_id);
            
            // Strictly cap the requested quantity at the available stock
            $validated_qty = min($new_qty, $stock_quantity);
            
            // Make sure the validated quantity doesn't fall below 1 (unless stock is 0, handled elsewhere)
            $final_qty = max(1, $validated_qty);

            if (is_array($_SESSION['cart'][$index])) {
                $_SESSION['cart'][$index]['qty'] = $final_qty;
            } else {
                $_SESSION['cart'][$index] = [
                    'id' => $product_id,
                    'size' => 'Standard',
                    'qty' => $final_qty
                ];
            }
        }
    }
    header('Location: cart.php');
    exit();
}
?>