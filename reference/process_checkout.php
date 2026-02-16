<?php
session_start();
require_once "../config/db_connect.php";

// Redirect if user is not logged in or is not a Customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Customer') {
    header("Location: ../login.php");
    exit;
}

// Redirect if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['status'] = 'error';
    $_SESSION['message'] = 'Your cart is empty.';
    header("Location: cart.php");
    exit;
}

// Start a transaction for reliable database operation
mysqli_begin_transaction($conn);

try {
    // Get form and session data
    $shipping_type = $_POST['shipping_type'] ?? 'Delivery';
    $customer_id = $_SESSION['user_id'];
    $total_amount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_amount += $item['price'] * $item['quantity'];
    }

    $order_id = null;

    if ($shipping_type === 'Pickup') {
        $pickup_location = $_POST['pickup_location'] ?? null;
        
        // Insert into the orders table for Pickup
        $sql_order = "INSERT INTO orders (customer_id, total_amount, shipping_type, pickup_location) VALUES (?, ?, ?, ?)";
        $stmt_order = mysqli_prepare($conn, $sql_order);
        mysqli_stmt_bind_param($stmt_order, "idss", $customer_id, $total_amount, $shipping_type, $pickup_location);
    } else { // Delivery
        // Insert into the orders table for Delivery
        $sql_order = "INSERT INTO orders (customer_id, total_amount, shipping_type) VALUES (?, ?, ?)";
        $stmt_order = mysqli_prepare($conn, $sql_order);
        mysqli_stmt_bind_param($stmt_order, "ids", $customer_id, $total_amount, $shipping_type);
    }

    if (!mysqli_stmt_execute($stmt_order)) {
        throw new Exception("Error inserting order: " . mysqli_stmt_error($stmt_order));
    }
    $order_id = mysqli_insert_id($conn);

    if ($shipping_type === 'Delivery') {
        // Insert into the shipping table for Delivery
        $full_name = htmlspecialchars(trim($_POST['full_name']));
        $phone_number = htmlspecialchars(trim($_POST['phone_number']));
        $address = htmlspecialchars(trim($_POST['address']));
        $city = htmlspecialchars(trim($_POST['city']));
        $state = htmlspecialchars(trim($_POST['state']));
        
        $sql_shipping = "INSERT INTO shipping (order_id, full_name, phone_number, address, city, state) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_shipping = mysqli_prepare($conn, $sql_shipping);
        mysqli_stmt_bind_param($stmt_shipping, "isssss", $order_id, $full_name, $phone_number, $address, $city, $state);
        if (!mysqli_stmt_execute($stmt_shipping)) {
            throw new Exception("Error inserting shipping details: " . mysqli_stmt_error($stmt_shipping));
        }
    }

    // Insert each item into the order_items table
    $sql_item = "INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (?, ?, ?, ?)";
    $stmt_item = mysqli_prepare($conn, $sql_item);

    foreach ($_SESSION['cart'] as $item) {
        $subtotal = $item['price'] * $item['quantity'];
        mysqli_stmt_bind_param($stmt_item, "iiid", $order_id, $item['product_id'], $item['quantity'], $subtotal);
        if (!mysqli_stmt_execute($stmt_item)) {
            throw new Exception("Error inserting order item.");
        }
    }

    // Commit the transaction
    mysqli_commit($conn);

    // Clear the cart
    unset($_SESSION['cart']);

    // Redirect to a success page
    header("Location: thank_you.php?order_id=" . $order_id);
    exit;

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($conn);
    $_SESSION['status'] = 'error';
    $_SESSION['message'] = "Failed to process order. Please try again. " . $e->getMessage();
    header("Location: checkout.php");
    exit;
} finally {
    mysqli_close($conn);
}
?>