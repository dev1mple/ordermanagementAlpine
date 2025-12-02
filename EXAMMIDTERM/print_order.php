<?php
// print_order.php - Print individual order
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();
$order_id = (int)($_GET['id'] ?? 0);

if ($order_id <= 0) {
    die('Invalid order ID');
}

// Get order details
$stmt = $pdo->prepare("SELECT o.*, u.username as cashier_name 
                       FROM orders o 
                       LEFT JOIN users u ON o.cashier_id = u.id 
                       WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die('Order not found');
}

// Get order items
$stmt = $pdo->prepare("SELECT oi.*, p.name as product_name 
                       FROM order_items oi 
                       LEFT JOIN products p ON oi.product_id = p.id 
                       WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt - <?php echo htmlspecialchars($order['order_number']); ?></title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            margin: 0;
            padding: 20px;
            background: white;
        }
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        .order-info {
            margin-bottom: 20px;
        }
        .order-info p {
            margin: 5px 0;
            font-size: 14px;
        }
        .items {
            margin-bottom: 20px;
        }
        .item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .item-name {
            flex: 1;
        }
        .item-qty {
            margin: 0 10px;
        }
        .item-price {
            text-align: right;
            min-width: 60px;
        }
        .total {
            border-top: 2px solid #000;
            padding-top: 10px;
            text-align: right;
            font-weight: bold;
            font-size: 16px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            border-top: 1px solid #ccc;
            padding-top: 10px;
        }
        @media print {
            body { margin: 0; }
            .receipt { border: none; }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>dev1mple's Fine Dining</h1>
            <p>Order Receipt</p>
        </div>
        
        <div class="order-info">
            <p><strong>Order #:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Date:</strong> <?php echo date('M d, Y H:i:s', strtotime($order['date_added'])); ?></p>
            <p><strong>Cashier:</strong> <?php echo htmlspecialchars($order['cashier_name']); ?></p>
        </div>
        
        <div class="items">
            <?php foreach ($items as $item): ?>
            <div class="item">
                <span class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></span>
                <span class="item-qty"><?php echo $item['quantity']; ?>x</span>
                <span class="item-price">₱<?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="total">
            Total: ₱<?php echo number_format($order['total_amount'], 2); ?>
        </div>
        
        <div class="footer">
            <p>Thank you for your business!</p>
            <p>Generated on: <?php echo date('M d, Y H:i:s'); ?></p>
        </div>
    </div>
    
    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
