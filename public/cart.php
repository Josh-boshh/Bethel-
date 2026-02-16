<?php
include_once '../config/db_connect.php';

// Require customer login to view cart
if (!isset($_SESSION['customer_id'])) {
    // set a flash error message and redirect to login
    $_SESSION['error_message'] = 'Please login to view your cart.';
    header('Location: login.php');
    exit();
}

// Get session ID for cart tracking
$session_id = session_id();
$customer_id = isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : null;

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $product_id = (int)$_POST['product_id'];
                $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

                // Fetch current stock and name for this product (for precise messages)
                $stock_sql = "SELECT product_name, stock_level FROM products WHERE product_id = ?";
                $stock_stmt = mysqli_prepare($conn, $stock_sql);
                mysqli_stmt_bind_param($stock_stmt, "i", $product_id);
                mysqli_stmt_execute($stock_stmt);
                $stock_res = mysqli_stmt_get_result($stock_stmt);
                $stock_row = mysqli_fetch_assoc($stock_res);
                $product_name = $stock_row['product_name'] ?? 'This item';
                $stock_level = (int)($stock_row['stock_level'] ?? 0);

                if ($stock_level <= 0) {
                    $_SESSION['cart_error'] = $product_name . ' is out of stock and cannot be added.';
                    header('Location: cart.php');
                    exit();
                }

                // Check if item already exists in cart
                $check_sql = "SELECT cart_id, quantity FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?") . " AND product_id = ?";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                if ($customer_id) {
                    mysqli_stmt_bind_param($check_stmt, "ii", $customer_id, $product_id);
                } else {
                    mysqli_stmt_bind_param($check_stmt, "si", $session_id, $product_id);
                }
                mysqli_stmt_execute($check_stmt);
                $result = mysqli_stmt_get_result($check_stmt);

                if ($row = mysqli_fetch_assoc($result)) {
                    // Update existing item, respecting stock limit
                    $new_quantity = $row['quantity'] + $quantity;
                    if ($new_quantity > $stock_level) { $new_quantity = $stock_level; }
                    $update_sql = "UPDATE cart SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE cart_id = ?";
                    $update_stmt = mysqli_prepare($conn, $update_sql);
                    mysqli_stmt_bind_param($update_stmt, "ii", $new_quantity, $row['cart_id']);
                    mysqli_stmt_execute($update_stmt);
                    $_SESSION['cart_notice'] = ($new_quantity == $stock_level)
                        ? ($product_name . ': quantity set to available stock (' . $stock_level . ').')
                        : ($product_name . ' updated in your cart.');
                } else {
                    // Add new item, capped by stock
                    $add_qty = $quantity > $stock_level ? $stock_level : $quantity;
                    $insert_sql = "INSERT INTO cart (session_id, customer_id, product_id, quantity) VALUES (?, ?, ?, ?)";
                    $insert_stmt = mysqli_prepare($conn, $insert_sql);
                    mysqli_stmt_bind_param($insert_stmt, "siii", $session_id, $customer_id, $product_id, $add_qty);
                    mysqli_stmt_execute($insert_stmt);
                    $_SESSION['cart_notice'] = ($add_qty < $quantity)
                        ? ($product_name . ': only ' . $stock_level . ' in stock. Quantity adjusted.')
                        : ($product_name . ' added to cart.');
                }
                // Redirect to avoid resubmission
                header('Location: cart.php');
                exit();
                break;
                
            case 'update':
                $product_id = (int)$_POST['product_id'];
                $quantity = (int)$_POST['quantity'];

                // Fetch current stock and name for this product to enforce hard cap
                $stock_sql = "SELECT product_name, stock_level FROM products WHERE product_id = ?";
                $stock_stmt = mysqli_prepare($conn, $stock_sql);
                mysqli_stmt_bind_param($stock_stmt, "i", $product_id);
                mysqli_stmt_execute($stock_stmt);
                $stock_res = mysqli_stmt_get_result($stock_stmt);
                $stock_row = mysqli_fetch_assoc($stock_res);
                $product_name = $stock_row['product_name'] ?? 'This item';
                $stock_level = (int)($stock_row['stock_level'] ?? 0);

                if ($quantity <= 0) {
                    $delete_sql = "DELETE FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?") . " AND product_id = ?";
                    $delete_stmt = mysqli_prepare($conn, $delete_sql);
                    if ($customer_id) {
                        mysqli_stmt_bind_param($delete_stmt, "ii", $customer_id, $product_id);
                    } else {
                        mysqli_stmt_bind_param($delete_stmt, "si", $session_id, $product_id);
                    }
                    mysqli_stmt_execute($delete_stmt);
                } else {
                    // Cap quantity by stock
                    if ($stock_level <= 0) {
                        // Remove item if no stock at all
                        $delete_sql = "DELETE FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?") . " AND product_id = ?";
                        $delete_stmt = mysqli_prepare($conn, $delete_sql);
                        if ($customer_id) {
                            mysqli_stmt_bind_param($delete_stmt, "ii", $customer_id, $product_id);
                        } else {
                            mysqli_stmt_bind_param($delete_stmt, "si", $session_id, $product_id);
                        }
                        mysqli_stmt_execute($delete_stmt);
                        $_SESSION['cart_error'] = 'Item removed: now out of stock.';
                    } else {
                        if ($quantity > $stock_level) { $quantity = $stock_level; $_SESSION['cart_error'] = $product_name . ': cannot exceed available stock (' . $stock_level . '). Quantity adjusted.'; }
                        $update_sql = "UPDATE cart SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?") . " AND product_id = ?";
                        $update_stmt = mysqli_prepare($conn, $update_sql);
                        if ($customer_id) {
                            mysqli_stmt_bind_param($update_stmt, "iii", $quantity, $customer_id, $product_id);
                        } else {
                            mysqli_stmt_bind_param($update_stmt, "isi", $quantity, $session_id, $product_id);
                        }
                        mysqli_stmt_execute($update_stmt);
                    }
                }
                // Redirect to avoid resubmit on refresh
                header('Location: cart.php');
                exit();
                break;
                
            case 'remove':
                $product_id = (int)$_POST['product_id'];
                $delete_sql = "DELETE FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?") . " AND product_id = ?";
                $delete_stmt = mysqli_prepare($conn, $delete_sql);
                if ($customer_id) {
                    mysqli_stmt_bind_param($delete_stmt, "ii", $customer_id, $product_id);
                } else {
                    mysqli_stmt_bind_param($delete_stmt, "si", $session_id, $product_id);
                }
                mysqli_stmt_execute($delete_stmt);
                break;
                
            case 'clear':
                $clear_sql = "DELETE FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?");
                $clear_stmt = mysqli_prepare($conn, $clear_sql);
                if ($customer_id) {
                    mysqli_stmt_bind_param($clear_stmt, "i", $customer_id);
                } else {
                    mysqli_stmt_bind_param($clear_stmt, "s", $session_id);
                }
                mysqli_stmt_execute($clear_stmt);
                break;
        }
    }
}

