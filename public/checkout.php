<?php
include_once '../config/db_connect.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple checkout logger (writes to uploads/checkout_errors.log)
function checkout_log($message) {
    $base = realpath(__DIR__ . '/..');
    if ($base === false) { return; }
    $logDir = $base . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($logDir)) { @mkdir($logDir, 0775, true); }
    $logFile = $logDir . DIRECTORY_SEPARATOR . 'checkout_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $line = "[$timestamp] " . $message . "\n";
    @file_put_contents($logFile, $line, FILE_APPEND);
}

// Helper to read last N lines of a text file efficiently
function tail_file($file, $lines = 50) {
    if (!file_exists($file)) return '';
    $f = @fopen($file, 'rb');
    if (!$f) return '';
    $buffer = '';
    $chunkSize = 4096;
    $pos = -1;
    $lineCount = 0;
    fseek($f, 0, SEEK_END);
    $filesize = ftell($f);
    while ($lineCount <= $lines && -$pos < $filesize) {
        $pos -= $chunkSize;
        if (-$pos > $filesize) { $pos = -$filesize; }
        fseek($f, $pos, SEEK_END);
        $chunk = fread($f, min($chunkSize, $filesize));
        $buffer = $chunk . $buffer;
        $lineCount = substr_count($buffer, "\n");
    }
    fclose($f);
    $parts = explode("\n", $buffer);
    return implode("\n", array_slice($parts, -$lines));
}

// Require customer login to view checkout
if (!isset($_SESSION['customer_id'])) {
    // Set a flash error message and redirect to login
    $_SESSION['error_message'] = 'Please login to proceed to checkout.';
    header('Location: login.php');
    exit();
}

// Log any POST arrival to help diagnose issues where submit button name isn't included
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keys = implode(',', array_keys($_POST ?: []));
    checkout_log('POST received. keys=[' . $keys . '] files_present=' . (isset($_FILES['payment_receipt']) ? 'yes' : 'no'));
}

// Get session ID for cart tracking
$session_id = session_id();
$customer_id = $_SESSION['customer_id'];

// Fetch cart items and totals BEFORE processing the form so they're available server-side
$cart_sql = "SELECT c.cart_id, c.product_id, c.quantity, p.product_name, p.price, p.description, p.image_path 
             FROM cart c 
             JOIN products p ON c.product_id = p.product_id 
             WHERE " . ($customer_id ? "c.customer_id = ?" : "c.session_id = ?");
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

