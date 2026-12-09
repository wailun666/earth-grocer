<div class="order-details-container">
    <div class="order-status-banner">
        <p><strong>Your Order Is</strong>
            <span class="status-badge status-<?= strtolower(htmlspecialchars($orderInfo->order_status ?? 'N/A')) ?>">
                <?= htmlspecialchars($orderInfo->order_status ?? 'N/A') ?>
            </span>
        </p>
    </div>

    <div class="order-body-section">
        <div class="order-details-section">
            <div class="order-meta-grid">
                <div class="order-shipping-info">
                    <div class="order-shipping-info-row">
                        <p><strong> 🚚 Shipping Information</strong></p>
                        <span class="shipping-arrow-container">
                            <span class="view-status-btn" data-view="timeline"
                                data-tracking-id="<?= htmlspecialchars($orderInfo->order_id) ?>">
                                &#x27A1;
                            </span>
                        </span>
                    </div>
                    <p>SPX Express (NDD): <?= htmlspecialchars($orderInfo->tracking_code ?? 'N/A') ?></p>
                </div>

                <div class="order-delivery-info">
                    <p><strong>📍 Delivery Information</strong></p>
                    <div class="order-delivery-info-row">
                        <p><?= htmlspecialchars($orderInfo->receiver_name ?? 'N/A') ?></p>
                        <p>(<?= htmlspecialchars($orderInfo->receiver_phone ?? 'N/A') ?>)</p>
                    </div>
                    <p><?= htmlspecialchars($orderInfo->receiver_address ?? 'N/A') ?></p>
                </div>
            </div>
        </div>

        <div class="order-items-section">
            <h3 class="section-title">📦 Purchased Items</h3>

            <?php
            $isOrderCompleted = strtolower($orderInfo->order_status ?? '') === 'completed';
            $calculatedSubtotal = 0;
            foreach ($orderItems as $item):

                $itemQuantity = htmlspecialchars($item->quantity ?? 0);
                $originalPrice = floatval($item->unit_price ?? 0);
                $discountedPrice = floatval($item->discounted_price ?? 0);
                $effectivePrice = ($discountedPrice > 0) ? $discountedPrice : $originalPrice;
                $calculatedSubtotal += ($itemQuantity * $effectivePrice);
                $productName = htmlspecialchars($item->product_name ?? 'Product Name Missing');
                $rawUrl = $item->image_url ?? '';
                $productImageUrl = !empty($rawUrl) ? 'public/' . $rawUrl : 'public/images/default.jpg';
            
                $isRated = !empty($item->is_rated) && $item->is_rated == 1;
                ?>
                <div class="item-card">
                    <div class="item-card-row">
                        <div class="item-image-container">
                            <img src="<?= htmlspecialchars($productImageUrl) ?>" 
                                alt="<?= $productName ?>" 
                                class="item-image"
                                onerror="this.src='public/images/default.jpg'">
                        </div>

                        <div class="item-details-main">
                            <div class="item-name-qty-row">
                                <p class="product-name"><?= $productName ?></p>
                                <p class="item-quantity">x<?= $itemQuantity ?></p>
                            </div>
                            <div class="unit-price">
                                <?php if ($discountedPrice > 0): ?>
                                    <p style="color:black; font-size: 0.85em;">RM <?= number_format($effectivePrice, 2) ?></p>
                                    
                                <?php else: ?>
                                    <p>RM<?= number_format($effectivePrice, 2) ?></p>
                                <?php endif; ?>
                            </div>

                        <div class="rating-button" style="display:flex; justify-content:flex-end; margin-top:5px;">
                            <?php if ($isOrderCompleted): ?>
                                <?php 
                                    $isRated = (isset($item->is_rated) && $item->is_rated == 1);
                                    $isModified = (isset($item->is_modified) && $item->is_modified == 1);
                                    $orderItemId = $item->order_item_id;
                                    $productId   = $item->product_id;
                                    $orderId     = $item->order_id;
                                    $pName       = $item->product_name ?? 'Product';
                                    $pImg        = !empty($item->image_url) ? 'public/' . $item->image_url : 'public/images/default.jpg';
                                ?>

                                <?php if (!$isRated): ?>
                                    <button class="btn-rate" 
                                            onclick="openRateModal(<?= $orderItemId ?>, <?= $productId ?>, <?= $orderId ?>, '<?= addslashes($pName) ?>', '<?= $pImg ?>', false)">
                                        Rate Product
                                    </button>

                                <?php elseif ($isRated && !$isModified): ?>
                                    <button class="btn-rate" style="background-color:#2196f3; color:white;" 
                                            onclick="openRateModal(<?= $orderItemId ?>, <?= $productId ?>, <?= $orderId ?>, '<?= addslashes($pName) ?>', '<?= $pImg ?>', true)">
                                        <i class="fa fa-edit"></i> Edit Rating
                                    </button>

                                <?php else: ?>
                                    <span style="font-size: 0.85em; color: #888; border: 1px solid #eee; padding: 6px 12px; border-radius: 20px; background: #fafafa;">
                                        <i class="fa fa-lock"></i> Review Locked
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!empty($orderInfo->remarks)): ?>
                <div class="order-remarks-box">
                    <strong>📝 Note:</strong>
                    <?= htmlspecialchars($orderInfo->remarks) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="order-summary-section">

            <h3 class="section-title">💰 Summary</h3>

            <div class="summary-line"
                style="margin-bottom: 15px; border-bottom: 1px dashed #e0e0e0; padding-bottom: 10px;">
                <p style="color: #555;">Payment Method</p>
                <p style="font-weight: bold; color: #388E3C;">
                    <?= htmlspecialchars($orderInfo->payment_method ?? 'Online Payment') ?>
                </p>
            </div>

            <div class="summary-line">
                <p>Subtotal (<?= $totalQuantity ?> items)</p>
                <p>RM <?= number_format($subtotal, 2) ?></p>
            </div>

            <div class="summary-line">
                <p>(+) SST (6%)</p>
                <p>RM <?= number_format($sstAmount, 2) ?></p>
            </div>

            <div class="summary-line">
                <p>(+) Shipping Fee</p>
                <p>RM <?= number_format($shippingFee, 2) ?></p>
            </div>

            <div class="summary-line promotion-line">
                <p>Promotion Applied</p>
                <p>-RM <?= number_format($promotionValue, 2) ?></p>
            </div>
            <hr>
            <div class="summary-line grand-total-line">
                <p><strong>Grand Total</strong></p>
                <p class="grand-total-amount">RM <?= number_format($grandTotal, 2) ?></p>
            </div>


        </div>
    </div>