// Get cart items with product details
$cart_sql = "SELECT c.cart_id, c.product_id, c.quantity, p.product_name, p.price, p.description, p.image_path, p.stock_level 
             FROM cart c 
             JOIN products p ON c.product_id = p.product_id 
             WHERE " . ($customer_id ? "c.customer_id = ?" : "c.session_id = ?") . "
             ORDER BY c.added_at DESC";
$cart_stmt = mysqli_prepare($conn, $cart_sql);
if ($customer_id) {
    mysqli_stmt_bind_param($cart_stmt, "i", $customer_id);
} else {
    mysqli_stmt_bind_param($cart_stmt, "s", $session_id);
}
mysqli_stmt_execute($cart_stmt);
$cart_result = mysqli_stmt_get_result($cart_stmt);

// Calculate totals
$cart_total = 0;
$cart_count = 0;
$cart_items = [];

while ($item = mysqli_fetch_assoc($cart_result)) {
    $cart_items[] = $item;
    $cart_total += $item['price'] * $item['quantity'];
    $cart_count += $item['quantity'];
}

// Currency formatting function
function formatNaira($amount) {
    return '₦' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="cart-content">
        <div class="container">
            <?php if (!empty($_SESSION['cart_error'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($_SESSION['cart_error']); unset($_SESSION['cart_error']); ?></div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['cart_notice'])): ?>
                <div class="success-message"><?php echo htmlspecialchars($_SESSION['cart_notice']); unset($_SESSION['cart_notice']); ?></div>
            <?php endif; ?>
            <div class="cart-header">
                <h1>Shopping Cart</h1>
                <p class="cart-count"><?php echo $cart_count; ?> items in your cart</p>
            </div>

            <?php if (empty($cart_items)): ?>
                <!-- Empty Cart -->
                <div class="empty-cart">
                    <span class="cart-icon">🛍️</span>
                    <h2>Your cart is empty</h2>
                    <a href="shop.php" class="continue-shopping">Continue Shopping</a>
                </div>
            <?php else: ?>
                <!-- Cart Items -->
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['product_name']); ?></h3>
                                <p><?php echo htmlspecialchars($item['description'] ?? 'Premium Quality Bedding'); ?></p>
                                <?php 
                                  $avail = (int)($item['stock_level'] ?? 0); 
                                  $qty = (int)$item['quantity'];
                                  if ($avail <= 0): ?>
                                    <div class="error-message">Out of stock: <?php echo htmlspecialchars($item['product_name']); ?> is no longer available. Please remove it to continue.</div>
                                <?php elseif ($qty > $avail): ?>
                                    <div class="error-message">Only <?php echo $avail; ?> left for <?php echo htmlspecialchars($item['product_name']); ?>. Please reduce the quantity.</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-price">
                                <?php echo formatNaira($item['price']); ?>
                            </div>
                            
                            <div class="quantity-controls">
                                <form method="POST" class="inline-flex gap-sm align-center">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                    <button type="submit" name="quantity" value="<?php echo max(0, $item['quantity'] - 1); ?>" class="qty-btn">-</button>
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo (int)$item['stock_level']; ?>" class="qty-input" onchange="this.form.submit()">
                                    <button type="submit" name="quantity" value="<?php echo min($item['stock_level'], $item['quantity'] + 1); ?>" class="qty-btn" <?php echo ($item['quantity'] >= $item['stock_level'] || (int)$item['stock_level'] <= 0) ? 'disabled' : ''; ?>>+</button>
                                </form>
                            </div>
                            
                            <div class="item-total">
                                <?php echo formatNaira($item['price'] * $item['quantity']); ?>
                            </div>
                            
                            <form method="POST">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <button type="submit" class="remove-btn">✕</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo formatNaira($cart_total); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Total:</span>
                        <span id="total-cost-display"><?php echo formatNaira($cart_total); ?></span>
                    </div>
                </div>

                <!-- Cart Actions -->
                <div class="cart-actions">
                    <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
                    <a href="shop.php" class="btn btn-secondary">Continue Shopping</a>
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to clear your cart?')">Clear Cart</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/cart.js" defer></script>
</body>
</html>