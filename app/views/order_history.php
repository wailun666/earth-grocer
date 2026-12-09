<?php
$statusColors = [
    'Processing' => ['bar' => '#FFC107', 'status_bg' => '#FFC107', 'status_text' => '#333333'],
    'Shipped' => ['bar' => '#2196F3', 'status_bg' => '#2196F3', 'status_text' => 'white'],
    'Delivered' => ['bar' => '#4CAF50', 'status_bg' => '#4CAF50', 'status_text' => 'white'],
    'Completed' => ['bar' => '#9C27B0', 'status_bg' => '#9C27B0', 'status_text' => 'white'],
    'Cancelled' => ['bar' => '#F44336', 'status_bg' => '#F44336', 'status_text' => 'white'],
    'Pending' => ['bar' => '#FF9800', 'status_bg' => '#FF9800', 'status_text' => 'white'],
];
?>
<div class="info-section">
    <h2 class="oh-heading">ORDER STATISTICS</h2>
    <div class="order-stats">
        <div class="stat-card">
            <div class="stat-number"><?= number_format($orderStats['total_orders'] ?? 0) ?></div>
            <div class="stat-label">TOTAL ORDERS</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">RM <?= number_format($orderStats['total_spent'] ?? 0, 2) ?></div>
            <div class="stat-label">TOTAL SPENT</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= number_format($orderStats['total_quantity'] ?? 0) ?></div> 
            <div class="stat-label">TOTAL ITEMS</div>
        </div>
    </div>
</div>

<div class="info-section">
    <h2 class="oh-heading">ORDER HISTORY</h2>
    <?php if (isset($errorMessage)): ?>
        <p class="error-message"><?php echo $errorMessage; ?></p>
    <?php endif; ?>

    <div class="order-list">
        <?php if (empty($recentOrders)): ?>
            <p class="oh-empty-state">NO PURCHASE HISTORY FOUND.</p>
        <?php else: ?>
            <?php foreach ($recentOrders as $order):
                $orderId = htmlspecialchars($order->order_id);
                $orderDate = new DateTime($order->created_at);
                $formattedDate = $orderDate->format('d M Y');
                $orderStatus = htmlspecialchars($order->order_status);
                $orderItems = $order->items ?? [];
                $orderTotal = number_format($order->total_amount ?? 0, 2);
                
                $statusData = $statusColors[$orderStatus] ?? ['bar' => '#ddd', 'status_bg' => '#ddd', 'status_text' => '#555'];

                $totalItemsQuantity = array_sum(array_column($orderItems, 'quantity'));
                $firstProductName = !empty($orderItems) ? htmlspecialchars($orderItems[0]->product_name ?? 'Product') : 'NO PRODUCTS';
                $moreItemsCount = count($orderItems) - 1;
                $itemPreviewCount = min(1, count($orderItems)); 
                ?>
                
                <div class="order-card" style="border-left: 8px solid <?= $statusData['bar'] ?>;">

                    <div class="order-card-header">
                        
                        <div class="order-meta">
                            <span class="order-id">ORDER ID :<?php echo $orderId; ?></span>
                            <span class="order-date"><?php echo $formattedDate; ?></span>
                        </div>
                        
                        <span class="status-badge" style="background-color: <?= $statusData['status_bg'] ?>; color: <?= $statusData['status_text'] ?>;">
                            <?php echo $orderStatus; ?>
                        </span>
                    </div>

                    <div class="order-items-row">
                        
                        <div class="order-items-preview">
    <?php if (!empty($orderItems)): 
        // 1. Get the raw image URL from the first item
        $rawUrl = $orderItems[0]->image_url ?? '';
        
        // 2. Path for Front-end (Relative to root index.php)
        if (!empty($rawUrl)) {
            $productImageUrl = 'public/' . $rawUrl;
        } else {
            $productImageUrl = 'public/images/default.jpg';
        }
    ?>
        <img src="<?= htmlspecialchars($productImageUrl) ?>" 
             alt="<?= htmlspecialchars($firstProductName ?? 'Product') ?>" 
             class="product-thumb"
             onerror="this.src='public/images/default.jpg'">
             
    <?php else: ?>
        <div class="product-thumb no-pic">NO PIC</div>
    <?php endif; ?>
