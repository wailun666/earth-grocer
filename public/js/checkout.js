let orderId = -1;
let amount = 0;
let paymentMethod = "";
let wallet;

document.addEventListener("DOMContentLoaded", () => {
  getAddressesRequest();
  getWalletRequest();

  document.querySelectorAll('input[name="payment"]').forEach((radio) => {
    radio.addEventListener("change", (e) => {
      document.getElementById("card-container").style.display =
        e.target.value === "card" ? "block" : "none";
    });
  });
});

document
  .querySelector("#address-form")
  .addEventListener("submit", addNewAddressRequest);

document
  .querySelector("#place-order-btn")
  .addEventListener("click", async function () {
    document.getElementById("order-button-text").style.display = "none";
    document.getElementById("order-button-spinner").style.display = "inline";
    document.querySelector("#place-order-btn").disabled = true;

    paymentMethod = document.querySelector(
      'input[name="payment"]:checked'
    ).value;

    if (orderId === -1) {
      // first time click, place new order
      if (await createOrderRequest()) {
        await removeOrderedItemFromCart();
        await handlePaymentMethod();
      }
    } else {
      await handlePaymentMethod();
    }

    document.getElementById("order-button-text").style.display = "inline";
    document.getElementById("order-button-spinner").style.display = "none";
    document.querySelector("#place-order-btn").disabled = false;
  });

// shipping address modal control
function showAddressModal(address = null) {
  const modal = document.getElementById("address-modal");
  const form = document.getElementById("address-form");
  const title = document.getElementById("modal-title");

  title.textContent = "ADD NEW ADDRESS";
  document.getElementById("country-code").value = "+60"; // default to Malaysia

  modal.style.display = "flex";

  // Attach validation listeners after modal is shown
  document
    .getElementById("phone-number")
    .addEventListener("input", function (e) {
      this.value = this.value.replace(/[^0-9]/g, "");
    });

  document
    .getElementById("recipient-name")
    .addEventListener("input", function (e) {
      this.value = this.value.replace(/[^A-Za-z\s]/g, "");
    });

  document.getElementById("city").addEventListener("input", function (e) {
    this.value = this.value.replace(/[^A-Za-z\s]/g, "");
  });

  document
    .getElementById("postal-code")
    .addEventListener("input", function (e) {
      this.value = this.value.replace(/[^0-9]/g, "");
    });
}

// shipping address modal control
function hideAddressModal() {
  document.getElementById("address-modal").style.display = "none";
}

async function addNewAddressRequest(event) {
  event.preventDefault();

  const form = document.querySelector("#address-form");
  let formData = new FormData(form);
  formData.append("isCheckout", "true");

  try {
    const res = await fetch("index.php?controller=shipping&action=create", {
      method: "POST",
      body: formData,
    });

    const data = await res.json();
    if (!res.ok) {
      showAlert(await res.json().message);
      return false;
    } else {
      showAlert("New address added. ", "success");
      hideAddressModal();
      getAddressesRequest();
      return true;
    }
  } catch (err) {
    console.error("Error:", err);
    return false;
  }
}

async function getAddressesRequest() {
  try {
    const res = await fetch(
      "index.php?controller=shipping&action=get_checkout_addresses",
      {
        method: "POST",
      }
    );

    const data = await res.json();

    if (!data.success) {
      console.error(data.message);
      return;
    }

    const listContainer = document.querySelector(".saved-address-list");
    const emptyMsg = document.getElementById("empty-address");

    listContainer.innerHTML = "";

    // if no address store
    if (!data.addresses || data.addresses.length === 0) {
      emptyMsg.textContent = "Please add a new address for shipping!";
      listContainer.style.display = "none";
      return;
    }

    // if address list not empty
    emptyMsg.textContent = "Select your address for shipping!";
    listContainer.style.display = "block";

    data.addresses.forEach((address, index) => {
      const label = document.createElement("label");
      label.classList.add("saved-address-item");

      label.innerHTML = `
                <div class="saved-address-content field">
                    <div class="saved-address-name"><strong>${
                      address.recipient_name
                    }</strong>    ${address.phone}</div>
                    <div class="saved-address-lines">
                        ${address.address_line1}${
        address.address_line2 ? ", " + address.address_line2 : ""
      }
                        <br>
                        ${address.city}, ${address.state}, ${
        address.postal_code
      }, ${address.country}
                    </div>
                </div>
                <input type="radio" name="address" value='${JSON.stringify(
                  address
                )}' ${address.is_default ? "checked" : ""}>
            `;
      listContainer.appendChild(label);
    });
  } catch (err) {
    console.error("Error fetching addresses:", err);
  }
}

async function createOrderRequest() {
  let addressSelected = document.querySelector('input[name="address"]:checked');
  console.log(addressSelected)
  if (addressSelected == null) {
    showAlert("Please select an address! ", "error");
    return false;
  }
  let shippingDetails = JSON.parse(addressSelected.value);

  if (paymentMethod === "wallet") {
    amount = parseFloat(document.querySelector("#summary-total").textContent);
    if (amount > wallet["balance"]) {
      showAlert("Not enough balance. Please top up your wallet. ", 'error');
      return false;
    }
  }

  let remarks = document.getElementById("remarks-input").value.trim();

  let formData = new FormData();
  formData.append("shippingDetails", JSON.stringify(shippingDetails));
  formData.append("paymentMethod", paymentMethod);
  formData.append("remarks", remarks);

  try {
    const res = await fetch("index.php?controller=order&action=create_order", {
      method: "POST",
      body: formData,
    });

    const data = await res.json();
    if (data.success) {
      orderId = data.orderId;
      amount = data.amount;
      return true;
    } else {
      showAlert(data.message, "error");
      return false;
    }
  } catch (err) {
    console.error("Error:", err);
    return false;
  }
}

async function removeOrderedItemFromCart() {
  try {
    const res = await fetch(
      "index.php?controller=cart&action=remove_ordered_item",
      {
        method: "GET",
      }
    );
  } catch (err) {
    console.error("Error:", err);
    return false;
  }
}
