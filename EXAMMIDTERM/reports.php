<?php
// reports.php - Reports with date filtering and PDF generation
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();

// Handle PDF generation
if (isset($_GET['action']) && $_GET['action'] === 'generate_pdf') {
    $date_start = $_GET['date_start'] ?? '';
    $date_end = $_GET['date_end'] ?? '';
    
    // Generate PDF
    require_once 'generate_pdf.php';
    exit();
}

// Get filter parameters
$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';

// Build query with date filters
$whereClause = '';
$params = [];

if (!empty($date_start) && !empty($date_end)) {
    $whereClause = "WHERE DATE(o.date_added) BETWEEN ? AND ?";
    $params = [$date_start, $date_end];
} elseif (!empty($date_start)) {
    $whereClause = "WHERE DATE(o.date_added) >= ?";
    $params = [$date_start];
} elseif (!empty($date_end)) {
    $whereClause = "WHERE DATE(o.date_added) <= ?";
    $params = [$date_end];
}

// Get orders with details
$sql = "SELECT o.*, 
               COALESCE(u.username, o.customer_name, 'Guest') as cashier_name,
               CASE WHEN o.is_guest_order = 1 THEN o.customer_name ELSE NULL END as customer_name
        FROM orders o 
        LEFT JOIN users u ON o.cashier_id = u.id 
        {$whereClause}
        ORDER BY o.date_added DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total sales
$totalSales = 0;
foreach ($orders as $order) {
    $totalSales += $order['total_amount'];
}

// Get order items for each order
$orderDetails = [];
foreach ($orders as $order) {
    $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name 
                          FROM order_items oi 
                          LEFT JOIN products p ON oi.product_id = p.id 
                          WHERE oi.order_id = ?");
    $stmt->execute([$order['id']]);
    $orderDetails[$order['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - POS System</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cash-register me-2"></i>POS System
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <?php echo $_SESSION['username']; ?> 
                    <span class="badge bg-light text-dark"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></span>
                </span>
                <a class="btn btn-outline-light" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bars me-2"></i>Navigation</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="index.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                            <a href="pos_menu.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-shopping-cart me-2"></i>Point of Sale
                            </a>
                            <a href="products.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-box me-2"></i>Products
                            </a>
                            <a href="reports.php" class="list-group-item list-group-item-action active">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a>
                            <?php if (isSuperAdmin()): ?>
                            <a href="users.php" class="list-group-item list-group-item-action">
                                <i class="fas fa-users me-2"></i>User Management
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Transaction Reports</h2>
                    <div>
                        <a href="?action=generate_pdf&date_start=<?php echo urlencode($date_start); ?>&date_end=<?php echo urlencode($date_end); ?>" 
                           class="btn btn-danger">
                            <i class="fas fa-file-pdf me-2"></i>Generate PDF
                        </a>
                    </div>
                </div>
                
                <!-- Date Filter Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-filter me-2"></i>Filter by Date</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="date_start" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="date_start" name="date_start" 
                                       value="<?php echo htmlspecialchars($date_start); ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="date_end" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="date_end" name="date_end" 
                                       value="<?php echo htmlspecialchars($date_end); ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
                                <a href="reports.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Card -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo count($orders); ?></h4>
                                        <p class="mb-0">Total Orders</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-shopping-cart fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo formatCurrency($totalSales); ?></h4>
                                        <p class="mb-0">Total Sales</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dollar-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Orders Table -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list me-2"></i>Transaction History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Customer/Staff</th>
                                        <th>Type</th>
                                        <th>Items</th>
                                        <th>Total Amount</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($order['date_added'])); ?></td>
                                        <td><?php echo htmlspecialchars($order['cashier_name']); ?></td>
                                        <td>
                                            <?php if (!empty($order['is_guest_order']) && $order['is_guest_order']): ?>
                                                <span class="badge bg-info">Guest Order</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Staff Order</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#orderDetailsModal"
                                                    onclick="showOrderDetails(<?php echo htmlspecialchars(json_encode($orderDetails[$order['id']])); ?>)">
                                                <i class="fas fa-eye"></i> View Items
                                            </button>
                                        </td>
                                        <td><?php echo formatCurrency($order['total_amount']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="printOrder(<?php echo $order['id']; ?>)">
                                                <i class="fas fa-print"></i> Print
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2"></i>
                                            <p>No transactions found for the selected date range.</p>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($orders)): ?>
                                <tfoot>
                                    <tr class="table-success">
                                        <th colspan="5" class="text-end">Total Sales:</th>
                                        <th><?php echo formatCurrency($totalSales); ?></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="order-details-content">
                        <!-- Order details will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showOrderDetails(items) {
            let html = '<div class="table-responsive"><table class="table table-sm">';
            html += '<thead><tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th></tr></thead>';
            html += '<tbody>';
            
            items.forEach(item => {
                html += `<tr>
                    <td>${item.product_name}</td>
                    <td>${item.quantity}</td>
                    <td>₱${parseFloat(item.unit_price).toFixed(2)}</td>
                    <td>₱${parseFloat(item.subtotal).toFixed(2)}</td>
                </tr>`;
            });
            
            html += '</tbody></table></div>';
            document.getElementById('order-details-content').innerHTML = html;
        }
        
        function printOrder(orderId) {
            window.open(`print_order.php?id=${orderId}`, '_blank');
        }
    </script>
</body>
</html>
