function showAlert(msg, type = "success") {
  const div = document.createElement("div");
  div.className = "toast " + type;
  div.innerHTML = `
    <div class='toast ${type}' style='
        padding: 12px 15px; border-radius: 8px; margin-bottom: 15px; 
        display: flex; align-items: center; gap: 10px;'>
            <span style="font-size:20px;">${type === "error" ? "⚠" : "✓"}</span>
            <span>${msg}</span>
    </div>
    `;
  document.body.prepend(div);

  setTimeout(() => {
    div.style.display = "none";
  }, 5000);
}

function showConfirm(msg) {
  return new Promise((resolve) => {
    const overlay = document.createElement("div");
    overlay.style.cssText = `
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.4);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
    `;

    const box = document.createElement("div");
    box.className = "confirm";
    box.style.cssText = `
      background: #fff;
      padding: 16px 18px;
      border-radius: 8px;
      min-width: 260px;
      display: flex;
      flex-direction: column;
      gap: 12px;
      font-size: 14px;
    `;

    box.innerHTML = `
      <div style="display:flex; gap:10px; align-items:center;">
        <span style="font-size:20px;">⚠</span>
        <span>${msg}</span>
      </div>
      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button class="cancel" style="">Cancel</button>
        <button class="ok">OK</button>
      </div>
    `;

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    box.querySelector(".ok").onclick = () => {
      overlay.remove();
      resolve(true);
    };

    box.querySelector(".cancel").onclick = () => {
      overlay.remove();
      resolve(false);
    };
  });
}
