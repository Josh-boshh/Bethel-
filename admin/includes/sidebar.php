<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <div class="logo">
            <h2>Bethel</h2>
            <span>Admin Panel</span>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li class="<?php echo ($current_page == 'index') ? 'active' : ''; ?>">
                <a href="index.php">
                    <span class="nav-icon">📊</span>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            
            <?php
            // Show unread root thread count next to Messages (view-only)
            $unread_threads = 0;
            if (isset($conn) && $conn) {
                @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS messages (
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
                  INDEX(parent_id), INDEX(customer_id), INDEX(staff_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $res = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM messages WHERE parent_id IS NULL AND read_at IS NULL");
                if ($res) { $row = mysqli_fetch_assoc($res); $unread_threads = (int)($row['c'] ?? 0); }
            }
            ?>
            <li class="<?php echo ($current_page == 'messages') ? 'active' : ''; ?>">
                <a href="messages.php">
                    <span class="nav-icon">✉️</span>
                    <span class="nav-text">Messages<?php echo $unread_threads > 0 ? ' ('.$unread_threads.')' : ''; ?></span>
                </a>
            </li>
            
            <li class="<?php echo ($current_page == 'orders') ? 'active' : ''; ?>">
                <a href="orders.php">
                    <span class="nav-icon">📦</span>
                    <span class="nav-text">Orders</span>
                </a>
            </li>
            
            
            <li class="<?php echo ($current_page == 'products') ? 'active' : ''; ?>">
                <a href="products.php">
                    <span class="nav-icon">🛍️</span>
                    <span class="nav-text">Products</span>
                </a>
            </li>
            
            <li class="<?php echo ($current_page == 'customers') ? 'active' : ''; ?>">
                <a href="customers.php">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">Customers</span>
                </a>
            </li>
            
            <!-- <li class="nav-divider">
                <span>Reports</span>
            </li>
            
            <li class="<?php echo ($current_page == 'analytics') ? 'active' : ''; ?>">
                <a href="analytics.php">
                    <span class="nav-icon">📈</span>
                    <span class="nav-text">Analytics</span>
                </a>
            </li>
            
            <li class="<?php echo ($current_page == 'inventory') ? 'active' : ''; ?>">
                <a href="inventory.php">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Inventory</span>
                </a>
            </li> -->
            
            <!-- <li class="nav-divider">
                <span>Settings</span>
            </li> -->
            
            <!-- <li class="<?php echo ($current_page == 'settings') ? 'active' : ''; ?>">
                <a href="settings.php">
                    <span class="nav-icon">⚙️</span>
                    <span class="nav-text">Settings</span>
                </a>
            </li> -->
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <a href="../public/index.php" class="view-site-btn" target="_blank">
            <span class="nav-icon">🌐</span>
            <span class="nav-text">View Website</span>
        </a>
    </div>
</aside>
<div class="mobile-overlay" id="mobileOverlay"></div>
