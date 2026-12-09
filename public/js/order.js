let originalModalContent = "";
let modalBody;
let orderDetailsModal;

document.addEventListener("DOMContentLoaded", function () {
  orderDetailsModal = document.getElementById("orderDetailsModal");
  modalBody = document.getElementById("modalDetailsBody");

  if (!orderDetailsModal || !modalBody) {
    console.error(
      "Error: Modal elements not found. Check IDs 'orderDetailsModal' and 'modalDetailsBody'."
    );
    return;
  }

  // 1. Initialize main event listeners
  attachMainButtonListeners();
  attachModalCloseListeners();
});

// done order.php der view-details button click
function attachMainButtonListeners() {
  document.querySelectorAll(".view-details-btn").forEach((button) => {
    button.addEventListener("click", function () {
      const orderId = this.getAttribute("data-order-id");
      if (orderId) {
        orderDetailsModal.style.display = "block";
        modalBody.innerHTML =
          '<p style="text-align: center;">Loading Order Details...</p>';

                orderDetailsModal.classList.add('show');
                document.documentElement.style.overflow = 'hidden';
                modalBody.innerHTML = '<p style="text-align: center;">Loading Order Details...</p>';

                fetchOrderDetails(orderId);
            }
        });
    });
}

// no matter what yi ding yao you
function attachModalCloseListeners() {
  const closeBtn = orderDetailsModal.querySelector(".close-btn");
  if (closeBtn) {
    closeBtn.addEventListener("click", () => {
      orderDetailsModal.classList.remove('show');
      document.documentElement.style.overflow = 'auto';
      orderDetailsModal.style.display = "none";
    });
  }

  window.addEventListener("click", function (event) {
    if (event.target === orderDetailsModal) {
      orderDetailsModal.classList.remove('show');
      document.documentElement.style.overflow = 'auto';
      orderDetailsModal.style.display = "none";
    }
  });
}

/**
 * Fetches the main order details and populates the modal.
 * @param {string} orderId
 */
function fetchOrderDetails(orderId) {
  fetch(`index.php?controller=order&action=details&order_id=${orderId}`)
    .then((response) => {
      if (!response.ok) throw new Error();
      return response.json();
    })
    .then((data) => {
      if (data.success) {
        modalBody.innerHTML = data.html;
        originalModalContent = data.html;
        attachViewChangeListeners();
        attachConfirmButtonListener();
      } else {
        modalBody.innerHTML = `<p style="color: red;">Error: ${
          data.error || "Could not fetch data."
        }</p>`;
      }
    })
    .catch(() => {
      // Clean UI error message without logging to console
      modalBody.innerHTML =
        '<p style="color: red;">Network or Server Error. Please try again later.</p>';
    });
}

function attachViewChangeListeners() {
  document.querySelectorAll(".view-status-btn").forEach((btn) => {
    btn.removeEventListener("click", handleViewStatusClick);
    btn.addEventListener("click", handleViewStatusClick);
  });

  document.querySelectorAll(".modal-back-btn").forEach((backBtn) => {
    backBtn.removeEventListener("click", handleBackClick);
    backBtn.addEventListener("click", handleBackClick);
  });
}

function handleViewStatusClick() {
  const view = this.getAttribute("data-view");
  const trackingId = this.getAttribute("data-tracking-id");

  if (view === "timeline") {
    modalBody.innerHTML =
      '<p style="text-align: center;">Loading detailed timeline...</p>';

    fetchTimelineDetails(trackingId);
  }
}

function handleBackClick() {
  modalBody.innerHTML = originalModalContent;

  attachViewChangeListeners();
}

/**
 * Fetches the shipping timeline details.
 * @param {string} trackingId
 */