// If cart is empty, redirect to cart
if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Handle checkout form submission
// Some browsers/flows (e.g. pressing Enter) may not submit the button name—accept common checkout signals
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' && (
        isset($_POST['place_order']) || isset($_FILES['payment_receipt']) || isset($_POST['full_name'])
    )
) {
    checkout_log('POST /checkout: attempt by customer_id=' . (int)($_SESSION['customer_id'] ?? 0));
    // Validate required fields (no shipping type now)
    $required_fields = ['full_name', 'phone_number', 'address', 'city', 'state'];
    $errors = [];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }
    
    // Require a payment receipt
    $has_receipt = isset($_FILES['payment_receipt']) && isset($_FILES['payment_receipt']['tmp_name']) && is_uploaded_file($_FILES['payment_receipt']['tmp_name']);
    if (!$has_receipt) {
        // If an upload was attempted, surface php.ini errors clearly
        if (isset($_FILES['payment_receipt']) && isset($_FILES['payment_receipt']['error']) && $_FILES['payment_receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['payment_receipt']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['payment_receipt']['error'] === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = 'The receipt file is too large for the server limits. Please choose a file under 5MB or increase upload_max_filesize/post_max_size in PHP settings.';
                checkout_log('Upload error: file too large (php upload error code ' . (int)$_FILES['payment_receipt']['error'] . ').');
            } else {
                $errors[] = 'There was an error uploading the receipt. Please try again.';
                checkout_log('Upload error: code=' . (int)($_FILES['payment_receipt']['error'] ?? -1));
            }
        } else {
            $errors[] = 'Payment receipt is required to place your order.';
            checkout_log('Validation: missing payment receipt.');
        }
    } else {
        // Validate file type and size early (support HEIC/HEIF as well)
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/heic' => 'heic',
            'image/heif' => 'heif'
        ];
        $allowedExts = ['jpg','jpeg','png','webp','heic','heif'];
        $file = $_FILES['payment_receipt'];
        $detectedMime = function_exists('mime_content_type') ? @mime_content_type($file['tmp_name']) : ($file['type'] ?? '');
        $ext = null;
        if ($detectedMime && isset($allowedMimes[$detectedMime])) {
            $ext = $allowedMimes[$detectedMime];
        } else {
            $nameExt = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
            if (in_array($nameExt, $allowedExts, true)) {
                $ext = ($nameExt === 'jpeg') ? 'jpg' : $nameExt;
            }
        }
        $size_ok = isset($file['size']) ? ((int)$file['size'] <= 5 * 1024 * 1024) : false; // 5MB
        if ($ext === null) {
            $errors[] = 'Invalid receipt file type. Please upload JPG, PNG, WEBP, or HEIC/HEIF.';
            checkout_log('Validation: invalid file type. mime=' . $detectedMime . ' name=' . ($file['name'] ?? ''));        
        }
        if (!$size_ok) {
            $errors[] = 'Receipt image is too large. Max size is 5MB.';
            checkout_log('Validation: file too large. size=' . (int)($file['size'] ?? -1));
        }
    }
    
    // Shipping type and pickup not used anymore
    
    if (empty($errors)) {
        // Calculate final totals (sum of items only, no VAT/shipping)
        $shipping_type = 'Standard';
        $pickup_location = null;
        $payment_method = 'Transfer';
        $final_total = $cart_total;
        
    // Begin transaction
    mysqli_begin_transaction($conn);
        
        try {
            // Insert order: try with payment_method; if migration not applied, fallback without it
            $order_sql = "INSERT INTO orders (customer_id, order_date, order_status, total_amount, shipping_type, pickup_location, payment_method) 
                          VALUES (?, NOW(), 'Pending', ?, ?, ?, ?)";
            $order_stmt = mysqli_prepare($conn, $order_sql);
            if ($order_stmt) {
                mysqli_stmt_bind_param($order_stmt, "idsss", $customer_id, $final_total, $shipping_type, $pickup_location, $payment_method);
            } else {
                // Fallback for environments where migration hasn't been run yet
                $order_sql = "INSERT INTO orders (customer_id, order_date, order_status, total_amount, shipping_type, pickup_location) 
                              VALUES (?, NOW(), 'Pending', ?, ?, ?)";
                $order_stmt = mysqli_prepare($conn, $order_sql);
                mysqli_stmt_bind_param($order_stmt, "idss", $customer_id, $final_total, $shipping_type, $pickup_location);
            }
            mysqli_stmt_execute($order_stmt);
            
            $order_id = mysqli_insert_id($conn);

            // Preflight: verify sufficient stock for each item and collect specific names for errors
            $insufficient = [];
            foreach ($cart_items as $item) {
                $pid = (int)$item['product_id'];
                $qty = (int)$item['quantity'];
                $psql = "SELECT product_name, stock_level FROM products WHERE product_id = ?";
                $pstmt = mysqli_prepare($conn, $psql);
                if (!$pstmt) { throw new Exception('Failed to prepare stock check.'); }
                mysqli_stmt_bind_param($pstmt, "i", $pid);
                mysqli_stmt_execute($pstmt);
                $pres = mysqli_stmt_get_result($pstmt);
                $prow = mysqli_fetch_assoc($pres);
                $pname = $prow['product_name'] ?? ('Item #' . $pid);
                $avail = (int)($prow['stock_level'] ?? 0);
                if ($avail < $qty) {
                    $insufficient[] = $pname . ' (available ' . $avail . ', in cart ' . $qty . ')';
                }
            }
            if (!empty($insufficient)) {
                throw new Exception('Insufficient stock for: ' . implode(', ', $insufficient) . '. Please adjust your cart.');
            }

            // Decrement stock atomically for each cart item (prevent oversell)
            $stock_upd_sql = "UPDATE products SET stock_level = stock_level - ? WHERE product_id = ? AND stock_level >= ?";
            $stock_upd_stmt = mysqli_prepare($conn, $stock_upd_sql);
            if (!$stock_upd_stmt) { throw new Exception('Failed to prepare stock update statement.'); }
            foreach ($cart_items as $item) {
                $qty = (int)$item['quantity'];
                $pid = (int)$item['product_id'];
                mysqli_stmt_bind_param($stock_upd_stmt, "iii", $qty, $pid, $qty);
                if (!mysqli_stmt_execute($stock_upd_stmt)) {
                    throw new Exception('Database error updating stock for product ID ' . $pid);
                }
                if (mysqli_stmt_affected_rows($stock_upd_stmt) === 0) {
                    throw new Exception('Insufficient stock for one or more items. Please review your cart.');
                }
            }

            // Insert order items
            $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (?, ?, ?, ?)";
            $item_stmt = mysqli_prepare($conn, $item_sql);
            
            foreach ($cart_items as $item) {
                $subtotal = $item['price'] * $item['quantity'];
                mysqli_stmt_bind_param($item_stmt, "iiid", $order_id, $item['product_id'], $item['quantity'], $subtotal);
                mysqli_stmt_execute($item_stmt);
            }
            
            // Insert shipping details
            $shipping_sql = "INSERT INTO shipping (order_id, full_name, phone_number, address, city, state) 
                            VALUES (?, ?, ?, ?, ?, ?)";
            $shipping_stmt = mysqli_prepare($conn, $shipping_sql);
            mysqli_stmt_bind_param($shipping_stmt, "isssss", $order_id, $_POST['full_name'], $_POST['phone_number'], 
                                $_POST['address'], $_POST['city'], $_POST['state']);
            mysqli_stmt_execute($shipping_stmt);
            
            // Clear cart
            $clear_sql = "DELETE FROM cart WHERE " . ($customer_id ? "customer_id = ?" : "session_id = ?");
            $clear_stmt = mysqli_prepare($conn, $clear_sql);
            if ($customer_id) {
                mysqli_stmt_bind_param($clear_stmt, "i", $customer_id);
            } else {
                mysqli_stmt_bind_param($clear_stmt, "s", $session_id);
            }
            mysqli_stmt_execute($clear_stmt);
            
            // Handle uploaded payment receipt (required)
            $uploaded_receipt_path = null;
            // Ensure directories exist
            if (!is_dir(__DIR__ . '/../uploads')) { @mkdir(__DIR__ . '/../uploads', 0775, true); }
            if (!is_dir(__DIR__ . '/../uploads/images')) { @mkdir(__DIR__ . '/../uploads/images', 0775, true); }
            if (!is_dir(__DIR__ . '/../uploads/images/receipts')) { @mkdir(__DIR__ . '/../uploads/images/receipts', 0775, true); }
            // $ext was computed during validation (supports HEIC/HEIF)
            $safe_name = 'receipt_order_' . $order_id . '_' . date('YmdHis') . '.' . $ext;
            $final_path_fs = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'receipts' . DIRECTORY_SEPARATOR . $safe_name;
            if (!@move_uploaded_file($file['tmp_name'], $final_path_fs)) {
                throw new Exception('Failed to save uploaded receipt. Please try again.');
            }
            $uploaded_receipt_path = 'uploads/images/receipts/' . $safe_name;
            // Try to update order with receipt path and mark unconfirmed (if columns exist)
            $upd_sql = "UPDATE orders SET payment_receipt_path = ?, payment_confirmed = 0 WHERE order_id = ?";
            $upd_stmt = mysqli_prepare($conn, $upd_sql);
            if ($upd_stmt) {
                mysqli_stmt_bind_param($upd_stmt, "si", $uploaded_receipt_path, $order_id);
                if (!@mysqli_stmt_execute($upd_stmt)) {
                    throw new Exception('Failed to update order with receipt details.');
                }
            } else {
                // Fallback: set only receipt path if payment_confirmed is missing
                $upd_sql2 = "UPDATE orders SET payment_receipt_path = ? WHERE order_id = ?";
                $upd_stmt2 = mysqli_prepare($conn, $upd_sql2);
                if ($upd_stmt2) {
                    mysqli_stmt_bind_param($upd_stmt2, "si", $uploaded_receipt_path, $order_id);
                    if (!@mysqli_stmt_execute($upd_stmt2)) {
                        throw new Exception('Failed to update order with receipt path.');
                    }
                }
            }

            // Commit transaction only after receipt saved and order updated
            mysqli_commit($conn);

            // Set success message and redirect to order confirmation (with payment instructions)
            $_SESSION['success_message'] = 'Order placed successfully! Order ID: #' . $order_id . '. Please pay via Opay: 8032513668 (Deborah David) and your receipt was uploaded.';
            checkout_log('SUCCESS: order_id=' . (int)$order_id . ' customer_id=' . (int)$customer_id . ' total=' . number_format($final_total,2));
            header('Location: order-details.php?id=' . $order_id);
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            mysqli_rollback($conn);
            $msg = $e->getMessage();
            // Surface specific stock message when available
            if (stripos($msg, 'stock') !== false) {
                $errors[] = $msg;
            } else {
                $errors[] = 'Failed to process order. Please try again.';
            }
            checkout_log('Exception during checkout: ' . $msg);
        }
    }
    
    // Store errors in session for display
    if (!empty($errors)) {
        $_SESSION['checkout_errors'] = $errors;
        checkout_log('Checkout aborted with ' . count($errors) . ' error(s).');
    }
}

