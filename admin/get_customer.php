<?php
// Start output buffering to prevent any accidental output
ob_start();

// Set content type first
header('Content-Type: application/json');

// Error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to prevent HTML output

session_start();

$servername = "localhost";
$username = "root";
$password = "";
$db = "bethel_garments";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $db);

// Check connection
if (!$conn) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'Admin') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id'])) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['error' => 'Customer ID required']);
    exit();
}

$customer_id = intval($_GET['id']);

try {
    // Get customer details
    $sql = "SELECT * FROM customers WHERE customer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$customer = mysqli_fetch_assoc($result)) {
        ob_clean();
        http_response_code(404);
        echo json_encode(['error' => 'Customer not found']);
        exit();
    }

    // Get customer's orders (orders table uses `order_status`, alias it to `status` for the frontend)
    $orders_sql = "SELECT order_id, order_date, order_status AS status, total_amount FROM orders WHERE customer_id = ? ORDER BY order_date DESC";
    $orders_stmt = mysqli_prepare($conn, $orders_sql);
    
    if (!$orders_stmt) {
        throw new Exception("Orders query prepare failed: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($orders_stmt, "i", $customer_id);
    mysqli_stmt_execute($orders_stmt);
    $orders_result = mysqli_stmt_get_result($orders_stmt);

    $orders = [];
    while ($order = mysqli_fetch_assoc($orders_result)) {
        $orders[] = $order;
    }

    // Clean any output buffer and send JSON
    ob_clean();
    echo json_encode([
        'customer' => $customer,
        'orders' => $orders
    ]);

} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>