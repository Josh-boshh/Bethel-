<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Require customer login
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$customer_id = $_SESSION['customer_id'];
$order_id = intval($_POST['order_id']);

// Verify order belongs to customer and is cancellable
$check_sql = "SELECT order_status FROM orders WHERE order_id = ? AND customer_id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "ii", $order_id, $customer_id);
mysqli_stmt_execute($check_stmt);
$result = mysqli_stmt_get_result($check_stmt);

if (!$order = mysqli_fetch_assoc($result)) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

if ($order['order_status'] !== 'Pending') {
    echo json_encode(['success' => false, 'message' => 'Order cannot be cancelled']);
    exit();
}

// Update order status to cancelled
$update_sql = "UPDATE orders SET order_status = 'Cancelled' WHERE order_id = ? AND customer_id = ?";
$update_stmt = mysqli_prepare($conn, $update_sql);
mysqli_stmt_bind_param($update_stmt, "ii", $order_id, $customer_id);

if (mysqli_stmt_execute($update_stmt)) {
    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
}

mysqli_close($conn);
?>