const cartItemsContainer = document.getElementById("cartItems");
const emptyCart = document.getElementById("emptyCart");
const itemCount = document.getElementById("itemCount");
const subtotalDisplay = document.getElementById("subtotal");
const grandTotalDisplay = document.getElementById("grandTotal");
const checkoutButton = document.getElementById("checkoutButton");

let cart = JSON.parse(localStorage.getItem("zusCart")) || [];

function saveCart() {
    localStorage.setItem("zusCart", JSON.stringify(cart));
}

function formatPrice(price) {
    return "RM " + price.toFixed(2);
}

function renderCart() {
    cartItemsContainer.innerHTML = "";

    if (cart.length === 0) {
        emptyCart.hidden = false;
        checkoutButton.disabled = true;
    } else {
        emptyCart.hidden = true;
        checkoutButton.disabled = false;
    }

    let subtotal = 0;
    let totalItems = 0;

    cart.forEach((item, index) => {
        const itemTotal = item.price * item.quantity;

        subtotal += itemTotal;
        totalItems += item.quantity;

        const cartItem = document.createElement("article");
        cartItem.className = "cart-item";

        const image = document.createElement("img");
        image.src = item.image;
        image.alt = item.name;

        const info = document.createElement("div");
        info.className = "cart-item-info";

        const name = document.createElement("h3");
        name.textContent = item.name;

        const unitPrice = document.createElement("p");
        unitPrice.textContent = formatPrice(item.price) + " each";

        const itemPrice = document.createElement("div");
        itemPrice.className = "cart-item-price";
        itemPrice.textContent = formatPrice(itemTotal);

        const controls = document.createElement("div");
        controls.className = "quantity-controls";

        const decreaseButton = document.createElement("button");
        decreaseButton.textContent = "-";
        decreaseButton.setAttribute("aria-label", "Decrease quantity");
        decreaseButton.addEventListener("click", () => {
            changeQuantity(index, -1);
        });

        const quantity = document.createElement("span");
        quantity.textContent = item.quantity;

        const increaseButton = document.createElement("button");
        increaseButton.textContent = "+";
        increaseButton.setAttribute("aria-label", "Increase quantity");
        increaseButton.addEventListener("click", () => {
            changeQuantity(index, 1);
        });

        const removeButton = document.createElement("button");
        removeButton.className = "remove-button";
        removeButton.textContent = "Remove";
        removeButton.addEventListener("click", () => {
            removeItem(index);
        });

        controls.append(decreaseButton, quantity, increaseButton);
        info.append(name, unitPrice, itemPrice, controls, removeButton);
        cartItem.append(image, info);

        cartItemsContainer.appendChild(cartItem);
    });

    itemCount.textContent =
        totalItems + (totalItems === 1 ? " item" : " items");

    subtotalDisplay.textContent = formatPrice(subtotal);
    grandTotalDisplay.textContent = formatPrice(subtotal);
}

function changeQuantity(index, amount) {
    cart[index].quantity += amount;

    if (cart[index].quantity <= 0) {
        cart.splice(index, 1);
    }

    saveCart();
    renderCart();
}

function removeItem(index) {
    cart.splice(index, 1);

    saveCart();
    renderCart();
}

// Temporary checkout handoff.
// Your teammate will implement the actual checkout page.
checkoutButton.addEventListener("click", () => {
    if (cart.length === 0) return;

    window.location.href = "../checkout/checkout.php";
});

renderCart();
