<?php
session_start();
include 'db.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';

// Verify token exists and is valid
if (!empty($token)) {
    $now = date('Y-m-d H:i:s');
    $check_sql = "SELECT id FROM users WHERE reset_token = '$token' AND reset_expiry > '$now'";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows == 0) {
        $_SESSION['error'] = "Invalid or expired reset link";
        header("Location: login.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .password-requirements {
            font-size: 0.75rem;
            color: #888;
            margin-top: 5px;
            padding-left: 15px;
        }
        .password-requirements li {
            margin-bottom: 3px;
        }
        .password-requirements i {
            margin-right: 5px;
        }
        .requirement-met {
            color: #4CAF50;
        }
    </style>
</head>
<body class="auth-page">

<header class="auth-header">
    <a href="index.php" class="logo">ARTISH.</a>
    <a href="login.php" class="nav-arrow-btn">
        <i class="fas fa-arrow-left"></i> Back to Login
    </a>
</header>

<div class="auth-container">
    <div class="auth-box" style="max-width: 400px;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-family: var(--font-title); margin-bottom: 0.5rem;">Reset Password</h2>
            <p style="font-size: 0.8rem; color: #888;">Create a new password for your account</p>
        </div>

        <?php 
        if(isset($_SESSION['error'])) {
            echo '<div class="alert error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '</div>';
            unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])) {
            echo '<div class="alert success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success']) . '</div>';
            unset($_SESSION['success']);
        }
        ?>

        <form action="auth.php" method="POST" id="resetForm">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" id="new_password" placeholder="••••••••" required minlength="8">
                <ul class="password-requirements" id="passwordRequirements">
                    <li id="lengthReq"><i class="far fa-circle"></i> At least 8 characters</li>
                    <li id="numberReq"><i class="far fa-circle"></i> At least one number</li>
                    <li id="letterReq"><i class="far fa-circle"></i> At least one letter</li>
                </ul>
            </div>
            
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="••••••••" required>
                <div id="matchError" style="color: #ff4444; font-size: 0.75rem; margin-top: 5px; display: none;">
                    <i class="fas fa-exclamation-circle"></i> Passwords do not match
                </div>
            </div>
            
            <button type="submit" class="auth-submit" id="submitBtn">Reset Password</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const submitBtn = document.getElementById('submitBtn');
    const lengthReq = document.getElementById('lengthReq');
    const numberReq = document.getElementById('numberReq');
    const letterReq = document.getElementById('letterReq');
    const matchError = document.getElementById('matchError');
    
    function validatePassword() {
        const password = newPassword.value;
        const confirm = confirmPassword.value;
        
        // Check length
        const hasLength = password.length >= 8;
        // Check for number
        const hasNumber = /\d/.test(password);
        // Check for letter
        const hasLetter = /[a-zA-Z]/.test(password);
        
        // Update requirement icons
        updateRequirement(lengthReq, hasLength);
        updateRequirement(numberReq, hasNumber);
        updateRequirement(letterReq, hasLetter);
        
        // Check if passwords match
        const passwordsMatch = password === confirm;
        
        if (confirm.length > 0 && !passwordsMatch) {
            matchError.style.display = 'block';
        } else {
            matchError.style.display = 'none';
        }
        
        // Enable/disable submit button
        if (hasLength && hasNumber && hasLetter && passwordsMatch && confirm.length > 0) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
        } else {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
        }
    }
    
    function updateRequirement(element, met) {
        const icon = element.querySelector('i');
        if (met) {
            icon.className = 'fas fa-check-circle';
            icon.style.color = '#4CAF50';
        } else {
            icon.className = 'far fa-circle';
            icon.style.color = '#888';
        }
    }
    
    newPassword.addEventListener('input', validatePassword);
    confirmPassword.addEventListener('input', validatePassword);
    
    // Initial validation
    validatePassword();
});
</script>
</body>
</html>