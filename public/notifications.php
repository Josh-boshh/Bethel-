<?php
require_once '../config/db_connect.php';

// Require customer login
if (!isset($_SESSION['customer_id'])) {
  header('Location: login.php');
  exit;
}
$customer_id = (int)$_SESSION['customer_id'];

// Ensure table exists
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  user_type ENUM('customer','staff','guest') NOT NULL,
  user_id INT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at TIMESTAMP NULL DEFAULT NULL,
  INDEX(user_type), INDEX(user_id), INDEX(read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Mark all unread as read on page load
$mark_sql = "UPDATE notifications SET read_at = NOW() WHERE user_type='customer' AND user_id = ? AND read_at IS NULL";
$mark_stmt = mysqli_prepare($conn, $mark_sql);
mysqli_stmt_bind_param($mark_stmt, 'i', $customer_id);
@mysqli_stmt_execute($mark_stmt);

// Fetch notifications
$list_sql = "SELECT * FROM notifications WHERE user_type='customer' AND user_id = ? ORDER BY created_at DESC";
$list_stmt = mysqli_prepare($conn, $list_sql);
mysqli_stmt_bind_param($list_stmt, 'i', $customer_id);
mysqli_stmt_execute($list_stmt);
$list = mysqli_stmt_get_result($list_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Your Notifications - Bethel Garments</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/styles.css">
  <style>
    /* Compact layout overrides for notifications page */
    .notifications-page .orders-header { margin-bottom: 1rem; text-align: left; }
    .notifications-page .orders-grid { gap: 12px; }
    .notifications-page .order-card { padding: 0.75rem; }
    .notifications-page .order-header { margin-bottom: 0.1rem; }
    .notifications-page .order-id { font-size: 1rem !important; }
    .notifications-page .order-date { font-size: 0.9rem; opacity: 0.9; }
    .notifications-page .order-details { gap: 0.5rem; margin: 0; }
    .notifications-page .detail-item { padding: 1.5rem 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .notifications-page .detail-value { font-size: 0.95rem; line-height: 1.4; flex: 1; }
    .notifications-page .order-actions { margin: 0; display: block; }
    .notifications-page .view-btn { padding: 0.5rem 1rem; border: 3px solid #d4af37; color: #d4af37; background: transparent; border-radius: 30px; font-weight: bold; text-decoration: none; }
    .notifications-page .view-btn:hover { background: #d4af37; color: #000; }
  </style>
</head>
<body>
  <?php include 'navbar.php'; ?>

  <main class="orders-container notifications-page" style="padding: 4rem 0.75rem 1rem; max-width: 1200px; margin: 0 auto;">
    <div class="orders-header">
      <h1>Your Notifications</h1>
      <div class="muted">We’ll let you know when your order status changes.</div>
    </div>

    <div class="orders-grid">
      <?php if ($list && mysqli_num_rows($list) > 0): ?>
        <?php while ($n = mysqli_fetch_assoc($list)): ?>
          <div class="order-card">
            <div class="order-header">
              <div class="order-id" style="color:#d4af37; font-size:1.1rem;">
                <?php echo htmlspecialchars($n['title']); ?>
              </div>
              <div class="order-date" style="color:#ccc;">
                <?php echo date('M j, Y g:i A', strtotime($n['created_at'])); ?>
              </div>
            </div>
            <div class="order-details">
              <div class="detail-item" style="grid-column: 1 / -1; background:#1a1a1a;">
                <div class="detail-value" style="color:#fff;">
                  <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                </div><?php
              $href = trim((string)($n['link'] ?? ''));
              // Normalize legacy '../public/...' links
              if ($href !== '' && str_starts_with($href, '../public/')) {
                  $href = substr($href, strlen('../public/'));
              }
              if ($href === '') { $href = 'orders.php'; }
            ?>
            <div class="order-actions">
              <a href="<?php echo htmlspecialchars($href); ?>" class="view-btn">View</a>
            </div>
              </div>
            </div>
            
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="empty-orders">
          <h3>No notifications yet</h3>
          <p>We’ll show your updates here.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>
</html>
