// Add products to cart
const addToCartButtons = document.querySelectorAll(".add-to-cart");

addToCartButtons.forEach(button => {
    button.addEventListener("click", () => {

        const product = {
            id: Number(button.dataset.id),
            name: button.dataset.name,
            price: Number(button.dataset.price),
            image: button.dataset.image,
            quantity: 1
        };

        // Retrieve existing cart
        let cart = JSON.parse(localStorage.getItem("zusCart")) || [];

        // Check whether product already exists
        const existingProduct = cart.find(
            item => item.id === product.id
        );

        if (existingProduct) {
            existingProduct.quantity++;
        } else {
            cart.push(product);
        }

        // Save updated cart
        localStorage.setItem("zusCart", JSON.stringify(cart));

        alert(product.name + " added to your cart!");
    });
});
