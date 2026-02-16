<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

// Basic validation
$fullName = isset($_POST['fullName']) ? trim($_POST['fullName']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if ($fullName === '' || $email === '' || $message === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please complete all required fields.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Ensure messages table exists (idempotent)
$createMessagesSql = "CREATE TABLE IF NOT EXISTS messages (
  message_id INT AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  customer_id INT NULL,
  staff_id INT NULL,
  sender_type ENUM('customer','staff','guest') NOT NULL,
  subject VARCHAR(255) NULL,
  body TEXT NOT NULL,
  guest_name VARCHAR(255) NULL,
  guest_email VARCHAR(255) NULL,
  guest_phone VARCHAR(50) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at TIMESTAMP NULL DEFAULT NULL,
  INDEX (parent_id), INDEX (customer_id), INDEX (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
if (!mysqli_query($conn, $createMessagesSql)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error initializing messages table.']);
    exit;
}

$customer_id = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
$sender_type = $customer_id ? 'customer' : 'guest';

$sql = "INSERT INTO messages (parent_id, customer_id, staff_id, sender_type, subject, body, guest_name, guest_email, guest_phone)
        VALUES (NULL, ?, NULL, ?, NULL, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error preparing statement.']);
    exit;
}
mysqli_stmt_bind_param($stmt, 'isssss', $customer_id, $sender_type, $message, $fullName, $email, $phone);
$ok = mysqli_stmt_execute($stmt);
if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error saving message: '.mysqli_error($conn)]);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Message sent successfully.']);
