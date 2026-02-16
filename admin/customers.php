<?php
require_once '../config/db_connect.php';
require_once 'includes/auth.php';
// Allow Admin, Manager, Staff (case-insensitive)
enforce_roles(['admin','manager','staff']);

// Handle customer actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $customer_id = intval($_POST['customer_id']);
                $status = mysqli_real_escape_string($conn, $_POST['status']);
                
                $sql = "UPDATE customers SET status = ?, updated_at = NOW() WHERE customer_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "si", $status, $customer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Customer status updated successfully!";
                } else {
                    $error_message = "Error updating customer status: " . mysqli_error($conn);
                }
                break;
                
            case 'delete_customer':
                $customer_id = intval($_POST['customer_id']);
                
                // First check if customer has orders
                $check_sql = "SELECT COUNT(*) as order_count FROM orders WHERE customer_id = ?";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($check_stmt, "i", $customer_id);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                $order_count = mysqli_fetch_assoc($check_result)['order_count'];
                
                if ($order_count > 0) {
                    $error_message = "Cannot delete customer with existing orders. Consider deactivating instead.";
                } else {
                    $sql = "DELETE FROM customers WHERE customer_id = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $customer_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success_message = "Customer deleted successfully!";
                    } else {
                        $error_message = "Error deleting customer: " . mysqli_error($conn);
                    }
                }
                break;
        }
    }
}

// Get all customers with their order statistics
$sql = "SELECT c.*, 
    COUNT(o.order_id) as total_orders,
    COALESCE(SUM(o.total_amount), 0) as total_spent,
    MAX(o.order_date) as last_order_date,
    c.status as status
    FROM customers c 
    LEFT JOIN orders o ON c.customer_id = o.customer_id 
    GROUP BY c.customer_id 
    ORDER BY c.created_at DESC";
$customers_result = mysqli_query($conn, $sql);

// Get customer statistics
$stats_sql = "SELECT 
    COUNT(*) as total_customers,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_customers,
    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_this_month
    FROM customers";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management - Bethel Garments Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-customers.css">
 </head>
 <body>
     <div class="admin-wrapper">
         <?php include 'includes/sidebar.php'; ?>
         
         <div class="admin-content">
             <?php include 'includes/header.php'; ?>
             
             <div class="content-wrapper">
                 <div class="page-header">
                     <h1>Customers Management</h1>
                     <!-- <button class="btn btn-secondary" onclick="exportCustomers()">Export Customers</button> -->
                 </div>
                 
                 <?php if (isset($success_message)): ?>
                     <div class="alert alert-success"><?php echo $success_message; ?></div>
                 <?php endif; ?>
                 
                 <?php if (isset($error_message)): ?>
                     <div class="alert alert-error"><?php echo $error_message; ?></div>
                 <?php endif; ?>
                 
                 <!-- Customer Statistics -->
                 <div class="customer-stats">
                     <div class="stat-card">
                         <div class="stat-number"><?php echo $stats['total_customers']; ?></div>
                         <div class="stat-label">Total Customers</div>
                     </div>
                     <div class="stat-card">
                         <div class="stat-number"><?php echo $stats['active_customers']; ?></div>
                         <div class="stat-label">Active Customers</div>
                     </div>
                     <div class="stat-card">
                         <div class="stat-number"><?php echo $stats['new_this_month']; ?> </div>
                         <div class="stat-label">New This Month</div>
                     </div>
                 </div>
                 
                 <!-- Filters -->
                 <div class="filters">
                     <input type="text" id="searchCustomers" placeholder="Search customers..." onkeyup="filterTable('customersTable', this.value, 0)">
                     
                     <select id="statusFilter" onchange="filterByStatus()">
                         <option value="">All Status</option>
                         <option value="active">Active</option>
                         <option value="inactive">Inactive</option>
                     </select>
                     
                     <select id="orderFilter" onchange="filterByOrders()">
                         <option value="">All Customers</option>
                         <option value="with_orders">With Orders</option>
                         <option value="no_orders">No Orders</option>
                     </select>
                 </div>
                 
                 <!-- Customers Table -->
                 <div class="table-container">
                     <table class="data-table" id="customersTable">
                         <thead>
                             <tr>
                                 <th>Customer Details</th>
                                 <th>Status</th>
                                 <th>Total Orders</th>
                                 <th>Total Spent</th>
                                 <th>Last Order</th>
                                 <th>Joined</th>
                                 <th>Actions</th>
                             </tr>
                         </thead>
                         <tbody>
                             <?php while ($customer = mysqli_fetch_assoc($customers_result)): ?>
                                 <tr>
                                     <td>
                                         <div class="customer-details">
                                             <div class="customer-name"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></div>
                                             <div class="customer-email"><?php echo htmlspecialchars($customer['email']); ?></div>
                                             <?php if ($customer['phone_number']): ?>
                                                 <div class="customer-phone"><?php echo htmlspecialchars($customer['phone_number']); ?></div>
                                             <?php endif; ?>
                                         </div>
                                     </td>
                                     <td>
                                         <form method="POST" class="status-form inline-form">
                                             <input type="hidden" name="action" value="update_status">
                                             <input type="hidden" name="customer_id" value="<?php echo $customer['customer_id']; ?>">
                                             <select name="status" class="status-select" onchange="this.form.submit()">
                                                 <option value="active" <?php echo $customer['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                 <option value="inactive" <?php echo $customer['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                             </select>
                                         </form>
                                     </td>
                                     <td>
                                         <div class="order-stats">
                                             <div class="order-count"><?php echo $customer['total_orders']; ?></div>
                                             <div class="muted-small">orders</div>
                                         </div>
                                     </td>
                                     <td>
                                         <div class="spent-amount">₦<?php echo number_format($customer['total_spent'], 2); ?></div>
                                     </td>
                                     <td>
                                         <?php if ($customer['last_order_date']): ?>
                                             <div class="last-order"><?php echo date('M j, Y', strtotime($customer['last_order_date'])); ?></div>
                                         <?php else: ?>
                                             <div class="last-order">Never</div>
                                         <?php endif; ?>
                                     </td>
                                     <td><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></td>
                                     <td>
                                         <button class="btn btn-sm btn-secondary" onclick="viewCustomer(<?php echo $customer['customer_id']; ?>)">View</button>
                                         <?php if ($customer['total_orders'] == 0): ?>
                                             <form method="POST" class="inline-form confirm-delete-form">
                                                 <input type="hidden" name="action" value="delete_customer">
                                                 <input type="hidden" name="customer_id" value="<?php echo $customer['customer_id']; ?>">
                                                 <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                             </form>
                                         <?php endif; ?>
                                     </td>
                                 </tr>
                             <?php endwhile; ?>
                         </tbody>
                     </table>
                 </div>
             </div>
         </div>
     </div>
    
    <!-- Customer Details Modal -->
    <div id="customerModal" class="modal">
    <div class="modal-content modal-content--wide">
            <div class="modal-header">
                <h2>Customer Details</h2>
                <span class="close" onclick="closeModal('customerModal')">&times;</span>
            </div>
            <div id="customerDetails">
                <!-- Customer details will be loaded here -->
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script src="../assets/js/customers-page.js"></script>
    
 </body>
 </html>