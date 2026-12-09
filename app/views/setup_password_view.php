<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../helpers/HtmlHelper.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Password - Earth Grocer</title>
    <link rel="stylesheet" href="public/css/login.css">
    <style>
        .is-invalid { border-color: #c62828 !important; }
        .error-message { color: #c62828; font-size: 12px; margin-top: 5px; }
        .info-message {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            color: #1976D2;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/simple_header.php' ?>
    <div class="auth-wrapper">
        <div class="auth-container" style="grid-template-columns: 1fr; max-width: 600px;">
            <!-- Setup Password Form -->
            <div class="auth-section login-section" style="border-right: none;">
                <h1>Setup Your Password</h1>
                <p class="subtitle">Welcome! Please create a password for your account</p>

                <?php flash_alert() ?>

                <div class="info-message">
                    <strong>Account Created by Admin</strong><br>
                    Your account (<?= htmlspecialchars($_SESSION['setup_member_email'] ?? '') ?>) was created by an administrator. 
                    Please set up your password to continue. After setting up your password, you'll need to verify your email address.
                </div>

                <?php form_open('index.php?controller=auth&action=setup-password') ?>
                    
                    <div class="form-group">
                        <label for="password">Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <?php form_input('password', 'password', '', '', 'placeholder="Enter your password" minlength="6" required wrapper="false"') ?>
                            <svg class="eye-icon" onclick="togglePassword()" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </div>
                        <small style="color: #666; font-size: 12px;">Password must be at least 6 characters long</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <?php form_input('password', 'confirm_password', '', '', 'placeholder="Confirm your password" minlength="6" required wrapper="false"') ?>
                            <svg class="eye-icon" onclick="toggleConfirmPassword()" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Setup Password</button>
                <?php form_close() ?>

                <div class="footer-link">
                    <a href="index.php?controller=auth&action=login">Back to Login</a>
                </div>
            </div>
        </div>
    </div>

    <script src="public/js/auth.js"></script>
    <script>
        function toggleConfirmPassword() {
            const input = document.getElementById('confirm_password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>

</html>