function fetchTimelineDetails(trackingId) {
  fetch(`index.php?controller=order&action=tracking&tracking_id=${trackingId}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        modalBody.innerHTML = data.html;
        attachViewChangeListeners();
      } else {
        modalBody.innerHTML = `<p style="color: red;">Error: ${
          data.error || "Could not load timeline."
        }</p>
                                     <button class="modal-back-btn">← Back to Details</button>`;
        attachViewChangeListeners();
      }
    })
    .catch((error) => {
      console.error("Fetch Error:", error);
      modalBody.innerHTML = `<p style="color: red;">Network or Server Error loading timeline.</p>
                                 <button class="modal-back-btn">← Back to Details</button>`;
      attachViewChangeListeners();
    });
}

function attachConfirmButtonListener() {
  const confirmBtn = modalBody.querySelector(".btn-confirm");

  if (confirmBtn) {
    const orderId = confirmBtn.getAttribute("onclick").match(/\d+/)[0];
    confirmBtn.removeAttribute("onclick");
    confirmBtn.addEventListener("click", function () {
      confirmOrderCompleted(orderId);
    });
  }
}

async function confirmOrderCompleted(orderId) {
    const confirmed = await showConfirm("Have you received your items? This will mark the order as completed.");

    if (confirmed) {
        fetch(`index.php?controller=order&action=complete_order&order_id=${orderId}`)
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    showAlert("🎉 Order completed! Thank you for shopping with us.", "success");
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.error || "Something went wrong.", "error");
                }
            })
            .catch((error) => {
                showAlert("Network error. Please try again.", "error");
            });
    }
}

function openRateModal(orderItemId, productId, orderId, pName, pImg, isEdit) {
    const modal = document.getElementById('rateProductModal');
    const form = document.getElementById('ratingForm');
    document.getElementById('input_order_item_id').value = orderItemId;
    document.getElementById('input_product_id').value = productId;
    document.getElementById('input_order_id').value = orderId;
    document.getElementById('rateModalName').innerText = pName;
    const modalImg = document.getElementById('rateModalImg');
    if (modalImg) {
        modalImg.src = pImg ? pImg : 'public/images/default.jpg';
    }

    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');

    if (isEdit) {
        document.getElementById('modalTitle').innerText = "Edit Your Review";
        
        fetch(`index.php?controller=rating&action=get_user_rating&order_item_id=${orderItemId}`)
            .then(res => res.json())
            .then(response => {
                if (response.success && response.data) {
                    const isAnon = Number(response.data.anon);  
                    setRating(response.data.stars); 
                    document.getElementById('review_text').value = response.data.comment || "";
                    document.getElementById('is_anonymous').checked = (isAnon === 1);
                }
            })
            .catch(err => console.error("Could not load existing rating:", err));

    } else {
        document.getElementById('modalTitle').innerText = "Rate Product";
        form.reset(); 
        setRating(5);  
    }
}

function resetRatingForm() {
    setRating(5);
    document.getElementById('review_text').value = "";
    document.getElementById('is_anonymous').checked = false;
}

function closeRateModal() {
    document.getElementById('rateProductModal').style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
}

function setRating(score) {
    document.getElementById('input_rating_score').value = score;
    
    const stars = document.querySelectorAll('#rateProductModal .star-btn');
    stars.forEach(star => {
        const val = parseInt(star.getAttribute('data-value'));
        if (val <= score) {
            star.classList.add('active'); // 变金
            star.style.color = '#FFC107';
        } else {
            star.classList.remove('active'); // 变灰
            star.style.color = '#ddd';
        }
    });
}

function submitRating(event) {
    event.preventDefault();
    const submitBtn = document.getElementById('submitBtn');
    const formData = new FormData(event.target);

    submitBtn.disabled = true;
    submitBtn.innerText = "Processing...";

    fetch('index.php?controller=rating&action=submit_rating', {
    method: 'POST',
    body: formData
    })
    .then(async res => {
        if (!res.ok) {
        
            const text = await res.text();
            console.error("SERVER ERROR DETAIL:", text);
            throw new Error("Check console for server error");
        }
        return res.json();
    })
    .then(data => { location.reload(); })
    .catch(err => { console.error(err); });
}

async function cancelOrder(orderId) {
    // Wait for the user to click "OK" in your custom confirm box
    const confirmed = await showConfirm("Are you sure you want to cancel? Items will be returned to stock.");
    
    if (confirmed) {
        fetch(`index.php?controller=order&action=cancel_order&order_id=${orderId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // showAlert is from your show-alert.js
                    showAlert("Order cancelled successfully", "success");
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.error || "Failed to cancel", "error");
                }
            })
            .catch(() => showAlert("Network error. Please try again.", "error"));
    }
}

// pending status - continue payment
let orderId = -1;
let amount = 0;
let paymentMethod = "";
function continuePayment(orderIdParam) {
  orderId = orderIdParam;
  amount = getOrderAmountRequest(orderId);
  getWalletRequest();
  showContinuePaymentModal(orderId);
}

function showContinuePaymentModal(orderId) {
  const modal = document.getElementById("continue-payment-modal");
  modal.style.display = "flex";

  modal
    .querySelector("#confirm-payment-method")
    .addEventListener("click", async function (e) {
      const paymentMethod = document.querySelector(
        'input[name="payment"]:checked'
      ).value;

      // if card, use stripe
      if (paymentMethod === "card") {
        modal.querySelector("#confirm-payment-method").style.display = "none";
        modal.querySelector("#submit-order-payment").style.display = "block";
        initializeOrderStripe();

        // if cod, checkout successful
      } else if (paymentMethod === "cod") {
        await updateOrderStatusRequest(orderId, paymentMethod);
        window.location.href =
          "index.php?controller=checkout&action=checkout_success&orderId=" +
          orderId;

        // if wallet, check wallet balance
      } else if (paymentMethod === "wallet") {
        if (amount > wallet["balance"]) {
          showAlert("Not enough balance. Please top up your wallet. ", 'error');
        } else {
          if (
            (await payWithWalletRequest()) &&
            (await recordTransactionRequest(orderId))
          ) {
            await updateOrderStatusRequest(orderId, paymentMethod);
            window.location.href =
              "index.php?controller=checkout&action=checkout_success&orderId=" +
              orderId;
          }
        }
      }
    });
}

function hideContinuePaymentModal() {
  document.getElementById("continue-payment-modal").style.display = "none";
}

function getOrderAmountRequest(orderId) {
  return fetch(
    "index.php?controller=order&action=get_order_amount&orderId=" + orderId,
    {
      method: "POST",
    }
  )
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        amount = parseFloat(data.amount);
      } else {
        console.error("Failed to get order amount:", data.error);
      }
    })
    .catch((err) => {
      console.error("Network error while fetching order amount:", err);
    });
}
