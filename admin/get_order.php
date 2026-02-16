<?php
require_once '../config/db_connect.php';
require_once 'includes/auth.php';
enforce_roles(['admin','manager','staff']);

header('Content-Type: text/html; charset=UTF-8');

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) {
    echo '<div class="alert alert-error">Invalid order ID.</div>';
    exit;
}

// Fetch order + customer
$sql = "SELECT o.*, c.first_name, c.last_name, c.email, c.phone_number
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.customer_id
        WHERE o.order_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $order_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($res);

if (!$order) {
    echo '<div class="alert alert-error">Order not found.</div>';
    exit;
}

// Fetch shipping
$ship = null;
$shipSql = 'SELECT full_name, phone_number, address, city, state FROM shipping WHERE order_id = ? LIMIT 1';
$shipStmt = mysqli_prepare($conn, $shipSql);
mysqli_stmt_bind_param($shipStmt, 'i', $order_id);
mysqli_stmt_execute($shipStmt);
$shipRes = mysqli_stmt_get_result($shipStmt);
$ship = mysqli_fetch_assoc($shipRes);

// Fetch items
$items = [];
$itemSql = "SELECT oi.product_id, oi.quantity, oi.subtotal, p.product_name, p.price
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE oi.order_id = ?";
$itemStmt = mysqli_prepare($conn, $itemSql);
mysqli_stmt_bind_param($itemStmt, 'i', $order_id);
mysqli_stmt_execute($itemStmt);
$itemRes = mysqli_stmt_get_result($itemStmt);
while ($row = mysqli_fetch_assoc($itemRes)) { $items[] = $row; }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function naira($n){ return '₦' . number_format((float)$n, 2); }

?>
<div class="section-header mb-10">
  <h2>Order #<?php echo (int)$order['order_id']; ?></h2>
</div>
<div class="dashboard-grid grid-equal gap-20">
  <div class="dashboard-section">
    <div class="section-header"><h2>Customer</h2></div>
    <p><strong><?php echo h(($order['first_name']??'') . ' ' . ($order['last_name']??'')); ?></strong></p>
    <p><?php echo h($order['email'] ?? ''); ?></p>
    <p><?php echo h($order['phone_number'] ?? ''); ?></p>
  </div>
  <div class="dashboard-section">
    <div class="section-header"><h2>Order Info</h2></div>
    <p>Date: <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></p>
    <p>Status: <span class="badge <?php echo ((string)$order['order_status']==='Completed')?'badge-success':'badge-warning'; ?>"><?php echo h($order['order_status']); ?></span></p>
    <p>Total: <strong><?php echo naira($order['total_amount']); ?></strong></p>
    <p>Payment: <?php echo h($order['payment_method'] ?? 'Transfer'); ?>
      <?php if (isset($order['payment_confirmed'])): ?>
        - <?php echo ((int)$order['payment_confirmed']===1)?'<span class="badge badge-success">Confirmed</span>':'<span class="badge badge-warning">Pending</span>'; ?>
      <?php endif; ?>
    </p>
  </div>
</div>
<div class="dashboard-section mt-15">
  <div class="section-header"><h2>Shipping</h2></div>
  <?php if ($ship): ?>
    <p><?php echo h($ship['full_name']); ?> - <?php echo h($ship['phone_number']); ?></p>
    <p><?php echo h($ship['address']); ?>, <?php echo h($ship['city']); ?>, <?php echo h($ship['state']); ?></p>
  <?php else: ?>
    <p class="muted">No shipping details.</p>
  <?php endif; ?>
</div>
<div class="dashboard-section mt-15">
  <div class="section-header"><h2>Items</h2></div>
  <?php if ($items): ?>
  <table class="data-table">
    <thead>
      <tr><th>Product</th><th>Qty</th><th>Unit</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
      <?php foreach($items as $it): ?>
      <tr>
        <td><?php echo h($it['product_name'] ?? ('#'.$it['product_id'])); ?></td>
        <td><?php echo (int)$it['quantity']; ?></td>
        <td><?php echo naira($it['price'] ?? 0); ?></td>
        <td><?php echo naira($it['subtotal'] ?? 0); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="muted">No items found.</p>
  <?php endif; ?>
</div>
<?php if (!empty($order['payment_receipt_path'])): ?>
<div class="dashboard-section mt-15 text-center">
  <div class="section-header"><h2>Receipt</h2></div>
  <a href="#" class="link receipt-preview" data-receipt="../<?php echo h($order['payment_receipt_path']); ?>" data-order-id="<?php echo (int)$order['order_id']; ?>">View receipt</a>
</div>
<?php endif; ?>