// Currency formatting function
function formatNaira($amount) {
    return '₦' . number_format($amount, 2);
}

// Get customer details for pre-filling form
$customer_sql = "SELECT * FROM customers WHERE customer_id = ?";
$customer_stmt = mysqli_prepare($conn, $customer_sql);
mysqli_stmt_bind_param($customer_stmt, "i", $customer_id);
mysqli_stmt_execute($customer_stmt);
$customer_result = mysqli_stmt_get_result($customer_stmt);
$customer = mysqli_fetch_assoc($customer_result);

// Preserve form values after validation errors or use sensible defaults
$full_name_db = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
$full_name_value = isset($_POST['full_name']) ? $_POST['full_name'] : $full_name_db;
$phone_value = isset($_POST['phone_number']) ? $_POST['phone_number'] : ($customer['phone_number'] ?? '');
$address_value = isset($_POST['address']) ? $_POST['address'] : ($customer['address'] ?? '');
$city_value = isset($_POST['city']) ? $_POST['city'] : 'Abuja';
$state_value = isset($_POST['state']) ? $_POST['state'] : 'FCT';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="checkout-content">
        <div class="container">
            <?php if (!empty($_GET['debug'])): ?>
            <?php checkout_log('DEBUG_VIEW: checkout debug panel opened by customer_id=' . (int)($_SESSION['customer_id'] ?? 0)); ?>
            <div class="alert alert-warning">
                <strong>Checkout Debug</strong>
                <div class="mt-8">
                    <div>upload_max_filesize: <code><?php echo ini_get('upload_max_filesize'); ?></code></div>
                    <div>post_max_size: <code><?php echo ini_get('post_max_size'); ?></code></div>
                    <div>max_file_uploads: <code><?php echo ini_get('max_file_uploads'); ?></code></div>
                    <div>upload_tmp_dir: <code><?php echo ini_get('upload_tmp_dir') ?: sys_get_temp_dir(); ?></code></div>
                    <?php
                        $base = realpath(__DIR__ . '/..');
                        $uploads = $base . DIRECTORY_SEPARATOR . 'uploads';
                        $images = $uploads . DIRECTORY_SEPARATOR . 'images';
                        $receipts = $images . DIRECTORY_SEPARATOR . 'receipts';
                        $logFile = $uploads . DIRECTORY_SEPARATOR . 'checkout_errors.log';
                    ?>
                    <div>uploads dir exists: <code><?php echo is_dir($uploads) ? 'yes' : 'no'; ?></code> writable: <code><?php echo is_writable($uploads) ? 'yes' : 'no'; ?></code></div>
                    <div>uploads/images exists: <code><?php echo is_dir($images) ? 'yes' : 'no'; ?></code> writable: <code><?php echo is_writable($images) ? 'yes' : 'no'; ?></code></div>
                    <div>uploads/images/receipts exists: <code><?php echo is_dir($receipts) ? 'yes' : 'no'; ?></code> writable: <code><?php echo is_writable($receipts) ? 'yes' : 'no'; ?></code></div>
                    <div>log file path: <code><?php echo htmlspecialchars($logFile); ?></code> exists: <code><?php echo file_exists($logFile) ? 'yes' : 'no'; ?></code></div>
                    <details class="mt-8">
                        <summary>Show last log lines</summary>
                        <pre class="pre-log"><?php echo htmlspecialchars(tail_file($logFile, 100)); ?></pre>
                    </details>
                </div>
            </div>
            <?php endif; ?>
            <div class="checkout-header">
                <h1>Checkout</h1>
                <p>Please review your order and complete your information</p>
                
                <?php if (isset($_SESSION['checkout_errors'])): ?>
                    <div class="error-messages">
                        <?php foreach ($_SESSION['checkout_errors'] as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                    <?php unset($_SESSION['checkout_errors']); ?>
                <?php endif; ?>
            </div>

            <div class="checkout-layout">
                <!-- Order Summary -->
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    
                    <div class="order-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="order-item">
                                <div class="item-info">
                                    <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($item['description'] ?? 'Premium Quality Bedding'); ?></p>
                                </div>
                                <div class="item-details">
                                    <span class="quantity">Qty: <?php echo $item['quantity']; ?></span>
                                    <span class="price"><?php echo formatNaira($item['price'] * $item['quantity']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-totals">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span><?php echo formatNaira($cart_total); ?></span>
                        </div>
                        <div class="total-row total">
                            <span>Total:</span>
                            <span id="total-display"><?php echo formatNaira($cart_total); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Checkout Form -->
                <div class="checkout-form">
                    <h2>Shipping & Payment</h2>
                    
                    <form method="POST" id="checkout-form" enctype="multipart/form-data">
                        <input type="hidden" name="place_order" value="1">

                        <!-- Shipping Details -->
                        <div class="form-section">
                            <h3>Shipping Details</h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="full_name">Full Name *</label>
                                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name_value); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="phone_number">Phone Number *</label>
                                    <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($phone_value); ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="address">Address *</label>
                                <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($address_value); ?></textarea>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="city">City *</label>
                                    <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($city_value); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="state">State *</label>
                                    <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($state_value); ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="form-section">
                            <h3>Payment Method</h3>
                            <div class="payment-options">
                                <div class="option-card cursor-default">
                                    <div class="option-content">
                                        <i class="fas fa-university"></i>
                                        <div>
                                            <strong>Bank Transfer (Opay)</strong>
                                            <p>
                                                Account Name: <strong>Deborah David</strong><br>
                                                Account Number: <strong>8032513668</strong><br>
                                                Bank: <strong>Opay</strong>
                                            </p>
                                            <p class="mt-8 fs-095 muted-note">
                                                Please make a transfer to the account above and include your name in the narration. After payment, kindly include the receipt in the space provided.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="payment_method" value="Transfer">
                            </div>
                        </div>

                        <!-- Upload Payment Receipt -->
                        <div class="form-section">
                            <h3>Payment Receipt</h3>
                            <p class="mb-8 muted">Upload a screenshot of your transfer receipt so our team can confirm your payment.</p>
                            <div class="form-group">
                                <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
                                <label for="payment_receipt">Upload Screenshot (JPG, PNG, WEBP, HEIC/HEIF, max 5MB)</label>
                                <input type="file" id="payment_receipt" name="payment_receipt" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" required>
                            </div>
                        </div>

                        <!-- Place Order Button -->
                        <div class="form-actions">
                            <button type="submit" name="place_order" class="btn btn-primary btn-large">
                                Place Order - <?php echo formatNaira($cart_total); ?>
                            </button>
                            <a href="cart.php" class="btn btn-secondary">Back to Cart</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <?php $jsPath = realpath(__DIR__ . '/../assets/js/checkout.js'); $jsVer = $jsPath ? filemtime($jsPath) : time(); ?>
    <script src="../assets/js/checkout.js?v=<?php echo $jsVer; ?>" defer></script>
</body>
</html>
