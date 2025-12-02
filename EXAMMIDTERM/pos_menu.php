<?php
// pos_menu.php - Combined POS system and customer menu
require_once 'config.php';

$pdo = getDBConnection();
$message = '';
$error = '';

// Check if user is logged in to determine interface mode
$isLoggedIn = isLoggedIn();
$isAdmin = $isLoggedIn && (isAdmin() || isSuperAdmin());

// Handle order submission (for logged-in users)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_order') {
    if (!$isAdmin) {
        $error = 'Only authorized staff can process orders';
    } else {
        $order_items = json_decode($_POST['order_items'], true);
        
        if (empty($order_items)) {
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
                
                // Insert order
                $stmt = $pdo->prepare("INSERT INTO orders (order_number, total_amount, cashier_id) VALUES (?, ?, ?)");
                $stmt->execute([$order_number, $total_amount, $_SESSION['user_id']]);
                $order_id = $pdo->lastInsertId();
                
                // Insert order items (only for real products, skip demo products)
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                foreach ($order_items as $item) {
                    // Skip demo products (they have string IDs starting with 'demo')
                    if (!is_numeric($item['product_id']) && strpos($item['product_id'], 'demo') === 0) {
                        continue;
                    }
                    $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']]);
                }
                
                $pdo->commit();
                $message = "Order #{$order_number} processed successfully! Total: " . formatCurrency($total_amount);
                
            } catch(PDOException $e) {
                $pdo->rollBack();
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get all products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY name");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no products exist, show default products for demonstration
    if (empty($products)) {
        $products = [
            [
                'id' => 'demo1',
                'name' => 'Smoky Herb-Rubbed Steak',
                'price' => 500.00,
                'image_path' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?w=500'
            ],
            [
                'id' => 'demo2',
                'name' => 'Wild Mushroom Truffle Burger',
                'price' => 150.00,
                'image_path' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=500'
            ],
            [
                'id' => 'demo3',
                'name' => 'Fire-Grilled Chicken Caesar',
                'price' => 150.00,
                'image_path' => 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?w=500'
            ],
            [
                'id' => 'demo4',
                'name' => 'Roasted Beet & Goat Cheese Salad',
                'price' => 300.00,
                'image_path' => 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=500'
            ],
            [
                'id' => 'demo5',
                'name' => 'Caramelized Onion Soup',
                'price' => 200.00,
                'image_path' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=500'
            ],
            [
                'id' => 'demo6',
                'name' => 'Thyme-Infused Lemonade',
                'price' => 150.00,
                'image_path' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=500'
            ]
        ];
        $showDemoMessage = true;
    } else {
        $showDemoMessage = false;
    }
} catch(PDOException $e) {
    // Fallback to demo products if database error
    $products = [
        [
            'id' => 'demo1',
            'name' => 'Smoky Herb-Rubbed Steak',
            'price' => 500.00,
            'image_path' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?w=500'
        ],
        [
            'id' => 'demo2',
            'name' => 'Wild Mushroom Truffle Burger',
            'price' => 150.00,
            'image_path' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=500'
        ]
    ];
    $showDemoMessage = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isAdmin ? 'POS System' : 'Menu'; ?> - dev1mple's Fine Dining</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            <?php if ($isAdmin): ?>
            background-color: #f8f9fa;
            <?php endif; ?>
        }
        .menu-item {
            border: 1px solid #ccc;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-bottom: 15px;
            <?php if ($isAdmin): ?>
            cursor: pointer;
            transition: transform 0.2s;
            <?php endif; ?>
        }
        <?php if ($isAdmin): ?>
        .menu-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        <?php endif; ?>
        .menu-item img {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .order-summary {
            border: 1px solid #ccc;
            border-radius: 10px;
            padding: 15px;
            height: 100%;
        }
        .order-summary h4 {
            margin-bottom: 20px;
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
        .navbar {
            margin-bottom: 20px;
        }
        .mode-indicator {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 1000;
        }
        .product-card {
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            border: 2px solid transparent;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: #6a8d73;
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $isAdmin ? 'index.php' : 'index.php'; ?>">
                <i class="fas fa-cash-register me-2"></i>dev1mple's Fine Dining
            </a>
            <div class="navbar-nav ms-auto">
                <?php if ($isLoggedIn): ?>
                    <span class="navbar-text me-3">
                        Welcome, <?php echo $_SESSION['username']; ?> 
                        <span class="badge bg-light text-dark"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></span>
                    </span>
                    <a class="btn btn-outline-light me-2" href="index.php">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                    <?php if ($isAdmin): ?>
                    <a class="btn btn-outline-light me-2" href="products.php">
                        <i class="fas fa-box me-1"></i>Products
                    </a>
                    <a class="btn btn-outline-light me-2" href="reports.php">
                        <i class="fas fa-chart-bar me-1"></i>Reports
                    </a>
                    <?php endif; ?>
                    <?php if (isSuperAdmin()): ?>
                    <a class="btn btn-outline-light me-2" href="users.php">
                        <i class="fas fa-users me-1"></i>Users
                    </a>
                    <?php endif; ?>
                    <a class="btn btn-outline-light" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light me-2" href="login.php">Login</a>
                    <a class="btn btn-outline-light" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Mode Indicator -->
    <?php if ($isAdmin): ?>
    <div class="mode-indicator">
        <span class="badge bg-success fs-6">
            <i class="fas fa-user-shield me-1"></i>Staff Mode
        </span>
    </div>
    <?php endif; ?>

    <div class="container">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($showDemoMessage) && $showDemoMessage && $isAdmin): ?>
            <div class="alert alert-info alert-dismissible fade show">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Demo Products:</strong> No products have been added to the system yet. These are sample products for demonstration. 
                <a href="products.php" class="alert-link">Add your own products</a> to replace these demo items.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Menu Section -->
            <div class="<?php echo $isAdmin ? 'col-md-8' : 'col-12'; ?>">
                <h2><?php echo $isAdmin ? 'POS System - Products' : 'Our Menu'; ?></h2>
                <div class="row" id="menu-items">
                    <!-- Menu items will be inserted here -->
                </div>
            </div>

            <?php if ($isAdmin): ?>
            <!-- Order Cart Section (Admin Only) -->
            <div class="col-md-4">
                <div class="order-summary">
                    <h4><i class="fas fa-shopping-cart me-2"></i>Order Cart</h4>
                    <div id="cart-items">
                        <div class="text-center text-muted">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <p>No items in cart</p>
                        </div>
                    </div>
                    
                    <div id="cart-summary" class="mt-3" style="display: none;">
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong id="cart-total">₱0.00</strong>
                        </div>
                        
                        <div class="mb-3">
                            <label for="cash-input" class="form-label">
                                <i class="fas fa-money-bill me-2"></i>Enter Amount Here
                            </label>
                            <input type="number" class="form-control" id="cash-input" placeholder="Enter cash amount..." step="0.01" min="0">
                        </div>
                        
                        <div id="payment-message" class="alert" style="display: none;"></div>
                        
                        <button type="button" class="btn btn-success w-100 mb-2" id="pay-btn" onclick="processPayment()">
                            <i class="fas fa-credit-card me-2"></i>Pay Order
                        </button>
                        
                        <form method="POST" id="order-form" style="display: none;">
                            <input type="hidden" name="action" value="process_order">
                            <input type="hidden" name="order_items" id="order_items">
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Menu data from PHP (still used by both CoreJS and Alpine examples)
        const menu = <?php echo json_encode($products); ?>;
        const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
        const orders = {};

        const menuContainer = document.getElementById("menu-items");
        const orderList = document.getElementById("cart-items");
        const totalPriceDisplay = document.getElementById("cart-total");

        // =====================
        // COREJS / ORIGINAL CODE
        // =====================

        function renderMenu() {
            menuContainer.innerHTML = '';
            
            menu.forEach(item => {
                const div = document.createElement("div");
                div.classList.add("col-md-4", "mb-3");
                
                if (isAdmin) {
                    // Admin POS interface - Better layout
                    div.innerHTML = `
                        <div class="card product-card h-100" onclick="addToCart(${JSON.stringify(item).replace(/"/g, '&quot;')})">
                            <div class="card-body text-center p-3">
                                <img src="${item.image_path}" alt="${item.name}" 
                                     class="img-fluid mb-3" style="height: 150px; object-fit: cover; border-radius: 8px;">
                                <h6 class="card-title mb-2">${item.name}</h6>
                                <p class="card-text text-primary fw-bold mb-0">₱${parseFloat(item.price).toFixed(2)}</p>
                            </div>
                        </div>
                    `;
                } else {
                    // Customer menu interface
                    div.innerHTML = `
                        <div class="card h-100">
                            <div class="card-body text-center p-3">
                                <img src="${item.image_path}" alt="${item.name}" 
                                     class="img-fluid mb-3" style="height: 150px; object-fit: cover; border-radius: 8px;">
                                <h6 class="card-title mb-2">${item.name}</h6>
                                <p class="card-text text-primary fw-bold mb-3">₱${parseFloat(item.price).toFixed(2)}</p>
                                <input type="number" class="form-control mb-2" id="qty-${item.name}" min="1" value="1">
                                <button class="btn btn-primary w-100" onclick="addToOrder('${item.name}', ${item.price})">Add to order</button>
                            </div>
                        </div>
                    `;
                }
                
                menuContainer.appendChild(div);
            });
        }

        <?php if ($isAdmin): ?>
        // Admin POS functions (COREJS)
        function addToCart(product) {
            const existingItem = cart.find(item => item.product_id === product.id);
            
            if (existingItem) {
                existingItem.quantity += 1;
                existingItem.subtotal = existingItem.quantity * existingItem.unit_price;
            } else {
                cart.push({
                    product_id: product.id,
                    name: product.name,
                    unit_price: parseFloat(product.price),
                    quantity: 1,
                    subtotal: parseFloat(product.price)
                });
            }
            
            updateCartDisplay();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cart-items');
            const cartSummary = document.getElementById('cart-summary');
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="text-center text-muted">
                        <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                        <p>No items in cart</p>
                    </div>
                `;
                cartSummary.style.display = 'none';
                return;
            }
            
            let html = '';
            let total = 0;
            
            cart.forEach((item, index) => {
                total += item.subtotal;
                html += `
                    <div class="cart-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">${item.name}</h6>
                                <small class="text-muted">₱${item.unit_price.toFixed(2)} each</small>
                            </div>
                            <div class="quantity-controls">
                                <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, -1)">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <span class="mx-2">${item.quantity}</span>
                                <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, 1)">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger ms-2" onclick="removeFromCart(${index})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="text-end">
                            <strong>₱${item.subtotal.toFixed(2)}</strong>
                        </div>
                    </div>
                `;
            });
            
            cartItems.innerHTML = html;
            document.getElementById('cart-total').textContent = `₱${total.toFixed(2)}`;
            cartSummary.style.display = 'block';
            
            // Update hidden input
            document.getElementById('order_items').value = JSON.stringify(cart);
        }

        function processPayment() {
            const cashInput = document.getElementById('cash-input');
            const totalElement = document.getElementById('cart-total');
            const messageElement = document.getElementById('payment-message');
            
            const cash = parseFloat(cashInput.value);
            const total = parseFloat(totalElement.textContent.replace('₱', ''));
            
            if (isNaN(cash) || cash <= 0) {
                showPaymentMessage('Please enter a valid amount', 'danger');
                return;
            }
            
            if (cash < total) {
                showPaymentMessage('Not enough balance. Please try again', 'danger');
                return;
            }
            
            const change = cash - total;
            showPaymentMessage(`Thanks for ordering! Here's your ₱${change.toFixed(2)} change`, 'success');
            
            // Submit the order after successful payment
            setTimeout(() => {
                document.getElementById('order-form').submit();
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

        function updateQuantity(index, change) {
            cart[index].quantity += change;
            
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            } else {
                cart[index].subtotal = cart[index].quantity * cart[index].unit_price;
            }
            
            updateCartDisplay();
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }

        function clearCart() {
            if (confirm('Are you sure you want to clear the cart?')) {
                cart = [];
                updateCartDisplay();
            }
        }

        let cart = [];
        <?php else: ?>
        // Customer menu functions (COREJS)
        function addToOrder(name, price) {
            const qtyInput = document.getElementById(`qty-${name}`);
            const qty = parseInt(qtyInput.value);
            if (!orders[name]) {
                orders[name] = { price, qty };
            } else {
                orders[name].qty += qty;
            }
            renderOrders();
        }

        function renderOrders() {
            if (!orderList) return;
            
            orderList.innerHTML = "";
            let total = 0;
            for (let item in orders) {
                const { price, qty } = orders[item];
                total += price * qty;
                const li = document.createElement("li");
                li.classList.add("list-group-item", "d-flex", "justify-content-between", "align-items-center");
                li.textContent = `${item} (x${qty})`;
                orderList.appendChild(li);
            }
            if (totalPriceDisplay) {
                totalPriceDisplay.textContent = total;
            }
        }

        function payOrder() {
            const cash = parseInt(document.getElementById("cash-input").value);
            const total = parseInt(totalPriceDisplay.textContent);
            if (isNaN(cash) || cash < total) {
                alert("Not enough balance. Please try again");
            } else {
                const change = cash - total;
                alert(`Payment accepted. Change: ₱${change}`);
                resetOrder();
            }
        }

        function resetOrder() {
            for (let key in orders) delete orders[key];
            renderOrders();
            document.getElementById("cash-input").value = "";
        }
        <?php endif; ?>

        // =====================
        // ALPINE.JS VERSIONS (for activity / comparison)
        // =====================

        // 1) Admin cart & total using Alpine.js
        // This mirrors addToCart + updateCartDisplay, but uses reactive state.
        function posCartApp() {
            return {
                cart: [],
                cash: null,
                message: '',
                messageType: '',
                get total() {
                    return this.cart.reduce((sum, i) => sum + i.subtotal, 0);
                },
                addToCart(product) {
                    const existing = this.cart.find(i => i.product_id === product.id);
                    if (existing) {
                        existing.quantity++;
                        existing.subtotal = existing.quantity * existing.unit_price;
                    } else {
                        this.cart.push({
                            product_id: product.id,
                            name: product.name,
                            unit_price: parseFloat(product.price),
                            quantity: 1,
                            subtotal: parseFloat(product.price)
                        });
                    }
                },
                changeQty(index, delta) {
                    this.cart[index].quantity += delta;
                    if (this.cart[index].quantity <= 0) {
                        this.cart.splice(index, 1);
                    } else {
                        this.cart[index].subtotal =
                            this.cart[index].quantity * this.cart[index].unit_price;
                    }
                },
                // 2) Payment validation using Alpine.js
                processPayment() {
                    if (!this.cash || this.cash <= 0) {
                        this.message = 'Please enter a valid amount';
                        this.messageType = 'danger';
                        return;
                    }
                    if (this.cash < this.total) {
                        this.message = 'Not enough balance. Please try again';
                        this.messageType = 'danger';
                        return;
                    }
                    const change = this.cash - this.total;
                    this.message = `Thanks for ordering! Here's your ₱${change.toFixed(2)} change`;
                    this.messageType = 'success';
                    setTimeout(() => this.$refs.orderForm.submit(), 2000);
                }
            };
        }

        // 3) Customer-side simple order list using Alpine.js
        function customerOrderApp() {
            return {
                orders: {},
                get total() {
                    return Object.values(this.orders)
                        .reduce((sum, o) => sum + o.price * o.qty, 0);
                },
                addToOrder(name, price, qty) {
                    if (!qty || qty <= 0) return;
                    if (!this.orders[name]) {
                        this.orders[name] = { price, qty };
                    } else {
                        this.orders[name].qty += qty;
                    }
                }
            };
        }

        // Initialize original CoreJS version (used by the running app)
        renderMenu();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
