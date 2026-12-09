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
    <title>Sign Up</title>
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
        <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1000px;">
            <div class="auth-section login-section" style="border-right: none;">
        <h1>SIGN UP</h1>

        <?php flash_alert() ?>

        <?php form_open('index.php?controller=auth&action=signup', 'POST', 'enctype="multipart/form-data"') ?>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <label for="profile_picture" style="cursor: pointer;">
                    <img id="profilePreview" src="public/images/member/profile_icon.png" alt="Profile"
                        style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                </label>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" style="display: none;">
                <p style="font-size: 12px; color: #666; margin-top: 5px;">Click to upload profile picture</p>
            </div>

            <?php form_input('text', 'name', 'NAME*', '', 'placeholder="Your full name" pattern="[A-Za-z ]+" title="Name can only contain letters and spaces" required') ?>
            
            <?php form_input('email', 'email', 'EMAIL*', '', 'placeholder="your@email.com" required') ?>
            
            <div class="form-group">
                <label for="password">PASSWORD <span class="required">*</span></label>
                <div class="password-wrapper">
                    <?php form_input('password', 'password', '', '', 'placeholder="Enter your password" required wrapper="false"') ?>
                    <svg class="eye-icon" onclick="togglePassword()" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </div>
            </div>

            <div class="input-group">
                <label for="phone_number">PHONE NUMBER*</label>
                <div style="display: flex; gap: 5px;">
                    <?php
                    $countryCodes = [
                        '+60' => '🇲🇾 +60', '+65' => '🇸🇬 +65', '+62' => '🇮🇩 +62', '+63' => '🇵🇭 +63', '+66' => '🇹🇭 +66',
                        '+84' => '🇻🇳 +84', '+95' => '🇲🇲 +95', '+673' => '🇧🇳 +673', '+855' => '🇰🇭 +855', '+856' => '🇱🇦 +856',
                        '+81' => '🇯🇵 +81', '+82' => '🇰🇷 +82', '+86' => '🇨🇳 +86', '+852' => '🇭🇰 +852', '+853' => '🇲🇴 +853', '+886' => '🇹🇼 +886',
                        '+91' => '🇮🇳 +91', '+92' => '🇵🇰 +92', '+977' => '🇳🇵 +977', '+94' => '🇱🇰 +94', '+880' => '🇧🇩 +880', '+960' => '🇲🇻 +960', '+975' => '🇧🇹 +975',
                        '+98' => '🇮🇷 +98', '+964' => '🇮🇶 +964', '+962' => '🇯🇴 +962', '+961' => '🇱🇧 +961', '+965' => '🇰🇼 +965', '+966' => '🇸🇦 +966',
                        '+971' => '🇦🇪 +971', '+974' => '🇶🇦 +974', '+968' => '🇴🇲 +968', '+973' => '🇧🇭 +973', '+972' => '🇮🇱 +972'
                    ];
                    ?>
                    <?php form_select('country_code', '', $countryCodes, '+60', 'style="width: 100px; padding: 10px; border: 2px solid #000000; border-radius: 8px; background-color: #ffffff;" wrapper="false"') ?>
                    
                    <?php form_input('tel', 'phone_number', '', '', 'placeholder="123456789" pattern="[0-9]{9,12}" title="Phone number must between 9-12 digits" style="flex: 1; padding: 10px; border: 2px solid #000000; border-radius: 8px; background-color: #ffffff;" required wrapper="false"') ?>
                </div>
            </div>

            <?php form_select('gender', 'GENDER', ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'], '', 'placeholder="Select Gender" style="width: 100%; padding: 12px 15px; border: 2px solid #000000; border-radius: 8px; background-color: #ffffff;"') ?>

            <?php 
            // Calculate min and max dates for 18-100 years old
            $maxDate = date('Y-m-d', strtotime('-18 years')); // Must be at least 18 years old
            $minDate = date('Y-m-d', strtotime('-100 years')); // Cannot be older than 100 years
            ?>
            <?php form_input('date', 'date_of_birth', 'DATE OF BIRTH*', '', 'required min="' . $minDate . '" max="' . $maxDate . '"') ?>

            <div class="g-recaptcha" data-sitekey="<?= $recaptcha->getSiteKey() ?>" style="margin: 15px 0;"></div>
            <?php form_error('recaptcha') ?>

            <?php form_submit('SIGN UP') ?>
        <?php form_close() ?>

                <div class="footer-link">
                    Already have an account? <a href="index.php?controller=auth&action=login">Sign in</a>
                </div>
            </div>
        </div>
    </div>

    <script src="public/js/auth.js"></script>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>
</html>