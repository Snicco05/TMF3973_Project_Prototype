function readCart() {
    try { const value = JSON.parse(localStorage.getItem("zusCart")); return Array.isArray(value) ? value : []; }
    catch (_) { return []; }
}
function syncCartBadges() {
    const total = readCart().reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
    ["navCartCount", "headerCartCount"].forEach(id => { const el = document.getElementById(id); if (el) el.textContent = total; });
}
function money(value) { return "RM " + Number(value).toFixed(2); }
function customizationPrice(item) {
    const sizeCharge = { Regular: 0, Large: 2 }[item.size] ?? 0;
    return sizeCharge + (item.extra_espresso ? 2 : 0) + ({ Dairy: 0, Soy: 2, Almond: 3, OATSIDE: 3 }[item.milk] ?? 0);
}
function unitPrice(item) { return Number(item.basePrice ?? item.price) + customizationPrice(item); }
function customizationKey(item) { return [item.id, item.size || "Regular", item.bean, !!item.extra_espresso, item.milk, item.ice].join("|"); }
syncCartBadges();

// Browse menu: open a customization dialog before adding a drink.
const productGrid = document.getElementById("productGrid");
if (productGrid) {
    const searchInput = document.getElementById("searchInput");
    const categoryButtons = document.querySelectorAll(".category-btn");
    const productCards = document.querySelectorAll(".product-card");
    const noResults = document.getElementById("noResults");
    const modal = document.getElementById("customizeModal");
    const form = document.getElementById("customizeForm");
    let selectedProduct = null;
    let selectedCategory = "All";

    function filterProducts() {
        const term = searchInput.value.toLowerCase().trim(); let count = 0;
        productCards.forEach(card => {
            const show = card.dataset.name.includes(term) && (selectedCategory === "All" || card.dataset.category === selectedCategory);
            card.style.display = show ? "" : "none"; if (show) count++;
        });
        noResults.hidden = count !== 0;
    }
    searchInput.addEventListener("input", filterProducts);
    categoryButtons.forEach(button => button.addEventListener("click", () => {
        categoryButtons.forEach(btn => btn.classList.remove("active")); button.classList.add("active"); selectedCategory = button.dataset.category; filterProducts();
    }));

    function updatePrice() {
        if (!selectedProduct) return;
        const size = form.querySelector('input[name="size"]:checked').value;
        const sizeCharge = ({ Regular: 0, Large: 2 })[size];
        const milk = form.querySelector('input[name="milk"]:checked').value;
        const milkCharge = ({ Dairy: 0, Soy: 2, Almond: 3, OATSIDE: 3 })[milk];
        const extra = document.getElementById("extraEspresso").checked ? 2 : 0;
        document.getElementById("customizePrice").textContent = money(selectedProduct.price + sizeCharge + milkCharge + extra);
    }
    document.addEventListener("click", event => {
        const button = event.target.closest(".add-to-cart"); if (!button) return;
        selectedProduct = { id: Number(button.dataset.id), name: button.dataset.name, price: Number(button.dataset.price), image: button.dataset.image };
        document.getElementById("customizeProductName").textContent = selectedProduct.name + " · " + money(selectedProduct.price);
        form.reset(); updatePrice(); modal.hidden = false; document.body.classList.add("modal-open");
    });
    form.addEventListener("change", updatePrice);
    document.getElementById("closeCustomize").addEventListener("click", () => { modal.hidden = true; document.body.classList.remove("modal-open"); });
    modal.addEventListener("click", event => { if (event.target === modal) { modal.hidden = true; document.body.classList.remove("modal-open"); } });
    form.addEventListener("submit", event => {
        event.preventDefault(); if (!selectedProduct) return;
        const item = {
            ...selectedProduct,
            basePrice: selectedProduct.price,
            size: form.querySelector('input[name="size"]:checked').value,
            bean: form.querySelector('input[name="bean"]:checked').value,
            extra_espresso: document.getElementById("extraEspresso").checked,
            milk: form.querySelector('input[name="milk"]:checked').value,
            ice: form.querySelector('input[name="ice"]:checked').value,
            quantity: 1
        };
        const cart = readCart(); const key = customizationKey(item); const existing = cart.find(row => customizationKey(row) === key);
        if (existing) existing.quantity += 1; else cart.push(item);
        localStorage.setItem("zusCart", JSON.stringify(cart)); syncCartBadges();
        modal.hidden = true; document.body.classList.remove("modal-open"); alert(item.name + " added to your cart!");
    });
}

