<?php
// guest_order.php - Guest ordering system
require_once 'config.php';

$pdo = getDBConnection();
$message = '';
$error = '';

// Handle guest order submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_guest_order') {
    $customer_name = sanitizeInput($_POST['customer_name']);
    $order_items = json_decode($_POST['order_items'], true);
    
    if (empty($customer_name)) {
        $error = 'Please enter your name';
    } elseif (empty($order_items)) {
        $error = 'No items in the order';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Generate order number
            $order_number = generateOrderNumber();
            
            // Calculate total
            $total_amount = 0;
            foreach ($order_items as $item) {
                $total_amount += $item['subtotal'];
            }
            
            // Insert guest order
            $stmt = $pdo->prepare("INSERT INTO orders (order_number, total_amount, customer_name, is_guest_order, status) VALUES (?, ?, ?, TRUE, 'pending')");
            $stmt->execute([$order_number, $total_amount, $customer_name]);
            $order_id = $pdo->lastInsertId();
            
            // Insert order items
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($order_items as $item) {
                if (!is_numeric($item['product_id']) && strpos($item['product_id'], 'demo') === 0) {
                    continue;
                }
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']]);
            }
            
            $pdo->commit();
            $message = "Order #{$order_number} submitted successfully! We'll prepare your order, " . htmlspecialchars($customer_name) . ".";
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get all products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($products)) {
        $products = [
            ['id' => 'demo1', 'name' => 'Smoky Herb-Rubbed Steak', 'price' => 500.00, 'image_path' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?w=500'],
            ['id' => 'demo2', 'name' => 'Wild Mushroom Truffle Burger', 'price' => 150.00, 'image_path' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=500'],
            ['id' => 'demo3', 'name' => 'Fire-Grilled Chicken Caesar', 'price' => 150.00, 'image_path' => 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?w=500'],
        ];
    }
} catch(PDOException $e) {
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Now - dev1mple's Fine Dining</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .product-card {
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            border: 2px solid transparent;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: #6a8d73;
        }
        .product-card img {
            height: 200px;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
        }
        .order-summary {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 20px;
        }
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .quantity-btn {
            width: 30px;
            height: 30px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cart-empty {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .checkout-section {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <header class="text-center py-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <h1>dev1mple's Fine Dining</h1>
        <p>A Nature-Inspired Café and Grill</p>
    </header>
    
    <nav class="text-center py-2 mb-4">
        <a href="index.php" class="btn btn-link">Home</a>
        <a href="pos_menu.php" class="btn btn-link">Menu</a>
        <a href="login.php" class="btn btn-link">Login (Staff)</a>
    </nav>

    <div class="container mt-4">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-lg-8">
                <h2 class="mb-4"><i class="fas fa-utensils me-2"></i>Our Menu</h2>
                <div class="row" id="product-list">
                    <?php foreach ($products as $product): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card product-card" onclick="addToCart(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                            <img src="<?php echo htmlspecialchars($product['image_path'] ? $product['image_path'] : 'https://images.unsplash.com/photo-1600891964092-4316c288032e?w=500'); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text">
                                    <span class="text-primary fw-bold fs-5"><?php echo formatCurrency($product['price']); ?></span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="order-summary">
                    <h4><i class="fas fa-shopping-cart me-2"></i>Your Order</h4>
                    <div id="cart-items">
                        <div class="cart-empty">
                            <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                            <p>No items yet. Click on menu items to add them to your cart!</p>
                        </div>
                    </div>
                    
                    <div id="cart-summary" style="display:none;">
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong class="fs-5">Total:</strong>
                            <strong class="fs-5 text-primary" id="total-amount">₱0.00</strong>
                        </div>
                    </div>
                    
                    <div class="checkout-section" id="checkout-form" style="display:none;">
                        <label for="customer_name" class="form-label">
                            <i class="fas fa-user me-2"></i>Your Name
                        </label>
                        <input type="text" class="form-control mb-3" id="customer_name" placeholder="Enter your name" required>
                        
                        <label for="cash-input" class="form-label">
                            <i class="fas fa-money-bill me-2"></i>Payment Amount
                        </label>
                        <input type="number" class="form-control" id="cash-input" placeholder="Enter cash amount..." step="0.01" min="0">
                        
                        <div id="payment-message" class="alert mt-2" style="display: none;"></div>
                        
                        <button class="btn btn-success btn-lg w-100 mt-3" onclick="submitGuestOrder()">
                            <i class="fas fa-check me-2"></i>Submit Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];
        
        function addToCart(product) {
            const existingItem = cart.find(item => item.product_id == product.id);
            
            if (existingItem) {
                existingItem.quantity++;
                existingItem.subtotal = existingItem.unit_price * existingItem.quantity;
            } else {
                cart.push({
                    product_id: product.id,
                    product_name: product.name,
                    unit_price: parseFloat(product.price),
                    quantity: 1,
                    subtotal: parseFloat(product.price)
                });
            }
            
            updateCartDisplay();
        }
        
        function updateQuantity(index, change) {
            const item = cart[index];
            item.quantity += change;
            
            if (item.quantity < 1) {
                cart.splice(index, 1);
            } else {
                item.subtotal = item.unit_price * item.quantity;
            }
            
            updateCartDisplay();
        }
        
        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }
        
        function updateCartDisplay() {
            const cartItems = document.getElementById('cart-items');
            const cartSummary = document.getElementById('cart-summary');
            const checkoutForm = document.getElementById('checkout-form');
            const totalAmount = document.getElementById('total-amount');
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                        <p>No items yet. Click on menu items to add them to your cart!</p>
                    </div>
                `;
                cartSummary.style.display = 'none';
                checkoutForm.style.display = 'none';
            } else {
                let html = '';
                let total = 0;
                
                cart.forEach((item, index) => {
                    html += `
                        <div class="cart-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="flex-grow-1">
                                    <strong>${item.product_name}</strong><br>
                                    <small class="text-muted">₱${item.unit_price.toFixed(2)} each</small>
                                </div>
                                <div class="text-end">
                                    <div class="quantity-controls mb-2">
                                        <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, -1)">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <span class="mx-2">${item.quantity}</span>
                                        <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, 1)">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    <div class="fw-bold">₱${item.subtotal.toFixed(2)}</div>
                                    <button class="btn btn-sm btn-danger mt-1" onclick="removeFromCart(${index})">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    total += item.subtotal;
                });
                
                cartItems.innerHTML = html;
                totalAmount.textContent = '₱' + total.toFixed(2);
                cartSummary.style.display = 'block';
                checkoutForm.style.display = 'block';
            }
        }
        
        function submitGuestOrder() {
            const customerName = document.getElementById('customer_name').value.trim();
            const cashInput = document.getElementById('cash-input');
            const totalAmount = document.getElementById('total-amount');
            const messageElement = document.getElementById('payment-message');
            
            if (!customerName) {
                showPaymentMessage('Please enter your name', 'danger');
                document.getElementById('customer_name').focus();
                return;
            }
            
            if (cart.length === 0) {
                showPaymentMessage('Please add items to your cart', 'danger');
                return;
            }
            
            // Get total amount
            const total = parseFloat(totalAmount.textContent.replace('₱', ''));
            const cash = parseFloat(cashInput.value);
            
            if (isNaN(cash) || cash <= 0) {
                showPaymentMessage('Please enter a valid payment amount', 'danger');
                cashInput.focus();
                return;
            }
            
            if (cash < total) {
                const shortage = total - cash;
                showPaymentMessage(`Insufficient amount. Still need ₱${shortage.toFixed(2)}`, 'danger');
                cashInput.focus();
                return;
            }
            
            // Calculate change
            const change = cash - total;
            showPaymentMessage(`Payment received! Change: ₱${change.toFixed(2)}`, 'success');
            
            // Submit order after showing message
            setTimeout(() => {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'submit_guest_order';
                
                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = 'customer_name';
                nameInput.value = customerName;
                
                const itemsInput = document.createElement('input');
                itemsInput.type = 'hidden';
                itemsInput.name = 'order_items';
                itemsInput.value = JSON.stringify(cart);
                
                form.appendChild(actionInput);
                form.appendChild(nameInput);
                form.appendChild(itemsInput);
                
                document.body.appendChild(form);
                form.submit();
            }, 2000);
        }
        
        function showPaymentMessage(message, type) {
            const messageElement = document.getElementById('payment-message');
            messageElement.className = `alert alert-${type}`;
            messageElement.textContent = message;
            messageElement.style.display = 'block';
            
            // Scroll to message
            messageElement.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
</body>
</html>