</div>
                        
                        <div class="order-info">
                            <p class="product-name"><?= $firstProductName ?></p>
                            <p class="product-qty">Quantity: <?= $totalItemsQuantity ?> <?= $moreItemsCount > 0 ? "(+{$moreItemsCount} others)" : "" ?></p>
                        </div>
                        
                        <div class="order-total">
                            <span class="total-label">TOTAL</span>
                            <span class="total-amount" style="color: <?= $statusData['bar'] ?>;">RM <?php echo $orderTotal; ?></span>
                        </div>
                    </div>

                    <div class="order-actions">
                        
                        <button class="btn btn-outline view-details-btn" data-order-id="<?php echo $orderId; ?>">VIEW DETAILS</button>

                        <?php if (strtolower($orderStatus) === 'pending'): ?>
                            <button class="btn btn-success" onclick="continuePayment(<?= $orderId ?>)">CONTINUE PAYMENT</button>
                        <?php endif; ?>
                        <?php if (strtolower($orderStatus) === 'delivered'): ?>
                            <button class="btn btn-success" onclick="confirmOrderCompleted(<?= $orderId ?>)">CONFIRM RECEIVE</button>
                        <?php elseif (strtolower($orderStatus) === 'processing' || strtolower($orderStatus) === 'pending'): ?>
                            <button class="btn btn-danger" onclick="cancelOrder(<?= $orderId ?>)">CANCEL ORDER</button>
                        <?php endif; ?>

                        <div id="brutalConfirmModal" class="brutal-modal-overlay" style="display:none;">
                            <div class="brutal-modal-box">
                                <div class="modal-header-brutal">
                                    <span>SYSTEM WARNING</span>
                                    <button onclick="closeCancelModal()" class="close-x">×</button>
                                </div>
                                <div class="modal-body-brutal">
                                    <h3 style="margin-bottom: 15px; font-weight: bold;">CANCEL ORDER <span id="displayOrderId"></span>?</h3>
                                    <p style="font-size: 14px; margin-bottom: 25px; line-height: 1.4;">This action is permanent. The seller will stop processing your items immediately.</p>
                                    <div class="modal-footer-brutal">
                                        <button onclick="closeCancelModal()" class="btn-brutal">NO, GO BACK</button>
                                        <button id="finalConfirmBtn" class="btn-brutal" style="background: #F44336; color: white; border-color: #F44336;">YES, CANCEL IT</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="orderDetailsModal" class="modal-backdrop">
        <div class="modal-content">
            <span class="close-btn" id="modalCloseButton">&times;</span>
            <div id="modalDetailsBody"></div>
        </div>
    </div>
</div>

<div class="modal" id="continue-payment-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Choose Payment Method</h3>
            <span class="close" onclick="hideContinuePaymentModal()">&times;</span>
        </div>

        <br>

        <div class="payment-options">
            <label class="payment-option">
                <input type="radio" name="payment" value="wallet" checked>
                <div>
                    <div class="payment-label-main">Earth-Grocer Wallet</div>
                    <div class="payment-label-sub" id="wallet-balance"></div>
                </div>
                <button type="button" class="topup-btn" onclick="showStripePaymentModal()">Top Up Wallet</button>
            </label>

            <label class="payment-option">
                <input type="radio" name="payment" value="card">
                <div>
                    <div class="payment-label-main">Credit / Debit Card</div>
                    <div class="payment-label-sub">Visa, MasterCard, etc.</div>
                </div>
            </label>

            <label class="payment-option">
                <input type="radio" name="payment" value="cod">
                <div>
                    <div class="payment-label-main">Cash on Delivery</div>
                    <div class="payment-label-sub">Pay when your order arrives.</div>
                </div>
            </label>

            <div id="card-container" style="display:none;">
                <h3 id="checkout-section-title">Payment</h3>
                <br>

                <div id="card-element-order"></div>
                <div id="card-errors-order"></div>

            </div>
            <div class="btn-group">
                <button onclick="hideContinuePaymentModal()" class="btn-secondary btn-cancel" style="display: block;">Cancel</button>

                <button id="confirm-payment-method" class="btn-secondary" style="display: block;">
                    <span>Confirm</span>
                </button>
                <button id="submit-order-payment" class="btn-secondary" style="display: none;">
                    <span id="button-text" style="display: inline;">Pay Now</span>
                    <span id="button-spinner" style="display: none;">Processing...</span>
                </button>
            </div>
        </div>
    </div>
</div>