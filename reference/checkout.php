<?php
session_start();
if (isset($_SESSION['status']) && $_SESSION['status'] === 'error') {
    echo '<div class="alert alert-danger mt-3">' . htmlspecialchars($_SESSION['message']) . '</div>';
    unset($_SESSION['status']);
    unset($_SESSION['message']);
}
?>
<?php
require_once "../config/db_connect.php";

// Redirect if user is not logged in or is not a Customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Customer') {
    header("Location: ../login.php");
    exit;
}

// Redirect to cart if it's empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// Fetch user details to pre-fill the form
$user_details = [];
$customer_id = $_SESSION['user_id'];
$sql_user = "SELECT first_name, last_name, phone_number, address FROM customers WHERE customer_id = ?";
$stmt_user = mysqli_prepare($conn, $sql_user);
mysqli_stmt_bind_param($stmt_user, "i", $customer_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);

if ($result_user && mysqli_num_rows($result_user) > 0) {
    $user_details = mysqli_fetch_assoc($result_user);
}
mysqli_stmt_close($stmt_user);


$grand_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $grand_total += $item['price'] * $item['quantity'];
}

mysqli_close($conn);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php require_once "user_navbar.php"; ?>
    <div class="container mt-4">
        <h2 class="text-center mb-4">Checkout</h2>
        <div class="row">
            <div class="col-md-8">
                <div class="card p-4">
                    <h4 class="card-title mb-4">Shipping Details</h4>
                    
                    <form action="process_checkout.php" method="POST" id="checkoutForm">
                        <div class="mb-3">
                            <label for="shippingType" class="form-label">Choose an Option</label>
                            <select class="form-select" id="shippingType" name="shipping_type" required>
                                <option value="Delivery" selected>Delivery (Only within Abuja)</option>
                                <option value="Pickup">Pickup at Our Location</option>
                            </select>
                        </div>
                        
                        <div id="pickup-details" style="display: none;">
                            <div class="mb-3">
                                <label for="pickupLocation" class="form-label">Choose a Pickup Location</label>
                                <select class="form-select" id="pickupLocation" name="pickup_location">
                                    <option value="Kaura market, opposite Prince and princess">Kaura market, opposite Prince and princess</option>
                                    <option value="Sahara market, lokogoma">Sahara market, lokogoma</option>
                                </select>
                            </div>
                        </div>

                        <div id="delivery-details" class="mb-4">
                            <div class="alert alert-info" role="alert">
                                <strong>Shipping Notice:</strong> We currently only ship to addresses within Abuja. Thank you for your understanding.
                            </div>
                            <div class="mb-3">
                                <label for="fullName" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="fullName" name="full_name" value="<?= htmlspecialchars($user_details['first_name'] . ' ' . $user_details['last_name'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone_number" value="<?= htmlspecialchars($user_details['phone_number'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="address1" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address1" name="address" value="<?= htmlspecialchars($user_details['address'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="city" class="form-label">City</label>
                                <select class="form-select" id="city" name="city" required>
                                    <option value="Abuja">Abuja</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="state" class="form-label">State</label>
                                <input type="text" class="form-control" id="state" name="state" value="FCT" readonly required>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <h4 class="card-title mb-4">Order Summary</h4>
                        <ul class="list-group mb-3">
                            <?php foreach ($_SESSION['cart'] as $item) : ?>
                                <li class="list-group-item d-flex justify-content-between lh-sm">
                                    <div>
                                        <h6 class="my-0"><?= htmlspecialchars($item['product_name']); ?></h6>
                                        <small class="text-muted">Quantity: <?= htmlspecialchars($item['quantity']); ?></small>
                                    </div>
                                    <span class="text-muted">₦<?= number_format($item['price'] * $item['quantity'], 2); ?></span>
                                </li>
                            <?php endforeach; ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Total (NGN)</span>
                                <strong>₦<?= number_format($grand_total, 2); ?></strong>
                            </li>
                        </ul>
                        <button class="btn btn-primary btn-lg w-100" type="submit">Place Order</button>
                    </form>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4">
                    <h4 class="card-title mb-4">Payment</h4>
                    <div class="alert alert-warning text-center">
                        Payment will be collected on delivery/pickup.
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer class="bg-light text-center py-3 mt-5">
        <p class="text-muted mb-0">Copyright &copy; 2024 Bethel Sheets & Garments</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const shippingType = document.getElementById('shippingType');
            const deliveryDetails = document.getElementById('delivery-details');
            const pickupDetails = document.getElementById('pickup-details');
            const deliveryInputs = deliveryDetails.querySelectorAll('input, select');
            const pickupLocationInput = document.getElementById('pickupLocation');

            shippingType.addEventListener('change', function() {
                if (this.value === 'Delivery') {
                    deliveryDetails.style.display = 'block';
                    pickupDetails.style.display = 'none';
                    deliveryInputs.forEach(input => input.setAttribute('required', 'required'));
                    pickupLocationInput.removeAttribute('required');
                } else {
                    deliveryDetails.style.display = 'none';
                    pickupDetails.style.display = 'block';
                    deliveryInputs.forEach(input => input.removeAttribute('required'));
                    pickupLocationInput.setAttribute('required', 'required');
                }
            });

            // Initial state based on default selection
            if (shippingType.value !== 'Delivery') {
                deliveryDetails.style.display = 'none';
                pickupDetails.style.display = 'block';
                deliveryInputs.forEach(input => input.removeAttribute('required'));
                pickupLocationInput.setAttribute('required', 'required');
            } else {
                deliveryDetails.style.display = 'block';
                pickupDetails.style.display = 'none';
                deliveryInputs.forEach(input => input.setAttribute('required', 'required'));
                pickupLocationInput.removeAttribute('required');
            }
        });
    </script>
</body>
</html>