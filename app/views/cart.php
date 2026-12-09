<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="public/css/cart.css">

</head>

<body>
    <?php include __DIR__ . '/header.php' ?>

    <div class="cart-page-wrapper">
        <h3 class="cart-heading">Shopping Cart</h3>
        <p class="cart-subtitle">Please review your items before checkout. </p>

        <div class="cart-layout">

            <!-- Cart Left -->
            <div class="cart-items-wrapper">
                <div class="cart-card">
                    <div class="cart-title-row">
                        <h4>My Cart</h4>
                        <span class="cart-items-count"><?= count($cart_items) ?> item(s)</span>
                    </div>

                    <p id="empty-cart" class="cart-subtitle" style="<?= empty($cart_items) ? "display:block" : "display:none" ?>">Cart is empty. Start shopping! </p>
                    <div class="cart-items" data-cart-items='<?= json_encode($cart_items) ?>'>
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item" data-product-id="<?= $item['product_id'] ?>" data-product-quantity=" <?= $item['product_quantity'] ?>">
                                <div class="cart-item-main">
                                    <div class="cart-item-select">
                                        <input type="checkbox"
                                            class="item-select"
                                            <?= isset($item['is_selected']) && $item['is_selected'] ? 'checked' : '' ?>>
                                    </div>
                                    <div class="cart-item-image">
                                        <img src="public/<?= $item['image_url'] ?? '' ?>" alt="<?= $item['product_name'] ?>">
                                    </div>
                                    <div class="cart-item-info">
                                        <div class="cart-item-category"><?= $item['category_name'] ?></div>
                                        <div class="cart-item-name">
                                            <?= $item['product_name'] ?>
                                            <?php if ($item['discount'] !== null) { ?>
                                                <span class="cart-item-promo">
                                                    <?php
                                                    if ($item['discount']['type'] === 'Percentage') {
                                                        echo number_format($item['discount']['value'], 0) . '% OFF';
                                                    } else {
                                                        echo 'RM' . number_format($item['discount']['value'], 0) . ' OFF';
                                                    }

                                                    ?>
                                                </span>
                                            <?php } ?>
                                        </div>
                                        <div>
                                            <?php if ($item['discount'] !== null) { ?>
                                                <span class="cart-item-ori-price"><s><?= 'RM ' . number_format($item['unit_price'], 2) ?></s></span>
                                            <?php } ?>
                                            <span class="cart-item-price"><?= 'RM ' . ($item['discount'] !== null ? number_format($item['discounted_price'], 2) : number_format($item['unit_price'], 2)) ?></span>
                                        </div>
                                    </div>
                                    <div class="cart-item-qty">
                                        <button class="qty-btn">-</button>
                                        <span class="qty-display"><?= $item['quantity'] ?></span>
                                        <button class="qty-btn">+</button>
                                    </div>
                                    <div class="cart-item-total">
                                        <span>RM <?= $item['unit_price'] ?></span>
                                        <span class="cart-item-remove">Remove</span>
                                    </div>
                                </div>
                                <div class="cart-item-stock-warning">
                                    <?php if ($item['quantity'] > $item['product_quantity']): ?>
                                        <span class="warning-text">Only <?= $item['product_quantity'] ?> item(s) left in stock.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="back-to-shop">
                        <div class="cart-item-select" style="<?= empty($cart_items) ? "display:none" : "display:block" ?>">
                            <input type="checkbox" class="item-select" id="item-select-all"><span>Select All</span>
                        </div>
                        <a href="index.php">&larr; <span>Back to shop</span></a>
                    </div>
                </div>
            </div>

            <!-- summary -->
            <div class="summary-wrapper" style="<?= empty($cart_items) ? "display:none" : "display:block" ?>">
                <div class="summary-card">
                    <h4 class="summary-title">Order Summary</h4>
                    <hr class="summary-divider">

                    <form class="summary-form">
                        <p>SHIPPING</p>
                        <select id="shipping-fee">
                            <option value="5">Standard Delivery - RM 5.00</option>
                            <option value="15">Express Delivery - RM 15.00</option>
                        </select>
                        <p>DISCOUNT CODE</p>
                        <div class="discount-input-wrapper">
                            <input type="text" placeholder="Enter your code" id="discount-code">
                            <div class="discount-btn-grp">
                                <button type="button" id="discount-apply-btn">Apply</button>
                                <button type="button" id="discount-cancel-btn" disabled>X</button>
                            </div>
                        </div>
                        <span id="discount-msg"></span>
                    </form>

                    <div class="summary-line">
                        <span>SUBTOTAL (RM) </span>
                        <span class="subtotal-display"></span>
                    </div>

                    <div class="summary-line">
                        <span>(+) SST 6% (RM) </span>
                        <span class="sst-display"></span>
                    </div>

                    <div class="summary-line">
                        <span>(+) SHIPPING (RM) </span>
                        <span class="shipping-display"></span>
                    </div>

                    <div class="summary-line">
                        <span>(-) DISCOUNT (RM) </span>
                        <span id="discount-amount">-</span>
                    </div>

                    <div class="total-line">
                        <span class="summary-label total-display">TOTAL (RM) </span>
                        <span class="summary-value"></span>
                    </div>

                    <button class="checkout-btn">CHECKOUT</button>
                </div>
            </div>

        </div>
    </div>
    <?php flash_alert() ?>
    <?php include __DIR__ . '/footer.php' ?>
