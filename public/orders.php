<?php
session_start();
require_once '../config/db_connect.php';

// Require customer login
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['error_message'] = 'Please login to view your orders.';
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Get customer orders
$orders_sql = "SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC";
$orders_stmt = mysqli_prepare($conn, $orders_sql);
mysqli_stmt_bind_param($orders_stmt, "i", $customer_id);
mysqli_stmt_execute($orders_stmt);
$orders_result = mysqli_stmt_get_result($orders_stmt);

$orders = [];
while ($order = mysqli_fetch_assoc($orders_result)) {
    $orders[] = $order;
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
    <title>My Orders - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="orders-container">
            <div class="orders-header">
                <h1>My <span class="highlight">Orders</span></h1>
                <p>Track and manage your order history</p>
            </div>
            
            <?php if (!empty($orders)): ?>
                <!-- Filter Section -->
                <div class="filter-section">
                    <div class="filter-group">
                        <label for="statusFilter" class="detail-label">Filter by Status:</label>
                        <select id="statusFilter" class="filter-select">
                            <option value="">All Orders</option>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="detail-label">
                        Total Orders: <strong class="order-id"><?php echo count($orders); ?></strong>
                    </div>
                </div>
                
                <!-- Orders Grid -->
                        <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card" data-status="<?php echo $order['order_status']; ?>">
                            <div class="order-header">
                                <div class="order-id">Order #<?php echo $order['order_id']; ?></div>
                                <?php $statusClass = 'status-' . strtolower(str_replace(' ', '-', $order['order_status'])); ?>
                                <div class="order-status <?php echo $statusClass; ?>">
                                    <?php echo $order['order_status']; ?>
                                </div>
                            </div>
                            
                            <div class="order-details">
                                <div class="detail-item">
                                    <div class="detail-label">Order Date</div>
                                    <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label">Total Amount</div>
                                    <div class="detail-value"><?php echo formatNaira($order['total_amount']); ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label">Delivery Method</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($order['shipping_type']); ?></div>
                                </div>
                                
                                <?php if ($order['pickup_location']): ?>
                                <div class="detail-item">
                                    <div class="detail-label">Pickup Location</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($order['pickup_location']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="order-actions">
                                <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary">View Details</a>
                                
                                <?php if ($order['order_status'] === 'Pending'): ?>
                                    <button onclick="cancelOrder(<?php echo $order['order_id']; ?>)" class="btn btn-danger">Cancel Order</button>
                                <?php endif; ?>
                                
                                <a href="shop.php" class="btn btn-secondary">Shop Again</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Empty Orders State -->
                <div class="empty-orders">
                    <h3>No Orders Yet</h3>
                    <p>You haven't placed any orders yet. Start shopping to see your orders here.</p>
                    <a href="shop.php" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    <script src="../assets/js/orders.js" defer></script>
</body>
</html>