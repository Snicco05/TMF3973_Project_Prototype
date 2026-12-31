const cfg = window.CHECKOUT_CONFIG || {};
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

// Use the latest database prices if provided by CHECKOUT_CONFIG
if (cfg.prices && typeof cfg.prices === "object") {
    cart.forEach(item => {
        const latest = cfg.prices[item.id];
        if (latest !== undefined) {
            item.basePrice = latest;
            item.price = latest;
        }
    });
    localStorage.setItem("zusCart", JSON.stringify(cart));
}

const rm = value => "RM " + Number(value).toFixed(2);

const selected = name =>
    form.querySelector(`input[name="${name}"]:checked`)?.value;

function getUnitPrice(item) {
    const basePrice = Number(item.basePrice ?? item.price) || 0;
    const sizeCharge = { Regular: 0, Large: 2 }[item.size || "Regular"] ?? 0;
    const milkCharge = { Dairy: 0, Soy: 2, Almond: 3, OATSIDE: 3 }[item.milk || "Dairy"] ?? 0;
    const extraShot = item.extra_espresso ? 2 : 0;
    return Math.round((basePrice + sizeCharge + milkCharge + extraShot) * 100) / 100;
}

function getCustomization(item) {
    return `Size: ${item.size || "Regular"} | Bean: ${item.bean || "Lydia"} | ${item.extra_espresso ? "Extra espresso" : "Regular espresso"} | Milk: ${item.milk || "Dairy"} | Ice: ${item.ice || "Normal"}`;
}

function renderSummary() {
    summaryItems.innerHTML = "";

    let subtotal = 0;

    cart.forEach(item => {
        const unitPrice = getUnitPrice(item);
        const quantity = Number(item.quantity) || 1;
        const lineTotal = unitPrice * quantity;

        subtotal += lineTotal;

        const row = document.createElement("div");
        row.className = "sum-item";

        const img = document.createElement("img");
        img.src = "../" + String(item.image || "").replace(/^\.\.\//, "");
        img.alt = item.name;

        const details = document.createElement("div");
        details.className = "sum-item-details";

        const label = document.createElement("strong");
        label.className = "sum-item-name";
        label.textContent = `${quantity} × ${item.name}`;

        const customization = document.createElement("small");
        customization.className = "sum-customization";
        customization.textContent = getCustomization(item);

        const unit = document.createElement("small");
        unit.className = "sum-unit-price";
        unit.textContent = `${rm(unitPrice)} each`;

        const price = document.createElement("strong");
        price.className = "sum-line-total";
        price.textContent = rm(lineTotal);

        details.append(label, customization, unit);
        row.append(img, details, price);

        summaryItems.appendChild(row);
    });

    const delivery =
        selected("method") === "delivery" ? Number(cfg.deliveryFee ?? 0) : 0;

    const tax = Math.round(subtotal * Number(cfg.taxRate ?? 0) * 100) / 100;

    document.getElementById("sSubtotal").textContent = rm(subtotal);
    document.getElementById("sDelivery").textContent = rm(delivery);
    document.getElementById("sTax").textContent = rm(tax);
    document.getElementById("sTotal").textContent =
        rm(subtotal + delivery + tax);
}

function updateVisibility() {
    const isDelivery = selected("method") === "delivery";

    addressCard.hidden = !isDelivery;

    const cashRadio = form.querySelector('input[value="cash"]');
    cashRadio.disabled = isDelivery;

    document.getElementById("cashChoice")
        .classList.toggle("disabled", isDelivery);

    if (isDelivery && cashRadio.checked) {
        form.querySelector(
            'input[name="payment"][value="card"]'
        ).checked = true;
    }

    const payment = selected("payment");

    document.getElementById("cardFields").hidden = payment !== "card";
    document.getElementById("fpxFields").hidden = payment !== "fpx";
    document.getElementById("walletFields").hidden = payment !== "ewallet";

    renderSummary();
}

// Card number formatting
document.getElementById("card_number").addEventListener("input", e => {
    e.target.value = e.target.value
        .replace(/\D/g, "")
        .slice(0, 16)
        .replace(/(.{4})/g, "$1 ")
        .trim();
});

// Expiry formatting
document.getElementById("card_expiry").addEventListener("input", e => {
    let value = e.target.value.replace(/\D/g, "").slice(0, 4);

    if (value.length > 2) {
        value = value.slice(0, 2) + "/" + value.slice(2);
    }

    e.target.value = value;
});

// Postcode formatting
document.getElementById("postcode").addEventListener("input", e => {
    e.target.value = e.target.value.replace(/\D/g, "").slice(0, 5);
});

form.addEventListener("change", updateVisibility);

form.addEventListener("submit", event => {
    if (!cart.length) {
        event.preventDefault();
        alert("Your cart is empty.");
        return;
    }

    // Only send product IDs, quantities and customization choices.
    // PHP calculates the actual prices using database values.
    cartField.value = JSON.stringify(
        cart.map(item => ({
            id: Number(item.id),
            base_price: Number(item.basePrice),
            quantity: Number(item.quantity),
            size: item.size || "Regular",
            bean: item.bean || "Lydia",
            milk: item.milk || "Dairy",
            ice: item.ice || "Normal",
            extra_espresso: Boolean(item.extra_espresso)
        }))
    );

    const button = document.getElementById("placeOrder");
    button.disabled = true;
    button.textContent = "Placing order...";
});

updateVisibility();