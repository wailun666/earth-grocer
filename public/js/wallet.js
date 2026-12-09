// Stripe Payment JavaScript
let stripe, elements, cardElement;
let currentAmount = 0;

// Initialize Stripe
async function initializeStripe() {
  try {
    // Get publishable key from server
    const response = await fetch("index.php?controller=profile&action=wallet", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: "action=get_publishable_key",
    });

    const data = await response.json();

    if (data.publishable_key) {
      stripe = Stripe(data.publishable_key);
      elements = stripe.elements();

      // Create card element
      cardElement = elements.create("card", {
        hidePostalCode: true,
        style: {
          base: {
            fontSize: "16px",
            color: "#32325d",
            "::placeholder": {
              color: "#0668caff",
            },
          },
          invalid: {
            color: "#fa755a",
          },
        },
      });

      cardElement.mount("#card-element");

      // Handle card errors
      cardElement.on("change", function (event) {
        const displayError = document.getElementById("card-errors");
        if (event.error) {
          displayError.textContent = event.error.message;
        } else {
          displayError.textContent = "";
        }
      });
    }
  } catch (error) {
    console.error("Error initializing Stripe:", error);
    showAlert("Failed to initialize payment system. Please refresh the page.", "error");
  }
}

// Top-up amount functions
function addTopupAmount(amount) {
  const input = document.getElementById("topup-amount-input");
  const currentValue = parseFloat(input.value) || 0;
  input.value = (currentValue + amount).toFixed(2);
  updateTopupDisplay();
}

function setTopupAmount(amount) {
  document.getElementById("topup-amount-input").value = amount.toFixed(2);
  updateTopupDisplay();
}

function updateTopupDisplay() {
  const input = document.getElementById("topup-amount-input");
  const message = document.getElementById("topup-validation-message");
  const submitButton = document.getElementById("submit-payment");
  const amount = parseFloat(input.value) || 0;

  // Reset styles
  input.style.borderColor = "#ddd";
  message.textContent = "";

  if (amount === 0) {
    // Empty or zero - no message
    return;
  }

  if (amount < 10) {
    input.style.borderColor = "#f44336";
    message.style.color = "#f44336";
    message.textContent = "⚠️ Minimum amount is RM 10";
    if (submitButton) submitButton.disabled = true;
  } else if (amount > 1000) {
    input.style.borderColor = "#f44336";
    message.style.color = "#f44336";
    message.textContent = "⚠️ Maximum amount is RM 1000 per transaction";
    if (submitButton) submitButton.disabled = true;
  } else {
    input.style.borderColor = "#4CAF50";
    message.style.color = "#4CAF50";
    message.textContent = "✓ Valid amount";
    if (submitButton) submitButton.disabled = false;
  }
}

// Show payment modal (no validation - just open it)
function showStripePaymentModal() {
  document.getElementById("stripe-payment-modal").style.display = "flex";

  // Initialize Stripe if not already done
  if (!stripe) {
    initializeStripe();
  }

  // Run validation to update UI
  updateTopupDisplay();
}

// Hide payment modal
function hideStripePaymentModal() {
  document.getElementById("stripe-payment-modal").style.display = "none";
  document.getElementById("card-errors").textContent = "";
  if (cardElement) {
    cardElement.clear();
  }
}

