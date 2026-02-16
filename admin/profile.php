<?php
require_once '../config/db_connect.php';
require_once 'includes/auth.php';
enforce_roles(['admin','manager','staff']);

$staff_id = $_SESSION['staff_id'];

// Helper to fetch current staff
function get_staff(mysqli $conn, int $staff_id): ?array {
    $sql = "SELECT staff_id, username, email, phone_number, role, password_hash, created_at, updated_at FROM staff WHERE staff_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $staff_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result) ?: null;
}

$staff = get_staff($conn, $staff_id);
$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');

        if ($username === '' || $email === '') {
            $error_message = 'Username and Email are required.';
        } else {
            // Check username uniqueness excluding current user
            $check_sql = "SELECT staff_id FROM staff WHERE username = ? AND staff_id <> ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, 'si', $username, $staff_id);
            mysqli_stmt_execute($check_stmt);
            $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
            if ($exists) {
                $error_message = 'Username already taken. Choose another one.';
            } else {
                $upd_sql = "UPDATE staff SET username = ?, email = ?, phone_number = ?, updated_at = NOW() WHERE staff_id = ?";
                $upd_stmt = mysqli_prepare($conn, $upd_sql);
                mysqli_stmt_bind_param($upd_stmt, 'sssi', $username, $email, $phone, $staff_id);
                if (mysqli_stmt_execute($upd_stmt)) {
                    $success_message = 'Profile updated successfully.';
                    // Refresh session values used in header
                    $_SESSION['username'] = $username;
                    $staff = get_staff($conn, $staff_id);
                } else {
                    $error_message = 'Failed to update profile. Please try again.';
                }
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password === '' || $confirm_password === '' || $current_password === '') {
            $error_message = 'Please fill all password fields.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'New password and confirmation do not match.';
        } elseif (strlen($new_password) < 6) {
            $error_message = 'New password must be at least 6 characters.';
        } else {
            // Verify current password
            if (!password_verify($current_password, $staff['password_hash'])) {
                $error_message = 'Current password is incorrect.';
            } else {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $pwd_sql = "UPDATE staff SET password_hash = ?, updated_at = NOW() WHERE staff_id = ?";
                $pwd_stmt = mysqli_prepare($conn, $pwd_sql);
                mysqli_stmt_bind_param($pwd_stmt, 'si', $hash, $staff_id);
                if (mysqli_stmt_execute($pwd_stmt)) {
                    $success_message = 'Password updated successfully.';
                    // Refresh staff data for any subsequent checks
                    $staff = get_staff($conn, $staff_id);
                } else {
                    $error_message = 'Failed to update password. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bethel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/admin-profile.css">
    </head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <div class="admin-content">
            <?php include 'includes/header.php'; ?>
            <main class="main-content">
                <div class="content-wrapper">
                    <div class="page-header">
                        <h1>My Profile</h1>
                    </div>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>
                    <?php if ($error_message): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>

                    <div class="profile-grid">
                        <div class="card">
                            <h2>Account Details</h2>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Username</label>
                                        <input type="text" name="username" value="<?php echo htmlspecialchars($staff['username']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($staff['email']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($staff['phone_number'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Role</label>
                                        <input type="text" value="<?php echo htmlspecialchars($staff['role']); ?>" disabled>
                                    </div>
                                </div>
                                <div class="btn-row">
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>

                        <div class="card">
                            <h2>Change Password</h2>
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                <div class="form-group">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" required>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>New Password</label>
                                        <input type="password" name="new_password" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Confirm Password</label>
                                        <input type="password" name="confirm_password" required>
                                    </div>
                                </div>
                                <div class="btn-row">
                                    <button type="submit" class="btn btn-secondary">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
