<?php
require_once '../config/db_connect.php';
require_once 'includes/auth.php';
enforce_roles(['admin','manager','staff']);

// Ensure messages table exists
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

// Filters
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'all'; // all|unread|read
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

// Build dynamic query for root messages (inbox)
$conditions = ["m.parent_id IS NULL"];
$params = [];
$types = '';

if ($status === 'unread') {
	$conditions[] = "m.read_at IS NULL";
} elseif ($status === 'read') {
	$conditions[] = "m.read_at IS NOT NULL";
}

if ($q !== '') {
	$conditions[] = "(m.subject LIKE ? OR m.body LIKE ? OR m.guest_name LIKE ? OR m.guest_email LIKE ? OR CONCAT_WS(' ', c.first_name, c.last_name) LIKE ?)";
	$like = '%' . $q . '%';
	$params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
	$types .= 'sssss';
}

// Basic date validation (YYYY-MM-DD)
if ($date_from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
	$conditions[] = "m.created_at >= ?";
	$params[] = $date_from . ' 00:00:00';
	$types .= 's';
}
if ($date_to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
	$conditions[] = "m.created_at <= ?";
	$params[] = $date_to . ' 23:59:59';
	$types .= 's';
}

$where = 'WHERE ' . implode(' AND ', $conditions);
$threads_sql = "SELECT m.*, c.first_name, c.last_name
	FROM messages m
	LEFT JOIN customers c ON m.customer_id = c.customer_id
	$where
	ORDER BY m.created_at DESC";

if ($types !== '') {
	$stmtThreads = mysqli_prepare($conn, $threads_sql);
	// Use call_user_func_array with references for mysqli bind_param
	$bindParams = array_merge([$types], $params);
	$tmp = [];
	foreach ($bindParams as $k => $v) { $tmp[$k] = &$bindParams[$k]; }
	call_user_func_array([$stmtThreads, 'bind_param'], $tmp);
	mysqli_stmt_execute($stmtThreads);
	$threads_res = mysqli_stmt_get_result($stmtThreads);
} else {
	$threads_res = mysqli_query($conn, $threads_sql);
}

