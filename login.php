<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/Alpha.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Access | Artish</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Password field with toggle button */
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        
        .password-wrapper input {
            width: 100%;
            padding-right: 45px !important;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #888;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 5px;
            transition: color 0.3s ease;
            z-index: 10;
        }
        
        .password-toggle:hover {
            color: var(--accent-blue);
        }
        
        .password-toggle:focus {
            outline: none;
        }
        
        /* Adjust form group for password fields */
        .form-group {
            position: relative;
        }

        /* Password Requirements Styling */
        .password-requirements {
            font-size: 0.75rem;
            color: #888;
            margin-top: 5px;
            padding-left: 0;
            list-style: none;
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
    <a href="index.php" class="nav-arrow-btn">
        <i class="fas fa-arrow-left"></i> Back to Atelier
    </a>
</header>

<div class="auth-container">
    <div class="auth-box">
        <div class="auth-tabs">
            <button class="tab-btn active" id="login-tab" onclick="openTab('login')">Login</button>
            <button class="tab-btn" id="signup-tab" onclick="openTab('signup')">Sign Up</button>
        </div>

        <div class="auth-content">
            <?php 
            // Display messages only once
            if(isset($_SESSION['error'])) {
                echo '<div class="alert error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            if(isset($_SESSION['success'])) {
                echo '<div class="alert success"><i class="fas fa-check-circle"></i> ' . htmlspecialchars($_SESSION['success']) . '</div>';
                unset($_SESSION['success']);
            }
            if(isset($_SESSION['warning'])) {
                // Note: warning messages may contain safe HTML links (resend verification)
                echo '<div class="alert warning" style="background: rgba(255, 165, 0, 0.08); color: #ffb347; border-left: 3px solid orange; padding: 14px 16px; border-radius: 6px; line-height: 1.6;">' . $_SESSION['warning'] . '</div>';
                unset($_SESSION['warning']);
            }
            ?>

            <form action="auth.php" method="POST" class="auth-form active" id="login">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="collector@gmail.com" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="login-password" placeholder="••••••••" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('login-password', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div style="text-align: right; margin-top: 5px;">
                        <a href="#" onclick="openTab('forgot'); return false;" class="forgot-text">Forgot Password?</a>
                    </div>
                </div>
                <button type="submit" class="auth-submit">Enter Artish</button>
            </form>

            <form action="auth.php" method="POST" class="auth-form" id="signup">
                <input type="hidden" name="action" value="signup">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Create a pseudonym" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="collector@gmail.com" required>
                    <small style="color: #888; font-size: 0.7rem;">Only Gmail addresses are allowed</small>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="signup-password" placeholder="Min. 8 characters" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('signup-password', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <ul class="password-requirements" id="signupPasswordRequirements">
                        <li id="signupLengthReq"><i class="far fa-circle"></i> At least 8 characters</li>
                        <li id="signupNumberReq"><i class="far fa-circle"></i> At least one number</li>
                        <li id="signupLetterReq"><i class="far fa-circle"></i> At least one letter</li>
                    </ul>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="signup-confirm-password" placeholder="Confirm your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('signup-confirm-password', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                    <div id="signupMatchError" style="color: #ff4444; font-size: 0.75rem; margin-top: 5px; display: none;">
                        <i class="fas fa-exclamation-circle"></i> Passwords do not match
                    </div>
                </div>
                <button type="submit" class="auth-submit" id="signupSubmitBtn">Join The Collection</button>
            </form>

            <form action="auth.php" method="POST" class="auth-form" id="forgot">
                <input type="hidden" name="action" value="forgot_password">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <h3 style="font-family: var(--font-title); margin-bottom: 0.5rem;">Recovery</h3>
                    <p style="font-size: 0.8rem; color: #888;">Enter your email to reset your access.</p>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="collector@gmail.com" required>
                </div>
                <button type="submit" class="auth-submit">Send Reset Link</button>
                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="#" onclick="openTab('login'); return false;" class="forgot-text">Return to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openTab(tabName) {
        // Hide all forms
        document.querySelectorAll('.auth-form').forEach(form => {
            form.classList.remove('active');
            form.style.display = 'none';
        });
        
        // Reset tabs styling
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

        // Show target form
        const targetForm = document.getElementById(tabName);
        if (targetForm) {
            targetForm.classList.add('active');
            targetForm.style.display = 'block';
            
            // Add animation
            targetForm.style.animation = 'fadeInUp 0.5s ease forwards';
        }

        // Highlight active tab (if not forgot password view)
        if(tabName === 'login' || tabName === 'signup') {
            document.getElementById(tabName + '-tab').classList.add('active');
        }
    }

    // Password toggle function
    function togglePassword(inputId, button) {
        const passwordInput = document.getElementById(inputId);
        const icon = button.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Signup form real-time validation
    document.addEventListener('DOMContentLoaded', () => {
        const signupPassword = document.getElementById('signup-password');
        const signupConfirmPassword = document.getElementById('signup-confirm-password');
        const signupSubmitBtn = document.getElementById('signupSubmitBtn');
        const lengthReq = document.getElementById('signupLengthReq');
        const numberReq = document.getElementById('signupNumberReq');
        const letterReq = document.getElementById('signupLetterReq');
        const matchError = document.getElementById('signupMatchError');
        
        function validateSignupPassword() {
            if (!signupPassword) return; // Prevent errors if not on the page
            
            const password = signupPassword.value;
            const confirm = signupConfirmPassword.value;
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasNumber = /\d/.test(password);
            const hasLetter = /[a-zA-Z]/.test(password);
            
            // Update UI
            updateRequirementUI(lengthReq, hasLength);
            updateRequirementUI(numberReq, hasNumber);
            updateRequirementUI(letterReq, hasLetter);
            
            // Check if passwords match
            const passwordsMatch = password === confirm;
            
            if (confirm.length > 0 && !passwordsMatch) {
                matchError.style.display = 'block';
            } else {
                matchError.style.display = 'none';
            }
            
            // Enable/disable submit button
            if (hasLength && hasNumber && hasLetter && passwordsMatch && confirm.length > 0) {
                signupSubmitBtn.disabled = false;
                signupSubmitBtn.style.opacity = '1';
                signupSubmitBtn.style.cursor = 'pointer';
            } else {
                signupSubmitBtn.disabled = true;
                signupSubmitBtn.style.opacity = '0.5';
                signupSubmitBtn.style.cursor = 'not-allowed';
            }
        }
        
        function updateRequirementUI(element, met) {
            if (!element) return;
            const icon = element.querySelector('i');
            if (met) {
                icon.className = 'fas fa-check-circle';
                icon.style.color = '#4CAF50';
            } else {
                icon.className = 'far fa-circle';
                icon.style.color = '#888';
            }
        }
        
        if (signupPassword && signupConfirmPassword) {
            signupPassword.addEventListener('input', validateSignupPassword);
            signupConfirmPassword.addEventListener('input', validateSignupPassword);
            validateSignupPassword(); // Run once on load
        }
    });

    // Initialize tabs on load
    document.addEventListener('DOMContentLoaded', () => {
        // Check URL for hash to open specific tab
        if(window.location.hash === '#signup') {
            openTab('signup');
        } else if(window.location.hash === '#forgot') {
            openTab('forgot');
        } else {
            openTab('login');
        }
    });
    
    // Prevent default anchor behavior
    document.querySelectorAll('a[href="#"]').forEach(link => {
        link.addEventListener('click', (e) => e.preventDefault());
    });
</script>
</body>
</html>