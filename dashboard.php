<?php
require_once 'auth_check.php';
require_once '../config.php';

// Handle logout
if (isset($_GET['logout'])) {
    admin_logout();
}

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_orders,
    SUM(total_amount) as total_revenue,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_orders,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total_amount ELSE 0 END) as today_revenue
FROM orders";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get recent orders
$orders_sql = "SELECT o.*, 
    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
FROM orders o 
ORDER BY o.created_at DESC 
LIMIT 50";
$orders_result = $conn->query($orders_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - La Roseraie</title>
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
                <a href="dashboard.php" class="nav-item active">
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
            
            <div class="sidebar-footer">
                <p>Logged in as:</p>
                <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="content-header">
                <h2 class="page-title">Dashboard</h2>
                <div class="header-actions">
                    <button onclick="location.reload()" class="btn-refresh">🔄 Refresh</button>
                </div>
            </header>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo format_rupiah($stats['total_revenue']); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo $stats['today_orders']; ?></div>
                        <div class="stat-label">Today's Orders</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💵</div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo format_rupiah($stats['today_revenue']); ?></div>
                        <div class="stat-label">Today's Revenue</div>
                    </div>
                </div>
            </div>
            
            <!-- Status Summary -->
            <div class="status-summary">
                <div class="status-item">
                    <span class="status-badge pending"><?php echo $stats['pending_orders']; ?></span>
                    <span>Pending</span>
                </div>
                <div class="status-item">
                    <span class="status-badge processing"><?php echo $stats['processing_orders']; ?></span>
                    <span>Processing</span>
                </div>
                <div class="status-item">
                    <span class="status-badge completed"><?php echo $stats['completed_orders']; ?></span>
                    <span>Completed</span>
                </div>
            </div>
            
            <!-- Orders Table -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Recent Orders</h3>
                    <a href="export_excel.php" class="btn-export">📥 Export to Excel</a>
                </div>
                
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders_result->num_rows > 0): ?>
                            <?php while ($order = $orders_result->fetch_assoc()): ?>
                                <tr>
                                    <td class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($order['customer_name'] ?: 'Guest'); ?>
                                        <?php if ($order['customer_phone']): ?>
                                            <br><small><?php echo htmlspecialchars($order['customer_phone']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $order['item_count']; ?> item(s)</td>
                                    <td class="amount"><?php echo format_rupiah($order['total_amount']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $order['status']; ?>">
                                            <?php echo get_status_label($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo format_date($order['created_at']); ?></td>
                                    <td>
                                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-view">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-data">No orders yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
<?php $conn->close(); ?>