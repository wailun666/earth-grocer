<?php
require_once __DIR__ . '/../helpers/HtmlHelper.php';

$cartItems = $cartItems ?? [];
$orderSummary = $orderSummary ?? [
    'subtotal' => 0,
    'discountCode' => null,
    'discountAmount' => 0,
    'total' => 0,
];;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link rel="stylesheet" href="public/css/checkout.css">
    <script src="https://js.stripe.com/v3/"></script>
</head>

<body>
    <?php include __DIR__ . '/header.php' ?>
    <div class="checkout-page-wrapper">
        <h3 class="checkout-heading">Checkout</h3>
        <p class="checkout-subtitle">Review your products and fill in your details to complete the order.</p>

        <div class="checkout-layout">
            <!-- LEFT COLUMN -->
            <div class="checkout-left">

                <!-- PRODUCT OVERVIEW -->
                <div class="checkout-card">
                    <div class="checkout-section-title">Product Overview</div>
                    <div class="product-list">
                        <?php
                        foreach ($cartItems as $item) {
                            if ($item['is_selected']) {
                        ?>
                                <div class="product-row">
                                    <div class="product-image">
                                        <img src="public/<?= $item['image_url'] ?? '' ?>" alt="<?= $item['product_name'] ?>" onerror="this.src='public/images/logo.png'">
                                    </div>
                                    <div class="product-info">
                                        <div class="product-name"><?= $item['product_name'] ?></div>
                                        <div class="product-meta">Qty: <?= $item['quantity'] ?></div>
                                    </div>
                                    <div class="product-price"><?= 'RM ' . number_format($item['subtotal'], 2) ?></div>
                                </div>
                        <?php
                            }
                        }
                        ?>
                    </div>
                </div>

                <br>

                <!-- SHIPPING DETAILS + METHOD -->
                <div class="checkout-card">
                    <div class="checkout-section-title">Shipping Details</div>

                    <!-- Saved addresses list -->
                    <div class="field-group">
                        <div class="address-button-container">
                            <label id="empty-address"></label>
                            <button type="button" class="btn-secondary" id="add-address-btn" onclick="showAddressModal()">
                                + Add New Address
                            </button>
                        </div>

                        <div class="saved-address-list">

                        </div>
                    </div>

                    <!-- address modal -->
                    <div id="address-modal" class="modal">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h3 id="modal-title">ADD NEW ADDRESS</h3>
                                <span class="close" onclick="hideAddressModal()">&times;</span>
                            </div>
                            <form id="address-form">
                                <!-- Recipient Name -->
                                <div class="field">
                                    <label for="recipient-name">RECIPIENT NAME *</label>
                                    <input type="text" id="recipient-name" name="recipient_name" pattern="[A-Za-z\s]+"
                                        title="Only alphabets and spaces allowed" required>
                                </div>

                                <!-- Phone Number -->
                                <div class="field">
                                    <label for="phone-number">PHONE NUMBER *</label>
                                    <div class="field-row">
                                        <select id="country-code" name="country_code">
                                            <option value="+60" selected>🇲🇾 +60</option>
                                            <option value="+65">🇸🇬 +65</option>
                                            <option value="+62">🇮🇩 +62</option>
                                            <option value="+63">🇵🇭 +63</option>
                                            <option value="+66">🇹🇭 +66</option>
                                            <option value="+84">🇻🇳 +84</option>
                                            <option value="+95">🇲🇲 +95</option>
                                            <option value="+673">🇧🇳 +673</option>
                                            <option value="+855">🇰🇭 +855</option>
                                            <option value="+856">🇱🇦 +856</option>
                                            <option value="+81">🇯🇵 +81</option>
                                            <option value="+82">🇰🇷 +82</option>
                                            <option value="+86">🇨🇳 +86</option>
                                            <option value="+852">🇭🇰 +852</option>
                                            <option value="+853">🇲🇴 +853</option>
                                            <option value="+886">🇹🇼 +886</option>
                                            <option value="+91">🇮🇳 +91</option>
                                            <option value="+92">🇵🇰 +92</option>
                                            <option value="+977">🇳🇵 +977</option>
                                            <option value="+94">🇱🇰 +94</option>
                                            <option value="+880">🇧🇩 +880</option>
                                            <option value="+960">🇲🇻 +960</option>
                                            <option value="+975">🇧🇹 +975</option>
                                            <option value="+98">🇮🇷 +98</option>
                                            <option value="+964">🇮🇶 +964</option>
                                            <option value="+962">🇯🇴 +962</option>
                                            <option value="+961">🇱🇧 +961</option>
                                            <option value="+965">🇰🇼 +965</option>
                                            <option value="+966">🇸🇦 +966</option>
                                            <option value="+971">🇦🇪 +971</option>
                                            <option value="+974">🇶🇦 +974</option>
                                            <option value="+968">🇴🇲 +968</option>
                                            <option value="+973">🇧🇭 +973</option>
                                            <option value="+972">🇮🇱 +972</option>
                                        </select>
                                        <input type="tel" id="phone-number" name="phone_number" placeholder="123456789"
                                            pattern="[0-9]{9,12}" title="Phone number must be between 9-12 digits" required>
                                    </div>
                                </div>

                                <!-- Address Line 1 -->
                                <div class="field">
                                    <label for="address-line-1">ADDRESS LINE 1 *</label>
                                    <input type="text" id="address-line-1" name="address_line_1" required>
                                </div>

                                <!-- Address Line 2 -->
                                <div class="field">
                                    <label for="address-line-2">ADDRESS LINE 2</label>
                                    <input type="text" id="address-line-2" name="address_line_2">
                                </div>

                                <!-- City & Postal Code -->
                                <div class="field-row">
                                    <div class="field">
                                        <label for="city">CITY *</label>
                                        <input type="text" id="city" name="city" pattern="[A-Za-z\s]+" title="Only alphabets allowed" required>
                                    </div>
                                    <div class="field">
                                        <label for="postal-code">POSTAL CODE *</label>
                                        <input type="text" id="postal-code" name="postal_code" pattern="[0-9]+" title="Only numbers allowed" required>
                                    </div>
                                </div>

                                <!-- State & Country -->
                                <div class="field-row">
                                    <div class="field">
                                        <label for="state">STATE *</label>
                                        <select id="state" name="state" required>
                                            <option value="">Select State</option>
                                            <option value="Johor">Johor</option>
                                            <option value="Kedah">Kedah</option>
                                            <option value="Kelantan">Kelantan</option>
                                            <option value="Kuala Lumpur">Kuala Lumpur</option>
                                            <option value="Labuan">Labuan</option>
                                            <option value="Melaka">Melaka</option>
                                            <option value="Negeri Sembilan">Negeri Sembilan</option>
                                            <option value="Pahang">Pahang</option>
                                            <option value="Penang">Penang</option>
                                            <option value="Perak">Perak</option>
                                            <option value="Perlis">Perlis</option>
                                            <option value="Putrajaya">Putrajaya</option>
                                            <option value="Sabah">Sabah</option>
                                            <option value="Sarawak">Sarawak</option>
                                            <option value="Selangor">Selangor</option>
                                            <option value="Terengganu">Terengganu</option>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="country">COUNTRY *</label>
                                        <select id="country" name="country" required>
                                            <option value="Malaysia" selected>Malaysia</option>
                                            <option value="Singapore">Singapore</option>
                                            <option value="Indonesia">Indonesia</option>
                                            <option value="Philippines">Philippines</option>
                                            <option value="Thailand">Thailand</option>
                                            <option value="Vietnam">Vietnam</option>
                                            <option value="Myanmar">Myanmar</option>
                                            <option value="Brunei">Brunei</option>
                                            <option value="Cambodia">Cambodia</option>
                                            <option value="Laos">Laos</option>
                                            <option value="Japan">Japan</option>
                                            <option value="South Korea">South Korea</option>
                                            <option value="China">China</option>
                                            <option value="Hong Kong">Hong Kong</option>
                                            <option value="Macau">Macau</option>
                                            <option value="Taiwan">Taiwan</option>
                                            <option value="India">India</option>
                                            <option value="Pakistan">Pakistan</option>
                                            <option value="Nepal">Nepal</option>
                                            <option value="Sri Lanka">Sri Lanka</option>
                                            <option value="Bangladesh">Bangladesh</option>
                                            <option value="Maldives">Maldives</option>
                                            <option value="Bhutan">Bhutan</option>
                                            <option value="Iran">Iran</option>
                                            <option value="Iraq">Iraq</option>
                                            <option value="Jordan">Jordan</option>
                                            <option value="Lebanon">Lebanon</option>
                                            <option value="Kuwait">Kuwait</option>
                                            <option value="Saudi Arabia">Saudi Arabia</option>
                                            <option value="United Arab Emirates">United Arab Emirates</option>
                                            <option value="Qatar">Qatar</option>
                                            <option value="Oman">Oman</option>
                                            <option value="Bahrain">Bahrain</option>
                                            <option value="Israel">Israel</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Default Address -->
                                <div class="">
                                    <label>
                                        <input type="checkbox" id="is-default" name="is_default">
                                        Set as default address
                                    </label>
                                </div>

                                <!-- Actions -->
                                <div class="modal-actions">
                                    <button type="button" class="btn-secondary btn-cancel" onclick="hideAddressModal()">CANCEL</button>
                                    <button type="submit" class="btn-secondary">SAVE ADDRESS</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <br>
                </div>
                <br>
                <div class="checkout-card">
                    <div class="checkout-section-title">Payment Method</div>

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
                    </div>
                    <div id="card-payment-modal" class="modal">
                        <div class="modal-content">
                            <div id="card-container" style="display:none;">
                                <h3 id="checkout-section-title">Payment</h3>
                                <br>

                                <div id="card-element-order"></div>
                                <div id="card-errors-order"></div>
                                <div class="btn-group">
                                    <button onclick="hidePaymentModal()" class="btn-secondary btn-cancel">Cancel</button>

                                    <button id="submit-order-payment" class="btn-secondary" style="display: none;">
                                        <span id="button-text">Pay Now</span>
                                        <span id="button-spinner" style="display: none;">Processing...</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="checkout-right">
                <div class="summary-card">
                    <h4 class="summary-title">Order Remarks</h4>
                    <div>
                        <input type="text" placeholder="Enter remarks" id="remarks-input">
                    </div>
                </div>
                <br>
                <div class="summary-card">
                    <h4 class="summary-title">Order Summary</h4>
                    <hr class="summary-divider">

                    <div class="summary-line">
                        <span>SUBTOTAL (RM)</span>
                        <span id="summary-subtotal"><?= number_format($orderSummary['subtotal'], 2) ?></span>
                    </div>

                    <div class="summary-line">
                        <span>(+) SST 6% (RM) </span>
                        <span class="sst-display"><?= number_format($orderSummary['sst'], 2) ?></span>
                    </div>

                    <div class="summary-line">
                        <span>(+) SHIPPING (RM)</span>
                        <span id="summary-shipping"><?= $orderSummary['shipping'] == 0 ? '-' : number_format($orderSummary['shipping'], 2) ?></span>
                    </div>

                    <div class="summary-line">
                        <span>(-) DISCOUNT (RM)</span>
                        <span id="summary-discount"><?= $orderSummary['discountAmount'] == 0 ? '-' : '-' . number_format($orderSummary['discountAmount'], 2) ?></span>
                    </div>

                    <div class="total-line">
                        <span>TOTAL (RM)</span>
                        <span id="summary-total"><?= number_format($orderSummary['total'], 2) ?></span>
                    </div>

                    <button class="checkout-btn" id="place-order-btn">
                        <span id="order-button-text">Place Order</span>
                        <span id="order-button-spinner" style="display: none;">Processing...</span>
                    </button>
                    <p class="checkout-note">
                        By placing your order, you agree to our Terms and Privacy Policy.
                    </p>
                </div>
            </div>
        </div>

    </div>
    <?php include __DIR__ . '/wallet_topup.php'; ?>
    <?php include __DIR__ . '/footer.php' ?>
    <script src="public/js/checkout.js"></script>
    <script src="public/js/handlePayment.js"></script>
</body>

</html>