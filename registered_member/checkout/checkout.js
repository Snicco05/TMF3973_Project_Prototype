const cfg = window.CHECKOUT_CONFIG;
const form = document.getElementById("checkoutForm");
const cartField = document.getElementById("cartField");
const summaryItems = document.getElementById("summaryItems");
const addressCard = document.getElementById("addressCard");

let cart = [];
try {
    cart = JSON.parse(localStorage.getItem("zusCart")) || [];
} catch (e) {
    cart = [];
}

if (!Array.isArray(cart) || cart.length === 0) {
    window.location.href = "../cart.php";
}

const rm = v => "RM " + Number(v).toFixed(2);
const selected = name => form.querySelector(`input[name="${name}"]:checked`)?.value;

function renderSummary() {
    summaryItems.innerHTML = "";
    let subtotal = 0;

    cart.forEach(item => {
        const line = item.price * item.quantity;
        subtotal += line;

        const row = document.createElement("div");
        row.className = "sum-item";

        const img = document.createElement("img");
        img.src = "../" + item.image.replace(/^\.\.\//, "");
        img.alt = item.name;

        const label = document.createElement("span");
        label.textContent = item.quantity + " x " + item.name;

        const price = document.createElement("strong");
        price.textContent = rm(line);

        row.append(img, label, price);
        summaryItems.appendChild(row);
    });

    const delivery = selected("method") === "delivery" ? cfg.deliveryFee : 0;
    const tax = Math.round(subtotal * cfg.taxRate * 100) / 100;

    document.getElementById("sSubtotal").textContent = rm(subtotal);
    document.getElementById("sDelivery").textContent = rm(delivery);
    document.getElementById("sTax").textContent = rm(tax);
    document.getElementById("sTotal").textContent = rm(subtotal + delivery + tax);
}

function updateVisibility() {
    const isDelivery = selected("method") === "delivery";
    addressCard.hidden = !isDelivery;

    const cashRadio = form.querySelector('input[value="cash"]');
    cashRadio.disabled = isDelivery;
    document.getElementById("cashChoice").classList.toggle("disabled", isDelivery);

    if (isDelivery && cashRadio.checked) {
        form.querySelector('input[name="payment"][value="card"]').checked = true;
    }

    const pay = selected("payment");
    document.getElementById("cardFields").hidden = pay !== "card";
    document.getElementById("fpxFields").hidden = pay !== "fpx";
    document.getElementById("walletFields").hidden = pay !== "ewallet";
    renderSummary();
}

document.getElementById("card_number").addEventListener("input", e => {
    e.target.value = e.target.value.replace(/\D/g, "").slice(0, 16).replace(/(.{4})/g, "$1 ").trim();
});

document.getElementById("card_expiry").addEventListener("input", e => {
    let v = e.target.value.replace(/\D/g, "").slice(0, 4);
    if (v.length > 2) v = v.slice(0, 2) + "/" + v.slice(2);
    e.target.value = v;
});

document.getElementById("postcode").addEventListener("input", e => {
    e.target.value = e.target.value.replace(/\D/g, "").slice(0, 5);
});

form.addEventListener("change", updateVisibility);

form.addEventListener("submit", () => {
    cartField.value = JSON.stringify(cart.map(i => ({ id: i.id, quantity: i.quantity })));
    const b = document.getElementById("placeOrder");
    b.disabled = true;
    b.textContent = "Placing order...";
});

updateVisibility();