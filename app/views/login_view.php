<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../helpers/HtmlHelper.php';
require_once __DIR__ . '/../helpers/RecaptchaHelper.php';
$recaptcha = new RecaptchaHelper();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="public/css/login.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        .is-invalid { border-color: #c62828 !important; }
        .error-message { color: #c62828; font-size: 12px; margin-top: 5px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/simple_header.php' ?>
    <div class="auth-wrapper">
        <div class="auth-container">
            <!-- Left Side: Login -->
            <div class="auth-section login-section">
                <h1>Login</h1>
                <p class="subtitle">Log in with your email address and password.</p>

                <?php flash_alert() ?>

                <?php form_open('index.php?controller=auth&action=login') ?>
                    
                    <div class="form-group">
                        <label for="email">Email address <span class="required">*</span></label>
                        <?php form_input('email', 'email', '', '', 'placeholder="Enter a valid email" required') ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password <span class="required">*</span></label>
                        <div class="password-wrapper">
                            <?php form_input('password', 'password', '', '', 'placeholder="Enter your password"') ?>
                            <svg class="eye-icon" onclick="togglePassword()" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </div>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="remember_me" name="remember_me" value="1">
                        <label for="remember_me">Remember Me</label>
                    </div>

                    <div class="g-recaptcha" data-sitekey="<?= $recaptcha->getSiteKey() ?>" style="margin: 15px 0;"></div>
                    <?php form_error('recaptcha') ?>

                    <button type="submit" class="btn-primary">
                        Log in
                    </button>
                <?php form_close() ?>

                <div class="footer-link">
                    <a href="index.php?controller=auth&action=forgot-password">Forgot your password?</a>
                </div>
            </div>

            <!-- Right Side: Create Account -->
            <div class="auth-section signup-section">
                <div class="footer-link">
                    <a href="index.php?controller=auth&action=signup" style ="font-size: 35px";>Create an account</a>
                </div>
                <p class="description">If you create an account, it takes less time to go through checkout and complete your orders. Register today for free!</p>
            </div>
        </div>
    </div>

    <script src="public/js/auth.js"></script>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>
</html>