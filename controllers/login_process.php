<?php
session_start();
include_once '../config/db_connect.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error_message = "Please fill in all fields.";
    } else {
        // Check if user exists
        $sql = "SELECT customer_id, first_name, last_name, email, password_hash, status FROM customers WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password_hash'])) {
                // Block inactive customers
                if (isset($user['status']) && strtolower($user['status']) !== 'active') {
                    // Provide both plain text and HTML versions (HTML used for clickable WhatsApp link)
                    $error = "Your account is inactive. Please contact support on WhatsApp: 08032513668";
                    $error_html = 'Your account is inactive. Please contact support on WhatsApp: <a href="https://wa.me/2348032513668" target="_blank" rel="noopener">08032513668</a>';
                } else {
                    // Login successful
                    $_SESSION['customer_id'] = $user['customer_id'];
                    $_SESSION['customer_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['customer_email'] = $user['email'];
                    
                    // Redirect to intended page or home
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
                    header("Location: $redirect");
                    exit();
                }
            } else {
                $error_message = "Invalid email or password.";
            }
        } else {
            $error_message = "Invalid email or password.";
        }
    }
}
require_once "../config/db_connect.php";

$email = $password = $error = '';
$error_html = '';

$errors = [
    'email'=>'',
    'password'=>'',
    'name_error' => ''
];

if (isset($_POST['login'])) {
    if (empty($_POST['email'])) {
        $errors['email'] = "Email is required!";
    } else {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email address!";
        }
    }

    if (empty($_POST['password'])) {
        $errors['password'] = "Password is required!";
    } else {
        $password = $_POST['password'];
    }

    if (!array_filter($errors)) {
        // Prepare to find the user in either table
        $user_found = false;

        // Check for a Staff account first
        $staff_sql = "SELECT staff_id, username, password_hash, email, role FROM staff WHERE email = '$email'";
        $staff_result = mysqli_query($conn, $staff_sql);
        
        if (mysqli_num_rows($staff_result) > 0) {
            $row = mysqli_fetch_assoc($staff_result);
            $hashed_password = $row['password_hash'];
            if (password_verify($password, $hashed_password)) {
                // Staff login successful
                $_SESSION['user_id'] = $row['staff_id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role']; 
                $user_found = true;
                header("Location: /bethel_garments/public/index.php");
                exit;
            }
        }
        
        // If not found in staff table, or password was wrong, check for a Customer account
        if (!$user_found) {
            $customer_sql = "SELECT customer_id, first_name, last_name, password_hash, status FROM customers WHERE email = '$email'";
            $customer_result = mysqli_query($conn, $customer_sql);

            if (mysqli_num_rows($customer_result) > 0) {
                $row = mysqli_fetch_assoc($customer_result);
                $hashed_password = $row['password_hash'];
                if (password_verify($password, $hashed_password)) {
                    // Block inactive customers
                    if (isset($row['status']) && strtolower($row['status']) !== 'active') {
                        $error = "Your account is inactive. Please contact support on WhatsApp: 08032513668";
                        $error_html = 'Your account is inactive. Please contact support on WhatsApp: <a href="https://wa.me/2348032513668" target="_blank" rel="noopener">08032513668</a>';
                        $user_found = true; // prevent generic invalid message overwrite
                    } else {
                        // Customer login successful
                        $_SESSION['user_id'] = $row['customer_id'];
                        $_SESSION['username'] = $row['first_name'] . ' ' . $row['last_name'];
                        $_SESSION['email'] = $email;
                        $_SESSION['role'] = 'Customer'; 
                        $user_found = true;
                        header("Location: /bethel_garments1/user/dashboard.php");
                        exit;
                    }
                }
            }
        }
        
        // If no user was found with the provided email and password
        if (!$user_found) {
            $error = "Invalid email address or incorrect password!";
        }
    }
}
?>