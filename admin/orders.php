<?php
require_once "../config/db_connect.php";
require_once 'includes/auth.php';
enforce_roles(['admin','manager','staff']);

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');

    // Normalize and validate incoming status
    $aliases = [
        'processing' => 'In Progress',
        'in_progress' => 'In Progress',
        'in progress' => 'In Progress',
        'pending' => 'Pending',
        'completed' => 'Completed',
        'delivered' => 'Completed',
        'cancelled' => 'Cancelled',
        'canceled' => 'Cancelled',
    ];
    $key = strtolower($new_status);
    if (isset($aliases[$key])) { $new_status = $aliases[$key]; }

    $allowed_statuses = ['Pending','In Progress','Completed','Cancelled'];
    if ($order_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid order status or ID.']);
            exit;
        }
        $error_message = "Invalid order status or ID.";
    } else {
        // Skip work if status is unchanged
        $curr_stmt = mysqli_prepare($conn, "SELECT order_status FROM orders WHERE order_id = ?");
        if ($curr_stmt) {
            mysqli_stmt_bind_param($curr_stmt, 'i', $order_id);
            mysqli_stmt_execute($curr_stmt);
            $res = mysqli_stmt_get_result($curr_stmt);
            if ($res && ($row = mysqli_fetch_assoc($res))) {
                if (strcasecmp(trim($row['order_status']), trim($new_status)) === 0) {
                    if ($isAjax) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'status' => $new_status, 'order_id' => $order_id, 'noop' => true]);
                        exit;
                    }
                    $success_message = "Order status unchanged.";
                }
            }
        }

        $update_sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        if ($update_stmt) {
            mysqli_stmt_bind_param($update_stmt, "si", $new_status, $order_id);
            if (mysqli_stmt_execute($update_stmt)) {
                // Create a notification for the customer if applicable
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
                $cust_res = mysqli_query($conn, "SELECT customer_id FROM orders WHERE order_id = ".(int)$order_id);
                if ($cust_res && ($row = mysqli_fetch_assoc($cust_res)) && !empty($row['customer_id'])) {
                    $cid = (int)$row['customer_id'];
                    $title = 'Order status updated';
                    $msg = 'Your order #'.(int)$order_id.' status is now '. $new_status .'.';
                    // Store a public-relative link so the notifications page can render it directly
                    $link = 'order-details.php?id='.(int)$order_id;
                    $not_sql = "INSERT INTO notifications (user_type, user_id, title, message, link) VALUES ('customer', ?, ?, ?, ?)";
                    $not = mysqli_prepare($conn, $not_sql);
                    if ($not) { mysqli_stmt_bind_param($not, 'isss', $cid, $title, $msg, $link); @mysqli_stmt_execute($not); }
                }
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'status' => $new_status, 'order_id' => $order_id]);
                    exit;
                }
                $success_message = "Order status updated successfully.";
            } else {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'DB error while updating status.']);
                    exit;
                }
                $error_message = "Error updating order status.";
            }
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to prepare status update.']);
                exit;
            }
            $error_message = "Failed to prepare status update.";
        }
    }
}

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $order_id = (int)($_POST['order_id'] ?? 0);
    if ($order_id > 0) {
        // Guard against missing column if migration hasn't been applied
        $col_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'payment_confirmed'");
        if ($col_check && mysqli_num_rows($col_check) > 0) {
            $confirm_sql = "UPDATE orders SET payment_confirmed = 1 WHERE order_id = ?";
            $confirm_stmt = mysqli_prepare($conn, $confirm_sql);
            if ($confirm_stmt) {
                mysqli_stmt_bind_param($confirm_stmt, "i", $order_id);
                if (mysqli_stmt_execute($confirm_stmt)) {
                    $success_message = "Payment marked as confirmed.";
                } else {
                    $error_message = "Error confirming payment.";
                }
            } else {
                $error_message = "Could not prepare payment confirmation statement.";
            }
        } else {
            $error_message = "Payment confirmation column missing. Please run the migration script at reference/migrate_add_payment_method.sql.";
        }
    }
}

// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 20;
$offset = ($page - 1) * $records_per_page;

$total_orders_sql = "SELECT COUNT(*) as count FROM orders";
$total_orders_result = mysqli_query($conn, $total_orders_sql);
$total_orders = mysqli_fetch_assoc($total_orders_result)['count'];
$total_pages = ceil($total_orders / $records_per_page);

$orders_sql = "SELECT o.*, c.first_name, c.last_name, c.email, c.phone_number 
               FROM orders o 
               LEFT JOIN customers c ON o.customer_id = c.customer_id 
               ORDER BY o.order_date DESC 
               LIMIT $records_per_page OFFSET $offset";
$orders_result = mysqli_query($conn, $orders_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - Bethel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-content">
            <?php include 'includes/header.php'; ?>

                <div class="content-wrapper">
                    <div class="page-header">
                        <h1>Orders Management</h1>
                        <div class="header-actions">
                        </div>
                </div>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <!-- Orders Table -->
            <div class="table-section">
                <div class="table-header">
                    <h2>All Orders (<?php echo $total_orders; ?>)</h2>
                    <div class="table-filters">
                        <select id="statusFilter" onchange="filterByStatus()">
                            <option value="">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">Processing</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Total Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Order Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                            <tr>
                                <td>#<?php echo $order['order_id']; ?></td>
                                <td>
                                    <div class="customer-info">
                                        <strong><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <div><?php echo htmlspecialchars($order['email']); ?></div>
                                        <div><?php echo htmlspecialchars($order['phone_number']); ?></div>
                                    </div>
                                </td>
                                <td class="amount">₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <div class="payment-info">
                                        <div class="small">Method: <strong><?php echo !empty($order['payment_method']) ? htmlspecialchars($order['payment_method']) : 'Transfer'; ?></strong></div>
                                        <div class="small">Status: 
                                            <?php if (isset($order['payment_confirmed']) && (int)$order['payment_confirmed'] === 1): ?>
                                                <span class="badge badge-success">Confirmed</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($order['payment_receipt_path'])): ?>
                                            <div>
                                                <a href="#" class="link receipt-preview" data-receipt="../<?php echo htmlspecialchars($order['payment_receipt_path']); ?>" data-order-id="<?php echo (int)$order['order_id']; ?>">View receipt</a>
                                            </div>
                                        <?php else: ?>
                                            <div class="muted">No receipt</div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <form method="POST" class="status-form">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <select name="status" class="status-select status-<?php echo strtolower(str_replace(' ', '_', $order['order_status'])); ?>">
                                            <option value="Pending" <?php echo $order['order_status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="In Progress" <?php echo $order['order_status'] == 'In Progress' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="Completed" <?php echo $order['order_status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="Cancelled" <?php echo $order['order_status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-small" onclick="viewOrder(<?php echo $order['order_id']; ?>)">View</button>
                                        <!-- <button class="btn-small btn-secondary" onclick="printOrder(<?php echo $order['order_id']; ?>)">Print</button> -->
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo ($page - 1); ?>" class="page-btn">« Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo ($page + 1); ?>" class="page-btn">Next »</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                </div>

            <!-- Order Details Modal -->
            <div id="orderModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Order Details</h2>
                        <span class="close" onclick="closeModal()">&times;</span>
                    </div>
                    <div class="modal-body" id="orderDetails">
                        <!-- Order details will be loaded here -->
                    </div>
                </div>
            </div>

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
                        <div id="receiptUnsupported" class="muted hidden">Preview not supported for this file type.</div>
                        <form method="POST" class="mt-12" id="receiptVerifyForm">
                            <input type="hidden" name="order_id" id="receiptOrderId" value="">
                            <button type="submit" name="confirm_payment" class="btn btn-primary btn-sm">Verify & Confirm Payment</button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
    <script src="../assets/js/orders.js"></script>
</body>
</html>