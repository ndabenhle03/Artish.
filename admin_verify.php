<?php
// admin_verify.php - Include this at the top of any admin page

function verifyAdminAccess() {
    session_start();
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    
    // Verify admin email
    $admin_email = 'notthenormalone26@gmail.com';
    
    if (!isset($_SESSION['email']) || $_SESSION['email'] !== $admin_email) {
        // Log unauthorized access attempt
        error_log("Unauthorized admin access attempt from: " . ($_SESSION['email'] ?? 'Unknown'));
        
        // Clear any false admin flags
        unset($_SESSION['is_admin']);
        
        // Redirect with error
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header("Location: dashboard.php");
        exit();
    }
    
    // Set admin flag
    $_SESSION['is_admin'] = 1;
    
    return true;
}

// Auto-verify if this file is included
verifyAdminAccess();
?>