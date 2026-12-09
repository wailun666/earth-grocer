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
    <title>Forgot Password</title>
    <link rel="stylesheet" href="public/css/login.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>
<body>
    <?php include __DIR__ . '/simple_header.php' ?>
    <div class="auth-wrapper">
        <div class="auth-container">
            <!-- Left Side: Forgot Password Form -->
            <div class="auth-section login-section">
                <h1>Forgot Password</h1>
                <p class="subtitle">Enter your email address and we'll send you a link to reset your password.</p>

                <?php flash_alert() ?>

                <form method="POST" action="index.php?controller=auth&action=forgot-password">
                    <div class="form-group">
                        <label for="email">Email address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required>
                    </div>

                    <?php
                    require_once __DIR__ . '/../helpers/RecaptchaHelper.php';
                    $recaptcha = new RecaptchaHelper();
                    ?>
                    <div class="g-recaptcha" data-sitekey="<?= $recaptcha->getSiteKey() ?>" style="margin: 15px 0;"></div>

                    <button type="submit" class="btn-primary">
                        Send Reset Link
                    </button>
                </form>

                <div class="footer-link">
                    <a href="index.php?controller=auth&action=login">Back to Login</a>
                </div>
            </div>

            <!-- Right Side: Remember Password -->
            <div class="auth-section signup-section">
                <div class="footer-link">
                    <a href="index.php?controller=auth&action=login" style ="font-size: 30px">Remember your password?</a>
                </div>
                <p class="description">If you remember your password, you can go back to the login page and sign in to your account.</p>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>
</html>
