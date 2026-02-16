<?php
require_once "../controllers/login_process.php";

// Show flash messages (error from redirect when not logged in, or success after registration)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$flash_error = '';
$flash_success = '';
if (!empty($_SESSION['error_message'])) {
    $flash_error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
if (!empty($_SESSION['success_message'])) {
    $flash_success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <div class="login-container">
                <div class="login-header">
                    <h1>Welcome Back</h1>
                    <p>Sign in to your Bethel account</p>
                </div>

                <?php if (!empty($flash_error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($flash_error); ?></div>
                <?php endif; ?>

                <?php if (!empty($flash_success)): ?>
                    <div class="success-message"><?php echo htmlspecialchars($flash_success); ?></div>
                <?php endif; ?>

                <?php if (!empty($error_html)): ?>
                    <div class="error-message"><?php echo $error_html; ?></div>
                <?php elseif (!empty($error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if (!empty($errors['email'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['email']); ?></div>
                <?php endif; ?>

                <?php if (!empty($errors['password'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['password']); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required 
                               value="<?php echo htmlspecialchars($email); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    </div>

                    <button type="submit" name="login" class="login-btn">Sign In</button>
                </form>

                <div class="divider">
                    <span>Don't have an account?</span>
                </div>

                <div class="form-links">
                    <a href="register.php">Create Account</a> • 
                    <a href="index.php">Back to Home</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/auth.js" defer></script>
</body>
</html>
