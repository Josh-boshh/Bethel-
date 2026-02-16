<?php
session_start();
require_once '../config/db_connect.php';

// Require customer login
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = 'Please login to view order details.';
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit();
}

// Get order details - verify it belongs to the customer
$order_sql = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
$order_stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $customer_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);

if (!$order = mysqli_fetch_assoc($order_result)) {
    $_SESSION['error_message'] = 'Order not found or access denied.';
    header('Location: orders.php');
    exit();
}

// Handle receipt re-upload
$upload_success = '';
$upload_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_receipt'])) {
    if (isset($_FILES['payment_receipt']) && is_uploaded_file($_FILES['payment_receipt']['tmp_name'])) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $file = $_FILES['payment_receipt'];
        $mime = function_exists('mime_content_type') ? @mime_content_type($file['tmp_name']) : $file['type'];
        $size_ok = (int)$file['size'] <= 5 * 1024 * 1024; // 5MB
        if (isset($allowed[$mime]) && $size_ok) {
            // Ensure directories exist
            if (!is_dir(__DIR__ . '/../uploads')) { @mkdir(__DIR__ . '/../uploads', 0775, true); }
            if (!is_dir(__DIR__ . '/../uploads/images')) { @mkdir(__DIR__ . '/../uploads/images', 0775, true); }
            if (!is_dir(__DIR__ . '/../uploads/images/receipts')) { @mkdir(__DIR__ . '/../uploads/images/receipts', 0775, true); }
            $ext = $allowed[$mime];
            $safe_name = 'receipt_order_' . $order_id . '_' . date('YmdHis') . '.' . $ext;
            $final_path_fs = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'receipts' . DIRECTORY_SEPARATOR . $safe_name;
            if (@move_uploaded_file($file['tmp_name'], $final_path_fs)) {
                $uploaded_receipt_path = 'uploads/images/receipts/' . $safe_name;
                // Try to update order with receipt path and mark as not confirmed
                $upd_sql = "UPDATE orders SET payment_receipt_path = ?, payment_confirmed = 0 WHERE order_id = ? AND customer_id = ?";
                $upd_stmt = mysqli_prepare($conn, $upd_sql);
                if ($upd_stmt) {
                    mysqli_stmt_bind_param($upd_stmt, "sii", $uploaded_receipt_path, $order_id, $customer_id);
                    if (mysqli_stmt_execute($upd_stmt)) {
                        $upload_success = 'Receipt uploaded successfully. We will confirm your payment shortly.';
                        // Refresh $order with latest data
                        $order_sql = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
                        $order_stmt = mysqli_prepare($conn, $order_sql);
                        mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $customer_id);
                        mysqli_stmt_execute($order_stmt);
                        $order_result = mysqli_stmt_get_result($order_stmt);
                        $order = mysqli_fetch_assoc($order_result);
                    } else {
                        $upload_error = 'Failed to update order with receipt information.';
                    }
                } else {
                    // Fallback: if payment_confirmed column is missing
                    $upd_sql2 = "UPDATE orders SET payment_receipt_path = ? WHERE order_id = ? AND customer_id = ?";
                    $upd_stmt2 = mysqli_prepare($conn, $upd_sql2);
                    if ($upd_stmt2) {
                        mysqli_stmt_bind_param($upd_stmt2, "sii", $uploaded_receipt_path, $order_id, $customer_id);
                        if (mysqli_stmt_execute($upd_stmt2)) {
                            $upload_success = 'Receipt uploaded successfully.';
                            // Refresh order data
                            $order_sql = "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?";
                            $order_stmt = mysqli_prepare($conn, $order_sql);
                            mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $customer_id);
                            mysqli_stmt_execute($order_stmt);
                            $order_result = mysqli_stmt_get_result($order_stmt);
                            $order = mysqli_fetch_assoc($order_result);
                        } else {
                            $upload_error = 'Failed to update order with receipt information.';
                        }
                    } else {
                        $upload_error = 'Receipt upload not supported at the moment. Please contact support.';
                    }
                }
            } else {
                $upload_error = 'Failed to save uploaded file. Please try again.';
            }
        } else {
            $upload_error = 'Invalid file. Please upload a JPG, PNG, or WEBP image up to 5MB.';
        }
    } else {
        $upload_error = 'Please choose a file to upload.';
    }
}

// Currency formatting function
function formatNaira($amount) {
    return '₦' . number_format($amount, 2);
}