// Handle payment submission
document.addEventListener("DOMContentLoaded", function () {
  const submitButton = document.getElementById("submit-payment");

  if (submitButton) {
    submitButton.addEventListener("click", async function (e) {
      e.preventDefault();

      // Get current amount from input
      const amountInput = document.getElementById("topup-amount-input");
      currentAmount = parseFloat(amountInput.value) || 0;

      // Validate amount before processing
      if (currentAmount < 10 || currentAmount > 1000) {
        showAlert("Please enter a valid amount between RM 10 and RM 1000", "error");
        return;
      }

      if (!stripe || !cardElement) {
        showAlert("Payment system not ready. Please try again.", "error");
        return;
      }

      setLoading(true);

      try {
        // Create payment intent
        const response = await fetch(
          "index.php?controller=profile&action=wallet",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
            },
            body: `action=create_payment_intent&amount=${currentAmount}`,
          }
        );

        const data = await response.json();

        if (!data.success) {
          throw new Error(data.error || "Failed to create payment");
        }

        // Confirm payment with Stripe
        const { error, paymentIntent } = await stripe.confirmCardPayment(
          data.client_secret,
          {
            payment_method: {
              card: cardElement,
            },
          }
        );

        if (error) {
          throw new Error(error.message);
        }

        if (paymentIntent.status === "succeeded") {
          // Confirm payment on server
          const confirmResponse = await fetch(
            "index.php?controller=profile&action=wallet",
            {
              method: "POST",
              headers: {
                "Content-Type": "application/x-www-form-urlencoded",
              },
              body: `action=confirm_payment&payment_intent_id=${paymentIntent.id}`,
            }
          );

          const confirmData = await confirmResponse.json();

          if (confirmData.success) {
            hideStripePaymentModal();
            const currentUrl = window.location.href;
            if (
              currentUrl.includes("controller=profile") &&
              currentUrl.includes("tab=wallet")
            ) {
              window.location.href = "index.php?controller=profile&action=view&tab=wallet";
            } else {
              showAlert(
                "Top up successful! New balance: RM " +
                  confirmData.new_balance.toFixed(2)
              );
              getWalletRequest();
            }
          } else {
            throw new Error(confirmData.error || "Failed to update wallet");
          }
        }
      } catch (error) {
        console.error("Payment error:", error);
        document.getElementById("card-errors").textContent = error.message;
      } finally {
        setLoading(false);
      }
    });
  }
});

// Show loading state
function setLoading(isLoading) {
  const button = document.getElementById("submit-payment");
  const buttonText = document.getElementById("button-text");
  const buttonSpinner = document.getElementById("button-spinner");

  if (isLoading) {
    button.disabled = true;
    button.style.opacity = "0.6";
    buttonText.style.display = "none";
    buttonSpinner.style.display = "inline";
  } else {
    button.disabled = false;
    button.style.opacity = "1";
    buttonText.style.display = "inline";
    buttonSpinner.style.display = "none";
  }
}

// Withdrawal amount functions
function addWithdrawAmount(amount) {
  const input = document.getElementById("withdraw-amount-input-field");
  const currentValue = parseFloat(input.value) || 0;
  input.value = (currentValue + amount).toFixed(2);
  updateWithdrawDisplay();
}

function setWithdrawAmount(amount) {
  document.getElementById("withdraw-amount-input-field").value =
    amount.toFixed(2);
  updateWithdrawDisplay();
}

function updateWithdrawDisplay() {
  const input = document.getElementById("withdraw-amount-input-field");
  const message = document.getElementById("withdraw-validation-message");
  const submitButton = document.querySelector(
    '#withdrawal-modal button[type="submit"]'
  );
  const currentBalance =
    parseFloat(document.getElementById("current-balance").value) || 0;
  const amount = parseFloat(input.value) || 0;

  // Update hidden input
  document.getElementById("withdrawal-amount-input").value = amount;

  // Reset styles
  input.style.borderColor = "#ddd";
  message.textContent = "";

  if (amount === 0) {
    // Empty or zero - no message
    if (submitButton) submitButton.disabled = false;
    return;
  }

  if (amount < 10) {
    input.style.borderColor = "#f44336";
    message.style.color = "#f44336";
    message.textContent = "⚠️ Minimum amount is RM 10";
    if (submitButton) submitButton.disabled = true;
  } else if (amount > 1000) {
    input.style.borderColor = "#f44336";
    message.style.color = "#f44336";
    message.textContent = "⚠️ Maximum amount is RM 1000 per transaction";
    if (submitButton) submitButton.disabled = true;
  } else if (amount > currentBalance) {
    input.style.borderColor = "#f44336";
    message.style.color = "#f44336";
    message.textContent = `⚠️ Insufficient balance. You have RM ${currentBalance.toFixed(
      2
    )}`;
    if (submitButton) submitButton.disabled = true;
  } else {
    input.style.borderColor = "#4CAF50";
    message.style.color = "#4CAF50";
    message.textContent = "✓ Valid amount";
    if (submitButton) submitButton.disabled = false;
  }
}

// Withdrawal modal functions (no validation - just open it)
function showWithdrawalModal() {
  const amountInput = document.getElementById("withdraw-amount-input-field");
  const amount = parseFloat(amountInput.value) || 0;

  document.getElementById("withdrawal-amount-input").value = amount;
  document.getElementById("withdrawal-modal").style.display = "flex";

  // Run validation to update UI
  updateWithdrawDisplay();
}

function hideWithdrawalModal() {
  document.getElementById("withdrawal-modal").style.display = "none";
}
