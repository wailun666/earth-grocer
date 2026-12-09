<?php
// Google reCAPTCHA configuration. Keys are provided via environment
// variables (RECAPTCHA_SITE_KEY, RECAPTCHA_SECRET_KEY).
return [
    'site_key' => getenv('RECAPTCHA_SITE_KEY') ?: '',
    'secret_key' => getenv('RECAPTCHA_SECRET_KEY') ?: '',
    'verify_url' => 'https://www.google.com/recaptcha/api/siteverify'
];
?>
