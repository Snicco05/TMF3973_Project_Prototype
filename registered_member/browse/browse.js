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

        const matchesCategory =
            selectedCategory === "All" ||
            productCategory === selectedCategory;

        if (matchesSearch && matchesCategory) {
            card.style.display = "";
            visibleCount++;
        } else {
            card.style.display = "none";
        }
    });

    noResults.hidden = visibleCount !== 0;
}

// Search products
searchInput.addEventListener("input", filterProducts);

// Filter by category
categoryButtons.forEach(button => {
    button.addEventListener("click", () => {

        categoryButtons.forEach(btn =>
            btn.classList.remove("active")
        );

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

    alert(product.name + " added to your cart!");
});