<?php
require_once "../config/db_connect.php";
require_once 'includes/auth.php';
enforce_roles(['admin','manager','staff']);

// Get dashboard statistics
$total_orders_sql = "SELECT COUNT(*) as count FROM orders";
$total_orders_result = mysqli_query($conn, $total_orders_sql);
$total_orders = mysqli_fetch_assoc($total_orders_result)['count'];

$total_customers_sql = "SELECT COUNT(*) as count FROM customers";
$total_customers_result = mysqli_query($conn, $total_customers_sql);
$total_customers = mysqli_fetch_assoc($total_customers_result)['count'];

$total_products_sql = "SELECT COUNT(*) as count FROM products";
$total_products_result = mysqli_query($conn, $total_products_sql);
$total_products = mysqli_fetch_assoc($total_products_result)['count'];

$total_revenue_sql = "SELECT SUM(total_amount) as revenue FROM orders WHERE order_status = 'completed'";
$total_revenue_result = mysqli_query($conn, $total_revenue_sql);
$total_revenue = mysqli_fetch_assoc($total_revenue_result)['revenue'] ?? 0;

// Get recent orders
$recent_orders_sql = "SELECT o.*, c.first_name, c.last_name 
                      FROM orders o 
                      LEFT JOIN customers c ON o.customer_id = c.customer_id 
                      ORDER BY o.order_date DESC 
                      LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_sql);

// Get low stock products
$low_stock_sql = "SELECT * FROM products WHERE stock_level < 10 ORDER BY stock_level ASC LIMIT 5";
$low_stock_result = mysqli_query($conn, $low_stock_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bethel Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-content">
            <?php include 'includes/header.php'; ?>

            <!-- <main class="main-content"> -->
        <div class="content-wrapper">
            <div class="page-header">
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <h3><?php echo number_format($total_orders); ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h3><?php echo number_format($total_customers); ?></h3>
                        <p>Total Customers</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🛍️</div>
                    <div class="stat-info">
                        <h3><?php echo number_format($total_products); ?></h3>
                        <p>Total Products</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <h3>₦<?php echo number_format((float)$total_revenue, ); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>

            <!-- Recent Orders and Low Stock -->
            <div class="dashboard-grid">
                <!-- Recent Orders -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Recent Orders</h2>
                        <a href="orders.php" class="view-all-btn">View All</a>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                <tr>
                                    <td>#<?php echo $order['order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                    <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Products -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Low Stock Alert</h2>
                        <a href="products.php" class="view-all-btn">View All Products</a>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($product = mysqli_fetch_assoc($low_stock_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td>
                                        <span class="stock-low"><?php echo $product['stock_level']; ?></span>
                                    </td>
                                    <td>₦<?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <a href="products.php?edit=<?php echo $product['product_id']; ?>" class="btn-small">Edit</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
