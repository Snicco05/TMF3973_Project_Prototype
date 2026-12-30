function syncCartBadges() {
    const cart = JSON.parse(localStorage.getItem("zusCart")) || [];
    const total = cart.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
    const navBadge = document.getElementById("navCartCount");
    const headerBadge = document.getElementById("headerCartCount");
    if (navBadge) navBadge.textContent = total;
    if (headerBadge) headerBadge.textContent = total;
}
syncCartBadges();

// 1. Browse menu search, filter, and add to cart
const productGrid = document.getElementById("productGrid");
if (productGrid) {
    const searchInput = document.getElementById("searchInput");
    const categoryButtons = document.querySelectorAll(".category-btn");
    const productCards = document.querySelectorAll(".product-card");
    const noResults = document.getElementById("noResults");
    let selectedCategory = "All";

    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        productCards.forEach(card => {
            const productName = card.dataset.name;
            const productCategory = card.dataset.category;
            const matchesSearch = productName.includes(searchTerm);
            const matchesCategory = selectedCategory === "All" || productCategory === selectedCategory;

            if (matchesSearch && matchesCategory) {
                card.style.display = "";
                visibleCount++;
            } else {
                card.style.display = "none";
            }
        });

        noResults.hidden = visibleCount !== 0;
    }

    searchInput.addEventListener("input", filterProducts);

    categoryButtons.forEach(button => {
        button.addEventListener("click", () => {
            categoryButtons.forEach(btn => btn.classList.remove("active"));
            button.classList.add("active");
            selectedCategory = button.dataset.category;
            filterProducts();
        });
    });

    document.addEventListener("click", function (event) {
        const button = event.target.closest(".add-to-cart");
        if (!button) return;

        const product = {
            id: Number(button.dataset.id),
            name: button.dataset.name,
            price: Number(button.dataset.price),
            image: button.dataset.image,
            quantity: 1
        };

        let cart = JSON.parse(localStorage.getItem("zusCart")) || [];
        const existingProduct = cart.find(item => item.id === product.id);
        if (existingProduct) {
            existingProduct.quantity += 1;
        } else {
            cart.push(product);
        }

        localStorage.setItem("zusCart", JSON.stringify(cart));
        syncCartBadges();
        alert(product.name + " added to your cart!");
    });
}

// 2. Shopping cart display and checkout routing
const cartItemsContainer = document.getElementById("cartItems");
if (cartItemsContainer) {
    const emptyCart = document.getElementById("emptyCart");
    const itemCount = document.getElementById("itemCount");
    const subtotalDisplay = document.getElementById("subtotal");
    const grandTotalDisplay = document.getElementById("grandTotal");
    const checkoutButton = document.getElementById("checkoutButton");

    let cart = JSON.parse(localStorage.getItem("zusCart")) || [];

    function saveCart() {
        localStorage.setItem("zusCart", JSON.stringify(cart));
        syncCartBadges();
    }

    function formatPrice(price) {
        return "RM " + Number(price).toFixed(2);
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
            decreaseButton.type = "button";
            decreaseButton.textContent = "-";
            decreaseButton.addEventListener("click", () => changeQuantity(index, -1));

            const quantity = document.createElement("span");
            quantity.textContent = item.quantity;

            const increaseButton = document.createElement("button");
            increaseButton.type = "button";
            increaseButton.textContent = "+";
            increaseButton.addEventListener("click", () => changeQuantity(index, 1));

            const removeButton = document.createElement("button");
            removeButton.type = "button";
            removeButton.className = "remove-button";
            removeButton.textContent = "Remove";
            removeButton.addEventListener("click", () => removeItem(index));

            controls.append(decreaseButton, quantity, increaseButton);
            info.append(name, unitPrice, itemPrice, controls, removeButton);
            cartItem.append(image, info);
            cartItemsContainer.appendChild(cartItem);
        });

        itemCount.textContent = totalItems + (totalItems === 1 ? " item" : " items");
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

    // Sync cart prices with the latest MySQL catalog prices (from Admin updates)
    async function syncLivePrices() {
        if (cart.length === 0) return;
        try {
            const res = await fetch("../backend/get_prices.php");
            const data = await res.json();
            if (!data.ok || !data.prices) return;

            let changed = false;
            cart.forEach(item => {
                const livePrice = data.prices[item.id];
                if (livePrice !== undefined && Number(item.price) !== Number(livePrice)) {
                    item.price = Number(livePrice);
                    changed = true;
                }
            });

            if (changed) {
                saveCart();
                renderCart();
            }
        } catch (err) {
            console.warn("Could not sync live prices:", err);
        }
    }

    checkoutButton.addEventListener("click", () => {
        if (cart.length === 0) return;
        if (window.IS_LOGGED_IN) {
            window.location.href = "checkout/checkout.php";
        } else {
            window.location.href = "../public_user/register/register.php";
        }
    });

    renderCart();
    syncLivePrices();
}