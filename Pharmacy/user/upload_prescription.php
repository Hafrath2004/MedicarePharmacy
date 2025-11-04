<?php
require_once '../config/database.php';
require_once '../config/functions.php';

// Check if user is logged in
if (!isLoggedIn() || !isUser()) {
    redirect('login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = sanitizeInput($_POST['note'] ?? '');
    $delivery_address = sanitizeInput($_POST['delivery_address'] ?? '');
    $delivery_time = sanitizeInput($_POST['delivery_time'] ?? '');
    $user_id = $_SESSION['user_id'];
    
    // Validate that at least one image is uploaded
    $image_count = 0;
    $image_names = [];
    
    // Create uploads directory if it doesn't exist
    $upload_dir = '../uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Process uploaded images
    for ($i = 1; $i <= 5; $i++) {
        if (isset($_FILES['image' . $i]) && $_FILES['image' . $i]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image' . $i];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_extensions)) {
                $new_filename = uniqid() . '_' . time() . '_' . $i . '.' . $file_ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    $image_names['image' . $i] = $new_filename;
                    $image_count++;
                }
            }
        }
    }
    
    if ($image_count === 0) {
        $error = 'Please upload at least one prescription image';
    } else {
        $conn = getDBConnection();
        
        // Insert prescription
        $stmt = $conn->prepare("INSERT INTO prescriptions (user_id, note, delivery_address, delivery_time, image1, image2, image3, image4, image5, status, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        
        $image1 = $image_names['image1'] ?? null;
        $image2 = $image_names['image2'] ?? null;
        $image3 = $image_names['image3'] ?? null;
        $image4 = $image_names['image4'] ?? null;
        $image5 = $image_names['image5'] ?? null;
        
        $stmt->bind_param("issssssss", $user_id, $note, $delivery_address, $delivery_time, $image1, $image2, $image3, $image4, $image5);
        
        if ($stmt->execute()) {
            $success = 'Prescription uploaded successfully!';
            
            // Create notification for pharmacy
            $stmt2 = $conn->prepare("SELECT user_id FROM users WHERE role = 'pharmacy' LIMIT 1");
            $stmt2->execute();
            $pharmacy_result = $stmt2->get_result();
            if ($pharmacy_result->num_rows > 0) {
                $pharmacy = $pharmacy_result->fetch_assoc();
                $message = "New prescription uploaded by " . $_SESSION['name'];
                createNotification($conn, $pharmacy['user_id'], $message);
            }
        } else {
            $error = 'Failed to upload prescription. Please try again.';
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
    <title>Upload Prescription - MediCare Pharmacy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="user-theme page-theme">
    <div class="container">
        <div class="form-card">
            <a href="../index.php" class="logo">
                <span class="logo-icon">💊</span>
                <div>
                    <div class="logo-text">MediCare Pharmacy</div>
                    <div class="logo-subtitle">Your Health, Our Priority</div>
                </div>
            </a>
            <h2>Upload Prescription</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="note">Note (Optional)</label>
                    <textarea id="note" name="note" rows="3" placeholder="Any additional notes about your prescription"><?php echo isset($_POST['note']) ? htmlspecialchars($_POST['note']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="delivery_address">Delivery Address (Optional)</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" placeholder="Enter delivery address"><?php echo isset($_POST['delivery_address']) ? htmlspecialchars($_POST['delivery_address']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="delivery_time">Delivery Time Slot (2-hour slot, Optional)</label>
                    <input type="text" id="delivery_time" name="delivery_time" placeholder="e.g., 10:00 AM - 12:00 PM" value="<?php echo isset($_POST['delivery_time']) ? htmlspecialchars($_POST['delivery_time']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Prescription Images (Upload up to 5 images) *</label>
                    <div class="image-upload-grid">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="image-upload-item">
                                <label for="image<?php echo $i; ?>">Image <?php echo $i; ?> <?php echo $i === 1 ? '(Required)' : '(Optional)'; ?></label>
                                <input type="file" id="image<?php echo $i; ?>" name="image<?php echo $i; ?>" accept="image/*" <?php echo $i === 1 ? 'required' : ''; ?>>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <small>Accepted formats: JPG, JPEG, PNG, GIF</small>
                </div>
                
                <button type="submit" class="btn btn-primary">Upload Prescription</button>
            </form>
            
            <p class="text-center">
                <a href="dashboard.php">Back to Dashboard</a>
            </p>
        </div>
    </div>
</body>
</html>