// Cart display and checkout routing.
const cartItemsContainer = document.getElementById("cartItems");
if (cartItemsContainer) {
    const emptyCart = document.getElementById("emptyCart"), itemCount = document.getElementById("itemCount");
    const subtotalDisplay = document.getElementById("subtotal"), grandTotalDisplay = document.getElementById("grandTotal");
    const checkoutButton = document.getElementById("checkoutButton"); let cart = readCart();
    function saveCart() { localStorage.setItem("zusCart", JSON.stringify(cart)); syncCartBadges(); }
    function changeQuantity(index, delta) {
        if (!cart[index]) return;
        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) cart.splice(index, 1);
        saveCart();
        renderCart();
    }
    function renderCart() {
        cartItemsContainer.innerHTML = ""; emptyCart.hidden = cart.length !== 0; checkoutButton.disabled = cart.length === 0;
        let subtotal = 0, totalItems = 0;
        cart.forEach((item, index) => {
            const price = unitPrice(item), lineTotal = price * item.quantity; subtotal += lineTotal; totalItems += item.quantity;
            const article = document.createElement("article"); article.className = "cart-item";
            const image = document.createElement("img"); image.src = item.image; image.alt = item.name;
            const info = document.createElement("div"); info.className = "cart-item-info";
            const name = document.createElement("h3"); name.textContent = item.name;
            const options = document.createElement("p"); options.className = "cart-customizations";
            options.textContent = `Size: ${item.size || "Regular"} · Bean: ${item.bean || "Lydia"} · Espresso: ${item.extra_espresso ? "Extra shot" : "Regular"} · Milk: ${item.milk || "Dairy"} · Ice: ${item.ice || "Normal"}`;
            const unit = document.createElement("p"); unit.textContent = money(price) + " each";
            const total = document.createElement("div"); total.className = "cart-item-price"; total.textContent = money(lineTotal);
            const controls = document.createElement("div"); controls.className = "quantity-controls";
            const minus = document.createElement("button"); minus.type = "button"; minus.textContent = "−"; minus.addEventListener("click", () => changeQuantity(index, -1));
            const qty = document.createElement("span"); qty.textContent = item.quantity;
            const plus = document.createElement("button"); plus.type = "button"; plus.textContent = "+"; plus.addEventListener("click", () => changeQuantity(index, 1));
            const remove = document.createElement("button"); remove.type = "button"; remove.className = "remove-button"; remove.textContent = "Remove"; remove.addEventListener("click", () => { cart.splice(index, 1); saveCart(); renderCart(); });
            controls.append(minus, qty, plus); info.append(name, options, unit, total, controls, remove); article.append(image, info); cartItemsContainer.append(article);
        });
        itemCount.textContent = totalItems + (totalItems === 1 ? " item" : " items"); subtotalDisplay.textContent = money(subtotal); grandTotalDisplay.textContent = money(subtotal);
    }

    // Sync cart prices with the latest MySQL catalog prices (from Admin updates)
    async function syncLivePrices() {
        if (cart.length === 0) return;
        try {
            const res = await fetch("../backend/get_prices.php", { cache: "no-store" });
            const data = await res.json();
            if (!data.ok || !data.prices) return;

            let changed = false;
            cart.forEach(item => {
                const livePrice = data.prices[item.id];
                if (livePrice !== undefined) {
                    const nextPrice = Number(livePrice);
                    if (Number(item.basePrice) !== nextPrice || Number(item.price) !== nextPrice) {
                        item.basePrice = nextPrice;
                        item.price = nextPrice;
                        changed = true;
                    }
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