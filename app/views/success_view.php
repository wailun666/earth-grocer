<?php
$type = $_GET['type'] ?? '';
if ($type === 'password') {
    $message = 'Your password has been reset successfully.';
} elseif ($type === 'verified') {
    $message = 'Email verified successfully! Please login.';
} else {
    header("Location: index.php?controller=auth&action=login");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Success</title>
    <link rel="stylesheet" href="public/css/login.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 80px auto;
            padding: 40px;
            text-align: center;
        }
        .success-icon {
            width: 100px;
            height: 100px;
            background: #4CAF50;
            border-radius: 50%;
            margin: 0 auto 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: scaleIn 0.5s ease-out;
        }
        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        .success-title {
            color: #4CAF50;
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 15px;
            text-align: center;
        }
        .success-message {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
            text-align: center;
            line-height: 1.6;
        }
        .success-button {
            background: #4CAF50;
            color: white;
            padding: 15px 40px;
            text-decoration: none;
            border-radius: 8px;
            display: inline-block;
            font-weight: bold;
            font-size: 16px;
            transition: background 0.3s;
        }
        .success-button:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/simple_header.php' ?>
    <div class="success-container">
        <div class="success-icon">
            <span style="color: white; font-size: 60px;">✓</span>
        </div>
        <h1 class="success-title">SUCCESS!</h1>
        <p class="success-message"><?= htmlspecialchars($message) ?></p>
        <a href="index.php?controller=auth&action=login" class="success-button">GO TO LOGIN</a>
    </div>
    <?php include __DIR__ . '/simple_footer.php' ?>
</body>
</html>