// View a specific thread
$view_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$thread = null; $replies = null;
if ($view_id > 0) {
	$thread_sql = "SELECT m.*, c.first_name, c.last_name FROM messages m LEFT JOIN customers c ON m.customer_id=c.customer_id WHERE m.message_id = ?";
	$stmt = mysqli_prepare($conn, $thread_sql);
	mysqli_stmt_bind_param($stmt, 'i', $view_id);
	mysqli_stmt_execute($stmt);
	$thread = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

	// Mark thread as read
	@mysqli_query($conn, "UPDATE messages SET read_at = NOW() WHERE message_id = ".(int)$view_id." AND read_at IS NULL");

	// Fetch replies
	$replies_sql = "SELECT m.*, s.username AS staff_name, c.first_name, c.last_name
		FROM messages m
		LEFT JOIN staff s ON m.staff_id = s.staff_id
		LEFT JOIN customers c ON m.customer_id = c.customer_id
		WHERE m.parent_id = ? ORDER BY m.created_at ASC";
	$stmt2 = mysqli_prepare($conn, $replies_sql);
	mysqli_stmt_bind_param($stmt2, 'i', $view_id);
	mysqli_stmt_execute($stmt2);
	$replies = mysqli_stmt_get_result($stmt2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Messages - Bethel Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
	<div class="admin-wrapper">
		<?php include 'includes/sidebar.php'; ?>
		<div class="admin-content">
			<?php include 'includes/header.php'; ?>
			<div class="content-wrapper">
				<div class="page-header">
					<h1>Messages</h1>
					<p class="muted">View only. Replies are disabled on the web.</p>
				</div>

				<div class="dashboard-grid">
					<div class="dashboard-section">
						<div class="section-header" style="align-items:center; gap: 10px;">
							<h2>Inbox</h2>
							<?php $filtersActive = ($q !== '' || $status !== 'all' || $date_from !== '' || $date_to !== ''); ?>
							<button type="button" class="btn btn-secondary btn-sm" id="toggleFiltersBtn">
								<?php echo $filtersActive ? 'Hide Filters' : 'Show Filters'; ?>
							</button>
						</div>
						<div id="filtersContainer" class="mb-10" <?php echo $filtersActive ? '' : 'style="display:none;"'; ?>>
						<form method="get" action="messages.php">
							<div class="form-group">
								<label for="q" class="muted">Search</label>
								<input type="text" id="q" name="q" placeholder="Search name, email, subject, message" value="<?php echo htmlspecialchars($q); ?>">
							</div>
							<div class="grid-equal" style="display:grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
								<div class="form-group">
									<label for="status" class="muted">Status</label>
									<select id="status" name="status">
										<option value="all" <?php echo $status==='all'?'selected':''; ?>>All</option>
										<option value="unread" <?php echo $status==='unread'?'selected':''; ?>>Unread</option>
										<option value="read" <?php echo $status==='read'?'selected':''; ?>>Read</option>
									</select>
								</div>
								<div class="form-group">
									<label for="date_from" class="muted">From</label>
									<input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
								</div>
								<div class="form-group">
									<label for="date_to" class="muted">To</label>
									<input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
								</div>
							</div>
							<div class="form-actions">
								<button type="submit" class="btn btn-primary">Apply</button>
								<a href="messages.php" class="btn btn-secondary">Reset</a>
							</div>
						</form>
						</div>
						<div class="table-container">
							<table class="data-table">
								<thead>
									<tr><th>From</th><th>Subject</th><th>Received</th><th>Status</th><th>Action</th></tr>
								</thead>
								<tbody>
									<?php if ($threads_res && mysqli_num_rows($threads_res) > 0): while ($t = mysqli_fetch_assoc($threads_res)): ?>
										<tr>
											<td>
												<?php if (!empty($t['customer_id'])): ?>
													<?php echo htmlspecialchars(($t['first_name'] ?? 'Customer') . ' ' . ($t['last_name'] ?? '')); ?>
												<?php else: ?>
													<?php echo htmlspecialchars($t['guest_name'] ?? 'Guest'); ?>
												<?php endif; ?>
												<div class="muted"><?php echo htmlspecialchars($t['guest_email'] ?? ''); ?></div>
											</td>
											<td><?php echo htmlspecialchars($t['subject'] ?? '(No subject)'); ?></td>
											<td><?php echo date('M j, Y g:i A', strtotime($t['created_at'])); ?></td>
											<td>
												<?php if (empty($t['read_at'])): ?>
													<span class="badge badge-warning">Unread</span>
												<?php else: ?>
													<span class="badge badge-success">Read</span>
												<?php endif; ?>
											</td>
											<td><a class="btn btn-sm btn-secondary" href="messages.php?id=<?php echo (int)$t['message_id']; ?>">Open</a></td>
										</tr>
									<?php endwhile; else: ?>
										<tr><td colspan="5" class="muted">No messages yet.</td></tr>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>

					<div class="dashboard-section">
						<div class="section-header"><h2>Conversation</h2></div>
						<?php if ($thread): ?>
							<div class="mb-3">
								<div><strong>Subject:</strong> <?php echo htmlspecialchars($thread['subject'] ?? '(No subject)'); ?></div>
								<div class="muted">Started: <?php echo date('M j, Y g:i A', strtotime($thread['created_at'])); ?></div>
							</div>
							<div class="table-container" style="max-height: 50vh;">
								<table class="data-table">
									<tbody>
										<tr>
											<td>
												<strong><?php echo $thread['sender_type'] === 'staff' ? 'Staff' : 'Customer/Guest'; ?>:</strong>
												<div class="mt-10"><?php echo nl2br(htmlspecialchars($thread['body'])); ?></div>
											</td>
										</tr>
										<?php if ($replies): while ($r = mysqli_fetch_assoc($replies)): ?>
											<tr>
												<td>
													<strong><?php echo $r['sender_type'] === 'staff' ? 'Staff' : 'Customer/Guest'; ?>:</strong>
													<div class="mt-10"><?php echo nl2br(htmlspecialchars($r['body'])); ?></div>
													<div class="muted"><?php echo date('M j, Y g:i A', strtotime($r['created_at'])); ?></div>
												</td>
											</tr>
										<?php endwhile; endif; ?>
									</tbody>
								</table>
							</div>

							<div class="alert alert-warning mt-10">Web replies are disabled. Please respond via your support email or phone.</div>
						<?php else: ?>
							<p class="muted">Select a message from the inbox to view details.</p>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
				<script src="../assets/js/admin.js"></script>
				<script>
				(function(){
					const btn = document.getElementById('toggleFiltersBtn');
					const cont = document.getElementById('filtersContainer');
					if (!btn || !cont) return;
					function sync(){ btn.textContent = (cont.style.display === 'none' || getComputedStyle(cont).display === 'none') ? 'Show Filters' : 'Hide Filters'; }
					sync();
					btn.addEventListener('click', function(){
						const isHidden = (cont.style.display === 'none' || getComputedStyle(cont).display === 'none');
						cont.style.display = isHidden ? 'block' : 'none';
						sync();
					});
				})();
				</script>
</body>
</html>
