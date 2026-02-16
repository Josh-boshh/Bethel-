<?php
// Ensures the current session has an allowed role before accessing admin pages
// Usage:
//   require_once '../config/db_connect.php';
//   require_once 'includes/auth.php';
//   enforce_roles(['admin','manager','staff']);

if (!function_exists('enforce_roles')) {
    function enforce_roles(array $allowedRolesLower)
    {
        // Ensure session is started (db_connect.php usually does this)
        if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
            session_start();
        }

        // Must be logged in as staff
        if (!isset($_SESSION['staff_id'])) {
            header('Location: login.php');
            exit();
        }

        $role = strtolower($_SESSION['role'] ?? '');
        if (!in_array($role, $allowedRolesLower, true)) {
            // Optional: set a flash message
            $_SESSION['error_message'] = 'Access denied: insufficient privileges.';
            header('Location: login.php');
            exit();
        }
    }
}

?>
