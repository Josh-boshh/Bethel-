<?php
require_once '../config/db_connect.php';

// Always respond with JSON
header('Content-Type: application/json');

// Session already started in db_connect.php when needed; DO NOT start again to avoid warnings in output

// Authorize: allow admin/manager/staff (case-insensitive)
if (!isset($_SESSION['staff_id']) || !isset($_SESSION['role'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
$role = strtolower((string)$_SESSION['role']);
if (!in_array($role, ['admin','manager','staff'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Product ID required']);
    exit;
}

$product_id = intval($_GET['id']);

if (!$conn) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$sql = "SELECT product_id, product_name, product_category, description, price, stock_level, image_path, created_at, updated_at FROM products WHERE product_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($product = mysqli_fetch_assoc($result)) {
    // Optionally derive a status for UI convenience
    $product['status'] = ((int)($product['stock_level'] ?? 0) <= 0) ? 'out_of_stock' : 'active';
    echo json_encode($product);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Product not found']);
}

?>