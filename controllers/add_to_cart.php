<?php
session_start();
require_once "../config/db_connect.php";

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart']);
    exit;
}

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get product ID and quantity from POST data
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
$customer_id = $_SESSION['customer_id'];

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
    exit;
}

// Check if product exists and has stock
$product_sql = "SELECT product_id, product_name, price, stock_level FROM products WHERE product_id = ? AND stock_level > 0";
$product_stmt = mysqli_prepare($conn, $product_sql);
mysqli_stmt_bind_param($product_stmt, "i", $product_id);
mysqli_stmt_execute($product_stmt);
$product_result = mysqli_stmt_get_result($product_stmt);

if (mysqli_num_rows($product_result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Product not found or out of stock']);
    exit;
}

$product = mysqli_fetch_assoc($product_result);

// Check if enough stock is available
if ($product['stock_level'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
    exit;
}

// Check if item already exists in cart
$cart_check_sql = "SELECT cart_id, quantity FROM cart WHERE customer_id = ? AND product_id = ?";
$cart_check_stmt = mysqli_prepare($conn, $cart_check_sql);
mysqli_stmt_bind_param($cart_check_stmt, "ii", $customer_id, $product_id);
mysqli_stmt_execute($cart_check_stmt);
$cart_result = mysqli_stmt_get_result($cart_check_stmt);

if (mysqli_num_rows($cart_result) > 0) {
    // Update existing cart item
    $cart_item = mysqli_fetch_assoc($cart_result);
    $new_quantity = $cart_item['quantity'] + $quantity;
    
    // Check if total quantity doesn't exceed stock
    if ($new_quantity > $product['stock_level']) {
        echo json_encode(['success' => false, 'message' => 'Adding this quantity would exceed available stock']);
        exit;
    }
    
    $update_sql = "UPDATE cart SET quantity = ?, updated_at = NOW() WHERE cart_id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "ii", $new_quantity, $cart_item['cart_id']);
    
    if (mysqli_stmt_execute($update_stmt)) {
        echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    }
} else {
    // Add new item to cart
    $insert_sql = "INSERT INTO cart (customer_id, product_id, quantity, price, created_at) VALUES (?, ?, ?, ?, NOW())";
    $insert_stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($insert_stmt, "iiid", $customer_id, $product_id, $quantity, $product['price']);
    
    if (mysqli_stmt_execute($insert_stmt)) {
        echo json_encode(['success' => true, 'message' => 'Item added to cart successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add item to cart']);
    }
}

mysqli_close($conn);
?>