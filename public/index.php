<?php
session_start();
require_once "../config/db_connect.php";

// Get 3 products from database for homepage
$products_sql = "SELECT * FROM products WHERE stock_level > 0 ORDER BY created_at DESC LIMIT 3";
$products_result = mysqli_query($conn, $products_sql);

// Check if user is logged in
$is_logged_in = isset($_SESSION['customer_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bethel - Bedsheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
    

</head>
<body>
    <?php include 'navbar.php'; ?>

    <!-- Notification Messages -->
    <?php if (isset($_GET['registered'])): ?>
        <div id="notification" class="notification success">
            <span>✅ Welcome to Bethel! Your account has been created successfully.</span>
            <button onclick="closeNotification()" class="close-btn">×</button>
        </div>
    <?php elseif (isset($_GET['logout'])): ?>
        <div id="notification" class="notification info">
            <span>👋 You have been logged out successfully. Come back soon!</span>
            <button onclick="closeNotification()" class="close-btn">×</button>
        </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Sleep in <span class="luxury">Luxury</span></h1>
            <p>Experience unparalleled comfort with our premium bedsheets and duvets, crafted for those who deserve the finest.</p>
            <div class="hero-buttons">
                <a href="#collection" class="btn btn-primary">Shop Collection</a>
                <a href="#about" class="btn btn-secondary">Learn More</a>
            </div>
        </div>
        
        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <div class="scroll-mouse">
                <div class="scroll-dot"></div>
            </div>
        </div>
    </section>

    <!-- Why Choose Section -->
    <section class="why-choose" id="about">
        <div class="container">
            <h2 class="section-title">Why Choose <span class="highlight">Bethel</span></h2>
            <p class="section-subtitle">We believe everyone deserves to sleep in luxury. That's why we've perfected every detail.</p>
            
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">⭐</div>
                    <h3>Premium Quality</h3>
                    <p>Crafted from the finest materials for ultimate comfort and durability.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🛡️</div>
                    <h3>Hypoallergenic</h3>
                    <p>Safe for sensitive skin, naturally resistant to dust mites and allergens.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🌿</div>
                    <h3>Eco-Friendly</h3>
                    <p>Sustainably sourced materials with environmentally conscious production.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">✨</div>
                    <h3>Elegant Design</h3>
                    <p>Elegant aesthetics that transform your bedroom into a sanctuary.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Collection Section -->
    <section class="collection" id="collection">
        <div class="container">
            <h2 class="section-title">Our <span class="highlight">Collection</span></h2>
            <p class="section-subtitle">Discover the perfect pieces to elevate your bedroom sanctuary.</p>
            
            <div class="products">
                <?php if (mysqli_num_rows($products_result) > 0): ?>
                    <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                        <div class="product-card">
                            <div class="product-image bg-cover" style="background-image: url('../<?php echo htmlspecialchars($product['image_path']); ?>');">
                                <?php if (empty($product['image_path'])): ?>
                                    <div class="img-fallback">
                                        No Image
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($product['description'], 0, 80)) . (strlen($product['description']) > 80 ? '...' : ''); ?></p>
                                <div class="product-price">₦<?php echo number_format($product['price']); ?></div>
                                <?php if ($is_logged_in): ?>
                                    <button class="btn btn-primary add-to-cart-btn" data-product-id="<?php echo $product['product_id']; ?>">Add to Cart</button>
                                <?php else: ?>
                                    <button class="btn btn-primary login-required-btn">Add to Cart</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="product-card">
                        <div class="product-image img-fallback">
                            No Image
                        </div>
                        <div class="product-info">
                            <h3>No Products Available</h3>
                            <p>Check back soon for new arrivals!</p>
                            <div class="product-price">₦0</div>
                            <button class="btn btn-primary" disabled>Coming Soon</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- See More Link -->
            <div class="text-center mt-4">
                <a href="shop.php" class="btn btn-outline-primary">See More Products</a>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/index-page.js"></script>
</body>
</html>