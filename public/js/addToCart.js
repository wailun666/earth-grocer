document.addEventListener("click", async (event) => {
  const btn = event.target.closest(".add-to-cart-btn");
  if (!btn) return;

  const productId = btn.dataset.productId;
  if (!productId) {
    console.warn("Missing product id on add-to-cart button");
    return;
  }

  let quantity = 1;
  if (btn.dataset.quantityInput) {
    const qtyInput = document.getElementById(btn.dataset.quantityInput);
    const parsedQty = Number(qtyInput?.value);
    quantity = Number.isFinite(parsedQty) && parsedQty > 0 ? parsedQty : 1;
  }

  btn.disabled = true;
  try {
    const success = await addToCartRequest(productId, quantity);
    if (success) {
      // false - redirect to login
      if (typeof getCartCount === "function") {
        getCartCount();
      }
    } else {
      showAlert("Please login to add item.", "error");
      window.setTimeout(() => {
        window.location.href = "index.php?controller=auth&action=login";
      }, 1200);
    }
  } finally {
    btn.disabled = false;
  }
});

async function addToCartRequest(productId, quantity = 1) {
  let formData = new FormData();
  formData.append("productId", productId);
  formData.append("quantity", quantity);
  try {
    const res = await fetch("index.php?controller=cart&action=add_to_cart", {
      method: "POST",
      body: formData,
    });
    if (res.ok) {
      const data = await res.json();
      if (!data.success) {
        if (data.redirect) {
          return false;
        } else {
          showAlert(data.message || "Failed to add item to cart.", "error");
        }
      } else {
        showAlert("Item added to cart successfully!");
      }
      return true;
    }
  } catch (err) {
    console.log("Error: " + err);
    return false;
  }
}
