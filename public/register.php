<?php
require_once "../controllers/register_process.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <div class="register-container">
                <div class="register-header">
                    <h1>Create Account</h1>
                    <p>Join Bethel for premium bedding experience</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['first_name'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['first_name']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['last_name'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['last_name']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['email'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['email']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['phone_number'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['password'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['password']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['confirm_password'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['confirm_password']); ?></div>
                <?php endif; ?>
                <?php if (!empty($errors['address'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['address']); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name <span class="required">*</span></label>
                            <input type="text" id="first_name" name="first_name" placeholder="Enter first name" required
                                   value="<?php echo isset($first_name) ? htmlspecialchars($first_name) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name <span class="required">*</span></label>
                            <input type="text" id="last_name" name="last_name" placeholder="Enter last name" required
                                   value="<?php echo isset($last_name) ? htmlspecialchars($last_name) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required
                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone_number">Phone Number</label>
                        <input type="tel" id="phone_number" name="phone_number" placeholder="Enter phone number"
                               value="<?php echo isset($phone_number) ? htmlspecialchars($phone_number) : ''; ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" placeholder="Enter password" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" placeholder="Enter your address (optional)"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                    </div>

                    <button type="submit" name="register" class="register-btn">Create Account</button>
                </form>

                <div class="divider">
                    <span>Already have an account?</span>
                </div>

                <div class="form-links">
                    <a href="login.php">Sign In</a> • 
                    <a href="index.php">Back to Home</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/auth.js" defer></script>
</body>
</html>
