<?php
include_once '../config/db_connect.php';

// Get the current page name to set active state
$current_page = basename($_SERVER['PHP_SELF']);

// Get session ID for cart tracking
$session_id = session_id();

// Calculate cart count from database
$cart_count = 0;
$customer_id = isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : null;
$cart_count_sql = "SELECT SUM(quantity) as total_items FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?");
$cart_count_stmt = mysqli_prepare($conn, $cart_count_sql);
if ($customer_id) {
    mysqli_stmt_bind_param($cart_count_stmt, "i", $customer_id);
} else {
    mysqli_stmt_bind_param($cart_count_stmt, "s", $session_id);
}
mysqli_stmt_execute($cart_count_stmt);
$cart_count_result = mysqli_stmt_get_result($cart_count_stmt);
$cart_count_row = mysqli_fetch_assoc($cart_count_result);
$cart_count = $cart_count_row['total_items'] ?? 0;

// Check if user is logged in
$is_logged_in = isset($_SESSION['customer_id']);
$customer_name = $is_logged_in ? $_SESSION['customer_name'] : '';

// Notifications: ensure table and compute unread count for customers
$unread_notifications = 0;
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('customer','staff','guest') NOT NULL,
    user_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    INDEX(user_type), INDEX(user_id), INDEX(read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
if ($is_logged_in) {
        $sqlUnread = "SELECT COUNT(*) AS c FROM notifications WHERE user_type='customer' AND user_id = ? AND read_at IS NULL";
        $stmtUnread = mysqli_prepare($conn, $sqlUnread);
        mysqli_stmt_bind_param($stmtUnread, 'i', $customer_id);
        mysqli_stmt_execute($stmtUnread);
        $resUnread = mysqli_stmt_get_result($stmtUnread);
        if ($resUnread) { $rowUnread = mysqli_fetch_assoc($resUnread); $unread_notifications = (int)($rowUnread['c'] ?? 0); }
}
?>

<!-- Scroll Progress Indicator -->
<div class="scroll-progress" id="scrollProgress"></div>

<!-- Header -->
<header class="header">
    <nav class="nav">
        <div class="logo">
            <a href="index.php" class="logo-link">Bethel</a>
        </div>
        <button class="mobile-toggle" id="mobileNavToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobileNav">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <ul class="nav-links">
            <li class="center-links">
                <a href="index.php" <?php echo ($current_page == 'index.php') ? 'class="active"' : ''; ?>>Home</a>
                <a href="about.php" <?php echo ($current_page == 'about.php') ? 'class="active"' : ''; ?>>About</a>
                <a href="shop.php" <?php echo ($current_page == 'shop.php') ? 'class="active"' : ''; ?>>Shop</a>
                <a href="contact.php" <?php echo ($current_page == 'contact.php') ? 'class="active"' : ''; ?>>Contact</a>
            </li>
            <div class="nav-actions">
            <?php if ($is_logged_in): ?>
                <a href="notifications.php" class="orders-btn <?php echo ($current_page == 'notifications.php') ? 'active' : ''; ?>" title="Notifications">
                    🔔<?php echo $unread_notifications > 0 ? ' ('.$unread_notifications.')' : ''; ?>
                </a>
                <a href="orders.php" class="orders-btn <?php echo ($current_page == 'orders.php') ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14,2 14,8 20,8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10,9 9,9 8,9"></polyline></svg>
                    Orders
                </a>
                <a href="cart.php" class="cart-btn <?php echo ($current_page == 'cart.php') ? 'active' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                    Cart<?php echo $cart_count > 0 ? " ($cart_count)" : ''; ?>
                </a>
                <a href="logout.php" class="logout-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 17l5-5-5-5M21 12H9M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/></svg>
                    <?php echo htmlspecialchars(explode(' ', $customer_name)[0]); ?>
                </a>
            <?php else: ?>
                <a href="login.php" class="login-btn">Login</a>
            <?php endif; ?>
        </div>
        </ul>
        
    </nav>
    <!-- Mobile Navigation -->
    <div class="mobile-overlay" id="mobileNavOverlay"></div>
        <aside class="mobile-nav" id="mobileNav" aria-hidden="true">
        <div class="mobile-nav-header">
            <div class="mobile-logo">Bethel</div>
            <button class="mobile-close" id="mobileNavClose" aria-label="Close menu">&times;</button>
        </div>
        <ul class="mobile-links">
            <li><a href="index.php" <?php echo ($current_page == 'index.php') ? 'class="active"' : ''; ?>>Home</a></li>
            <li><a href="about.php" <?php echo ($current_page == 'about.php') ? 'class="active"' : ''; ?>>About</a></li>
            <li><a href="shop.php" <?php echo ($current_page == 'shop.php') ? 'class="active"' : ''; ?>>Shop</a></li>
            <li><a href="contact.php" <?php echo ($current_page == 'contact.php') ? 'class="active"' : ''; ?>>Contact</a></li>
        </ul>
        <div class="mobile-actions">
            <?php if ($is_logged_in): ?>
                <a href="orders.php" class="orders-btn <?php echo ($current_page == 'orders.php') ? 'active' : ''; ?>">Orders</a>
                <a href="cart.php" class="cart-btn <?php echo ($current_page == 'cart.php') ? 'active' : ''; ?>">Cart<?php echo $cart_count > 0 ? " ($cart_count)" : ''; ?></a>
                <a href="logout.php" class="logout-btn"><?php echo htmlspecialchars(explode(' ', $customer_name)[0]); ?></a>
            <?php else: ?>
                <a href="login.php" class="login-btn">Login</a>
                <a href="register.php" class="register-btn">Register</a>
            <?php endif; ?>
        </div>
    </aside>
    
</header>
<script src="../assets/js/site.js" defer></script>
