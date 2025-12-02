<?php
// register.php - Unified registration system for Super Admin and Admin
require_once 'config.php';

$message = '';
$error = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Check if any users exist
$pdo = getDBConnection();
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$userCount = $stmt->fetch()['count'];
$isFirstUser = ($userCount == 0);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'] ?? 'admin';
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (!in_array($role, ['admin', 'super_admin'])) {
        $error = 'Invalid role selected';
    } else {
        try {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                // Role-based registration logic
                if ($isFirstUser && $role === 'super_admin') {
                    // First user registering as Super Admin - allowed
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, status) VALUES (?, ?, ?, ?, 'active')");
                    $stmt->execute([$username, $hashedPassword, $email, $role]);
                    $message = 'Super Admin account created successfully! You can now login and set up the system.';
                } elseif ($isFirstUser && $role === 'admin') {
                    // First user trying to register as admin - not allowed
                    $error = 'Please register as Super Admin first to set up the system.';
                } elseif (!$isFirstUser && $role === 'admin') {
                    // Users exist, trying to register as admin - NOT ALLOWED
                    // Only Super Admins can create Admin accounts
                    $error = 'Admin accounts can only be created by Super Administrators. Please contact a Super Admin to create your account.';
                } elseif (!$isFirstUser && $role === 'super_admin') {
                    // Users exist, trying to register as Super Admin - not allowed
                    $error = 'Super Admin accounts can only be created by existing Super Admins or during first-time setup.';
                }
            }
        } catch(PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .role-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin-bottom: 20px;
        }
        .role-selection {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .role-option {
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .role-option:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .role-option.selected {
            border-color: #007bff;
            background-color: #e3f2fd;
        }
        .role-option input[type="radio"] {
            margin-right: 10px;
        }
        .superadmin-option {
            border-color: #dc3545;
        }
        .superadmin-option:hover,
        .superadmin-option.selected {
            border-color: #dc3545;
            background-color: #f8d7da;
        }
        .admin-option {
            border-color: #28a745;
        }
        .admin-option:hover,
        .admin-option.selected {
            border-color: #28a745;
            background-color: #d4edda;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="register-card p-4">
                    <h2 class="text-center mb-4">POS System Registration</h2>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                            <div class="mt-2">
                                <a href="login.php" class="btn btn-success btn-sm">Go to Login</a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($isFirstUser): ?>
                        <div class="role-info">
                            <h6><i class="fas fa-info-circle me-2"></i>First User Registration</h6>
                            <p class="mb-0">You are setting up the POS system for the first time. Choose Super Admin to create the initial administrator account.</p>
                        </div>
                    <?php else: ?>
                        <div class="role-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Registration Restricted</h6>
                            <p class="mb-0">Admin accounts can only be created by Super Administrators. Please contact a Super Admin to create your account.</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($isFirstUser): ?>
                    <form method="POST" id="registrationForm">
                        <div class="role-selection">
                            <h6><i class="fas fa-user-tag me-2"></i>Select Your Role</h6>
                            
                            <div class="role-option superadmin-option" onclick="selectRole('super_admin')">
                                <input type="radio" name="role" value="super_admin" id="super_admin" checked>
                                <label for="super_admin" class="w-100">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-crown fa-2x text-warning me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Super Administrator</h6>
                                            <small class="text-muted">Full system access, user management, and configuration</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="role-option admin-option" onclick="selectRole('admin')">
                                <input type="radio" name="role" value="admin" id="admin">
                                <label for="admin" class="w-100">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-user fa-2x text-success me-3"></i>
                                        <div>
                                            <h6 class="mb-1">Admin (Cashier)</h6>
                                            <small class="text-muted">POS system access and product management</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">
                                <i class="fas fa-user me-2"></i>Username
                            </label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-2"></i>Email
                            </label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock me-2"></i>Password
                            </label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Minimum 6 characters</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock me-2"></i>Confirm Password
                            </label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <div class="alert alert-info" id="role-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <span id="role-description">You will be registered as a Super Administrator</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3" id="submit-btn">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </button>
                    </form>
                    <?php else: ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle fa-2x mb-2"></i>
                            <h6>Contact Super Administrator</h6>
                            <p class="mb-0">To create an Admin account, please contact a Super Administrator who can create your account through the User Management system.</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center">
                        <p class="mb-0">Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectRole(role) {
            // Remove selected class from all options
            document.querySelectorAll('.role-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            event.currentTarget.classList.add('selected');
            
            // Update radio button
            document.querySelector(`input[value="${role}"]`).checked = true;
            
            // Update role description
            const roleDescription = document.getElementById('role-description');
            const submitBtn = document.getElementById('submit-btn');
            
            if (role === 'super_admin') {
                roleDescription.textContent = 'You will be registered as a Super Administrator with full system access';
                submitBtn.innerHTML = '<i class="fas fa-crown me-2"></i>Register as Super Admin';
                submitBtn.className = 'btn btn-danger w-100 mb-3';
            } else {
                roleDescription.textContent = 'You will be registered as an Admin (Cashier) with POS system access';
                submitBtn.innerHTML = '<i class="fas fa-user me-2"></i>Register as Admin';
                submitBtn.className = 'btn btn-success w-100 mb-3';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const checkedRole = document.querySelector('input[name="role"]:checked');
            if (checkedRole) {
                selectRole(checkedRole.value);
            }
        });
    </script>
</body>
</html>