// Status color function
function getStatusColor($status) {
    switch ($status) {
        case 'Pending': return '#f39c12';
        case 'In Progress': return '#3498db';
        case 'Completed': return '#27ae60';
        case 'Cancelled': return '#e74c3c';
        default: return '#666';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order['order_id']; ?> - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="order-details-container">
            <a href="orders.php" class="back-button">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                Back to Orders
            </a>
            
            <div class="order-header">
                <div class="order-id">Order #<?php echo $order['order_id']; ?></div>
                <?php $statusClass = 'status-' . strtolower(str_replace(' ', '-', $order['order_status'])); ?>
                <div class="order-status <?php echo $statusClass; ?>">
                    <?php echo $order['order_status']; ?>
                </div>
                <div class="order-date">
                    Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['order_date'])); ?>
                </div>
            </div>
            
            <div class="details-grid">
                <div class="detail-section">
                    <h3 class="section-title">Order Information</h3>
                    <?php if (!empty($upload_success)): ?>
                        <div class="success-message"><?php echo htmlspecialchars($upload_success); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($upload_error)): ?>
                        <div class="error-message"><?php echo htmlspecialchars($upload_error); ?></div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <span class="detail-label">Order ID</span>
                        <span class="detail-value">#<?php echo $order['order_id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Order Date</span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status</span>
                        <span class="detail-value"><?php echo $order['order_status']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total Amount</span>
                        <span class="detail-value total-amount"><?php echo formatNaira($order['total_amount']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Payment Status</span>
                        <span class="detail-value">
                            <?php
                            if (isset($order['payment_confirmed'])) {
                                echo $order['payment_confirmed'] ? 'Confirmed' : 'Pending Confirmation';
                            } else {
                                echo 'Pending Confirmation';
                            }
                            ?>
                        </span>
                    </div>
                    <?php if (!empty($order['payment_receipt_path'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Receipt</span>
                        <span class="detail-value"><a href="#" class="link receipt-preview" data-receipt="../<?php echo htmlspecialchars($order['payment_receipt_path']); ?>">View uploaded receipt</a></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="detail-section">
                    <h3 class="section-title">Delivery Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Delivery Method</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['shipping_type']); ?></span>
                    </div>
                    <?php if ($order['pickup_location']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Pickup Location</span>
                        <span class="detail-value"><?php echo htmlspecialchars($order['pickup_location']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($order['shipping_type'] === 'Home Delivery'): ?>
                    <div class="detail-row">
                        <span class="detail-label">Estimated Delivery</span>
                        <span class="detail-value">3-5 Business Days</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="status-timeline">
                <h3 class="section-title">Order Status Timeline</h3>
                
                <div class="timeline-item">
                    <div class="timeline-dot active">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    </div>
                    <div class="timeline-content">
                        <h4>Order Placed</h4>
                        <p><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></p>
                    </div>
                </div>
                
                <div class="timeline-item">
                    <div class="timeline-dot <?php echo in_array($order['order_status'], ['In Progress', 'Completed']) ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v6m0 6v6"/></svg>
                    </div>
                    <div class="timeline-content">
                        <h4>Processing</h4>
                        <p><?php echo in_array($order['order_status'], ['In Progress', 'Completed']) ? 'Order is being prepared' : 'Waiting to be processed'; ?></p>
                    </div>
                </div>
                
                <?php if ($order['shipping_type'] === 'Home Delivery'): ?>
                <div class="timeline-item">
                    <div class="timeline-dot <?php echo $order['order_status'] === 'Completed' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12V7a1 1 0 011-1h12a1 1 0 011 1v5M5 12l2.5 2.5L15 7"/><path d="M12 16h8l-2 4H8l4-4z"/></svg>
                    </div>
                    <div class="timeline-content">
                        <h4>Out for Delivery</h4>
                        <p><?php echo $order['order_status'] === 'Completed' ? 'Package delivered' : 'Package will be dispatched soon'; ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="timeline-item">
                    <div class="timeline-dot <?php echo $order['order_status'] === 'Completed' ? 'active' : ''; ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    </div>
                    <div class="timeline-content">
                        <h4><?php echo $order['shipping_type'] === 'Store Pickup' ? 'Ready for Pickup' : 'Delivered'; ?></h4>
                        <p><?php echo $order['order_status'] === 'Completed' ? 'Order completed successfully' : 'Pending completion'; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Upload/Replace Payment Receipt -->
            <div class="detail-section mt-20">
                <h3 class="section-title">Upload Payment Receipt</h3>
                <?php if (!empty($order['payment_confirmed'])): ?>
                    <p class="detail-value text-success">Payment already confirmed. No further action required.</p>
                <?php else: ?>
                    <?php if (!empty($order['payment_receipt_path'])): ?>
                        <p class="detail-value">We have your receipt on file. If you need to replace it, upload a new one below.</p>
                        <p><a href="#" class="link receipt-preview" data-receipt="../<?php echo htmlspecialchars($order['payment_receipt_path']); ?>">View current receipt</a></p>
                    <?php else: ?>
                        <p class="detail-value">No receipt uploaded yet. Please upload your transfer receipt so we can confirm your payment.</p>
                    <?php endif; ?>
                    <form method="POST" enctype="multipart/form-data" class="mt-10">
                        <div class="form-group">
                            <label for="payment_receipt">Choose Image (JPG, PNG, WEBP; max 5MB)</label>
                            <input type="file" id="payment_receipt" name="payment_receipt" accept="image/jpeg,image/png,image/webp" required>
                        </div>
                        <button type="submit" name="upload_receipt" class="btn btn-primary">Upload Receipt</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="text-center mt-2">
                <a href="orders.php" class="btn btn-secondary mr-1">Back to Orders</a>
                <a href="shop.php" class="btn btn-primary">Shop Again</a>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
        <!-- Receipt Preview Modal -->
    <div id="receiptModal" class="modal" aria-hidden="true">
        <div class="modal-content modal-content--wide">
                        <div class="modal-header">
                                <h2>Payment Receipt</h2>
                                <span class="close" data-receipt-close>&times;</span>
                        </div>
                        <div class="modal-body text-center">
                <div id="receiptSpinner" class="spinner centered-loading"></div>
                <img id="receiptImage" class="modal-image" alt="Payment receipt" />
                <div id="receiptUnsupported" class="error-message hidden">Preview not supported or failed to load this file. Please download and view it directly.</div>
                        </div>
                </div>
        </div>
        <script src="../assets/js/order-details.js"></script>
</body>
</html>