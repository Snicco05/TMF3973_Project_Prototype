
<?php
session_start();

// Temporary sample product data.
// We will replace this with MySQL data later.
$products = [
    [
        "id" => 1,
        "name" => "Iced Spanish Latte",
        "category" => "Coffee",
        "description" => "Rich espresso blended with smooth, creamy milk.",
        "price" => 12.90,
        "image" => "../dashboard/assets/spanish_latte.png"
    ],
    [
        "id" => 2,
        "name" => "Iced Americano",
        "category" => "Coffee",
        "description" => "Bold espresso with refreshing chilled water.",
        "price" => 8.90,
        "image" => "../dashboard/assets/americano.png"
    ],
    [
        "id" => 3,
        "name" => "Iced Matcha Latte",
        "category" => "Matcha",
        "description" => "Smooth Japanese-inspired matcha with creamy milk.",
        "price" => 13.90,
        "image" => "../dashboard/assets/matcha_latte.png"
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse Menu | ZUS Coffee</title>

    <link rel="stylesheet" href="browse.css">
</head>

<body>

<div class="menu-container">

    <header class="menu-header">
        <div>
            <p class="eyebrow">ZUS COFFEE / MEMBER MENU</p>
            <h1>Find your favourite brew.</h1>
            <p>Explore our selection of coffee and refreshing drinks.</p>
        </div>

        <a href="../dashboard/member_dashboard.php"
           class="back-button">
            ← Dashboard
        </a>

        <a href="../cart/cart.php" 
           class="back-button">
           My Cart 🛒
        </a>
    </header>

    <!-- Search -->
    <div class="menu-controls">

        <input
            type="search"
            id="searchInput"
            placeholder="Search coffee or drinks..."
            aria-label="Search products"
        >

        <!-- Category Filters -->
        <div class="category-filters">
            <button class="category-btn active" data-category="All">
                All
            </button>

            <button class="category-btn" data-category="Coffee">
                Coffee
            </button>

            <button class="category-btn" data-category="Matcha">
                Matcha
            </button>
        </div>

    </div>

    <!-- Product Catalogue -->
    <section class="product-section">

        <div class="section-title">
            <h2>Our Menu</h2>
            <span><?= count($products) ?> products</span>
        </div>

        <div class="product-grid" id="productGrid">

            <?php foreach ($products as $product): ?>

                <article
                    class="product-card"
                    data-category="<?= htmlspecialchars($product['category']) ?>"
                    data-name="<?= htmlspecialchars(strtolower($product['name'])) ?>"
                >

                    <img
                        src="<?= htmlspecialchars($product['image']) ?>"
                        alt="<?= htmlspecialchars($product['name']) ?>"
                    >

                    <div class="product-info">

                        <span class="product-category">
                            <?= htmlspecialchars($product['category']) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($product['name']) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($product['description']) ?>
                        </p>

                        <div class="product-bottom">

                            <strong>
                                RM <?= number_format($product['price'], 2) ?>
                            </strong>

                            <button
                                class="view-button add-to-cart"
                                type="button"
                                data-id="<?= $product['id'] ?>"
                                data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= $product['price'] ?>"
                                data-image="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                                + Add to Cart
                            </button>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <p id="noResults" class="no-results" hidden>
            No products found. Try another search.
        </p>

    </section>

</div>

<script src="browse.js"></script>

</body>
</html>
