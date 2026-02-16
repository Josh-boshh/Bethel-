<?php
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
session_start();
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit();
}

// Get analytics data
$timeframe = isset($_GET['timeframe']) ? $_GET['timeframe'] : '30';

// Sales analytics
$sales_sql = "SELECT 
    DATE(order_date) as date,
    COUNT(*) as orders_count,
    SUM(total_amount) as total_sales
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY DATE(order_date)
    ORDER BY date DESC";
$sales_stmt = mysqli_prepare($conn, $sales_sql);
mysqli_stmt_bind_param($sales_stmt, "i", $timeframe);
mysqli_stmt_execute($sales_stmt);
$sales_result = mysqli_stmt_get_result($sales_stmt);

// Top products
$products_sql = "SELECT 
    p.name,
    SUM(oi.quantity) as total_sold,
    SUM(oi.quantity * oi.price) as total_revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    JOIN orders o ON oi.order_id = o.order_id
    WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY p.product_id
    ORDER BY total_sold DESC
    LIMIT 5";
$products_stmt = mysqli_prepare($conn, $products_sql);
mysqli_stmt_bind_param($products_stmt, "i", $timeframe);
mysqli_stmt_execute($products_stmt);
$products_result = mysqli_stmt_get_result($products_stmt);

// Customer analytics
$customers_sql = "SELECT 
    COUNT(DISTINCT customer_id) as unique_customers,
    AVG(total_amount) as avg_order_value
    FROM orders 
    WHERE order_date >= DATE_SUB(NOW(), INTERVAL ? DAY)";
$customers_stmt = mysqli_prepare($conn, $customers_sql);
mysqli_stmt_bind_param($customers_stmt, "i", $timeframe);
mysqli_stmt_execute($customers_stmt);
$customers_result = mysqli_stmt_get_result($customers_stmt);
$customer_stats = mysqli_fetch_assoc($customers_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Bethel Garments Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-analytics.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="analytics-header">
                    <h1>Analytics & Reports</h1>
                    <div class="timeframe-selector">
                        <select onchange="changeTimeframe(this.value)">
                            <option value="7" <?php echo $timeframe == '7' ? 'selected' : ''; ?>>Last 7 days</option>
                            <option value="30" <?php echo $timeframe == '30' ? 'selected' : ''; ?>>Last 30 days</option>
                            <option value="90" <?php echo $timeframe == '90' ? 'selected' : ''; ?>>Last 90 days</option>
                            <option value="365" <?php echo $timeframe == '365' ? 'selected' : ''; ?>>Last year</option>
                        </select>
                    </div>
                </div>
                
                <!-- Key Metrics -->
                <div class="metrics-row">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo $customer_stats['unique_customers'] ?: 0; ?></div>
                        <div class="metric-label">Unique Customers</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value">₦<?php echo number_format((float)($customer_stats['avg_order_value'] ?: 0), 2); ?></div>
                        <div class="metric-label">Avg Order Value</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value"><?php echo mysqli_num_rows($sales_result); ?></div>
                        <div class="metric-label">Active Days</div>
                    </div>
                </div>
                
                <!-- Sales Chart and Top Products -->
                <div class="analytics-grid">
                    <div class="chart-container">
                        <h3>Sales Overview</h3>
                        <div class="chart-placeholder">
                            <p>📊 Chart visualization coming soon</p>
                        </div>
                        
                        <!-- Sales Data Table -->
                        <div class="section-spacer">
                            <h4>Daily Sales Data</h4>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Orders</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($sales_result, 0); // Reset result pointer
                                    while ($sale = mysqli_fetch_assoc($sales_result)): 
                                    ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($sale['date'])); ?></td>
                                            <td><?php echo $sale['orders_count']; ?></td>
                                            <td>₦<?php echo number_format((float)$sale['total_sales'], 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="top-products">
                        <h3>Top Products</h3>
                        <?php if (mysqli_num_rows($products_result) > 0): ?>
                            <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                                <div class="product-item">
                                    <div>
                                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                    </div>
                                    <div class="product-stats">
                                        <div><?php echo $product['total_sold']; ?> sold</div>
                                        <div>₦<?php echo number_format((float)$product['total_revenue'], 2); ?></div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="muted-note">No sales data for this period</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Export Options -->
                <div class="center-actions">
                    <button class="btn btn-secondary" onclick="exportAnalytics()">Export Report</button>
                    <button class="btn btn-secondary" onclick="printReport()">Print Report</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script src="../assets/js/analytics-page.js"></script>
</body>
</html>