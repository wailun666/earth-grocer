    <!-- Stripe Payment Modal -->
    <div id="stripe-payment-modal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Top Up Wallet</h3>
                <span class="close" onclick="hideStripePaymentModal()">&times;</span>
            </div>
            <div style="padding: 20px;">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Amount (RM)</label>
                    <input type="number" id="topup-amount-input" min="10" max="1000" step="0.01" value="0"
                        style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 18px; font-weight: bold;"
                        oninput="updateTopupDisplay()">

                    <!-- Validation message -->
                    <div id="topup-validation-message" style="margin-top: 8px; font-size: 14px; min-height: 20px;"></div>

                    <div style="margin-top: 10px;">
                        <p style="font-size: 12px; color: #666; margin-bottom: 8px;">Quick amounts:</p>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <button type="button" onclick="addTopupAmount(10)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 10</button>
                            <button type="button" onclick="addTopupAmount(20)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 20</button>
                            <button type="button" onclick="addTopupAmount(50)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 50</button>
                            <button type="button" onclick="addTopupAmount(100)" style="padding: 8px 16px; background: #e8f5e9; color: #4CAF50; border: 1px solid #4CAF50; border-radius: 6px; cursor: pointer; font-size: 13px;">+RM 100</button>
                            <button type="button" onclick="setTopupAmount(0)" style="padding: 8px 16px; background: #ffebee; color: #f44336; border: 1px solid #f44336; border-radius: 6px; cursor: pointer; font-size: 13px;">Clear</button>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">Card Details</label>
                    <div id="card-element" style="padding: 12px; border: 2px solid #ddd; border-radius: 8px; background: white;"></div>
                    <div id="card-errors" style="color: #f44336; margin-top: 8px; font-size: 14px;"></div>
                </div>

                <button id="submit-payment" style="width: 100%; padding: 15px; background: #4CAF50; color: white; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: background 0.3s;">
                    <span id="button-text">Pay Now</span>
                    <span id="button-spinner" style="display: none;">Processing...</span>
                </button>

                <p style="text-align: center; margin-top: 15px; font-size: 12px; color: #999;">
                    Your payment is secure and encrypted
                </p>
            </div>
        </div>
    </div>

    <script>
        let stripe, elements, cardElement;
        let currentAmount = 0;

        // Initialize Stripe
        async function initializeStripe() {
            try {
                // Get publishable key from server
                const response = await fetch('index.php?controller=profile&action=wallet', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=get_publishable_key'
                });

                const data = await response.json();

                if (data.publishable_key) {
                    stripe = Stripe(data.publishable_key);
                    elements = stripe.elements();

                    // Create card element
                    cardElement = elements.create('card', {
                        hidePostalCode: true,
                        style: {
                            base: {
                                fontSize: '16px',
                                color: '#32325d',
                                '::placeholder': {
                                    color: '#aab7c4'
                                }
                            },
                            invalid: {
                                color: '#fa755a'
                            }
                        }
                    });

                    cardElement.mount('#card-element');

                    // Handle card errors
                    cardElement.on('change', function(event) {
                        const displayError = document.getElementById('card-errors');
                        if (event.error) {
                            displayError.textContent = event.error.message;
                        } else {
                            displayError.textContent = '';
                        }
                    });
                }
            } catch (error) {
                console.error('Error initializing Stripe:', error);
                showAlert('Failed to initialize payment system. Please refresh the page.');
            }
        }

        // Top-up amount functions
        function addTopupAmount(amount) {
            const input = document.getElementById('topup-amount-input');
            const currentValue = parseFloat(input.value) || 0;
            input.value = (currentValue + amount).toFixed(2);
        }

        function setTopupAmount(amount) {
            document.getElementById('topup-amount-input').value = amount.toFixed(2);
        }

        function updateTopupDisplay() {
            const input = document.getElementById('topup-amount-input');
            const message = document.getElementById('topup-validation-message');
            const submitButton = document.getElementById('submit-payment');
            const amount = parseFloat(input.value) || 0;

            // Reset styles
            input.style.borderColor = '#ddd';
            message.textContent = '';

            if (amount === 0) {
                // Empty or zero - no message
                return;
            }

            if (amount < 10) {
                input.style.borderColor = '#f44336';
                message.style.color = '#f44336';
                message.textContent = '⚠️ Minimum amount is RM 10';
                if (submitButton) submitButton.disabled = true;
            } else if (amount > 1000) {
                input.style.borderColor = '#f44336';
                message.style.color = '#f44336';
                message.textContent = '⚠️ Maximum amount is RM 1000 per transaction';
                if (submitButton) submitButton.disabled = true;
            } else {
                input.style.borderColor = '#4CAF50';
                message.style.color = '#4CAF50';
                message.textContent = '✓ Valid amount';
                if (submitButton) submitButton.disabled = false;
            }

        }

        // Show payment modal (no validation - just open it)
        function showStripePaymentModal() {
            document.getElementById('stripe-payment-modal').style.display = 'flex';

            // Initialize Stripe if not already done
            if (!stripe) {
                initializeStripe();
            }

            // Run validation to update UI
            updateTopupDisplay();
        }

        // Hide payment modal
        function hideStripePaymentModal() {
            document.getElementById('stripe-payment-modal').style.display = 'none';
            document.getElementById('card-errors').textContent = '';
            if (cardElement) {
                cardElement.clear();
            }
        }

        // Handle payment submission
        document.addEventListener('DOMContentLoaded', function() {
            const submitButton = document.getElementById('submit-payment');

            if (submitButton) {
                submitButton.addEventListener('click', async function(e) {
                    e.preventDefault();

                    // Get current amount from input
                    const amountInput = document.getElementById('topup-amount-input');
                    currentAmount = parseFloat(amountInput.value) || 0;

                    // Validate amount before processing
                    if (currentAmount < 10 || currentAmount > 1000) {
                        showAlert('Please enter a valid amount between RM 10 and RM 1000');
                        return;
                    }

                    if (!stripe || !cardElement) {
                        showAlert('Payment system not ready. Please try again.');
                        return;
                    }

                    setLoading(true);

                    try {
                        // Create payment intent
                        const response = await fetch('index.php?controller=profile&action=wallet', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=create_payment_intent&amount=${currentAmount}`
                        });

                        const data = await response.json();

                        if (!data.success) {
                            throw new Error(data.error || 'Failed to create payment');
                        }

                        // Confirm payment with Stripe
                        const {
                            error,
                            paymentIntent
                        } = await stripe.confirmCardPayment(
                            data.client_secret, {
                                payment_method: {
                                    card: cardElement
                                }
                            }
                        );

                        if (error) {
                            throw new Error(error.message);
                        }

                        if (paymentIntent.status === 'succeeded') {
                            // Confirm payment on server
                            const confirmResponse = await fetch('index.php?controller=profile&action=wallet', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `action=confirm_payment&payment_intent_id=${paymentIntent.id}`
                            });

                            const confirmData = await confirmResponse.json();

                            if (confirmData.success) {
                                showAlert('✅ Top up successful! New balance: RM ' + confirmData.new_balance.toFixed(2));
                                hideStripePaymentModal();
                                getWalletRequest();
                            } else {
                                throw new Error(confirmData.error || 'Failed to update wallet');
                            }
                        }

                    } catch (error) {
                        console.error('Payment error:', error);
                        document.getElementById('card-errors').textContent = error.message;
                    } finally {
                        setLoading(false);
                    }
                });
            }
        });

        // Show loading state
        function setLoading(isLoading) {
            const button = document.getElementById('submit-payment');
            const buttonText = document.getElementById('button-text');
            const buttonSpinner = document.getElementById('button-spinner');

            if (isLoading) {
                button.disabled = true;
                button.style.opacity = '0.6';
                buttonText.style.display = 'none';
                buttonSpinner.style.display = 'inline';
            } else {
                button.disabled = false;
                button.style.opacity = '1';
                buttonText.style.display = 'inline';
                buttonSpinner.style.display = 'none';
            }
        }
    </script>