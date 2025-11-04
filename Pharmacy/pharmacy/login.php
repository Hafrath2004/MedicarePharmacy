<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Redirect if already logged in
if (isLoggedIn() && isPharmacy()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        $conn = getDBConnection();
        
        // Check if admin exists in admins table by email
        $stmt = $conn->prepare("SELECT a.admin_id, a.user_id, a.email, a.password, a.pharmacy_name, a.created_at
                                FROM admins a 
                                WHERE a.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            // Admin exists - verify password and login
            $admin = $result->fetch_assoc();
            
            if (verifyPassword($password, $admin['password'])) {
                // Get user info
                $user_stmt = $conn->prepare("SELECT name FROM users WHERE user_id = ?");
                $user_stmt->bind_param("i", $admin['user_id']);
                $user_stmt->execute();
                $user_result = $user_stmt->get_result();
                $user = $user_result->fetch_assoc();
                
                // Store all admin information in session
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['user_id'] = $admin['user_id'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['name'] = $user['name'] ?? 'Admin';
                $_SESSION['pharmacy_name'] = $admin['pharmacy_name'];
                $_SESSION['role'] = 'pharmacy';
                $_SESSION['created_at'] = $admin['created_at'];
                
                $conn->close();
                redirect('dashboard.php');
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Invalid email or password. Admin account not found.';
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Admin Login - MediCare Pharmacy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-theme">
    <div class="container">
        <div class="form-card">
            <a href="../index.php" class="logo">
                <span class="logo-icon">💊</span>
                <div>
                    <div class="logo-text">MediCare Pharmacy</div>
                    <div class="logo-subtitle">Your Health, Our Priority</div>
                </div>
            </a>
            <h2>Pharmacy Admin Login</h2>
            <p style="text-align: center; color: #666; margin-bottom: 20px; font-size: 14px;">
                Enter your email and password to access the pharmacy admin dashboard
            </p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your admin email address" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your admin password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Login to Admin Dashboard</button>
            </form>
            
            <p class="text-center" style="margin-top: 20px;">
                <small>Don't have an account? <a href="register.php">Register here</a></small><br>
                <small>Not a pharmacy admin? <a href="../user/login.php">User Login</a></small><br>
                <small><a href="../index.php">Back to Home</a></small>
            </p>
        </div>
    </div>
</body>
</html>
