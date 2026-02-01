<?php
require_once 'auth_check.php';
require_once '../config.php';

// Handle export
if (isset($_GET['export'])) {
    // Get all orders with items
    $export_sql = "SELECT 
        o.order_number,
        o.customer_name,
        o.customer_phone,
        o.customer_email,
        o.delivery_address,
        o.total_amount,
        o.status,
        o.payment_method,
        o.created_at,
        GROUP_CONCAT(CONCAT(oi.flower_name, ' (', oi.quantity, ' x ', oi.price, ')') SEPARATOR '; ') as items
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.id
    GROUP BY o.id
    ORDER BY o.created_at DESC";
    
    $export_result = $conn->query($export_sql);
    
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="LaRoseraie_Orders_' . date('Y-m-d_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output Excel content
    echo "<table border='1'>";
    echo "<thead>";
    echo "<tr style='background-color: #ff69b4; color: white; font-weight: bold;'>";
    echo "<th>Order Number</th>";
    echo "<th>Customer Name</th>";
    echo "<th>Phone</th>";
    echo "<th>Email</th>";
    echo "<th>Delivery Address</th>";
    echo "<th>Items</th>";
    echo "<th>Total Amount</th>";
    echo "<th>Status</th>";
    echo "<th>Payment Method</th>";
    echo "<th>Order Date</th>";
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";
    
    while ($row = $export_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['order_number']) . "</td>";
        echo "<td>" . htmlspecialchars($row['customer_name'] ?: 'Guest') . "</td>";
        echo "<td>" . htmlspecialchars($row['customer_phone'] ?: '-') . "</td>";
        echo "<td>" . htmlspecialchars($row['customer_email'] ?: '-') . "</td>";
        echo "<td>" . htmlspecialchars($row['delivery_address']) . "</td>";
        echo "<td>" . htmlspecialchars($row['items']) . "</td>";
        echo "<td>Rp " . number_format($row['total_amount'], 0, ',', '.') . "</td>";
        echo "<td>" . ucfirst($row['status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['payment_method']) . "</td>";
        echo "<td>" . date('d/m/Y H:i', strtotime($row['created_at'])) . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody>";
    echo "</table>";
    
    $conn->close();
    exit;
}

// Get orders count
$count_sql = "SELECT COUNT(*) as total FROM orders";
$count_result = $conn->query($count_sql);
$count = $count_result->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export to Excel - La Roseraie</title>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .export-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .export-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }
        
        .export-title {
            color: #ff69b4;
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .export-description {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .export-stats {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .export-stats-value {
            font-size: 3rem;
            color: #ff69b4;
            font-weight: 700;
        }
        
        .export-stats-label {
            color: #666;
            font-size: 1rem;
        }
        
        .btn-download {
            background: #28a745;
            color: white;
            padding: 15px 40px;
            border-radius: 15px;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-download:hover {
            background: #218838;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            margin-top: 15px;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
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
                <a href="export_excel.php" class="nav-item active">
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
            <div class="export-container">
                <div class="export-icon">📊</div>
                <h2 class="export-title">Export Orders to Excel</h2>
                <p class="export-description">
                    Download all order data in Excel format (.xls) for easy analysis, reporting, or archiving.
                    The file includes order details, customer information, items, and payment status.
                </p>
                
                <div class="export-stats">
                    <div class="export-stats-value"><?php echo $count; ?></div>
                    <div class="export-stats-label">Total Orders Available</div>
                </div>
                
                <?php if ($count > 0): ?>
                    <a href="export_excel.php?export=1" class="btn-download">
                        📥 Download Excel File
                    </a>
                <?php else: ?>
                    <p style="color: #999; font-style: italic;">No orders to export yet.</p>
                <?php endif; ?>
                
                <br>
                <a href="dashboard.php" class="btn-secondary">← Back to Dashboard</a>
            </div>
        </main>
    </div>
</body>
</html>
<?php $conn->close(); ?>