<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Redirect if already logged in
if (isLoggedIn() && isPharmacy()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $pharmacy_name = sanitizeInput($_POST['pharmacy_name'] ?? '');
    
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } elseif (empty($pharmacy_name)) {
        $error = 'Pharmacy name is required';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $conn = getDBConnection();
        
        // Check if admin already exists with this email
        $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Admin account already exists with this email. Please login instead.';
        } else {
            // Check if user with this email already exists
            $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            $conn->begin_transaction();
            
            // Hash password once for use in both user and admin records
            $hashed_password = hashPassword($password);
            
            try {
                if ($check_result->num_rows > 0) {
                    // User exists but not as admin - check if they have admin record
                    $existing_user = $check_result->fetch_assoc();
                    $check_admin = $conn->prepare("SELECT admin_id FROM admins WHERE user_id = ?");
                    $check_admin->bind_param("i", $existing_user['user_id']);
                    $check_admin->execute();
                    $admin_check = $check_admin->get_result();
                    
                    if ($admin_check->num_rows > 0) {
                        throw new Exception("Admin account already exists with this email");
                    }
                    
                    // Update user to pharmacy role
                    $update_user = $conn->prepare("UPDATE users SET password = ?, role = 'pharmacy' WHERE user_id = ?");
                    $update_user->bind_param("si", $hashed_password, $existing_user['user_id']);
                    
                    if (!$update_user->execute()) {
                        throw new Exception("Failed to update user");
                    }
                    
                    $user_id = $existing_user['user_id'];
                } else {
                    // Create new user
                    $name = sanitizeInput($_POST['name'] ?? '');
                    if (empty($name)) {
                        $name = explode('@', $email)[0]; // Use email prefix as name if not provided
                    }
                    $role = 'pharmacy';
                    
                    $insert_user = $conn->prepare("INSERT INTO users (name, email, password, role, address, contact_no, dob, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                    $address = sanitizeInput($_POST['address'] ?? '');
                    $contact_no = sanitizeInput($_POST['contact_no'] ?? '');
                    $dob = $_POST['dob'] ?? '1990-01-01';
                    $insert_user->bind_param("sssssss", $name, $email, $hashed_password, $role, $address, $contact_no, $dob);
                    
                    if (!$insert_user->execute()) {
                        throw new Exception("Failed to create user");
                    }
                    
                    $user_id = $conn->insert_id;
                }
                
                // Create admin record
                $insert_admin = $conn->prepare("INSERT INTO admins (user_id, email, password, pharmacy_name, created_at) VALUES (?, ?, ?, ?, NOW())");
                $insert_admin->bind_param("isss", $user_id, $email, $hashed_password, $pharmacy_name);
                
                if (!$insert_admin->execute()) {
                    throw new Exception("Failed to create admin record");
                }
                
                // Commit transaction
                $conn->commit();
                $success = 'Admin account created successfully! You can now login.';
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Failed to create admin account: ' . $e->getMessage();
            }
            
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Admin Registration - MediCare Pharmacy</title>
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
            <h2>Pharmacy Admin Registration</h2>
            <p style="text-align: center; color: #666; margin-bottom: 20px; font-size: 14px;">
                Create a new pharmacy admin account to manage prescriptions and quotations
            </p>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p class="text-center">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                </p>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="pharmacy_name">Pharmacy Name *</label>
                        <input type="text" id="pharmacy_name" name="pharmacy_name" placeholder="Enter your pharmacy name" required value="<?php echo isset($_POST['pharmacy_name']) ? htmlspecialchars($_POST['pharmacy_name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="name">Admin Name</label>
                        <input type="text" id="name" name="name" placeholder="Enter your name (optional)" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" placeholder="Enter your admin email address" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" placeholder="Enter your password (min 6 characters)" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" placeholder="Enter your address (optional)" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="contact_no">Contact Number</label>
                        <input type="text" id="contact_no" name="contact_no" placeholder="Enter your contact number (optional)" value="<?php echo isset($_POST['contact_no']) ? htmlspecialchars($_POST['contact_no']) : ''; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create Admin Account</button>
                </form>
                
                <p class="text-center" style="margin-top: 20px;">
                    <small>Already have an account? <a href="login.php">Login here</a></small><br>
                    <small>Not a pharmacy admin? <a href="../user/login.php">User Login</a></small><br>
                    <small><a href="../index.php">Back to Home</a></small>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