</body>

<script>
    let promotionApplied = null;
    let subtotal = 0;
    let total = 0;
    let discountAmount = 0;
    let shippingFee = 0;
    let sst = 0;

    document.addEventListener('DOMContentLoaded', function() {
        restoreSelectionState();
        checkCartItemsQuantity();
        calculateTotal();
    });

    // item quantity control button
    let qtyBtns = document.querySelectorAll('.qty-btn');
    qtyBtns.forEach(function(btn) {
        btn.addEventListener('click', async function() {

            let item = this.closest('.cart-item');
            let qtyDisplay = this.parentElement.querySelector('.qty-display');
            let qty = parseInt(qtyDisplay.textContent) || 0;
            let priceElement = item.querySelector('.cart-item-info .cart-item-price');
            let price = parseFloat(priceElement.textContent.replace('RM', '').trim()) || 0;
            let totalElement = item.querySelector('.cart-item-total span');
            let productId = item.dataset.productId;
            let productQty = parseInt(item.dataset.productQuantity) || 0;

            // increase - update quantity
            if (btn.textContent.trim() === '+') {
                qty++;
                if (await updateItemRequest(productId, qty)) qtyDisplay.textContent = qty;

                // decrease - update quantity 
                // if quantity == 0 remove item
            } else if (btn.textContent.trim() === '-') {
                if (qty > 1) {
                    qty--;
                    if (await updateItemRequest(productId, qty)) qtyDisplay.textContent = qty;
                } else {
                    await removeItem(btn);
                }
            }

            // check stock quantity
            checkCartItemsQuantity();
            // update subtotal & total
            calculateTotal();
        })
    })

    // remove item button
    let removeBtns = document.querySelectorAll('.cart-item-remove');
    removeBtns.forEach(function(btn) {
        btn.addEventListener('click', async function() {
            await removeItem(btn);
            calculateTotal();
        })
    })

    // check to select item
    let checkboxes = document.querySelectorAll('.item-select');
    let selectAllCb = document.querySelector('#item-select-all');
    checkboxes.forEach(function(input) {
        input.addEventListener('change', async function() {
            calculateTotal();
            if (!input.checked) {
                selectAllCb.checked = false;
            }
            await saveCartToSession();
        })
    })
    selectAllCb.addEventListener('click', async function() {
        let state = selectAllCb.checked;
        document.querySelectorAll('.item-select').forEach(cb => {
            cb.checked = state;
        });
    })

    // select shipping fee
    let shippingFeeSelect = document.querySelector('#shipping-fee').addEventListener('change', calculateTotal);

    // apply discount code
    let applyCodeBtn = document.querySelector('#discount-apply-btn');
    applyCodeBtn.addEventListener('click', async function() {
        promotionApplied = await applyCodeRequest();
        if (promotionApplied != null) {
            calculateTotal();
            document.querySelector('#discount-apply-btn').disabled = true;
            document.querySelector('#discount-cancel-btn').disabled = false;
        }
    })

    // cancel discount code
    let cancelCodeBtn = document.querySelector('#discount-cancel-btn');
    cancelCodeBtn.addEventListener('click', async function() {
        promotionApplied = null;
        calculateTotal();
        document.querySelector('#discount-apply-btn').disabled = false;
        document.querySelector('#discount-cancel-btn').disabled = true;
        document.querySelector('#discount-msg').textContent = '';
        document.querySelector('#discount-code').value = '';
    })

    // proceed to checkout
    let checkoutBtn = document.querySelector('.checkout-btn');
    checkoutBtn.addEventListener('click', async function() {
        await saveCartToSession();
        location.href = 'index.php?controller=checkout&action=checkout';
    })

    // check stock levels & controls quantity button & disable/enable select item button
    function checkCartItemsQuantity() {
        let cartItems = document.querySelectorAll('.cart-item');
        cartItems.forEach(item => {
            let qtyDisplay = item.querySelector('.qty-display');

            let qty = parseInt(qtyDisplay.textContent) || 0;
            let productQty = parseInt(item.dataset.productQuantity) || 0;

            let increaseBtn = item.querySelector('.qty-btn:last-child');
            let cb = item.querySelector('.item-select');

            if (qty > productQty) {
                cb.checked = false;
                cb.disabled = true;
                increaseBtn.disabled = true;

                // warning message - insufficient stock
                let warningDiv = item.querySelector('.cart-item-stock-warning');
                warningDiv.innerHTML = '';

            } else if (qty === productQty) {
                cb.disabled = false;
                increaseBtn.disabled = true;
            } else {
                cb.disabled = false;
                increaseBtn.disabled = false;
            }
        });
    }

    // remove item & if item == 0 remove summary block & replace with empty cart text
    async function removeItem(btn) {
        let item = btn.closest('.cart-item');
        let productId = item.dataset.productId;

        let confirmRemove = await showConfirm('Are you sure you want to remove the item? ');
        if (confirmRemove && await removeItemRequest(productId)) {
            item.remove();
            document.querySelector('.cart-items-count').textContent = document.querySelectorAll('.cart-item').length + " item(s)"
            if (document.querySelectorAll('.cart-item').length === 0) {
                document.querySelector('#empty-cart').style.display = 'block';
                document.querySelector('.cart-item-select').style.display = 'none';
                document.querySelector('.summary-wrapper').style.display = 'none';
            }
            window.location.reload();
        }
    }

    // post request to update quantity to cart
    async function updateItemRequest(productId, quantity) {
        let formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        try {
            const res = await fetch('index.php?controller=cart&action=update_item', {
                method: 'POST',
                body: formData
            })

            if (!res.ok) {
                showAlert('Failed to update item. ', 'error');
                return false;
            } else {
                return true;
            }
        } catch (err) {
            console.error('Error: ' + err);
            return false;
        }
    }

    // post request to remove item from cart
    async function removeItemRequest(productId) {
        let formData = new FormData();
        formData.append('product_id', productId);
        try {
            const res = await fetch('index.php?controller=cart&action=remove_item', {
                method: 'POST',
                body: formData
            })
            if (!res.ok) {
                showAlert('Failed to remove item. ', 'error');
                return false;
            } else {
                return true;
            }
        } catch (err) {
            console.error('Error: ' + err);
            return false;
        }
    }

    // post request to apply discount code
    async function applyCodeRequest() {
        let code = document.querySelector('#discount-code').value.trim();

        let formData = new FormData();
        formData.append('code', code);
        formData.append('subtotal', subtotal);
        try {
            const res = await fetch('index.php?controller=promotion&action=apply_code', {
                method: 'POST',
                body: formData
            })
            const data = await res.json();
            let msgSpan = document.querySelector('#discount-msg');
            msgSpan.textContent = data.message;
            if (data.success) {
                msgSpan.style.color = 'green';
                return data.promotionApplied;
            } else {
                msgSpan.style.color = 'red';
                return null;
            }
        } catch (err) {
            console.error('Error: ' + err);
            return null;
        }
    }

    async function saveCartToSession() {
        let cartItems = JSON.parse(document.querySelector('.cart-items').dataset.cartItems);

        let cartItemElements = document.querySelectorAll('.cart-item');

        cartItemElements.forEach(el => {
            let productId = el.dataset.productId;
            let checkbox = el.querySelector('.item-select');

            let itemObj = cartItems.find(ci => String(ci.product_id) === String(productId));
            if (itemObj) {
                itemObj.is_selected = checkbox ? checkbox.matches(':checked') : true;
            }
        });

        let itemTotalSpans = document.querySelectorAll('.cart-item-total span:first-child');
        let itemTotal = [];
        itemTotalSpans.forEach(span => {
            let value = parseFloat(span.textContent.replace('RM', '').trim());
            itemTotal.push(value);
        });

        let orderSummary = {
            subtotal: subtotal,
            sst: sst,
            shipping: shippingFee,
            discountCode: promotionApplied ? promotionApplied.code : '',
            discountAmount: discountAmount,
            total: total
        }
        let formData = new FormData();
        formData.append('cartItems', JSON.stringify(cartItems));
        formData.append('orderSummary', JSON.stringify(orderSummary));
        formData.append('itemTotal', JSON.stringify(itemTotal));

        try {
            const res = await fetch('index.php?controller=cart&action=save_cart_to_session', {
                method: 'POST',
                body: formData
            });
        } catch (err) {
            console.error('Error:', err);
        }
    }

    function calculateTotal() {
        total = 0;
        discountAmount = 0;
        subtotal = 0;
        shippingFee = 0;
        sst = 0;
        let items = document.querySelectorAll('.cart-item');

        // calculate subtotal
        items.forEach((item) => {

            let itemPrice = parseFloat(item.querySelector('.cart-item-price').textContent.replace('RM', '').trim()) || 0;
            let itemQuantity = parseInt(item.querySelector('.qty-display').textContent) || 0;

            // each item total price
            let itemTotalPrice = itemPrice * itemQuantity;
            item.querySelector('.cart-item-total span').textContent = itemTotalPrice.toFixed(2);

            let checkbox = item.querySelector('.item-select');
            if (checkbox && checkbox.matches(':checked')) {
                // update subtotal
                subtotal += itemTotalPrice;
            }

        })

        if (subtotal > 0) {
            total += subtotal;
            // calculate sst
            sst = total * 0.06;
            total += sst;
            // calculate shipping fee
            shippingFee = parseFloat(document.querySelector('#shipping-fee option:checked').value);
            total += shippingFee;
            // calculate discount (if code applied) 
            if (promotionApplied) {
                if (promotionApplied.type === 'Percentage') {
                    discountAmount = subtotal * promotionApplied.value / 100;
                } else if (promotionApplied.type === 'Fixed') {
                    discountAmount = parseFloat(promotionApplied.value);
                }
                total -= discountAmount;
                if(total < 0){
                    total = 0;
                }
            }
            document.querySelector('.checkout-btn').disabled = false;
        } else {
            document.querySelector('.checkout-btn').disabled = true;
        }

        document.querySelector('.subtotal-display').textContent = subtotal.toFixed(2);
        document.querySelector('.sst-display').textContent = sst.toFixed(2);
        document.querySelector('.shipping-display').textContent = shippingFee.toFixed(2);
        document.querySelector('#discount-amount').textContent = discountAmount === 0 ? '-' : ('-' + discountAmount.toFixed(2));
        document.querySelector('.summary-value').textContent = total.toFixed(2);

        // if no item selected, cannot apply discount
        if (subtotal <= 0) {
            document.querySelector('#discount-code').value = '';
            promotionApplied = null;
            document.querySelector('#discount-apply-btn').disabled = true;
        } else {
            document.querySelector('#discount-apply-btn').disabled = false;
        }
    }

    // restore items selection based on session
    function restoreSelectionState() {
        document.querySelector('#item-select-all').checked = false;

        let cartItems = JSON.parse(document.querySelector('.cart-items').dataset.cartItems);

        let selectedItems = cartItems
            .filter(ci => ci.is_selected)
            .map(ci => String(ci.product_id));

        document.querySelectorAll('.cart-item').forEach(item => {
            let checkbox = item.querySelector('.item-select');
            let productId = String(item.dataset.productId);

            if (selectedItems.includes(productId)) {
                checkbox.checked = true;
            }
        });
    }
</script>

</html>