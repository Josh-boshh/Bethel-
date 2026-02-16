<?php
session_start();
require_once "../config/db_connect.php";

$first_name = $last_name = $email = $phone_number = $password = $confirm_password = $address = $error = '';

$errors = [
    'first_name'=>'',
    'last_name'=>'',
    'email'=>'',
    'phone_number'=>'',
    'password'=>'',
    'confirm_password'=>'',
    'address'=>''
];

// Trigger on POST submission (don't rely solely on a named submit button)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['first_name'])) {
        $errors['first_name'] = "First name is required!";
    } else {
        $first_name = $_POST['first_name'];
    }

    if (empty($_POST['last_name'])) {
        $errors['last_name'] = "Last name is required!";
    } else {
        $last_name = $_POST['last_name'];
    }
    
    if (empty($_POST['email'])) {
        $errors['email'] = "Email is required!";
    } else {
        $email = $_POST['email'];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email address!";
        }
    }

    if (empty($_POST['phone_number'])) {
        $errors['phone_number'] = "Phone number is required!";
    } else {
        $phone_number = $_POST['phone_number'];
    }

    if (empty($_POST['address'])) {
        $errors['address'] = "Address is required!";
    } else {
        $address = $_POST['address'];
    }
    
    // Check for password
    if (empty($_POST['password'])) {
        $errors['password'] = "Password is required!";
    } else {
        $password = $_POST['password'];
        if (strlen($password) <= 5) {
            $errors['password'] = "Password must be at least 6 characters long!";
        }
    }

    // Check for confirm password
    if (empty($_POST['confirm_password'])) {
        $errors['confirm_password'] = "Confirm password is required!";
    } else {
        $confirm_password = $_POST['confirm_password'];
        if ($confirm_password !== $password) {
            $errors['confirm_password'] = "Passwords do not match!";
        }
    }


    if (!array_filter($errors)){
        // Check if email or phone already exists (field-specific)
        $safe_email = mysqli_real_escape_string($conn, $email);
        $safe_phone = mysqli_real_escape_string($conn, $phone_number);

        $email_exists = false;
        $phone_exists = false;

        if ($safe_email !== '') {
            $email_check_sql = "SELECT 1 FROM customers WHERE email = '$safe_email' LIMIT 1";
            $email_res = mysqli_query($conn, $email_check_sql);
            $email_exists = $email_res && mysqli_num_rows($email_res) > 0;
        }

        if ($safe_phone !== '') {
            $phone_check_sql = "SELECT 1 FROM customers WHERE phone_number = '$safe_phone' LIMIT 1";
            $phone_res = mysqli_query($conn, $phone_check_sql);
            $phone_exists = $phone_res && mysqli_num_rows($phone_res) > 0;
        }

        if ($email_exists) {
            $errors['email'] = 'Email has already been used.';
        }
        if ($phone_exists) {
            $errors['phone_number'] = 'Phone number has already been used.';
        }

        if ($email_exists || $phone_exists) {
            // Do not proceed to insert if duplicates exist
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            // Escape remaining input values to reduce risk of SQL errors
            $safe_first = mysqli_real_escape_string($conn, $first_name);
            $safe_last = mysqli_real_escape_string($conn, $last_name);
            $safe_addr = mysqli_real_escape_string($conn, $address);
            $sql = "INSERT INTO customers (first_name, last_name, email, phone_number, password_hash, address) VALUES ('$safe_first', '$safe_last', '$safe_email', '$safe_phone', '$hashed_password', '$safe_addr')";
            $query = mysqli_query($conn, $sql);

            if ($query) {
                // On success, flash a success message and redirect to login page
                $_SESSION['success_message'] = 'Registration successful! You can now log in.';
                header('Location: ../public/login.php?registered=1');
                exit;
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}
?>