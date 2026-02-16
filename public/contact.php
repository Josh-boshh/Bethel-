<?php
require_once '../config/db_connect.php';
$is_logged_in = isset($_SESSION['customer_id']);
$prefill_name = '';
$prefill_email = '';
$prefill_phone = '';
if ($is_logged_in) {
    $prefill_name = $_SESSION['customer_name'] ?? '';
    $prefill_email = $_SESSION['customer_email'] ?? '';
    $cid = (int)$_SESSION['customer_id'];
    // Try to get phone from DB
    $stmt = mysqli_prepare($conn, "SELECT first_name, last_name, email, phone_number FROM customers WHERE customer_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $cid);
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                if (empty($prefill_name)) {
                    $prefill_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                }
                if (empty($prefill_email)) {
                    $prefill_email = $row['email'] ?? '';
                }
                $prefill_phone = $row['phone_number'] ?? '';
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
    <title>Contact - Bethel Sheets & Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!-- Contact Hero Section -->
    <section class="contact-hero">
        <div class="container">
            <h1>Get in <span class="highlight">Touch</span></h1>
            <p>We'd love to hear from you. Reach out for any questions or inquiries.</p>
        </div>
    </section>

    <!-- Contact Content -->
    <section class="contact-content">
        <div class="container">
            <div class="contact-grid">
                <!-- Contact Form -->
                <div class="contact-form">
                    <h2>Send us a Message</h2>
                    <form id="contactForm">
                        <div class="form-group">
                            <label for="fullName">Full Name</label>
                            <input type="text" id="fullName" name="fullName" placeholder="John Doe" value="<?php echo htmlspecialchars($prefill_name); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" placeholder="john@example.com" value="<?php echo htmlspecialchars($prefill_email); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" placeholder="+234 701 234 5678" value="<?php echo htmlspecialchars($prefill_phone); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" placeholder="Tell us how we can help you..." required></textarea>
                        </div>
                        
                        <button type="submit" class="send-btn">Send Message</button>
                    </form>
                </div>

                <!-- Contact Information -->
                <div class="contact-info">
                    <h2>Contact Information</h2>
                    
                    <!-- Email clickable -->
                    <a class="info-item" href="mailto:deborahdav4@gmail.com" target="_blank" rel="noopener">
                        <div class="info-icon">📧</div>
                        <div class="info-content">
                            <h3>Email</h3>
                            <p>deborahdav4@gmail.com</p>
                        </div>
                    </a>
                    
                    <!-- Phone via WhatsApp clickable -->
                    <a class="info-item" href="https://wa.me/2348032513668?text=Hello%20Bethel%20Sheets%20%26%20Garments" target="_blank" rel="noopener">
                        <div class="info-icon">📞</div>
                        <div class="info-content">
                            <h3>Phone (WhatsApp)</h3>
                            <p>+234 803 251 3668</p>
                        </div>
                    </a>
                    
                    <!-- Pickup locations with individual map links -->
                    <div class="info-item">
                        <div class="info-icon">📍</div>
                        <div class="info-content">
                            <h3>Pickup Locations</h3>
                            <p><a class="map-link" href="https://www.google.com/maps/search/?api=1&query=Kaura%20Market" target="_blank" rel="noopener">Kaura Market</a></p>
                            <p><a class="map-link" href="https://www.google.com/maps/search/?api=1&query=Sahara%20Market%2C%20Lokogoma" target="_blank" rel="noopener">Sahara Market, Lokogoma</a></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">🕒</div>
                        <div class="info-content">
                            <h3>Business Hours</h3>
                            <p>Monday - Friday: 9AM - 5PM</p>
                            <p>Saturday: 10AM - 4PM</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assistance Section -->
            <div class="assistance-section">
                <h3>Need immediate assistance?</h3>
                <p>Our customer service team is ready to help</p>
                <a href="https://wa.me/2348032513668?text=Hello%20Bethel%20Sheets%20%26%20Garments%20-%20I%20need%20assistance." class="chat-btn" target="_blank" rel="noopener">Chat with Us</a>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="../assets/js/contact.js" defer></script>
</body>
</html>