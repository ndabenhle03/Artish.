<?php
session_start();
include 'db.php';

// 1. Check Admin Access (Same security as admin.php)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['email']) || $_SESSION['email'] != 'notthenormalone26@gmail.com') {
    header("Location: dashboard.php");
    exit();
}

// 2. Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit();
}

$id = intval($_GET['id']);

// 3. Handle Form Submission (Update Product)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $price = $conn->real_escape_string($_POST['price']);
    $description = $conn->real_escape_string($_POST['description']);
    $image_url = $conn->real_escape_string($_POST['image_url']);

    $sql = "UPDATE products SET 
            name = '$name', 
            price = '$price', 
            description = '$description', 
            image_url = '$image_url' 
            WHERE id = $id";

    if ($conn->query($sql)) {
        header("Location: admin.php"); // Redirect back to admin panel after success
        exit();
    } else {
        $error = "Error updating product: " . $conn->error;
    }
}

// 4. Fetch Current Product Data
$result = $conn->query("SELECT * FROM products WHERE id = $id");
if ($result->num_rows == 0) {
    echo "Product not found.";
    exit();
}
$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <nav>
        <a href="index.php" class="logo">ARTISH.</a>
        <a href="admin.php" class="nav-arrow-btn" style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 2px;">
            &larr; Back to Admin
        </a>
    </nav>
</header>

<div class="auth-container">
    <div class="auth-box" style="max-width: 600px;">
        <h2 class="section-title" style="font-size: 2rem; margin-bottom: 2rem;">Edit Product</h2>

        <?php if(isset($error)): ?>
            <p style="color: red; margin-bottom: 1rem;"><?php echo $error; ?></p>
        <?php endif; ?>

        <form method="POST" class="auth-form active">
            
            <div class="form-group">
                <label for="name">Product Name</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="price">Price (R)</label>
                <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($product['price']); ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5" 
                    style="width: 100%; padding: 1rem; background: #050505; border: 1px solid rgba(255,255,255,0.1); color: white; font-family: var(--font-body);" 
                    required><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="image_url">Image URL</label>
                <input type="url" id="image_url" name="image_url" value="<?php echo htmlspecialchars($product['image_url']); ?>" required>
            </div>

            <div class="form-group">
                <p style="font-size: 0.8rem; color: #888; margin-bottom: 0.5rem;">Current Image Preview:</p>
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="Preview" style="width: 100px; height: 100px; object-fit: cover; border: 1px solid #333;">
            </div>

            <button type="submit" name="update_product" class="auth-submit">Update Product</button>
            <a href="admin.php" style="display: block; text-align: center; margin-top: 1rem; color: #888; text-decoration: none; font-size: 0.9rem;">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>