</div>

<div id="rateProductModal" class="rating-modal-container modal-backdrop" role="dialog" aria-hidden="true" aria-labelledby="modalTitle">
    <div class="modal-box" role="document">
        <div class="modal-header">
            <div class="title">
                <span class="section-title">⭐ <strong id="modalTitle">Rate Product</strong></span>
            </div>
            <button class="close-btn" onclick="closeRateModal()" aria-label="Close">✕</button>
        </div>

        <div class="modal-body">
            <div class="product-preview" style="display: flex; padding-top:10px;">
               <div class="product-image-box" style="width: 60px; height: 60px; margin-right: 15px; flex-shrink: 0;">
                    <img id="rateModalImg" 
                        style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px; border: 1px solid #eee;">
                </div>
                <div class="product-info">
                    <div id="rateModalName" style="padding-top:10px;"  class="name">Product Name</div>
                    <div style="padding-top:10px;" accesskey=""class="meta">Tap the stars to rate — your feedback helps others.</div>
                </div>
            </div>

            <form id="ratingForm" onsubmit="submitRating(event)" class="rating-area">
                <input type="hidden" name="order_item_id" id="input_order_item_id">
                <input type="hidden" name="product_id" id="input_product_id">
                <input type="hidden" name="order_id" id="input_order_id">
                <input type="hidden" name="rating_score" id="input_rating_score" value="5">

                <div class="star-rating-input" aria-label="Star rating">
                    <span class="star-btn active" data-value="1" onclick="setRating(1)">★</span>
                    <span class="star-btn active" data-value="2" onclick="setRating(2)">★</span>
                    <span class="star-btn active" data-value="3" onclick="setRating(3)">★</span>
                    <span class="star-btn active" data-value="4" onclick="setRating(4)">★</span>
                    <span class="star-btn active" data-value="5" onclick="setRating(5)">★</span>
                </div>

                <div style="margin-top:12px; display:flex; gap:12px; align-items:center; justify-content:center;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:0.95rem; color:#555; cursor:pointer;">
                        <input type="checkbox" name="is_anonymous" id="is_anonymous" style="transform:scale(1.05);"> Leave review anonymously
                    </label>
                </div>

                <div style="margin-top:14px;">
                    <textarea name="review_text" id="review_text" placeholder="How was the quality? (Optional)"></textarea>
                </div>

            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-cancel" onclick="closeRateModal()">Cancel</button>
            <button id="submitBtn" class="btn btn-submit" onclick="document.getElementById('ratingForm').dispatchEvent(new Event('submit', {cancelable:true, bubbles:true}))">Submit Review</button>
        </div>
    </div>
</div>