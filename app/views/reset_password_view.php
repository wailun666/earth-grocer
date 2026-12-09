<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../helpers/HtmlHelper.php';
$token = $_GET['token'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="public/css/login.css">
    <style>
        .password-wrapper { position: relative; }
        .password-wrapper .eye-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            cursor: pointer;
            color: #666;
        }
        .password-wrapper input { padding-right: 40px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/simple_header.php' ?>
    <div class="auth-wrapper">
        <div class="auth-container">
            <!-- Left Side: Reset Password Form -->
            <div class="auth-section login-section">
                <h1>Reset Password</h1>
                <p class="subtitle">Enter your new password below to reset your account password.</p>

                <?php flash_alert() ?>

                <form method="POST" action="index.php?controller=auth&action=reset-password">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    
                    <div class="form-group">
                        <label for="password">New Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Enter your password" minlength="6" required>
                            <svg class="eye-icon" onclick="togglePassword('password')" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </div>
                        <small>Password must be at least 6 characters long</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Enter your password again" minlength="6" required>
                            <svg class="eye-icon" onclick="togglePassword('confirm_password')" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">
                        Reset Password
                    </button>
                </form>

                <div class="footer-link">
                    <a href="index.php?controller=auth&action=login">Back to Login</a>
                </div>
            </div>

            <!-- Right Side: Security Info -->
            <div class="auth-section signup-section">
                <div class="footer-link">
                    <a href="index.php?controller=auth&action=login" style="font-size: 30px">Secure Password Reset</a>
                </div>
                <p class="description">Choose a strong password that you haven't used before. Your password should be at least 6 characters long and include a mix of letters, numbers, and symbols for better security.</p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const eyeIcons = document.querySelectorAll('.password-wrapper .eye-icon');
            const targetIcon = passwordField.nextElementSibling;
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                targetIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                passwordField.type = 'password';
                targetIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }

        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;

            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>
</html>
