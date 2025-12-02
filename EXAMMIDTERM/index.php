<?php
// index.php - Restaurant homepage
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?php if (isLoggedIn() && (isAdmin() || isSuperAdmin())): ?>
    <title>Dashboard - POS System</title>
  <?php else: ?>
    <title>dev1mple's Fine Dining | Nature-Themed Café</title>
  <?php endif; ?>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
  <?php if (isLoggedIn() && (isAdmin() || isSuperAdmin())): ?>
    <!-- Admin Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-store me-2"></i>dev1mple's Fine Dining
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
  <?php else: ?>
    <!-- Public Navigation -->
    <header>
      <h1>dev1mple's Fine Dining</h1>
      <p>A Nature-Inspired Café and Grill</p>
    </header>
    <nav>
      <a href="#home">Home</a>
      <a href="#menu">Menu</a>
      <a href="guest_order.php">Order Now</a>
      <?php if (isLoggedIn()): ?>
        <a href="pos_menu.php">POS System</a>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>

  <?php if (isLoggedIn() && (isAdmin() || isSuperAdmin())): ?>
    <!-- Admin Sidebar Navigation -->
    <div class="container mt-4">
      <div class="row">
        <div class="col-md-3">
          <div class="card">
            <div class="card-header">
              <h5><i class="fas fa-bars me-2"></i>Navigation</h5>
            </div>
            <div class="card-body p-0">
              <div class="list-group list-group-flush">
                <a href="index.php" class="list-group-item list-group-item-action active">
                  <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
                <a href="pos_menu.php" class="list-group-item list-group-item-action">
                  <i class="fas fa-shopping-cart me-2"></i>Point of Sale
                </a>
                <a href="products.php" class="list-group-item list-group-item-action">
                  <i class="fas fa-box me-2"></i>Products
                </a>
                <a href="reports.php" class="list-group-item list-group-item-action">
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
  <?php endif; ?>

  <?php if (isLoggedIn() && (isAdmin() || isSuperAdmin())): ?>
    <!-- Admin Dashboard Content -->
    <?php
    try {
      $pdo = getDBConnection();
      
      // Get statistics
      $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
      $totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
      $totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
      $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    } catch(PDOException $e) {
      $totalProducts = 0;
      $totalOrders = 0;
      $totalRevenue = 0;
      $totalUsers = 0;
    }
    ?>
    
    <div class="row mb-4">
      <div class="col-md-3 mb-3">
        <div class="card text-white bg-primary">
          <div class="card-body">
            <h5 class="card-title"><i class="fas fa-box me-2"></i>Products</h5>
            <h2><?php echo $totalProducts; ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card text-white bg-success">
          <div class="card-body">
            <h5 class="card-title"><i class="fas fa-shopping-cart me-2"></i>Total Orders</h5>
            <h2><?php echo $totalOrders; ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card text-white bg-info">
          <div class="card-body">
            <h5 class="card-title"><i class="fas fa-money-bill-wave me-2"></i>Revenue</h5>
            <h2><?php echo formatCurrency($totalRevenue); ?></h2>
          </div>
        </div>
      </div>
      <div class="col-md-3 mb-3">
        <div class="card text-white bg-warning">
          <div class="card-body">
            <h5 class="card-title"><i class="fas fa-users me-2"></i>Users</h5>
            <h2><?php echo $totalUsers; ?></h2>
          </div>
        </div>
      </div>
    </div>
    
    <div class="card">
      <div class="card-header">
        <h5><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h5>
      </div>
      <div class="card-body">
        <h3>Welcome to POS System Dashboard</h3>
        <p>Manage your restaurant operations from this central dashboard.</p>
        
        <div class="row mt-4">
          <div class="col-md-6">
            <h5>Quick Actions</h5>
            <div class="list-group">
              <a href="pos_menu.php" class="list-group-item list-group-item-action">
                <i class="fas fa-shopping-cart me-2"></i>Create New Order
              </a>
              <a href="products.php" class="list-group-item list-group-item-action">
                <i class="fas fa-box me-2"></i>Manage Products
              </a>
              <a href="reports.php" class="list-group-item list-group-item-action">
                <i class="fas fa-chart-bar me-2"></i>View Reports
              </a>
              <?php if (isSuperAdmin()): ?>
              <a href="users.php" class="list-group-item list-group-item-action">
                <i class="fas fa-users me-2"></i>Manage Users
              </a>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-6">
            <h5>Recent Activity</h5>
            <p class="text-muted">Activity feed will be displayed here.</p>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <!-- Public Restaurant Content -->
    <section id="home" class="section">
      <h2>Welcome to dev1mple's Fine Dining</h2>
      <p>We are a rustic café and grill where nature meets comfort food. Known for our eco-conscious philosophy and open-grill flavors, dev1mple's Fine Dining has become a sanctuary for food lovers and earth-lovers alike.</p>
      <h3>Our Story</h3>
      <p>Founded in 2018 by chefs Dave and Daniel, dev1mple's Fine Dining was born from a passion for fresh ingredients and cozy atmospheres. We've grown into a beloved dining space with our live plant decor, handcrafted menu, and commitment to sustainable sourcing.</p>
      <h3>What Sets Us Apart</h3>
      <ul>
        <li>Live botanical walls and rustic decor</li>
        <li>Farm-to-table dishes using organic ingredients</li>
        <li>Signature drinks with homegrown herbs</li>
      </ul>
    </section>

    <section id="menu" class="section">
      <h2>Our Menu</h2>
      <div class="menu-items">
        <?php
        try {
          $pdo = getDBConnection();
          $stmt = $pdo->query("SELECT * FROM products ORDER BY date_added DESC");
          $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
          
          if (!empty($products)):
            foreach ($products as $product):
        ?>
          <div class="menu-item">
            <?php if ($product['image_path']): ?>
              <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php else: ?>
              <img src="https://images.unsplash.com/photo-1600891964092-4316c288032e?w=500" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php endif; ?>
            <div class="menu-content">
              <h3><?php echo htmlspecialchars($product['name']); ?></h3>
              <p>Fresh and delicious menu item from our kitchen.</p>
              <p class="price"><?php echo formatCurrency($product['price']); ?></p>
            </div>
          </div>
        <?php 
            endforeach;
          else:
        ?>
          <div class="menu-item text-center" style="grid-column: 1 / -1; padding: 40px;">
            <h3>Menu Coming Soon</h3>
            <p class="text-muted">We're working on adding delicious items to our menu. Please check back soon!</p>
          </div>
        <?php
          endif;
        } catch(PDOException $e) {
        ?>
          <div class="menu-item text-center" style="grid-column: 1 / -1; padding: 40px;">
            <h3>Unable to Load Menu</h3>
            <p class="text-muted">We're experiencing technical difficulties. Please try again later.</p>
          </div>
        <?php
        }
        ?>
      </div>
      <div class="text-center">
        <a href="guest_order.php" class="order-now-btn text-decoration-none">Order Now</a>
      </div>
    </section>
  <?php endif; ?>

  <?php if (isLoggedIn() && (isAdmin() || isSuperAdmin())): ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>