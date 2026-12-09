<?php

require_once __DIR__ . '/../../helpers/HtmlHelper.php';
require_once __DIR__ . '/../../helpers/Icons.php';
$members = $members ?? [];
$products = $products ?? [];

$formConfig = [
    'title' => 'Create New Order',
    'action' => 'index.php?controller=order&action=cms_create_order',
    'method' => 'POST',
    'back_url' => 'index.php?controller=order&action=cms_order_list',
    'submit_text' => 'Create Order',
    'hidden_fields' => [
        'order_status' => 'Processing', 
        'created_at' => date('Y-m-d H:i:s'),
    ],
    'scripts' => [
        'receiver_name' => 'letters',       
        'receiver_phone' => 'numbers' 
    ],

    'fields' => [
        
        ['type' => 'custom', 'html' => '<h3>1. Customer Information</h3>'],

        ['type' => 'custom', 'html' => '
        <div class="input-group">
            <label>1.1 Select Member</label>
            <select name="member_id" id="memberSelect" required onchange="fillCustomerDetails()">
                <option value="" data-name="" data-phone="" data-address="">-- Choose a Member --</option>
                ' . array_reduce($members, function($carry, $m) {
                    $rawPhone = $m['phone_number'] ?? $m->phone_number ?? '';
                    $countryCode = '+60';
                    $phoneOnly = $rawPhone;
                    if (substr($rawPhone, 0, 3) === '+60') {
                        $countryCode = '+60';
                        $phoneOnly = substr($rawPhone, 3);
                    }
                    $member_id = $m['member_id'] ?? $m->member_id;
                    $name = $m['name'] ?? $m->name ?? '';
                    $address = $m['address'] ?? $m->address ?? '';
                    
                    return $carry . "<option value=\"{$member_id}\" 
                            data-name=\"" . htmlspecialchars($name) . "\"
                            data-country=\"" . htmlspecialchars($countryCode)."\"
                            data-phone=\"" . htmlspecialchars($phoneOnly) . "\"
                            data-address=\"" . htmlspecialchars($address) . "\">
                        " . htmlspecialchars($name ?? 'User #' . $member_id) . " (ID: {$member_id})
                    </option>";
                }, '') . '
            </select>
        </div>
    '],
        ['type' => 'custom', 'html' => '<div class="form-grid">'],
        ['type' => 'text', 'name' => 'receiver_name', 'label' => 'Receiver Name', 'required' => true],
        ['type' => 'phone', 'name' => 'receiver_phone', 'label' => 'Phone', 'required' => true],
        ['type' => 'custom', 'html' => '</div>'],
        ['type' => 'textarea', 'name' => 'receiver_address', 'label' => 'Address', 'required' => true],
        ['type' => 'custom', 'html' => '<h3>2. Payment & Shipping</h3>'],
        ['type' => 'custom', 'html' => '<div class="form-grid">'],
        ['type' => 'readonly', 'name' => 'payment_display', 'label' => 'Payment Method', 'value' => 'Cash (COD)'],
        ['type' => 'custom', 'html' => '<input type="hidden" name="payment_method" value="Cash (COD)">'],
        ['type' => 'custom', 'html' => '
            <div class="input-group">
                <label>Tracking Code (Auto-Generated)</label>
                <input type="text" value="' . htmlspecialchars($trackingCodeValue) . '" readonly style="background-color: #f0f0f0; cursor: not-allowed;">
                <input type="hidden" name="tracking_code" value="' . htmlspecialchars($trackingCodeValue) . '">
                <small class="field-hint"> Default courier: SPX Express</small>
            
            </div>
        '],
        
        ['type' => 'custom', 'html' => '</div>'],
        ['type' => 'custom', 'html' => '<h3>3. Order Items</h3>'],
        ['type' => 'custom', 'html' => 
            '<div id="items-container">
                <div class="item-row">
                    <div class="form-grid" style="grid-template-columns: 4fr 1.5fr 80px; gap: 15px;">' . 
                        
                        '<div class="input-group">
                            <label style="font-size:0.85em;">Product</label>
                            <select name="product_id[]" required onchange="calculateTotal()">
                                <option value="" data-price="0">-- Select Product --</option>' . 
                                array_reduce($products, function($carry, $p) {
                                    $product_id = $p['product_id'] ?? $p->product_id;
                                    $product_price = $p['product_price'] ?? $p->product_price;
                                    $product_name = $p['product_name'] ?? $p->product_name;
                                    $stock_qty     = $p['product_quantity'] ?? $p->product_quantity;

                                    return $carry . "<option value=\"{$product_id}\" data-price=\"{$product_price}\" data-stock=\"{$stock_qty}\" >" . htmlspecialchars($product_name) . " (RM{$product_price}) - Stock: {$stock_qty}" . "</option>";
                                }, '') .
                            '</select>
                        </div>' .
                        
                        '<div class="input-group">
                            <label style="font-size:0.85em;">Qty</label>
                            <input type="number" name="quantity[]" value="1" min="1" required oninput="calculateTotal()">
                        </div>' .
                        '<input type="hidden" name="product_price[]" value="0.00">' .
                        '<div style="display:flex; align-items:center; padding-bottom:5px;">
                            <button type="button" class="button danger" onclick="removeItem(this)" style="box-shadow: none; border-radius: 0; padding: 8px 10px;">' . Icons::get('times') . '</button>
                        </div>
                    </div>
                </div>
            </div>'
        ],
        
        ['type' => 'custom', 'html' => 
            '<button type="button" class="button secondary" onclick="addNewItem()" style="margin-top:10px; width:100%; box-shadow: 3px 3px 0 #a0aec0;">+ Add Another Item</button>'
        ],
        ['type' => 'custom', 'html' => '<h3 style="margin-top: 25px;">4. Payment Details</h3>'],
        ['type' => 'custom', 'html' => '<div class="form-grid">'],
        ['type' => 'readonly', 'name' => 'display_subtotal', 'label' => 'Subtotal (RM)', 'value' => '0.00', 'attr' => 'id="displaySubtotal"'],
        ['type' => 'readonly', 'name' => 'sst_amount', 'label' => 'SST (6%) (RM)', 'value' => '0.00', 'attr' => 'id="displaySST"'],
        ['type' => 'custom', 'html' => '
            <div class="input-group">
                <label>Shipping Method</label>
                <select name="shipping_fee" id="shippingSelect" onchange="calculateTotal()" class="form-control">
                    <option value="5" data-label="Standard">Standard Delivery - RM 5.00</option>
                    <option value="15" data-label="Express">Express Delivery - RM 15.00</option>
                    <option value="0" data-label="Free">Free Shipping - RM 0.00</option>
                </select>
            </div>
        '],
        ['type' => 'custom', 'html' => '
            <div class="input-group">
                <label>Promotion / Discount (RM)</label>
                <input type="number" name="promotion_value" id="promoInput" 
                    value="' . ($oldInput['promotion_value'] ?? '0') . '" 
                    min="0" step="0.01" 
                    oninput="calculateTotal()" 
                    class="form-control">
                
                <small id="promo-error" style="color: #dc2626; display: none; margin-top: 5px;">
                    <i class="fa fa-exclamation-circle"></i> Discount cannot be more than Subtotal!
                </small>
            </div>
        '],
        ['type' => 'readonly', 'name' => 'display_grand_total', 'label' => 'Grand Total (RM)', 'value' => '0.00', 'attr' => 'id="displayGrandTotal" style="color:#2b6cb0; border-color:#2b6cb0;"'],
        ['type' => 'custom', 'html' => '</div>'],
        ['type' => 'text', 'name' => 'remarks', 'label' => 'Remarks', 'attr' => 'placeholder="Optional notes..."'],
    ],
];

include __DIR__ . '/general_form.php';
?>
<script>
    function addNewItem() {
        const container = document.getElementById('items-container');
        const firstRow = container.querySelector('.item-row');
        const newRow = firstRow.cloneNode(true);

        newRow.querySelector('select').value = "";
        newRow.querySelector('input[name="quantity[]"]').value = "1";
        newRow.querySelector('input[name="product_price[]"]').value = "0.00"; 

        container.appendChild(newRow);
    }

    function removeItem(btn) {
        const container = document.getElementById('items-container');
        if (container.querySelectorAll('.item-row').length > 1) {
            btn.closest('.item-row').remove();
            calculateTotal(); 
        }
    }

    // Calculation logic
    function calculateTotal() {
        let subtotal = 0;
        const rows = document.querySelectorAll('.item-row');
        const submitBtn = document.querySelector('button[type="submit"]');

        let hasStockError = false; 
        let hasPromoError = false;

        rows.forEach(row => {
            const select = row.querySelector('select[name="product_id[]"]');
            const qtyInput = row.querySelector('input[name="quantity[]"]');
            const priceHiddenInput = row.querySelector('input[name="product_price[]"]'); 
            
            let errorSmall = row.querySelector('.stock-error');
            if (!errorSmall) {
                errorSmall = document.createElement('small');
                errorSmall.className = 'stock-error';
                errorSmall.style.cssText = 'color: #dc2626; display: block; font-size: 0.8em; margin-top: 4px;';
                qtyInput.parentNode.appendChild(errorSmall); 
            }

            if (select && select.selectedIndex >= 0) {
                const selectedOption = select.options[select.selectedIndex];
                const price = parseFloat(selectedOption.dataset.price) || 0;
                const stock = parseInt(selectedOption.dataset.stock) || 0; 
                const qty = parseInt(qtyInput.value) || 0;

                if (select.value !== "") {
                    if (qty > stock) {
                        errorSmall.innerText = `Out of Stock! Only ${stock} left.`;
                        qtyInput.style.borderColor = '#dc2626';
                        qtyInput.style.backgroundColor = '#fee2e2';
                        hasStockError = true; 
                    } else {
                        errorSmall.innerText = '';
                        qtyInput.style.borderColor = '#ddd';
                        qtyInput.style.backgroundColor = '#fff';
                    }
                } else {
                    errorSmall.innerText = '';
                    qtyInput.style.borderColor = '#ddd';
                    qtyInput.style.backgroundColor = '#fff';
                }

                if (priceHiddenInput) priceHiddenInput.value = price.toFixed(2);
                subtotal += price * qty;
            }
        });

        let sst = subtotal * 0.06;
        const shippingSelect = document.getElementById('shippingSelect');
        let shipping = shippingSelect ? parseFloat(shippingSelect.value) : 0;

        const promoInput = document.getElementById('promoInput');
        const promoError = document.getElementById('promo-error');
        let promo = promoInput ? parseFloat(promoInput.value || '0') : 0;
        let totalBeforeDiscount = subtotal + sst + shipping;

        if (promo > totalBeforeDiscount) {
            if(promoError) promoError.style.display = 'block'; 
            if(promoInput) {
                promoInput.style.borderColor = '#dc2626';
                promoInput.style.backgroundColor = '#fee2e2';
            }
            hasPromoError = true;
        } else {
            if(promoError) promoError.style.display = 'none';
            if(promoInput) {
                promoInput.style.borderColor = '#ddd'; 
                promoInput.style.backgroundColor = '#fff';
            }
        }
        let grandTotal = totalBeforeDiscount - promo;
        
        document.getElementById('displaySubtotal').value = subtotal.toFixed(2);
        document.getElementById('displaySST').value = sst.toFixed(2);
        document.getElementById('displayGrandTotal').value = (grandTotal > 0 ? grandTotal : 0).toFixed(2);

        if (submitBtn) {
            if (hasStockError || hasPromoError) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
                
                if (hasStockError) submitBtn.innerText = "Fix Stock Issues";
                else if (hasPromoError) submitBtn.innerText = "Fix Discount Amount";
            } else {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
                submitBtn.innerText = "Create Order";
            }
        }
    }
    
    function fillCustomerDetails() {
        const select = document.getElementById('memberSelect');
        const selectedOption = select.options[select.selectedIndex];

        const name = selectedOption.getAttribute('data-name');
        const country = selectedOption.getAttribute('data-country');
        const phone = selectedOption.getAttribute('data-phone');
        const address = selectedOption.getAttribute('data-address');

        document.querySelector('input[name="receiver_name"]').value = name || '';
        document.querySelector('select[name="country_code"]').value = country || '+60';
        document.querySelector('input[name="receiver_phone"]').value = phone || '';
        document.querySelector('textarea[name="receiver_address"]').value = address || '';
    }
    
    // Initial calculation on load
    document.addEventListener('DOMContentLoaded', function() {
        calculateTotal(); 
    });
</script>