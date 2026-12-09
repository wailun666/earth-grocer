<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>404 Not Found</title>
    <link rel="stylesheet" href="public/css/cart.css">
    <style>
        .page-404-wrapper {
            max-width: 600px;
            margin: 100px auto;
            padding: 40px;
            text-align: center;
            background-color: var(--secondary);
            border: 2px solid var(--primary);
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .page-404-code {
            font-size: 72px;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 10px;
        }

        .page-404-message {
            font-size: 18px;
            color: #666;
            margin-bottom: 30px;
        }

        .page-404-btn {
            display: inline-block;
            padding: 14px 20px;
            font-size: 16px;
            background-color: var(--accent);
            color: var(--secondary);
            border: 2px solid var(--primary);
            border-radius: 12px;
            box-shadow: var(--shadow);
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .page-404-btn:hover {
            background-color: var(--secondary);
            color: var(--primary);
            box-shadow: var(--light-shadow);
            transform: translate(-2px, -2px);
        }

        .page-404-btn:active {
            transform: translate(0, 0);
            box-shadow: none;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/header.php' ?>
    <div class="page-404-wrapper">
        <div class="page-404-code">404</div>
        <div class="page-404-message">Oops! The page you are looking for does not exist.</div>
        <a href="index.php" class="page-404-btn">Back Home</a>
    </div>
    <?php include __DIR__ . '/footer.php' ?>
</body>
</html>
