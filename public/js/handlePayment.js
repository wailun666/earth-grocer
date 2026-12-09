// card payment modal control
function showPaymentModal() {
  const modal = document.getElementById("card-payment-modal");
  const title = document.getElementById("payment-modal-title");

  // Set title
  if (title) title.textContent = "Complete Your Payment";

  // Show modal
  modal.style.display = "flex";

  // Focus card input if exists
  const cardInput = document.querySelector("#card-element-order iframe");
  if (cardInput) setTimeout(() => cardInput.contentWindow?.focus(), 300);

  initializeOrderStripe();
}

// card payment modal control
function hidePaymentModal() {
  document.getElementById("card-payment-modal").style.display = "none";
}

async function handlePaymentMethod() {
  // if card, use stripe
  if (paymentMethod === "card") {
    showPaymentModal();

    // if cod, checkout successful
  } else if (paymentMethod === "cod") {
    await updateOrderStatusRequest();
    window.location.href =
      "index.php?controller=checkout&action=checkout_success&orderId=" +
      orderId;

    // if wallet, check wallet balance
  } else if (paymentMethod === "wallet") {
    if (
        (await payWithWalletRequest()) &&
        (await recordTransactionRequest())
      ) {
        await updateOrderStatusRequest();
        window.location.href =
          "index.php?controller=checkout&action=checkout_success&orderId=" +
          orderId;
      }
  }
}

let stripeInitialized = false;
async function initializeOrderStripe() {
   if (stripeInitialized) return;
  stripeInitialized = true;

  try {
    const res = await fetch(
      "index.php?controller=payment&action=get_publishable_key",
      {
        method: "POST",
      }
    );

    const data = await res.json();

    if (data.publishable_key) {
      stripe = Stripe(data.publishable_key);
      elements = stripe.elements();

      cardElement = elements.create("card", {
        hidePostalCode: true,
      });

      cardElement.mount("#card-element-order");
      document.getElementById("card-container").style.display = "block";
      document.getElementById("submit-order-payment").style.display = "block";

      cardElement.on("ready", () => {
        cardElement.focus();
      });

      cardElement.on("change", function (event) {
        const displayError = document.getElementById("card-errors-order");
        displayError.textContent = event.error ? event.error.message : "";
      });

      document.getElementById("submit-order-payment").onclick = handleCardPayment;
    }
  } catch (error) {
    stripeInitialized = false;
    console.error("Error initializing Stripe:", error);
  }
}

async function createPaymentIntentRequest(orderId, amount) {
  let formData = new FormData();
  formData.append("orderId", orderId);
  formData.append("amount", amount);

  try {
    const res = await fetch(
      "index.php?controller=payment&action=create_payment_intent",
      {
        method: "POST",
        body: formData,
      }
    );

    const data = await res.json();
    if (data.success && data.client_secret) {
      return data.client_secret;
    } else {
      showAlert(data.error || "Failed to create payment.", "error");
      return null;
    }
  } catch (err) {
    console.error("Error:", err);
    return null;
  }
}

async function handleCardPayment() {
  const btn = document.getElementById("submit-order-payment");
  if (btn.disabled) return;
  
  btn.disabled = true;
  document.getElementById("button-text").style.display = "none";
  document.getElementById("button-spinner").style.display = "inline";

  const clientSecret = await createPaymentIntentRequest(orderId, amount);
  if (!clientSecret) {
    btn.disabled = false;
    document.getElementById("button-text").style.display = "inline";
    document.getElementById("button-spinner").style.display = "none";
    return;
  }

  const { paymentIntent, error } = await stripe.confirmCardPayment(
    clientSecret,
    {
      payment_method: {
        card: cardElement,
      },
    }
  );

  if (error) {
    document.getElementById("card-errors-order").textContent =
      error.message || "Payment failed";
    btn.disabled = false;
    document.getElementById("button-text").style.display = "inline";
    document.getElementById("button-spinner").style.display = "none";
  } else if (paymentIntent.status === "succeeded") {
    if (await recordTransactionRequest(paymentIntent.id)) {
      await updateOrderStatusRequest();
    }
    window.location.href =
      "index.php?controller=checkout&action=checkout_success&orderId=" +
      orderId;
  }
}


// get wallet balance
async function getWalletRequest() {
  try {
    const res = await fetch("index.php?controller=wallet&action=get_wallet", {
      method: "GET",
    });

    wallet = await res.json();

    document.querySelector("#wallet-balance").textContent =
      "Wallet Balance: RM " + parseFloat(wallet["balance"]).toFixed(2);
  } catch (err) {
    console.error("Error:", err);
  }
}

async function payWithWalletRequest() {
  let formData = new FormData();
  formData.append("amount", amount);

  try {
    const res = await fetch(
      "index.php?controller=wallet&action=pay_with_wallet",
      {
        method: "POST",
        body: formData,
      }
    );

    const data = await res.json();
    if (data.success) {
      return true;
    } else {
      showAlert(data.error || "Failed to create payment.", "error");
      return false;
    }
  } catch (err) {
    console.error("Error:", err);
    return false;
  }
}

async function recordTransactionRequest(paymentIntentId = null, error = null) {
  let formData = new FormData();
  formData.append("orderId", orderId);
  formData.append("paymentMethod", paymentMethod);
  formData.append("amount", amount);
  formData.append("paymentIntentId", paymentIntentId ? paymentIntentId : null);
  formData.append("status", error ? "failed" : "success");

  try {
    const res = await fetch(
      "index.php?controller=payment&action=record_transaction",
      {
        method: "POST",
        body: formData,
      }
    );

    let data = await res.json();
    if (data.message != null) {
      showAlert(data.message, "error");
    }
    return data.success;
  } catch (err) {
    console.error("Failed to record transaction:", err);
  }
}

async function updateOrderStatusRequest() {
  let formData = new FormData();
  formData.append("orderId", orderId);
  formData.append("paymentMethod", paymentMethod);
  formData.append("status", "Processing");

  try {
    const res = await fetch(
      "index.php?controller=order&action=update_order_status",
      {
        method: "POST",
        body: formData,
      }
    );

    let data = await res.json();
    if (data.message != null) {
      showAlert(data.message, "error");
      return;
    }
  } catch (err) {
    console.error("Failed to record transaction:", err);
  }
}
