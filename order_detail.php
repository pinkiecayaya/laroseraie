<?php
require_once 'auth_check.php';
require_once '../config.php';

// Get order ID
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = sanitize_input($_POST['status']);
    
    $update_sql = "UPDATE orders SET status = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("si", $new_status, $order_id);
    
    if ($update_stmt->execute()) {
        $success = "Order status updated successfully!";
    } else {
        $error = "Failed to update status.";
    }
    $update_stmt->close();
}

// Get order details
$order_sql = "SELECT * FROM orders WHERE id = ?";
$order_stmt = $conn->prepare($order_sql);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header('Location: dashboard.php');
    exit;
}

$order = $order_result->fetch_assoc();
$order_stmt->close();

// Get order items
$items_sql = "SELECT * FROM order_items WHERE order_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Detail - <?php echo htmlspecialchars($order['order_number']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1 class="sidebar-title">La Roseraie</h1>
                <p class="sidebar-subtitle">Admin Panel</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span>
                    Dashboard
                </a>
                <a href="export_excel.php" class="nav-item">
                    <span class="nav-icon">📥</span>
                    Export to Excel
                </a>
                <a href="?logout=1" class="nav-item logout">
                    <span class="nav-icon">🚪</span>
                    Logout
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="detail-container">
                <?php if ($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Header -->
                <div class="detail-header">
                    <div>
                        <h2 class="detail-title">Order Details</h2>
                        <p class="detail-subtitle">Order #<?php echo htmlspecialchars($order['order_number']); ?></p>
                    </div>
                    <div class="detail-actions">
                        <a href="dashboard.php" class="btn-back">← Back</a>
                    </div>
                </div>
                
                <!-- Order Information -->
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">Customer Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['customer_name'] ?: 'Guest'); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['customer_phone'] ?: '-'); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['customer_email'] ?: '-'); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Order Date</div>
                        <div class="info-value"><?php echo format_date($order['created_at']); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $order['status']; ?>">
                                <?php echo get_status_label($order['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Payment Method</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                    </div>
                </div>
                
                <!-- Delivery Address -->
                <div class="info-card" style="margin-bottom: 30px;">
                    <div class="info-label">Delivery Address</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></div>
                </div>
                
                <?php if ($order['notes']): ?>
                    <div class="info-card" style="margin-bottom: 30px;">
                        <div class="info-label">Notes</div>
                        <div class="info-value"><?php echo nl2br(htmlspecialchars($order['notes'])); ?></div>
                    </div>
                <?php endif; ?>
                
                <!-- Order Items -->
                <h3 style="color: #ff69b4; margin-bottom: 15px;">Order Items</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Flower Name</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $items_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['flower_name']); ?></td>
                                <td><?php echo format_rupiah($item['price']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo format_rupiah($item['subtotal']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                        <tr class="total-row">
                            <td colspan="3">Total Amount</td>
                            <td><?php echo format_rupiah($order['total_amount']); ?></td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Update Status Form -->
                <div class="status-form">
                    <h3 style="color: #ff69b4; margin-bottom: 15px;">Update Order Status</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_status" class="btn-update">Update Status</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php 
$items_stmt->close();
$conn->close(); 
?>