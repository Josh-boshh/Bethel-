<?php include_once '../config/db_connect.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!-- Shop Hero Section -->
    <section class="shop-hero">
        <div class="container">
            <h1>Our <span class="highlight">Collection</span></h1>
            <p>Discover the perfect pieces to elevate your bedroom sanctuary</p>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section">
        <div class="container">
            <div class="products-grid">
                <?php
                // Fetch products from database
                $products_sql = "SELECT * FROM products WHERE stock_level > 0 ORDER BY created_at DESC";
                $products_result = mysqli_query($conn, $products_sql);
                
                // Function to format currency
                function formatNaira($amount) {
                    return '₦' . number_format($amount, 2);
                }
                
                // Function to get product tag based on price
                function getProductTag($price) {
                    if ($price >= 50000) return 'LUXURY';
                    if ($price >= 30000) return 'PREMIUM';
                    if ($price >= 20000) return 'BESTSELLER';
                    return 'NEW';
                }
                
                if (mysqli_num_rows($products_result) > 0):
                    while ($product = mysqli_fetch_assoc($products_result)):
                ?>
                    <div class="product-card">
                        <div class="product-image <?php echo strtolower($product['product_category']); ?>-product">
                            <div class="product-tag"><?php echo getProductTag($product['price']); ?></div>
                            <?php if (!empty($product['image_path'])): ?>
                                <img src="../<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="product-img-cover">
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars($product['description'] ?? 'Premium quality bedding crafted for comfort'); ?></p>
                            <div class="product-price"><?php echo formatNaira($product['price']); ?></div>
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <button type="submit" class="add-to-cart">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                <?php 
                    endwhile;
                else:
                ?>
                    <div class="products-empty">
                        <h3>No products available at the moment</h3>
                        <p>Please check back later for new arrivals!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/shop.js" defer></script>
</body>
</html>