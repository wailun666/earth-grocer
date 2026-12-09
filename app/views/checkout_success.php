<?php
require_once __DIR__ . '/../helpers/HtmlHelper.php';

$order = $order ?? null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Order Successful</title>
    <link rel="stylesheet" href="public/css/checkout.css">
</head>

<body>
    <?php include __DIR__ . '/header.php' ?>
    <div class="checkout-success-page">
        <div class="success-card">
            <div class="success-icon">✔</div>
            <h2 class="success-title">Order Placed Successfully!</h2>
            <p class="success-subtitle">
                Thank you for shopping with us. Your order has been received and is now being processed.
            </p>

            <div class="success-details">
                <div class="detail-row">
                    <span class="detail-label">Order ID</span>
                    <span class="detail-value">#<?= htmlspecialchars($order['order_id']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Paid</span>
                    <span class="detail-value">RM <?= htmlspecialchars($order['total_amount']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Order Status</span>
                    <span class="detail-value"><?= htmlspecialchars($order['order_status']) ?></span>
                </div>
            </div>

            <p class="success-note">
                A confirmation email with your order details has been sent to your registered email address.
            </p>

            <div class="success-actions">
                <button onclick="window.location.href='index.php?controller=profile&action=view&tab=orders'" class="btn-secondary">View My Orders</button>
                <button onclick="window.location.href='index.php?controller=order&action=download_receipt&orderId=<?= $order['order_id'] ?>'" class="btn-secondary">Download Receipt</button>
            </div>
        </div>
    </div>
    <?php flash_alert() ?>
    <?php include __DIR__ . '/footer.php' ?>
</body>

</html>