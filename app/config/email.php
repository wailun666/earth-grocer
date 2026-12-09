<?php
// SMTP settings come from environment variables so credentials never live in
// the repository (SMTP_HOST, SMTP_PORT, SMTP_SECURE, SMTP_USERNAME,
// SMTP_PASSWORD, SMTP_FROM_EMAIL, SMTP_FROM_NAME).
return [
    'smtp_host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port' => getenv('SMTP_PORT') ?: 587,
    'smtp_secure' => getenv('SMTP_SECURE') ?: 'tls',
    'smtp_username' => getenv('SMTP_USERNAME') ?: '',
    'smtp_password' => getenv('SMTP_PASSWORD') ?: '',
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: '',
    'from_name' => getenv('SMTP_FROM_NAME') ?: 'Earth Grocer'
];
